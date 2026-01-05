<?php
defined('ABSPATH') || exit;

class XYSEO_Pro_Module_Manager {
    
    private static $instance = null;
    private $modules = array();
    private $load_order = array(
        'database',
        'common',
        'metadata',
        'sitemap',
        'pusher',
        'internal_links',
        'tracker'
    );
    private $listeners = array();
    private $data_providers = array();
    private $cache = array();
    private $initialized = false;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        // 注册初始化钩子
        add_action('plugins_loaded', array($this, 'initialize'), 5);
    }
    
    public function initialize() {
        if ($this->initialized) {
            return;
        }
        
        // 定义所有模块
        $this->define_modules();
        
        // 按顺序加载模块
        $this->load_modules();
        
        // 验证模块依赖
        $this->validate_dependencies();
        
        // 注册模块监听器
        $this->register_listeners();
        
        // 注册数据提供者
        $this->register_data_providers();
        
        // 初始化所有模块
        $this->initialize_modules();
        
        // 触发初始化完成事件
        do_action('xyseo_pro_modules_initialized', $this);
        
        $this->initialized = true;
    }
    
    private function define_modules() {
        $this->modules = array(
            'database' => array(
                'class' => 'XYSEO_Pro_Database',
                'file' => 'class-database.php',
                'required' => true,
                'name' => '数据库管理',
                'description' => '负责数据表创建、选项管理和定时任务调度'
            ),
            'common' => array(
                'class' => 'XYSEO_Pro_Common',
                'file' => 'class-common.php',
                'required' => true,
                'name' => '通用工具',
                'description' => '提供各种辅助函数和工具方法'
            ),
            'metadata' => array(
                'class' => 'XYSEO_Pro_Metadata',
                'file' => 'class-metadata.php',
                'required' => false,
                'name' => '元数据管理',
                'description' => '管理文章和分类的SEO元数据'
            ),
            'sitemap' => array(
                'class' => 'XYSEO_Pro_Sitemap',
                'file' => 'class-sitemap.php',
                'required' => false,
                'name' => '站点地图',
                'description' => '自动生成XML站点地图'
            ),
            'pusher' => array(
                'class' => 'XYSEO_Pro_Pusher',
                'file' => 'class-pusher.php',
                'required' => false,
                'name' => '推送系统',
                'description' => '向搜索引擎推送URL'
            ),
            'internal_links' => array(
                'class' => 'XYSEO_Pro_Internal_Links',
                'file' => 'class-internal-links.php',
                'required' => false,
                'name' => '内链优化',
                'description' => '自动关键词内链'
            ),
            'tracker' => array(
                'class' => 'XYSEO_Pro_Tracker',
                'file' => 'class-tracker.php',
                'required' => false,
                'name' => '追踪统计',
                'description' => '蜘蛛追踪和流量统计'
            )
        );
    }
    
    private function load_modules() {
        foreach ($this->load_order as $module_name) {
            if (!isset($this->modules[$module_name])) {
                continue;
            }
            
            $module = $this->modules[$module_name];
            $file_path = XYSEO_PRO_PLUGIN_DIR . 'includes/' . $module['file'];
            
            // 加载模块文件
            if (file_exists($file_path)) {
                require_once $file_path;
                
                // 检查类是否存在
                if (class_exists($module['class'])) {
                    $instance = $module['class']::get_instance();
                    $this->modules[$module_name]['instance'] = $instance;
                    $this->modules[$module_name]['loaded'] = true;
                }
            }
        }
    }
    
    private function validate_dependencies() {
        $missing = array();
        
        foreach ($this->modules as $name => $module) {
            if (!$module['loaded'] && $module['required']) {
                $missing[] = $module['name'];
            }
        }
        
        if (!empty($missing)) {
            $this->add_error('module_missing', 
                '缺少必需模块: ' . implode(', ', $missing)
            );
        }
    }
    
    private function register_listeners() {
        foreach ($this->modules as $name => $module) {
            if (!isset($module['instance'])) {
                continue;
            }
            
            $instance = $module['instance'];
            
            if ($instance instanceof XYSEO_Pro_Module_Listener_Interface) {
                $events = $instance->get_listened_events();
                
                foreach ($events as $event) {
                    if (!isset($this->listeners[$event])) {
                        $this->listeners[$event] = array();
                    }
                    $this->listeners[$event][] = $instance;
                }
            }
        }
    }
    
    private function register_data_providers() {
        foreach ($this->modules as $name => $module) {
            if (!isset($module['instance'])) {
                continue;
            }
            
            $instance = $module['instance'];
            
            if ($instance instanceof XYSEO_Pro_Module_Data_Provider_Interface) {
                $data_keys = $instance->get_provided_data();
                
                foreach ($data_keys as $key) {
                    $this->data_providers[$key] = $instance;
                }
            }
        }
    }
    
    private function initialize_modules() {
        foreach ($this->modules as $name => $module) {
            if (!isset($module['instance'])) {
                continue;
            }
            
            $instance = $module['instance'];
            
            if (method_exists($instance, 'initialize')) {
                $instance->initialize();
            }
        }
    }
    
    public function trigger_event($event, $data = null) {
        if (!isset($this->listeners[$event])) {
            return;
        }
        
        foreach ($this->listeners[$event] as $listener) {
            $listener->on_event($event, $data);
        }
        
        // 触发WordPress钩子
        do_action('xyseo_pro_event_' . $event, $data);
    }
    
    public function get_module_data($key) {
        if (!isset($this->data_providers[$key])) {
            return null;
        }
        
        // 检查缓存
        if (isset($this->cache['data'][$key])) {
            return $this->cache['data'][$key];
        }
        
        $data = $this->data_providers[$key]->provide_data($key);
        $this->cache['data'][$key] = $data;
        
        return $data;
    }
    
    public function get_module($name) {
        if (!isset($this->modules[$name]['instance'])) {
            return null;
        }
        
        return $this->modules[$name]['instance'];
    }
    
    public function get_all_modules() {
        return $this->modules;
    }
    
    public function get_loaded_modules() {
        $loaded = array();
        
        foreach ($this->modules as $name => $module) {
            if (isset($module['instance'])) {
                $loaded[$name] = $module;
            }
        }
        
        return $loaded;
    }
    
    public function is_module_loaded($name) {
        return isset($this->modules[$name]['instance']);
    }
    
    public function is_module_enabled($name) {
        $setting = XYSEO_Pro_Plugin::get_setting('enable_' . $name, true);
        return $setting && $this->is_module_loaded($name);
    }
    
    public function call_module_api($module_name, $method, $args = array()) {
        $module = $this->get_module($module_name);
        
        if (!$module) {
            return new WP_Error('module_not_found', 
                "模块 '{$module_name}' 未加载"
            );
        }
        
        if ($module instanceof XYSEO_Pro_Module_API_Interface) {
            return $module->call($method, $args);
        }
        
        if (method_exists($module, $method)) {
            return call_user_func_array(array($module, $method), $args);
        }
        
        return new WP_Error('method_not_found', 
            "方法 '{$method}' 不存在"
        );
    }
    
    public function activate_modules() {
        foreach ($this->modules as $name => $module) {
            if (!isset($module['instance'])) {
                continue;
            }
            
            $instance = $module['instance'];
            
            if (method_exists($instance, 'activate')) {
                $instance->activate();
            }
        }
    }
    
    public function deactivate_modules() {
        foreach ($this->modules as $name => $module) {
            if (!isset($module['instance'])) {
                continue;
            }
            
            $instance = $module['instance'];
            
            if (method_exists($instance, 'deactivate')) {
                $instance->deactivate();
            }
        }
    }
    
    public function get_module_info($name) {
        if (!isset($this->modules[$name])) {
            return null;
        }
        
        $module = $this->modules[$name];
        
        return array(
            'name' => $module['name'],
            'description' => $module['description'],
            'loaded' => isset($module['loaded']) ? $module['loaded'] : false,
            'enabled' => $this->is_module_enabled($name),
            'required' => $module['required']
        );
    }
    
    public function clear_cache() {
        $this->cache = array();
    }
    
    private function add_error($code, $message) {
        if (function_exists('add_settings_error')) {
            add_settings_error('xyseo_pro', $code, $message, 'error');
        }
    }
}
