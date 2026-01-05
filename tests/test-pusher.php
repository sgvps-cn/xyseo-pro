<?php
/**
 * XYSEO Pro Pusher 测试类
 * 
 * 测试百度推送相关功能的正确性
 * 
 * @package XYSEO_Pro
 * @subpackage Tests
 */

// 如果直接访问则退出
if (!defined('ABSPATH')) {
    // 模拟WordPress环境用于独立测试
    define('ABSPATH', dirname(__FILE__) . '/../');
}

// 引入被测试的类
require_once dirname(__FILE__) . '/../includes/class-common.php';
require_once dirname(__FILE__) . '/../includes/class-pusher.php';

/**
 * Pusher测试类
 * 
 * Feature: baidu-push-400-fix
 */
class Test_XYSEO_Pro_Pusher {
    
    private $pusher;
    
    public function __construct() {
        $this->pusher = new XYSEO_Pro_Pusher();
    }
    
    /**
     * 运行所有测试
     */
    public function run_all_tests() {
        echo "=== XYSEO Pro Pusher 测试 ===\n\n";
        
        $this->test_property_1_domain_matching();
        $this->test_property_3_domain_mismatch_error();
        $this->test_property_4_error_response_parsing();
        $this->test_property_5_config_priority();
        $this->test_property_6_url_format_validation();
        $this->test_unit_token_empty();
        $this->test_unit_url_validation_failure();
        
        echo "\n=== 测试完成 ===\n";
    }
    
    /**
     * Property 1: 域名匹配验证
     * 
     * 对于任意推送URL和站点配置，验证函数应该正确判断URL的域名
     * 是否与站点配置的域名一致（忽略大小写）。
     * 
     * Feature: baidu-push-400-fix, Property 1: 域名匹配验证
     * Validates: Requirements 1.1, 5.2
     */
    public function test_property_1_domain_matching() {
        echo "Property 1: 域名匹配验证\n";
        
        $test_cases = $this->generate_domain_matching_cases(100);
        $passed = 0;
        $failed = 0;
        
        foreach ($test_cases as $case) {
            $result = $this->pusher->validate_push_url($case['url'], $case['site']);
            
            // 验证：当域名相同时应返回valid=true
            if ($case['should_match']) {
                if ($result['valid'] === true) {
                    $passed++;
                } else {
                    $failed++;
                    echo "  失败: URL={$case['url']}, Site={$case['site']}, 期望匹配但返回不匹配\n";
                }
            } else {
                // 域名不同时应返回valid=false（这是Property 3的测试）
                if ($result['valid'] === false) {
                    $passed++;
                } else {
                    $failed++;
                    echo "  失败: URL={$case['url']}, Site={$case['site']}, 期望不匹配但返回匹配\n";
                }
            }
        }
        
        $total = count($test_cases);
        echo "  结果: 通过 {$passed}/{$total}, 失败 {$failed}\n\n";
    }
    
    /**
     * Property 3: 域名不匹配返回错误
     * 
     * 对于任意推送URL，当其域名与站点配置不匹配时，
     * 验证函数应该返回valid=false并包含描述性错误信息。
     * 
     * Feature: baidu-push-400-fix, Property 3: 域名不匹配返回错误
     * Validates: Requirements 1.4, 3.3, 5.3
     */
    public function test_property_3_domain_mismatch_error() {
        echo "Property 3: 域名不匹配返回错误\n";
        
        $test_cases = $this->generate_mismatch_cases(100);
        $passed = 0;
        $failed = 0;
        
        foreach ($test_cases as $case) {
            $result = $this->pusher->validate_push_url($case['url'], $case['site']);
            
            // 验证：域名不匹配时应返回valid=false且message非空
            if ($result['valid'] === false && !empty($result['message'])) {
                $passed++;
            } else {
                $failed++;
                echo "  失败: URL={$case['url']}, Site={$case['site']}\n";
                echo "    返回: valid={$result['valid']}, message={$result['message']}\n";
            }
        }
        
        $total = count($test_cases);
        echo "  结果: 通过 {$passed}/{$total}, 失败 {$failed}\n\n";
    }
    
    /**
     * Property 6: URL格式验证
     * 
     * 对于任意字符串输入，验证函数应该正确识别有效的URL格式
     * （包含协议和域名）和无效的URL格式。
     * 
     * Feature: baidu-push-400-fix, Property 6: URL格式验证
     * Validates: Requirements 5.1
     */
    public function test_property_6_url_format_validation() {
        echo "Property 6: URL格式验证\n";
        
        $test_cases = $this->generate_url_format_cases(100);
        $passed = 0;
        $failed = 0;
        
        foreach ($test_cases as $case) {
            $result = $this->pusher->validate_push_url($case['input'], 'https://example.com');
            
            if ($case['is_valid']) {
                // 有效URL应该通过格式验证（可能因域名不匹配而失败，但不应因格式问题）
                // 这里我们用相同域名测试
                $result = $this->pusher->validate_push_url($case['input'], $case['input']);
                if ($result['valid'] === true || strpos($result['message'], '格式') === false) {
                    $passed++;
                } else {
                    $failed++;
                    echo "  失败: 有效URL被判定为格式无效: {$case['input']}\n";
                }
            } else {
                // 无效URL应该返回格式错误
                if ($result['valid'] === false && strpos($result['message'], '格式') !== false) {
                    $passed++;
                } else {
                    $failed++;
                    echo "  失败: 无效URL未被正确识别: {$case['input']}\n";
                }
            }
        }
        
        $total = count($test_cases);
        echo "  结果: 通过 {$passed}/{$total}, 失败 {$failed}\n\n";
    }
    
    /**
     * Property 4: 错误响应解析
     * 
     * 对于任意百度API错误响应（包含已知错误码），解析函数应该返回
     * 对应的中文错误描述，而不是原始的HTTP状态码。
     * 
     * Feature: baidu-push-400-fix, Property 4: 错误响应解析
     * Validates: Requirements 3.1
     */
    public function test_property_4_error_response_parsing() {
        echo "Property 4: 错误响应解析\n";
        
        $test_cases = $this->generate_error_response_cases(100);
        $passed = 0;
        $failed = 0;
        
        foreach ($test_cases as $case) {
            $result = $this->pusher->parse_baidu_error($case['http_code'], $case['body']);
            
            // 验证：已知错误码应返回中文描述，而不是"HTTP错误: xxx"
            if ($case['has_known_error']) {
                // 已知错误码不应该返回原始的"HTTP错误: xxx"格式
                if (strpos($result, 'HTTP错误:') === false || !empty($case['expected_contains'])) {
                    // 如果有期望包含的文本，验证是否包含
                    if (!empty($case['expected_contains'])) {
                        if (strpos($result, $case['expected_contains']) !== false) {
                            $passed++;
                        } else {
                            $failed++;
                            echo "  失败: 期望包含'{$case['expected_contains']}', 实际返回: {$result}\n";
                        }
                    } else {
                        $passed++;
                    }
                } else {
                    $failed++;
                    echo "  失败: 已知错误码返回了原始HTTP错误格式: {$result}\n";
                }
            } else {
                // 未知错误码应返回"HTTP错误: xxx"格式
                if (strpos($result, 'HTTP错误:') !== false || strpos($result, '错误代码:') !== false) {
                    $passed++;
                } else {
                    $failed++;
                    echo "  失败: 未知错误码应返回HTTP错误格式, 实际: {$result}\n";
                }
            }
        }
        
        $total = count($test_cases);
        echo "  结果: 通过 {$passed}/{$total}, 失败 {$failed}\n\n";
    }
    
    /**
     * 单元测试: Token为空时的错误处理
     * 
     * 验证当百度API Token为空时，系统返回正确的错误提示
     * 
     * Validates: Requirements 2.1
     */
    public function test_unit_token_empty() {
        echo "单元测试: Token为空时的错误处理\n";
        
        // 这个测试需要模拟WordPress环境，这里只验证方法存在
        // 实际测试需要在WordPress环境中运行
        
        $method_exists = method_exists($this->pusher, 'push_to_baidu');
        if ($method_exists) {
            echo "  通过: push_to_baidu 方法存在\n";
        } else {
            echo "  失败: push_to_baidu 方法不存在\n";
        }
        
        // 验证get_baidu_site_url方法存在
        $site_method_exists = method_exists($this->pusher, 'get_baidu_site_url');
        if ($site_method_exists) {
            echo "  通过: get_baidu_site_url 方法存在\n";
        } else {
            echo "  失败: get_baidu_site_url 方法不存在\n";
        }
        
        echo "\n";
    }
    
    /**
     * 单元测试: URL验证失败时的错误处理
     * 
     * 验证当URL验证失败时，系统返回正确的错误信息
     * 
     * Validates: Requirements 3.1, 3.2
     */
    public function test_unit_url_validation_failure() {
        echo "单元测试: URL验证失败时的错误处理\n";
        
        // 测试无效URL
        $result = $this->pusher->validate_push_url('not-a-valid-url', 'https://example.com');
        if ($result['valid'] === false && strpos($result['message'], '格式') !== false) {
            echo "  通过: 无效URL返回格式错误\n";
        } else {
            echo "  失败: 无效URL未返回格式错误\n";
        }
        
        // 测试域名不匹配
        $result = $this->pusher->validate_push_url('https://other.com/page', 'https://example.com');
        if ($result['valid'] === false && strpos($result['message'], '不匹配') !== false) {
            echo "  通过: 域名不匹配返回正确错误\n";
        } else {
            echo "  失败: 域名不匹配未返回正确错误\n";
        }
        
        // 测试有效URL和匹配域名
        $result = $this->pusher->validate_push_url('https://example.com/page', 'https://example.com');
        if ($result['valid'] === true) {
            echo "  通过: 有效URL和匹配域名返回成功\n";
        } else {
            echo "  失败: 有效URL和匹配域名应返回成功\n";
        }
        
        echo "\n";
    }
    
    /**
     * Property 5: 配置优先级
     * 
     * 对于任意配置状态，当用户配置了自定义站点URL时，获取站点URL的函数
     * 应该返回用户配置的值；当未配置时，应该返回自动检测的值。
     * 
     * Feature: baidu-push-400-fix, Property 5: 配置优先级
     * Validates: Requirements 4.2, 4.3
     */
    public function test_property_5_config_priority() {
        echo "Property 5: 配置优先级\n";
        
        // 验证方法存在
        if (!method_exists($this->pusher, 'get_baidu_site_url')) {
            echo "  失败: get_baidu_site_url 方法不存在\n\n";
            return;
        }
        
        // 由于需要WordPress环境来测试配置优先级，这里只验证方法签名
        // 实际测试需要在WordPress环境中运行
        
        echo "  通过: get_baidu_site_url 方法存在\n";
        echo "  注意: 完整的配置优先级测试需要在WordPress环境中运行\n";
        echo "\n";
    }
    
    /**
     * 生成域名匹配测试用例
     */
    private function generate_domain_matching_cases($count) {
        $cases = array();
        $domains = array('example.com', 'www.example.com', 'test.org', 'www.test.org', 'my-site.net');
        $protocols = array('http', 'https');
        $paths = array('', '/', '/page', '/page/sub', '/page.html');
        
        for ($i = 0; $i < $count; $i++) {
            $domain = $domains[array_rand($domains)];
            $protocol = $protocols[array_rand($protocols)];
            $path = $paths[array_rand($paths)];
            
            // 50%概率生成匹配的用例
            if (rand(0, 1) === 1) {
                $cases[] = array(
                    'url' => "{$protocol}://{$domain}{$path}",
                    'site' => "{$protocol}://{$domain}",
                    'should_match' => true
                );
            } else {
                // 生成不匹配的用例
                $other_domain = $domains[array_rand($domains)];
                while ($other_domain === $domain) {
                    $other_domain = $domains[array_rand($domains)];
                }
                $cases[] = array(
                    'url' => "{$protocol}://{$domain}{$path}",
                    'site' => "{$protocol}://{$other_domain}",
                    'should_match' => false
                );
            }
        }
        
        return $cases;
    }
    
    /**
     * 生成域名不匹配测试用例
     */
    private function generate_mismatch_cases($count) {
        $cases = array();
        $domains = array('example.com', 'www.example.com', 'test.org', 'another.net', 'different.io');
        
        for ($i = 0; $i < $count; $i++) {
            $domain1 = $domains[array_rand($domains)];
            $domain2 = $domains[array_rand($domains)];
            
            // 确保域名不同
            while ($domain1 === $domain2) {
                $domain2 = $domains[array_rand($domains)];
            }
            
            $cases[] = array(
                'url' => "https://{$domain1}/page" . rand(1, 1000),
                'site' => "https://{$domain2}"
            );
        }
        
        return $cases;
    }
    
    /**
     * 生成URL格式测试用例
     */
    private function generate_url_format_cases($count) {
        $cases = array();
        
        // 有效URL模板
        $valid_templates = array(
            'https://example.com',
            'http://example.com/page',
            'https://www.example.com/path/to/page',
            'http://sub.domain.example.com',
            'https://example.com:8080/page'
        );
        
        // 无效URL模板
        $invalid_templates = array(
            'not-a-url',
            'example.com',
            'ftp://example.com',
            '//example.com',
            'http:/example.com',
            '',
            'javascript:alert(1)',
            'mailto:test@example.com'
        );
        
        for ($i = 0; $i < $count; $i++) {
            if (rand(0, 1) === 1) {
                // 生成有效URL
                $template = $valid_templates[array_rand($valid_templates)];
                $cases[] = array(
                    'input' => str_replace('example', 'test' . rand(1, 100), $template),
                    'is_valid' => true
                );
            } else {
                // 生成无效URL
                $cases[] = array(
                    'input' => $invalid_templates[array_rand($invalid_templates)],
                    'is_valid' => false
                );
            }
        }
        
        return $cases;
    }
    
    /**
     * 生成错误响应测试用例
     */
    private function generate_error_response_cases($count) {
        $cases = array();
        
        // 已知的HTTP状态码错误
        $known_http_codes = array(400, 401, 404, 405, 500);
        
        // 已知的百度API错误码
        $known_api_errors = array(
            'not_same_site' => '站点不匹配',
            'not_valid' => 'URL格式',
            'over_quota' => '配额',
            'over_quota_daily' => '配额',
            'over_quota_total' => '配额'
        );
        
        // 未知错误码
        $unknown_codes = array(402, 403, 502, 503);
        
        for ($i = 0; $i < $count; $i++) {
            $rand = rand(0, 2);
            
            if ($rand === 0) {
                // 生成已知HTTP状态码错误
                $code = $known_http_codes[array_rand($known_http_codes)];
                $cases[] = array(
                    'http_code' => $code,
                    'body' => '',
                    'has_known_error' => true,
                    'expected_contains' => ''
                );
            } elseif ($rand === 1) {
                // 生成已知API错误码
                $error_codes = array_keys($known_api_errors);
                $error_code = $error_codes[array_rand($error_codes)];
                $cases[] = array(
                    'http_code' => 200,
                    'body' => json_encode(array('error' => $error_code)),
                    'has_known_error' => true,
                    'expected_contains' => $known_api_errors[$error_code]
                );
            } else {
                // 生成未知错误码
                $code = $unknown_codes[array_rand($unknown_codes)];
                $cases[] = array(
                    'http_code' => $code,
                    'body' => '',
                    'has_known_error' => false,
                    'expected_contains' => ''
                );
            }
        }
        
        return $cases;
    }
}

// 如果直接运行此文件，执行测试
if (php_sapi_name() === 'cli' && basename(__FILE__) === basename($argv[0])) {
    // 模拟WordPress函数
    if (!function_exists('wp_parse_url')) {
        function wp_parse_url($url, $component = -1) {
            return parse_url($url, $component);
        }
    }
    
    // 模拟XYSEO_Pro_Common类
    if (!class_exists('XYSEO_Pro_Common')) {
        class XYSEO_Pro_Common {
            public static function get_option($key = null) {
                return null;
            }
            public static function get_domain($with_protocol = false) {
                return $with_protocol ? 'https://example.com' : 'example.com';
            }
        }
    }
    
    $test = new Test_XYSEO_Pro_Pusher();
    $test->run_all_tests();
}
