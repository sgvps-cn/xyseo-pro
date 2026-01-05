<?php
defined('ABSPATH') || exit;

class XYSEO_Pro_Error_Handler {
    
    private static $instance = null;
    private $errors = array();
    private $error_level = E_ALL;
    private $log_errors = true;
    private $display_errors = false;
    private $error_counts = array();
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        $this->error_level = XYSEO_PRO_DEBUG ? E_ALL : 0;
        $this->display_errors = XYSEO_PRO_DEBUG;
        
        // 注册错误处理
        set_error_handler(array($this, 'handle_error'));
        set_exception_handler(array($this, 'handle_exception'));
        register_shutdown_function(array($this, 'handle_shutdown'));
    }
    
    public function handle_error($errno, $errstr, $errfile, $errline) {
        if (!($errno & $this->error_level)) {
            return false;
        }
        
        $error = array(
            'code' => $errno,
            'message' => $errstr,
            'file' => $errfile,
            'line' => $errline,
            'type' => $this->get_error_type($errno),
            'time' => current_time('mysql'),
            'backtrace' => $this->get_backtrace()
        );
        
        $this->log_error($error);
        
        if ($this->display_errors) {
            $this->display_error($error);
        }
        
        return true;
    }
    
    public function handle_exception($exception) {
        $error = array(
            'code' => $exception->getCode(),
            'message' => $exception->getMessage(),
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
            'type' => 'exception',
            'time' => current_time('mysql'),
            'backtrace' => $exception->getTraceAsString()
        );
        
        $this->log_error($error);
        
        if ($this->display_errors) {
            $this->display_error($error);
        }
    }
    
    public function handle_shutdown() {
        $error = error_get_last();
        
        if ($error && $error['type'] === E_ERROR) {
            $this->handle_error(
                $error['type'],
                $error['message'],
                $error['file'],
                $error['line']
            );
        }
    }
    
    private function log_error($error) {
        $this->errors[] = $error;
        
        // 错误计数
        $type = $error['type'];
        if (!isset($this->error_counts[$type])) {
            $this->error_counts[$type] = 0;
        }
        $this->error_counts[$type]++;
        
        // 持久化存储
        if ($this->log_errors) {
            $this->save_error_to_db($error);
        }
    }
    
    /**
     * 保存错误到存储
     * 
     * @param array $error 错误信息数组
     * @修复: 移除对不存在的error_log表的依赖，改用transient存储
     */
    private function save_error_to_db($error) {
        // 检查是否启用日志记录
        $settings = get_option('xyseo_pro_settings', array());
        if (empty($settings['enable_logging'])) {
            return;
        }
        
        // 使用 WordPress 的错误日志功能
        if (defined('WP_DEBUG_LOG') && WP_DEBUG_LOG) {
            $log_message = sprintf(
                '[XYSEO Pro %s] %s: %s in %s on line %d',
                isset($error['type']) ? $error['type'] : 'Unknown',
                isset($error['code']) ? $error['code'] : 0,
                isset($error['message']) ? $error['message'] : '',
                isset($error['file']) ? $error['file'] : '',
                isset($error['line']) ? $error['line'] : 0
            );
            error_log($log_message);
        }
        
        // 存储到 transient 中供后台查看（最多保留100条）
        $stored_errors = get_transient('xyseo_pro_error_log');
        if (!is_array($stored_errors)) {
            $stored_errors = array();
        }
        
        // 添加时间戳
        $error['timestamp'] = current_time('mysql');
        
        // 添加新错误到开头
        array_unshift($stored_errors, $error);
        
        // 只保留最近100条
        $stored_errors = array_slice($stored_errors, 0, 100);
        
        // 保存24小时
        set_transient('xyseo_pro_error_log', $stored_errors, DAY_IN_SECONDS);
    }
    
    private function display_error($error) {
        if (is_admin()) {
            add_action('admin_notices', function() use ($error) {
                echo '<div class="notice notice-error">';
                echo '<p><strong>' . esc_html($error['type']) . ':</strong> ';
                echo esc_html($error['message']) . '</p>';
                echo '<p>' . esc_html($error['file']) . ':' . intval($error['line']) . '</p>';
                echo '</div>';
            });
        }
    }
    
    private function get_error_type($errno) {
        $types = array(
            E_ERROR => 'Error',
            E_WARNING => 'Warning',
            E_PARSE => 'Parse Error',
            E_NOTICE => 'Notice',
            E_CORE_ERROR => 'Core Error',
            E_CORE_WARNING => 'Core Warning',
            E_COMPILE_ERROR => 'Compile Error',
            E_COMPILE_WARNING => 'Compile Warning',
            E_USER_ERROR => 'User Error',
            E_USER_WARNING => 'User Warning',
            E_USER_NOTICE => 'User Notice',
            E_STRICT => 'Strict',
            E_RECOVERABLE_ERROR => 'Recoverable Error',
            E_DEPRECATED => 'Deprecated',
            E_USER_DEPRECATED => 'User Deprecated'
        );
        
        return isset($types[$errno]) ? $types[$errno] : 'Unknown';
    }
    
    private function get_backtrace() {
        $backtrace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS);
        
        $formatted = '';
        foreach ($backtrace as $i => $trace) {
            if ($i === 0) continue; // 跳过当前帧
            
            $formatted .= '#' . ($i - 1) . ' ';
            
            if (isset($trace['class'])) {
                $formatted .= $trace['class'] . $trace['type'];
            }
            
            $formatted .= $trace['function'] . '()';
            
            if (isset($trace['file'])) {
                $formatted .= ' called at [' . $trace['file'] . ':' . $trace['line'] . ']';
            }
            
            $formatted .= "\n";
        }
        
        return $formatted;
    }
    
    public function log_custom_error($type, $message, $file = '', $line = 0) {
        $error = array(
            'code' => 0,
            'message' => $message,
            'file' => $file,
            'line' => $line,
            'type' => $type,
            'time' => current_time('mysql'),
            'backtrace' => $this->get_backtrace()
        );
        
        $this->log_error($error);
    }
    
    public function get_errors($type = null, $limit = 50, $offset = 0) {
        $errors = $this->errors;
        
        if ($type) {
            $errors = array_filter($errors, function($error) use ($type) {
                return $error['type'] === $type;
            });
        }
        
        $errors = array_slice($errors, $offset, $limit);
        
        return array_reverse($errors);
    }
    
    /**
     * 从数据库获取错误日志
     * 
     * @param string|null $type 错误类型
     * @param int $limit 限制数量
     * @param int $offset 偏移量
     * @return array 错误日志数组
     */
    public function get_errors_from_db($type = null, $limit = 50, $offset = 0) {
        // 从 transient 获取错误日志
        $stored_errors = get_transient('xyseo_pro_error_log');
        
        if (!is_array($stored_errors)) {
            return array();
        }
        
        // 按类型过滤
        if ($type) {
            $stored_errors = array_filter($stored_errors, function($error) use ($type) {
                return isset($error['type']) && $error['type'] === $type;
            });
            $stored_errors = array_values($stored_errors); // 重新索引
        }
        
        // 应用分页
        return array_slice($stored_errors, $offset, $limit);
    }
    
    public function get_error_stats() {
        return $this->error_counts;
    }
    
    public function clear_errors() {
        $this->errors = array();
        $this->error_counts = array();
    }
    
    public function clear_db_errors($days = 30) {
        $db = XYSEO_Pro_Database::get_instance();
        $table = $db->get_table('error_log');
        
        if (!$table) {
            return;
        }
        
        global $wpdb;
        
        $wpdb->query($wpdb->prepare(
            "DELETE FROM {$table} WHERE error_time < DATE_SUB(NOW(), INTERVAL %d DAY)",
            $days
        ));
    }
    
    /**
     * 创建WP_Error
     * 
     * @param string $code 错误代码
     * @param string $message 错误信息
     * @param mixed $data 错误数据
     * @return WP_Error
     */
    public static function create_error($code, $message, $data = null) {
        return new WP_Error($code, $message, $data);
    }
}
