<?php
/**
 * 站点地图生成类
 * 
 * @package XYSEO_Pro
 * @since 3.0.0
 */

defined('ABSPATH') || exit;

class XYSEO_Pro_Sitemap {
    
    private static $instance = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * 初始化站点地图功能
     */
    public function initialize() {
        add_action('init', array($this, 'add_rewrite_rules'));
        add_action('template_redirect', array($this, 'render_sitemap'));
        
        // 发布/更新文章时自动重新生成站点地图
        add_action('save_post', array($this, 'auto_regenerate_on_save'), 20, 2);
        add_action('delete_post', array($this, 'auto_regenerate_on_delete'));
        add_action('create_term', array($this, 'auto_regenerate_on_term_change'));
        add_action('edit_term', array($this, 'auto_regenerate_on_term_change'));
        add_action('delete_term', array($this, 'auto_regenerate_on_term_change'));
        
        // 短代码支持
        add_shortcode('xyseo_sitemap', array($this, 'sitemap_shortcode'));
    }
    
    /**
     * 发布/更新文章时自动重新生成站点地图
     * 
     * @param int $post_id 文章ID
     * @param WP_Post $post 文章对象
     */
    public function auto_regenerate_on_save($post_id, $post) {
        // 跳过修订版本和自动保存
        if (wp_is_post_revision($post_id) || wp_is_post_autosave($post_id)) {
            return;
        }
        
        // 只处理公开的文章类型
        if ($post->post_status !== 'publish') {
            return;
        }
        
        // 检查是否启用自动生成
        $options = XYSEO_Pro_Common::get_option();
        if (empty($options['enable_sitemap'])) {
            return;
        }
        
        // 防止重复执行
        static $regenerated = false;
        if ($regenerated) {
            return;
        }
        $regenerated = true;
        
        // 直接清除缓存并重新生成站点地图
        $this->clear_sitemap_cache();
        $this->regenerate();
    }

    /**
     * 删除文章时自动重新生成
     * 
     * @param int $post_id 文章ID
     */
    public function auto_regenerate_on_delete($post_id) {
        $options = XYSEO_Pro_Common::get_option();
        if (empty($options['enable_sitemap'])) {
            return;
        }
        
        $this->clear_sitemap_cache();
        $this->regenerate();
    }
    
    /**
     * 分类/标签变化时自动重新生成
     */
    public function auto_regenerate_on_term_change() {
        $options = XYSEO_Pro_Common::get_option();
        if (empty($options['enable_sitemap'])) {
            return;
        }
        
        $this->clear_sitemap_cache();
        $this->regenerate();
    }

    /**
     * 添加重写规则
     */
    public function add_rewrite_rules() {
        add_rewrite_rule('^sitemap\.xml$', 'index.php?xyseo_sitemap=1', 'top');
        add_filter('query_vars', array($this, 'add_query_vars'));
    }

    /**
     * 添加查询变量
     * 
     * @param array $vars 查询变量数组
     * @return array 修改后的查询变量数组
     */
    public function add_query_vars($vars) {
        $vars[] = 'xyseo_sitemap';
        return $vars;
    }


    /**
     * 渲染站点地图
     */
    public function render_sitemap() {
        if (get_query_var('xyseo_sitemap')) {
            $options = XYSEO_Pro_Common::get_option();
            
            if (empty($options['enable_sitemap'])) {
                status_header(404);
                wp_die(__('Sitemap未启用', 'xyseo-pro'));
            }
            
            header('Content-Type: application/xml; charset=utf-8');
            header('Cache-Control: public, max-age=3600');
            echo $this->generate_xml_sitemap();
            exit;
        }
    }

    /**
     * 生成XML站点地图内容
     * 
     * @param bool $force_regenerate 是否强制重新生成（忽略缓存）
     * @return string XML内容
     */
    public function generate_xml_sitemap($force_regenerate = false) {
        // 尝试从缓存获取（除非强制重新生成）
        if (!$force_regenerate) {
            $cached = XYSEO_Pro_Cache::get('sitemap_content');
            if ($cached !== false && !empty($cached)) {
                return $cached;
            }
        }
        
        $options = XYSEO_Pro_Common::get_option();
        
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        
        // 添加首页
        $xml .= $this->build_url_entry(home_url('/'), '1.0', 'daily');
        
        // 根据设置选项构建文章类型数组
        $post_types = array();
        if (!empty($options['sitemap_include_posts'])) {
            $post_types[] = 'post';
        }
        if (!empty($options['sitemap_include_pages'])) {
            $post_types[] = 'page';
        }
        
        // 如果没有选择任何类型，默认包含文章和页面
        if (empty($post_types)) {
            $post_types = array('post', 'page');
        }
        
        // 获取更新频率和优先级设置
        $default_changefreq = !empty($options['sitemap_change_freq']) ? $options['sitemap_change_freq'] : 'weekly';
        $default_priority = !empty($options['sitemap_priority']) ? $options['sitemap_priority'] : '0.5';
        
        // 获取文章
        $args = array(
            'post_type' => $post_types,
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'orderby' => 'modified',
            'order' => 'DESC'
        );
        
        $posts = get_posts($args);
        
        foreach ($posts as $post) {
            $priority = ($post->post_type === 'page') ? '0.8' : $default_priority;
            $changefreq = $default_changefreq;
            $lastmod = get_the_modified_date('c', $post);
            
            $xml .= $this->build_url_entry(
                get_permalink($post),
                $priority,
                $changefreq,
                $lastmod
            );
        }
        
        // 根据设置添加分类和标签
        if (!empty($options['sitemap_include_categories']) || !empty($options['sitemap_include_tags'])) {
            $taxonomies = array();
            if (!empty($options['sitemap_include_categories'])) {
                $taxonomies[] = 'category';
            }
            if (!empty($options['sitemap_include_tags'])) {
                $taxonomies[] = 'post_tag';
            }
            
            foreach ($taxonomies as $taxonomy) {
                $terms = get_terms(array(
                    'taxonomy' => $taxonomy,
                    'hide_empty' => true
                ));
                
                if (!is_wp_error($terms)) {
                    foreach ($terms as $term) {
                        $xml .= $this->build_url_entry(
                            get_term_link($term),
                            '0.4',
                            'weekly'
                        );
                    }
                }
            }
        }
        
        $xml .= '</urlset>';
        
        // 缓存结果（1小时）
        XYSEO_Pro_Cache::set('sitemap_content', $xml, HOUR_IN_SECONDS);
        
        return $xml;
    }

    /**
     * 构建URL条目
     */
    private function build_url_entry($url, $priority = '0.5', $changefreq = 'weekly', $lastmod = null) {
        $entry = "  <url>\n";
        $entry .= "    <loc>" . esc_url($url) . "</loc>\n";
        
        if ($lastmod) {
            $entry .= "    <lastmod>" . esc_html($lastmod) . "</lastmod>\n";
        }
        
        $entry .= "    <changefreq>" . esc_html($changefreq) . "</changefreq>\n";
        $entry .= "    <priority>" . esc_html($priority) . "</priority>\n";
        $entry .= "  </url>\n";
        
        return $entry;
    }

    /**
     * 清除站点地图缓存
     */
    public function clear_sitemap_cache() {
        XYSEO_Pro_Cache::delete('sitemap_content');
    }

    /**
     * 重新生成站点地图
     * 
     * @return bool 是否成功
     */
    public function regenerate() {
        $this->clear_sitemap_cache();
        
        // 强制重新生成，忽略缓存
        $xml_content = $this->generate_xml_sitemap(true);
        
        // 写入到uploads目录
        $upload_dir = wp_upload_dir();
        $sitemap_dir = $upload_dir['basedir'] . '/xyseo-pro';
        
        if (!file_exists($sitemap_dir)) {
            wp_mkdir_p($sitemap_dir);
        }
        
        $sitemap_path = $sitemap_dir . '/sitemap.xml';
        $result1 = @file_put_contents($sitemap_path, $xml_content);
        
        // 同时写入到网站根目录
        $root_sitemap_path = ABSPATH . 'sitemap.xml';
        $result2 = @file_put_contents($root_sitemap_path, $xml_content);
        
        // 记录调试信息
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log(sprintf(
                'XYSEO Pro Sitemap: uploads=%s, root=%s, content_length=%d',
                $result1 !== false ? 'OK' : 'FAIL',
                $result2 !== false ? 'OK' : 'FAIL',
                strlen($xml_content)
            ));
        }
        
        return ($result1 !== false || $result2 !== false);
    }


    /**
     * 站点地图短代码
     */
    public function sitemap_shortcode($atts) {
        $atts = shortcode_atts(array(
            'post_types' => 'post,page',
            'show_date' => 'yes',
            'orderby' => 'title',
            'order' => 'ASC'
        ), $atts, 'xyseo_sitemap');
        
        $post_types = array_map('trim', explode(',', $atts['post_types']));
        
        $args = array(
            'post_type' => $post_types,
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'orderby' => $atts['orderby'],
            'order' => $atts['order']
        );
        
        $posts = get_posts($args);
        
        if (empty($posts)) {
            return '<p>' . __('暂无内容', 'xyseo-pro') . '</p>';
        }
        
        $output = '<div class="xyseo-sitemap">';
        
        $grouped = array();
        foreach ($posts as $post) {
            $grouped[$post->post_type][] = $post;
        }
        
        foreach ($grouped as $post_type => $type_posts) {
            $post_type_obj = get_post_type_object($post_type);
            $type_label = $post_type_obj ? $post_type_obj->labels->name : $post_type;
            
            $output .= '<h3 class="xyseo-sitemap-type">' . esc_html($type_label) . '</h3>';
            $output .= '<ul class="xyseo-sitemap-list">';
            
            foreach ($type_posts as $post) {
                $output .= '<li>';
                $output .= '<a href="' . get_permalink($post) . '">' . esc_html($post->post_title) . '</a>';
                
                if ($atts['show_date'] === 'yes') {
                    $output .= ' <span class="xyseo-sitemap-date">(' . get_the_date('Y-m-d', $post) . ')</span>';
                }
                
                $output .= '</li>';
            }
            
            $output .= '</ul>';
        }
        
        $output .= '</div>';
        
        return $output;
    }

    /**
     * 获取站点地图URL
     */
    public static function get_sitemap_url() {
        return home_url('/sitemap.xml');
    }

    /**
     * 获取站点地图信息
     */
    public static function get_sitemap_info() {
        $upload_dir = wp_upload_dir();
        $sitemap_path = $upload_dir['basedir'] . '/xyseo-pro/sitemap.xml';
        $root_sitemap_path = ABSPATH . 'sitemap.xml';
        
        return array(
            'url' => self::get_sitemap_url(),
            'uploads_path' => $sitemap_path,
            'root_path' => $root_sitemap_path,
            'uploads_exists' => file_exists($sitemap_path),
            'root_exists' => file_exists($root_sitemap_path),
            'uploads_size' => file_exists($sitemap_path) ? filesize($sitemap_path) : 0,
            'root_size' => file_exists($root_sitemap_path) ? filesize($root_sitemap_path) : 0,
            'uploads_modified' => file_exists($sitemap_path) ? filemtime($sitemap_path) : 0,
            'root_modified' => file_exists($root_sitemap_path) ? filemtime($root_sitemap_path) : 0
        );
    }

    /**
     * 获取站点地图中的URL数量
     */
    public function get_url_count() {
        $xml_content = $this->generate_xml_sitemap();
        return substr_count($xml_content, '<url>');
    }
}
