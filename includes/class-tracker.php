<?php
/**
 * 访问追踪类
 * 
 * 追踪搜索引擎蜘蛛和普通访客的访问记录
 * 
 * @package XYSEO_Pro
 * @since 3.0.0
 */

defined('ABSPATH') || exit;

class XYSEO_Pro_Tracker {
    
    /**
     * 单例实例
     * @var XYSEO_Pro_Tracker
     */
    private static $instance = null;

    /**
     * 获取单例实例
     * 
     * @return XYSEO_Pro_Tracker
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * 初始化追踪功能
     */
    public function initialize() {
        add_action('wp', array($this, 'track_visit'));
    }

    /**
     * 追踪访问
     * 
     * 根据配置追踪蜘蛛和普通访客的访问
     */
    public function track_visit() {
        // 跳过后台访问
        if (is_admin()) {
            return;
        }

        $options = XYSEO_Pro_Common::get_option();
        $user_agent = XYSEO_Pro_Common::get_user_agent();
        $current_url = XYSEO_Pro_Common::get_current_url();

        // 追踪蜘蛛访问
        if (!empty($options['track_spiders'])) {
            if (XYSEO_Pro_Common::is_bot($user_agent)) {
                $spider_name = XYSEO_Pro_Common::get_spider_name($user_agent);
                $client_ip = XYSEO_Pro_Common::get_client_ip();
                XYSEO_Pro_Common::log_spider_visit($current_url, $spider_name, $client_ip, $user_agent);
            }
        }

        // 追踪普通访客（排除蜘蛛）
        if (!empty($options['track_traffic'])) {
            if (!XYSEO_Pro_Common::is_bot($user_agent)) {
                $referrer = isset($_SERVER['HTTP_REFERER']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_REFERER'])) : '';
                $client_ip = XYSEO_Pro_Common::get_client_ip();
                XYSEO_Pro_Common::log_traffic($current_url, $referrer, $client_ip, $user_agent);
            }
        }
    }

    /**
     * 获取蜘蛛统计数据
     * 
     * @param int $days 统计天数
     * @return array 统计数据
     * 
     * [修复 M3] 为多站点环境添加站点ID到缓存键，避免不同站点数据混淆
     */
    public static function get_spider_stats($days = 7) {
        // [修复 M3] 为多站点添加站点ID到缓存键
        $site_id = is_multisite() ? get_current_blog_id() : 1;
        $cache_key = 'spider_stats_' . $site_id . '_' . $days;
        $cached = XYSEO_Pro_Cache::get($cache_key);
        if (null !== $cached) {
            return $cached;
        }
        
        global $wpdb;
        $db = XYSEO_Pro_Database::get_instance();

        $date = date('Y-m-d H:i:s', strtotime("-{$days} days"));

        $stats = array();

        // 总访问量
        $stats['total_visits'] = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM {$db->get_table('spider_logs')} WHERE visit_time > %s",
                $date
            )
        );

        // 按蜘蛛统计
        $stats['by_spider'] = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT spider_identifier, COUNT(*) as visits FROM {$db->get_table('spider_logs')} WHERE visit_time > %s GROUP BY spider_identifier ORDER BY visits DESC",
                $date
            ),
            ARRAY_A
        );

        // 按日期统计
        $stats['by_date'] = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT DATE(visit_time) as date, COUNT(*) as visits FROM {$db->get_table('spider_logs')} WHERE visit_time > %s GROUP BY DATE(visit_time) ORDER BY date DESC",
                $date
            ),
            ARRAY_A
        );

        // 今日访问
        $stats['today_visits'] = $wpdb->get_var(
            "SELECT COUNT(*) FROM {$db->get_table('spider_logs')} WHERE DATE(visit_time) = CURDATE()"
        );
        
        // 缓存结果
        XYSEO_Pro_Cache::set($cache_key, $stats);

        return $stats;
    }

    /**
     * 获取流量统计数据
     * 
     * @param int $days 统计天数
     * @return array 统计数据
     * 
     * [修复 M3] 为多站点环境添加站点ID到缓存键，避免不同站点数据混淆
     */
    public static function get_traffic_stats($days = 7) {
        // [修复 M3] 为多站点添加站点ID到缓存键
        $site_id = is_multisite() ? get_current_blog_id() : 1;
        $cache_key = 'traffic_stats_' . $site_id . '_' . $days;
        $cached = XYSEO_Pro_Cache::get($cache_key);
        if (null !== $cached) {
            return $cached;
        }
        
        global $wpdb;
        $db = XYSEO_Pro_Database::get_instance();

        $date = date('Y-m-d H:i:s', strtotime("-{$days} days"));

        $stats = array();

        // 总访问量
        $stats['total_visits'] = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM {$db->get_table('traffic')} WHERE record_time > %s",
                $date
            )
        );

        // 独立访客
        $stats['unique_visitors'] = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(DISTINCT visitor_ip) FROM {$db->get_table('traffic')} WHERE record_time > %s AND visitor_ip != ''",
                $date
            )
        );

        // 新访客
        $stats['new_visitors'] = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(DISTINCT visitor_ip) FROM {$db->get_table('traffic')} WHERE record_time > %s AND is_first_visit = 1",
                $date
            )
        );

        // 按设备统计
        $stats['by_device'] = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT device_category, COUNT(*) as visits FROM {$db->get_table('traffic')} WHERE record_time > %s GROUP BY device_category",
                $date
            ),
            ARRAY_A
        );

        // 按浏览器统计
        $stats['by_browser'] = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT 
                    CASE 
                        WHEN agent_string LIKE '%Chrome%' AND agent_string NOT LIKE '%Edg%' THEN 'Chrome'
                        WHEN agent_string LIKE '%Safari%' AND agent_string NOT LIKE '%Chrome%' THEN 'Safari'
                        WHEN agent_string LIKE '%Firefox%' THEN 'Firefox'
                        WHEN agent_string LIKE '%Edge%' OR agent_string LIKE '%Edg%' THEN 'Edge'
                        WHEN agent_string LIKE '%MSIE%' OR agent_string LIKE '%Trident%' THEN 'IE'
                        WHEN agent_string LIKE '%Opera%' OR agent_string LIKE '%OPR%' THEN 'Opera'
                        ELSE 'Other'
                    END as browser,
                    COUNT(*) as visits
                FROM {$db->get_table('traffic')} 
                WHERE record_time > %s 
                GROUP BY browser 
                ORDER BY visits DESC",
                $date
            ),
            ARRAY_A
        );

        // 按日期统计
        $stats['by_date'] = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT DATE(record_time) as date, COUNT(*) as visits, COUNT(DISTINCT visitor_ip) as unique_visitors FROM {$db->get_table('traffic')} WHERE record_time > %s GROUP BY DATE(record_time) ORDER BY date DESC",
                $date
            ),
            ARRAY_A
        );

        // 今日访问
        $stats['today_visits'] = $wpdb->get_var(
            "SELECT COUNT(*) FROM {$db->get_table('traffic')} WHERE DATE(record_time) = CURDATE()"
        );

        // 热门页面
        $stats['top_pages'] = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT page_url, COUNT(*) as visits FROM {$db->get_table('traffic')} WHERE record_time > %s GROUP BY page_url ORDER BY visits DESC LIMIT 10",
                $date
            ),
            ARRAY_A
        );
        
        // 缓存结果
        XYSEO_Pro_Cache::set($cache_key, $stats);

        return $stats;
    }

    public static function get_spider_logs($limit = 50, $offset = 0, $spider = '') {
        global $wpdb;
        $db = XYSEO_Pro_Database::get_instance();

        $where = '';
        $params = array();

        if (!empty($spider)) {
            $where = "WHERE spider_identifier = %s";
            $params[] = $spider;
        }

        if (!empty($where)) {
            $logs = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT * FROM {$db->get_table('spider_logs')} {$where} ORDER BY visit_time DESC LIMIT %d OFFSET %d",
                    array_merge($params, array($limit, $offset))
                ),
                ARRAY_A
            );
        } else {
            $logs = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT * FROM {$db->get_table('spider_logs')} ORDER BY visit_time DESC LIMIT %d OFFSET %d",
                    array($limit, $offset)
                ),
                ARRAY_A
            );
        }

        return $logs;
    }

    public static function get_traffic_logs($limit = 50, $offset = 0) {
        global $wpdb;
        $db = XYSEO_Pro_Database::get_instance();

        $logs = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM {$db->get_table('traffic')} ORDER BY record_time DESC LIMIT %d OFFSET %d",
                array($limit, $offset)
            ),
            ARRAY_A
        );

        return $logs;
    }

    public static function get_spider_list() {
        global $wpdb;
        $db = XYSEO_Pro_Database::get_instance();

        $spiders = $wpdb->get_col(
            "SELECT DISTINCT spider_identifier FROM {$db->get_table('spider_logs')} ORDER BY spider_identifier"
        );

        return $spiders;
    }
}
