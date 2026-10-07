<?php

return [
    '' => [
        // 系统一键下线拦截（放最前：离线时直接返回伪装HTML，不进入后续链路）
        app\middleware\SystemOfflineMiddleware::class,
        app\middleware\CorsMiddleware::class,
        app\middleware\AuthMiddleware::class,
        app\middleware\LogMiddleware::class,
    ],
];
