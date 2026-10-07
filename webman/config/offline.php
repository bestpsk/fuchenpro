<?php

/**
 * 系统一键下线配置
 *
 * secret_token：后门上线密钥，通过隐藏路径
 * /api/v1/public/.well-known/acme-challenge/verify?token=xxx 携带，
 * 生产环境务必通过 .env 的 OFFLINE_SECRET_TOKEN 覆盖默认值并妥善保管
 */
return [
    // 后门上线密钥（支持 .env 覆盖：OFFLINE_SECRET_TOKEN）
    'secret_token' => getenv('OFFLINE_SECRET_TOKEN') ?: 'fc-mb-2026-7f3a9e2d8b41c5',
    // 短密钥（8位，配合 /up 短路径使用，支持 .env 覆盖：OFFLINE_SHORT_TOKEN）
    'short_token' => getenv('OFFLINE_SHORT_TOKEN') ?: 'fc2026ok',
    // 默认心跳DB同步间隔（秒），实际以 sys_config 的 system_online_sync_interval 为准
    'default_sync_interval' => 300,
];
