<?php
/**
 * 死链检测类
 * 
 * @package XYSEO_Pro
 * @since 3.0.0
 * @since 3.1.0 集成定时自动检测机制
 * [修复] 添加自动检测定时任务注册
 * [修复] 添加文章保存时异步检查的action钩子
 * [新增] 集成可配置的定时检测调度器
 */

defined('ABSPATH') || exit;

// 引入定时检测相关类
require_once dirname(__FILE__) . '/class-link-checker-config.php';
require_once dirname(__FILE__) . '/class-detection-status.php';
require_once dirname(__FILE__) . '/class-detection-history.php';
require_once dirname(__FILE__) . '/class-link-checker-notifier.php';
require_once dirname(__FILE__) . '/class-scheduled-link-checker.php';

class XYSEO_Pro_Link_Checker {
    
    private static $instance = null;
    
    /**
     * 调度器实例
     * @var XYSEO_Pro_Scheduled_Link_Checker|null
     */
    private $scheduler = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function initialize() {
        // 在插件激活时创建表
        register_activation_hook(XYSEO_PRO_PLUGIN_DIR . 'xyseo-pro.php', array($this, 'maybe_create_table'));
        
        // 同时在admin_init时检查，以处理手动安装的情况
        add_action('admin_init', array($this, 'maybe_create_table'));
        
        // [修复] 注册定时任务钩子（保留兼容性）
        add_action('xyseo_pro_check_links', array($this, 'scheduled_link_check'));
        
        // [修复] 注册文章保存时异步检查的钩子
        add_action('xyseo_pro_check_post_links', array($this, 'async_check_post_links'), 10, 2);
        
        // [修复] 在插件加载时注册定时任务（使用新的调度器）
        add_action('init', array($this, 'schedule_link_check_cron'));
        
        // [新增] 初始化定时检测调度器
        $this->init_scheduler();
        
        // [新增] 注册异步生成死链文件的钩子
        add_action('xyseo_pro_generate_broken_links_files', array($this, 'generate_broken_links_files'));
        
        // AJAX处理
        add_action('wp_ajax_xyseo_pro_scan_links', array($this, 'ajax_scan_links'));
        add_action('wp_ajax_xyseo_pro_check_single_link', array($this, 'ajax_check_single_link'));
        add_action('wp_ajax_xyseo_pro_get_broken_links', array($this, 'ajax_get_broken_links'));
        add_action('wp_ajax_xyseo_pro_dismiss_link', array($this, 'ajax_dismiss_link'));
        add_action('wp_ajax_xyseo_pro_recheck_link', array($this, 'ajax_recheck_link'));
        add_action('wp_ajax_xyseo_pro_delete_broken_link', array($this, 'ajax_delete_broken_link'));
        // [新增] 手动生成死链文件的AJAX
        add_action('wp_ajax_xyseo_pro_generate_broken_links_files', array($this, 'ajax_generate_broken_links_files'));
        // [新增] 获取检测历史记录的AJAX
        add_action('wp_ajax_xyseo_pro_get_detection_history', array($this, 'ajax_get_detection_history'));
        
        // 文章保存时扫描链接
        add_action('save_post', array($this, 'scan_post_links'), 20, 2);
    }
    
    /**
     * [新增] 初始化定时检测调度器
     */
    private function init_scheduler() {
        $this->scheduler = XYSEO_Pro_Scheduled_Link_Checker::get_instance();
        $this->scheduler->initialize();
    }
    
    /**
     * [新增] 获取调度器实例
     * 
     * @return XYSEO_Pro_Scheduled_Link_Checker
     */
    public function get_scheduler() {
        if (null === $this->scheduler) {
            $this->init_scheduler();
        }
        return $this->scheduler;
    }
    
    /**
     * [新增] 获取配置管理器实例
     * 
     * @return XYSEO_Pro_Link_Checker_Config
     */
    public function get_config() {
        return XYSEO_Pro_Link_Checker_Config::get_instance();
    }
    
    /**
     * [新增] 获取状态管理器实例
     * 
     * @return XYSEO_Pro_Detection_Status
     */
    public function get_detection_status() {
        return XYSEO_Pro_Detection_Status::get_instance();
    }
    
    /**
     * [新增] 获取历史记录器实例
     * 
     * @return XYSEO_Pro_Detection_History
     */
    public function get_detection_history() {
        return XYSEO_Pro_Detection_History::get_instance();
    }
    
    /**
     * [修复] 注册死链检测定时任务
     * 使用新的配置管理器来决定检测频率
     * 
     * 注意：新版本统一使用 XYSEO_Pro_Scheduled_Link_Checker 调度器
     * 旧的 xyseo_pro_check_links 钩子仅作为兼容保留，不再主动注册
     */
    public function schedule_link_check_cron() {
        // 检查是否启用死链检测
        $options = XYSEO_Pro_Common::get_option();
        
        // [修复] 始终清除旧的定时任务，避免与新调度器冲突
        $old_timestamp = wp_next_scheduled('xyseo_pro_check_links');
        if ($old_timestamp) {
            wp_unschedule_event($old_timestamp, 'xyseo_pro_check_links');
        }
        
        if (!empty($options['enable_link_checker'])) {
            // 新版本统一使用 XYSEO_Pro_Scheduled_Link_Checker 调度器
            // 调度器会在 maybe_schedule_check() 中自动处理定时任务的注册
            // 这里不再注册旧的 xyseo_pro_check_links 钩子
            return;
        } else {
            // 如果禁用了死链检测，移除所有定时任务
            $new_timestamp = wp_next_scheduled('xyseo_pro_scheduled_link_check');
            if ($new_timestamp) {
                wp_unschedule_event($new_timestamp, 'xyseo_pro_scheduled_link_check');
            }
            
            // 移除继续检测的任务
            $continue_timestamp = wp_next_scheduled('xyseo_pro_continue_link_check');
            if ($continue_timestamp) {
                wp_unschedule_event($continue_timestamp, 'xyseo_pro_continue_link_check');
            }
        }
    }
    
    /**
     * [新增] AJAX: 获取检测历史记录
     */
    public function ajax_get_detection_history() {
        check_ajax_referer('xyseo_pro_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('权限不足', 'xyseo-pro')));
        }
        
        $page = isset($_POST['page']) ? intval($_POST['page']) : 1;
        $per_page = isset($_POST['per_page']) ? intval($_POST['per_page']) : 20;
        $offset = ($page - 1) * $per_page;
        
        $history = $this->get_detection_history();
        $records = $history->get_records($per_page, $offset);
        $total = $history->get_total_count();
        $stats = $history->get_stats(30);
        
        wp_send_json_success(array(
            'records' => $records,
            'total' => $total,
            'pages' => ceil($total / $per_page),
            'stats' => $stats,
        ));
    }
    
    /**
     * 检查并创建死链检测数据表
     */
    public function maybe_create_table() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'xyseo_broken_links';
        $charset_collate = $wpdb->get_charset_collate();
        
        // 检查表是否存在
        $table_exists = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = %s AND table_name = %s",
                DB_NAME,
                $table_name
            )
        );
        
        if ($table_exists) {
            return;
        }
        
        $sql = "CREATE TABLE {$table_name} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            url varchar(2048) NOT NULL,
            url_hash varchar(32) NOT NULL,
            post_id bigint(20) unsigned NOT NULL DEFAULT 0,
            post_title varchar(255) DEFAULT '',
            link_text varchar(255) DEFAULT '',
            status_code int(11) DEFAULT 0,
            error_message varchar(255) DEFAULT '',
            link_type varchar(20) DEFAULT 'internal',
            first_detected datetime DEFAULT NULL,
            last_checked datetime DEFAULT NULL,
            check_count int(11) DEFAULT 1,
            is_dismissed tinyint(1) DEFAULT 0,
            PRIMARY KEY (id),
            UNIQUE KEY url_hash (url_hash),
            KEY post_id (post_id),
            KEY status_code (status_code),
            KEY is_dismissed (is_dismissed)
        ) {$charset_collate};";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
        
        // 记录表版本
        update_option('xyseo_pro_broken_links_table_version', '1.0');
    }

    /**
     * 文章保存时扫描链接
     */
    public function scan_post_links($post_id, $post = null) {
        // 检查是否启用
        $options = XYSEO_Pro_Common::get_option();
        if (empty($options['enable_link_checker'])) {
            return;
        }
        
        // 跳过自动保存和修订版本
        if (wp_is_post_revision($post_id) || wp_is_post_autosave($post_id)) {
            return;
        }
        
        if (!$post) {
            $post = get_post($post_id);
        }
        
        if (!$post || !in_array($post->post_status, array('publish', 'draft'))) {
            return;
        }
        
        // 提取链接
        $links = $this->extract_links($post->post_content);
        
        // [修复] 异步检查链接（避免阻塞保存）
        if (!empty($links)) {
            wp_schedule_single_event(time() + 5, 'xyseo_pro_check_post_links', array($post_id, $links));
        }
    }
    
    /**
     * [修复] 异步检查文章链接
     * 由wp_schedule_single_event调用
     */
    public function async_check_post_links($post_id, $links) {
        $post = get_post($post_id);
        if (!$post) {
            return;
        }
        
        foreach ($links as $link) {
            $result = $this->check_link($link['url'], 5);
            
            if ($result['is_broken']) {
                $this->save_broken_link(array(
                    'url' => $link['url'],
                    'post_id' => $post_id,
                    'post_title' => $post->post_title,
                    'link_text' => isset($link['text']) ? $link['text'] : '',
                    'status_code' => $result['status_code'],
                    'error_message' => $result['error_message']
                ));
            } else {
                // 如果链接已修复，从死链表中移除
                $this->remove_fixed_link($link['url']);
            }
        }
        
        // 更新检查时间
        update_post_meta($post_id, '_xyseo_links_checked', current_time('mysql'));
    }
    
    /**
     * 提取内容中的链接
     */
    public function extract_links($content) {
        $links = array();
        
        // 匹配所有 <a> 标签
        preg_match_all('/<a[^>]+href=["\']([^"\']+)["\'][^>]*>(.*?)<\/a>/is', $content, $matches, PREG_SET_ORDER);
        
        foreach ($matches as $match) {
            $url = $match[1];
            $text = strip_tags($match[2]);
            
            // 跳过锚点链接、javascript、mailto等
            if (preg_match('/^(#|javascript:|mailto:|tel:)/i', $url)) {
                continue;
            }
            
            // 处理相对URL
            if (strpos($url, '//') === false) {
                $url = home_url($url);
            } elseif (strpos($url, '//') === 0) {
                $url = 'https:' . $url;
            }
            
            $links[] = array(
                'url' => $url,
                'text' => mb_substr($text, 0, 100)
            );
        }
        
        // 匹配图片链接
        preg_match_all('/<img[^>]+src=["\']([^"\']+)["\'][^>]*>/is', $content, $img_matches);
        
        foreach ($img_matches[1] as $img_url) {
            if (strpos($img_url, '//') === false) {
                $img_url = home_url($img_url);
            } elseif (strpos($img_url, '//') === 0) {
                $img_url = 'https:' . $img_url;
            }
            
            $links[] = array(
                'url' => $img_url,
                'text' => '[图片]',
                'type' => 'image'
            );
        }
        
        return $links;
    }
    
    /**
     * 检查单个链接
     */
    public function check_link($url, $timeout = 10) {
        $result = array(
            'url' => $url,
            'status_code' => 0,
            'error_message' => '',
            'is_broken' => false
        );
        
        // 使用 WordPress HTTP API
        $response = wp_remote_head($url, array(
            'timeout' => $timeout,
            'redirection' => 5,
            'sslverify' => false,
            'user-agent' => 'XYSEO Pro Link Checker/1.0'
        ));
        
        if (is_wp_error($response)) {
            $result['error_message'] = $response->get_error_message();
            $result['is_broken'] = true;
            return $result;
        }
        
        $status_code = wp_remote_retrieve_response_code($response);
        $result['status_code'] = $status_code;
        
        // 判断是否为死链
        if ($status_code >= 400 || $status_code === 0) {
            $result['is_broken'] = true;
            $result['error_message'] = $this->get_status_message($status_code);
        }
        
        return $result;
    }
    
    /**
     * 获取HTTP状态码对应的消息
     */
    private function get_status_message($code) {
        $messages = array(
            0 => __('无法连接', 'xyseo-pro'),
            400 => __('错误请求', 'xyseo-pro'),
            401 => __('未授权', 'xyseo-pro'),
            403 => __('禁止访问', 'xyseo-pro'),
            404 => __('页面不存在', 'xyseo-pro'),
            500 => __('服务器错误', 'xyseo-pro'),
            502 => __('网关错误', 'xyseo-pro'),
            503 => __('服务不可用', 'xyseo-pro'),
            504 => __('网关超时', 'xyseo-pro')
        );
        
        return isset($messages[$code]) ? $messages[$code] : sprintf(__('HTTP %d', 'xyseo-pro'), $code);
    }

    /**
     * 保存死链记录
     * [修复] 保存后自动触发文件生成
     */
    public function save_broken_link($data) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'xyseo_broken_links';
        
        $url_hash = md5($data['url']);
        
        // 检查是否已存在
        $existing = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$table_name} WHERE url_hash = %s",
            $url_hash
        ));
        
        $link_type = $this->get_link_type($data['url']);
        $result_id = 0;
        
        if ($existing) {
            // 更新现有记录
            $wpdb->update(
                $table_name,
                array(
                    'status_code' => $data['status_code'],
                    'error_message' => $data['error_message'],
                    'last_checked' => current_time('mysql'),
                    'check_count' => $existing->check_count + 1
                ),
                array('id' => $existing->id),
                array('%d', '%s', '%s', '%d'),
                array('%d')
            );
            $result_id = $existing->id;
        } else {
            // 插入新记录
            $wpdb->insert(
                $table_name,
                array(
                    'url' => $data['url'],
                    'url_hash' => $url_hash,
                    'post_id' => isset($data['post_id']) ? $data['post_id'] : 0,
                    'post_title' => isset($data['post_title']) ? $data['post_title'] : '',
                    'link_text' => isset($data['link_text']) ? $data['link_text'] : '',
                    'status_code' => $data['status_code'],
                    'error_message' => $data['error_message'],
                    'link_type' => $link_type,
                    'first_detected' => current_time('mysql'),
                    'last_checked' => current_time('mysql'),
                    'check_count' => 1,
                    'is_dismissed' => 0
                ),
                array('%s', '%s', '%d', '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%d', '%d')
            );
            $result_id = $wpdb->insert_id;
            
            // [新增] 新增死链时，安排异步生成文件（避免频繁生成）
            if (!wp_next_scheduled('xyseo_pro_generate_broken_links_files')) {
                wp_schedule_single_event(time() + 60, 'xyseo_pro_generate_broken_links_files');
            }
        }
        
        return $result_id;
    }
    
    /**
     * 获取链接类型（内部/外部）
     */
    private function get_link_type($url) {
        $site_url = home_url();
        
        if (strpos($url, $site_url) === 0) {
            return 'internal';
        }
        
        return 'external';
    }
    
    /**
     * 移除已修复的链接
     */
    private function remove_fixed_link($url) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'xyseo_broken_links';
        
        $wpdb->delete(
            $table_name,
            array('url_hash' => md5($url)),
            array('%s')
        );
    }
    
    /**
     * 获取死链列表
     */
    public function get_broken_links($args = array()) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'xyseo_broken_links';
        
        $defaults = array(
            'per_page' => 20,
            'page' => 1,
            'link_type' => '',
            'status_code' => '',
            'show_dismissed' => false,
            'orderby' => 'last_checked',
            'order' => 'DESC'
        );
        
        $args = wp_parse_args($args, $defaults);
        
        $where = array('1=1');
        $params = array();
        
        if (!$args['show_dismissed']) {
            $where[] = 'is_dismissed = 0';
        }
        
        if (!empty($args['link_type'])) {
            $where[] = 'link_type = %s';
            $params[] = $args['link_type'];
        }
        
        if (!empty($args['status_code'])) {
            $where[] = 'status_code = %d';
            $params[] = $args['status_code'];
        }
        
        $where_clause = implode(' AND ', $where);
        
        // 获取总数
        if (!empty($params)) {
            $total = $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM {$table_name} WHERE {$where_clause}",
                $params
            ));
        } else {
            $total = $wpdb->get_var("SELECT COUNT(*) FROM {$table_name} WHERE {$where_clause}");
        }
        
        // 获取数据
        $offset = ($args['page'] - 1) * $args['per_page'];
        $orderby = sanitize_sql_orderby($args['orderby'] . ' ' . $args['order']);
        
        $query_params = array_merge($params, array($args['per_page'], $offset));
        
        if (!empty($params)) {
            $links = $wpdb->get_results($wpdb->prepare(
                "SELECT * FROM {$table_name} WHERE {$where_clause} ORDER BY {$orderby} LIMIT %d OFFSET %d",
                $query_params
            ), ARRAY_A);
        } else {
            $links = $wpdb->get_results($wpdb->prepare(
                "SELECT * FROM {$table_name} WHERE {$where_clause} ORDER BY {$orderby} LIMIT %d OFFSET %d",
                array($args['per_page'], $offset)
            ), ARRAY_A);
        }
        
        return array(
            'links' => $links,
            'total' => intval($total),
            'pages' => ceil($total / $args['per_page'])
        );
    }
    
    /**
     * 获取统计信息
     */
    public function get_stats() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'xyseo_broken_links';
        
        $stats = array(
            'total' => 0,
            'internal' => 0,
            'external' => 0,
            'dismissed' => 0,
            'by_status' => array()
        );
        
        // 检查表是否存在
        $table_exists = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = %s AND table_name = %s",
                DB_NAME,
                $table_name
            )
        );
        
        if (!$table_exists) {
            return $stats;
        }
        
        // 总数（不含已忽略）
        $stats['total'] = intval($wpdb->get_var(
            "SELECT COUNT(*) FROM {$table_name} WHERE is_dismissed = 0"
        ));
        
        // 内部链接
        $stats['internal'] = intval($wpdb->get_var(
            "SELECT COUNT(*) FROM {$table_name} WHERE link_type = 'internal' AND is_dismissed = 0"
        ));
        
        // 外部链接
        $stats['external'] = intval($wpdb->get_var(
            "SELECT COUNT(*) FROM {$table_name} WHERE link_type = 'external' AND is_dismissed = 0"
        ));
        
        // 已忽略
        $stats['dismissed'] = intval($wpdb->get_var(
            "SELECT COUNT(*) FROM {$table_name} WHERE is_dismissed = 1"
        ));
        
        // 按状态码分组
        $by_status = $wpdb->get_results(
            "SELECT status_code, COUNT(*) as count FROM {$table_name} WHERE is_dismissed = 0 GROUP BY status_code ORDER BY count DESC",
            ARRAY_A
        );
        
        foreach ($by_status as $row) {
            $stats['by_status'][$row['status_code']] = intval($row['count']);
        }
        
        return $stats;
    }

    /**
     * [修复] 定时任务：自动检测死链
     * 每次检查一批文章，避免一次性检查太多导致超时
     */
    public function scheduled_link_check() {
        // 检查是否启用
        $options = XYSEO_Pro_Common::get_option();
        if (empty($options['enable_link_checker'])) {
            return;
        }
        
        // [修复] 如果新调度器正在运行，跳过旧的检测逻辑避免冲突
        $status = $this->get_detection_status();
        if ($status->is_running() || $status->is_paused()) {
            if (class_exists('XYSEO_Pro_Common')) {
                XYSEO_Pro_Common::log('跳过旧版检测：新调度器正在运行', 'info');
            }
            return;
        }
        
        // [修复] 如果新调度器已启用，不执行旧的检测逻辑
        $config = $this->get_config();
        if ($config->is_enabled()) {
            if (class_exists('XYSEO_Pro_Common')) {
                XYSEO_Pro_Common::log('跳过旧版检测：新调度器已启用', 'info');
            }
            return;
        }
        
        // 记录日志
        if (class_exists('XYSEO_Pro_Common')) {
            XYSEO_Pro_Common::log('开始执行死链自动检测任务（兼容模式）', 'info');
        }
        
        // 每次检查一批文章
        $batch_size = 10;
        
        // 获取需要检查的文章（7天内未检查过的）
        $posts = get_posts(array(
            'post_type' => array('post', 'page'),
            'post_status' => 'publish',
            'posts_per_page' => $batch_size,
            'orderby' => 'modified',
            'order' => 'DESC',
            'meta_query' => array(
                'relation' => 'OR',
                array(
                    'key' => '_xyseo_links_checked',
                    'compare' => 'NOT EXISTS'
                ),
                array(
                    'key' => '_xyseo_links_checked',
                    'value' => date('Y-m-d H:i:s', strtotime('-7 days')),
                    'compare' => '<',
                    'type' => 'DATETIME'
                )
            )
        ));
        
        if (empty($posts)) {
            // 所有文章都已检查过，记录日志
            if (class_exists('XYSEO_Pro_Common')) {
                XYSEO_Pro_Common::log('死链检测：所有文章已检查完毕', 'info');
            }
            return;
        }
        
        $broken_count = 0;
        $checked_count = 0;
        
        foreach ($posts as $post) {
            $links = $this->extract_links($post->post_content);
            
            foreach ($links as $link) {
                $checked_count++;
                $result = $this->check_link($link['url'], 5);
                
                if ($result['is_broken']) {
                    $broken_count++;
                    $this->save_broken_link(array(
                        'url' => $link['url'],
                        'post_id' => $post->ID,
                        'post_title' => $post->post_title,
                        'link_text' => isset($link['text']) ? $link['text'] : '',
                        'status_code' => $result['status_code'],
                        'error_message' => $result['error_message']
                    ));
                } else {
                    // 如果链接已修复，从死链表中移除
                    $this->remove_fixed_link($link['url']);
                }
            }
            
            // 更新检查时间
            update_post_meta($post->ID, '_xyseo_links_checked', current_time('mysql'));
        }
        
        // 记录日志
        if (class_exists('XYSEO_Pro_Common')) {
            XYSEO_Pro_Common::log(
                sprintf('死链检测完成：检查了 %d 篇文章，%d 个链接，发现 %d 个死链', 
                    count($posts), $checked_count, $broken_count),
                'info'
            );
        }
        
        // [新增] 检测完成后生成死链文件
        $this->generate_broken_links_files();
    }
    
    /**
     * 检查指定文章的链接
     */
    public function check_post_links($post_id) {
        $post = get_post($post_id);
        if (!$post) {
            return;
        }
        
        $links = $this->extract_links($post->post_content);
        
        foreach ($links as $link) {
            $result = $this->check_link($link['url']);
            
            if ($result['is_broken']) {
                $this->save_broken_link(array(
                    'url' => $link['url'],
                    'post_id' => $post_id,
                    'post_title' => $post->post_title,
                    'link_text' => isset($link['text']) ? $link['text'] : '',
                    'status_code' => $result['status_code'],
                    'error_message' => $result['error_message']
                ));
            } else {
                // 如果链接已修复，从死链表中移除
                $this->remove_fixed_link($link['url']);
            }
        }
        
        // 更新检查时间
        update_post_meta($post_id, '_xyseo_links_checked', current_time('mysql'));
    }

    /**
     * AJAX: 扫描所有链接
     */
    public function ajax_scan_links() {
        check_ajax_referer('xyseo_pro_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('权限不足', 'xyseo-pro')));
        }
        
        $page = isset($_POST['page']) ? intval($_POST['page']) : 1;
        $per_page = 10;
        
        // 获取文章
        $posts = get_posts(array(
            'post_type' => array('post', 'page'),
            'post_status' => 'publish',
            'posts_per_page' => $per_page,
            'paged' => $page,
            'orderby' => 'ID',
            'order' => 'ASC'
        ));
        
        // 获取总数
        $total_posts = wp_count_posts('post')->publish + wp_count_posts('page')->publish;
        $total_pages = ceil($total_posts / $per_page);
        
        $broken_count = 0;
        $checked_count = 0;
        
        foreach ($posts as $post) {
            $links = $this->extract_links($post->post_content);
            
            foreach ($links as $link) {
                $checked_count++;
                $result = $this->check_link($link['url'], 5);
                
                if ($result['is_broken']) {
                    $broken_count++;
                    $this->save_broken_link(array(
                        'url' => $link['url'],
                        'post_id' => $post->ID,
                        'post_title' => $post->post_title,
                        'link_text' => isset($link['text']) ? $link['text'] : '',
                        'status_code' => $result['status_code'],
                        'error_message' => $result['error_message']
                    ));
                }
            }
            
            update_post_meta($post->ID, '_xyseo_links_checked', current_time('mysql'));
        }
        
        $is_complete = $page >= $total_pages;
        
        wp_send_json_success(array(
            'page' => $page,
            'total_pages' => $total_pages,
            'checked' => $checked_count,
            'broken' => $broken_count,
            'is_complete' => $is_complete,
            'progress' => round(($page / max($total_pages, 1)) * 100),
            'message' => $is_complete 
                ? sprintf(__('扫描完成，共发现 %d 个死链', 'xyseo-pro'), $this->get_stats()['total'])
                : sprintf(__('正在扫描... %d%%', 'xyseo-pro'), round(($page / max($total_pages, 1)) * 100))
        ));
    }
    
    /**
     * AJAX: 检查单个链接
     */
    public function ajax_check_single_link() {
        check_ajax_referer('xyseo_pro_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('权限不足', 'xyseo-pro')));
        }
        
        $url = isset($_POST['url']) ? esc_url_raw($_POST['url']) : '';
        
        if (empty($url)) {
            wp_send_json_error(array('message' => __('URL不能为空', 'xyseo-pro')));
        }
        
        $result = $this->check_link($url);
        
        wp_send_json_success(array(
            'url' => $url,
            'status_code' => $result['status_code'],
            'is_broken' => $result['is_broken'],
            'error_message' => $result['error_message']
        ));
    }
    
    /**
     * AJAX: 获取死链列表
     */
    public function ajax_get_broken_links() {
        check_ajax_referer('xyseo_pro_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('权限不足', 'xyseo-pro')));
        }
        
        $args = array(
            'page' => isset($_POST['page']) ? intval($_POST['page']) : 1,
            'per_page' => isset($_POST['per_page']) ? intval($_POST['per_page']) : 20,
            'link_type' => isset($_POST['link_type']) ? sanitize_text_field($_POST['link_type']) : '',
            'show_dismissed' => isset($_POST['show_dismissed']) && $_POST['show_dismissed'] === '1'
        );
        
        $result = $this->get_broken_links($args);
        $stats = $this->get_stats();
        
        wp_send_json_success(array(
            'links' => $result['links'],
            'total' => $result['total'],
            'pages' => $result['pages'],
            'stats' => $stats
        ));
    }
    
    /**
     * AJAX: 忽略链接
     */
    public function ajax_dismiss_link() {
        check_ajax_referer('xyseo_pro_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('权限不足', 'xyseo-pro')));
        }
        
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        
        if (!$id) {
            wp_send_json_error(array('message' => __('无效的ID', 'xyseo-pro')));
        }
        
        global $wpdb;
        $table_name = $wpdb->prefix . 'xyseo_broken_links';
        
        $result = $wpdb->update(
            $table_name,
            array('is_dismissed' => 1),
            array('id' => $id),
            array('%d'),
            array('%d')
        );
        
        if ($result !== false) {
            wp_send_json_success(array('message' => __('已忽略该链接', 'xyseo-pro')));
        } else {
            wp_send_json_error(array('message' => __('操作失败', 'xyseo-pro')));
        }
    }
    
    /**
     * AJAX: 重新检查链接
     */
    public function ajax_recheck_link() {
        check_ajax_referer('xyseo_pro_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('权限不足', 'xyseo-pro')));
        }
        
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        
        if (!$id) {
            wp_send_json_error(array('message' => __('无效的ID', 'xyseo-pro')));
        }
        
        global $wpdb;
        $table_name = $wpdb->prefix . 'xyseo_broken_links';
        
        $link = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$table_name} WHERE id = %d",
            $id
        ));
        
        if (!$link) {
            wp_send_json_error(array('message' => __('链接不存在', 'xyseo-pro')));
        }
        
        $result = $this->check_link($link->url);
        
        if ($result['is_broken']) {
            // 更新记录
            $wpdb->update(
                $table_name,
                array(
                    'status_code' => $result['status_code'],
                    'error_message' => $result['error_message'],
                    'last_checked' => current_time('mysql'),
                    'check_count' => $link->check_count + 1
                ),
                array('id' => $id),
                array('%d', '%s', '%s', '%d'),
                array('%d')
            );
            
            wp_send_json_success(array(
                'is_broken' => true,
                'status_code' => $result['status_code'],
                'message' => __('链接仍然无效', 'xyseo-pro')
            ));
        } else {
            // 链接已修复，删除记录
            $wpdb->delete($table_name, array('id' => $id), array('%d'));
            
            wp_send_json_success(array(
                'is_broken' => false,
                'status_code' => $result['status_code'],
                'message' => __('链接已修复，已从列表中移除', 'xyseo-pro')
            ));
        }
    }
    
    /**
     * AJAX: 删除死链记录
     */
    public function ajax_delete_broken_link() {
        check_ajax_referer('xyseo_pro_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('权限不足', 'xyseo-pro')));
        }
        
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        
        if (!$id) {
            wp_send_json_error(array('message' => __('无效的ID', 'xyseo-pro')));
        }
        
        global $wpdb;
        $table_name = $wpdb->prefix . 'xyseo_broken_links';
        
        $result = $wpdb->delete($table_name, array('id' => $id), array('%d'));
        
        if ($result !== false) {
            wp_send_json_success(array('message' => __('已删除该记录', 'xyseo-pro')));
        } else {
            wp_send_json_error(array('message' => __('删除失败', 'xyseo-pro')));
        }
    }
    
    /**
     * 获取下次自动检测时间
     */
    public static function get_next_check_time() {
        // 优先检查新的定时任务钩子
        $timestamp = wp_next_scheduled('xyseo_pro_scheduled_link_check');
        
        // 如果新钩子没有安排，检查旧的兼容钩子
        if (!$timestamp) {
            $timestamp = wp_next_scheduled('xyseo_pro_check_links');
        }
        
        if ($timestamp) {
            return date_i18n('Y-m-d H:i:s', $timestamp);
        }
        return __('未安排', 'xyseo-pro');
    }
    
    /**
     * 手动触发一次检测
     */
    public function trigger_check() {
        $this->scheduled_link_check();
    }
    
    /**
     * [新增] 生成死链文件（TXT和XML格式）
     * 每个文件最多50000个网址，且小于10MB
     * 
     * @return array 生成的文件信息
     */
    public function generate_broken_links_files() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'xyseo_broken_links';
        
        // 获取所有未忽略的死链
        $broken_links = $wpdb->get_results(
            "SELECT url FROM {$table_name} WHERE is_dismissed = 0 ORDER BY last_checked DESC",
            ARRAY_A
        );
        
        if (empty($broken_links)) {
            return array(
                'success' => false,
                'message' => __('没有发现死链', 'xyseo-pro'),
                'files' => array()
            );
        }
        
        // 获取上传目录
        $upload_dir = wp_upload_dir();
        $broken_links_dir = $upload_dir['basedir'] . '/xyseo-pro/broken-links';
        
        // 确保目录存在
        if (!file_exists($broken_links_dir)) {
            wp_mkdir_p($broken_links_dir);
        }
        
        // 清除旧文件
        $this->clear_old_broken_links_files($broken_links_dir);
        
        // 配置限制
        $max_urls_per_file = 50000;  // 每个文件最多50000个网址
        $max_file_size = 10 * 1024 * 1024;  // 10MB
        
        // 提取URL列表
        $urls = array_column($broken_links, 'url');
        
        // 生成文件
        $txt_files = $this->generate_txt_files($urls, $broken_links_dir, $max_urls_per_file, $max_file_size);
        $xml_files = $this->generate_xml_files($urls, $broken_links_dir, $max_urls_per_file, $max_file_size);
        
        $all_files = array_merge($txt_files, $xml_files);
        
        // 记录日志
        if (class_exists('XYSEO_Pro_Common')) {
            XYSEO_Pro_Common::log(
                sprintf('死链文件已生成：共 %d 个URL，生成 %d 个文件', count($urls), count($all_files)),
                'info'
            );
        }
        
        // 保存文件信息到选项
        update_option('xyseo_pro_broken_links_files', array(
            'generated_at' => current_time('mysql'),
            'total_urls' => count($urls),
            'files' => $all_files
        ));
        
        return array(
            'success' => true,
            'message' => sprintf(__('成功生成 %d 个文件，共 %d 个死链', 'xyseo-pro'), count($all_files), count($urls)),
            'files' => $all_files
        );
    }
    
    /**
     * [新增] 生成TXT格式的死链文件
     */
    private function generate_txt_files($urls, $dir, $max_urls, $max_size) {
        $files = array();
        $file_index = 1;
        $current_urls = array();
        $current_size = 0;
        
        foreach ($urls as $url) {
            $url_line = $url . "\n";
            $url_size = strlen($url_line);
            
            // 检查是否需要创建新文件
            if (count($current_urls) >= $max_urls || ($current_size + $url_size) > $max_size) {
                if (!empty($current_urls)) {
                    $file_info = $this->write_txt_file($current_urls, $dir, $file_index);
                    if ($file_info) {
                        $files[] = $file_info;
                    }
                    $file_index++;
                    $current_urls = array();
                    $current_size = 0;
                }
            }
            
            $current_urls[] = $url;
            $current_size += $url_size;
        }
        
        // 写入最后一批
        if (!empty($current_urls)) {
            $file_info = $this->write_txt_file($current_urls, $dir, $file_index);
            if ($file_info) {
                $files[] = $file_info;
            }
        }
        
        return $files;
    }
    
    /**
     * [新增] 写入单个TXT文件
     * [修改] 同时写入根目录
     */
    private function write_txt_file($urls, $dir, $index) {
        $filename = 'broken-links-' . $index . '.txt';
        $filepath = $dir . '/' . $filename;
        
        $content = implode("\n", $urls);
        
        $result = file_put_contents($filepath, $content);
        
        if ($result !== false) {
            $upload_dir = wp_upload_dir();
            
            // [新增] 同时写入根目录
            $root_filepath = ABSPATH . $filename;
            @file_put_contents($root_filepath, $content);
            $root_exists = file_exists($root_filepath);
            
            return array(
                'filename' => $filename,
                'filepath' => $filepath,
                'url' => $upload_dir['baseurl'] . '/xyseo-pro/broken-links/' . $filename,
                'root_filepath' => $root_filepath,
                'root_url' => home_url('/' . $filename),
                'root_exists' => $root_exists,
                'format' => 'txt',
                'url_count' => count($urls),
                'file_size' => filesize($filepath),
                'file_size_formatted' => size_format(filesize($filepath))
            );
        }
        
        return null;
    }
    
    /**
     * [新增] 生成XML格式的死链文件
     */
    private function generate_xml_files($urls, $dir, $max_urls, $max_size) {
        $files = array();
        $file_index = 1;
        $current_urls = array();
        $current_size = 0;
        
        // XML头部和尾部的大小
        $xml_header = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        $xml_footer = '</urlset>';
        $base_size = strlen($xml_header) + strlen($xml_footer);
        
        foreach ($urls as $url) {
            $url_entry = "  <url>\n    <loc>" . esc_url($url) . "</loc>\n  </url>\n";
            $url_size = strlen($url_entry);
            
            // 检查是否需要创建新文件
            if (count($current_urls) >= $max_urls || ($current_size + $url_size + $base_size) > $max_size) {
                if (!empty($current_urls)) {
                    $file_info = $this->write_xml_file($current_urls, $dir, $file_index);
                    if ($file_info) {
                        $files[] = $file_info;
                    }
                    $file_index++;
                    $current_urls = array();
                    $current_size = 0;
                }
            }
            
            $current_urls[] = $url;
            $current_size += $url_size;
        }
        
        // 写入最后一批
        if (!empty($current_urls)) {
            $file_info = $this->write_xml_file($current_urls, $dir, $file_index);
            if ($file_info) {
                $files[] = $file_info;
            }
        }
        
        return $files;
    }
    
    /**
     * [新增] 写入单个XML文件
     * [修改] 同时写入根目录
     */
    private function write_xml_file($urls, $dir, $index) {
        $filename = 'broken-links-' . $index . '.xml';
        $filepath = $dir . '/' . $filename;
        
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        
        foreach ($urls as $url) {
            $xml .= "  <url>\n";
            $xml .= "    <loc>" . esc_url($url) . "</loc>\n";
            $xml .= "  </url>\n";
        }
        
        $xml .= '</urlset>';
        
        $result = file_put_contents($filepath, $xml);
        
        if ($result !== false) {
            $upload_dir = wp_upload_dir();
            
            // [新增] 同时写入根目录
            $root_filepath = ABSPATH . $filename;
            @file_put_contents($root_filepath, $xml);
            $root_exists = file_exists($root_filepath);
            
            return array(
                'filename' => $filename,
                'filepath' => $filepath,
                'url' => $upload_dir['baseurl'] . '/xyseo-pro/broken-links/' . $filename,
                'root_filepath' => $root_filepath,
                'root_url' => home_url('/' . $filename),
                'root_exists' => $root_exists,
                'format' => 'xml',
                'url_count' => count($urls),
                'file_size' => filesize($filepath),
                'file_size_formatted' => size_format(filesize($filepath))
            );
        }
        
        return null;
    }
    
    /**
     * [新增] 清除旧的死链文件
     * [修改] 同时清除根目录的文件
     */
    private function clear_old_broken_links_files($dir) {
        // 清除uploads目录的文件
        if (is_dir($dir)) {
            $files = glob($dir . '/broken-links-*.*');
            foreach ($files as $file) {
                if (is_file($file)) {
                    @unlink($file);
                }
            }
        }
        
        // [新增] 清除根目录的文件
        $root_files = glob(ABSPATH . 'broken-links-*.*');
        foreach ($root_files as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }
    }
    
    /**
     * [新增] 获取已生成的死链文件信息
     */
    public static function get_broken_links_files_info() {
        $info = get_option('xyseo_pro_broken_links_files', array());
        
        if (empty($info)) {
            return array(
                'generated_at' => null,
                'total_urls' => 0,
                'files' => array()
            );
        }
        
        // 验证文件是否仍然存在
        if (!empty($info['files'])) {
            foreach ($info['files'] as $key => $file) {
                if (!file_exists($file['filepath'])) {
                    unset($info['files'][$key]);
                }
            }
            $info['files'] = array_values($info['files']);
        }
        
        return $info;
    }
    
    /**
     * [新增] 获取死链文件目录URL
     */
    public static function get_broken_links_dir_url() {
        $upload_dir = wp_upload_dir();
        return $upload_dir['baseurl'] . '/xyseo-pro/broken-links/';
    }
    
    /**
     * [新增] AJAX: 手动生成死链文件
     */
    public function ajax_generate_broken_links_files() {
        check_ajax_referer('xyseo_pro_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('权限不足', 'xyseo-pro')));
        }
        
        $result = $this->generate_broken_links_files();
        
        if ($result['success']) {
            wp_send_json_success($result);
        } else {
            wp_send_json_error($result);
        }
    }
}
