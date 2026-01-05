<?php
defined('ABSPATH') || exit;

class XYSEO_Pro_Data_Manager {
    
    private static $instance = null;
    private $data = array();
    private $formats = array();
    private $validators = array();
    private $filters = array();
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        $this->register_default_formats();
    }
    
    private function register_default_formats() {
        // URL格式
        $this->formats['url'] = function($value) {
            return esc_url_raw($value);
        };
        
        // 文本格式
        $this->formats['text'] = function($value) {
            return sanitize_text_field($value);
        };
        
        // HTML格式
        $this->formats['html'] = function($value) {
            return wp_kses_post($value);
        };
        
        // 整数格式
        $this->formats['int'] = function($value) {
            return intval($value);
        };
        
        // 浮点数格式
        $this->formats['float'] = function($value) {
            return floatval($value);
        };
        
        // 布尔值格式
        $this->formats['bool'] = function($value) {
            return (bool) $value;
        };
        
        // 数组格式
        $this->formats['array'] = function($value) {
            return is_array($value) ? $value : array();
        };
        
        // JSON格式
        $this->formats['json'] = function($value) {
            if (is_string($value)) {
                $decoded = json_decode($value, true);
                return is_array($decoded) ? $decoded : array();
            }
            return is_array($value) ? $value : array();
        };
        
        // 时间戳格式
        $this->formats['timestamp'] = function($value) {
            return strtotime($value);
        };
    }
    
    public function set($key, $value, $format = null, $persistent = false) {
        // 应用格式化
        if ($format && isset($this->formats[$format])) {
            $value = call_user_func($this->formats[$format], $value);
        }
        
        // 应用过滤器
        if (isset($this->filters[$key])) {
            foreach ($this->filters[$key] as $filter) {
                $value = call_user_func($filter, $value);
            }
        }
        
        // 应用验证器
        if (isset($this->validators[$key])) {
            foreach ($this->validators[$key] as $validator) {
                if (!call_user_func($validator, $value)) {
                    return false;
                }
            }
        }
        
        // 存储数据
        $this->data[$key] = $value;
        
        // 持久化存储
        if ($persistent) {
            update_option('xyseo_pro_data_' . $key, $value);
        }
        
        // 触发数据设置事件
        do_action('xyseo_pro_data_set', $key, $value);
        
        return true;
    }
    
    public function get($key, $default = null, $persistent = false) {
        // 从内存中获取
        if (isset($this->data[$key])) {
            return $this->data[$key];
        }
        
        // 从持久化存储获取
        if ($persistent) {
            $value = get_option('xyseo_pro_data_' . $key, $default);
            $this->data[$key] = $value;
            return $value;
        }
        
        return $default;
    }
    
    public function delete($key, $persistent = false) {
        unset($this->data[$key]);
        
        if ($persistent) {
            delete_option('xyseo_pro_data_' . $key);
        }
        
        do_action('xyseo_pro_data_deleted', $key);
        
        return true;
    }
    
    public function has($key) {
        return isset($this->data[$key]);
    }
    
    public function set_batch($data, $persistent = false) {
        foreach ($data as $key => $value) {
            if (!$this->set($key, $value, null, $persistent)) {
                return false;
            }
        }
        return true;
    }
    
    public function get_batch($keys, $persistent = false) {
        $result = array();
        
        foreach ($keys as $key) {
            $result[$key] = $this->get($key, null, $persistent);
        }
        
        return $result;
    }
    
    public function clear($persistent = false) {
        $this->data = array();
        
        if ($persistent) {
            global $wpdb;
            $wpdb->query($wpdb->prepare(
                "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
                'xyseo_pro_data_%'
            ));
        }
        
        do_action('xyseo_pro_data_cleared');
    }
    
    public function register_format($name, $formatter) {
        $this->formats[$name] = $formatter;
    }
    
    public function register_validator($key, $validator) {
        if (!isset($this->validators[$key])) {
            $this->validators[$key] = array();
        }
        $this->validators[$key][] = $validator;
    }
    
    public function register_filter($key, $filter) {
        if (!isset($this->filters[$key])) {
            $this->filters[$key] = array();
        }
        $this->filters[$key][] = $filter;
    }
    
    public function get_all() {
        return $this->data;
    }
    
    public function get_size() {
        return count($this->data);
    }
}

class XYSEO_Pro_Data_Standards {
    
    const TYPE_STRING = 'string';
    const TYPE_INTEGER = 'integer';
    const TYPE_FLOAT = 'float';
    const TYPE_BOOLEAN = 'boolean';
    const TYPE_ARRAY = 'array';
    const TYPE_OBJECT = 'object';
    const TYPE_URL = 'url';
    const TYPE_EMAIL = 'email';
    const TYPE_DATE = 'date';
    const TYPE_DATETIME = 'datetime';
    const TYPE_TIMESTAMP = 'timestamp';
    const TYPE_JSON = 'json';
    const TYPE_HTML = 'html';
    
    public static function validate_type($value, $type) {
        switch ($type) {
            case self::TYPE_STRING:
                return is_string($value);
            case self::TYPE_INTEGER:
                return is_int($value) || (is_string($value) && ctype_digit($value));
            case self::TYPE_FLOAT:
                return is_float($value) || is_numeric($value);
            case self::TYPE_BOOLEAN:
                return is_bool($value) || $value === '0' || $value === '1';
            case self::TYPE_ARRAY:
                return is_array($value);
            case self::TYPE_OBJECT:
                return is_object($value);
            case self::TYPE_URL:
                return filter_var($value, FILTER_VALIDATE_URL) !== false;
            case self::TYPE_EMAIL:
                return filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
            case self::TYPE_DATE:
                return strtotime($value) !== false;
            case self::TYPE_TIMESTAMP:
                return is_numeric($value);
            case self::TYPE_JSON:
                return is_string($value) && json_decode($value) !== null;
            case self::TYPE_HTML:
                return is_string($value);
            default:
                return false;
        }
    }
    
    public static function format_value($value, $type) {
        switch ($type) {
            case self::TYPE_INTEGER:
                return intval($value);
            case self::TYPE_FLOAT:
                return floatval($value);
            case self::TYPE_BOOLEAN:
                return (bool) $value;
            case self::TYPE_ARRAY:
                return is_array($value) ? $value : array();
            case self::TYPE_JSON:
                if (is_array($value)) {
                    return json_encode($value);
                }
                return $value;
            default:
                return $value;
        }
    }
}
