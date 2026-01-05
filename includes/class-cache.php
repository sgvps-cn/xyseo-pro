<?php
/**
 * 缓存管理类
 * 
 * 使用WordPress Transient API管理插件缓存
 * 
 * @package XYSEO_Pro
 * @since 3.0.0
 */

defined('ABSPATH') || exit;

class XYSEO_Pro_Cache {
    
    /**
     * 缓存键前缀
     */
    const CACHE_PREFIX = 'xyseo_pro_';
    
    /**
     * 默认过期时间（秒）
     */
    const DEFAULT_EXPIRATION = 3600;

    /**
     * 获取缓存值
     * 
     * @param string $key 缓存键
     * @param mixed $default 默认值
     * @return mixed 缓存值或默认值
     */
    public static function get($key, $default = null) {
        // 检查是否启用缓存
        if (!self::is_enabled()) {
            return $default;
        }
        
        $cache_key = self::get_cache_key($key);
        
        // 使用包装数组存储，以区分 false 值和缓存不存在
        $wrapped = get_transient($cache_key);
        
        if (false === $wrapped || !is_array($wrapped) || !isset($wrapped['_xyseo_value'])) {
            return $default;
        }
        
        return $wrapped['_xyseo_value'];
    }

    /**
     * 设置缓存值
     * 
     * @param string $key 缓存键
     * @param mixed $value 缓存值
     * @param int $expiration 过期时间（秒）
     * @return bool 是否成功
     */
    public static function set($key, $value, $expiration = 0) {
        // 检查是否启用缓存
        if (!self::is_enabled()) {
            return false;
        }
        
        $cache_key = self::get_cache_key($key);
        
        if ($expiration <= 0) {
            $expiration = self::get_expiration();
        }
        
        // 使用包装数组存储，以区分 false 值和缓存不存在
        $wrapped = array('_xyseo_value' => $value);
        
        return set_transient($cache_key, $wrapped, $expiration);
    }

    public static function delete($key) {
        $cache_key = self::get_cache_key($key);
        return delete_transient($cache_key);
    }

    public static function flush() {
        global $wpdb;
        
        $prefix = '_transient_' . self::CACHE_PREFIX;
        $timeout_prefix = '_transient_timeout_' . self::CACHE_PREFIX;
        
        // 删除所有插件相关的 transient
        $count = $wpdb->query(
            $wpdb->prepare(
                "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
                $prefix . '%',
                $timeout_prefix . '%'
            )
        );
        
        return $count;
    }

    /**
     * 检查缓存是否存在
     * 
     * @param string $key 缓存键
     * @return bool 是否存在
     */
    public static function exists($key) {
        // 检查是否启用缓存
        if (!self::is_enabled()) {
            return false;
        }
        
        $cache_key = self::get_cache_key($key);
        $wrapped = get_transient($cache_key);
        
        return false !== $wrapped && is_array($wrapped) && isset($wrapped['_xyseo_value']);
    }

    /**
     * 获取缓存值，如果不存在则通过回调生成并缓存
     * 
     * @param string $key 缓存键
     * @param callable $callback 生成值的回调函数
     * @param int $expiration 过期时间（秒）
     * @return mixed 缓存值或回调生成的值
     */
    public static function remember($key, $callback, $expiration = 0) {
        // 先检查缓存是否存在
        if (self::exists($key)) {
            return self::get($key);
        }
        
        // 执行回调获取值
        $value = call_user_func($callback);
        
        // 缓存结果（包括 null 和 false 值）
        self::set($key, $value, $expiration);
        
        return $value;
    }

    public static function is_enabled() {
        $settings = get_option('xyseo_pro_settings', array());
        return !empty($settings['enable_cache']);
    }

    public static function get_expiration() {
        $settings = get_option('xyseo_pro_settings', array());
        $expiration = isset($settings['cache_duration']) ? intval($settings['cache_duration']) : self::DEFAULT_EXPIRATION;
        
        // 确保过期时间在合理范围内
        if ($expiration < 60) {
            $expiration = 60;
        } elseif ($expiration > 86400) {
            $expiration = 86400;
        }
        
        return $expiration;
    }

    private static function get_cache_key($key) {
        return self::CACHE_PREFIX . md5($key);
    }

    public static function clear_type($type) {
        switch ($type) {
            case 'sitemap':
                return self::delete('sitemap_content');
            case 'spider':
                self::delete('spider_stats_7');
                self::delete('spider_stats_30');
                return self::delete('spider_list');
            case 'traffic':
                self::delete('traffic_stats_7');
                return self::delete('traffic_stats_30');
            default:
                return false;
        }
    }

    public static function get_stats() {
        global $wpdb;
        
        $prefix = '_transient_' . self::CACHE_PREFIX;
        
        $count = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE %s",
                $prefix . '%'
            )
        );
        
        return array(
            'count' => intval($count),
            'enabled' => self::is_enabled(),
            'expiration' => self::get_expiration()
        );
    }
}
