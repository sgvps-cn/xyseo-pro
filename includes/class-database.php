<?php
defined('ABSPATH') || exit;

class XYSEO_Pro_Database {
    
    private static $instance = null;
    private $table_prefix;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        global $wpdb;
        $this->table_prefix = $wpdb->prefix . 'xyseo_pro_';
    }

    public function create_tables() {
        global $wpdb;
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        $charset = $wpdb->get_charset_collate();

        $this->create_table_push_log($charset);
        $this->create_table_keywords($charset);
        $this->create_table_spider_logs($charset);
        $this->create_table_traffic($charset);
        $this->create_table_push_retry($charset);
        $this->add_composite_indexes();

        update_option('xyseo_pro_db_version', XYSEO_PRO_VERSION);
    }

    private function create_table_push_log($charset) {
        global $wpdb;
        $table_name = $this->table_prefix . 'push_log';
        $sql = "CREATE TABLE IF NOT EXISTS {$table_name} (
            log_id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            page_url varchar(500) NOT NULL,
            engine_name varchar(50) NOT NULL,
            push_status tinyint(1) NOT NULL DEFAULT 0,
            response_msg text,
            log_timestamp datetime NOT NULL,
            PRIMARY KEY (log_id),
            KEY idx_engine (engine_name),
            KEY idx_status (push_status),
            KEY idx_time (log_timestamp)
        ) {$charset};";
        dbDelta($sql);
    }

    private function create_table_keywords($charset) {
        global $wpdb;
        $table_name = $this->table_prefix . 'keywords';
        
        // [修复] 先检查表是否存在
        $table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$table_name}'");
        if ($table_exists) {
            return; // 表已存在，无需创建
        }
        
        // 使用直接的CREATE TABLE语句
        $sql = "CREATE TABLE {$table_name} (
            keyword_id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            keyword_text varchar(200) NOT NULL,
            target_url varchar(500) NOT NULL,
            priority_level int(11) NOT NULL DEFAULT 0,
            open_new_tab tinyint(1) NOT NULL DEFAULT 0,
            add_nofollow tinyint(1) NOT NULL DEFAULT 0,
            created_date datetime NOT NULL,
            PRIMARY KEY (keyword_id),
            UNIQUE KEY idx_keyword (keyword_text),
            KEY idx_priority (priority_level)
        ) {$charset}";
        
        $wpdb->query($sql);
    }

    private function create_table_spider_logs($charset) {
        global $wpdb;
        $table_name = $this->table_prefix . 'spider_logs';
        $sql = "CREATE TABLE IF NOT EXISTS {$table_name} (
            log_id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            spider_identifier varchar(100) NOT NULL,
            visited_page varchar(500) NOT NULL,
            client_ip varchar(50) DEFAULT NULL,
            user_agent_str varchar(500) DEFAULT NULL,
            http_status int(11) DEFAULT NULL,
            visit_time datetime NOT NULL,
            PRIMARY KEY (log_id),
            KEY idx_spider (spider_identifier),
            KEY idx_visit_time (visit_time)
        ) {$charset};";
        dbDelta($sql);
    }

    private function create_table_traffic($charset) {
        global $wpdb;
        $table_name = $this->table_prefix . 'traffic';
        $sql = "CREATE TABLE IF NOT EXISTS {$table_name} (
            record_id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            page_url varchar(500) NOT NULL,
            referrer_url varchar(500) DEFAULT NULL,
            visitor_ip varchar(50) DEFAULT NULL,
            agent_string varchar(500) DEFAULT NULL,
            device_category varchar(20) DEFAULT NULL,
            is_first_visit tinyint(1) NOT NULL DEFAULT 0,
            record_time datetime NOT NULL,
            PRIMARY KEY (record_id),
            KEY idx_url (page_url(191)),
            KEY idx_record_time (record_time)
        ) {$charset};";
        dbDelta($sql);
    }

    private function create_table_push_retry($charset) {
        global $wpdb;
        $table_name = $this->table_prefix . 'push_retry';
        $sql = "CREATE TABLE IF NOT EXISTS {$table_name} (
            retry_id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            page_url varchar(500) NOT NULL,
            engine_name varchar(50) NOT NULL,
            retry_count int(11) NOT NULL DEFAULT 0,
            last_error text,
            created_at datetime NOT NULL,
            next_retry_at datetime NOT NULL,
            status varchar(20) DEFAULT 'pending',
            PRIMARY KEY (retry_id),
            KEY idx_status_retry (status, next_retry_at),
            KEY idx_url_engine (page_url(191), engine_name)
        ) {$charset};";
        dbDelta($sql);
    }

    private function add_composite_indexes() {
        global $wpdb;
        $this->add_index_if_not_exists($this->table_prefix . 'traffic', 'idx_ip_time', 'visitor_ip, record_time');
        $this->add_index_if_not_exists($this->table_prefix . 'spider_logs', 'idx_spider_time', 'spider_identifier, visit_time');
        $this->add_index_if_not_exists($this->table_prefix . 'push_log', 'idx_url_engine', 'page_url(191), engine_name');
    }

    private function add_index_if_not_exists($table, $index_name, $columns) {
        global $wpdb;
        $index_exists = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = %s AND table_name = %s AND index_name = %s",
            DB_NAME, $table, $index_name
        ));
        if (!$index_exists) {
            $wpdb->query("ALTER TABLE {$table} ADD INDEX {$index_name} ({$columns})");
        }
    }

    public function set_default_options() {
        $defaults = array(
            'site_name' => get_bloginfo('name'),
            'site_description' => get_bloginfo('description'),
            'site_keywords' => '',
            'default_og_image' => '',
            'plugin_language' => 'zh_CN',
            'baidu_api_url' => '',
            'enable_baidu_push' => false,
            'baidu_push_limit' => 10,
            'google_api_key' => '',
            'enable_google_push' => false,
            'bing_api_token' => '',
            'enable_bing_push' => false,
            'push_batch_size' => 10,
            'enable_sitemap' => true,
            'sitemap_include_posts' => true,
            'sitemap_include_pages' => true,
            'sitemap_include_categories' => true,
            'sitemap_include_tags' => true,
            'sitemap_change_freq' => 'weekly',
            'sitemap_priority' => '0.5',
            'sitemap_frequency' => 'weekly',
            'sitemap_default_priority' => '0.8',
            'sitemap_exclude_post_types' => array(),
            'sitemap_exclude_taxonomies' => array(),
            'enable_auto_links' => false,
            'max_links_per_post' => 5,
            'internal_links_limit' => 5,
            'track_spiders' => false,
            'track_traffic' => false,
            'traffic_retention_days' => 30,
            'auto_image_alt' => false,
            'title_format' => '%title% - %site_name%',
            'description_format' => '%excerpt%',
            'meta_title_length' => 60,
            'meta_description_length' => 160,
            'enable_cache' => false,
            'cache_duration' => 3600,
            'enable_lazy_load' => false,
            'compress_output' => false,
            'enable_ip_limit' => false,
            'ip_rate_limit' => 60,
            'enable_csrf_protection' => true,
            'enable_debug' => false,
            'enable_logging' => false,
            'enable_performance_monitor' => false,
            'cleanup_old_logs' => true,
            'cleanup_days' => 30,
            'cleanup_frequency' => 'weekly',
            // [修复] 添加死链检测默认选项
            'enable_link_checker' => false
        );

        if (false === get_option('xyseo_pro_settings')) {
            add_option('xyseo_pro_settings', $defaults);
        }
    }

    public function schedule_cron_jobs() {
        if (!wp_next_scheduled('xyseo_pro_hourly_task')) {
            wp_schedule_event(time(), 'hourly', 'xyseo_pro_hourly_task');
        }
        if (!wp_next_scheduled('xyseo_pro_daily_task')) {
            wp_schedule_event(time(), 'daily', 'xyseo_pro_daily_task');
        }
        if (!wp_next_scheduled('xyseo_pro_cleanup_task')) {
            wp_schedule_event(time(), 'weekly', 'xyseo_pro_cleanup_task');
        }
    }

    public function remove_cron_jobs() {
        wp_clear_scheduled_hook('xyseo_pro_hourly_task');
        wp_clear_scheduled_hook('xyseo_pro_daily_task');
        wp_clear_scheduled_hook('xyseo_pro_cleanup_task');
    }

    public function cleanup_old_logs() {
        global $wpdb;
        $settings = get_option('xyseo_pro_settings', array());
        $days = isset($settings['cleanup_days']) ? intval($settings['cleanup_days']) : 30;
        
        if ($days <= 0) return;

        $date = date('Y-m-d H:i:s', strtotime("-{$days} days"));
        $wpdb->query($wpdb->prepare("DELETE FROM {$this->table_prefix}push_log WHERE log_timestamp < %s", $date));
        $wpdb->query($wpdb->prepare("DELETE FROM {$this->table_prefix}spider_logs WHERE visit_time < %s", $date));
        $wpdb->query($wpdb->prepare("DELETE FROM {$this->table_prefix}traffic WHERE record_time < %s", $date));
    }

    public function get_table($table_name) {
        return $this->table_prefix . $table_name;
    }

    /**
     * 检查表是否存在
     * 
     * @param string $table_name 表名（不含前缀）
     * @return bool 表是否存在
     */
    public function table_exists($table_name) {
        global $wpdb;
        
        // 验证表名只包含允许的字符（字母、数字、下划线）
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $table_name)) {
            return false;
        }
        
        $table = $this->get_table($table_name);
        
        // 使用 prepare 防止SQL注入
        $result = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = %s AND table_name = %s",
            DB_NAME,
            $table
        ));
        
        return intval($result) > 0;
    }

    /**
     * 优化指定的数据表
     * 
     * @param string $table_name 表名（不含前缀）
     * @return int|false 影响的行数或false
     * @修复: 添加表名白名单验证，防止SQL注入
     */
    public function optimize_table($table_name) {
        global $wpdb;
        
        // 验证表名只包含允许的字符（字母、数字、下划线）
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $table_name)) {
            return false;
        }
        
        // 白名单验证：只允许优化插件自己的表
        $allowed_tables = array('push_log', 'keywords', 'spider_logs', 'traffic', 'push_retry');
        if (!in_array($table_name, $allowed_tables, true)) {
            return false;
        }
        
        $table = $this->get_table($table_name);
        
        // 使用反引号包裹表名，增加安全性
        return $wpdb->query("OPTIMIZE TABLE `{$table}`");
    }

    /**
     * 删除所有插件数据表
     * 
     * @修复: 使用白名单和反引号包裹表名，防止SQL注入
     */
    public function drop_tables() {
        global $wpdb;
        
        // 白名单：只删除插件自己的表
        $allowed_tables = array('push_log', 'keywords', 'spider_logs', 'traffic', 'push_retry');
        
        foreach ($allowed_tables as $table_name) {
            // 验证表名格式
            if (!preg_match('/^[a-zA-Z0-9_]+$/', $table_name)) {
                continue;
            }
            
            $table = $this->get_table($table_name);
            
            // 使用反引号包裹表名
            $wpdb->query("DROP TABLE IF EXISTS `{$table}`");
        }
        
        delete_option('xyseo_pro_settings');
        delete_option('xyseo_pro_db_version');
    }

    public function export_data() {
        global $wpdb;
        $data = array();
        $data['keywords'] = $wpdb->get_results("SELECT * FROM {$this->table_prefix}keywords", ARRAY_A);
        $data['settings'] = get_option('xyseo_pro_settings', array());
        return $data;
    }

    public function import_data($data) {
        global $wpdb;
        if (!isset($data['keywords']) || !is_array($data['keywords'])) {
            return false;
        }

        $wpdb->query("TRUNCATE TABLE {$this->table_prefix}keywords");

        foreach ($data['keywords'] as $keyword) {
            $wpdb->insert(
                $this->table_prefix . 'keywords',
                array(
                    'keyword_text' => $keyword['keyword_text'],
                    'target_url' => $keyword['target_url'],
                    'priority_level' => intval($keyword['priority_level']),
                    'open_new_tab' => intval($keyword['open_new_tab']),
                    'add_nofollow' => intval($keyword['add_nofollow']),
                    'created_date' => current_time('mysql')
                ),
                array('%s', '%s', '%d', '%d', '%d', '%s')
            );
        }

        if (isset($data['settings']) && is_array($data['settings'])) {
            update_option('xyseo_pro_settings', $data['settings']);
        }
        return true;
    }

    public function get_table_stats() {
        global $wpdb;
        $stats = array();
        $stats['push_log_count'] = $wpdb->get_var("SELECT COUNT(*) FROM {$this->table_prefix}push_log");
        $stats['keywords_count'] = $wpdb->get_var("SELECT COUNT(*) FROM {$this->table_prefix}keywords");
        $stats['spider_logs_count'] = $wpdb->get_var("SELECT COUNT(*) FROM {$this->table_prefix}spider_logs");
        $stats['traffic_count'] = $wpdb->get_var("SELECT COUNT(*) FROM {$this->table_prefix}traffic");
        $stats['spider_visits_today'] = $wpdb->get_var("SELECT COUNT(*) FROM {$this->table_prefix}spider_logs WHERE DATE(visit_time) = CURDATE()");
        $stats['success_pushes'] = $wpdb->get_var("SELECT COUNT(*) FROM {$this->table_prefix}push_log WHERE push_status = 1");
        
        $retry_table = $this->table_prefix . 'push_retry';
        if ($this->table_exists('push_retry')) {
            $stats['pending_retries'] = $wpdb->get_var("SELECT COUNT(*) FROM {$retry_table} WHERE status = 'pending'");
            $stats['failed_pushes'] = $wpdb->get_var("SELECT COUNT(*) FROM {$retry_table} WHERE status = 'failed'");
        } else {
            $stats['pending_retries'] = 0;
            $stats['failed_pushes'] = 0;
        }
        return $stats;
    }
}
