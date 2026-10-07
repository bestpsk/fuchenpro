<?php

namespace app\controller\system;

use Webman\Http\Request;
use Webman\Http\Response;
use app\common\AjaxResult;
use app\common\SystemState;
use app\model\SysOperLog;
use app\service\SysConfigService;
use app\service\PermissionService;
use app\service\IpService;

/**
 * 系统一键下线控制器
 *
 * 五个接口（全部在 SystemOfflineMiddleware 排除列表中，离线状态仍可访问）：
 * - GET  /api/system/ping                                在线状态探测（免登录，零IO）
 * - POST /api/system/offline                             一键下线（登录+system:config:edit权限）
 * - GET  /api/v1/public/.well-known/acme-challenge/verify 后门密钥上线（免登录，token比对，JSON响应）
 * - GET|POST /up                                         后门短路径（免登录，HTML响应）
 *                                                          - /up 无参数：显示输入密钥页面
 *                                                          - /up?t=密钥：一键上线（长短密钥均可）
 * - POST /api/system/config/sync-interval                修改心跳DB同步间隔（登录+权限）
 */
class OfflineController
{
    /**
     * 在线状态探测：只读 SystemState 进程内存，无任何 DB/Redis 操作
     * 前端 index.html 内联脚本、路由守卫、AppV3 onLaunch 均调用此接口
     */
    public function ping()
    {
        return AjaxResult::success([
            'online' => SystemState::getOnline(),
        ]);
    }

    /**
     * 一键下线：写DB + 写Redis dirty标记 + 更新本进程内存
     * 其他HTTP worker进程最迟60秒内经心跳同步生效
     */
    public function offline(Request $request)
    {
        if (PermissionService::lacksPermi($request->loginUser, 'system:config:edit')) {
            return AjaxResult::error('没有操作权限');
        }

        // DB持久化（同时更新sys_config缓存）
        SysConfigService::setConfigValue('system_online', 'false', '系统在线状态');

        // 通知所有进程下个心跳重新读DB（TTL 120s > 心跳60s，保证所有进程读到）
        SystemState::markDirty();

        // 本进程立即生效
        SystemState::setOnline(false);

        // 操作日志由 LogMiddleware 自动记录（POST + 已登录）
        return AjaxResult::success('系统已下线，其他进程最迟60秒内生效');
    }

    /**
     * 后门密钥上线：伪装成证书验证路径的隐藏入口（JSON响应，供脚本/书签调用）
     * 免登录，长/短密钥均可（hash_equals防时序攻击）
     */
    public function verify(Request $request)
    {
        $token = (string) $request->input('token', '');

        if (!$this->isValidToken($token)) {
            return AjaxResult::error('无效的密钥', 403);
        }

        $this->doOnline($request, '后门密钥');

        return AjaxResult::success('系统已上线，其他进程最迟60秒内生效');
    }

    /**
     * 后门短路径（HTML响应）：
     * - GET/POST /up（无t参数）：显示输入密钥的恢复页面
     * - GET/POST /up?t=密钥：密钥有效则一键上线，无效则显示错误+重新输入
     */
    public function up(Request $request)
    {
        $token = (string) $request->input('t', '');

        // 无密钥：显示输入页
        if ($token === '') {
            return $this->renderUpPage('input');
        }

        // 密钥无效：错误页 + 重新输入
        if (!$this->isValidToken($token)) {
            return $this->renderUpPage('error');
        }

        // 密钥有效：上线并显示成功页
        $this->doOnline($request, '后门短链接');
        return $this->renderUpPage('success');
    }

    /**
     * 校验恢复密钥：短密钥或长密钥任一匹配即有效
     */
    protected function isValidToken(string $token): bool
    {
        if ($token === '') {
            return false;
        }
        $short = (string) config('offline.short_token', '');
        if ($short !== '' && hash_equals($short, $token)) {
            return true;
        }
        $secret = (string) config('offline.secret_token', '');
        return $secret !== '' && hash_equals($secret, $token);
    }

    /**
     * 上线执行：DB持久化 + 通知所有进程 + 本进程立即生效 + 写操作日志
     */
    protected function doOnline(Request $request, string $channel): void
    {
        // DB持久化 + 通知所有进程 + 本进程立即生效
        SysConfigService::setConfigValue('system_online', 'true', '系统在线状态');
        SystemState::markDirty();
        SystemState::setOnline(true);

        // GET免登录请求 LogMiddleware 不记录，此处手动写操作日志（记录谁在什么时间做了什么）
        try {
            $operLog = new SysOperLog();
            $operLog->title = '系统上线';
            $operLog->business_type = 2;
            $operLog->method = $request->path();
            $operLog->request_method = $request->method();
            $operLog->operator_type = 1;
            $operLog->oper_name = $channel;
            $operLog->oper_url = $request->fullUrl();
            $operLog->oper_ip = $request->getRealIp();
            $operLog->oper_location = IpService::getLocation($request->getRealIp());
            $operLog->oper_param = mb_substr(json_encode(['token' => '***'], JSON_UNESCAPED_UNICODE), 0, 2000);
            $operLog->json_result = '{"code":200,"msg":"系统上线成功"}';
            $operLog->status = 0;
            $operLog->cost_time = 0;
            $operLog->oper_time = date('Y-m-d H:i:s');
            $operLog->save();
        } catch (\Throwable $e) {
            // 日志失败不影响上线流程
        }
    }

    /**
     * 渲染 /up 恢复页面（自包含HTML，内联CSS，无外部资源，不含系统名称）
     * $type: input=输入页 / error=密钥无效 / success=已恢复
     */
    protected function renderUpPage(string $type): Response
    {
        $form = '<form method="post" action="/up"><input type="password" name="t" placeholder="请输入恢复密钥" autocomplete="off" autofocus><button type="submit">恢复服务</button></form>';

        if ($type === 'success') {
            $body = '<div class="icon ok">&#10003;</div><h1>服务已恢复</h1><p>系统正在重新上线，其他节点最迟60秒内全部生效。</p><a class="link" href="/">返回首页</a>';
        } elseif ($type === 'error') {
            $body = '<div class="icon err">&#10007;</div><h1>密钥无效</h1><p>请核对恢复密钥后重试。</p>' . $form;
        } else {
            $body = '<h1>服务维护中</h1><p>请输入恢复密钥以恢复服务。</p>' . $form;
        }

        $html = '<!DOCTYPE html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Service</title><style>body{font-family:Arial,"Microsoft YaHei",sans-serif;background:#f5f6f7;color:#333;margin:0;display:flex;align-items:center;justify-content:center;height:100vh}.box{background:#fff;border-radius:8px;box-shadow:0 2px 12px rgba(0,0,0,.08);padding:40px 48px;text-align:center;max-width:360px;width:90%}.box h1{font-size:20px;font-weight:normal;margin:16px 0 8px}.box p{font-size:14px;color:#888;line-height:1.8;margin:0 0 20px}.icon{font-size:40px}.icon.ok{color:#67c23a}.icon.err{color:#f56c6c}form input{width:100%;box-sizing:border-box;padding:10px 12px;border:1px solid #dcdfe6;border-radius:4px;font-size:14px;outline:none;margin-bottom:12px}form input:focus{border-color:#409eff}form button{width:100%;padding:10px;background:#409eff;color:#fff;border:none;border-radius:4px;font-size:14px;cursor:pointer}form button:hover{background:#66b1ff}.link{display:inline-block;margin-top:16px;font-size:14px;color:#409eff;text-decoration:none}</style></head><body><div class="box">' . $body . '</div></body></html>';

        return new Response(200, [
            'Content-Type' => 'text/html; charset=utf-8',
            'Cache-Control' => 'no-cache',
        ], $html);
    }

    /**
     * 修改心跳DB同步间隔（秒），范围[60, 86400]
     */
    public function syncInterval(Request $request)
    {
        if (PermissionService::lacksPermi($request->loginUser, 'system:config:edit')) {
            return AjaxResult::error('没有操作权限');
        }

        $interval = intval($request->input('interval', 0));
        if ($interval < 60 || $interval > 86400) {
            return AjaxResult::error('同步间隔必须在60-86400秒之间');
        }

        SysConfigService::setConfigValue('system_online_sync_interval', (string) $interval, '系统状态同步间隔');

        // 通知所有进程下个心跳读取新间隔
        SystemState::markDirty();

        // 操作日志由 LogMiddleware 自动记录
        return AjaxResult::success('同步间隔更新成功，60秒内生效');
    }
}
