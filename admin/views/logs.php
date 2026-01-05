<?php
/**
 * 推送日志视图
 */

defined('ABSPATH') || exit;

// 获取设置
$settings = XYSEO_Pro_Common::get_option();
?>

<div class="wrap xyseo-pro-wrapper">
    <h1><?php _e('星耀云SEO - 推送记录', 'xyseo-pro'); ?></h1>

    <div class="xyseo-pro-notice xyseo-pro-notice-info">
        <?php _e('查看所有搜索引擎推送的历史记录。', 'xyseo-pro'); ?>
    </div>

    <!-- 筛选器 -->
    <div class="xyseo-pro-card">
        <h2><?php _e('筛选', 'xyseo-pro'); ?></h2>
        <form method="get" action="">
            <input type="hidden" name="page" value="xyseo-pro-logs" />

            <table class="form-table">
                <tr>
                    <th><?php _e('搜索引擎', 'xyseo-pro'); ?></th>
                    <td>
                        <select name="engine" class="xyseo-pro-form-input">
                            <option value=""><?php _e('全部', 'xyseo-pro'); ?></option>
                            <option value="baidu" <?php selected($engine_filter ?? '', 'baidu'); ?>><?php _e('百度', 'xyseo-pro'); ?></option>
                            <option value="google" <?php selected($engine_filter ?? '', 'google'); ?>>Google</option>
                            <option value="bing" <?php selected($engine_filter ?? '', 'bing'); ?>>Bing</option>
                        </select>
                    </td>
                </tr>
            </table>

            <p class="submit">
                <input type="submit" 
                       class="button button-primary xyseo-pro-btn xyseo-pro-btn-primary" 
                       value="<?php esc_attr_e('筛选', 'xyseo-pro'); ?>" />
                <a href="<?php echo admin_url('admin.php?page=xyseo-pro-logs'); ?>" class="button">
                    <?php _e('重置', 'xyseo-pro'); ?>
                </a>
            </p>
        </form>
    </div>

    <!-- 日志列表 -->
    <div class="xyseo-pro-card">
        <h2><?php _e('推送记录', 'xyseo-pro'); ?></h2>

        <?php if (empty($logs)): ?>
            <p class="description"><?php _e('暂无推送记录。', 'xyseo-pro'); ?></p>
        <?php else: ?>
            <table class="xyseo-pro-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th><?php _e('搜索引擎', 'xyseo-pro'); ?></th>
                        <th><?php _e('推送URL', 'xyseo-pro'); ?></th>
                        <th><?php _e('状态', 'xyseo-pro'); ?></th>
                        <th><?php _e('响应信息', 'xyseo-pro'); ?></th>
                        <th><?php _e('时间', 'xyseo-pro'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $log): ?>
                        <tr>
                            <td>#<?php echo intval($log['log_id']); ?></td>
                            <td>
                                <?php 
                                $engine_labels = array(
                                    'baidu' => '百度',
                                    'google' => 'Google',
                                    'bing' => 'Bing'
                                );
                                $engine_name = isset($engine_labels[$log['engine_name']]) ? $engine_labels[$log['engine_name']] : esc_html($log['engine_name']);
                                ?>
                                <span class="xyseo-pro-badge xyseo-pro-badge-info"><?php echo $engine_name; ?></span>
                            </td>
                            <td>
                                <a href="<?php echo esc_url($log['page_url']); ?>" target="_blank" title="<?php echo esc_attr($log['page_url']); ?>">
                                    <?php echo esc_html(XYSEO_Pro_Common::truncate_string($log['page_url'], 50)); ?>
                                </a>
                            </td>
                            <td>
                                <?php if ($log['push_status'] == 1): ?>
                                    <span class="xyseo-pro-badge xyseo-pro-badge-success"><?php _e('成功', 'xyseo-pro'); ?></span>
                                <?php else: ?>
                                    <span class="xyseo-pro-badge xyseo-pro-badge-danger"><?php _e('失败', 'xyseo-pro'); ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span title="<?php echo esc_attr($log['response_msg']); ?>">
                                    <?php echo esc_html(XYSEO_Pro_Common::truncate_string($log['response_msg'], 40)); ?>
                                </span>
                            </td>
                            <td>
                                <?php echo XYSEO_Pro_Common::time_ago($log['log_timestamp']); ?><br>
                                <small><?php echo esc_html($log['log_timestamp']); ?></small>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <!-- 分页 -->
            <?php if ($total_pages > 1): ?>
                <div class="xyseo-pro-pagination">
                    <?php
                    $base_url = admin_url('admin.php?page=xyseo-pro-logs');
                    if (!empty($engine_filter)) {
                        $base_url .= '&engine=' . urlencode($engine_filter);
                    }
                    
                    // 上一页
                    if ($current_page > 1) {
                        echo '<a href="' . $base_url . '&paged=' . ($current_page - 1) . '">&laquo;</a>';
                    }
                    
                    // 计算显示的页码范围
                    $start_page = max(1, $current_page - 2);
                    $end_page = min($total_pages, $current_page + 2);
                    
                    // 第一页
                    if ($start_page > 1) {
                        echo '<a href="' . $base_url . '&paged=1">1</a>';
                        if ($start_page > 2) {
                            echo '<span class="page-numbers dots">...</span>';
                        }
                    }
                    
                    // 中间页码
                    for ($i = $start_page; $i <= $end_page; $i++) {
                        if ($i === $current_page) {
                            echo '<span class="current">' . $i . '</span>';
                        } else {
                            echo '<a href="' . $base_url . '&paged=' . $i . '">' . $i . '</a>';
                        }
                    }
                    
                    // 最后一页
                    if ($end_page < $total_pages) {
                        if ($end_page < $total_pages - 1) {
                            echo '<span class="page-numbers dots">...</span>';
                        }
                        echo '<a href="' . $base_url . '&paged=' . $total_pages . '">' . $total_pages . '</a>';
                    }
                    
                    // 下一页
                    if ($current_page < $total_pages) {
                        echo '<a href="' . $base_url . '&paged=' . ($current_page + 1) . '">&raquo;</a>';
                    }
                    ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <!-- 批量操作 -->
    <div class="xyseo-pro-card">
        <h2><?php _e('批量操作', 'xyseo-pro'); ?></h2>
        <div style="display: flex; gap: 12px; flex-wrap: wrap;">
            <button type="button" 
                    class="xyseo-pro-btn xyseo-pro-btn-warning" 
                    id="xyseo_pro_clear_old_logs">
                <?php _e('清除30天前的日志', 'xyseo-pro'); ?>
            </button>
        </div>
    </div>
</div>

<script type="text/javascript">
jQuery(document).ready(function($) {
    // 清除旧日志
    $('#xyseo_pro_clear_old_logs').on('click', function() {
        if (!confirm('<?php echo esc_js(__('确定要清除30天前的日志吗？', 'xyseo-pro')); ?>')) {
            return;
        }

        var $btn = $(this);
        $btn.prop('disabled', true).text('<?php echo esc_js(__('清除中...', 'xyseo-pro')); ?>');

        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'xyseo_pro_clear_old_logs',
                days: 30,
                nonce: xyseo_pro_admin.nonce
            },
            success: function(response) {
                if (response.success) {
                    alert('<?php echo esc_js(__('清除完成！', 'xyseo-pro')); ?>');
                    location.reload();
                } else {
                    alert('<?php echo esc_js(__('清除失败', 'xyseo-pro')); ?>: ' + (response.data.message || '<?php echo esc_js(__('未知错误', 'xyseo-pro')); ?>'));
                }
            },
            complete: function() {
                $btn.prop('disabled', false).text('<?php echo esc_js(__('清除30天前的日志', 'xyseo-pro')); ?>');
            }
        });
    });
});
</script>
