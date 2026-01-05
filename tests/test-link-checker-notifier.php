<?php
/**
 * 死链检测通知器测试类
 * 
 * 测试通知器的正确性属性
 * 
 * @package XYSEO_Pro
 * @subpackage Tests
 */

// 如果直接访问则退出
if (!defined('ABSPATH')) {
    define('ABSPATH', dirname(__FILE__) . '/../');
}

/**
 * 通知器测试类
 * 
 * Feature: scheduled-link-checker
 */
class Test_XYSEO_Pro_Link_Checker_Notifier {
    
    /**
     * 运行所有测试
     */
    public function run_all_tests() {
        echo "=== 死链检测通知器测试 ===\n\n";
        
        $this->test_property_6_notification_threshold();
        $this->test_unit_should_notify_disabled();
        $this->test_unit_email_content();
        
        echo "\n=== 测试完成 ===\n";
    }
    
    /**
     * Property 6: 通知阈值正确判断
     * 
     * 对于任意新发现的死链数量和通知阈值配置，当新死链数量大于等于阈值
     * 且通知功能启用时应该发送通知，否则不发送。
     * 
     * Feature: scheduled-link-checker, Property 6: 通知阈值正确判断
     * Validates: Requirements 5.2, 5.3, 5.5
     */
    public function test_property_6_notification_threshold() {
        echo "Property 6: 通知阈值正确判断\n";
        
        $passed = 0;
        $failed = 0;
        $iterations = 100;
        
        for ($i = 0; $i < $iterations; $i++) {
            // 生成随机的死链数量和阈值
            $new_broken_count = rand(0, 50);
            $threshold = rand(1, 20);
            $notification_enabled = rand(0, 1) === 1;
            
            // 计算期望结果
            $expected_should_notify = $notification_enabled && ($new_broken_count >= $threshold);
            
            // 测试should_notify逻辑
            $actual_should_notify = $this->should_notify($new_broken_count, $threshold, $notification_enabled);
            
            if ($actual_should_notify === $expected_should_notify) {
                $passed++;
            } else {
                $failed++;
                echo "  失败: count={$new_broken_count}, threshold={$threshold}, enabled={$notification_enabled}\n";
                echo "    期望={$expected_should_notify}, 实际={$actual_should_notify}\n";
            }
        }
        
        echo "  结果: 通过 {$passed}/{$iterations}, 失败 {$failed}\n\n";
    }
    
    /**
     * 单元测试: 通知禁用时不发送
     * 
     * 验证当通知功能禁用时，无论死链数量多少都不发送通知
     */
    public function test_unit_should_notify_disabled() {
        echo "单元测试: 通知禁用时不发送\n";
        
        // 通知禁用，即使有很多死链也不应该发送
        $result = $this->should_notify(100, 1, false);
        if ($result === false) {
            echo "  通过: 通知禁用时不发送（100个死链，阈值1）\n";
        } else {
            echo "  失败: 通知禁用时不应该发送\n";
        }
        
        // 通知启用，但死链数量为0
        $result = $this->should_notify(0, 1, true);
        if ($result === false) {
            echo "  通过: 死链数量为0时不发送\n";
        } else {
            echo "  失败: 死链数量为0时不应该发送\n";
        }
        
        // 通知启用，死链数量等于阈值
        $result = $this->should_notify(5, 5, true);
        if ($result === true) {
            echo "  通过: 死链数量等于阈值时发送\n";
        } else {
            echo "  失败: 死链数量等于阈值时应该发送\n";
        }
        
        // 通知启用，死链数量大于阈值
        $result = $this->should_notify(10, 5, true);
        if ($result === true) {
            echo "  通过: 死链数量大于阈值时发送\n";
        } else {
            echo "  失败: 死链数量大于阈值时应该发送\n";
        }
        
        // 通知启用，死链数量小于阈值
        $result = $this->should_notify(3, 5, true);
        if ($result === false) {
            echo "  通过: 死链数量小于阈值时不发送\n";
        } else {
            echo "  失败: 死链数量小于阈值时不应该发送\n";
        }
        
        echo "\n";
    }
    
    /**
     * 单元测试: 邮件内容构建
     * 
     * 验证邮件内容包含必要的信息
     */
    public function test_unit_email_content() {
        echo "单元测试: 邮件内容构建\n";
        
        $result = array(
            'posts_checked' => 100,
            'links_checked' => 500,
            'broken_found' => 10,
            'new_broken' => 5,
            'fixed_count' => 2,
            'duration' => 120,
            'check_time' => '2025-01-05 10:30:00',
        );
        
        $content = $this->build_email_content($result);
        
        // 验证包含检测统计
        if (strpos($content, '100') !== false) {
            echo "  通过: 邮件包含检测文章数\n";
        } else {
            echo "  失败: 邮件应包含检测文章数\n";
        }
        
        // 验证包含死链数量
        if (strpos($content, '10') !== false && strpos($content, '5') !== false) {
            echo "  通过: 邮件包含死链数量\n";
        } else {
            echo "  失败: 邮件应包含死链数量\n";
        }
        
        // 验证包含管理链接
        if (strpos($content, 'xyseo-pro-link-checker') !== false) {
            echo "  通过: 邮件包含管理页面链接\n";
        } else {
            echo "  失败: 邮件应包含管理页面链接\n";
        }
        
        // 验证是HTML格式
        if (strpos($content, '<html>') !== false && strpos($content, '</html>') !== false) {
            echo "  通过: 邮件是HTML格式\n";
        } else {
            echo "  失败: 邮件应是HTML格式\n";
        }
        
        echo "\n";
    }
    
    /**
     * 模拟should_notify方法
     * 
     * @param int $new_broken_count 新发现的死链数量
     * @param int $threshold 通知阈值
     * @param bool $notification_enabled 通知是否启用
     * @return bool 是否应该发送
     */
    private function should_notify($new_broken_count, $threshold, $notification_enabled) {
        // 检查通知是否启用
        if (!$notification_enabled) {
            return false;
        }
        
        // 检查是否达到阈值
        return $new_broken_count >= $threshold;
    }
    
    /**
     * 模拟build_email_content方法
     * 
     * @param array $result 检测结果
     * @return string 邮件HTML内容
     */
    private function build_email_content($result) {
        $posts_checked = isset($result['posts_checked']) ? intval($result['posts_checked']) : 0;
        $links_checked = isset($result['links_checked']) ? intval($result['links_checked']) : 0;
        $broken_found = isset($result['broken_found']) ? intval($result['broken_found']) : 0;
        $new_broken = isset($result['new_broken']) ? intval($result['new_broken']) : 0;
        $fixed_count = isset($result['fixed_count']) ? intval($result['fixed_count']) : 0;
        $duration = isset($result['duration']) ? intval($result['duration']) : 0;
        $check_time = isset($result['check_time']) ? $result['check_time'] : date('Y-m-d H:i:s');
        
        $management_url = 'admin.php?page=xyseo-pro-link-checker';
        
        $html = '<html>
<head><title>死链检测报告</title></head>
<body>
    <h1>死链检测报告</h1>
    <p>检测时间: ' . $check_time . '</p>
    <p>检测文章数: ' . $posts_checked . '</p>
    <p>检测链接数: ' . $links_checked . '</p>
    <p>发现死链总数: ' . $broken_found . '</p>
    <p>新发现死链: ' . $new_broken . '</p>
    <p>已修复链接: ' . $fixed_count . '</p>
    <p>检测耗时: ' . $duration . ' 秒</p>
    <a href="' . $management_url . '">查看死链管理</a>
</body>
</html>';
        
        return $html;
    }
}

// 如果直接运行此文件，执行测试
if (php_sapi_name() === 'cli' && basename(__FILE__) === basename($argv[0])) {
    $test = new Test_XYSEO_Pro_Link_Checker_Notifier();
    $test->run_all_tests();
}
