<?php
/**
 * 死链检测通知器类
 * 
 * 处理死链检测结果的通知发送
 * 
 * @package XYSEO_Pro
 * @since 3.1.0
 */

defined('ABSPATH') || exit;

class XYSEO_Pro_Link_Checker_Notifier {
    
    /**
     * 单例实例
     * @var XYSEO_Pro_Link_Checker_Notifier|null
     */
    private static $instance = null;
    
    /**
     * 配置管理器实例
     * @var XYSEO_Pro_Link_Checker_Config|null
     */
    private $config = null;
    
    /**
     * 获取单例实例
     * 
     * @return XYSEO_Pro_Link_Checker_Notifier
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * 构造函数
     */
    private function __construct() {
        // 延迟加载配置管理器
    }
    
    /**
     * 获取配置管理器
     * 
     * @return XYSEO_Pro_Link_Checker_Config
     */
    private function get_config() {
        if (null === $this->config) {
            $this->config = XYSEO_Pro_Link_Checker_Config::get_instance();
        }
        return $this->config;
    }
    
    /**
     * 发送检测完成通知
     * 
     * @param array $result 检测结果
     * @return bool 是否发送成功
     */
    public function send_notification($result) {
        // 检查是否应该发送通知
        $new_broken = isset($result['new_broken']) ? intval($result['new_broken']) : 0;
        
        if (!$this->should_notify($new_broken)) {
            return false;
        }
        
        // 获取收件人邮箱
        $to = $this->get_config()->get_notification_email();
        
        if (empty($to)) {
            return false;
        }
        
        // 构建邮件
        $subject = $this->build_email_subject($result);
        $content = $this->build_email_content($result);
        $headers = $this->get_email_headers();
        
        // 发送邮件
        $sent = wp_mail($to, $subject, $content, $headers);
        
        // 记录日志
        if (class_exists('XYSEO_Pro_Common')) {
            if ($sent) {
                XYSEO_Pro_Common::log(
                    sprintf('死链检测通知已发送至 %s，发现 %d 个新死链', $to, $new_broken),
                    'info'
                );
            } else {
                XYSEO_Pro_Common::log(
                    sprintf('死链检测通知发送失败: %s', $to),
                    'error'
                );
            }
        }
        
        return $sent;
    }
    
    /**
     * 检查是否应该发送通知
     * 
     * @param int $new_broken_count 新发现的死链数量
     * @return bool 是否应该发送
     */
    public function should_notify($new_broken_count) {
        $config = $this->get_config();
        
        // 检查通知是否启用
        if (!$config->is_notification_enabled()) {
            return false;
        }
        
        // 检查是否达到阈值
        $threshold = $config->get_notification_threshold();
        
        return $new_broken_count >= $threshold;
    }
    
    /**
     * 构建邮件主题
     * 
     * @param array $result 检测结果
     * @return string 邮件主题
     */
    private function build_email_subject($result) {
        $site_name = get_bloginfo('name');
        $new_broken = isset($result['new_broken']) ? intval($result['new_broken']) : 0;
        
        return sprintf(
            /* translators: 1: site name, 2: number of broken links */
            __('[%1$s] 死链检测报告：发现 %2$d 个新死链', 'xyseo-pro'),
            $site_name,
            $new_broken
        );
    }
    
    /**
     * 构建通知邮件内容
     * 
     * @param array $result 检测结果
     * @return string 邮件HTML内容
     */
    public function build_email_content($result) {
        $site_name = get_bloginfo('name');
        $site_url = home_url();
        $management_url = $this->get_management_url();
        
        // 提取结果数据
        $posts_checked = isset($result['posts_checked']) ? intval($result['posts_checked']) : 0;
        $links_checked = isset($result['links_checked']) ? intval($result['links_checked']) : 0;
        $broken_found = isset($result['broken_found']) ? intval($result['broken_found']) : 0;
        $new_broken = isset($result['new_broken']) ? intval($result['new_broken']) : 0;
        $fixed_count = isset($result['fixed_count']) ? intval($result['fixed_count']) : 0;
        $duration = isset($result['duration']) ? intval($result['duration']) : 0;
        $check_time = isset($result['check_time']) ? $result['check_time'] : current_time('mysql');
        
        // 构建HTML内容
        $html = '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: #0073aa; color: #fff; padding: 20px; text-align: center; border-radius: 4px 4px 0 0; }
        .content { background: #f9f9f9; padding: 20px; border: 1px solid #ddd; border-top: none; }
        .stats { background: #fff; padding: 15px; margin: 15px 0; border-radius: 4px; border: 1px solid #eee; }
        .stats-row { display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #eee; }
        .stats-row:last-child { border-bottom: none; }
        .stats-label { color: #666; }
        .stats-value { font-weight: bold; }
        .alert { background: #fff3cd; border: 1px solid #ffc107; padding: 15px; border-radius: 4px; margin: 15px 0; }
        .alert-danger { background: #f8d7da; border-color: #f5c6cb; }
        .btn { display: inline-block; padding: 10px 20px; background: #0073aa; color: #fff; text-decoration: none; border-radius: 4px; margin-top: 15px; }
        .btn:hover { background: #005a87; }
        .footer { text-align: center; padding: 20px; color: #666; font-size: 12px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>' . esc_html__('死链检测报告', 'xyseo-pro') . '</h1>
            <p>' . esc_html($site_name) . '</p>
        </div>
        <div class="content">';
        
        // 警告信息
        if ($new_broken > 0) {
            $html .= '
            <div class="alert alert-danger">
                <strong>' . esc_html__('⚠️ 发现新死链', 'xyseo-pro') . '</strong><br>
                ' . sprintf(
                    esc_html__('本次检测发现 %d 个新的死链，请及时处理以避免影响SEO和用户体验。', 'xyseo-pro'),
                    $new_broken
                ) . '
            </div>';
        }
        
        // 统计信息
        $html .= '
            <div class="stats">
                <h3>' . esc_html__('检测统计', 'xyseo-pro') . '</h3>
                <div class="stats-row">
                    <span class="stats-label">' . esc_html__('检测时间', 'xyseo-pro') . '</span>
                    <span class="stats-value">' . esc_html($check_time) . '</span>
                </div>
                <div class="stats-row">
                    <span class="stats-label">' . esc_html__('检测文章数', 'xyseo-pro') . '</span>
                    <span class="stats-value">' . esc_html($posts_checked) . '</span>
                </div>
                <div class="stats-row">
                    <span class="stats-label">' . esc_html__('检测链接数', 'xyseo-pro') . '</span>
                    <span class="stats-value">' . esc_html($links_checked) . '</span>
                </div>
                <div class="stats-row">
                    <span class="stats-label">' . esc_html__('发现死链总数', 'xyseo-pro') . '</span>
                    <span class="stats-value" style="color: #dc3545;">' . esc_html($broken_found) . '</span>
                </div>
                <div class="stats-row">
                    <span class="stats-label">' . esc_html__('新发现死链', 'xyseo-pro') . '</span>
                    <span class="stats-value" style="color: #dc3545;">' . esc_html($new_broken) . '</span>
                </div>
                <div class="stats-row">
                    <span class="stats-label">' . esc_html__('已修复链接', 'xyseo-pro') . '</span>
                    <span class="stats-value" style="color: #28a745;">' . esc_html($fixed_count) . '</span>
                </div>
                <div class="stats-row">
                    <span class="stats-label">' . esc_html__('检测耗时', 'xyseo-pro') . '</span>
                    <span class="stats-value">' . esc_html($this->format_duration($duration)) . '</span>
                </div>
            </div>
            
            <p>' . esc_html__('点击下方按钮查看详细的死链列表并进行处理：', 'xyseo-pro') . '</p>
            <a href="' . esc_url($management_url) . '" class="btn">' . esc_html__('查看死链管理', 'xyseo-pro') . '</a>
        </div>
        <div class="footer">
            <p>' . sprintf(
                esc_html__('此邮件由 %s 的 XYSEO Pro 插件自动发送', 'xyseo-pro'),
                '<a href="' . esc_url($site_url) . '">' . esc_html($site_name) . '</a>'
            ) . '</p>
            <p>' . esc_html__('如需修改通知设置，请前往 WordPress 后台 > XYSEO Pro > 死链检测', 'xyseo-pro') . '</p>
        </div>
    </div>
</body>
</html>';
        
        return $html;
    }
    
    /**
     * 获取死链管理页面URL
     * 
     * @return string 管理页面URL
     */
    public function get_management_url() {
        return admin_url('admin.php?page=xyseo-pro-broken-links');
    }
    
    /**
     * 获取邮件头
     * 
     * @return array 邮件头数组
     */
    private function get_email_headers() {
        $headers = array(
            'Content-Type: text/html; charset=UTF-8',
        );
        
        // 添加发件人
        $from_name = get_bloginfo('name');
        $from_email = get_option('admin_email');
        
        if ($from_email) {
            $headers[] = "From: {$from_name} <{$from_email}>";
        }
        
        return $headers;
    }
    
    /**
     * 格式化持续时间
     * 
     * @param int $seconds 秒数
     * @return string 格式化的时间字符串
     */
    private function format_duration($seconds) {
        if ($seconds < 60) {
            return sprintf(__('%d 秒', 'xyseo-pro'), $seconds);
        }
        
        $minutes = floor($seconds / 60);
        $remaining_seconds = $seconds % 60;
        
        if ($minutes < 60) {
            return sprintf(__('%d 分 %d 秒', 'xyseo-pro'), $minutes, $remaining_seconds);
        }
        
        $hours = floor($minutes / 60);
        $remaining_minutes = $minutes % 60;
        
        return sprintf(__('%d 小时 %d 分', 'xyseo-pro'), $hours, $remaining_minutes);
    }
    
    /**
     * 发送测试通知
     * 
     * @return bool 是否发送成功
     */
    public function send_test_notification() {
        $result = array(
            'posts_checked' => 100,
            'links_checked' => 500,
            'broken_found' => 5,
            'new_broken' => 3,
            'fixed_count' => 2,
            'duration' => 120,
            'check_time' => current_time('mysql'),
        );
        
        // 临时设置阈值为0以确保发送
        $config = $this->get_config();
        $original_threshold = $config->get_notification_threshold();
        $config->set_notification_threshold(0);
        
        $sent = $this->send_notification($result);
        
        // 恢复原始阈值
        $config->set_notification_threshold($original_threshold);
        
        return $sent;
    }
}
