<?php

namespace app\service;

use app\model\SysConfig;
use support\Redis;
use app\common\Constants;

/**
 * 系统参数配置服务层，处理参数的增删改查和缓存管理
 */
class SysConfigService
{
    // 按条件分页查询系统参数配置列表
    public static function selectConfigList($params = [])
    {
        $query = SysConfig::query();

        if (!empty($params['keyword'])) {
            $kw = '%' . $params['keyword'] . '%';
            $query->where(function ($q) use ($kw) {
                $q->where('config_name', 'like', $kw)
                  ->orWhere('config_key', 'like', $kw);
            });
        }
        if (!empty($params['config_name'])) {
            $query->where('config_name', 'like', '%' . $params['config_name'] . '%');
        }
        if (!empty($params['config_key'])) {
            $query->where('config_key', 'like', '%' . $params['config_key'] . '%');
        }
        if (!empty($params['config_type'])) {
            $query->where('config_type', $params['config_type']);
        }
        // 排除指定键名的参数（如参数配置页隐藏安全配置项，由安全配置页统一管理）
        if (!empty($params['exclude_keys']) && is_array($params['exclude_keys'])) {
            $query->whereNotIn('config_key', $params['exclude_keys']);
        }

        $pageNum = intval($params['page_num'] ?? 1);
        $pageSize = intval($params['page_size'] ?? 10);
        return $query->orderBy('config_id', 'asc')->paginate($pageSize, ['*'], 'page', $pageNum);
    }

    // 根据ID查询系统参数配置详情

    public static function selectConfigById($configId)
    {
        return SysConfig::find($configId);
    }

    // 根据参数键名查询参数值

    public static function selectConfigByKey($configKey)
    {
        $cacheKey = Constants::SYS_CONFIG_KEY . $configKey;
        try {
            $redis = Redis::connection();
            $cached = $redis->get($cacheKey);
            if ($cached !== null && $cached !== false) {
                return $cached;
            }
        } catch (\Throwable $e) {
            // Redis故障时降级为直接查询数据库
        }

        $config = SysConfig::where('config_key', $configKey)->first();
        if ($config) {
            try {
                $redis = Redis::connection();
                $redis->set($cacheKey, $config->config_value);
            } catch (\Throwable $e) {
                // 缓存写入失败不影响业务
            }
            return $config->config_value;
        }
        return null;
    }

    // 新增系统参数配置

    public static function insertConfig($data)
    {
        $data['create_time'] = date('Y-m-d H:i:s');
        $result = SysConfig::create($data);
        if (!empty($data['config_key'])) {
            try {
                $redis = Redis::connection();
                $redis->set(Constants::SYS_CONFIG_KEY . $data['config_key'], $data['config_value']);
            } catch (\Throwable $e) {
                // 缓存写入失败不影响数据完整性
            }
        }
        return $result;
    }

    // 更新系统参数配置信息

    public static function updateConfig($data)
    {
        $data['update_time'] = date('Y-m-d H:i:s');
        $result = SysConfig::where('config_id', $data['config_id'])->update($data);
        if (!empty($data['config_key'])) {
            try {
                $redis = Redis::connection();
                $redis->set(Constants::SYS_CONFIG_KEY . $data['config_key'], $data['config_value'] ?? '');
            } catch (\Throwable $e) {
                // 缓存写入失败不影响数据完整性
            }
        }
        return $result;
    }

    // 批量删除系统参数配置

    public static function deleteConfigByIds($configIds)
    {
        $configs = SysConfig::whereIn('config_id', $configIds)->get();
        try {
            $redis = Redis::connection();
            foreach ($configs as $config) {
                $redis->del(Constants::SYS_CONFIG_KEY . $config->config_key);
            }
        } catch (\Throwable $e) {
            // 缓存删除失败不影响数据完整性
        }
        return SysConfig::whereIn('config_id', $configIds)->delete();
    }

    public static function resetConfigCache()
    {
        try {
            $redis = Redis::connection();
            $keys = $redis->keys(Constants::SYS_CONFIG_KEY . '*');
            foreach ($keys as $key) {
                $redis->del($key);
            }
            $configs = SysConfig::all();
            foreach ($configs as $config) {
                $redis->set(Constants::SYS_CONFIG_KEY . $config->config_key, $config->config_value);
            }
        } catch (\Throwable $e) {
            // Redis故障时静默失败，后续访问会逐个重建缓存
        }
    }

    /**
     * 根据参数键名获取参数值，支持默认值
     */
    public static function getConfigValue(string $configKey, $default = null)
    {
        $value = self::selectConfigByKey($configKey);
        return $value !== null ? $value : $default;
    }

    /**
     * 根据参数键名设置参数值，不存在则创建
     */
    public static function setConfigValue(string $configKey, string $configValue, string $configName = '', string $configType = 'Y')
    {
        $config = SysConfig::where('config_key', $configKey)->first();
        if ($config) {
            $config->config_value = $configValue;
            $config->update_time = date('Y-m-d H:i:s');
            $config->save();
        } else {
            SysConfig::create([
                'config_name' => $configName ?: $configKey,
                'config_key' => $configKey,
                'config_value' => $configValue,
                'config_type' => $configType,
                'create_time' => date('Y-m-d H:i:s'),
            ]);
        }
        try {
            $redis = Redis::connection();
            $redis->set(Constants::SYS_CONFIG_KEY . $configKey, $configValue);
        } catch (\Throwable $e) {
            // 缓存写入失败不影响数据完整性
        }
    }

    // 查询验证码是否启用

    public static function selectCaptchaEnabled()
    {
        $value = self::selectConfigByKey('sys.account.captchaEnabled');
        return $value === 'true';
    }
}
