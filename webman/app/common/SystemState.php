<?php

namespace app\common;

use app\model\SysConfig;
use support\Redis;

/**
 * 系统在线状态类（进程内存变量）
 *
 * 【重要】这是webman worker进程内的内存变量，每个进程独立一份：
 * - webman 启动时会有多个 worker 进程（HTTP进程 cpu_count()*4 个 + 自定义进程），
 *   每个进程的 SystemState::$online 互不影响。
 * - 修改其中一个进程的内存值，其他进程感知不到。
 *
 * 【多进程同步机制】Redis dirty标记 + 定时心跳：
 * - 上线/下线操作通过 Redis 写入 dirty 键（system:online:dirty，TTL 120秒），
 *   通知所有进程的定时心跳任务去 DB 重新读取最新状态。
 * - 各 HTTP worker 进程在 onWorkerStart 中挂 60 秒心跳定时器（见 app\process\Http），
 *   独立的 SyncSystemStateProcess 进程也挂同样心跳作兜底。
 * - dirty 键用 TTL 自然过期而不主动删除：多进程下第一个进程删掉后其他进程就看不到了，
 *   120s > 心跳周期 60s 保证所有进程至少有一次心跳能读到。
 *
 * 【性能设计】请求路径零 IO：
 * - 中间件调用 getOnline() 只读内存布尔值，不查数据库、不查Redis、不读文件。
 * - 心跳同步 99% 的时间直接 return（无 dirty 且未到同步间隔），只有状态变更
 *   （dirty 存在）或超过同步间隔才查一次 DB。
 */
class SystemState
{
    // ===== 进程内存变量（每个worker进程独立一份，靠Redis dirty标记+心跳同步）=====

    // 是否在线（true=在线 false=下线）
    private static bool $online = true;

    // 上次DB同步时间戳（0=进程启动后尚未同步过，sync()会无条件立即同步一次，消灭重启窗口期）
    private static int $lastSyncTime = 0;

    // DB同步间隔（秒），实际值从 sys_config 的 system_online_sync_interval 读取，范围[60,86400]
    private static int $syncInterval = 300;

    // 获取在线状态（零IO，只读内存）
    public static function getOnline(): bool
    {
        return self::$online;
    }

    // 设置在线状态（仅修改本进程内存，其他进程靠dirty心跳同步）
    public static function setOnline(bool $v): void
    {
        self::$online = $v;
    }

    // 获取DB同步间隔（秒）
    public static function getSyncInterval(): int
    {
        return self::$syncInterval;
    }

    // 设置DB同步间隔（秒）
    public static function setSyncInterval(int $v): void
    {
        self::$syncInterval = $v;
    }

    /**
     * 心跳同步：由各进程的60秒定时器调用
     *
     * 逻辑：
     * 1. 检查 Redis dirty 键（system:online:dirty）是否存在，存在说明状态有变更
     * 2. 无 dirty 且未到同步间隔 → 直接return（99%的情况，零DB压力）
     * 3. 有 dirty 或到了同步间隔 → 直查 DB（绕过 sys_config 的 Redis 缓存，
     *    缓存值可能滞后，状态开关必须读最新值）更新 online/syncInterval/lastSyncTime
     *
     * Redis 故障时降级：dirty 读不到 → 按同步间隔周期性查 DB，业务不中断
     */
    public static function sync(): void
    {
        $now = time();

        // 检查dirty标记（状态变更通知）
        $dirty = false;
        try {
            $dirty = (bool) Redis::connection()->get('system:online:dirty');
        } catch (\Throwable $e) {
            // Redis故障：按同步间隔周期同步降级
        }

        // 无dirty且未到间隔（lastSyncTime>0 防止启动后首次心跳被跳过）→ 直接返回
        if (!$dirty && self::$lastSyncTime > 0 && ($now - self::$lastSyncTime) < self::$syncInterval) {
            return;
        }

        // 直查DB读最新状态（绕过sys_config缓存，确保读到最新值）
        try {
            $online = SysConfig::where('config_key', 'system_online')->value('config_value');
            $interval = SysConfig::where('config_key', 'system_online_sync_interval')->value('config_value');
            if ($online !== null) {
                self::$online = ($online === 'true');
            }
            if ($interval !== null) {
                self::$syncInterval = max(60, min(86400, intval($interval)));
            }
            self::$lastSyncTime = $now;
        } catch (\Throwable $e) {
            // DB故障：保持当前内存状态，下个心跳重试
        }
    }

    /**
     * 通知所有进程状态已变更（写dirty键）
     * 上线/下线/修改同步间隔后调用，TTL 120秒 > 心跳周期60秒，保证所有进程至少读到一次
     */
    public static function markDirty(): void
    {
        try {
            Redis::connection()->setex('system:online:dirty', 120, 1);
        } catch (\Throwable $e) {
            // Redis故障：进程仍会按同步间隔周期性查DB，最终一致
        }
    }
}
