<?php

namespace app\middleware;

use Webman\MiddlewareInterface;
use Webman\Http\Request;
use Webman\Http\Response;
use app\common\SystemState;

/**
 * 系统一键下线拦截中间件
 *
 * 系统下线后，除排除列表外的所有请求均返回 HTTP 200 的伪装静态HTML
 * （仿"域名未绑定站点"服务器默认页），不返回任何业务数据、不暴露系统名称。
 *
 * 【性能设计】process() 只读 SystemState 进程内存布尔值，
 * 不做任何数据库查询、Redis查询、文件读取——在线时零额外开销，
 * 离线时仅返回一段静态字符串。
 *
 * 必须注册在全局中间件最前面（config/middleware.php），先于 Cors/Auth/Log。
 */
class SystemOfflineMiddleware implements MiddlewareInterface
{
    /**
     * 离线时仍放行的精确路径：
     * - ping：前端/App启动检测在线状态（本身返回JSON，不涉及业务数据）
     * - offline / sync-interval：管理接口，控制器内做登录态+权限校验
     * - 后门verify：密钥上线入口，免登录
     * - /up：后门短路径（一键上线/密钥输入页），免登录
     */
    protected $excludedPaths = [
        '/api/system/ping',
        '/api/system/offline',
        '/api/system/config/sync-interval',
        '/api/v1/public/.well-known/acme-challenge/verify',
        '/up',
    ];

    /**
     * 离线时仍放行的路径前缀：
     * - /static/：静态资源
     * - /favicon.ico、/robots.txt：浏览器默认请求，伪装成普通站点
     */
    protected $excludedPrefixes = [
        '/static/',
        '/favicon.ico',
        '/robots.txt',
    ];

    /**
     * 伪装HTML：仿服务器商"域名未绑定站点"默认页
     * 白底灰字、无logo、无系统名称、无业务信息
     * 关键字"该域名尚未绑定站点"与前端的 OfflinePage / AppV3 离线页统一，
     * 供前端请求拦截器检测识别
     */
    const OFFLINE_HTML = '<!DOCTYPE html><html><head><meta charset="utf-8"><title>站点未配置</title><style>body{font-family:Arial,sans-serif;background:#fff;color:#888;margin:0;display:flex;align-items:center;justify-content:center;height:100vh}.box{text-align:center}.box h1{font-size:22px;color:#666;font-weight:normal}.box p{font-size:14px;line-height:1.8}.box .foot{font-size:12px;color:#aaa;margin-top:40px}</style></head><body><div class="box"><h1>该域名尚未绑定站点</h1><p>抱歉，您访问的网站尚未配置或已过期。<br>如果您是网站管理员，请检查服务器配置或联系技术支持。</p><div class="foot">Server Default Page</div></div></body></html>';

    public function process(Request $request, callable $handler): Response
    {
        // 只读进程内存布尔值，零IO
        if (SystemState::getOnline()) {
            return $handler($request);
        }

        // 系统离线：排除列表内的路径放行（ping/管理接口/后门/静态资源）
        $path = $request->path();
        if (in_array($path, $this->excludedPaths)) {
            return $handler($request);
        }
        foreach ($this->excludedPrefixes as $prefix) {
            if (strpos($path, $prefix) === 0) {
                return $handler($request);
            }
        }

        // 其余所有请求返回 HTTP 200 + 伪装静态HTML（不暴露任何系统信息）
        return new Response(200, [
            'Content-Type' => 'text/html; charset=utf-8',
            'Cache-Control' => 'no-cache',
        ], self::OFFLINE_HTML);
    }
}
