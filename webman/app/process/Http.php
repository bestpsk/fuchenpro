<?php

namespace app\process;

use Webman\App;
use Workerman\Timer;
use app\common\SystemState;

/**
 * HTTP进程类，继承Webman\App作为HTTP服务的主进程处理请求
 *
 * 每个HTTP worker进程在启动时挂载 SystemState 心跳定时器：
 * SystemState 是进程内存变量，webman 多进程（cpu_count()*4）下
 * 独立的同步进程无法更新 HTTP worker 的内存，必须每个 worker 自带心跳。
 * 心跳每60秒检查 Redis dirty 标记，有变更才查 DB，平时零 DB 压力。
 */
class Http extends App
{
    public function onWorkerStart($worker)
    {
        parent::onWorkerStart($worker);

        // 启动立即同步一次（消灭重启窗口期：若DB已是offline，
        // 新进程内存默认online=true会放行最多60秒）
        SystemState::sync();

        // 每60秒心跳：99%的时间直接return，dirty标记存在或超过同步间隔才查DB
        Timer::add(60, function () {
            SystemState::sync();
        });
    }
}
