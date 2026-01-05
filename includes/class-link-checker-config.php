<?php
/**
 * 死链检测配置管理器类
 * 
 * 管理死链检测的配置选项，包括检测频率、时间段、批量大小和通知设置
 * 
 * @package XYSEO_Pro
 * @since 3.1.0
 */

defined('ABSPATH') || exit;

class XYSEO_Pro_Link_Checker_Config {
    
    /**
     * 单例实例
     * @var XYSEO_Pro_Link_Checker_Config|null
     */
    private static $instance = null;
    
    /**
     * 配置选项键名
     */
    const OPTION_KEY = 'xyseo_pro_link_checker_schedule';
    
    /**
     * 检测频率常量
     */
    const FREQUENCY_6_HOURS = 'six_hours';
    const FREQUENCY_12_HOURS = 'twelve_hours';
    const FREQUENCY_DAILY = 'daily';
    const FREQUENCY_WEEKLY = 'weekly';
    
    /**
     * 默认配置
     * @var array
     */
    private $defaults = array(
        'enabled' => true,
        'frequency' => 'daily',
        'preferred_start_hour' => 2,
        'preferred_end_hour' => 6,
        'batch_size' => 10,
        'timeout_threshold' => 300,
        'notification_enabled' => true,
        'notification_email' => '',
        'notification_threshold' => 1,
    );
    
    /**
     * 获取单例实例
     * 
     * @return XYSEO_Pro_Link_Checker_Config
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * 获取所有配置
     * 
     * @return array 配置数组
     */
    public function get_all() {
        $options = get_option(self::OPTION_KEY, array());
        return wp_parse_args($options, $this->defaults);
    }
    
    /**
     * 保存所有配置
     * 
     * @param array $options 配置数组
     * @return bool 是否成功保存
     */
    public function save_all($options) {
        $options = wp_parse_args($options, $this->defaults);
        return update_option(self::OPTION_KEY, $options);
    }
    
    /**
     * 检查定时检测是否启用
     * 
     * @return bool 是否启用
     */
    public function is_enabled() {
        $options = $this->get_all();
        return !empty($options['enabled']);
    }
    
    /**
     * 设置启用状态
     * 
     * @param bool $enabled 是否启用
     * @return bool 是否成功设置
     */
    public function set_enabled($enabled) {
        $options = $this->get_all();
        $options['enabled'] = (bool) $enabled;
        return $this->save_all($options);
    }
    
    /**
     * 获取检测频率
     * 
     * @return string 频率标识
     */
    public function get_frequency() {
        $options = $this->get_all();
        return $options['frequency'];
    }
    
    /**
     * 设置检测频率
     * 
     * @param string $frequency 频率标识
     * @return bool 是否成功设置
     */
    public function set_frequency($frequency) {
        // 验证频率值
        $valid_frequencies = array(
            self::FREQUENCY_6_HOURS,
            self::FREQUENCY_12_HOURS,
            self::FREQUENCY_DAILY,
            self::FREQUENCY_WEEKLY,
        );
        
        if (!in_array($frequency, $valid_frequencies)) {
            return false;
        }
        
        $options = $this->get_all();
        $options['frequency'] = $frequency;
        return $this->save_all($options);
    }
    
    /**
     * 获取频率对应的WordPress cron间隔名称
     * 
     * @param string|null $frequency 频率标识，为空则使用当前配置
     * @return string WordPress cron间隔名称
     */
    public function get_cron_interval($frequency = null) {
        if (null === $frequency) {
            $frequency = $this->get_frequency();
        }
        
        $intervals = array(
            self::FREQUENCY_6_HOURS => 'xyseo_six_hours',
            self::FREQUENCY_12_HOURS => 'twicedaily',
            self::FREQUENCY_DAILY => 'daily',
            self::FREQUENCY_WEEKLY => 'weekly',
        );
        
        return isset($intervals[$frequency]) ? $intervals[$frequency] : 'daily';
    }
    
    /**
     * 获取频率对应的秒数
     * 
     * @param string|null $frequency 频率标识，为空则使用当前配置
     * @return int 秒数
     */
    public function get_frequency_seconds($frequency = null) {
        if (null === $frequency) {
            $frequency = $this->get_frequency();
        }
        
        $seconds = array(
            self::FREQUENCY_6_HOURS => 6 * HOUR_IN_SECONDS,
            self::FREQUENCY_12_HOURS => 12 * HOUR_IN_SECONDS,
            self::FREQUENCY_DAILY => DAY_IN_SECONDS,
            self::FREQUENCY_WEEKLY => WEEK_IN_SECONDS,
        );
        
        return isset($seconds[$frequency]) ? $seconds[$frequency] : DAY_IN_SECONDS;
    }
    
    /**
     * 获取所有可用的频率选项
     * 
     * @return array 频率选项数组 [value => label]
     */
    public function get_frequency_options() {
        return array(
            self::FREQUENCY_6_HOURS => __('每6小时', 'xyseo-pro'),
            self::FREQUENCY_12_HOURS => __('每12小时', 'xyseo-pro'),
            self::FREQUENCY_DAILY => __('每天', 'xyseo-pro'),
            self::FREQUENCY_WEEKLY => __('每周', 'xyseo-pro'),
        );
    }
    
    /**
     * 获取首选时间段
     * 
     * @return array ['start' => int, 'end' => int] 小时数（0-23）
     */
    public function get_preferred_timeframe() {
        $options = $this->get_all();
        return array(
            'start' => intval($options['preferred_start_hour']),
            'end' => intval($options['preferred_end_hour']),
        );
    }
    
    /**
     * 设置首选时间段
     * 
     * @param int $start_hour 开始小时（0-23）
     * @param int $end_hour 结束小时（0-23）
     * @return bool 是否成功设置
     */
    public function set_preferred_timeframe($start_hour, $end_hour) {
        // 验证小时值
        $start_hour = max(0, min(23, intval($start_hour)));
        $end_hour = max(0, min(23, intval($end_hour)));
        
        $options = $this->get_all();
        $options['preferred_start_hour'] = $start_hour;
        $options['preferred_end_hour'] = $end_hour;
        return $this->save_all($options);
    }
    
    /**
     * 检查时间段是否为空（未设置限制）
     * 
     * @return bool 是否为空
     */
    public function is_timeframe_empty() {
        $timeframe = $this->get_preferred_timeframe();
        // 如果开始和结束相同，视为未设置限制
        return $timeframe['start'] === $timeframe['end'];
    }
    
    /**
     * 获取批量大小
     * 
     * @return int 每批检测的文章数
     */
    public function get_batch_size() {
        $options = $this->get_all();
        return max(1, intval($options['batch_size']));
    }
    
    /**
     * 设置批量大小
     * 
     * @param int $size 批量大小（1-100）
     * @return bool 是否成功设置
     */
    public function set_batch_size($size) {
        // 限制范围在1-100之间
        $size = max(1, min(100, intval($size)));
        
        $options = $this->get_all();
        $options['batch_size'] = $size;
        return $this->save_all($options);
    }
    
    /**
     * 获取超时阈值
     * 
     * @return int 超时秒数
     */
    public function get_timeout_threshold() {
        $options = $this->get_all();
        return max(60, intval($options['timeout_threshold']));
    }
    
    /**
     * 设置超时阈值
     * 
     * @param int $seconds 超时秒数（60-600）
     * @return bool 是否成功设置
     */
    public function set_timeout_threshold($seconds) {
        // 限制范围在60-600秒之间
        $seconds = max(60, min(600, intval($seconds)));
        
        $options = $this->get_all();
        $options['timeout_threshold'] = $seconds;
        return $this->save_all($options);
    }
    
    /**
     * 检查通知是否启用
     * 
     * @return bool 是否启用
     */
    public function is_notification_enabled() {
        $options = $this->get_all();
        return !empty($options['notification_enabled']);
    }
    
    /**
     * 设置通知启用状态
     * 
     * @param bool $enabled 是否启用
     * @return bool 是否成功设置
     */
    public function set_notification_enabled($enabled) {
        $options = $this->get_all();
        $options['notification_enabled'] = (bool) $enabled;
        return $this->save_all($options);
    }
    
    /**
     * 获取通知邮箱
     * 
     * @return string 邮箱地址（空则使用管理员邮箱）
     */
    public function get_notification_email() {
        $options = $this->get_all();
        $email = $options['notification_email'];
        
        // 如果为空，返回管理员邮箱
        if (empty($email)) {
            return get_option('admin_email');
        }
        
        return $email;
    }
    
    /**
     * 设置通知邮箱
     * 
     * @param string $email 邮箱地址
     * @return bool 是否成功设置
     */
    public function set_notification_email($email) {
        // 验证邮箱格式
        if (!empty($email) && !is_email($email)) {
            return false;
        }
        
        $options = $this->get_all();
        $options['notification_email'] = sanitize_email($email);
        return $this->save_all($options);
    }
    
    /**
     * 获取通知阈值
     * 
     * @return int 触发通知的死链数量
     */
    public function get_notification_threshold() {
        $options = $this->get_all();
        return max(1, intval($options['notification_threshold']));
    }
    
    /**
     * 设置通知阈值
     * 
     * @param int $threshold 阈值（1-100）
     * @return bool 是否成功设置
     */
    public function set_notification_threshold($threshold) {
        // 限制范围在1-100之间
        $threshold = max(1, min(100, intval($threshold)));
        
        $options = $this->get_all();
        $options['notification_threshold'] = $threshold;
        return $this->save_all($options);
    }
    
    /**
     * 注册自定义cron间隔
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
     * 重置为默认配置
     * 
     * @return bool 是否成功重置
     */
    public function reset_to_defaults() {
        return update_option(self::OPTION_KEY, $this->defaults);
    }
}
