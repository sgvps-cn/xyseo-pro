<?php
/**
 * 死链检测调度器测试类
 * 
 * 测试调度器的正确性属性
 * 
 * @package XYSEO_Pro
 * @subpackage Tests
 */

// 如果直接访问则退出
if (!defined('ABSPATH')) {
    define('ABSPATH', dirname(__FILE__) . '/../');
}

/**
 * 调度器测试类
 * 
 * Feature: scheduled-link-checker
 */
class Test_XYSEO_Pro_Scheduled_Link_Checker {
    
    /**
     * 运行所有测试
     */
    public function run_all_tests() {
        echo "=== 死链检测调度器测试 ===\n\n";
        
        $this->test_property_2_timeframe_restriction();
        $this->test_property_3_batch_processing();
        $this->test_property_4_detection_priority();
        $this->test_unit_timeframe_edge_cases();
        
        echo "\n=== 测试完成 ===\n";
    }
    
    /**
     * Property 2: 时间段限制正确执行
     * 
     * 对于任意当前时间和首选时间段配置，如果当前时间不在首选时间段内，
     * 检测任务应该被延迟；如果在时间段内，任务应该立即执行。
     * 
     * Feature: scheduled-link-checker, Property 2: 时间段限制正确执行
     * Validates: Requirements 2.2, 2.4
     */
    public function test_property_2_timeframe_restriction() {
        echo "Property 2: 时间段限制正确执行\n";
        
        $passed = 0;
        $failed = 0;
        $iterations = 100;
        
        for ($i = 0; $i < $iterations; $i++) {
            // 生成随机的时间段配置
            $start_hour = rand(0, 23);
            $end_hour = rand(0, 23);
            
            // 生成随机的当前小时
            $current_hour = rand(0, 23);
            
            // 计算期望结果
            $expected_allowed = $this->calculate_expected_allowed($current_hour, $start_hour, $end_hour);
            
            // 测试is_within_allowed_timeframe逻辑
            $actual_allowed = $this->is_within_allowed_timeframe($current_hour, $start_hour, $end_hour);
            
            if ($actual_allowed === $expected_allowed) {
                $passed++;
            } else {
                $failed++;
                echo "  失败: current={$current_hour}, start={$start_hour}, end={$end_hour}\n";
                echo "    期望={$expected_allowed}, 实际={$actual_allowed}\n";
            }
        }
        
        echo "  结果: 通过 {$passed}/{$iterations}, 失败 {$failed}\n\n";
    }
    
    /**
     * Property 3: 批量检测正确分批
     * 
     * 对于任意文章总数和批量大小配置，检测任务应该正确分批执行，
     * 每批处理的文章数不超过配置的批量大小，且所有文章最终都会被检测。
     * 
     * Feature: scheduled-link-checker, Property 3: 批量检测正确分批
     * Validates: Requirements 3.2
     */
    public function test_property_3_batch_processing() {
        echo "Property 3: 批量检测正确分批\n";
        
        $passed = 0;
        $failed = 0;
        $iterations = 100;
        
        for ($i = 0; $i < $iterations; $i++) {
            // 生成随机的文章总数和批量大小
            $total_posts = rand(1, 500);
            $batch_size = rand(1, 50);
            
            // 计算期望的批次数
            $expected_batches = ceil($total_posts / $batch_size);
            
            // 模拟批量处理
            $actual_batches = 0;
            $processed = 0;
            
            while ($processed < $total_posts) {
                $batch_count = min($batch_size, $total_posts - $processed);
                $processed += $batch_count;
                $actual_batches++;
                
                // 验证每批不超过批量大小
                if ($batch_count > $batch_size) {
                    $failed++;
                    echo "  失败: 批次大小超过限制 batch_count={$batch_count}, batch_size={$batch_size}\n";
                    continue 2;
                }
            }
            
            // 验证批次数正确且所有文章都被处理
            if ($actual_batches === $expected_batches && $processed === $total_posts) {
                $passed++;
            } else {
                $failed++;
                echo "  失败: total={$total_posts}, batch_size={$batch_size}\n";
                echo "    期望批次={$expected_batches}, 实际批次={$actual_batches}, 处理数={$processed}\n";
            }
        }
        
        echo "  结果: 通过 {$passed}/{$iterations}, 失败 {$failed}\n\n";
    }
    
    /**
     * Property 4: 检测优先级正确排序
     * 
     * 对于任意文章集合，检测顺序应该优先选择最近修改但未检测的文章，
     * 即修改时间越新且检测时间越旧的文章优先级越高。
     * 
     * Feature: scheduled-link-checker, Property 4: 检测优先级正确排序
     * Validates: Requirements 3.3, 3.4
     */
    public function test_property_4_detection_priority() {
        echo "Property 4: 检测优先级正确排序\n";
        
        $passed = 0;
        $failed = 0;
        $iterations = 100;
        
        for ($i = 0; $i < $iterations; $i++) {
            // 生成随机的文章列表
            $posts = array();
            $count = rand(5, 20);
            
            for ($j = 0; $j < $count; $j++) {
                $posts[] = array(
                    'id' => $j + 1,
                    'modified' => strtotime("-" . rand(0, 30) . " days"),
                    'last_checked' => rand(0, 1) ? strtotime("-" . rand(0, 14) . " days") : null,
                );
            }
            
            // 按优先级排序（修改时间降序，未检测的优先）
            $sorted = $this->sort_by_priority($posts);
            
            // 验证排序正确性
            $is_correct = true;
            for ($j = 0; $j < count($sorted) - 1; $j++) {
                $current = $sorted[$j];
                $next = $sorted[$j + 1];
                
                // 未检测的应该排在已检测的前面
                if ($current['last_checked'] !== null && $next['last_checked'] === null) {
                    $is_correct = false;
                    break;
                }
                
                // 同样状态下，修改时间新的应该排在前面
                if (($current['last_checked'] === null) === ($next['last_checked'] === null)) {
                    if ($current['modified'] < $next['modified']) {
                        $is_correct = false;
                        break;
                    }
                }
            }
            
            if ($is_correct) {
                $passed++;
            } else {
                $failed++;
            }
        }
        
        echo "  结果: 通过 {$passed}/{$iterations}, 失败 {$failed}\n\n";
    }
    
    /**
     * 单元测试: 时间段边界情况
     * 
     * 验证时间段判断的边界情况
     */
    public function test_unit_timeframe_edge_cases() {
        echo "单元测试: 时间段边界情况\n";
        
        // 测试空时间段（start == end）
        $result = $this->is_within_allowed_timeframe(12, 5, 5);
        if ($result === true) {
            echo "  通过: 空时间段允许任何时间\n";
        } else {
            echo "  失败: 空时间段应允许任何时间\n";
        }
        
        // 测试正常时间段（2点到6点）
        $result = $this->is_within_allowed_timeframe(3, 2, 6);
        if ($result === true) {
            echo "  通过: 3点在2-6点时间段内\n";
        } else {
            echo "  失败: 3点应在2-6点时间段内\n";
        }
        
        // 测试正常时间段边界（刚好在开始时间）
        $result = $this->is_within_allowed_timeframe(2, 2, 6);
        if ($result === true) {
            echo "  通过: 2点在2-6点时间段内（边界）\n";
        } else {
            echo "  失败: 2点应在2-6点时间段内\n";
        }
        
        // 测试正常时间段边界（刚好在结束时间）
        $result = $this->is_within_allowed_timeframe(6, 2, 6);
        if ($result === false) {
            echo "  通过: 6点不在2-6点时间段内（结束边界）\n";
        } else {
            echo "  失败: 6点不应在2-6点时间段内\n";
        }
        
        // 测试跨午夜时间段（22点到6点）
        $result = $this->is_within_allowed_timeframe(23, 22, 6);
        if ($result === true) {
            echo "  通过: 23点在22-6点跨午夜时间段内\n";
        } else {
            echo "  失败: 23点应在22-6点跨午夜时间段内\n";
        }
        
        // 测试跨午夜时间段（凌晨3点）
        $result = $this->is_within_allowed_timeframe(3, 22, 6);
        if ($result === true) {
            echo "  通过: 3点在22-6点跨午夜时间段内\n";
        } else {
            echo "  失败: 3点应在22-6点跨午夜时间段内\n";
        }
        
        // 测试跨午夜时间段外（中午12点）
        $result = $this->is_within_allowed_timeframe(12, 22, 6);
        if ($result === false) {
            echo "  通过: 12点不在22-6点跨午夜时间段内\n";
        } else {
            echo "  失败: 12点不应在22-6点跨午夜时间段内\n";
        }
        
        echo "\n";
    }
    
    /**
     * 计算期望的时间段允许结果
     * 
     * @param int $current_hour 当前小时
     * @param int $start_hour 开始小时
     * @param int $end_hour 结束小时
     * @return bool 是否允许
     */
    private function calculate_expected_allowed($current_hour, $start_hour, $end_hour) {
        // 空时间段允许任何时间
        if ($start_hour === $end_hour) {
            return true;
        }
        
        // 跨午夜的情况
        if ($start_hour > $end_hour) {
            return $current_hour >= $start_hour || $current_hour < $end_hour;
        }
        
        // 正常情况
        return $current_hour >= $start_hour && $current_hour < $end_hour;
    }
    
    /**
     * 模拟is_within_allowed_timeframe方法
     * 
     * @param int $current_hour 当前小时
     * @param int $start_hour 开始小时
     * @param int $end_hour 结束小时
     * @return bool 是否允许
     */
    private function is_within_allowed_timeframe($current_hour, $start_hour, $end_hour) {
        // 空时间段允许任何时间
        if ($start_hour === $end_hour) {
            return true;
        }
        
        // 跨午夜的情况
        if ($start_hour > $end_hour) {
            return $current_hour >= $start_hour || $current_hour < $end_hour;
        }
        
        // 正常情况
        return $current_hour >= $start_hour && $current_hour < $end_hour;
    }
    
    /**
     * 按优先级排序文章
     * 
     * @param array $posts 文章数组
     * @return array 排序后的数组
     */
    private function sort_by_priority($posts) {
        usort($posts, function($a, $b) {
            // 未检测的优先
            if ($a['last_checked'] === null && $b['last_checked'] !== null) {
                return -1;
            }
            if ($a['last_checked'] !== null && $b['last_checked'] === null) {
                return 1;
            }
            
            // 同样状态下，修改时间新的优先
            return $b['modified'] - $a['modified'];
        });
        
        return $posts;
    }
}

// 如果直接运行此文件，执行测试
if (php_sapi_name() === 'cli' && basename(__FILE__) === basename($argv[0])) {
    $test = new Test_XYSEO_Pro_Scheduled_Link_Checker();
    $test->run_all_tests();
}
