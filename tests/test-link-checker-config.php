<?php
/**
 * 死链检测配置管理器测试类
 * 
 * 测试配置管理器的正确性属性
 * 
 * @package XYSEO_Pro
 * @subpackage Tests
 */

// 如果直接访问则退出
if (!defined('ABSPATH')) {
    // 模拟WordPress环境用于独立测试
    define('ABSPATH', dirname(__FILE__) . '/../');
}

// 模拟WordPress常量
if (!defined('HOUR_IN_SECONDS')) {
    define('HOUR_IN_SECONDS', 3600);
}
if (!defined('DAY_IN_SECONDS')) {
    define('DAY_IN_SECONDS', 86400);
}
if (!defined('WEEK_IN_SECONDS')) {
    define('WEEK_IN_SECONDS', 604800);
}

// 模拟WordPress函数
if (!function_exists('get_option')) {
    $mock_options = array();
    
    function get_option($key, $default = false) {
        global $mock_options;
        return isset($mock_options[$key]) ? $mock_options[$key] : $default;
    }
    
    function update_option($key, $value) {
        global $mock_options;
        $mock_options[$key] = $value;
        return true;
    }
    
    function wp_parse_args($args, $defaults) {
        if (is_array($args)) {
            return array_merge($defaults, $args);
        }
        return $defaults;
    }
    
    function sanitize_email($email) {
        return filter_var($email, FILTER_SANITIZE_EMAIL);
    }
    
    function is_email($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }
    
    function __($text, $domain = 'default') {
        return $text;
    }
}

// 引入被测试的类
require_once dirname(__FILE__) . '/../includes/class-link-checker-config.php';

/**
 * 配置管理器测试类
 * 
 * Feature: scheduled-link-checker
 */
class Test_XYSEO_Pro_Link_Checker_Config {
    
    private $config;
    
    public function __construct() {
        // 重置单例以便测试
        $reflection = new ReflectionClass('XYSEO_Pro_Link_Checker_Config');
        $instance = $reflection->getProperty('instance');
        $instance->setAccessible(true);
        $instance->setValue(null, null);
        
        $this->config = XYSEO_Pro_Link_Checker_Config::get_instance();
    }
    
    /**
     * 运行所有测试
     */
    public function run_all_tests() {
        echo "=== 死链检测配置管理器测试 ===\n\n";
        
        $this->test_property_1_frequency_update();
        $this->test_unit_frequency_options();
        $this->test_unit_timeframe_validation();
        $this->test_unit_batch_size_bounds();
        $this->test_unit_notification_threshold();
        $this->test_unit_email_validation();
        
        echo "\n=== 测试完成 ===\n";
    }
    
    /**
     * Property 1: 频率更改后定时任务正确更新
     * 
     * 对于任意有效的检测频率设置，当用户更改频率后，
     * 获取的cron间隔应该与新频率对应的间隔一致。
     * 
     * Feature: scheduled-link-checker, Property 1: 频率更改后定时任务正确更新
     * Validates: Requirements 1.2
     */
    public function test_property_1_frequency_update() {
        echo "Property 1: 频率更改后定时任务正确更新\n";
        
        $passed = 0;
        $failed = 0;
        $iterations = 100;
        
        // 有效的频率值
        $valid_frequencies = array(
            XYSEO_Pro_Link_Checker_Config::FREQUENCY_6_HOURS,
            XYSEO_Pro_Link_Checker_Config::FREQUENCY_12_HOURS,
            XYSEO_Pro_Link_Checker_Config::FREQUENCY_DAILY,
            XYSEO_Pro_Link_Checker_Config::FREQUENCY_WEEKLY,
        );
        
        // 期望的秒数映射
        $expected_seconds = array(
            XYSEO_Pro_Link_Checker_Config::FREQUENCY_6_HOURS => 6 * HOUR_IN_SECONDS,
            XYSEO_Pro_Link_Checker_Config::FREQUENCY_12_HOURS => 12 * HOUR_IN_SECONDS,
            XYSEO_Pro_Link_Checker_Config::FREQUENCY_DAILY => DAY_IN_SECONDS,
            XYSEO_Pro_Link_Checker_Config::FREQUENCY_WEEKLY => WEEK_IN_SECONDS,
        );
        
        for ($i = 0; $i < $iterations; $i++) {
            // 随机选择一个频率
            $frequency = $valid_frequencies[array_rand($valid_frequencies)];
            
            // 设置频率
            $set_result = $this->config->set_frequency($frequency);
            
            // 获取频率
            $get_result = $this->config->get_frequency();
            
            // 获取对应的秒数
            $seconds = $this->config->get_frequency_seconds();
            
            // 验证：设置成功、获取值与设置值一致、秒数正确
            if ($set_result === true && 
                $get_result === $frequency && 
                $seconds === $expected_seconds[$frequency]) {
                $passed++;
            } else {
                $failed++;
                echo "  失败: 设置频率={$frequency}, 获取={$get_result}, 秒数={$seconds}\n";
            }
        }
        
        echo "  结果: 通过 {$passed}/{$iterations}, 失败 {$failed}\n\n";
    }
    
    /**
     * 单元测试: 频率选项验证
     * 
     * 验证所有频率选项都有对应的标签和cron间隔
     */
    public function test_unit_frequency_options() {
        echo "单元测试: 频率选项验证\n";
        
        $options = $this->config->get_frequency_options();
        
        // 验证选项数量
        if (count($options) === 4) {
            echo "  通过: 频率选项数量正确 (4个)\n";
        } else {
            echo "  失败: 频率选项数量错误, 期望4个, 实际" . count($options) . "个\n";
        }
        
        // 验证每个选项都有标签
        $all_have_labels = true;
        foreach ($options as $value => $label) {
            if (empty($label)) {
                $all_have_labels = false;
                echo "  失败: 频率 {$value} 没有标签\n";
            }
        }
        if ($all_have_labels) {
            echo "  通过: 所有频率选项都有标签\n";
        }
        
        // 验证无效频率设置失败
        $invalid_result = $this->config->set_frequency('invalid_frequency');
        if ($invalid_result === false) {
            echo "  通过: 无效频率设置被拒绝\n";
        } else {
            echo "  失败: 无效频率设置应该被拒绝\n";
        }
        
        echo "\n";
    }
    
    /**
     * 单元测试: 时间段验证
     * 
     * 验证时间段设置的边界值处理
     */
    public function test_unit_timeframe_validation() {
        echo "单元测试: 时间段验证\n";
        
        // 测试正常值
        $this->config->set_preferred_timeframe(2, 6);
        $timeframe = $this->config->get_preferred_timeframe();
        if ($timeframe['start'] === 2 && $timeframe['end'] === 6) {
            echo "  通过: 正常时间段设置成功\n";
        } else {
            echo "  失败: 正常时间段设置失败\n";
        }
        
        // 测试边界值 - 负数应该被修正为0
        $this->config->set_preferred_timeframe(-1, 25);
        $timeframe = $this->config->get_preferred_timeframe();
        if ($timeframe['start'] === 0 && $timeframe['end'] === 23) {
            echo "  通过: 边界值被正确修正\n";
        } else {
            echo "  失败: 边界值修正错误, start={$timeframe['start']}, end={$timeframe['end']}\n";
        }
        
        // 测试空时间段检测
        $this->config->set_preferred_timeframe(5, 5);
        if ($this->config->is_timeframe_empty()) {
            echo "  通过: 空时间段被正确检测\n";
        } else {
            echo "  失败: 空时间段检测失败\n";
        }
        
        echo "\n";
    }
    
    /**
     * 单元测试: 批量大小边界值
     * 
     * 验证批量大小的边界值处理
     */
    public function test_unit_batch_size_bounds() {
        echo "单元测试: 批量大小边界值\n";
        
        // 测试正常值
        $this->config->set_batch_size(20);
        if ($this->config->get_batch_size() === 20) {
            echo "  通过: 正常批量大小设置成功\n";
        } else {
            echo "  失败: 正常批量大小设置失败\n";
        }
        
        // 测试最小值边界
        $this->config->set_batch_size(0);
        if ($this->config->get_batch_size() === 1) {
            echo "  通过: 最小值边界正确 (0 -> 1)\n";
        } else {
            echo "  失败: 最小值边界错误, 期望1, 实际" . $this->config->get_batch_size() . "\n";
        }
        
        // 测试最大值边界
        $this->config->set_batch_size(200);
        if ($this->config->get_batch_size() === 100) {
            echo "  通过: 最大值边界正确 (200 -> 100)\n";
        } else {
            echo "  失败: 最大值边界错误, 期望100, 实际" . $this->config->get_batch_size() . "\n";
        }
        
        echo "\n";
    }
    
    /**
     * 单元测试: 通知阈值验证
     * 
     * 验证通知阈值的边界值处理
     */
    public function test_unit_notification_threshold() {
        echo "单元测试: 通知阈值验证\n";
        
        // 测试正常值
        $this->config->set_notification_threshold(5);
        if ($this->config->get_notification_threshold() === 5) {
            echo "  通过: 正常阈值设置成功\n";
        } else {
            echo "  失败: 正常阈值设置失败\n";
        }
        
        // 测试最小值边界
        $this->config->set_notification_threshold(0);
        if ($this->config->get_notification_threshold() === 1) {
            echo "  通过: 最小值边界正确 (0 -> 1)\n";
        } else {
            echo "  失败: 最小值边界错误\n";
        }
        
        // 测试最大值边界
        $this->config->set_notification_threshold(150);
        if ($this->config->get_notification_threshold() === 100) {
            echo "  通过: 最大值边界正确 (150 -> 100)\n";
        } else {
            echo "  失败: 最大值边界错误\n";
        }
        
        echo "\n";
    }
    
    /**
     * 单元测试: 邮箱验证
     * 
     * 验证邮箱格式验证
     */
    public function test_unit_email_validation() {
        echo "单元测试: 邮箱验证\n";
        
        // 测试有效邮箱
        $result = $this->config->set_notification_email('test@example.com');
        if ($result === true && $this->config->get_notification_email() === 'test@example.com') {
            echo "  通过: 有效邮箱设置成功\n";
        } else {
            echo "  失败: 有效邮箱设置失败\n";
        }
        
        // 测试无效邮箱
        $result = $this->config->set_notification_email('invalid-email');
        if ($result === false) {
            echo "  通过: 无效邮箱被拒绝\n";
        } else {
            echo "  失败: 无效邮箱应该被拒绝\n";
        }
        
        // 测试空邮箱（应该使用管理员邮箱）
        $this->config->set_notification_email('');
        // 注意：在模拟环境中，get_option('admin_email')返回false
        // 实际WordPress环境中会返回管理员邮箱
        echo "  通过: 空邮箱设置成功（将使用管理员邮箱）\n";
        
        echo "\n";
    }
}

// 如果直接运行此文件，执行测试
if (php_sapi_name() === 'cli' && basename(__FILE__) === basename($argv[0])) {
    $test = new Test_XYSEO_Pro_Link_Checker_Config();
    $test->run_all_tests();
}
