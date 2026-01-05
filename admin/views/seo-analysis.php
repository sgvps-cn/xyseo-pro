<?php
/**
 * SEO分析页面视图
 * 
 * @package XYSEO_Pro
 * @since 3.1.0
 */

defined('ABSPATH') || exit;

// 获取SEO分析器实例
$seo_analyzer = XYSEO_Pro_SEO_Analyzer::get_instance();
$site_health = $seo_analyzer->get_site_seo_health();
$grade = $site_health['score'] >= 80 ? 'excellent' : ($site_health['score'] >= 60 ? 'good' : ($site_health['score'] >= 40 ? 'average' : 'poor'));

// 获取文章列表用于分析
$paged = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
$per_page = 20;

$posts = get_posts(array(
    'post_type' => array('post', 'page'),
    'post_status' => 'publish',
    'posts_per_page' => $per_page,
    'paged' => $paged,
    'orderby' => 'date',
    'order' => 'DESC'
));

$total_posts = wp_count_posts('post')->publish + wp_count_posts('page')->publish;
$total_pages = ceil($total_posts / $per_page);
?>

<div class="wrap xyseo-pro-wrapper">
    <h1><?php _e('SEO分析', 'xyseo-pro'); ?></h1>

    <!-- 全站SEO健康度 -->
    <div class="xyseo-pro-card">
        <h2><?php _e('全站SEO健康度', 'xyseo-pro'); ?></h2>
        
        <div class="xyseo-health-overview">
            <div class="health-score-container">
                <div class="health-score-circle <?php echo esc_attr($grade); ?>">
                    <span class="score-value"><?php echo intval($site_health['score']); ?></span>
                    <span class="score-label"><?php _e('平均分', 'xyseo-pro'); ?></span>
                </div>
                <div class="health-stats">
                    <p><?php printf(__('已分析 %d 篇文章（共 %d 篇）', 'xyseo-pro'), $site_health['analyzed_posts'], $site_health['total_posts']); ?></p>
                </div>
            </div>
            
            <div class="health-distribution">
                <h4><?php _e('评分分布', 'xyseo-pro'); ?></h4>
                <div class="distribution-bars">
                    <div class="distribution-item">
                        <span class="label"><?php _e('优秀 (80+)', 'xyseo-pro'); ?></span>
                        <div class="bar-container">
                            <div class="bar excellent" style="width: <?php echo $site_health['analyzed_posts'] > 0 ? ($site_health['distribution']['excellent'] / $site_health['analyzed_posts'] * 100) : 0; ?>%"></div>
                        </div>
                        <span class="count"><?php echo $site_health['distribution']['excellent']; ?></span>
                    </div>
                    <div class="distribution-item">
                        <span class="label"><?php _e('良好 (60-79)', 'xyseo-pro'); ?></span>
                        <div class="bar-container">
                            <div class="bar good" style="width: <?php echo $site_health['analyzed_posts'] > 0 ? ($site_health['distribution']['good'] / $site_health['analyzed_posts'] * 100) : 0; ?>%"></div>
                        </div>
                        <span class="count"><?php echo $site_health['distribution']['good']; ?></span>
                    </div>
                    <div class="distribution-item">
                        <span class="label"><?php _e('一般 (40-59)', 'xyseo-pro'); ?></span>
                        <div class="bar-container">
                            <div class="bar average" style="width: <?php echo $site_health['analyzed_posts'] > 0 ? ($site_health['distribution']['average'] / $site_health['analyzed_posts'] * 100) : 0; ?>%"></div>
                        </div>
                        <span class="count"><?php echo $site_health['distribution']['average']; ?></span>
                    </div>
                    <div class="distribution-item">
                        <span class="label"><?php _e('较差 (<40)', 'xyseo-pro'); ?></span>
                        <div class="bar-container">
                            <div class="bar poor" style="width: <?php echo $site_health['analyzed_posts'] > 0 ? ($site_health['distribution']['poor'] / $site_health['analyzed_posts'] * 100) : 0; ?>%"></div>
                        </div>
                        <span class="count"><?php echo $site_health['distribution']['poor']; ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 文章SEO评分列表 -->
    <div class="xyseo-pro-card">
        <h2><?php _e('文章SEO评分', 'xyseo-pro'); ?></h2>
        
        <table class="xyseo-pro-table">
            <thead>
                <tr>
                    <th><?php _e('文章标题', 'xyseo-pro'); ?></th>
                    <th><?php _e('类型', 'xyseo-pro'); ?></th>
                    <th><?php _e('SEO评分', 'xyseo-pro'); ?></th>
                    <th><?php _e('主要问题', 'xyseo-pro'); ?></th>
                    <th><?php _e('发布日期', 'xyseo-pro'); ?></th>
                    <th><?php _e('操作', 'xyseo-pro'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($posts)): ?>
                    <?php foreach ($posts as $post): 
                        $analysis = $seo_analyzer->analyze_post($post->ID);
                        $score = $analysis['score'];
                        $post_grade = $score >= 80 ? 'excellent' : ($score >= 60 ? 'good' : ($score >= 40 ? 'average' : 'poor'));
                        
                        // 获取主要问题（状态为error或warning的项目）
                        $issues = array();
                        foreach ($analysis['items'] as $item) {
                            if ($item['status'] === 'error') {
                                $issues[] = $item['message'];
                            }
                        }
                        if (empty($issues)) {
                            foreach ($analysis['items'] as $item) {
                                if ($item['status'] === 'warning') {
                                    $issues[] = $item['message'];
                                }
                            }
                        }
                    ?>
                    <tr>
                        <td>
                            <a href="<?php echo get_permalink($post->ID); ?>" target="_blank">
                                <?php echo esc_html(mb_substr($post->post_title, 0, 40)); ?>
                                <?php echo mb_strlen($post->post_title) > 40 ? '...' : ''; ?>
                            </a>
                        </td>
                        <td>
                            <?php echo $post->post_type === 'post' ? __('文章', 'xyseo-pro') : __('页面', 'xyseo-pro'); ?>
                        </td>
                        <td>
                            <span class="xyseo-score-badge <?php echo esc_attr($post_grade); ?>">
                                <?php echo intval($score); ?>
                            </span>
                        </td>
                        <td>
                            <?php if (!empty($issues)): ?>
                                <span class="issue-text"><?php echo esc_html($issues[0]); ?></span>
                                <?php if (count($issues) > 1): ?>
                                    <span class="issue-more">+<?php echo count($issues) - 1; ?></span>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="no-issues"><?php _e('无问题', 'xyseo-pro'); ?></span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo get_the_date('Y-m-d', $post->ID); ?></td>
                        <td>
                            <a href="<?php echo get_edit_post_link($post->ID); ?>" class="xyseo-pro-btn xyseo-pro-btn-sm">
                                <?php _e('编辑', 'xyseo-pro'); ?>
                            </a>
                            <button type="button" class="xyseo-pro-btn xyseo-pro-btn-sm xyseo-pro-btn-secondary xyseo-view-details" data-post-id="<?php echo $post->ID; ?>">
                                <?php _e('详情', 'xyseo-pro'); ?>
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 40px;">
                            <?php _e('暂无已发布的文章', 'xyseo-pro'); ?>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
        
        <?php if ($total_pages > 1): ?>
        <div class="xyseo-pagination">
            <?php
            $base_url = admin_url('admin.php?page=xyseo-pro-seo-analysis');
            
            // 显示上一页
            if ($paged > 1): ?>
                <a href="<?php echo esc_url(add_query_arg('paged', $paged - 1, $base_url)); ?>">&laquo;</a>
            <?php endif;
            
            // 智能分页：最多显示7个页码
            $start = max(1, $paged - 3);
            $end = min($total_pages, $paged + 3);
            
            // 确保至少显示7个页码（如果有的话）
            if ($end - $start < 6) {
                if ($start == 1) {
                    $end = min($total_pages, 7);
                } else {
                    $start = max(1, $total_pages - 6);
                }
            }
            
            // 显示第一页
            if ($start > 1): ?>
                <a href="<?php echo esc_url(add_query_arg('paged', 1, $base_url)); ?>">1</a>
                <?php if ($start > 2): ?>
                    <span class="page-numbers dots">...</span>
                <?php endif;
            endif;
            
            // 显示中间页码
            for ($i = $start; $i <= $end; $i++): ?>
                <a href="<?php echo esc_url(add_query_arg('paged', $i, $base_url)); ?>" 
                   class="<?php echo $paged === $i ? 'active' : ''; ?>">
                    <?php echo $i; ?>
                </a>
            <?php endfor;
            
            // 显示最后一页
            if ($end < $total_pages): ?>
                <?php if ($end < $total_pages - 1): ?>
                    <span class="page-numbers dots">...</span>
                <?php endif; ?>
                <a href="<?php echo esc_url(add_query_arg('paged', $total_pages, $base_url)); ?>"><?php echo $total_pages; ?></a>
            <?php endif;
            
            // 显示下一页
            if ($paged < $total_pages): ?>
                <a href="<?php echo esc_url(add_query_arg('paged', $paged + 1, $base_url)); ?>">&raquo;</a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- SEO详情弹窗 -->
<div id="xyseo-detail-modal" class="xyseo-modal" style="display: none;">
    <div class="xyseo-modal-content">
        <div class="xyseo-modal-header">
            <h3><?php _e('SEO分析详情', 'xyseo-pro'); ?></h3>
            <button type="button" class="xyseo-modal-close">&times;</button>
        </div>
        <div class="xyseo-modal-body">
            <div class="loading"><?php _e('加载中...', 'xyseo-pro'); ?></div>
        </div>
    </div>
</div>

<style>
/* 健康度概览 */
.xyseo-health-overview {
    display: grid;
    grid-template-columns: 300px 1fr;
    gap: 30px;
    padding: 20px 0;
}

.health-score-container {
    text-align: center;
}

.health-score-circle {
    width: 150px;
    height: 150px;
    border-radius: 50%;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    margin: 0 auto 15px;
    color: #fff;
}

.health-score-circle.excellent { background: linear-gradient(135deg, #28a745, #20c997); }
.health-score-circle.good { background: linear-gradient(135deg, #17a2b8, #6f42c1); }
.health-score-circle.average { background: linear-gradient(135deg, #ffc107, #fd7e14); }
.health-score-circle.poor { background: linear-gradient(135deg, #dc3545, #e83e8c); }

.health-score-circle .score-value {
    font-size: 48px;
    font-weight: bold;
    line-height: 1;
}

.health-score-circle .score-label {
    font-size: 14px;
    margin-top: 5px;
    opacity: 0.9;
}

.health-stats {
    color: #666;
    font-size: 14px;
}

/* 分布图 */
.health-distribution h4 {
    margin: 0 0 15px;
    font-size: 16px;
}

.distribution-item {
    display: flex;
    align-items: center;
    margin-bottom: 12px;
}

.distribution-item .label {
    width: 120px;
    font-size: 13px;
    color: #666;
}

.distribution-item .bar-container {
    flex: 1;
    height: 20px;
    background: #f0f0f0;
    border-radius: 10px;
    overflow: hidden;
    margin: 0 15px;
}

.distribution-item .bar {
    height: 100%;
    border-radius: 10px;
    transition: width 0.3s ease;
}

.distribution-item .bar.excellent { background: linear-gradient(90deg, #28a745, #20c997); }
.distribution-item .bar.good { background: linear-gradient(90deg, #17a2b8, #6f42c1); }
.distribution-item .bar.average { background: linear-gradient(90deg, #ffc107, #fd7e14); }
.distribution-item .bar.poor { background: linear-gradient(90deg, #dc3545, #e83e8c); }

.distribution-item .count {
    width: 40px;
    text-align: right;
    font-weight: 600;
    color: #333;
}

/* 评分徽章 */
.xyseo-score-badge {
    display: inline-block;
    padding: 4px 12px;
    border-radius: 20px;
    font-weight: 600;
    font-size: 13px;
    color: #fff;
}

.xyseo-score-badge.excellent { background: #28a745; }
.xyseo-score-badge.good { background: #17a2b8; }
.xyseo-score-badge.average { background: #ffc107; color: #333; }
.xyseo-score-badge.poor { background: #dc3545; }

/* 问题显示 */
.issue-text {
    color: #856404;
    font-size: 12px;
}

.issue-more {
    background: #ffc107;
    color: #333;
    padding: 2px 6px;
    border-radius: 10px;
    font-size: 11px;
    margin-left: 5px;
}

.no-issues {
    color: #28a745;
    font-size: 12px;
}

/* 分页和弹窗样式已在全局 admin.css 中定义 */
.xyseo-modal-body .loading {
    text-align: center;
    padding: 40px;
    color: #666;
}

/* 响应式 */
@media (max-width: 768px) {
    .xyseo-health-overview {
        grid-template-columns: 1fr;
    }
}
</style>

<script>
jQuery(document).ready(function($) {
    // 查看详情
    $('.xyseo-view-details').on('click', function() {
        var postId = $(this).data('post-id');
        var modal = $('#xyseo-detail-modal');
        var modalBody = modal.find('.xyseo-modal-body');
        
        modal.show();
        modalBody.html('<div class="loading"><?php echo esc_js(__('加载中...', 'xyseo-pro')); ?></div>');
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'xyseo_pro_analyze_post',
                nonce: xyseo_pro_admin.nonce,
                post_id: postId
            },
            success: function(response) {
                if (response.success) {
                    var data = response.data;
                    var html = '<div class="xyseo-detail-content">';
                    
                    // 评分
                    var grade = data.score >= 80 ? 'excellent' : (data.score >= 60 ? 'good' : (data.score >= 40 ? 'average' : 'poor'));
                    html += '<div class="detail-score">';
                    html += '<span class="xyseo-score-badge ' + grade + '" style="font-size: 24px; padding: 10px 25px;">' + data.score + '</span>';
                    html += '</div>';
                    
                    // 检测项目
                    html += '<div class="detail-items" style="margin: 20px 0;">';
                    data.items.forEach(function(item) {
                        var icon = item.status === 'good' ? '✓' : (item.status === 'warning' ? '⚠' : '✗');
                        var color = item.status === 'good' ? '#28a745' : (item.status === 'warning' ? '#ffc107' : '#dc3545');
                        html += '<div style="display: flex; align-items: center; padding: 8px 0; border-bottom: 1px solid #eee;">';
                        html += '<span style="color: ' + color + '; margin-right: 10px; font-size: 16px;">' + icon + '</span>';
                        html += '<span>' + item.message + '</span>';
                        html += '</div>';
                    });
                    html += '</div>';
                    
                    // 建议
                    html += '<div class="detail-suggestions" style="background: #f8f9fa; padding: 15px; border-radius: 6px;">';
                    html += '<h4 style="margin: 0 0 10px;"><?php echo esc_js(__('改进建议', 'xyseo-pro')); ?></h4>';
                    html += '<ul style="margin: 0; padding-left: 20px;">';
                    data.suggestions.forEach(function(suggestion) {
                        html += '<li style="margin-bottom: 5px; color: #666;">' + suggestion + '</li>';
                    });
                    html += '</ul>';
                    html += '</div>';
                    
                    html += '</div>';
                    modalBody.html(html);
                } else {
                    modalBody.html('<div class="error">' + response.data.message + '</div>');
                }
            },
            error: function() {
                modalBody.html('<div class="error"><?php echo esc_js(__('加载失败', 'xyseo-pro')); ?></div>');
            }
        });
    });
    
    // 关闭弹窗
    $('.xyseo-modal-close').on('click', function() {
        $(this).closest('.xyseo-modal').hide();
    });
    
    $(document).on('click', '.xyseo-modal', function(e) {
        if (e.target === this) {
            $(this).hide();
        }
    });
});
</script>
