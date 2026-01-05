<?php
/**
 * 死链检测状态管理器类
 * 
 * 管理死链检测任务的状态、进度和检查点
 * 
 * @package XYSEO_Pro
 * @since 3.1.0
 */

defined('ABSPATH') || exit;

class XYSEO_Pro_Detection_Status {
    
    /**
     * 单例实例
     * @var XYSEO_Pro_Detection_Status|null
     */
    private static $instance = null;
    
    /**
     * 状态选项键名
     */
    const OPTION_KEY = 'xyseo_pro_detection_status';
    
    /**
     * 状态常量
     */
    const STATUS_IDLE = 'idle';           // 空闲
    const STATUS_RUNNING = 'running';     // 检测中
    const STATUS_PAUSED = 'paused';       // 已暂停
    
    /**
     * 默认状态数据
     * @var array
     */
    private $defaults = array(
        'status' => 'idle',
        'checked_count' => 0,
        'total_count' => 0,
        'current_batch' => 0,
        'last_post_id' => 0,
        'started_at' => null,
        'last_check_time' => null,
        'last_broken_count' => 0,
        'last_checked_count' => 0,
        'last_posts_count' => 0,
        // 累计统计（用于分批检测）
        'links_checked' => 0,
        'broken_found' => 0,
        'new_broken' => 0,
        'fixed_count' => 0,
    );
    
    /**
     * 获取单例实例
     * 
     * @return XYSEO_Pro_Detection_Status
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * 获取所有状态数据
     * 
     * @return array 状态数据数组
     */
    public function get_all() {
        $data = get_option(self::OPTION_KEY, array());
        return wp_parse_args($data, $this->defaults);
    }
    
    /**
     * 保存所有状态数据
     * 
     * @param array $data 状态数据数组
     * @return bool 是否成功保存
     */
    public function save_all($data) {
        $data = wp_parse_args($data, $this->defaults);
        return update_option(self::OPTION_KEY, $data);
    }
    
    /**
     * 获取当前状态
     * 
     * @return string 状态标识
     */
    public function get_status() {
        $data = $this->get_all();
        return $data['status'];
    }
    
    /**
     * 设置状态
     * 
     * @param string $status 状态标识
     * @return bool 是否成功设置
     */
    public function set_status($status) {
        // 验证状态值
        $valid_statuses = array(
            self::STATUS_IDLE,
            self::STATUS_RUNNING,
            self::STATUS_PAUSED,
        );
        
        if (!in_array($status, $valid_statuses)) {
            return false;
        }
        
        $data = $this->get_all();
        $data['status'] = $status;
        
        // 如果设置为运行中，记录开始时间
        if ($status === self::STATUS_RUNNING && empty($data['started_at'])) {
            $data['started_at'] = current_time('mysql');
        }
        
        // 如果设置为空闲，清除开始时间
        if ($status === self::STATUS_IDLE) {
            $data['started_at'] = null;
        }
        
        return $this->save_all($data);
    }
    
    /**
     * 检查是否正在运行
     * 
     * @return bool 是否正在运行
     */
    public function is_running() {
        return $this->get_status() === self::STATUS_RUNNING;
    }
    
    /**
     * 检查是否已暂停
     * 
     * @return bool 是否已暂停
     */
    public function is_paused() {
        return $this->get_status() === self::STATUS_PAUSED;
    }
    
    /**
     * 检查是否空闲
     * 
     * @return bool 是否空闲
     */
    public function is_idle() {
        return $this->get_status() === self::STATUS_IDLE;
    }
    
    /**
     * 获取检测进度
     * 
     * @return array ['checked' => int, 'total' => int, 'percentage' => float, ...]
     */
    public function get_progress() {
        $data = $this->get_all();
        
        $checked = intval($data['checked_count']);
        $total = intval($data['total_count']);
        $percentage = $this->calculate_percentage($checked, $total);
        
        return array(
            'checked' => $checked,
            'total' => $total,
            'percentage' => $percentage,
            'links_checked' => intval($data['links_checked']),
            'broken_found' => intval($data['broken_found']),
            'new_broken' => intval($data['new_broken']),
            'fixed_count' => intval($data['fixed_count']),
        );
    }
    
    /**
     * 更新累计统计
     * 
     * @param int $links_checked 检测的链接数量
     * @param int $broken_found 发现的死链数量
     * @param int $new_broken 新增死链数量
     * @param int $fixed_count 已修复数量
     * @return bool 是否成功更新
     */
    public function update_stats($links_checked, $broken_found, $new_broken, $fixed_count) {
        $data = $this->get_all();
        $data['links_checked'] = intval($links_checked);
        $data['broken_found'] = intval($broken_found);
        $data['new_broken'] = intval($new_broken);
        $data['fixed_count'] = intval($fixed_count);
        return $this->save_all($data);
    }
    
    /**
     * 更新检测进度
     * 
     * @param int $checked 已检测数量
     * @param int $total 总数量
     * @return bool 是否成功更新
     */
    public function update_progress($checked, $total) {
        $data = $this->get_all();
        $data['checked_count'] = max(0, intval($checked));
        $data['total_count'] = max(0, intval($total));
        return $this->save_all($data);
    }
    
    /**
     * 增加已检测数量
     * 
     * @param int $increment 增加的数量
     * @return bool 是否成功更新
     */
    public function increment_checked($increment = 1) {
        $data = $this->get_all();
        $data['checked_count'] = intval($data['checked_count']) + max(0, intval($increment));
        return $this->save_all($data);
    }
    
    /**
     * 计算进度百分比
     * 
     * @param int $checked 已检测数量
     * @param int $total 总数量
     * @return float 百分比（0-100）
     */
    public function calculate_percentage($checked, $total) {
        if ($total <= 0) {
            return 0.0;
        }
        
        $percentage = ($checked / $total) * 100;
        
        // 确保在0-100范围内
        return max(0.0, min(100.0, round($percentage, 2)));
    }
    
    /**
     * 保存检查点（暂停点）
     * 
     * @param int $last_post_id 最后检测的文章ID
     * @param int $batch_index 当前批次索引
     * @return bool 是否成功保存
     */
    public function save_checkpoint($last_post_id, $batch_index) {
        $data = $this->get_all();
        $data['last_post_id'] = intval($last_post_id);
        $data['current_batch'] = intval($batch_index);
        return $this->save_all($data);
    }
    
    /**
     * 获取检查点（暂停点）
     * 
     * @return array|null 检查点信息，如果没有则返回null
     */
    public function get_checkpoint() {
        $data = $this->get_all();
        
        // 如果没有有效的检查点数据，返回null
        if (empty($data['last_post_id']) && empty($data['current_batch'])) {
            return null;
        }
        
        return array(
            'last_post_id' => intval($data['last_post_id']),
            'batch_index' => intval($data['current_batch']),
            'checked_count' => intval($data['checked_count']),
            'total_count' => intval($data['total_count']),
        );
    }
    
    /**
     * 清除检查点
     * 
     * @return bool 是否成功清除
     */
    public function clear_checkpoint() {
        $data = $this->get_all();
        $data['last_post_id'] = 0;
        $data['current_batch'] = 0;
        $data['checked_count'] = 0;
        $data['total_count'] = 0;
        $data['started_at'] = null;
        return $this->save_all($data);
    }
    
    /**
     * 获取上次检测信息
     * 
     * @return array ['time' => string|null, 'broken_count' => int, 'checked_count' => int, 'posts_count' => int]
     */
    public function get_last_check_info() {
        $data = $this->get_all();
        
        return array(
            'time' => $data['last_check_time'],
            'broken_count' => intval($data['last_broken_count']),
            'checked_count' => intval($data['last_checked_count']),
            'posts_count' => intval($data['last_posts_count']),
        );
    }
    
    /**
     * 保存上次检测信息
     * 
     * @param int $broken_count 发现的死链数量
     * @param int $checked_count 检测的链接数量
     * @param int $posts_count 检测的文章数量
     * @return bool 是否成功保存
     */
    public function save_last_check_info($broken_count, $checked_count = 0, $posts_count = 0) {
        $data = $this->get_all();
        $data['last_check_time'] = current_time('mysql');
        $data['last_broken_count'] = intval($broken_count);
        $data['last_checked_count'] = intval($checked_count);
        $data['last_posts_count'] = intval($posts_count);
        return $this->save_all($data);
    }
    
    /**
     * 获取下次检测时间
     * 
     * @return string|null 格式化的时间字符串，如果未安排则返回null
     */
    public function get_next_check_time() {
        // 优先检查新的定时任务钩子
        $timestamp = wp_next_scheduled('xyseo_pro_scheduled_link_check');
        
        // 如果新钩子没有安排，检查旧的兼容钩子
        if (!$timestamp) {
            $timestamp = wp_next_scheduled('xyseo_pro_check_links');
        }
        
        if ($timestamp) {
            return date_i18n('Y-m-d H:i:s', $timestamp);
        }
        
        return null;
    }
    
    /**
     * 获取状态的显示文本
     * 
     * @param string|null $status 状态标识，为空则使用当前状态
     * @return string 显示文本
     */
    public function get_status_label($status = null) {
        if (null === $status) {
            $status = $this->get_status();
        }
        
        $labels = array(
            self::STATUS_IDLE => __('空闲', 'xyseo-pro'),
            self::STATUS_RUNNING => __('检测中', 'xyseo-pro'),
            self::STATUS_PAUSED => __('已暂停', 'xyseo-pro'),
        );
        
        return isset($labels[$status]) ? $labels[$status] : __('未知', 'xyseo-pro');
    }
    
    /**
     * 获取状态的CSS类名
     * 
     * @param string|null $status 状态标识，为空则使用当前状态
     * @return string CSS类名
     */
    public function get_status_class($status = null) {
        if (null === $status) {
            $status = $this->get_status();
        }
        
        $classes = array(
            self::STATUS_IDLE => 'status-idle',
            self::STATUS_RUNNING => 'status-running',
            self::STATUS_PAUSED => 'status-paused',
        );
        
        return isset($classes[$status]) ? $classes[$status] : 'status-unknown';
    }
    
    /**
     * 开始新的检测
     * 
     * @param int $total_count 总文章数
     * @return bool 是否成功开始
     */
    public function start_detection($total_count) {
        $data = $this->defaults;
        $data['status'] = self::STATUS_RUNNING;
        $data['total_count'] = intval($total_count);
        $data['started_at'] = current_time('mysql');
        return $this->save_all($data);
    }
    
    /**
     * 完成检测
     * 
     * @param int $broken_count 发现的死链数量
     * @param int $checked_count 检测的链接数量
     * @param int $posts_count 检测的文章数量
     * @return bool 是否成功完成
     */
    public function complete_detection($broken_count, $checked_count = 0, $posts_count = 0) {
        // 保存上次检测信息
        $this->save_last_check_info($broken_count, $checked_count, $posts_count);
        
        // 重置状态
        $data = $this->get_all();
        $data['status'] = self::STATUS_IDLE;
        $data['checked_count'] = 0;
        $data['total_count'] = 0;
        $data['current_batch'] = 0;
        $data['last_post_id'] = 0;
        $data['started_at'] = null;
        
        return $this->save_all($data);
    }
    
    /**
     * 重置所有状态
     * 
     * @return bool 是否成功重置
     */
    public function reset() {
        return update_option(self::OPTION_KEY, $this->defaults);
    }
}
