<?php
/**
 * 内链管理类
 * [重构] 使用WordPress options表存储关键词，避免数据库表创建问题
 * 
 * @package XYSEO_Pro
 * @since 3.0.0
 */

defined('ABSPATH') || exit;

class XYSEO_Pro_Internal_Links {
    
    private static $instance = null;
    private static $keywords_cache = null;
    
    // 存储关键词的option名称
    const OPTION_NAME = 'xyseo_pro_keywords_data';

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function initialize() {
        add_filter('the_content', array($this, 'process_content'), 10);
        
        // AJAX处理
        add_action('wp_ajax_xyseo_pro_add_keyword', array($this, 'ajax_add_keyword'));
        add_action('wp_ajax_xyseo_pro_delete_keyword', array($this, 'ajax_delete_keyword'));
        add_action('wp_ajax_xyseo_pro_update_keyword', array($this, 'ajax_update_keyword'));
        add_action('wp_ajax_xyseo_pro_rebuild_all_links', array($this, 'ajax_rebuild_all_links'));
        add_action('wp_ajax_xyseo_pro_clear_all_links', array($this, 'ajax_clear_all_links'));
    }

    /**
     * 处理文章内容，自动添加内链
     */
    public function process_content($content) {
        $options = XYSEO_Pro_Common::get_option();
        
        if (empty($options['enable_auto_links'])) {
            return $content;
        }
        
        if (!is_singular()) {
            return $content;
        }
        
        // 获取关键词列表
        $keywords = $this->get_keywords();
        
        if (empty($keywords)) {
            return $content;
        }
        
        $limit = !empty($options['max_links_per_post']) ? intval($options['max_links_per_post']) : 5;
        $added_count = 0;
        
        foreach ($keywords as $keyword) {
            if ($added_count >= $limit) {
                break;
            }
            
            $keyword_text = $keyword['keyword_text'];
            
            // 检查内容中是否包含关键词
            if (stripos($content, $keyword_text) !== false) {
                // 构建安全的替换模式
                $safe_pattern = $this->build_safe_pattern($keyword_text);
                
                if (preg_match($safe_pattern, $content)) {
                    $link = $this->build_link($keyword);
                    $content = preg_replace($safe_pattern, $link, $content, 1);
                    $added_count++;
                }
            }
        }
        
        return $content;
    }

    /**
     * 构建安全的正则匹配模式
     */
    private function build_safe_pattern($keyword) {
        $escaped = preg_quote($keyword, '/');
        // 使用负向先行断言避免在HTML标签内替换
        return '/(?<!(?:href|src|alt|title|content)=["\'])(' . $escaped . ')(?!(?:["\']))/iu';
    }

    /**
     * 构建链接HTML
     */
    private function build_link($keyword) {
        $target = !empty($keyword['open_new_tab']) ? ' target="_blank"' : '';
        $nofollow = !empty($keyword['add_nofollow']) ? ' rel="nofollow"' : '';
        $title = !empty($keyword['link_title']) ? ' title="' . esc_attr($keyword['link_title']) . '"' : '';
        
        return '<a href="' . esc_url($keyword['target_url']) . '"' . $target . $nofollow . $title . '>' . $keyword['keyword_text'] . '</a>';
    }

    /**
     * 获取所有关键词
     * [重构] 从options表读取
     */
    public function get_keywords() {
        // 检查内存缓存
        if (null !== self::$keywords_cache) {
            return self::$keywords_cache;
        }

        // 从options表获取
        $keywords = get_option(self::OPTION_NAME, array());
        
        if (!is_array($keywords)) {
            $keywords = array();
        }
        
        // 按优先级排序
        usort($keywords, function($a, $b) {
            return ($b['priority_level'] ?? 0) - ($a['priority_level'] ?? 0);
        });

        self::$keywords_cache = $keywords;
        return self::$keywords_cache;
    }

    /**
     * 保存关键词列表
     */
    private function save_keywords($keywords) {
        self::$keywords_cache = null;
        return update_option(self::OPTION_NAME, $keywords);
    }

    /**
     * 清除缓存
     */
    public static function clear_cache() {
        self::$keywords_cache = null;
    }

    /**
     * 生成唯一ID
     */
    private function generate_id() {
        return uniqid('kw_', true);
    }


    /**
     * AJAX添加关键词
     * [重构] 使用options表存储
     */
    public function ajax_add_keyword() {
        check_ajax_referer('xyseo_pro_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => '权限不足'));
        }
        
        $keyword = isset($_POST['keyword']) ? sanitize_text_field(wp_unslash($_POST['keyword'])) : '';
        $url = isset($_POST['url']) ? esc_url_raw(wp_unslash($_POST['url'])) : '';
        $priority = isset($_POST['priority']) ? intval($_POST['priority']) : 5;
        $target_blank = (!empty($_POST['target_blank']) && $_POST['target_blank'] !== '0') ? 1 : 0;
        $nofollow = (!empty($_POST['nofollow']) && $_POST['nofollow'] !== '0') ? 1 : 0;
        $link_title = isset($_POST['title']) ? sanitize_text_field(wp_unslash($_POST['title'])) : '';
        
        if (empty($keyword)) {
            wp_send_json_error(array('message' => '关键词不能为空'));
        }
        
        if (empty($url)) {
            wp_send_json_error(array('message' => '目标URL不能为空'));
        }
        
        // 获取现有关键词
        $keywords = $this->get_keywords();
        
        // 检查关键词是否已存在
        foreach ($keywords as $kw) {
            if (strtolower($kw['keyword_text']) === strtolower($keyword)) {
                wp_send_json_error(array('message' => '关键词已存在'));
            }
        }
        
        // 添加新关键词
        $new_keyword = array(
            'keyword_id' => $this->generate_id(),
            'keyword_text' => $keyword,
            'target_url' => $url,
            'priority_level' => $priority,
            'open_new_tab' => $target_blank,
            'add_nofollow' => $nofollow,
            'link_title' => $link_title,
            'created_date' => current_time('mysql')
        );
        
        $keywords[] = $new_keyword;
        
        if ($this->save_keywords($keywords)) {
            self::clear_cache();
            wp_send_json_success(array('message' => '添加成功'));
        } else {
            wp_send_json_error(array('message' => '保存失败，请重试'));
        }
    }

    /**
     * AJAX删除关键词
     */
    public function ajax_delete_keyword() {
        check_ajax_referer('xyseo_pro_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => '权限不足'));
        }
        
        $id = isset($_POST['id']) ? sanitize_text_field($_POST['id']) : '';
        
        if (empty($id)) {
            wp_send_json_error(array('message' => '参数错误'));
        }
        
        $keywords = $this->get_keywords();
        $found = false;
        
        foreach ($keywords as $key => $kw) {
            if ($kw['keyword_id'] === $id) {
                unset($keywords[$key]);
                $found = true;
                break;
            }
        }
        
        if (!$found) {
            wp_send_json_error(array('message' => '关键词不存在'));
        }
        
        // 重新索引数组
        $keywords = array_values($keywords);
        
        if ($this->save_keywords($keywords)) {
            self::clear_cache();
            wp_send_json_success(array('message' => '删除成功'));
        } else {
            wp_send_json_error(array('message' => '删除失败'));
        }
    }

    /**
     * AJAX更新关键词
     */
    public function ajax_update_keyword() {
        check_ajax_referer('xyseo_pro_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => '权限不足'));
        }
        
        $id = isset($_POST['id']) ? sanitize_text_field($_POST['id']) : '';
        $keyword = isset($_POST['keyword']) ? sanitize_text_field(wp_unslash($_POST['keyword'])) : '';
        $url = isset($_POST['url']) ? esc_url_raw(wp_unslash($_POST['url'])) : '';
        $priority = isset($_POST['priority']) ? intval($_POST['priority']) : 5;
        $target_blank = (!empty($_POST['target_blank']) && $_POST['target_blank'] !== '0') ? 1 : 0;
        $nofollow = (!empty($_POST['nofollow']) && $_POST['nofollow'] !== '0') ? 1 : 0;
        
        if (empty($id) || empty($keyword) || empty($url)) {
            wp_send_json_error(array('message' => '参数错误'));
        }
        
        $keywords = $this->get_keywords();
        $found = false;
        
        foreach ($keywords as $key => $kw) {
            if ($kw['keyword_id'] === $id) {
                $keywords[$key]['keyword_text'] = $keyword;
                $keywords[$key]['target_url'] = $url;
                $keywords[$key]['priority_level'] = $priority;
                $keywords[$key]['open_new_tab'] = $target_blank;
                $keywords[$key]['add_nofollow'] = $nofollow;
                $found = true;
                break;
            }
        }
        
        if (!$found) {
            wp_send_json_error(array('message' => '关键词不存在'));
        }
        
        if ($this->save_keywords($keywords)) {
            self::clear_cache();
            wp_send_json_success(array('message' => '更新成功'));
        } else {
            wp_send_json_error(array('message' => '更新失败'));
        }
    }


    /**
     * AJAX重建所有文章的内链
     */
    public function ajax_rebuild_all_links() {
        check_ajax_referer('xyseo_pro_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => '权限不足'));
        }
        
        // 清除内链缓存
        self::clear_cache();
        
        // 获取所有已发布的文章
        $args = array(
            'post_type' => array('post', 'page'),
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'fields' => 'ids'
        );
        
        $posts = get_posts($args);
        $count = count($posts);
        
        // 清除每篇文章的缓存
        foreach ($posts as $post_id) {
            clean_post_cache($post_id);
        }
        
        wp_send_json_success(array(
            'message' => sprintf('重建完成！共处理 %d 篇文章。', $count),
            'count' => $count
        ));
    }

    /**
     * AJAX清除所有文章的内链
     */
    public function ajax_clear_all_links() {
        check_ajax_referer('xyseo_pro_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => '权限不足'));
        }
        
        // 清除缓存
        self::clear_cache();
        
        wp_send_json_success(array(
            'message' => '内链缓存已清除！文章内容中的内链会在下次访问时重新生成。'
        ));
    }

    /**
     * 导入关键词
     */
    public static function import_keywords($keywords_data) {
        $instance = self::get_instance();
        $keywords = $instance->get_keywords();
        
        $success_count = 0;
        $error_count = 0;
        
        foreach ($keywords_data as $data) {
            $keyword = sanitize_text_field($data['keyword'] ?? $data['keyword_text'] ?? '');
            $url = esc_url_raw($data['url'] ?? $data['target_url'] ?? '');
            $priority = isset($data['priority']) ? intval($data['priority']) : (isset($data['priority_level']) ? intval($data['priority_level']) : 5);
            $target_blank = !empty($data['target_blank']) || !empty($data['open_new_tab']) ? 1 : 0;
            $nofollow = !empty($data['nofollow']) || !empty($data['add_nofollow']) ? 1 : 0;
            
            if (empty($keyword) || empty($url)) {
                $error_count++;
                continue;
            }
            
            // 检查是否已存在
            $exists = false;
            $exists_key = null;
            foreach ($keywords as $key => $kw) {
                if (strtolower($kw['keyword_text']) === strtolower($keyword)) {
                    $exists = true;
                    $exists_key = $key;
                    break;
                }
            }
            
            if ($exists && $exists_key !== null) {
                // 更新
                $keywords[$exists_key]['target_url'] = $url;
                $keywords[$exists_key]['priority_level'] = $priority;
                $keywords[$exists_key]['open_new_tab'] = $target_blank;
                $keywords[$exists_key]['add_nofollow'] = $nofollow;
            } else {
                // 插入
                $keywords[] = array(
                    'keyword_id' => $instance->generate_id(),
                    'keyword_text' => $keyword,
                    'target_url' => $url,
                    'priority_level' => $priority,
                    'open_new_tab' => $target_blank,
                    'add_nofollow' => $nofollow,
                    'created_date' => current_time('mysql')
                );
            }
            
            $success_count++;
        }
        
        $instance->save_keywords($keywords);
        self::clear_cache();
        
        return array(
            'success' => $success_count,
            'error' => $error_count
        );
    }

    /**
     * 获取关键词数量
     */
    public function get_keywords_count() {
        $keywords = $this->get_keywords();
        return count($keywords);
    }
}
