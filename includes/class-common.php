<?php
/**
 * 通用工具类
 * 
 * 提供插件全局使用的工具方法
 * 
 * @package XYSEO_Pro
 * @since 3.0.0
 */

defined('ABSPATH') || exit;

class XYSEO_Pro_Common {
    
    private static $instance = null;

    /**
     * 获取单例实例
     * 
     * @return XYSEO_Pro_Common
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * 初始化
     */
    public function initialize() {}
    
    /**
     * 记录日志
     * 
     * @param string $message 日志消息
     * @param string $level 日志级别 (info, warning, error)
     */
    public static function log($message, $level = 'info') {
        if (!defined('WP_DEBUG') || !WP_DEBUG) {
            return;
        }
        
        $log_message = sprintf(
            '[XYSEO Pro] [%s] [%s] %s',
            strtoupper($level),
            current_time('Y-m-d H:i:s'),
            $message
        );
        
        error_log($log_message);
    }

    public static function get_domain($with_protocol = false) {
        $url = get_option('siteurl');
        
        if ($with_protocol) {
            $parsed = wp_parse_url($url);
            if ($parsed && isset($parsed['scheme']) && isset($parsed['host'])) {
                return $parsed['scheme'] . '://' . $parsed['host'];
            }
            return $url;
        }
        
        $url = str_replace(array('https://', 'http://'), '', $url);
        $url = rtrim($url, '/');
        $parts = explode('/', $url);
        return $parts[0];
    }

    public static function get_option($key = null) {
        $options = get_option('xyseo_pro_settings', array());
        if (null === $key) {
            return $options;
        }
        return isset($options[$key]) ? $options[$key] : null;
    }

    public static function update_option($key, $value) {
        $options = self::get_option();
        $options[$key] = $value;
        return update_option('xyseo_pro_settings', $options);
    }

    public static function delete_option($key) {
        $options = self::get_option();
        if (isset($options[$key])) {
            unset($options[$key]);
            return update_option('xyseo_pro_settings', $options);
        }
        return false;
    }

    public static function is_bot($user_agent = '') {
        if (empty($user_agent)) {
            $user_agent = isset($_SERVER['HTTP_USER_AGENT']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT'])) : '';
        }
        
        if (empty($user_agent)) {
            return false;
        }
        
        $bot_keywords = array(
            'bot', 'crawl', 'spider', 'slurp', 'search', 'fetch', 'index',
            'googlebot', 'bingbot', 'baiduspider', 'sogou', 'yandexbot',
            'msnbot', 'ahrefs', 'semrush', 'duckduckbot', 'facebookexternalhit',
            'twitterbot', 'linkedinbot', 'pinterestbot', 'applebot'
        );
        
        $user_agent_lower = strtolower($user_agent);
        
        foreach ($bot_keywords as $keyword) {
            if (strpos($user_agent_lower, $keyword) !== false) {
                return true;
            }
        }
        
        return false;
    }

    public static function get_spider_name($user_agent = '') {
        if (empty($user_agent)) {
            $user_agent = isset($_SERVER['HTTP_USER_AGENT']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT'])) : '';
        }
        
        if (empty($user_agent)) {
            return '未知';
        }
        
        $user_agent_lower = strtolower($user_agent);
        
        $spiders = array(
            'baiduspider' => '百度',
            'googlebot' => '谷歌',
            'bingbot' => '必应',
            'sogou' => '搜狗',
            '360spider' => '360',
            'yisouspider' => '神马',
            'yandexbot' => 'Yandex',
            'msnbot' => 'MSN',
            'twitterbot' => 'Twitter',
            'facebookexternalhit' => 'Facebook',
            'linkedinbot' => 'LinkedIn',
            'pinterestbot' => 'Pinterest',
            'applebot' => 'Apple'
        );
        
        foreach ($spiders as $pattern => $name) {
            if (strpos($user_agent_lower, $pattern) !== false) {
                return $name;
            }
        }
        
        return '其他';
    }

    public static function get_client_ip() {
        $ip = '';
        
        if (isset($_SERVER['HTTP_X_FORWARDED_FOR']) && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ip = sanitize_text_field(wp_unslash($_SERVER['HTTP_X_FORWARDED_FOR']));
            $ip = explode(',', $ip);
            $ip = trim($ip[0]);
        } elseif (isset($_SERVER['HTTP_CLIENT_IP']) && !empty($_SERVER['HTTP_CLIENT_IP'])) {
            $ip = sanitize_text_field(wp_unslash($_SERVER['HTTP_CLIENT_IP']));
        } elseif (isset($_SERVER['REMOTE_ADDR']) && !empty($_SERVER['REMOTE_ADDR'])) {
            $ip = sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR']));
        }
        
        return $ip;
    }

    public static function get_device_type($user_agent = '') {
        if (empty($user_agent)) {
            $user_agent = isset($_SERVER['HTTP_USER_AGENT']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT'])) : '';
        }
        
        if (empty($user_agent)) {
            return 'desktop';
        }
        
        $mobile_agents = array('mobile', 'android', 'iphone', 'ipad', 'ipod', 'windows phone', 'blackberry', 'opera mini', 'iemobile', 'tablet');
        $user_agent_lower = strtolower($user_agent);
        
        foreach ($mobile_agents as $agent) {
            if (strpos($user_agent_lower, $agent) !== false) {
                if (strpos($user_agent_lower, 'ipad') !== false || strpos($user_agent_lower, 'tablet') !== false) {
                    return 'tablet';
                }
                return 'mobile';
            }
        }
        
        return 'desktop';
    }

    public static function get_browser_name($user_agent = '') {
        if (empty($user_agent)) {
            $user_agent = isset($_SERVER['HTTP_USER_AGENT']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT'])) : '';
        }
        
        if (empty($user_agent)) {
            return 'Other';
        }
        
        $user_agent_lower = strtolower($user_agent);
        
        $browsers = array(
            'msie' => 'IE', 'trident' => 'IE', 'edge' => 'Edge', 'edg' => 'Edge',
            'firefox' => 'Firefox', 'chrome' => 'Chrome', 'safari' => 'Safari', 'opera' => 'Opera', 'opr' => 'Opera'
        );
        
        foreach ($browsers as $pattern => $name) {
            if (strpos($user_agent_lower, $pattern) !== false) {
                if ($name === 'Chrome' && (strpos($user_agent_lower, 'edge') !== false || strpos($user_agent_lower, 'edg') !== false)) {
                    return 'Edge';
                }
                return $name;
            }
        }
        
        return 'Other';
    }

    public static function log_push($url, $platform, $status, $message = '') {
        global $wpdb;
        $db = XYSEO_Pro_Database::get_instance();
        
        $wpdb->insert(
            $db->get_table('push_log'),
            array('page_url' => $url, 'engine_name' => $platform, 'push_status' => $status ? 1 : 0, 'response_msg' => $message, 'log_timestamp' => current_time('mysql')),
            array('%s', '%s', '%d', '%s', '%s')
        );
    }

    public static function log_spider_visit($url, $spider_name, $ip = '', $user_agent = '') {
        global $wpdb;
        $db = XYSEO_Pro_Database::get_instance();
        
        $wpdb->insert(
            $db->get_table('spider_logs'),
            array('spider_identifier' => $spider_name, 'visited_page' => $url, 'client_ip' => $ip, 'user_agent_str' => $user_agent, 'http_status' => 200, 'visit_time' => current_time('mysql')),
            array('%s', '%s', '%s', '%s', '%d', '%s')
        );
    }

    public static function log_traffic($url, $referrer = '', $ip = '', $user_agent = '') {
        global $wpdb;
        $db = XYSEO_Pro_Database::get_instance();
        
        $device_type = self::get_device_type($user_agent);
        
        $is_new = 0;
        if (!empty($ip)) {
            $exists = $wpdb->get_var($wpdb->prepare("SELECT record_id FROM {$db->get_table('traffic')} WHERE visitor_ip = %s AND DATE(record_time) = CURDATE() LIMIT 1", $ip));
            $is_new = $exists ? 0 : 1;
        }
        
        $wpdb->insert(
            $db->get_table('traffic'),
            array('page_url' => $url, 'referrer_url' => $referrer, 'visitor_ip' => $ip, 'agent_string' => $user_agent, 'device_category' => $device_type, 'is_first_visit' => $is_new, 'record_time' => current_time('mysql')),
            array('%s', '%s', '%s', '%s', '%s', '%d', '%s')
        );
    }

    /**
     * 安全的远程HTTP请求
     * 
     * @param string $url 请求URL
     * @param array $args 请求参数
     * @return array 包含 success, code, body, message 的数组
     * @修复: 默认启用SSL验证，增强安全性
     */
    public static function safe_remote_request($url, $args = array()) {
        // 验证URL格式
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            return array(
                'success' => false,
                'code' => 0,
                'body' => '',
                'message' => __('URL格式无效', 'xyseo-pro')
            );
        }
        
        // 检查URL协议，只允许http和https
        $parsed_url = wp_parse_url($url);
        if (!isset($parsed_url['scheme']) || !in_array($parsed_url['scheme'], array('http', 'https'), true)) {
            return array(
                'success' => false,
                'code' => 0,
                'body' => '',
                'message' => __('不支持的URL协议', 'xyseo-pro')
            );
        }
        
        $defaults = array(
            'timeout' => 15,
            'sslverify' => true, // 修复: 默认启用SSL验证
            'user-agent' => 'XYSEO Pro/' . XYSEO_PRO_VERSION
        );
        
        // 合并参数，但不强制覆盖 headers
        $args = wp_parse_args($args, $defaults);
        
        // 只有在没有设置 Content-Type 时才设置默认值
        if (!isset($args['headers'])) {
            $args['headers'] = array();
        }
        if (!isset($args['headers']['Content-Type'])) {
            // 根据 body 类型自动判断 Content-Type
            if (isset($args['body'])) {
                if (is_array($args['body'])) {
                    $args['headers']['Content-Type'] = 'application/x-www-form-urlencoded';
                } elseif (is_string($args['body']) && self::is_json($args['body'])) {
                    $args['headers']['Content-Type'] = 'application/json; charset=utf-8';
                }
            }
        }
        
        $response = wp_remote_post($url, $args);
        
        if (is_wp_error($response)) {
            return array(
                'success' => false, 
                'code' => 0,
                'body' => '',
                'message' => $response->get_error_message()
            );
        }
        
        $body = wp_remote_retrieve_body($response);
        $code = wp_remote_retrieve_response_code($response);
        
        return array(
            'success' => $code >= 200 && $code < 300, 
            'code' => $code, 
            'body' => $body,
            'message' => $code >= 200 && $code < 300 ? '' : sprintf(__('HTTP错误: %d', 'xyseo-pro'), $code)
        );
    }
    
    /**
     * 检查字符串是否为有效的JSON
     * 
     * @param string $string 要检查的字符串
     * @return bool 是否为JSON
     */
    public static function is_json($string) {
        if (!is_string($string)) {
            return false;
        }
        json_decode($string);
        return json_last_error() === JSON_ERROR_NONE;
    }

    public static function cleanup_old_logs($days = 30) {
        $db = XYSEO_Pro_Database::get_instance();
        $db->cleanup_old_logs();
    }

    public static function random_string($length = 10) {
        $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $string = '';
        for ($i = 0; $i < $length; $i++) {
            $string .= $characters[rand(0, strlen($characters) - 1)];
        }
        return $string;
    }

    public static function format_filesize($bytes) {
        $units = array('B', 'KB', 'MB', 'GB', 'TB');
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= pow(1024, $pow);
        return round($bytes, 2) . ' ' . $units[$pow];
    }

    public static function time_ago($time) {
        $time = strtotime($time);
        $diff = time() - $time;
        
        if ($diff < 60) return '刚刚';
        if ($diff < 3600) return floor($diff / 60) . '分钟前';
        if ($diff < 86400) return floor($diff / 3600) . '小时前';
        if ($diff < 2592000) return floor($diff / 86400) . '天前';
        if ($diff < 31536000) return floor($diff / 2592000) . '个月前';
        return floor($diff / 31536000) . '年前';
    }

    public static function validate_url($url) {
        return filter_var($url, FILTER_VALIDATE_URL) !== false;
    }

    public static function truncate_string($string, $length = 100, $suffix = '...') {
        if (mb_strlen($string) <= $length) {
            return $string;
        }
        return mb_substr($string, 0, $length) . $suffix;
    }

    public static function get_user_agent() {
        return isset($_SERVER['HTTP_USER_AGENT']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT'])) : '';
    }

    public static function is_https() {
        if (isset($_SERVER['HTTPS']) && 'on' === strtolower($_SERVER['HTTPS'])) {
            return true;
        }
        if (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && 'https' === $_SERVER['HTTP_X_FORWARDED_PROTO']) {
            return true;
        }
        return false;
    }

    public static function get_current_url() {
        $protocol = self::is_https() ? 'https://' : 'http://';
        $host = isset($_SERVER['HTTP_HOST']) ? sanitize_text_field($_SERVER['HTTP_HOST']) : '';
        $path = isset($_SERVER['REQUEST_URI']) ? sanitize_text_field($_SERVER['REQUEST_URI']) : '';
        return $protocol . $host . $path;
    }
}
