<?php

namespace app\process;

use Workerman\Timer;
use Workerman\Worker;
use app\common\SystemState;

/**
 * 系统在线状态同步进程（独立兜底进程）
 *
 * 每60秒执行一次心跳：检查 Redis dirty 标记，有变更或超过同步间隔才查 DB，
 * 99% 的时间直接跳过，零 DB 压力。
 *
 * 【注意】此进程只能同步自己进程的 SystemState 内存。
 * HTTP worker 进程（多进程）的内存同步依赖 app\process\Http::onWorkerStart
 * 中挂载的同款心跳定时器，本进程作为独立兜底存在。
 */
class SyncSystemStateProcess
{
    public function onWorkerStart(Worker $worker)
    {
        // 启动立即同步一次（lastSyncTime=0 触发无条件同步）
        SystemState::sync();
        // 固定60秒心跳，实际查DB频率由 sys_config 的同步间隔配置控制
        Timer::add(60, function () {
            SystemState::sync();
        });
    }
}
