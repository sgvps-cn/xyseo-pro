<?php
defined('ABSPATH') || exit;

class XYSEO_Pro_Schema {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function initialize() {
        // 在head中输出结构化数据
        add_action('wp_head', array($this, 'output_schema'), 5);
        
        // 添加文章编辑页面的Schema设置
        add_action('add_meta_boxes', array($this, 'add_schema_metabox'));
        add_action('save_post', array($this, 'save_schema_settings'));
        
        // 注意：全局Schema设置的AJAX处理在 class-admin.php 中注册
        // 这里只处理文章级别的Schema设置
    }
    
    public function output_schema() {
        // 检查是否启用结构化数据
        $enable_schema = XYSEO_Pro_Common::get_option('enable_schema');
        if (!$enable_schema) {
            return;
        }
        
        $schemas = array();
        
        // 网站Schema（始终输出）
        $schemas[] = $this->get_website_schema();
        
        // 组织Schema
        if (XYSEO_Pro_Common::get_option('schema_organization')) {
            $schemas[] = $this->get_organization_schema();
        }
        
        // 面包屑Schema
        if (XYSEO_Pro_Common::get_option('schema_breadcrumb') && !is_front_page()) {
            $breadcrumb = $this->get_breadcrumb_schema();
            if ($breadcrumb) {
                $schemas[] = $breadcrumb;
            }
        }
        
        // 文章/页面Schema
        if (is_singular()) {
            global $post;
            $post_schema = $this->get_post_schema($post);
            if ($post_schema) {
                $schemas[] = $post_schema;
            }
        }
        
        // 输出所有Schema
        foreach ($schemas as $schema) {
            if (!empty($schema)) {
                echo "\n<!-- XYSEO Pro Schema.org -->\n";
                echo '<script type="application/ld+json">' . "\n";
                echo wp_json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
                echo "\n</script>\n";
            }
        }
    }
    
    private function get_website_schema() {
        $site_name = XYSEO_Pro_Common::get_option('site_name');
        if (empty($site_name)) {
            $site_name = get_bloginfo('name');
        }
        
        $schema = array(
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            '@id' => home_url('/#website'),
            'url' => home_url('/'),
            'name' => $site_name,
            'description' => get_bloginfo('description'),
            'potentialAction' => array(
                '@type' => 'SearchAction',
                'target' => array(
                    '@type' => 'EntryPoint',
                    'urlTemplate' => home_url('/?s={search_term_string}')
                ),
                'query-input' => 'required name=search_term_string'
            )
        );
        
        // 添加语言
        $schema['inLanguage'] = get_locale();
        
        return $schema;
    }
    
    private function get_organization_schema() {
        $site_name = XYSEO_Pro_Common::get_option('site_name');
        if (empty($site_name)) {
            $site_name = get_bloginfo('name');
        }
        
        $schema = array(
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            '@id' => home_url('/#organization'),
            'name' => $site_name,
            'url' => home_url('/'),
            'description' => get_bloginfo('description')
        );
        
        // Logo
        $logo = XYSEO_Pro_Common::get_option('organization_logo');
        if (empty($logo)) {
            $logo = get_site_icon_url();
        }
        if (!empty($logo)) {
            $schema['logo'] = array(
                '@type' => 'ImageObject',
                'url' => $logo,
                '@id' => home_url('/#logo')
            );
            $schema['image'] = $schema['logo'];
        }
        
        // 社交媒体链接
        $social_links = array();
        $social_fields = array('facebook', 'twitter', 'linkedin', 'youtube', 'instagram', 'weibo', 'wechat');
        foreach ($social_fields as $field) {
            $url = XYSEO_Pro_Common::get_option('social_' . $field);
            if (!empty($url)) {
                $social_links[] = $url;
            }
        }
        if (!empty($social_links)) {
            $schema['sameAs'] = $social_links;
        }
        
        // 联系信息
        $contact_email = XYSEO_Pro_Common::get_option('contact_email');
        $contact_phone = XYSEO_Pro_Common::get_option('contact_phone');
        if (!empty($contact_email) || !empty($contact_phone)) {
            $schema['contactPoint'] = array(
                '@type' => 'ContactPoint',
                'contactType' => 'customer service'
            );
            if (!empty($contact_email)) {
                $schema['contactPoint']['email'] = $contact_email;
            }
            if (!empty($contact_phone)) {
                $schema['contactPoint']['telephone'] = $contact_phone;
            }
        }
        
        return $schema;
    }
    
    private function get_breadcrumb_schema() {
        $items = array();
        $position = 1;
        
        // 首页
        $items[] = array(
            '@type' => 'ListItem',
            'position' => $position++,
            'name' => __('首页', 'xyseo-pro'),
            'item' => home_url('/')
        );
        
        if (is_singular('post')) {
            // 文章 - 添加分类
            $categories = get_the_category();
            if (!empty($categories)) {
                $category = $categories[0];
                $items[] = array(
                    '@type' => 'ListItem',
                    'position' => $position++,
                    'name' => $category->name,
                    'item' => get_category_link($category->term_id)
                );
            }
            
            // 当前文章
            $items[] = array(
                '@type' => 'ListItem',
                'position' => $position++,
                'name' => get_the_title()
            );
        } elseif (is_page()) {
            // 页面 - 检查父页面
            global $post;
            $ancestors = get_post_ancestors($post);
            $ancestors = array_reverse($ancestors);
            
            foreach ($ancestors as $ancestor_id) {
                $items[] = array(
                    '@type' => 'ListItem',
                    'position' => $position++,
                    'name' => get_the_title($ancestor_id),
                    'item' => get_permalink($ancestor_id)
                );
            }
            
            // 当前页面
            $items[] = array(
                '@type' => 'ListItem',
                'position' => $position++,
                'name' => get_the_title()
            );
        } elseif (is_category()) {
            $items[] = array(
                '@type' => 'ListItem',
                'position' => $position++,
                'name' => single_cat_title('', false)
            );
        } elseif (is_tag()) {
            $items[] = array(
                '@type' => 'ListItem',
                'position' => $position++,
                'name' => single_tag_title('', false)
            );
        }
        
        if (count($items) < 2) {
            return null;
        }
        
        return array(
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $items
        );
    }

    
    private function get_post_schema($post) {
        if (!$post) {
            return null;
        }
        
        // 获取文章的Schema类型设置
        $schema_type = get_post_meta($post->ID, '_xyseo_schema_type', true);
        if (empty($schema_type)) {
            $schema_type = $post->post_type === 'post' ? 'Article' : 'WebPage';
        }
        
        // 根据类型生成不同的Schema
        switch ($schema_type) {
            case 'Article':
            case 'NewsArticle':
            case 'BlogPosting':
                return $this->get_article_schema($post, $schema_type);
            case 'Product':
                return $this->get_product_schema($post);
            case 'FAQPage':
                return $this->get_faq_schema($post);
            case 'HowTo':
                return $this->get_howto_schema($post);
            case 'Recipe':
                return $this->get_recipe_schema($post);
            default:
                return $this->get_webpage_schema($post);
        }
    }
    
    private function get_article_schema($post, $type = 'Article') {
        $author = get_userdata($post->post_author);
        $categories = get_the_category($post->ID);
        
        $schema = array(
            '@context' => 'https://schema.org',
            '@type' => $type,
            '@id' => get_permalink($post->ID) . '#article',
            'headline' => $post->post_title,
            'description' => $this->get_post_description($post),
            'url' => get_permalink($post->ID),
            'datePublished' => get_the_date('c', $post->ID),
            'dateModified' => get_the_modified_date('c', $post->ID),
            'mainEntityOfPage' => array(
                '@type' => 'WebPage',
                '@id' => get_permalink($post->ID)
            ),
            'author' => array(
                '@type' => 'Person',
                'name' => $author ? $author->display_name : __('管理员', 'xyseo-pro'),
                'url' => $author ? get_author_posts_url($author->ID) : ''
            ),
            'publisher' => array(
                '@type' => 'Organization',
                'name' => get_bloginfo('name'),
                '@id' => home_url('/#organization')
            ),
            'inLanguage' => get_locale()
        );
        
        // 特色图片
        $thumbnail_id = get_post_thumbnail_id($post->ID);
        if ($thumbnail_id) {
            $image_data = wp_get_attachment_image_src($thumbnail_id, 'full');
            if ($image_data) {
                $schema['image'] = array(
                    '@type' => 'ImageObject',
                    'url' => $image_data[0],
                    'width' => $image_data[1],
                    'height' => $image_data[2]
                );
            }
        }
        
        // 分类
        if (!empty($categories)) {
            $schema['articleSection'] = $categories[0]->name;
        }
        
        // 关键词
        $tags = get_the_tags($post->ID);
        if (!empty($tags)) {
            $keywords = array();
            foreach ($tags as $tag) {
                $keywords[] = $tag->name;
            }
            $schema['keywords'] = implode(', ', $keywords);
        }
        
        // 字数
        $word_count = mb_strlen(strip_tags($post->post_content));
        $schema['wordCount'] = $word_count;
        
        return $schema;
    }
    
    private function get_webpage_schema($post) {
        $schema = array(
            '@context' => 'https://schema.org',
            '@type' => 'WebPage',
            '@id' => get_permalink($post->ID) . '#webpage',
            'name' => $post->post_title,
            'description' => $this->get_post_description($post),
            'url' => get_permalink($post->ID),
            'datePublished' => get_the_date('c', $post->ID),
            'dateModified' => get_the_modified_date('c', $post->ID),
            'isPartOf' => array(
                '@id' => home_url('/#website')
            ),
            'inLanguage' => get_locale()
        );
        
        // 特色图片
        $thumbnail_id = get_post_thumbnail_id($post->ID);
        if ($thumbnail_id) {
            $image_data = wp_get_attachment_image_src($thumbnail_id, 'full');
            if ($image_data) {
                $schema['primaryImageOfPage'] = array(
                    '@type' => 'ImageObject',
                    'url' => $image_data[0]
                );
            }
        }
        
        return $schema;
    }
    
    private function get_product_schema($post) {
        $schema = array(
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $post->post_title,
            'description' => $this->get_post_description($post),
            'url' => get_permalink($post->ID)
        );
        
        // 特色图片
        $thumbnail_id = get_post_thumbnail_id($post->ID);
        if ($thumbnail_id) {
            $image_data = wp_get_attachment_image_src($thumbnail_id, 'full');
            if ($image_data) {
                $schema['image'] = $image_data[0];
            }
        }
        
        // 产品自定义字段
        $price = get_post_meta($post->ID, '_xyseo_product_price', true);
        $currency = get_post_meta($post->ID, '_xyseo_product_currency', true);
        $availability = get_post_meta($post->ID, '_xyseo_product_availability', true);
        $brand = get_post_meta($post->ID, '_xyseo_product_brand', true);
        $sku = get_post_meta($post->ID, '_xyseo_product_sku', true);
        
        if (!empty($brand)) {
            $schema['brand'] = array(
                '@type' => 'Brand',
                'name' => $brand
            );
        }
        
        if (!empty($sku)) {
            $schema['sku'] = $sku;
        }
        
        if (!empty($price)) {
            $schema['offers'] = array(
                '@type' => 'Offer',
                'price' => $price,
                'priceCurrency' => !empty($currency) ? $currency : 'CNY',
                'availability' => !empty($availability) ? $availability : 'https://schema.org/InStock',
                'url' => get_permalink($post->ID)
            );
        }
        
        return $schema;
    }
    
    private function get_faq_schema($post) {
        // 从文章内容中提取FAQ
        $content = $post->post_content;
        $faqs = array();
        
        // 尝试匹配常见的FAQ格式
        // 格式1: <h3>问题</h3><p>答案</p>
        preg_match_all('/<h[2-4][^>]*>([^<]+)<\/h[2-4]>\s*<p>([^<]+)<\/p>/is', $content, $matches, PREG_SET_ORDER);
        
        foreach ($matches as $match) {
            $faqs[] = array(
                '@type' => 'Question',
                'name' => strip_tags($match[1]),
                'acceptedAnswer' => array(
                    '@type' => 'Answer',
                    'text' => strip_tags($match[2])
                )
            );
        }
        
        // 也检查自定义字段中的FAQ
        $custom_faqs = get_post_meta($post->ID, '_xyseo_faq_items', true);
        if (!empty($custom_faqs) && is_array($custom_faqs)) {
            foreach ($custom_faqs as $faq) {
                if (!empty($faq['question']) && !empty($faq['answer'])) {
                    $faqs[] = array(
                        '@type' => 'Question',
                        'name' => $faq['question'],
                        'acceptedAnswer' => array(
                            '@type' => 'Answer',
                            'text' => $faq['answer']
                        )
                    );
                }
            }
        }
        
        if (empty($faqs)) {
            return $this->get_article_schema($post);
        }
        
        return array(
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => $faqs
        );
    }
    
    /**
     * 获取HowTo Schema
     */
    private function get_howto_schema($post) {
        $schema = array(
            '@context' => 'https://schema.org',
            '@type' => 'HowTo',
            'name' => $post->post_title,
            'description' => $this->get_post_description($post)
        );
        
        // 特色图片
        $thumbnail_id = get_post_thumbnail_id($post->ID);
        if ($thumbnail_id) {
            $image_data = wp_get_attachment_image_src($thumbnail_id, 'full');
            if ($image_data) {
                $schema['image'] = $image_data[0];
            }
        }
        
        // 从内容中提取步骤
        $content = $post->post_content;
        $steps = array();
        
        // 匹配有序列表
        preg_match_all('/<li[^>]*>([^<]+)<\/li>/is', $content, $matches);
        
        $position = 1;
        foreach ($matches[1] as $step_text) {
            $steps[] = array(
                '@type' => 'HowToStep',
                'position' => $position++,
                'text' => strip_tags($step_text)
            );
        }
        
        // 也检查自定义字段
        $custom_steps = get_post_meta($post->ID, '_xyseo_howto_steps', true);
        if (!empty($custom_steps) && is_array($custom_steps)) {
            $steps = array();
            $position = 1;
            foreach ($custom_steps as $step) {
                if (!empty($step['text'])) {
                    $step_data = array(
                        '@type' => 'HowToStep',
                        'position' => $position++,
                        'text' => $step['text']
                    );
                    if (!empty($step['name'])) {
                        $step_data['name'] = $step['name'];
                    }
                    if (!empty($step['image'])) {
                        $step_data['image'] = $step['image'];
                    }
                    $steps[] = $step_data;
                }
            }
        }
        
        if (!empty($steps)) {
            $schema['step'] = $steps;
        }
        
        // 总时间
        $total_time = get_post_meta($post->ID, '_xyseo_howto_time', true);
        if (!empty($total_time)) {
            $schema['totalTime'] = $total_time;
        }
        
        return $schema;
    }
    
    private function get_recipe_schema($post) {
        $schema = array(
            '@context' => 'https://schema.org',
            '@type' => 'Recipe',
            'name' => $post->post_title,
            'description' => $this->get_post_description($post),
            'datePublished' => get_the_date('c', $post->ID)
        );
        
        // 特色图片
        $thumbnail_id = get_post_thumbnail_id($post->ID);
        if ($thumbnail_id) {
            $image_data = wp_get_attachment_image_src($thumbnail_id, 'full');
            if ($image_data) {
                $schema['image'] = $image_data[0];
            }
        }
        
        // 作者
        $author = get_userdata($post->post_author);
        if ($author) {
            $schema['author'] = array(
                '@type' => 'Person',
                'name' => $author->display_name
            );
        }
        
        // 食谱自定义字段
        $prep_time = get_post_meta($post->ID, '_xyseo_recipe_prep_time', true);
        $cook_time = get_post_meta($post->ID, '_xyseo_recipe_cook_time', true);
        $servings = get_post_meta($post->ID, '_xyseo_recipe_servings', true);
        $ingredients = get_post_meta($post->ID, '_xyseo_recipe_ingredients', true);
        $instructions = get_post_meta($post->ID, '_xyseo_recipe_instructions', true);
        
        if (!empty($prep_time)) {
            $schema['prepTime'] = $prep_time;
        }
        if (!empty($cook_time)) {
            $schema['cookTime'] = $cook_time;
        }
        if (!empty($servings)) {
            $schema['recipeYield'] = $servings;
        }
        if (!empty($ingredients) && is_array($ingredients)) {
            $schema['recipeIngredient'] = $ingredients;
        }
        if (!empty($instructions) && is_array($instructions)) {
            $schema['recipeInstructions'] = array();
            foreach ($instructions as $instruction) {
                $schema['recipeInstructions'][] = array(
                    '@type' => 'HowToStep',
                    'text' => $instruction
                );
            }
        }
        
        return $schema;
    }
    
    private function get_post_description($post) {
        // 优先使用自定义描述
        $description = get_post_meta($post->ID, '_xyseo_description', true);
        
        if (empty($description)) {
            // 使用摘要
            $description = $post->post_excerpt;
        }
        
        if (empty($description)) {
            // 从内容提取
            $description = wp_trim_words(strip_tags($post->post_content), 30, '...');
        }
        
        return $description;
    }
    
    public function add_schema_metabox() {
        $post_types = array('post', 'page');
        
        foreach ($post_types as $post_type) {
            add_meta_box(
                'xyseo_pro_schema_settings',
                __('结构化数据设置', 'xyseo-pro'),
                array($this, 'render_schema_metabox'),
                $post_type,
                'side',
                'default'
            );
        }
    }
    
    public function render_schema_metabox($post) {
        $schema_type = get_post_meta($post->ID, '_xyseo_schema_type', true);
        if (empty($schema_type)) {
            $schema_type = $post->post_type === 'post' ? 'Article' : 'WebPage';
        }
        
        wp_nonce_field('xyseo_schema_settings', 'xyseo_schema_nonce');
        ?>
        <div class="xyseo-schema-settings">
            <p>
                <label for="xyseo_schema_type"><?php _e('Schema类型', 'xyseo-pro'); ?></label>
                <select name="xyseo_schema_type" id="xyseo_schema_type" style="width: 100%;">
                    <option value="Article" <?php selected($schema_type, 'Article'); ?>><?php _e('文章 (Article)', 'xyseo-pro'); ?></option>
                    <option value="NewsArticle" <?php selected($schema_type, 'NewsArticle'); ?>><?php _e('新闻文章 (NewsArticle)', 'xyseo-pro'); ?></option>
                    <option value="BlogPosting" <?php selected($schema_type, 'BlogPosting'); ?>><?php _e('博客文章 (BlogPosting)', 'xyseo-pro'); ?></option>
                    <option value="WebPage" <?php selected($schema_type, 'WebPage'); ?>><?php _e('网页 (WebPage)', 'xyseo-pro'); ?></option>
                    <option value="Product" <?php selected($schema_type, 'Product'); ?>><?php _e('产品 (Product)', 'xyseo-pro'); ?></option>
                    <option value="FAQPage" <?php selected($schema_type, 'FAQPage'); ?>><?php _e('常见问题 (FAQPage)', 'xyseo-pro'); ?></option>
                    <option value="HowTo" <?php selected($schema_type, 'HowTo'); ?>><?php _e('教程 (HowTo)', 'xyseo-pro'); ?></option>
                    <option value="Recipe" <?php selected($schema_type, 'Recipe'); ?>><?php _e('食谱 (Recipe)', 'xyseo-pro'); ?></option>
                </select>
            </p>
            <p class="description">
                <?php _e('选择最适合此内容的结构化数据类型', 'xyseo-pro'); ?>
            </p>
        </div>
        <?php
    }
    
    public function save_schema_settings($post_id) {
        // 验证nonce
        if (!isset($_POST['xyseo_schema_nonce']) || !wp_verify_nonce($_POST['xyseo_schema_nonce'], 'xyseo_schema_settings')) {
            return;
        }
        
        // 检查权限
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }
        
        // 检查自动保存
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        
        // 保存Schema类型
        if (isset($_POST['xyseo_schema_type'])) {
            update_post_meta($post_id, '_xyseo_schema_type', sanitize_text_field($_POST['xyseo_schema_type']));
        }
    }
    
    public function ajax_save_schema_settings() {
        check_ajax_referer('xyseo_pro_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('权限不足', 'xyseo-pro')));
        }
        
        $settings = get_option('xyseo_pro_settings', array());
        
        $settings['enable_schema'] = isset($_POST['enable_schema']) && $_POST['enable_schema'] === '1';
        $settings['schema_organization'] = isset($_POST['schema_organization']) && $_POST['schema_organization'] === '1';
        $settings['schema_breadcrumb'] = isset($_POST['schema_breadcrumb']) && $_POST['schema_breadcrumb'] === '1';
        $settings['organization_logo'] = isset($_POST['organization_logo']) ? esc_url_raw($_POST['organization_logo']) : '';
        $settings['contact_email'] = isset($_POST['contact_email']) ? sanitize_email($_POST['contact_email']) : '';
        $settings['contact_phone'] = isset($_POST['contact_phone']) ? sanitize_text_field($_POST['contact_phone']) : '';
        
        // 社交媒体链接
        $social_fields = array('facebook', 'twitter', 'linkedin', 'youtube', 'instagram', 'weibo', 'wechat');
        foreach ($social_fields as $field) {
            $settings['social_' . $field] = isset($_POST['social_' . $field]) ? esc_url_raw($_POST['social_' . $field]) : '';
        }
        
        $result = update_option('xyseo_pro_settings', $settings);
        
        if ($result !== false) {
            wp_send_json_success(array('message' => __('结构化数据设置已保存', 'xyseo-pro')));
        } else {
            wp_send_json_error(array('message' => __('保存失败', 'xyseo-pro')));
        }
    }
}
