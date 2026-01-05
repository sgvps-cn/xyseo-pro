<?php
/**
 * 死链检测历史记录器类
 * 
 * 管理死链检测历史记录的存储、查询和清理
 * 
 * @package XYSEO_Pro
 * @since 3.1.0
 */

defined('ABSPATH') || exit;

class XYSEO_Pro_Detection_History {
    
    /**
     * 单例实例
     * @var XYSEO_Pro_Detection_History|null
     */
    private static $instance = null;
    
    /**
     * 数据表名（不含前缀）
     */
    const TABLE_NAME = 'xyseo_detection_history';
    
    /**
     * 表版本
     */
    const TABLE_VERSION = '1.0';
    
    /**
     * 默认保留天数
     */
    const DEFAULT_RETENTION_DAYS = 30;
    
    /**
     * 触发类型常量
     */
    const TRIGGER_SCHEDULED = 'scheduled';  // 定时任务触发
    const TRIGGER_MANUAL = 'manual';        // 手动触发
    
    /**
     * 获取单例实例
     * 
     * @return XYSEO_Pro_Detection_History
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * 获取完整的表名
     * 
     * @return string 表名
     */
    public function get_table_name() {
        global $wpdb;
        return $wpdb->prefix . self::TABLE_NAME;
    }
    
    /**
     * 创建数据表
     * 
     * @return bool 是否成功创建
     */
    public function maybe_create_table() {
        global $wpdb;
        
        $table_name = $this->get_table_name();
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
            return true;
        }
        
        $sql = "CREATE TABLE {$table_name} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            started_at datetime NOT NULL,
            completed_at datetime NOT NULL,
            posts_checked int(11) NOT NULL DEFAULT 0,
            links_checked int(11) NOT NULL DEFAULT 0,
            broken_found int(11) NOT NULL DEFAULT 0,
            new_broken int(11) NOT NULL DEFAULT 0,
            fixed_count int(11) NOT NULL DEFAULT 0,
            duration int(11) NOT NULL DEFAULT 0,
            trigger_type varchar(20) NOT NULL DEFAULT 'scheduled',
            PRIMARY KEY (id),
            KEY started_at (started_at),
            KEY trigger_type (trigger_type)
        ) {$charset_collate};";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
        
        // 记录表版本
        update_option('xyseo_pro_detection_history_version', self::TABLE_VERSION);
        
        return true;
    }
    
    /**
     * 添加检测记录
     * 
     * @param array $data 检测数据
     * @return int|false 记录ID或失败
     */
    public function add_record($data) {
        global $wpdb;
        
        // 确保表存在
        $this->maybe_create_table();
        
        $table_name = $this->get_table_name();
        
        // 默认值
        $defaults = array(
            'started_at' => current_time('mysql'),
            'completed_at' => current_time('mysql'),
            'posts_checked' => 0,
            'links_checked' => 0,
            'broken_found' => 0,
            'new_broken' => 0,
            'fixed_count' => 0,
            'duration' => 0,
            'trigger_type' => self::TRIGGER_SCHEDULED,
        );
        
        $data = wp_parse_args($data, $defaults);
        
        // 插入记录
        $result = $wpdb->insert(
            $table_name,
            array(
                'started_at' => $data['started_at'],
                'completed_at' => $data['completed_at'],
                'posts_checked' => intval($data['posts_checked']),
                'links_checked' => intval($data['links_checked']),
                'broken_found' => intval($data['broken_found']),
                'new_broken' => intval($data['new_broken']),
                'fixed_count' => intval($data['fixed_count']),
                'duration' => intval($data['duration']),
                'trigger_type' => sanitize_text_field($data['trigger_type']),
            ),
            array('%s', '%s', '%d', '%d', '%d', '%d', '%d', '%d', '%s')
        );
        
        if ($result === false) {
            return false;
        }
        
        return $wpdb->insert_id;
    }
    
    /**
     * 获取历史记录列表
     * 
     * @param int $limit 返回数量限制
     * @param int $offset 偏移量
     * @return array 记录列表
     */
    public function get_records($limit = 50, $offset = 0) {
        global $wpdb;
        
        // 确保表存在
        $this->maybe_create_table();
        
        $table_name = $this->get_table_name();
        
        $records = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM {$table_name} ORDER BY started_at DESC LIMIT %d OFFSET %d",
                $limit,
                $offset
            ),
            ARRAY_A
        );
        
        return $records ? $records : array();
    }
    
    /**
     * 获取记录总数
     * 
     * @return int 记录总数
     */
    public function get_total_count() {
        global $wpdb;
        
        // 确保表存在
        $this->maybe_create_table();
        
        $table_name = $this->get_table_name();
        
        return intval($wpdb->get_var("SELECT COUNT(*) FROM {$table_name}"));
    }
    
    /**
     * 获取单条记录
     * 
     * @param int $id 记录ID
     * @return array|null 记录数据或null
     */
    public function get_record($id) {
        global $wpdb;
        
        $table_name = $this->get_table_name();
        
        $record = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM {$table_name} WHERE id = %d",
                $id
            ),
            ARRAY_A
        );
        
        return $record;
    }
    
    /**
     * 删除单条记录
     * 
     * @param int $id 记录ID
     * @return bool 是否成功删除
     */
    public function delete_record($id) {
        global $wpdb;
        
        $table_name = $this->get_table_name();
        
        $result = $wpdb->delete(
            $table_name,
            array('id' => $id),
            array('%d')
        );
        
        return $result !== false;
    }
    
    /**
     * 清理过期记录
     * 
     * @param int $days 保留天数
     * @return int 删除的记录数
     */
    public function cleanup_old_records($days = self::DEFAULT_RETENTION_DAYS) {
        global $wpdb;
        
        // 确保表存在
        $this->maybe_create_table();
        
        $table_name = $this->get_table_name();
        
        // 计算截止日期
        $cutoff_date = date('Y-m-d H:i:s', strtotime("-{$days} days"));
        
        // 删除过期记录
        $deleted = $wpdb->query(
            $wpdb->prepare(
                "DELETE FROM {$table_name} WHERE started_at < %s",
                $cutoff_date
            )
        );
        
        return $deleted !== false ? $deleted : 0;
    }
    
    /**
     * 检查记录是否过期
     * 
     * @param string $date 记录日期（Y-m-d H:i:s格式）
     * @param int $retention_days 保留天数
     * @return bool 是否过期
     */
    public function is_record_expired($date, $retention_days = self::DEFAULT_RETENTION_DAYS) {
        $record_time = strtotime($date);
        $cutoff_time = strtotime("-{$retention_days} days");
        
        return $record_time < $cutoff_time;
    }
    
    /**
     * 获取统计信息
     * 
     * @param int $days 统计天数
     * @return array 统计数据
     */
    public function get_stats($days = 30) {
        global $wpdb;
        
        // 确保表存在
        $this->maybe_create_table();
        
        $table_name = $this->get_table_name();
        $cutoff_date = date('Y-m-d H:i:s', strtotime("-{$days} days"));
        
        $stats = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT 
                    COUNT(*) as total_checks,
                    SUM(posts_checked) as total_posts,
                    SUM(links_checked) as total_links,
                    SUM(broken_found) as total_broken,
                    SUM(new_broken) as total_new_broken,
                    SUM(fixed_count) as total_fixed,
                    AVG(duration) as avg_duration
                FROM {$table_name}
                WHERE started_at >= %s",
                $cutoff_date
            ),
            ARRAY_A
        );
        
        return array(
            'total_checks' => intval($stats['total_checks']),
            'total_posts' => intval($stats['total_posts']),
            'total_links' => intval($stats['total_links']),
            'total_broken' => intval($stats['total_broken']),
            'total_new_broken' => intval($stats['total_new_broken']),
            'total_fixed' => intval($stats['total_fixed']),
            'avg_duration' => round(floatval($stats['avg_duration']), 2),
        );
    }
    
    /**
     * 获取最近一次检测记录
     * 
     * @return array|null 记录数据或null
     */
    public function get_last_record() {
        global $wpdb;
        
        // 确保表存在
        $this->maybe_create_table();
        
        $table_name = $this->get_table_name();
        
        $record = $wpdb->get_row(
            "SELECT * FROM {$table_name} ORDER BY started_at DESC LIMIT 1",
            ARRAY_A
        );
        
        return $record;
    }
    
    /**
     * 获取指定时间范围内的记录
     * 
     * @param string $start_date 开始日期
     * @param string $end_date 结束日期
     * @return array 记录列表
     */
    public function get_records_by_date_range($start_date, $end_date) {
        global $wpdb;
        
        // 确保表存在
        $this->maybe_create_table();
        
        $table_name = $this->get_table_name();
        
        $records = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM {$table_name} WHERE started_at BETWEEN %s AND %s ORDER BY started_at DESC",
                $start_date,
                $end_date
            ),
            ARRAY_A
        );
        
        return $records ? $records : array();
    }
    
    /**
     * 清空所有记录
     * 
     * @return bool 是否成功清空
     */
    public function truncate() {
        global $wpdb;
        
        $table_name = $this->get_table_name();
        
        $result = $wpdb->query("TRUNCATE TABLE {$table_name}");
        
        return $result !== false;
    }
    
    /**
     * 删除数据表
     * 
     * @return bool 是否成功删除
     */
    public function drop_table() {
        global $wpdb;
        
        $table_name = $this->get_table_name();
        
        $result = $wpdb->query("DROP TABLE IF EXISTS {$table_name}");
        
        // 删除版本选项
        delete_option('xyseo_pro_detection_history_version');
        
        return $result !== false;
    }
}
