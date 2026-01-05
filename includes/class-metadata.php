<?php
defined('ABSPATH') || exit;

class XYSEO_Pro_Metadata {
    
    private static $instance = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function initialize() {
        add_action('admin_menu', array($this, 'add_meta_boxes'));
        add_action('save_post', array($this, 'save_meta_data'), 10, 2);
        add_action('wp_head', array($this, 'output_meta_tags'), 1);
        add_action('wp_head', array($this, 'output_category_tags'));
        add_filter('the_content', array($this, 'output_image_alt'), 999);
        
        // 初始化分类法字段
        add_action('init', array($this, 'add_taxonomy_fields'));
    }

    public function add_meta_boxes() {
        $post_types = get_post_types(array('public' => true));
        
        foreach ($post_types as $post_type) {
            add_meta_box(
                'xyseo_pro_meta_box',
                'SEO设置',
                array($this, 'render_meta_box'),
                $post_type,
                'normal',
                'default'
            );
        }
    }

    public function render_meta_box($post) {
        wp_nonce_field('xyseo_pro_meta_box', 'xyseo_pro_meta_nonce');
        
        $meta_title = get_post_meta($post->ID, '_seo_title', true);
        $meta_description = get_post_meta($post->ID, '_seo_description', true);
        $meta_keywords = get_post_meta($post->ID, '_seo_keywords', true);
        $noindex = get_post_meta($post->ID, '_seo_noindex', true);
        $nofollow = get_post_meta($post->ID, '_seo_nofollow', true);
        
        echo '<div class="xyseo-pro-meta-box">' . "\n";
        echo '<table class="form-table">' . "\n";
        
        echo '<tr>' . "\n";
        echo '<th><label for="seo_title">SEO标题</label></th>' . "\n";
        echo '<td>' . "\n";
        echo '<input type="text" id="seo_title" name="seo_title" value="' . esc_attr($meta_title) . '" class="large-text" />';
        echo '<p class="description">留空则使用文章标题</p>' . "\n";
        echo '</td>' . "\n";
        echo '</tr>' . "\n";
        
        echo '<tr>' . "\n";
        echo '<th><label for="seo_description">SEO描述</label></th>' . "\n";
        echo '<td>' . "\n";
        echo '<textarea id="seo_description" name="seo_description" rows="3" class="large-text">' . esc_textarea($meta_description) . '</textarea>';
        echo '<p class="description">建议长度: 80-150字符</p>' . "\n";
        echo '</td>' . "\n";
        echo '</tr>' . "\n";
        
        echo '<tr>' . "\n";
        echo '<th><label for="seo_keywords">SEO关键词</label></th>' . "\n";
        echo '<td>' . "\n";
        echo '<input type="text" id="seo_keywords" name="seo_keywords" value="' . esc_attr($meta_keywords) . '" class="large-text" />';
        echo '<p class="description">多个关键词用逗号分隔</p>' . "\n";
        echo '</td>' . "\n";
        echo '</tr>' . "\n";
        
        echo '<tr>' . "\n";
        echo '<th>索引设置</th>' . "\n";
        echo '<td>' . "\n";
        echo '<label><input type="checkbox" name="seo_noindex" value="1" ' . checked($noindex, '1', false) . ' /> 禁止搜索引擎索引此页</label><br/>';
        echo '<label><input type="checkbox" name="seo_nofollow" value="1" ' . checked($nofollow, '1', false) . ' /> 禁止跟踪此页链接</label>' . "\n";
        echo '</td>' . "\n";
        echo '</tr>' . "\n";
        
        echo '</table>' . "\n";
        echo '</div>' . "\n";
    }

    public function save_meta_data($post_id, $post) {
        if (!isset($_POST['xyseo_pro_meta_nonce']) || !wp_verify_nonce($_POST['xyseo_pro_meta_nonce'], 'xyseo_pro_meta_box')) {
            return;
        }
        
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }
        
        // SEO标题
        $title = isset($_POST['seo_title']) ? sanitize_text_field(wp_unslash($_POST['seo_title'])) : '';
        if (!empty($title)) {
            update_post_meta($post_id, '_seo_title', $title);
        } else {
            delete_post_meta($post_id, '_seo_title');
        }
        
        // SEO描述
        $description = isset($_POST['seo_description']) ? sanitize_textarea_field(wp_unslash($_POST['seo_description'])) : '';
        if (!empty($description)) {
            update_post_meta($post_id, '_seo_description', $description);
        } else {
            delete_post_meta($post_id, '_seo_description');
        }
        
        // SEO关键词
        $keywords = isset($_POST['seo_keywords']) ? sanitize_text_field(wp_unslash($_POST['seo_keywords'])) : '';
        if (!empty($keywords)) {
            update_post_meta($post_id, '_seo_keywords', $keywords);
        } else {
            delete_post_meta($post_id, '_seo_keywords');
        }
        
        // 索引设置
        $noindex = isset($_POST['seo_noindex']) ? '1' : '';
        update_post_meta($post_id, '_seo_noindex', $noindex);
        
        $nofollow = isset($_POST['seo_nofollow']) ? '1' : '';
        update_post_meta($post_id, '_seo_nofollow', $nofollow);
    }

    public function output_meta_tags() {
        global $post;
        
        if (!is_singular()) {
            return;
        }
        
        $title = get_post_meta($post->ID, '_seo_title', true);
        $description = get_post_meta($post->ID, '_seo_description', true);
        $keywords = get_post_meta($post->ID, '_seo_keywords', true);
        $noindex = get_post_meta($post->ID, '_seo_noindex', true);
        $nofollow = get_post_meta($post->ID, '_seo_nofollow', true);
        
        // 标题
        if (empty($title)) {
            $title = get_the_title();
        }
        
        echo '<meta name="title" content="' . esc_attr($title) . '" />' . "\n";
        
        // 描述
        if (!empty($description)) {
            echo '<meta name="description" content="' . esc_attr($description) . '" />' . "\n";
        } else {
            $excerpt = wp_trim_words(get_the_excerpt(), 50);
            if (!empty($excerpt)) {
                echo '<meta name="description" content="' . esc_attr($excerpt) . '" />' . "\n";
            }
        }
        
        // 关键词
        if (!empty($keywords)) {
            echo '<meta name="keywords" content="' . esc_attr($keywords) . '" />' . "\n";
        }
        
        // Robots
        $robots = array();
        if ($noindex === '1') {
            $robots[] = 'noindex';
        }
        if ($nofollow === '1') {
            $robots[] = 'nofollow';
        }
        
        if (!empty($robots)) {
            echo '<meta name="robots" content="' . esc_attr(implode(', ', $robots)) . '" />' . "\n";
        }
        
        // Open Graph 标签
        $og_title = empty($title) ? get_the_title() : $title;
        $og_description = !empty($description) ? $description : get_the_excerpt();
        $og_url = get_permalink();
        $og_image = '';
        
        if (has_post_thumbnail()) {
            $og_image = get_the_post_thumbnail_url($post->ID, 'large');
        }
        
        echo '<meta property="og:title" content="' . esc_attr($og_title) . '" />' . "\n";
        echo '<meta property="og:description" content="' . esc_attr(wp_trim_words($og_description, 25)) . '" />' . "\n";
        echo '<meta property="og:url" content="' . esc_url($og_url) . '" />' . "\n";
        echo '<meta property="og:type" content="article" />' . "\n";
        
        if (!empty($og_image)) {
            echo '<meta property="og:image" content="' . esc_url($og_image) . '" />' . "\n";
        }
        
        echo '<meta property="og:site_name" content="' . esc_attr(get_bloginfo('name')) . '" />' . "\n";
    }

    public function output_category_tags() {
        if (!is_category() && !is_tag() && !is_tax()) {
            return;
        }
        
        $term = get_queried_object();
        if (!$term) {
            return;
        }
        
        $term_id = $term->term_id;
        
        $title = get_term_meta($term_id, '_seo_title', true);
        $description = get_term_meta($term_id, '_seo_description', true);
        $keywords = get_term_meta($term_id, '_seo_keywords', true);
        
        // 标题
        if (empty($title)) {
            $title = $term->name;
        }
        
        echo '<meta name="title" content="' . esc_attr($title) . '" />' . "\n";
        
        // 描述
        if (!empty($description)) {
            echo '<meta name="description" content="' . esc_attr($description) . '" />' . "\n";
        } elseif (!empty($term->description)) {
            echo '<meta name="description" content="' . esc_attr(wp_strip_all_tags($term->description)) . '" />' . "\n";
        }
        
        // 关键词
        if (!empty($keywords)) {
            echo '<meta name="keywords" content="' . esc_attr($keywords) . '" />' . "\n";
        }
    }

    public function output_image_alt($content) {
        $options = XYSEO_Pro_Common::get_option();
        
        if (empty($options['auto_image_alt'])) {
            return $content;
        }
        
        $post_title = get_the_title();
        if (empty($post_title)) {
            return $content;
        }
        
        // 匹配没有alt或alt为空的图片
        $pattern = '/<img([^>]+)(?:\salt=["\'](?:|[^"\']*)["\'])?([^>]*)>/i';
        
        $content = preg_replace_callback($pattern, function($matches) use ($post_title) {
            $img_tag = $matches[0];
            
            // 检查是否已经有alt属性
            if (preg_match('/\s+alt=["\']([^"\']*)["\']/', $img_tag, $alt_match)) {
                if (!empty($alt_match[1])) {
                    return $img_tag; // 已有有效alt,不替换
                }
            }
            
            // 添加alt属性
            $img_tag = preg_replace('/<img/i', '<img alt="' . esc_attr($post_title) . '"', $img_tag);
            
            return $img_tag;
        }, $content);
        
        return $content;
    }

    public function add_taxonomy_fields() {
        add_action('category_edit_form_fields', array($this, 'render_taxonomy_fields'), 10, 2);
        add_action('post_tag_edit_form_fields', array($this, 'render_taxonomy_fields'), 10, 2);
        add_action('edited_category', array($this, 'save_taxonomy_fields'), 10, 2);
        add_action('edited_post_tag', array($this, 'save_taxonomy_fields'), 10, 2);
    }

    /**
     * 渲染分类法SEO字段
     * 
     * @param WP_Term $term 分类对象
     * @param string $taxonomy 分类法名称
     * @修复: 添加nonce字段用于CSRF保护
     */
    public function render_taxonomy_fields($term, $taxonomy) {
        $title = get_term_meta($term->term_id, '_seo_title', true);
        $description = get_term_meta($term->term_id, '_seo_description', true);
        $keywords = get_term_meta($term->term_id, '_seo_keywords', true);
        
        // 添加nonce字段用于安全验证
        wp_nonce_field('xyseo_taxonomy_seo_' . $term->term_id, 'xyseo_taxonomy_nonce');
        
        echo '<tr class="form-field">' . "\n";
        echo '<th scope="row"><label for="seo_title">' . esc_html__('SEO标题', 'xyseo-pro') . '</label></th>' . "\n";
        echo '<td>' . "\n";
        echo '<input type="text" id="seo_title" name="seo_title" value="' . esc_attr($title) . '" class="regular-text" />';
        echo '<p class="description">' . esc_html__('留空则使用分类名称', 'xyseo-pro') . '</p>' . "\n";
        echo '</td>' . "\n";
        echo '</tr>' . "\n";
        
        echo '<tr class="form-field">' . "\n";
        echo '<th scope="row"><label for="seo_description">' . esc_html__('SEO描述', 'xyseo-pro') . '</label></th>' . "\n";
        echo '<td>' . "\n";
        echo '<textarea id="seo_description" name="seo_description" rows="3" class="large-text">' . esc_textarea($description) . '</textarea>';
        echo '</td>' . "\n";
        echo '</tr>' . "\n";
        
        echo '<tr class="form-field">' . "\n";
        echo '<th scope="row"><label for="seo_keywords">' . esc_html__('SEO关键词', 'xyseo-pro') . '</label></th>' . "\n";
        echo '<td>' . "\n";
        echo '<input type="text" id="seo_keywords" name="seo_keywords" value="' . esc_attr($keywords) . '" class="regular-text" />';
        echo '<p class="description">' . esc_html__('多个关键词用逗号分隔', 'xyseo-pro') . '</p>' . "\n";
        echo '</td>' . "\n";
        echo '</tr>' . "\n";
    }

    /**
     * 保存分类法SEO字段
     * 
     * @param int $term_id 分类ID
     * @param int $tt_id 分类法分类ID
     * @修复: 添加nonce验证和权限检查，防止CSRF攻击
     */
    public function save_taxonomy_fields($term_id, $tt_id) {
        // 验证nonce
        if (!isset($_POST['xyseo_taxonomy_nonce']) || 
            !wp_verify_nonce($_POST['xyseo_taxonomy_nonce'], 'xyseo_taxonomy_seo_' . $term_id)) {
            return;
        }
        
        // 验证用户权限
        if (!current_user_can('manage_categories')) {
            return;
        }
        
        // 保存SEO标题
        if (isset($_POST['seo_title'])) {
            $title = sanitize_text_field(wp_unslash($_POST['seo_title']));
            if (!empty($title)) {
                update_term_meta($term_id, '_seo_title', $title);
            } else {
                delete_term_meta($term_id, '_seo_title');
            }
        }
        
        // 保存SEO描述
        if (isset($_POST['seo_description'])) {
            $description = sanitize_textarea_field(wp_unslash($_POST['seo_description']));
            if (!empty($description)) {
                update_term_meta($term_id, '_seo_description', $description);
            } else {
                delete_term_meta($term_id, '_seo_description');
            }
        }
        
        // 保存SEO关键词
        if (isset($_POST['seo_keywords'])) {
            $keywords = sanitize_text_field(wp_unslash($_POST['seo_keywords']));
            if (!empty($keywords)) {
                update_term_meta($term_id, '_seo_keywords', $keywords);
            } else {
                delete_term_meta($term_id, '_seo_keywords');
            }
        }
    }
}
