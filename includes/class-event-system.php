<?php
defined('ABSPATH') || exit;

class XYSEO_Pro_Event_System {
    
    private static $instance = null;
    private $listeners = array();
    private $once_listeners = array();
    private $history = array();
    private $max_history = 100;
    private $enable_history = false;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {}
    
    public function listen($event, $callback, $priority = 10) {
        if (!isset($this->listeners[$event])) {
            $this->listeners[$event] = array();
        }
        
        $this->listeners[$event][] = array(
            'callback' => $callback,
            'priority' => $priority
        );
        
        // 按优先级排序
        usort($this->listeners[$event], function($a, $b) {
            return $a['priority'] - $b['priority'];
        });
    }
    
    public function once($event, $callback) {
        if (!isset($this->once_listeners[$event])) {
            $this->once_listeners[$event] = array();
        }
        
        $this->once_listeners[$event][] = $callback;
    }
    
    public function trigger($event, $data = null, $async = false) {
        if ($async) {
            wp_schedule_single_event(time(), 'xyseo_pro_async_event', array($event, $data));
            return;
        }
        
        // 记录事件历史
        if ($this->enable_history) {
            $this->record_history($event, $data);
        }
        
        // 触发一次性监听器
        if (isset($this->once_listeners[$event])) {
            foreach ($this->once_listeners[$event] as $callback) {
                call_user_func($callback, $data);
            }
            unset($this->once_listeners[$event]);
        }
        
        // 触发普通监听器
        if (isset($this->listeners[$event])) {
            foreach ($this->listeners[$event] as $listener) {
                call_user_func($listener['callback'], $data);
            }
        }
        
        // 触发WordPress钩子
        do_action('xyseo_pro_event_' . $event, $data);
    }
    
    public function remove_listener($event, $callback = null) {
        if (!isset($this->listeners[$event])) {
            return;
        }
        
        if (null === $callback) {
            unset($this->listeners[$event]);
            return;
        }
        
        $this->listeners[$event] = array_filter(
            $this->listeners[$event],
            function($listener) use ($callback) {
                return $listener['callback'] !== $callback;
            }
        );
    }
    
    private function record_history($event, $data) {
        $this->history[] = array(
            'event' => $event,
            'data' => $data,
            'time' => current_time('mysql')
        );
        
        // 限制历史记录数量
        if (count($this->history) > $this->max_history) {
            array_shift($this->history);
        }
    }
    
    public function get_history($event = null, $limit = null) {
        if ($event) {
            $history = array_filter($this->history, function($item) use ($event) {
                return $item['event'] === $event;
            });
        } else {
            $history = $this->history;
        }
        
        if ($limit) {
            $history = array_slice($history, -$limit);
        }
        
        return $history;
    }
    
    public function clear_history() {
        $this->history = array();
    }
    
    public function enable_history() {
        $this->enable_history = true;
    }
    
    public function disable_history() {
        $this->enable_history = false;
    }
    
    public function get_listened_events() {
        return array_keys($this->listeners);
    }
    
    public function has_listeners($event) {
        return isset($this->listeners[$event]) && !empty($this->listeners[$event]);
    }
    
    public function get_listener_count($event) {
        if (!isset($this->listeners[$event])) {
            return 0;
        }
        
        return count($this->listeners[$event]);
    }
}

// 定义标准事件常量
define('XYSEO_PRO_EVENT_POST_PUBLISHED', 'post_published');
define('XYSEO_PRO_EVENT_POST_UPDATED', 'post_updated');
define('XYSEO_PRO_EVENT_POST_DELETED', 'post_deleted');
define('XYSEO_PRO_EVENT_SITEMAT_GENERATED', 'sitemap_generated');
define('XYSEO_PRO_EVENT_PUSH_SUCCESS', 'push_success');
define('XYSEO_PRO_EVENT_PUSH_FAILED', 'push_failed');
define('XYSEO_PRO_EVENT_SPIDER_VISIT', 'spider_visit');
define('XYSEO_PRO_EVENT_TRAFFIC_RECORDED', 'traffic_recorded');
define('XYSEO_PRO_EVENT_SETTINGS_UPDATED', 'settings_updated');
define('XYSEO_PRO_EVENT_MODULE_ACTIVATED', 'module_activated');
define('XYSEO_PRO_EVENT_MODULE_DEACTIVATED', 'module_deactivated');
