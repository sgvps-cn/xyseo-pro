<?php
defined('ABSPATH') || exit;

class XYSEO_Pro_SEO_Analyzer {
    
    private static $instance = null;
    
    private $weights = array(
        'title_length' => 15,
        'description_length' => 15,
        'keyword_density' => 10,
        'image_alt' => 10,
        'internal_links' => 10,
        'external_links' => 5,
        'heading_structure' => 15,
        'url_friendly' => 10,
        'content_length' => 10
    );
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function initialize() {
        // 在文章编辑页面添加SEO评分面板
        add_action('add_meta_boxes', array($this, 'add_seo_score_metabox'));
        
        // AJAX处理
        add_action('wp_ajax_xyseo_pro_analyze_post', array($this, 'ajax_analyze_post'));
        add_action('wp_ajax_xyseo_pro_get_site_seo_health', array($this, 'ajax_get_site_seo_health'));
    }
    
    public function add_seo_score_metabox() {
        $post_types = array('post', 'page');
        
        foreach ($post_types as $post_type) {
            add_meta_box(
                'xyseo_pro_seo_score',
                __('SEO评分分析', 'xyseo-pro'),
                array($this, 'render_seo_score_metabox'),
                $post_type,
                'side',
                'high'
            );
        }
    }
    
    public function render_seo_score_metabox($post) {
        $analysis = $this->analyze_post($post->ID);
        $score = $analysis['score'];
        $grade = $this->get_grade($score);
        
        ?>
        <div class="xyseo-seo-analyzer">
            <div class="xyseo-score-circle <?php echo esc_attr($grade['class']); ?>">
                <span class="score-value"><?php echo intval($score); ?></span>
                <span class="score-label"><?php echo esc_html($grade['label']); ?></span>
            </div>
            
            <div class="xyseo-analysis-items">
                <?php foreach ($analysis['items'] as $item): ?>
                <div class="analysis-item <?php echo esc_attr($item['status']); ?>">
                    <span class="item-icon">
                        <?php if ($item['status'] === 'good'): ?>
                            ✓
                        <?php elseif ($item['status'] === 'warning'): ?>
                            ⚠
                        <?php else: ?>
                            ✗
                        <?php endif; ?>
                    </span>
                    <span class="item-text"><?php echo esc_html($item['message']); ?></span>
                </div>
                <?php endforeach; ?>
            </div>
            
            <div class="xyseo-suggestions">
                <h4><?php _e('改进建议', 'xyseo-pro'); ?></h4>
                <ul>
                    <?php foreach ($analysis['suggestions'] as $suggestion): ?>
                    <li><?php echo esc_html($suggestion); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            
            <button type="button" class="button xyseo-refresh-analysis" data-post-id="<?php echo $post->ID; ?>">
                <?php _e('重新分析', 'xyseo-pro'); ?>
            </button>
        </div>
        
        <style>
            .xyseo-seo-analyzer { padding: 10px 0; }
            .xyseo-score-circle {
                width: 80px;
                height: 80px;
                border-radius: 50%;
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                margin: 0 auto 15px;
                color: #fff;
            }
            .xyseo-score-circle.excellent { background: linear-gradient(135deg, #28a745, #20c997); }
            .xyseo-score-circle.good { background: linear-gradient(135deg, #17a2b8, #6f42c1); }
            .xyseo-score-circle.average { background: linear-gradient(135deg, #ffc107, #fd7e14); }
            .xyseo-score-circle.poor { background: linear-gradient(135deg, #dc3545, #e83e8c); }
            .score-value { font-size: 24px; font-weight: bold; line-height: 1; }
            .score-label { font-size: 11px; margin-top: 2px; }
            .xyseo-analysis-items { margin: 15px 0; }
            .analysis-item {
                display: flex;
                align-items: flex-start;
                padding: 6px 0;
                font-size: 12px;
                border-bottom: 1px solid #eee;
            }
            .analysis-item:last-child { border-bottom: none; }
            .item-icon {
                width: 18px;
                height: 18px;
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                margin-right: 8px;
                font-size: 10px;
                flex-shrink: 0;
            }
            .analysis-item.good .item-icon { background: #d4edda; color: #28a745; }
            .analysis-item.warning .item-icon { background: #fff3cd; color: #856404; }
            .analysis-item.error .item-icon { background: #f8d7da; color: #dc3545; }
            .item-text { flex: 1; line-height: 1.4; }
            .xyseo-suggestions { background: #f8f9fa; padding: 10px; border-radius: 4px; margin: 10px 0; }
            .xyseo-suggestions h4 { margin: 0 0 8px; font-size: 12px; }
            .xyseo-suggestions ul { margin: 0; padding-left: 18px; font-size: 11px; }
            .xyseo-suggestions li { margin-bottom: 4px; color: #666; }
            .xyseo-refresh-analysis { width: 100%; margin-top: 10px; }
        </style>
        <?php
    }
    
    public function analyze_post($post_id) {
        $post = get_post($post_id);
        
        if (!$post) {
            return array(
                'score' => 0,
                'items' => array(),
                'suggestions' => array(__('文章不存在', 'xyseo-pro'))
            );
        }
        
        $items = array();
        $suggestions = array();
        $total_score = 0;
        
        // 获取文章数据
        $title = $post->post_title;
        $content = $post->post_content;
        $excerpt = $post->post_excerpt;
        $permalink = get_permalink($post_id);
        
        // 获取焦点关键词（如果有设置）
        $focus_keyword = get_post_meta($post_id, '_xyseo_focus_keyword', true);
        
        // 1. 标题长度检测 (30-60字符最佳)
        $title_result = $this->check_title_length($title);
        $items[] = $title_result['item'];
        $total_score += $title_result['score'];
        if (!empty($title_result['suggestion'])) {
            $suggestions[] = $title_result['suggestion'];
        }
        
        // 2. 描述长度检测 (120-160字符最佳)
        $desc_result = $this->check_description_length($excerpt, $content);
        $items[] = $desc_result['item'];
        $total_score += $desc_result['score'];
        if (!empty($desc_result['suggestion'])) {
            $suggestions[] = $desc_result['suggestion'];
        }
        
        // 3. 关键词密度检测 (1%-3%最佳)
        if (!empty($focus_keyword)) {
            $keyword_result = $this->check_keyword_density($content, $focus_keyword);
            $items[] = $keyword_result['item'];
            $total_score += $keyword_result['score'];
            if (!empty($keyword_result['suggestion'])) {
                $suggestions[] = $keyword_result['suggestion'];
            }
        } else {
            $items[] = array(
                'status' => 'warning',
                'message' => __('未设置焦点关键词', 'xyseo-pro')
            );
            $suggestions[] = __('建议设置焦点关键词以优化SEO', 'xyseo-pro');
        }
        
        // 4. 图片Alt标签检测
        $image_result = $this->check_image_alt($content);
        $items[] = $image_result['item'];
        $total_score += $image_result['score'];
        if (!empty($image_result['suggestion'])) {
            $suggestions[] = $image_result['suggestion'];
        }
        
        // 5. 内链数量检测
        $internal_result = $this->check_internal_links($content);
        $items[] = $internal_result['item'];
        $total_score += $internal_result['score'];
        if (!empty($internal_result['suggestion'])) {
            $suggestions[] = $internal_result['suggestion'];
        }
        
        // 6. 外链数量检测
        $external_result = $this->check_external_links($content);
        $items[] = $external_result['item'];
        $total_score += $external_result['score'];
        if (!empty($external_result['suggestion'])) {
            $suggestions[] = $external_result['suggestion'];
        }
        
        // 7. 标题结构检测 (H1/H2)
        $heading_result = $this->check_heading_structure($content);
        $items[] = $heading_result['item'];
        $total_score += $heading_result['score'];
        if (!empty($heading_result['suggestion'])) {
            $suggestions[] = $heading_result['suggestion'];
        }
        
        // 8. URL友好度检测
        $url_result = $this->check_url_friendly($permalink);
        $items[] = $url_result['item'];
        $total_score += $url_result['score'];
        if (!empty($url_result['suggestion'])) {
            $suggestions[] = $url_result['suggestion'];
        }
        
        // 9. 内容长度检测
        $length_result = $this->check_content_length($content);
        $items[] = $length_result['item'];
        $total_score += $length_result['score'];
        if (!empty($length_result['suggestion'])) {
            $suggestions[] = $length_result['suggestion'];
        }
        
        // 如果没有建议，添加鼓励信息
        if (empty($suggestions)) {
            $suggestions[] = __('太棒了！您的文章SEO优化得很好', 'xyseo-pro');
        }
        
        return array(
            'score' => min(100, $total_score),
            'items' => $items,
            'suggestions' => $suggestions
        );
    }

    
    private function check_title_length($title) {
        $length = mb_strlen($title);
        $weight = $this->weights['title_length'];
        
        if ($length >= 30 && $length <= 60) {
            return array(
                'score' => $weight,
                'item' => array(
                    'status' => 'good',
                    'message' => sprintf(__('标题长度适中 (%d字符)', 'xyseo-pro'), $length)
                ),
                'suggestion' => ''
            );
        } elseif ($length < 30) {
            return array(
                'score' => $weight * 0.5,
                'item' => array(
                    'status' => 'warning',
                    'message' => sprintf(__('标题过短 (%d字符)', 'xyseo-pro'), $length)
                ),
                'suggestion' => __('建议标题长度在30-60字符之间', 'xyseo-pro')
            );
        } else {
            return array(
                'score' => $weight * 0.3,
                'item' => array(
                    'status' => 'error',
                    'message' => sprintf(__('标题过长 (%d字符)', 'xyseo-pro'), $length)
                ),
                'suggestion' => __('标题过长可能被搜索引擎截断，建议控制在60字符以内', 'xyseo-pro')
            );
        }
    }
    
    private function check_description_length($excerpt, $content) {
        // 优先使用摘要，否则从内容提取
        $description = !empty($excerpt) ? $excerpt : wp_trim_words(strip_tags($content), 30, '');
        $length = mb_strlen($description);
        $weight = $this->weights['description_length'];
        
        if ($length >= 120 && $length <= 160) {
            return array(
                'score' => $weight,
                'item' => array(
                    'status' => 'good',
                    'message' => sprintf(__('描述长度适中 (%d字符)', 'xyseo-pro'), $length)
                ),
                'suggestion' => ''
            );
        } elseif ($length < 120) {
            return array(
                'score' => $weight * 0.5,
                'item' => array(
                    'status' => 'warning',
                    'message' => sprintf(__('描述过短 (%d字符)', 'xyseo-pro'), $length)
                ),
                'suggestion' => __('建议描述长度在120-160字符之间', 'xyseo-pro')
            );
        } else {
            return array(
                'score' => $weight * 0.6,
                'item' => array(
                    'status' => 'warning',
                    'message' => sprintf(__('描述过长 (%d字符)', 'xyseo-pro'), $length)
                ),
                'suggestion' => __('描述过长可能被搜索引擎截断', 'xyseo-pro')
            );
        }
    }
    
    private function check_keyword_density($content, $keyword) {
        $content_text = strip_tags($content);
        $content_length = mb_strlen($content_text);
        $keyword_length = mb_strlen($keyword);
        
        if ($content_length === 0 || $keyword_length === 0) {
            return array(
                'score' => 0,
                'item' => array(
                    'status' => 'error',
                    'message' => __('无法计算关键词密度', 'xyseo-pro')
                ),
                'suggestion' => __('请确保文章有内容且设置了焦点关键词', 'xyseo-pro')
            );
        }
        
        // 计算关键词出现次数
        $keyword_count = mb_substr_count(mb_strtolower($content_text), mb_strtolower($keyword));
        $density = ($keyword_count * $keyword_length / $content_length) * 100;
        $weight = $this->weights['keyword_density'];
        
        if ($density >= 1 && $density <= 3) {
            return array(
                'score' => $weight,
                'item' => array(
                    'status' => 'good',
                    'message' => sprintf(__('关键词密度适中 (%.1f%%)', 'xyseo-pro'), $density)
                ),
                'suggestion' => ''
            );
        } elseif ($density < 1) {
            return array(
                'score' => $weight * 0.5,
                'item' => array(
                    'status' => 'warning',
                    'message' => sprintf(__('关键词密度过低 (%.1f%%)', 'xyseo-pro'), $density)
                ),
                'suggestion' => __('建议适当增加关键词出现频率，密度保持在1%-3%', 'xyseo-pro')
            );
        } else {
            return array(
                'score' => $weight * 0.3,
                'item' => array(
                    'status' => 'error',
                    'message' => sprintf(__('关键词密度过高 (%.1f%%)', 'xyseo-pro'), $density)
                ),
                'suggestion' => __('关键词堆砌可能被搜索引擎惩罚，建议降低密度', 'xyseo-pro')
            );
        }
    }
    
    private function check_image_alt($content) {
        $weight = $this->weights['image_alt'];
        
        // 匹配所有图片
        preg_match_all('/<img[^>]+>/i', $content, $images);
        $total_images = count($images[0]);
        
        if ($total_images === 0) {
            return array(
                'score' => $weight * 0.7,
                'item' => array(
                    'status' => 'warning',
                    'message' => __('文章没有图片', 'xyseo-pro')
                ),
                'suggestion' => __('建议添加相关图片提升用户体验', 'xyseo-pro')
            );
        }
        
        // 检查有Alt的图片数量
        $images_with_alt = 0;
        foreach ($images[0] as $img) {
            if (preg_match('/alt\s*=\s*["\'][^"\']+["\']/i', $img)) {
                $images_with_alt++;
            }
        }
        
        $ratio = $images_with_alt / $total_images;
        
        if ($ratio >= 1) {
            return array(
                'score' => $weight,
                'item' => array(
                    'status' => 'good',
                    'message' => sprintf(__('所有图片都有Alt标签 (%d/%d)', 'xyseo-pro'), $images_with_alt, $total_images)
                ),
                'suggestion' => ''
            );
        } elseif ($ratio >= 0.5) {
            return array(
                'score' => $weight * 0.6,
                'item' => array(
                    'status' => 'warning',
                    'message' => sprintf(__('部分图片缺少Alt标签 (%d/%d)', 'xyseo-pro'), $images_with_alt, $total_images)
                ),
                'suggestion' => __('建议为所有图片添加描述性Alt标签', 'xyseo-pro')
            );
        } else {
            return array(
                'score' => $weight * 0.3,
                'item' => array(
                    'status' => 'error',
                    'message' => sprintf(__('大部分图片缺少Alt标签 (%d/%d)', 'xyseo-pro'), $images_with_alt, $total_images)
                ),
                'suggestion' => __('图片Alt标签对SEO很重要，请为所有图片添加', 'xyseo-pro')
            );
        }
    }
    
    private function check_internal_links($content) {
        $weight = $this->weights['internal_links'];
        $site_url = home_url();
        
        // 匹配所有链接
        preg_match_all('/<a[^>]+href\s*=\s*["\']([^"\']+)["\'][^>]*>/i', $content, $links);
        
        $internal_count = 0;
        foreach ($links[1] as $link) {
            if (strpos($link, $site_url) !== false || strpos($link, '/') === 0) {
                $internal_count++;
            }
        }
        
        if ($internal_count >= 3) {
            return array(
                'score' => $weight,
                'item' => array(
                    'status' => 'good',
                    'message' => sprintf(__('内链数量充足 (%d个)', 'xyseo-pro'), $internal_count)
                ),
                'suggestion' => ''
            );
        } elseif ($internal_count >= 1) {
            return array(
                'score' => $weight * 0.6,
                'item' => array(
                    'status' => 'warning',
                    'message' => sprintf(__('内链数量较少 (%d个)', 'xyseo-pro'), $internal_count)
                ),
                'suggestion' => __('建议添加更多内链，有助于提升页面权重', 'xyseo-pro')
            );
        } else {
            return array(
                'score' => $weight * 0.2,
                'item' => array(
                    'status' => 'error',
                    'message' => __('没有内链', 'xyseo-pro')
                ),
                'suggestion' => __('添加内链可以提升网站整体SEO效果', 'xyseo-pro')
            );
        }
    }
    
    private function check_external_links($content) {
        $weight = $this->weights['external_links'];
        $site_url = home_url();
        
        // 匹配所有链接
        preg_match_all('/<a[^>]+href\s*=\s*["\']([^"\']+)["\'][^>]*>/i', $content, $links);
        
        $external_count = 0;
        foreach ($links[1] as $link) {
            if (strpos($link, 'http') === 0 && strpos($link, $site_url) === false) {
                $external_count++;
            }
        }
        
        if ($external_count >= 1 && $external_count <= 5) {
            return array(
                'score' => $weight,
                'item' => array(
                    'status' => 'good',
                    'message' => sprintf(__('外链数量适中 (%d个)', 'xyseo-pro'), $external_count)
                ),
                'suggestion' => ''
            );
        } elseif ($external_count === 0) {
            return array(
                'score' => $weight * 0.7,
                'item' => array(
                    'status' => 'warning',
                    'message' => __('没有外链', 'xyseo-pro')
                ),
                'suggestion' => __('适当添加权威外链可以提升内容可信度', 'xyseo-pro')
            );
        } else {
            return array(
                'score' => $weight * 0.5,
                'item' => array(
                    'status' => 'warning',
                    'message' => sprintf(__('外链过多 (%d个)', 'xyseo-pro'), $external_count)
                ),
                'suggestion' => __('外链过多可能分散页面权重', 'xyseo-pro')
            );
        }
    }

    
    private function check_heading_structure($content) {
        $weight = $this->weights['heading_structure'];
        
        // 检测H1标签
        preg_match_all('/<h1[^>]*>/i', $content, $h1_tags);
        $h1_count = count($h1_tags[0]);
        
        // 检测H2标签
        preg_match_all('/<h2[^>]*>/i', $content, $h2_tags);
        $h2_count = count($h2_tags[0]);
        
        // 检测H3标签
        preg_match_all('/<h3[^>]*>/i', $content, $h3_tags);
        $h3_count = count($h3_tags[0]);
        
        $total_headings = $h1_count + $h2_count + $h3_count;
        
        // H1应该只有一个（通常是文章标题），内容中不应该有H1
        if ($h1_count > 0) {
            return array(
                'score' => $weight * 0.5,
                'item' => array(
                    'status' => 'warning',
                    'message' => sprintf(__('内容中有H1标签 (%d个)', 'xyseo-pro'), $h1_count)
                ),
                'suggestion' => __('H1标签应该只用于页面标题，内容中建议使用H2-H6', 'xyseo-pro')
            );
        }
        
        if ($h2_count >= 2 && $h3_count >= 0) {
            return array(
                'score' => $weight,
                'item' => array(
                    'status' => 'good',
                    'message' => sprintf(__('标题结构良好 (H2:%d, H3:%d)', 'xyseo-pro'), $h2_count, $h3_count)
                ),
                'suggestion' => ''
            );
        } elseif ($h2_count >= 1) {
            return array(
                'score' => $weight * 0.7,
                'item' => array(
                    'status' => 'warning',
                    'message' => sprintf(__('标题结构一般 (H2:%d)', 'xyseo-pro'), $h2_count)
                ),
                'suggestion' => __('建议使用更多H2/H3标签组织内容结构', 'xyseo-pro')
            );
        } else {
            return array(
                'score' => $weight * 0.3,
                'item' => array(
                    'status' => 'error',
                    'message' => __('缺少标题结构', 'xyseo-pro')
                ),
                'suggestion' => __('使用H2/H3标签可以帮助搜索引擎理解内容结构', 'xyseo-pro')
            );
        }
    }
    
    private function check_url_friendly($permalink) {
        $weight = $this->weights['url_friendly'];
        
        // 解析URL
        $path = wp_parse_url($permalink, PHP_URL_PATH);
        
        if (empty($path)) {
            return array(
                'score' => $weight * 0.5,
                'item' => array(
                    'status' => 'warning',
                    'message' => __('无法解析URL', 'xyseo-pro')
                ),
                'suggestion' => ''
            );
        }
        
        $issues = array();
        
        // 检查URL长度
        if (strlen($path) > 75) {
            $issues[] = 'too_long';
        }
        
        // 检查是否包含中文（URL编码后会很长）
        if (preg_match('/[\x{4e00}-\x{9fa5}]/u', urldecode($path))) {
            $issues[] = 'chinese';
        }
        
        // 检查是否包含特殊字符
        if (preg_match('/[^a-zA-Z0-9\-\_\/\.]/', $path)) {
            $issues[] = 'special_chars';
        }
        
        // 检查是否使用数字ID
        if (preg_match('/\/\d+\/?$/', $path) || preg_match('/\?p=\d+/', $permalink)) {
            $issues[] = 'numeric_id';
        }
        
        if (empty($issues)) {
            return array(
                'score' => $weight,
                'item' => array(
                    'status' => 'good',
                    'message' => __('URL结构友好', 'xyseo-pro')
                ),
                'suggestion' => ''
            );
        } elseif (count($issues) === 1) {
            $message = __('URL结构一般', 'xyseo-pro');
            $suggestion = '';
            
            if (in_array('too_long', $issues)) {
                $suggestion = __('URL过长，建议缩短', 'xyseo-pro');
            } elseif (in_array('chinese', $issues)) {
                $suggestion = __('URL包含中文，建议使用英文或拼音', 'xyseo-pro');
            } elseif (in_array('numeric_id', $issues)) {
                $suggestion = __('URL使用数字ID，建议使用文章别名', 'xyseo-pro');
            }
            
            return array(
                'score' => $weight * 0.6,
                'item' => array(
                    'status' => 'warning',
                    'message' => $message
                ),
                'suggestion' => $suggestion
            );
        } else {
            return array(
                'score' => $weight * 0.3,
                'item' => array(
                    'status' => 'error',
                    'message' => __('URL结构不友好', 'xyseo-pro')
                ),
                'suggestion' => __('建议使用简短、描述性的英文URL', 'xyseo-pro')
            );
        }
    }
    
    private function check_content_length($content) {
        $weight = $this->weights['content_length'];
        $text = strip_tags($content);
        $word_count = mb_strlen($text);
        
        if ($word_count >= 1000) {
            return array(
                'score' => $weight,
                'item' => array(
                    'status' => 'good',
                    'message' => sprintf(__('内容长度充足 (%d字)', 'xyseo-pro'), $word_count)
                ),
                'suggestion' => ''
            );
        } elseif ($word_count >= 500) {
            return array(
                'score' => $weight * 0.7,
                'item' => array(
                    'status' => 'warning',
                    'message' => sprintf(__('内容长度一般 (%d字)', 'xyseo-pro'), $word_count)
                ),
                'suggestion' => __('建议内容至少1000字以上，更有利于SEO', 'xyseo-pro')
            );
        } elseif ($word_count >= 300) {
            return array(
                'score' => $weight * 0.5,
                'item' => array(
                    'status' => 'warning',
                    'message' => sprintf(__('内容较短 (%d字)', 'xyseo-pro'), $word_count)
                ),
                'suggestion' => __('内容过短可能影响搜索排名', 'xyseo-pro')
            );
        } else {
            return array(
                'score' => $weight * 0.2,
                'item' => array(
                    'status' => 'error',
                    'message' => sprintf(__('内容过短 (%d字)', 'xyseo-pro'), $word_count)
                ),
                'suggestion' => __('内容太短，建议丰富文章内容', 'xyseo-pro')
            );
        }
    }
    
    private function get_grade($score) {
        if ($score >= 80) {
            return array(
                'label' => __('优秀', 'xyseo-pro'),
                'class' => 'excellent'
            );
        } elseif ($score >= 60) {
            return array(
                'label' => __('良好', 'xyseo-pro'),
                'class' => 'good'
            );
        } elseif ($score >= 40) {
            return array(
                'label' => __('一般', 'xyseo-pro'),
                'class' => 'average'
            );
        } else {
            return array(
                'label' => __('较差', 'xyseo-pro'),
                'class' => 'poor'
            );
        }
    }
    
    public function ajax_analyze_post() {
        check_ajax_referer('xyseo_pro_nonce', 'nonce');
        
        if (!current_user_can('edit_posts')) {
            wp_send_json_error(array('message' => __('权限不足', 'xyseo-pro')));
        }
        
        $post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;
        
        if (!$post_id) {
            wp_send_json_error(array('message' => __('无效的文章ID', 'xyseo-pro')));
        }
        
        $analysis = $this->analyze_post($post_id);
        
        wp_send_json_success($analysis);
    }
    
    public function get_site_seo_health() {
        global $wpdb;
        
        // 获取最近发布的文章
        $posts = get_posts(array(
            'post_type' => array('post', 'page'),
            'post_status' => 'publish',
            'posts_per_page' => 50,
            'orderby' => 'date',
            'order' => 'DESC'
        ));
        
        if (empty($posts)) {
            return array(
                'score' => 0,
                'total_posts' => 0,
                'analyzed_posts' => 0,
                'distribution' => array(
                    'excellent' => 0,
                    'good' => 0,
                    'average' => 0,
                    'poor' => 0
                )
            );
        }
        
        $total_score = 0;
        $distribution = array(
            'excellent' => 0,
            'good' => 0,
            'average' => 0,
            'poor' => 0
        );
        
        foreach ($posts as $post) {
            $analysis = $this->analyze_post($post->ID);
            $score = $analysis['score'];
            $total_score += $score;
            
            if ($score >= 80) {
                $distribution['excellent']++;
            } elseif ($score >= 60) {
                $distribution['good']++;
            } elseif ($score >= 40) {
                $distribution['average']++;
            } else {
                $distribution['poor']++;
            }
        }
        
        $avg_score = count($posts) > 0 ? round($total_score / count($posts)) : 0;
        
        return array(
            'score' => $avg_score,
            'total_posts' => wp_count_posts('post')->publish + wp_count_posts('page')->publish,
            'analyzed_posts' => count($posts),
            'distribution' => $distribution
        );
    }
    
    /**
     * AJAX: 获取全站SEO健康度
     */
    public function ajax_get_site_seo_health() {
        check_ajax_referer('xyseo_pro_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('权限不足', 'xyseo-pro')));
        }
        
        $health = $this->get_site_seo_health();
        
        wp_send_json_success($health);
    }
}
