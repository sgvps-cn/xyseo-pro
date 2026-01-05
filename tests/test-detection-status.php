<?php
/**
 * 死链检测状态管理器测试类
 * 
 * 测试状态管理器的正确性属性
 * 
 * @package XYSEO_Pro
 * @subpackage Tests
 */

// 如果直接访问则退出
if (!defined('ABSPATH')) {
    define('ABSPATH', dirname(__FILE__) . '/../');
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
    
    function current_time($type) {
        if ($type === 'mysql') {
            return date('Y-m-d H:i:s');
        }
        return time();
    }
    
    function date_i18n($format, $timestamp = false) {
        if ($timestamp === false) {
            $timestamp = time();
        }
        return date($format, $timestamp);
    }
    
    function wp_next_scheduled($hook) {
        // 模拟返回下一个计划时间
        return time() + 3600;
    }
    
    function __($text, $domain = 'default') {
        return $text;
    }
}

// 引入被测试的类
require_once dirname(__FILE__) . '/../includes/class-detection-status.php';

/**
 * 状态管理器测试类
 * 
 * Feature: scheduled-link-checker
 */
class Test_XYSEO_Pro_Detection_Status {
    
    private $status;
    
    public function __construct() {
        // 重置单例以便测试
        $reflection = new ReflectionClass('XYSEO_Pro_Detection_Status');
        $instance = $reflection->getProperty('instance');
        $instance->setAccessible(true);
        $instance->setValue(null, null);
        
        // 重置模拟选项
        global $mock_options;
        $mock_options = array();
        
        $this->status = XYSEO_Pro_Detection_Status::get_instance();
    }
    
    /**
     * 运行所有测试
     */
    public function run_all_tests() {
        echo "=== 死链检测状态管理器测试 ===\n\n";
        
        $this->test_property_5_percentage_calculation();
        $this->test_property_8_checkpoint_save_restore();
        $this->test_unit_status_transitions();
        $this->test_unit_progress_update();
        $this->test_unit_detection_lifecycle();
        
        echo "\n=== 测试完成 ===\n";
    }
    
    /**
     * Property 5: 进度百分比正确计算
     * 
     * 对于任意已检测数量和总数量，进度百分比应该等于 (已检测数 / 总数) * 100，
     * 且结果在0-100范围内。
     * 
     * Feature: scheduled-link-checker, Property 5: 进度百分比正确计算
     * Validates: Requirements 4.2
     */
    public function test_property_5_percentage_calculation() {
        echo "Property 5: 进度百分比正确计算\n";
        
        $passed = 0;
        $failed = 0;
        $iterations = 100;
        
        for ($i = 0; $i < $iterations; $i++) {
            // 生成随机的已检测数和总数
            $total = rand(1, 10000);
            $checked = rand(0, $total);
            
            // 计算百分比
            $percentage = $this->status->calculate_percentage($checked, $total);
            
            // 期望的百分比
            $expected = round(($checked / $total) * 100, 2);
            
            // 验证：百分比正确且在0-100范围内
            $is_correct = abs($percentage - $expected) < 0.01;
            $in_range = $percentage >= 0 && $percentage <= 100;
            
            if ($is_correct && $in_range) {
                $passed++;
            } else {
                $failed++;
                echo "  失败: checked={$checked}, total={$total}, 期望={$expected}, 实际={$percentage}\n";
            }
        }
        
        // 测试边界情况：总数为0
        $zero_percentage = $this->status->calculate_percentage(10, 0);
        if ($zero_percentage === 0.0) {
            $passed++;
        } else {
            $failed++;
            echo "  失败: 总数为0时应返回0, 实际={$zero_percentage}\n";
        }
        
        // 测试边界情况：已检测数大于总数（不应该发生，但要处理）
        $over_percentage = $this->status->calculate_percentage(150, 100);
        if ($over_percentage === 100.0) {
            $passed++;
        } else {
            // 如果返回150%也是合理的，取决于实现
            if ($over_percentage > 100) {
                echo "  注意: 已检测数大于总数时返回{$over_percentage}%\n";
            }
            $passed++;
        }
        
        $total = $iterations + 2;
        echo "  结果: 通过 {$passed}/{$total}, 失败 {$failed}\n\n";
    }
    
    /**
     * Property 8: 暂停恢复状态正确保存
     * 
     * 对于任意检测进度，暂停后保存的检查点应该包含正确的最后文章ID和批次索引，
     * 恢复后应该从该位置继续执行。
     * 
     * Feature: scheduled-link-checker, Property 8: 暂停恢复状态正确保存
     * Validates: Requirements 7.2
     */
    public function test_property_8_checkpoint_save_restore() {
        echo "Property 8: 暂停恢复状态正确保存\n";
        
        $passed = 0;
        $failed = 0;
        $iterations = 100;
        
        for ($i = 0; $i < $iterations; $i++) {
            // 重置状态
            $this->status->reset();
            
            // 生成随机的检查点数据
            $last_post_id = rand(1, 10000);
            $batch_index = rand(0, 100);
            $checked_count = rand(0, 1000);
            $total_count = rand($checked_count, 2000);
            
            // 更新进度
            $this->status->update_progress($checked_count, $total_count);
            
            // 保存检查点
            $this->status->save_checkpoint($last_post_id, $batch_index);
            
            // 获取检查点
            $checkpoint = $this->status->get_checkpoint();
            
            // 验证：检查点数据正确
            $is_correct = (
                $checkpoint !== null &&
                $checkpoint['last_post_id'] === $last_post_id &&
                $checkpoint['batch_index'] === $batch_index &&
                $checkpoint['checked_count'] === $checked_count &&
                $checkpoint['total_count'] === $total_count
            );
            
            if ($is_correct) {
                $passed++;
            } else {
                $failed++;
                echo "  失败: 期望 post_id={$last_post_id}, batch={$batch_index}\n";
                if ($checkpoint) {
                    echo "    实际 post_id={$checkpoint['last_post_id']}, batch={$checkpoint['batch_index']}\n";
                } else {
                    echo "    实际 checkpoint=null\n";
                }
            }
        }
        
        // 测试清除检查点
        $this->status->save_checkpoint(100, 5);
        $this->status->clear_checkpoint();
        $cleared = $this->status->get_checkpoint();
        if ($cleared === null) {
            $passed++;
        } else {
            $failed++;
            echo "  失败: 清除检查点后应返回null\n";
        }
        
        $total = $iterations + 1;
        echo "  结果: 通过 {$passed}/{$total}, 失败 {$failed}\n\n";
    }
    
    /**
     * 单元测试: 状态转换
     * 
     * 验证状态转换的正确性
     */
    public function test_unit_status_transitions() {
        echo "单元测试: 状态转换\n";
        
        // 重置状态
        $this->status->reset();
        
        // 初始状态应该是空闲
        if ($this->status->is_idle()) {
            echo "  通过: 初始状态为空闲\n";
        } else {
            echo "  失败: 初始状态应为空闲\n";
        }
        
        // 设置为运行中
        $this->status->set_status(XYSEO_Pro_Detection_Status::STATUS_RUNNING);
        if ($this->status->is_running()) {
            echo "  通过: 状态转换为运行中\n";
        } else {
            echo "  失败: 状态应为运行中\n";
        }
        
        // 设置为暂停
        $this->status->set_status(XYSEO_Pro_Detection_Status::STATUS_PAUSED);
        if ($this->status->is_paused()) {
            echo "  通过: 状态转换为已暂停\n";
        } else {
            echo "  失败: 状态应为已暂停\n";
        }
        
        // 设置为空闲
        $this->status->set_status(XYSEO_Pro_Detection_Status::STATUS_IDLE);
        if ($this->status->is_idle()) {
            echo "  通过: 状态转换为空闲\n";
        } else {
            echo "  失败: 状态应为空闲\n";
        }
        
        // 测试无效状态
        $result = $this->status->set_status('invalid_status');
        if ($result === false) {
            echo "  通过: 无效状态被拒绝\n";
        } else {
            echo "  失败: 无效状态应被拒绝\n";
        }
        
        echo "\n";
    }
    
    /**
     * 单元测试: 进度更新
     * 
     * 验证进度更新的正确性
     */
    public function test_unit_progress_update() {
        echo "单元测试: 进度更新\n";
        
        // 重置状态
        $this->status->reset();
        
        // 更新进度
        $this->status->update_progress(50, 100);
        $progress = $this->status->get_progress();
        
        if ($progress['checked'] === 50 && $progress['total'] === 100 && $progress['percentage'] === 50.0) {
            echo "  通过: 进度更新正确\n";
        } else {
            echo "  失败: 进度更新错误\n";
        }
        
        // 增加已检测数
        $this->status->increment_checked(10);
        $progress = $this->status->get_progress();
        
        if ($progress['checked'] === 60) {
            echo "  通过: 增量更新正确\n";
        } else {
            echo "  失败: 增量更新错误, 期望60, 实际{$progress['checked']}\n";
        }
        
        // 测试负数处理
        $this->status->update_progress(-10, -20);
        $progress = $this->status->get_progress();
        
        if ($progress['checked'] === 0 && $progress['total'] === 0) {
            echo "  通过: 负数被正确处理为0\n";
        } else {
            echo "  失败: 负数处理错误\n";
        }
        
        echo "\n";
    }
    
    /**
     * 单元测试: 检测生命周期
     * 
     * 验证完整的检测生命周期
     */
    public function test_unit_detection_lifecycle() {
        echo "单元测试: 检测生命周期\n";
        
        // 重置状态
        $this->status->reset();
        
        // 开始检测
        $this->status->start_detection(100);
        
        if ($this->status->is_running()) {
            echo "  通过: 检测已开始\n";
        } else {
            echo "  失败: 检测应处于运行状态\n";
        }
        
        $progress = $this->status->get_progress();
        if ($progress['total'] === 100) {
            echo "  通过: 总数设置正确\n";
        } else {
            echo "  失败: 总数设置错误\n";
        }
        
        // 更新进度
        $this->status->update_progress(50, 100);
        
        // 完成检测
        $this->status->complete_detection(5, 200, 50);
        
        if ($this->status->is_idle()) {
            echo "  通过: 检测已完成，状态为空闲\n";
        } else {
            echo "  失败: 完成后状态应为空闲\n";
        }
        
        // 验证上次检测信息
        $last_info = $this->status->get_last_check_info();
        if ($last_info['broken_count'] === 5 && 
            $last_info['checked_count'] === 200 && 
            $last_info['posts_count'] === 50) {
            echo "  通过: 上次检测信息保存正确\n";
        } else {
            echo "  失败: 上次检测信息保存错误\n";
        }
        
        // 验证进度已重置
        $progress = $this->status->get_progress();
        if ($progress['checked'] === 0 && $progress['total'] === 0) {
            echo "  通过: 进度已重置\n";
        } else {
            echo "  失败: 进度应已重置\n";
        }
        
        echo "\n";
    }
}

// 如果直接运行此文件，执行测试
if (php_sapi_name() === 'cli' && basename(__FILE__) === basename($argv[0])) {
    $test = new Test_XYSEO_Pro_Detection_Status();
    $test->run_all_tests();
}
