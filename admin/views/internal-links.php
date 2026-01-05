<?php
/**
 * 内链管理视图
 */

defined('ABSPATH') || exit;
?>

<div class="wrap xyseo-pro-wrapper">
    <h1><?php _e('星耀云SEO - 内链优化', 'xyseo-pro'); ?></h1>

    <?php settings_errors('xyseo_pro_settings'); ?>

    <div class="xyseo-pro-notice xyseo-pro-notice-info">
        <?php _e('自动为文章内容中的关键词添加内链，提升网站SEO效果。', 'xyseo-pro'); ?>
    </div>

    <!-- 内链设置 -->
    <div class="xyseo-pro-card">
        <h2><?php _e('内链设置', 'xyseo-pro'); ?></h2>
        <form method="post" action="<?php echo esc_url(admin_url('admin.php?page=xyseo-pro-internal-links')); ?>">
            <?php wp_nonce_field('xyseo_pro_internal_links_settings', '_wpnonce'); ?>

            <table class="form-table">
                <tr>
                    <th>
                        <label><?php _e('启用自动内链', 'xyseo-pro'); ?></label>
                    </th>
                    <td>
                        <label class="xyseo-pro-switch">
                            <input type="checkbox" 
                                   name="enable_auto_links" 
                                   value="1" 
                                   <?php checked(isset($settings['enable_auto_links']) && $settings['enable_auto_links']); ?> />
                            <span class="xyseo-pro-switch-slider"></span>
                        </label>
                        <p class="description"><?php _e('在文章内容中自动将关键词替换为链接', 'xyseo-pro'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th>
                        <label for="max_links_per_post"><?php _e('单篇文章最大链接数', 'xyseo-pro'); ?></label>
                    </th>
                    <td>
                        <input type="number" 
                               id="max_links_per_post" 
                               name="max_links_per_post" 
                               value="<?php echo esc_attr($settings['max_links_per_post'] ?? 5); ?>" 
                               min="1" 
                               max="20" 
                               class="small-text xyseo-pro-form-input" />
                        <p class="description"><?php _e('每篇文章最多添加的内链数量', 'xyseo-pro'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th>
                        <label for="max_same_keyword"><?php _e('同一关键词最大出现次数', 'xyseo-pro'); ?></label>
                    </th>
                    <td>
                        <input type="number" 
                               id="max_same_keyword" 
                               name="max_same_keyword" 
                               value="<?php echo esc_attr($settings['max_same_keyword'] ?? 1); ?>" 
                               min="1" 
                               max="5" 
                               class="small-text xyseo-pro-form-input" />
                        <p class="description"><?php _e('同一个关键词在文章中最多添加链接的次数', 'xyseo-pro'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th>
                        <label for="link_nofollow"><?php _e('添加nofollow属性', 'xyseo-pro'); ?></label>
                    </th>
                    <td>
                        <label class="xyseo-pro-switch">
                            <input type="checkbox" 
                                   name="link_nofollow" 
                                   value="1" 
                                   <?php checked(isset($settings['link_nofollow']) && $settings['link_nofollow']); ?> />
                            <span class="xyseo-pro-switch-slider"></span>
                        </label>
                        <p class="description"><?php _e('为内链添加rel="nofollow"属性', 'xyseo-pro'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th>
                        <label for="link_new_window"><?php _e('在新窗口打开', 'xyseo-pro'); ?></label>
                    </th>
                    <td>
                        <label class="xyseo-pro-switch">
                            <input type="checkbox" 
                                   name="link_new_window" 
                                   value="1" 
                                   <?php checked(isset($settings['link_new_window']) && $settings['link_new_window']); ?> />
                            <span class="xyseo-pro-switch-slider"></span>
                        </label>
                        <p class="description"><?php _e('内链在新窗口或新标签页中打开', 'xyseo-pro'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th>
                        <label for="link_case_sensitive"><?php _e('区分大小写', 'xyseo-pro'); ?></label>
                    </th>
                    <td>
                        <label class="xyseo-pro-switch">
                            <input type="checkbox" 
                                   name="link_case_sensitive" 
                                   value="1" 
                                   <?php checked(isset($settings['link_case_sensitive']) && $settings['link_case_sensitive']); ?> />
                            <span class="xyseo-pro-switch-slider"></span>
                        </label>
                        <p class="description"><?php _e('关键词匹配时区分大小写', 'xyseo-pro'); ?></p>
                    </td>
                </tr>
            </table>

            <p class="submit">
                <input type="submit" 
                       name="xyseo_pro_save_internal_links_settings" 
                       class="button button-primary xyseo-pro-btn xyseo-pro-btn-success" 
                       value="<?php esc_attr_e('保存设置', 'xyseo-pro'); ?>" />
            </p>
        </form>
    </div>

    <!-- 关键词管理 -->
    <div class="xyseo-pro-card">
        <h2><?php _e('关键词管理', 'xyseo-pro'); ?></h2>
        <p><?php _e('管理自动内链的关键词和对应的URL。', 'xyseo-pro'); ?></p>

        <!-- AJAX添加关键词表单 -->
        <form id="xyseo_pro_add_keyword_form">
            <table class="form-table">
                <tr>
                    <th>
                        <label for="new_keyword"><?php _e('关键词', 'xyseo-pro'); ?></label>
                    </th>
                    <td>
                        <input type="text" 
                               id="new_keyword" 
                               name="keyword" 
                               placeholder="<?php esc_attr_e('输入关键词', 'xyseo-pro'); ?>" 
                               class="regular-text xyseo-pro-form-input" 
                               required />
                    </td>
                </tr>
                <tr>
                    <th>
                        <label for="new_keyword_url"><?php _e('目标URL', 'xyseo-pro'); ?></label>
                    </th>
                    <td>
                        <input type="url" 
                               id="new_keyword_url" 
                               name="url" 
                               placeholder="https://example.com/target-page" 
                               class="regular-text xyseo-pro-form-input" 
                               required />
                        <p class="description"><?php _e('关键词链接到的目标URL', 'xyseo-pro'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th>
                        <label for="new_keyword_title"><?php _e('链接标题', 'xyseo-pro'); ?></label>
                    </th>
                    <td>
                        <input type="text" 
                               id="new_keyword_title" 
                               name="title" 
                               placeholder="<?php esc_attr_e('链接提示文本', 'xyseo-pro'); ?>" 
                               class="regular-text xyseo-pro-form-input" />
                        <p class="description"><?php _e('鼠标悬停时显示的提示文本', 'xyseo-pro'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th>
                        <label for="new_keyword_priority"><?php _e('优先级', 'xyseo-pro'); ?></label>
                    </th>
                    <td>
                        <input type="number" 
                               id="new_keyword_priority" 
                               name="priority" 
                               value="5"
                               min="0" 
                               max="10" 
                               class="small-text xyseo-pro-form-input" />
                        <p class="description"><?php _e('数值越大优先级越高（0-10）', 'xyseo-pro'); ?></p>
                    </td>
                </tr>
            </table>

            <p class="submit">
                <button type="submit" 
                        id="xyseo_pro_add_keyword_btn"
                        class="button button-primary xyseo-pro-btn xyseo-pro-btn-primary">
                    <?php esc_attr_e('添加关键词', 'xyseo-pro'); ?>
                </button>
            </p>
        </form>

        <!-- 关键词列表 -->
        <div style="margin-top: 30px;">
            <h3><?php _e('已添加的关键词', 'xyseo-pro'); ?></h3>
            <?php if (empty($keywords)): ?>
                <p class="description"><?php _e('暂无关键词，请添加。', 'xyseo-pro'); ?></p>
            <?php else: ?>
                <table class="xyseo-pro-table">
                    <thead>
                        <tr>
                            <th><?php _e('关键词', 'xyseo-pro'); ?></th>
                            <th><?php _e('目标URL', 'xyseo-pro'); ?></th>
                            <th><?php _e('优先级', 'xyseo-pro'); ?></th>
                            <th><?php _e('新窗口', 'xyseo-pro'); ?></th>
                            <th><?php _e('Nofollow', 'xyseo-pro'); ?></th>
                            <th><?php _e('操作', 'xyseo-pro'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($keywords as $keyword): ?>
                            <tr>
                                <td><?php echo esc_html($keyword['keyword_text']); ?></td>
                                <td>
                                    <a href="<?php echo esc_url($keyword['target_url']); ?>" target="_blank">
                                        <?php echo esc_html(XYSEO_Pro_Common::truncate_string($keyword['target_url'], 40)); ?>
                                    </a>
                                </td>
                                <td><?php echo intval($keyword['priority_level']); ?></td>
                                <td>
                                    <?php if (!empty($keyword['open_new_tab'])): ?>
                                        <span class="xyseo-pro-badge xyseo-pro-badge-success"><?php _e('是', 'xyseo-pro'); ?></span>
                                    <?php else: ?>
                                        <span class="xyseo-pro-badge xyseo-pro-badge-info"><?php _e('否', 'xyseo-pro'); ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (!empty($keyword['add_nofollow'])): ?>
                                        <span class="xyseo-pro-badge xyseo-pro-badge-success"><?php _e('是', 'xyseo-pro'); ?></span>
                                    <?php else: ?>
                                        <span class="xyseo-pro-badge xyseo-pro-badge-info"><?php _e('否', 'xyseo-pro'); ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button type="button" 
                                            class="xyseo-pro-btn xyseo-pro-btn-sm xyseo-pro-btn-danger"
                                            onclick="xyseo_pro_delete_keyword('<?php echo esc_js($keyword['keyword_id']); ?>')">
                                        <?php _e('删除', 'xyseo-pro'); ?>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>

    <!-- 批量操作 -->
    <div class="xyseo-pro-card">
        <h2><?php _e('批量操作', 'xyseo-pro'); ?></h2>
        <div style="display: flex; gap: 12px; flex-wrap: wrap;">
            <button type="button" 
                    class="xyseo-pro-btn xyseo-pro-btn-primary" 
                    id="xyseo_pro_rebuild_all_links">
                <?php _e('重建所有文章的内链', 'xyseo-pro'); ?>
            </button>
            <button type="button" 
                    class="xyseo-pro-btn xyseo-pro-btn-warning" 
                    id="xyseo_pro_clear_all_links">
                <?php _e('清除所有文章的内链', 'xyseo-pro'); ?>
            </button>
        </div>
    </div>
</div>

<script type="text/javascript">
jQuery(document).ready(function($) {
    // 添加关键词 - AJAX提交
    $('#xyseo_pro_add_keyword_form').on('submit', function(e) {
        e.preventDefault();
        
        var $form = $(this);
        var $btn = $('#xyseo_pro_add_keyword_btn');
        var keyword = $('#new_keyword').val().trim();
        var url = $('#new_keyword_url').val().trim();
        var priority = $('#new_keyword_priority').val() || 5;
        
        // 验证输入
        if (!keyword) {
            alert('<?php echo esc_js(__('请输入关键词', 'xyseo-pro')); ?>');
            $('#new_keyword').focus();
            return;
        }
        
        if (!url) {
            alert('<?php echo esc_js(__('请输入目标URL', 'xyseo-pro')); ?>');
            $('#new_keyword_url').focus();
            return;
        }
        
        $btn.prop('disabled', true).text('<?php echo esc_js(__('添加中...', 'xyseo-pro')); ?>');
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'xyseo_pro_add_keyword',
                keyword: keyword,
                url: url,
                priority: priority,
                target_blank: <?php echo !empty($settings['link_new_window']) ? '1' : '0'; ?>,
                nofollow: <?php echo !empty($settings['link_nofollow']) ? '1' : '0'; ?>,
                nonce: xyseo_pro_admin.nonce
            },
            success: function(response) {
                if (response.success) {
                    // 显示成功消息并刷新页面
                    alert('<?php echo esc_js(__('关键词添加成功！', 'xyseo-pro')); ?>');
                    location.reload();
                } else {
                    alert('<?php echo esc_js(__('添加失败', 'xyseo-pro')); ?>: ' + (response.data.message || '<?php echo esc_js(__('未知错误', 'xyseo-pro')); ?>'));
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error:', status, error);
                alert('<?php echo esc_js(__('请求失败，请重试', 'xyseo-pro')); ?>');
            },
            complete: function() {
                $btn.prop('disabled', false).text('<?php echo esc_js(__('添加关键词', 'xyseo-pro')); ?>');
            }
        });
    });

    // 删除关键词
    window.xyseo_pro_delete_keyword = function(id) {
        if (!confirm('<?php echo esc_js(__('确定要删除此关键词吗？此操作不可撤销！', 'xyseo-pro')); ?>')) {
            return;
        }

        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'xyseo_pro_delete_keyword',
                id: id,
                nonce: xyseo_pro_admin.nonce
            },
            success: function(response) {
                if (response.success) {
                    location.reload();
                } else {
                    alert('<?php echo esc_js(__('删除失败', 'xyseo-pro')); ?>: ' + (response.data.message || '<?php echo esc_js(__('未知错误', 'xyseo-pro')); ?>'));
                }
            },
            error: function() {
                alert('<?php echo esc_js(__('请求失败，请重试', 'xyseo-pro')); ?>');
            }
        });
    };

    // 重建所有文章的内链
    $('#xyseo_pro_rebuild_all_links').on('click', function() {
        if (!confirm('<?php echo esc_js(__('确定要重建所有文章的内链吗？这可能需要一些时间。', 'xyseo-pro')); ?>')) {
            return;
        }

        var $btn = $(this);
        $btn.prop('disabled', true).text('<?php echo esc_js(__('处理中...', 'xyseo-pro')); ?>');

        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'xyseo_pro_rebuild_all_links',
                nonce: xyseo_pro_admin.nonce
            },
            success: function(response) {
                if (response.success) {
                    alert('<?php echo esc_js(__('重建完成！共处理', 'xyseo-pro')); ?> ' + response.data.count + ' <?php echo esc_js(__('篇文章。', 'xyseo-pro')); ?>');
                } else {
                    alert('<?php echo esc_js(__('重建失败', 'xyseo-pro')); ?>: ' + (response.data.message || '<?php echo esc_js(__('未知错误', 'xyseo-pro')); ?>'));
                }
            },
            error: function() {
                alert('<?php echo esc_js(__('请求失败，请重试', 'xyseo-pro')); ?>');
            },
            complete: function() {
                $btn.prop('disabled', false).text('<?php echo esc_js(__('重建所有文章的内链', 'xyseo-pro')); ?>');
            }
        });
    });

    // 清除所有文章的内链
    $('#xyseo_pro_clear_all_links').on('click', function() {
        if (!confirm('<?php echo esc_js(__('确定要清除所有文章的内链吗？此操作不可撤销！', 'xyseo-pro')); ?>')) {
            return;
        }

        var $btn = $(this);
        $btn.prop('disabled', true).text('<?php echo esc_js(__('处理中...', 'xyseo-pro')); ?>');

        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'xyseo_pro_clear_all_links',
                nonce: xyseo_pro_admin.nonce
            },
            success: function(response) {
                if (response.success) {
                    alert('<?php echo esc_js(__('清除完成！', 'xyseo-pro')); ?>');
                } else {
                    alert('<?php echo esc_js(__('清除失败', 'xyseo-pro')); ?>: ' + (response.data.message || '<?php echo esc_js(__('未知错误', 'xyseo-pro')); ?>'));
                }
            },
            error: function() {
                alert('<?php echo esc_js(__('请求失败，请重试', 'xyseo-pro')); ?>');
            },
            complete: function() {
                $btn.prop('disabled', false).text('<?php echo esc_js(__('清除所有文章的内链', 'xyseo-pro')); ?>');
            }
        });
    });
});
</script>
