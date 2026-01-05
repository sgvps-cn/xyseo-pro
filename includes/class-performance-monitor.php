<?php
defined('ABSPATH') || exit;

class XYSEO_Pro_Performance_Monitor {
    
    private static $instance = null;
    private $metrics = array();
    private $timers = array();
    private $memory = array();
    private $queries = array();
    private $enabled = false;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        $this->enabled = XYSEO_PRO_DEBUG;
        
        if ($this->enabled) {
            // 监控数据库查询
            add_action('shutdown', array($this, 'collect_query_stats'));
        }
    }
    
    public function start_timer($name) {
        if (!$this->enabled) {
            return;
        }
        
        $this->timers[$name] = array(
            'start' => microtime(true),
            'memory_start' => memory_get_usage()
        );
    }
    
    public function stop_timer($name) {
        if (!$this->enabled || !isset($this->timers[$name])) {
            return 0;
        }
        
        $end = microtime(true);
        $memory_end = memory_get_usage();
        
        $timer = $this->timers[$name];
        $duration = $end - $timer['start'];
        $memory_used = $memory_end - $timer['memory_start'];
        
        $this->metrics[$name] = array(
            'duration' => $duration,
            'memory_used' => $memory_used,
            'memory_start' => $timer['memory_start'],
            'memory_end' => $memory_end,
            'time' => current_time('mysql')
        );
        
        unset($this->timers[$name]);
        
        return $duration;
    }
    
    public function record_metric($name, $value) {
        if (!$this->enabled) {
            return;
        }
        
        $this->metrics[$name] = array(
            'value' => $value,
            'time' => current_time('mysql')
        );
    }
    
    public function record_memory($label) {
        if (!$this->enabled) {
            return;
        }
        
        $this->memory[] = array(
            'label' => $label,
            'usage' => memory_get_usage(),
            'peak' => memory_get_peak_usage(),
            'time' => current_time('mysql')
        );
    }
    
    public function get_metric($name = null) {
        if ($name) {
            return isset($this->metrics[$name]) ? $this->metrics[$name] : null;
        }
        return $this->metrics;
    }
    
    public function get_memory_records() {
        return $this->memory;
    }
    
    public function collect_query_stats() {
        if (!$this->enabled) {
            return;
        }
        
        global $wpdb;
        
        $this->queries = array(
            'total' => $wpdb->num_queries,
            'queries' => $wpdb->queries,
            'time' => $wpdb->timer_stop()
        );
    }
    
    public function get_query_stats() {
        return $this->queries;
    }
    
    public function get_performance_report() {
        $report = array(
            'metrics' => $this->metrics,
            'memory' => $this->memory,
            'queries' => $this->queries,
            'summary' => array(
                'total_metrics' => count($this->metrics),
                'total_memory_records' => count($this->memory),
                'total_queries' => isset($this->queries['total']) ? $this->queries['total'] : 0
            )
        );
        
        return $report;
    }
    
    public function clear() {
        $this->metrics = array();
        $this->timers = array();
        $this->memory = array();
        $this->queries = array();
    }
    
    public function enable() {
        $this->enabled = true;
    }
    
    public function disable() {
        $this->enabled = false;
    }
    
    public function is_enabled() {
        return $this->enabled;
    }
}
