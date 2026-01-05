<?php
/**
 * Plugin Name: 星耀云SEO专业版
 * Plugin URI: https://github.com/sgvps-cn
 * Description: 全新架构的WordPress SEO优化插件，支持搜索引擎推送、站点地图生成、元数据管理、内链优化、死链检测、蜘蛛追踪等核心功能。完美兼容PHP 7.2+和MySQL 5.6+环境。
 * Version: 3.1.0
 * Author: 星耀云
 * Author URI: https://www.sgvps.cn
 * License: GPLv2
 * Text Domain: xyseo-pro
 * Requires PHP: 7.2
 * Requires at least: 5.0
 */

defined('ABSPATH') || exit;

if (version_compare(PHP_VERSION, '7.2.0', '<')) {
    add_action('admin_notices', function() {
        echo '<div class="error"><p><strong>星耀云SEO专业版</strong> 需要PHP 7.2或更高版本。当前版本: ' . PHP_VERSION . '</p></div>';
    });
    return;
}

define('XYSEO_PRO_VERSION', '3.1.0');
define('XYSEO_PRO_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('XYSEO_PRO_PLUGIN_URL', plugin_dir_url(__FILE__));
define('XYSEO_PRO_PLUGIN_BASENAME', plugin_basename(__FILE__));

spl_autoload_register(function($class_name) {
    if (strpos($class_name, 'XYSEO_Pro_') !== 0) {
        return;
    }

    $class_file = str_replace('_', '-', strtolower($class_name));
    $class_file = str_replace('xyseo-pro-', '', $class_file);
    
    $file_path = XYSEO_PRO_PLUGIN_DIR . 'includes/class-' . $class_file . '.php';

    if (file_exists($file_path)) {
        require_once $file_path;
    }
});

class XYSEO_Pro_Plugin {
    
    private static $instance = null;
    private $module_manager = null;
    private $event_system = null;
    private $data_manager = null;
    private $error_handler = null;
    private $performance_monitor = null;
    private $modules = array();

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        $this->define_constants();
        $this->sync_timezone_by_ip(); // [新增] 根据IP自动同步时区
        $this->load_core_systems();
        $this->load_modules();
        $this->register_hooks();
        $this->init_integrations();
    }
    
    /**
     * [新增] 根据服务器IP自动同步时区
     * 使用免费的IP地理位置API获取时区信息
     */
    private function sync_timezone_by_ip() {
        // 检查是否已经同步过时区（缓存24小时）
        $cached_timezone = get_transient('xyseo_pro_auto_timezone');
        if ($cached_timezone !== false) {
            if (!empty($cached_timezone) && $cached_timezone !== 'failed' && $cached_timezone !== 'local') {
                date_default_timezone_set($cached_timezone);
            } elseif ($cached_timezone === 'local') {
                // 本地环境，使用WordPress设置
                $this->apply_wordpress_timezone();
            }
            return;
        }
        
        // 获取服务器公网IP（优先使用公网IP来获取准确时区）
        $server_ip = $this->get_external_ip();
        
        // 如果无法获取公网IP，尝试获取服务器IP
        if (empty($server_ip)) {
            $server_ip = $this->get_server_ip();
        }
        
        // 本地开发环境检测
        if (empty($server_ip) || $server_ip === '127.0.0.1' || 
            strpos($server_ip, '192.168.') === 0 || 
            strpos($server_ip, '10.') === 0 ||
            strpos($server_ip, '172.') === 0) {
            // 本地开发环境，使用WordPress设置的时区
            $this->apply_wordpress_timezone();
            set_transient('xyseo_pro_auto_timezone', 'local', DAY_IN_SECONDS);
            return;
        }
        
        // 通过IP获取时区
        $timezone = $this->get_timezone_by_ip($server_ip);
        
        if ($timezone && $this->is_valid_timezone($timezone)) {
            date_default_timezone_set($timezone);
            set_transient('xyseo_pro_auto_timezone', $timezone, DAY_IN_SECONDS);
            
            // 记录日志
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log(sprintf('XYSEO Pro: 时区已同步为 %s (IP: %s)', $timezone, $server_ip));
            }
        } else {
            // 获取失败，使用WordPress设置
            $this->apply_wordpress_timezone();
            set_transient('xyseo_pro_auto_timezone', 'failed', HOUR_IN_SECONDS); // 失败时1小时后重试
        }
    }
    
    /**
     * 应用WordPress设置的时区
     */
    private function apply_wordpress_timezone() {
        $wp_timezone = get_option('timezone_string');
        if (!empty($wp_timezone)) {
            date_default_timezone_set($wp_timezone);
        } else {
            // 使用UTC偏移量
            $gmt_offset = get_option('gmt_offset', 0);
            if ($gmt_offset != 0) {
                $timezone = $this->offset_to_timezone($gmt_offset);
                if ($timezone) {
                    date_default_timezone_set($timezone);
                }
            }
        }
    }
    
    /**
     * 获取服务器IP地址
     */
    private function get_server_ip() {
        // 优先使用服务器IP
        if (!empty($_SERVER['SERVER_ADDR'])) {
            return $_SERVER['SERVER_ADDR'];
        }
        
        // 尝试获取本机IP
        $hostname = gethostname();
        if ($hostname) {
            $ip = gethostbyname($hostname);
            if ($ip && $ip !== $hostname) {
                return $ip;
            }
        }
        
        // 尝试通过外部服务获取公网IP
        $external_ip = $this->get_external_ip();
        if ($external_ip) {
            return $external_ip;
        }
        
        return '';
    }
    
    /**
     * 获取外部公网IP
     */
    private function get_external_ip() {
        $services = array(
            'https://api.ipify.org',
            'https://icanhazip.com',
            'https://ipecho.net/plain'
        );
        
        foreach ($services as $service) {
            $response = wp_remote_get($service, array(
                'timeout' => 3,
                'sslverify' => false
            ));
            
            if (!is_wp_error($response)) {
                $ip = trim(wp_remote_retrieve_body($response));
                if (filter_var($ip, FILTER_VALIDATE_IP)) {
                    return $ip;
                }
            }
        }
        
        return '';
    }
    
    /**
     * 通过IP获取时区
     */
    private function get_timezone_by_ip($ip) {
        // 使用多个免费API作为备选
        $apis = array(
            'http://ip-api.com/json/' . $ip . '?fields=timezone',
            'https://ipapi.co/' . $ip . '/timezone/',
            'http://worldtimeapi.org/api/ip/' . $ip
        );
        
        // 首选 ip-api.com（免费且稳定）
        $response = wp_remote_get($apis[0], array(
            'timeout' => 5,
            'sslverify' => false
        ));
        
        if (!is_wp_error($response)) {
            $body = wp_remote_retrieve_body($response);
            $data = json_decode($body, true);
            if (!empty($data['timezone'])) {
                return $data['timezone'];
            }
        }
        
        // 备选 ipapi.co
        $response = wp_remote_get($apis[1], array(
            'timeout' => 5,
            'sslverify' => false
        ));
        
        if (!is_wp_error($response)) {
            $timezone = trim(wp_remote_retrieve_body($response));
            if ($this->is_valid_timezone($timezone)) {
                return $timezone;
            }
        }
        
        // 备选 worldtimeapi.org
        $response = wp_remote_get($apis[2], array(
            'timeout' => 5,
            'sslverify' => false
        ));
        
        if (!is_wp_error($response)) {
            $body = wp_remote_retrieve_body($response);
            $data = json_decode($body, true);
            if (!empty($data['timezone'])) {
                return $data['timezone'];
            }
        }
        
        return '';
    }
    
    /**
     * 验证时区是否有效
     */
    private function is_valid_timezone($timezone) {
        if (empty($timezone)) {
            return false;
        }
        
        $valid_timezones = timezone_identifiers_list();
        return in_array($timezone, $valid_timezones);
    }
    
    /**
     * 将UTC偏移量转换为时区字符串
     */
    private function offset_to_timezone($offset) {
        $offset = floatval($offset);
        
        // 常见时区映射
        $timezone_map = array(
            8 => 'Asia/Shanghai',      // 中国
            9 => 'Asia/Tokyo',         // 日本
            -5 => 'America/New_York',  // 美东
            -8 => 'America/Los_Angeles', // 美西
            0 => 'UTC',
            1 => 'Europe/Paris',
            5.5 => 'Asia/Kolkata',     // 印度
            7 => 'Asia/Bangkok',       // 泰国
            -3 => 'America/Sao_Paulo', // 巴西
        );
        
        if (isset($timezone_map[$offset])) {
            return $timezone_map[$offset];
        }
        
        // 默认返回Asia/Shanghai（中国时区）
        return 'Asia/Shanghai';
    }

    private function define_constants() {
        if (!defined('XYSEO_PRO_DEBUG')) {
            define('XYSEO_PRO_DEBUG', defined('WP_DEBUG') && WP_DEBUG);
        }
    }

    private function load_core_systems() {
        require_once XYSEO_PRO_PLUGIN_DIR . 'includes/interface-module.php';
        require_once XYSEO_PRO_PLUGIN_DIR . 'includes/class-event-system.php';
        require_once XYSEO_PRO_PLUGIN_DIR . 'includes/class-data-manager.php';
        require_once XYSEO_PRO_PLUGIN_DIR . 'includes/class-module-manager.php';
        require_once XYSEO_PRO_PLUGIN_DIR . 'includes/class-error-handler.php';
        require_once XYSEO_PRO_PLUGIN_DIR . 'includes/class-performance-monitor.php';
        require_once XYSEO_PRO_PLUGIN_DIR . 'includes/class-cache.php';

        if (is_admin()) {
            require_once XYSEO_PRO_PLUGIN_DIR . 'admin/class-admin.php';
        }

        $this->event_system = XYSEO_Pro_Event_System::get_instance();
        $this->data_manager = XYSEO_Pro_Data_Manager::get_instance();
        $this->module_manager = XYSEO_Pro_Module_Manager::get_instance();
        $this->error_handler = XYSEO_Pro_Error_Handler::get_instance();
        $this->performance_monitor = XYSEO_Pro_Performance_Monitor::get_instance();
    }

    private function load_modules() {
        $modules = array(
            'database' => 'XYSEO_Pro_Database',
            'common' => 'XYSEO_Pro_Common',
            'pusher' => 'XYSEO_Pro_Pusher',
            'sitemap' => 'XYSEO_Pro_Sitemap',
            'metadata' => 'XYSEO_Pro_Metadata',
            'internal_links' => 'XYSEO_Pro_Internal_Links',
            'tracker' => 'XYSEO_Pro_Tracker',
            'seo_analyzer' => 'XYSEO_Pro_SEO_Analyzer',
            'schema' => 'XYSEO_Pro_Schema',
            'link_checker' => 'XYSEO_Pro_Link_Checker'
        );

        foreach ($modules as $name => $class_name) {
            if (class_exists($class_name)) {
                $this->modules[$name] = $class_name::get_instance();
            }
        }

        if (is_admin() && class_exists('XYSEO_Pro_Admin')) {
            $this->modules['admin'] = XYSEO_Pro_Admin::get_instance();
        }
    }

    private function register_hooks() {
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));

        add_action('plugins_loaded', array($this, 'setup_i18n'));
        add_action('init', array($this, 'initialize'));

        add_action('xyseo_pro_hourly_task', array($this->get_module('pusher'), 'execute_scheduled_push'));
        add_action('xyseo_pro_daily_task', array($this->get_module('sitemap'), 'regenerate'));
        add_action('xyseo_pro_cleanup_task', array($this->get_module('database'), 'cleanup_old_logs'));
        
        // [新增] 站点地图自动重新生成的cron钩子
        add_action('xyseo_pro_regenerate_sitemap_cron', array($this, 'do_regenerate_sitemap'));

        add_filter('plugin_auto_update_setting_html', array($this, 'remove_auto_update_option'), 10, 3);
        add_filter('plugin_auto_update_debug_info', '__return_empty_array');
        
        add_action('save_post', array($this, 'clear_cache_on_post_save'), 20);
        add_action('deleted_post', array($this, 'clear_cache_on_post_delete'));
        add_action('switch_theme', array($this, 'clear_all_cache'));
    }

    public function clear_cache_on_post_save($post_id) {
        if (wp_is_post_revision($post_id) || wp_is_post_autosave($post_id)) {
            return;
        }
        
        XYSEO_Pro_Cache::delete('sitemap_content');
        XYSEO_Pro_Cache::clear_type('traffic');
        XYSEO_Pro_Cache::clear_type('spider');
    }

    public function clear_cache_on_post_delete($post_id) {
        XYSEO_Pro_Cache::delete('sitemap_content');
    }

    public function clear_all_cache() {
        XYSEO_Pro_Cache::flush();
    }
    
    /**
     * [新增] 执行站点地图重新生成
     * 由cron任务调用，实现异步更新
     */
    public function do_regenerate_sitemap() {
        $sitemap = $this->get_module('sitemap');
        if ($sitemap) {
            $sitemap->regenerate();
        }
    }

    public function remove_auto_update_option($html, $plugin_file, $plugin_data) {
        if ($plugin_file === XYSEO_PRO_PLUGIN_BASENAME) {
            return '';
        }
        return $html;
    }

    private function init_integrations() {
        foreach ($this->modules as $module) {
            if (method_exists($module, 'initialize')) {
                $module->initialize();
            }
        }
    }

    public function setup_i18n() {
        $settings = get_option('xyseo_pro_settings', array());
        $plugin_locale = isset($settings['plugin_language']) ? $settings['plugin_language'] : '';
        
        if (!empty($plugin_locale)) {
            $locale = $plugin_locale;
        } else {
            $locale = determine_locale();
        }
        
        $mofile = XYSEO_PRO_PLUGIN_DIR . 'languages/xyseo-pro-' . $locale . '.mo';
        
        if (file_exists($mofile)) {
            load_textdomain('xyseo-pro', $mofile);
        } else {
            load_plugin_textdomain('xyseo-pro', false, dirname(XYSEO_PRO_PLUGIN_BASENAME) . '/languages');
        }
    }

    public function initialize() {
        do_action('xyseo_pro_initialized', $this);
    }

    public function activate() {
        $database = $this->get_module('database');
        if ($database) {
            $database->create_tables();
            $database->set_default_options();
            $database->schedule_cron_jobs();
        }
        flush_rewrite_rules();
    }

    public function deactivate() {
        $database = $this->get_module('database');
        if ($database) {
            $database->remove_cron_jobs();
        }
        flush_rewrite_rules();
    }

    public static function get_setting($key, $default = null) {
        $settings = get_option('xyseo_pro_settings', array());
        return isset($settings[$key]) ? $settings[$key] : $default;
    }

    public static function update_setting($key, $value) {
        $settings = get_option('xyseo_pro_settings', array());
        $settings[$key] = $value;
        $result = update_option('xyseo_pro_settings', $settings);
        
        $instance = self::get_instance();
        if ($instance->event_system) {
            $instance->event_system->trigger('settings_updated', array(
                'key' => $key,
                'value' => $value
            ));
        }
        
        return $result;
    }

    public function get_module_manager() {
        return $this->module_manager;
    }

    public function get_event_system() {
        return $this->event_system;
    }

    public function get_data_manager() {
        return $this->data_manager;
    }

    public function get_error_handler() {
        return $this->error_handler;
    }

    public function get_performance_monitor() {
        return $this->performance_monitor;
    }

    public function get_module($name) {
        if ($this->module_manager) {
            return $this->module_manager->get_module($name);
        }
        return isset($this->modules[$name]) ? $this->modules[$name] : null;
    }
}

function xyseo_pro() {
    return XYSEO_Pro_Plugin::get_instance();
}

add_action('plugins_loaded', 'xyseo_pro');

add_filter('plugin_row_meta', 'xyseo_pro_modify_plugin_meta', 10, 2);

function xyseo_pro_modify_plugin_meta($plugin_meta, $plugin_file) {
    if ($plugin_file === XYSEO_PRO_PLUGIN_BASENAME) {
        foreach ($plugin_meta as $key => $meta) {
            if (is_string($meta) && strpos($meta, '查看详情') !== false) {
                unset($plugin_meta[$key]);
                $plugin_meta[$key] = '<a href="https://github.com/sgvps-cn" target="_blank">访问插件主页</a>';
                break;
            }
        }
    }
    return $plugin_meta;
}
