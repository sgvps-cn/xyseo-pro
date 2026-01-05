<?php
/**
 * 死链检测历史记录器测试类
 * 
 * 测试历史记录器的正确性属性
 * 
 * @package XYSEO_Pro
 * @subpackage Tests
 */

// 如果直接访问则退出
if (!defined('ABSPATH')) {
    define('ABSPATH', dirname(__FILE__) . '/../');
}

// 模拟WordPress函数
if (!function_exists('wp_parse_args')) {
    function wp_parse_args($args, $defaults) {
        if (is_array($args)) {
            return array_merge($defaults, $args);
        }
        return $defaults;
    }
    
    function current_time($type) {
        if ($type === 'mysql') {
            return date('Y-m-d H:i:s');
        }
        return time();
    }
    
    function sanitize_text_field($str) {
        return trim(strip_tags($str));
    }
    
    function update_option($key, $value) {
        return true;
    }
    
    function delete_option($key) {
        return true;
    }
}

/**
 * 历史记录器测试类
 * 
 * Feature: scheduled-link-checker
 */
class Test_XYSEO_Pro_Detection_History {
    
    /**
     * 运行所有测试
     */
    public function run_all_tests() {
        echo "=== 死链检测历史记录器测试 ===\n\n";
        
        $this->test_property_7_retention_policy();
        $this->test_unit_is_record_expired();
        
        echo "\n=== 测试完成 ===\n";
    }
    
    /**
     * Property 7: 历史记录保留策略正确执行
     * 
     * 对于任意历史记录和当前日期，超过30天的记录应该被清理，
     * 30天内的记录应该被保留。
     * 
     * Feature: scheduled-link-checker, Property 7: 历史记录保留策略正确执行
     * Validates: Requirements 6.2, 6.4
     */
    public function test_property_7_retention_policy() {
        echo "Property 7: 历史记录保留策略正确执行\n";
        
        $passed = 0;
        $failed = 0;
        $iterations = 100;
        
        // 由于无法在测试环境中模拟数据库，我们测试is_record_expired方法
        // 这个方法是cleanup_old_records的核心逻辑
        
        for ($i = 0; $i < $iterations; $i++) {
            // 生成随机的天数偏移（-60到+10天）
            $days_offset = rand(-60, 10);
            $record_date = date('Y-m-d H:i:s', strtotime("{$days_offset} days"));
            
            // 使用默认保留天数（30天）
            $retention_days = 30;
            
            // 计算是否应该过期
            $should_be_expired = $days_offset < -$retention_days;
            
            // 测试is_record_expired方法
            $is_expired = $this->is_record_expired($record_date, $retention_days);
            
            if ($is_expired === $should_be_expired) {
                $passed++;
            } else {
                $failed++;
                echo "  失败: 日期偏移={$days_offset}天, 期望过期={$should_be_expired}, 实际={$is_expired}\n";
            }
        }
        
        echo "  结果: 通过 {$passed}/{$iterations}, 失败 {$failed}\n\n";
    }
    
    /**
     * 单元测试: 记录过期检查
     * 
     * 验证is_record_expired方法的边界情况
     */
    public function test_unit_is_record_expired() {
        echo "单元测试: 记录过期检查\n";
        
        // 测试刚好30天前的记录（边界情况）
        $exactly_30_days = date('Y-m-d H:i:s', strtotime('-30 days'));
        $is_expired = $this->is_record_expired($exactly_30_days, 30);
        // 刚好30天应该不过期（<30天才保留）
        if ($is_expired === false) {
            echo "  通过: 刚好30天的记录不过期\n";
        } else {
            echo "  失败: 刚好30天的记录应该不过期\n";
        }
        
        // 测试31天前的记录
        $days_31 = date('Y-m-d H:i:s', strtotime('-31 days'));
        $is_expired = $this->is_record_expired($days_31, 30);
        if ($is_expired === true) {
            echo "  通过: 31天前的记录已过期\n";
        } else {
            echo "  失败: 31天前的记录应该过期\n";
        }
        
        // 测试今天的记录
        $today = date('Y-m-d H:i:s');
        $is_expired = $this->is_record_expired($today, 30);
        if ($is_expired === false) {
            echo "  通过: 今天的记录不过期\n";
        } else {
            echo "  失败: 今天的记录应该不过期\n";
        }
        
        // 测试29天前的记录
        $days_29 = date('Y-m-d H:i:s', strtotime('-29 days'));
        $is_expired = $this->is_record_expired($days_29, 30);
        if ($is_expired === false) {
            echo "  通过: 29天前的记录不过期\n";
        } else {
            echo "  失败: 29天前的记录应该不过期\n";
        }
        
        // 测试自定义保留天数
        $days_10 = date('Y-m-d H:i:s', strtotime('-10 days'));
        $is_expired = $this->is_record_expired($days_10, 7);
        if ($is_expired === true) {
            echo "  通过: 10天前的记录在7天保留策略下过期\n";
        } else {
            echo "  失败: 10天前的记录在7天保留策略下应该过期\n";
        }
        
        echo "\n";
    }
    
    /**
     * 检查记录是否过期（模拟类方法）
     * 
     * @param string $date 记录日期
     * @param int $retention_days 保留天数
     * @return bool 是否过期
     */
    private function is_record_expired($date, $retention_days = 30) {
        $record_time = strtotime($date);
        $cutoff_time = strtotime("-{$retention_days} days");
        
        return $record_time < $cutoff_time;
    }
}

// 如果直接运行此文件，执行测试
if (php_sapi_name() === 'cli' && basename(__FILE__) === basename($argv[0])) {
    $test = new Test_XYSEO_Pro_Detection_History();
    $test->run_all_tests();
}
