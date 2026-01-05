<?php
/**
 * 死链检测调度器类
 * 
 * 管理死链检测的定时任务调度、执行和控制
 * 
 * @package XYSEO_Pro
 * @since 3.1.0
 */

defined('ABSPATH') || exit;

class XYSEO_Pro_Scheduled_Link_Checker {
    
    /**
     * 单例实例
     * @var XYSEO_Pro_Scheduled_Link_Checker|null
     */
    private static $instance = null;
    
    /**
     * 定时任务钩子名称
     */
    const CRON_HOOK = 'xyseo_pro_scheduled_link_check';
    const CONTINUE_HOOK = 'xyseo_pro_continue_link_check';
    
    /**
     * 配置管理器
     * @var XYSEO_Pro_Link_Checker_Config|null
     */
    private $config = null;
    
    /**
     * 状态管理器
     * @var XYSEO_Pro_Detection_Status|null
     */
    private $status = null;
    
    /**
     * 历史记录器
     * @var XYSEO_Pro_Detection_History|null
     */
    private $history = null;
    
    /**
     * 通知器
     * @var XYSEO_Pro_Link_Checker_Notifier|null
     */
    private $notifier = null;
    
    /**
     * 链接检测器
     * @var XYSEO_Pro_Link_Checker|null
     */
    private $link_checker = null;
    
    /**
     * 获取单例实例
     * 
     * @return XYSEO_Pro_Scheduled_Link_Checker
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * 初始化
     */
    public function initialize() {
        // 注册自定义cron间隔
        add_filter('cron_schedules', array($this, 'add_cron_schedules'));
        
        // 注册定时任务钩子
        add_action(self::CRON_HOOK, array($this, 'run_scheduled_check'));
        add_action(self::CONTINUE_HOOK, array($this, 'continue_check'));
        
        // [新增] 注册手动触发检测的钩子
        add_action('xyseo_pro_manual_link_check', array($this, 'run_manual_check'));
        
        // 在插件加载时检查并更新定时任务
        add_action('init', array($this, 'maybe_schedule_check'));
        
        // 注册AJAX处理
        add_action('wp_ajax_xyseo_pro_schedule_settings', array($this, 'ajax_save_settings'));
        add_action('wp_ajax_xyseo_pro_trigger_check', array($this, 'ajax_trigger_check'));
        add_action('wp_ajax_xyseo_pro_run_batch', array($this, 'ajax_run_batch'));
        add_action('wp_ajax_xyseo_pro_pause_check', array($this, 'ajax_pause_check'));
        add_action('wp_ajax_xyseo_pro_resume_check', array($this, 'ajax_resume_check'));
        add_action('wp_ajax_xyseo_pro_cancel_check', array($this, 'ajax_cancel_check'));
        add_action('wp_ajax_xyseo_pro_get_check_status', array($this, 'ajax_get_status'));
    }
    
    /**
     * [新增] 执行手动触发的检测任务
     * 不检查 is_enabled()，允许手动触发
     */
    public function run_manual_check() {
        $status = $this->get_status();
        
        // 如果状态不是运行中（可能被取消了），不执行
        if (!$status->is_running()) {
            return array('skipped' => true, 'reason' => 'not_running');
        }
        
        // 记录开始时间
        $start_time = time();
        $started_at = current_time('mysql');
        
        // 记录日志
        if (class_exists('XYSEO_Pro_Common')) {
            XYSEO_Pro_Common::log('开始执行手动死链检测任务', 'info');
        }
        
        // 执行批量检测
        return $this->run_batch_check($start_time, XYSEO_Pro_Detection_History::TRIGGER_MANUAL, $started_at);
    }
    
    /**
     * 获取配置管理器
     */
    private function get_config() {
        if (null === $this->config) {
            $this->config = XYSEO_Pro_Link_Checker_Config::get_instance();
        }
        return $this->config;
    }
    
    /**
     * 获取状态管理器
     */
    private function get_status() {
        if (null === $this->status) {
            $this->status = XYSEO_Pro_Detection_Status::get_instance();
        }
        return $this->status;
    }
    
    /**
     * 获取历史记录器
     */
    private function get_history() {
        if (null === $this->history) {
            $this->history = XYSEO_Pro_Detection_History::get_instance();
        }
        return $this->history;
    }
    
    /**
     * 获取通知器
     */
    private function get_notifier() {
        if (null === $this->notifier) {
            $this->notifier = XYSEO_Pro_Link_Checker_Notifier::get_instance();
        }
        return $this->notifier;
    }
    
    /**
     * 获取链接检测器
     */
    private function get_link_checker() {
        if (null === $this->link_checker) {
            $this->link_checker = XYSEO_Pro_Link_Checker::get_instance();
        }
        return $this->link_checker;
    }
    
    /**
     * 添加自定义cron间隔
     * 
     * @param array $schedules 现有的cron间隔
     * @return array 添加自定义间隔后的数组
     */
    public function add_cron_schedules($schedules) {
        // 添加6小时间隔
        $schedules['xyseo_six_hours'] = array(
            'interval' => 6 * HOUR_IN_SECONDS,
            'display' => __('每6小时', 'xyseo-pro'),
        );
        
        return $schedules;
    }
    
    /**
     * 检查并安排定时任务
     */
    public function maybe_schedule_check() {
        $config = $this->get_config();
        
        // 清除旧的兼容定时任务，避免冲突
        $old_timestamp = wp_next_scheduled('xyseo_pro_check_links');
        if ($old_timestamp) {
            wp_unschedule_event($old_timestamp, 'xyseo_pro_check_links');
        }
        
        if ($config->is_enabled()) {
            $this->update_schedule($config->get_frequency());
        } else {
            $this->unschedule_check();
        }
    }
    
    /**
     * 根据配置更新定时任务计划
     * 
     * @param string $frequency 检测频率
     * @return bool 是否成功更新
     */
    public function update_schedule($frequency) {
        // 先移除现有的定时任务
        $this->unschedule_check();
        
        // 获取cron间隔名称
        $interval = $this->get_config()->get_cron_interval($frequency);
        
        // 安排新的定时任务
        $result = wp_schedule_event(time() + 60, $interval, self::CRON_HOOK);
        
        return $result !== false;
    }
    
    /**
     * 移除定时任务
     */
    public function unschedule_check() {
        $timestamp = wp_next_scheduled(self::CRON_HOOK);
        if ($timestamp) {
            wp_unschedule_event($timestamp, self::CRON_HOOK);
        }
        
        // 同时移除继续检测的任务
        $continue_timestamp = wp_next_scheduled(self::CONTINUE_HOOK);
        if ($continue_timestamp) {
            wp_unschedule_event($continue_timestamp, self::CONTINUE_HOOK);
        }
    }
    
    /**
     * 检查是否在允许的时间段内
     * 
     * @return bool 是否允许执行
     */
    public function is_within_allowed_timeframe() {
        $config = $this->get_config();
        
        // 如果时间段为空，允许任何时间执行
        if ($config->is_timeframe_empty()) {
            return true;
        }
        
        $timeframe = $config->get_preferred_timeframe();
        $current_hour = intval(date('G')); // 0-23
        
        $start = $timeframe['start'];
        $end = $timeframe['end'];
        
        // 处理跨午夜的情况（如22点到6点）
        if ($start > $end) {
            return $current_hour >= $start || $current_hour < $end;
        }
        
        return $current_hour >= $start && $current_hour < $end;
    }
    
    /**
     * 执行定时检测任务
     * 
     * @return array 检测结果摘要
     */
    public function run_scheduled_check() {
        $config = $this->get_config();
        $status = $this->get_status();
        
        // 检查是否启用
        if (!$config->is_enabled()) {
            return array('skipped' => true, 'reason' => 'disabled');
        }
        
        // 检查是否已在运行
        if ($status->is_running()) {
            return array('skipped' => true, 'reason' => 'already_running');
        }
        
        // 检查时间段限制
        if (!$this->is_within_allowed_timeframe()) {
            // 延迟到允许的时间段
            $this->schedule_delayed_check();
            return array('skipped' => true, 'reason' => 'outside_timeframe');
        }
        
        // 开始检测
        return $this->start_check(XYSEO_Pro_Detection_History::TRIGGER_SCHEDULED);
    }
    
    /**
     * 安排延迟检测
     */
    private function schedule_delayed_check() {
        $config = $this->get_config();
        $timeframe = $config->get_preferred_timeframe();
        
        // 计算下一个允许时间
        $current_hour = intval(date('G'));
        $start_hour = $timeframe['start'];
        
        if ($current_hour >= $start_hour) {
            // 明天的开始时间
            $next_time = strtotime("tomorrow {$start_hour}:00");
        } else {
            // 今天的开始时间
            $next_time = strtotime("today {$start_hour}:00");
        }
        
        // 安排单次执行
        if (!wp_next_scheduled(self::CRON_HOOK)) {
            wp_schedule_single_event($next_time, self::CRON_HOOK);
        }
    }
    
    /**
     * 开始检测
     * 
     * @param string $trigger_type 触发类型
     * @return array 检测结果
     */
    public function start_check($trigger_type = 'manual') {
        $config = $this->get_config();
        $status = $this->get_status();
        $link_checker = $this->get_link_checker();
        
        // 记录开始时间
        $start_time = time();
        $started_at = current_time('mysql');
        
        // 获取总文章数
        $total_posts = $this->get_total_posts_count();
        
        // 开始检测
        $status->start_detection($total_posts);
        
        // 记录日志
        if (class_exists('XYSEO_Pro_Common')) {
            XYSEO_Pro_Common::log('开始执行死链定时检测任务', 'info');
        }
        
        // 执行批量检测
        $result = $this->run_batch_check($start_time, $trigger_type, $started_at);
        
        return $result;
    }
    
    /**
     * 执行批量检测
     * 
     * @param int $start_time 开始时间戳
     * @param string $trigger_type 触发类型
     * @param string $started_at 开始时间字符串
     * @return array 检测结果
     */
    private function run_batch_check($start_time, $trigger_type, $started_at) {
        $config = $this->get_config();
        $status = $this->get_status();
        $link_checker = $this->get_link_checker();
        
        $batch_size = $config->get_batch_size();
        $timeout = $config->get_timeout_threshold();
        
        $total_broken = 0;
        $total_checked = 0;
        $total_posts = 0;
        $new_broken = 0;
        $fixed_count = 0;
        
        // 获取检查点（如果有）
        $checkpoint = $status->get_checkpoint();
        $last_post_id = $checkpoint ? $checkpoint['last_post_id'] : 0;
        
        // 循环检测
        while (true) {
            // 检查是否暂停
            if ($status->is_paused()) {
                break;
            }
            
            // 检查超时
            if ((time() - $start_time) > $timeout) {
                // 保存检查点并安排继续执行
                $status->save_checkpoint($last_post_id, 0);
                wp_schedule_single_event(time() + 60, self::CONTINUE_HOOK);
                
                if (class_exists('XYSEO_Pro_Common')) {
                    XYSEO_Pro_Common::log('检测任务超时，已安排继续执行', 'info');
                }
                
                return array(
                    'status' => 'timeout',
                    'posts_checked' => $total_posts,
                    'links_checked' => $total_checked,
                    'broken_found' => $total_broken,
                );
            }
            
            // 获取待检测的文章
            $posts = $this->get_posts_to_check($batch_size, $last_post_id);
            
            if (empty($posts)) {
                // 所有文章检测完成
                break;
            }
            
            // 检测这批文章
            foreach ($posts as $post) {
                $links = $link_checker->extract_links($post->post_content);
                
                foreach ($links as $link) {
                    $total_checked++;
                    $result = $link_checker->check_link($link['url'], 5);
                    
                    if ($result['is_broken']) {
                        $total_broken++;
                        
                        // 检查是否是新死链
                        $existing = $this->get_existing_broken_link($link['url']);
                        if (!$existing) {
                            $new_broken++;
                        }
                        
                        $link_checker->save_broken_link(array(
                            'url' => $link['url'],
                            'post_id' => $post->ID,
                            'post_title' => $post->post_title,
                            'link_text' => isset($link['text']) ? $link['text'] : '',
                            'status_code' => $result['status_code'],
                            'error_message' => $result['error_message'],
                        ));
                    } else {
                        // 检查是否之前是死链现在修复了
                        $existing = $this->get_existing_broken_link($link['url']);
                        if ($existing) {
                            $fixed_count++;
                            $this->remove_broken_link($link['url']);
                        }
                    }
                }
                
                // 更新文章检测时间
                update_post_meta($post->ID, '_xyseo_links_checked', current_time('mysql'));
                $last_post_id = $post->ID;
                $total_posts++;
                
                // 更新进度
                $status->increment_checked(1);
            }
        }
        
        // 检测完成
        $duration = time() - $start_time;
        
        // 保存历史记录
        $this->get_history()->add_record(array(
            'started_at' => $started_at,
            'completed_at' => current_time('mysql'),
            'posts_checked' => $total_posts,
            'links_checked' => $total_checked,
            'broken_found' => $total_broken,
            'new_broken' => $new_broken,
            'fixed_count' => $fixed_count,
            'duration' => $duration,
            'trigger_type' => $trigger_type,
        ));
        
        // 完成检测
        $status->complete_detection($total_broken, $total_checked, $total_posts);
        
        // 发送通知
        $this->get_notifier()->send_notification(array(
            'posts_checked' => $total_posts,
            'links_checked' => $total_checked,
            'broken_found' => $total_broken,
            'new_broken' => $new_broken,
            'fixed_count' => $fixed_count,
            'duration' => $duration,
            'check_time' => current_time('mysql'),
        ));
        
        // 生成死链文件
        $link_checker->generate_broken_links_files();
        
        // 记录日志
        if (class_exists('XYSEO_Pro_Common')) {
            XYSEO_Pro_Common::log(
                sprintf('死链检测完成：检查了 %d 篇文章，%d 个链接，发现 %d 个死链（新增 %d 个）',
                    $total_posts, $total_checked, $total_broken, $new_broken),
                'info'
            );
        }
        
        // 清理过期历史记录
        $this->get_history()->cleanup_old_records();
        
        return array(
            'status' => 'completed',
            'posts_checked' => $total_posts,
            'links_checked' => $total_checked,
            'broken_found' => $total_broken,
            'new_broken' => $new_broken,
            'fixed_count' => $fixed_count,
            'duration' => $duration,
        );
    }
    
    /**
     * 继续检测（从检查点恢复）
     */
    public function continue_check() {
        $status = $this->get_status();
        
        // 如果已暂停或空闲，不继续
        if (!$status->is_running()) {
            return;
        }
        
        // 继续执行
        $checkpoint = $status->get_checkpoint();
        if ($checkpoint) {
            $this->run_batch_check(
                time(),
                XYSEO_Pro_Detection_History::TRIGGER_SCHEDULED,
                current_time('mysql')
            );
        }
    }
    
    /**
     * 获取待检测的文章
     * 
     * @param int $limit 数量限制
     * @param int $after_id 在此ID之后的文章（用于分页）
     * @return array 文章数组
     */
    private function get_posts_to_check($limit, $after_id = 0) {
        global $wpdb;
        
        // [修复] 使用更可靠的分页逻辑
        // 获取7天内未检查过的文章，按修改时间排序
        $seven_days_ago = date('Y-m-d H:i:s', strtotime('-7 days'));
        
        $sql = "SELECT p.ID, p.post_content, p.post_title 
                FROM {$wpdb->posts} p
                LEFT JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id AND pm.meta_key = '_xyseo_links_checked'
                WHERE p.post_type IN ('post', 'page')
                AND p.post_status = 'publish'
                AND (pm.meta_value IS NULL OR pm.meta_value < %s)";
        
        // 如果有after_id，添加ID条件实现分页
        if ($after_id > 0) {
            $sql .= " AND p.ID < %d";
            $sql .= " ORDER BY p.ID DESC LIMIT %d";
            $results = $wpdb->get_results($wpdb->prepare($sql, $seven_days_ago, $after_id, $limit));
        } else {
            $sql .= " ORDER BY p.ID DESC LIMIT %d";
            $results = $wpdb->get_results($wpdb->prepare($sql, $seven_days_ago, $limit));
        }
        
        return $results ? $results : array();
    }
    
    /**
     * 获取总文章数
     * 
     * @return int 文章总数
     */
    private function get_total_posts_count() {
        $post_count = wp_count_posts('post');
        $page_count = wp_count_posts('page');
        
        return intval($post_count->publish) + intval($page_count->publish);
    }
    
    /**
     * 获取已存在的死链记录
     * 
     * @param string $url URL
     * @return object|null 记录或null
     */
    private function get_existing_broken_link($url) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'xyseo_broken_links';
        
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$table_name} WHERE url_hash = %s",
            md5($url)
        ));
    }
    
    /**
     * 移除死链记录
     * 
     * @param string $url URL
     */
    private function remove_broken_link($url) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'xyseo_broken_links';
        
        $wpdb->delete(
            $table_name,
            array('url_hash' => md5($url)),
            array('%s')
        );
    }
    
    /**
     * 暂停检测任务
     * 
     * @return bool 是否成功暂停
     */
    public function pause_detection() {
        $status = $this->get_status();
        
        if (!$status->is_running()) {
            return false;
        }
        
        return $status->set_status(XYSEO_Pro_Detection_Status::STATUS_PAUSED);
    }
    
    /**
     * 恢复检测任务
     * 
     * @return bool 是否成功恢复
     */
    public function resume_detection() {
        $status = $this->get_status();
        
        if (!$status->is_paused()) {
            return false;
        }
        
        $status->set_status(XYSEO_Pro_Detection_Status::STATUS_RUNNING);
        
        // 安排继续执行
        wp_schedule_single_event(time() + 5, self::CONTINUE_HOOK);
        
        return true;
    }
    
    /**
     * 取消检测任务
     * 
     * @return bool 是否成功取消
     */
    public function cancel_detection() {
        $status = $this->get_status();
        
        // 清除检查点和状态
        $status->clear_checkpoint();
        $status->set_status(XYSEO_Pro_Detection_Status::STATUS_IDLE);
        
        // 移除继续执行的任务
        $timestamp = wp_next_scheduled(self::CONTINUE_HOOK);
        if ($timestamp) {
            wp_unschedule_event($timestamp, self::CONTINUE_HOOK);
        }
        
        return true;
    }
    
    /**
     * 手动触发检测
     */
    public function trigger_manual_check() {
        return $this->start_check(XYSEO_Pro_Detection_History::TRIGGER_MANUAL);
    }
    
    // ========== AJAX处理方法 ==========
    
    /**
     * AJAX: 保存设置
     */
    public function ajax_save_settings() {
        check_ajax_referer('xyseo_pro_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('权限不足', 'xyseo-pro')));
        }
        
        $config = $this->get_config();
        
        // 保存设置
        if (isset($_POST['enabled'])) {
            $config->set_enabled($_POST['enabled'] === '1');
        }
        if (isset($_POST['frequency'])) {
            $config->set_frequency(sanitize_text_field($_POST['frequency']));
        }
        if (isset($_POST['start_hour']) && isset($_POST['end_hour'])) {
            $config->set_preferred_timeframe(
                intval($_POST['start_hour']),
                intval($_POST['end_hour'])
            );
        }
        if (isset($_POST['batch_size'])) {
            $config->set_batch_size(intval($_POST['batch_size']));
        }
        if (isset($_POST['notification_enabled'])) {
            $config->set_notification_enabled($_POST['notification_enabled'] === '1');
        }
        if (isset($_POST['notification_email'])) {
            $config->set_notification_email(sanitize_email($_POST['notification_email']));
        }
        if (isset($_POST['notification_threshold'])) {
            $config->set_notification_threshold(intval($_POST['notification_threshold']));
        }
        
        // 更新定时任务
        $this->maybe_schedule_check();
        
        wp_send_json_success(array('message' => __('设置已保存', 'xyseo-pro')));
    }
    
    /**
     * AJAX: 触发检测
     * [修复] 改为分批AJAX方式执行，不依赖WordPress cron
     */
    public function ajax_trigger_check() {
        check_ajax_referer('xyseo_pro_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('权限不足', 'xyseo-pro')));
        }
        
        $status = $this->get_status();
        
        if ($status->is_running()) {
            wp_send_json_error(array('message' => __('检测任务正在执行中', 'xyseo-pro')));
        }
        
        // 设置状态为运行中
        $total_posts = $this->get_total_posts_count();
        $status->start_detection($total_posts);
        
        wp_send_json_success(array(
            'message' => __('检测任务已启动', 'xyseo-pro'),
            'total_posts' => $total_posts,
        ));
    }
    
    /**
     * AJAX: 执行一批检测
     * [新增] 分批执行检测，每次处理一批文章
     */
    public function ajax_run_batch() {
        check_ajax_referer('xyseo_pro_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('权限不足', 'xyseo-pro')));
        }
        
        $status = $this->get_status();
        
        // 检查状态
        if (!$status->is_running()) {
            wp_send_json_error(array('message' => __('检测未在运行', 'xyseo-pro'), 'status' => 'not_running'));
        }
        
        // 检查是否暂停
        if ($status->is_paused()) {
            wp_send_json_success(array('status' => 'paused', 'message' => __('检测已暂停', 'xyseo-pro')));
            return;
        }
        
        $config = $this->get_config();
        $link_checker = $this->get_link_checker();
        $batch_size = $config->get_batch_size();
        
        // 获取检查点
        $checkpoint = $status->get_checkpoint();
        $last_post_id = $checkpoint ? $checkpoint['last_post_id'] : 0;
        
        // 获取待检测的文章
        $posts = $this->get_posts_to_check($batch_size, $last_post_id);
        
        if (empty($posts)) {
            // 所有文章检测完成
            $progress = $status->get_progress();
            $all_data = $status->get_all();
            $started_at = $all_data['started_at'] ?? current_time('mysql');
            
            // 保存历史记录
            $this->get_history()->add_record(array(
                'started_at' => $started_at,
                'completed_at' => current_time('mysql'),
                'posts_checked' => $progress['checked'],
                'links_checked' => $progress['links_checked'] ?? 0,
                'broken_found' => $progress['broken_found'] ?? 0,
                'new_broken' => $progress['new_broken'] ?? 0,
                'fixed_count' => $progress['fixed_count'] ?? 0,
                'duration' => $started_at ? (time() - strtotime($started_at)) : 0,
                'trigger_type' => XYSEO_Pro_Detection_History::TRIGGER_MANUAL,
            ));
            
            // 完成检测
            $status->complete_detection(
                $progress['broken_found'] ?? 0,
                $progress['links_checked'] ?? 0,
                $progress['checked']
            );
            
            // 发送通知
            $duration = $started_at ? (time() - strtotime($started_at)) : 0;
            $this->get_notifier()->send_notification(array(
                'posts_checked' => $progress['checked'],
                'links_checked' => $progress['links_checked'] ?? 0,
                'broken_found' => $progress['broken_found'] ?? 0,
                'new_broken' => $progress['new_broken'] ?? 0,
                'fixed_count' => $progress['fixed_count'] ?? 0,
                'duration' => $duration,
                'check_time' => current_time('mysql'),
            ));
            
            // 生成死链文件
            $link_checker->generate_broken_links_files();
            
            // 清理过期历史记录
            $this->get_history()->cleanup_old_records();
            
            wp_send_json_success(array(
                'status' => 'completed',
                'message' => __('检测完成', 'xyseo-pro'),
                'progress' => $status->get_progress(),
            ));
            return;
        }
        
        // 检测这批文章
        $batch_broken = 0;
        $batch_checked = 0;
        $batch_new_broken = 0;
        $batch_fixed = 0;
        
        foreach ($posts as $post) {
            $links = $link_checker->extract_links($post->post_content);
            
            foreach ($links as $link) {
                $batch_checked++;
                $result = $link_checker->check_link($link['url'], 5);
                
                if ($result['is_broken']) {
                    $batch_broken++;
                    
                    // 检查是否是新死链
                    $existing = $this->get_existing_broken_link($link['url']);
                    if (!$existing) {
                        $batch_new_broken++;
                    }
                    
                    $link_checker->save_broken_link(array(
                        'url' => $link['url'],
                        'post_id' => $post->ID,
                        'post_title' => $post->post_title,
                        'link_text' => isset($link['text']) ? $link['text'] : '',
                        'status_code' => $result['status_code'],
                        'error_message' => $result['error_message'],
                    ));
                } else {
                    // 检查是否之前是死链现在修复了
                    $existing = $this->get_existing_broken_link($link['url']);
                    if ($existing) {
                        $batch_fixed++;
                        $this->remove_broken_link($link['url']);
                    }
                }
            }
            
            // 更新文章检测时间
            update_post_meta($post->ID, '_xyseo_links_checked', current_time('mysql'));
            $last_post_id = $post->ID;
        }
        
        // 更新进度
        $status->increment_checked(count($posts));
        $status->save_checkpoint($last_post_id, 0);
        
        // 更新累计统计
        $progress = $status->get_progress();
        $status->update_stats(
            ($progress['links_checked'] ?? 0) + $batch_checked,
            ($progress['broken_found'] ?? 0) + $batch_broken,
            ($progress['new_broken'] ?? 0) + $batch_new_broken,
            ($progress['fixed_count'] ?? 0) + $batch_fixed
        );
        
        wp_send_json_success(array(
            'status' => 'running',
            'message' => sprintf(__('已检测 %d 篇文章', 'xyseo-pro'), count($posts)),
            'progress' => $status->get_progress(),
            'batch' => array(
                'posts' => count($posts),
                'links' => $batch_checked,
                'broken' => $batch_broken,
            ),
        ));
    }
    
    /**
     * AJAX: 暂停检测
     */
    public function ajax_pause_check() {
        check_ajax_referer('xyseo_pro_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('权限不足', 'xyseo-pro')));
        }
        
        if ($this->pause_detection()) {
            wp_send_json_success(array('message' => __('检测已暂停', 'xyseo-pro')));
        } else {
            wp_send_json_error(array('message' => __('无法暂停，检测未在运行', 'xyseo-pro')));
        }
    }
    
    /**
     * AJAX: 恢复检测
     */
    public function ajax_resume_check() {
        check_ajax_referer('xyseo_pro_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('权限不足', 'xyseo-pro')));
        }
        
        if ($this->resume_detection()) {
            wp_send_json_success(array('message' => __('检测已恢复', 'xyseo-pro')));
        } else {
            wp_send_json_error(array('message' => __('无法恢复，检测未暂停', 'xyseo-pro')));
        }
    }
    
    /**
     * AJAX: 取消检测
     */
    public function ajax_cancel_check() {
        check_ajax_referer('xyseo_pro_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('权限不足', 'xyseo-pro')));
        }
        
        $this->cancel_detection();
        wp_send_json_success(array('message' => __('检测已取消', 'xyseo-pro')));
    }
    
    /**
     * AJAX: 获取状态
     */
    public function ajax_get_status() {
        check_ajax_referer('xyseo_pro_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('权限不足', 'xyseo-pro')));
        }
        
        $status = $this->get_status();
        $progress = $status->get_progress();
        $last_info = $status->get_last_check_info();
        
        wp_send_json_success(array(
            'status' => $status->get_status(),
            'status_label' => $status->get_status_label(),
            'progress' => $progress,
            'last_check' => $last_info,
            'next_check' => $status->get_next_check_time(),
        ));
    }
}
