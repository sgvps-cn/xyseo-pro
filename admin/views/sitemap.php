<?php
/**
 * 站点地图管理视图
 */

defined('ABSPATH') || exit;
?>

<div class="wrap xyseo-pro-wrapper">
    <h1><?php _e('星耀云SEO - 站点地图管理', 'xyseo-pro'); ?></h1>

    <?php settings_errors('xyseo_pro_settings'); ?>

    <div class="xyseo-pro-notice xyseo-pro-notice-info">
        <?php _e('自动生成XML站点地图，帮助搜索引擎更好地索引您的网站内容。', 'xyseo-pro'); ?>
    </div>

    <!-- 站点地图信息 -->
    <div class="xyseo-pro-card">
        <h2><?php _e('站点地图信息', 'xyseo-pro'); ?></h2>
        <table class="xyseo-pro-table">
            <tbody>
                <tr>
                    <td><?php _e('站点地图URL', 'xyseo-pro'); ?></td>
                    <td>
                        <a href="<?php echo home_url('/sitemap.xml'); ?>" target="_blank">
                            <?php echo home_url('/sitemap.xml'); ?>
                        </a>
                    </td>
                    <td>
                        <a href="<?php echo home_url('/sitemap.xml'); ?>" target="_blank" class="xyseo-pro-btn xyseo-pro-btn-sm">
                            <?php _e('查看地图', 'xyseo-pro'); ?>
                        </a>
                    </td>
                </tr>
                <tr>
                    <td><?php _e('最后更新时间', 'xyseo-pro'); ?></td>
                    <td><?php echo $sitemap_info['last_updated'] ?? __('从未生成', 'xyseo-pro'); ?></td>
                    <td>-</td>
                </tr>
                <tr>
                    <td><?php _e('包含URL数量', 'xyseo-pro'); ?></td>
                    <td><?php echo number_format($sitemap_info['urls_count'] ?? 0); ?></td>
                    <td>-</td>
                </tr>
                <tr>
                    <td><?php _e('文件大小', 'xyseo-pro'); ?></td>
                    <td><?php echo isset($sitemap_info['file_size']) ? XYSEO_Pro_Common::format_filesize($sitemap_info['file_size']) : '-'; ?></td>
                    <td>-</td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- 生成设置 -->
    <div class="xyseo-pro-card">
        <h2><?php _e('生成设置', 'xyseo-pro'); ?></h2>
        <form method="post" action="">
            <?php wp_nonce_field('xyseo_pro_sitemap_settings'); ?>

            <table class="form-table">
                <tr>
                    <th>
                        <label><?php _e('启用自动生成', 'xyseo-pro'); ?></label>
                    </th>
                    <td>
                        <label class="xyseo-pro-switch">
                            <input type="checkbox" 
                                   name="enable_sitemap" 
                                   value="1" 
                                   <?php checked(isset($settings['enable_sitemap']) && $settings['enable_sitemap']); ?> />
                            <span class="xyseo-pro-switch-slider"></span>
                        </label>
                        <p class="description"><?php _e('发布或更新内容时自动更新站点地图', 'xyseo-pro'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th>
                        <label for="sitemap_include_posts"><?php _e('包含文章', 'xyseo-pro'); ?></label>
                    </th>
                    <td>
                        <label class="xyseo-pro-switch">
                            <input type="checkbox" 
                                   name="sitemap_include_posts" 
                                   value="1" 
                                   <?php checked(isset($settings['sitemap_include_posts']) && $settings['sitemap_include_posts'], true); ?> />
                            <span class="xyseo-pro-switch-slider"></span>
                        </label>
                    </td>
                </tr>
                <tr>
                    <th>
                        <label for="sitemap_include_pages"><?php _e('包含页面', 'xyseo-pro'); ?></label>
                    </th>
                    <td>
                        <label class="xyseo-pro-switch">
                            <input type="checkbox" 
                                   name="sitemap_include_pages" 
                                   value="1" 
                                   <?php checked(isset($settings['sitemap_include_pages']) && $settings['sitemap_include_pages'], true); ?> />
                            <span class="xyseo-pro-switch-slider"></span>
                        </label>
                    </td>
                </tr>
                <tr>
                    <th>
                        <label for="sitemap_include_categories"><?php _e('包含分类', 'xyseo-pro'); ?></label>
                    </th>
                    <td>
                        <label class="xyseo-pro-switch">
                            <input type="checkbox" 
                                   name="sitemap_include_categories" 
                                   value="1" 
                                   <?php checked(isset($settings['sitemap_include_categories']) && $settings['sitemap_include_categories'], true); ?> />
                            <span class="xyseo-pro-switch-slider"></span>
                        </label>
                    </td>
                </tr>
                <tr>
                    <th>
                        <label for="sitemap_include_tags"><?php _e('包含标签', 'xyseo-pro'); ?></label>
                    </th>
                    <td>
                        <label class="xyseo-pro-switch">
                            <input type="checkbox" 
                                   name="sitemap_include_tags" 
                                   value="1" 
                                   <?php checked(isset($settings['sitemap_include_tags']) && $settings['sitemap_include_tags'], true); ?> />
                            <span class="xyseo-pro-switch-slider"></span>
                        </label>
                    </td>
                </tr>
                <tr>
                    <th>
                        <label for="sitemap_change_freq"><?php _e('默认更新频率', 'xyseo-pro'); ?></label>
                    </th>
                    <td>
                        <select name="sitemap_change_freq" class="xyseo-pro-form-input">
                            <option value="always" <?php selected($settings['sitemap_change_freq'] ?? '', 'always'); ?>><?php _e('总是', 'xyseo-pro'); ?></option>
                            <option value="hourly" <?php selected($settings['sitemap_change_freq'] ?? '', 'hourly'); ?>><?php _e('每小时', 'xyseo-pro'); ?></option>
                            <option value="daily" <?php selected($settings['sitemap_change_freq'] ?? '', 'daily'); ?>><?php _e('每天', 'xyseo-pro'); ?></option>
                            <option value="weekly" <?php selected($settings['sitemap_change_freq'] ?? '', 'weekly'); ?>><?php _e('每周', 'xyseo-pro'); ?></option>
                            <option value="monthly" <?php selected($settings['sitemap_change_freq'] ?? '', 'monthly'); ?>><?php _e('每月', 'xyseo-pro'); ?></option>
                            <option value="yearly" <?php selected($settings['sitemap_change_freq'] ?? '', 'yearly'); ?>><?php _e('每年', 'xyseo-pro'); ?></option>
                            <option value="never" <?php selected($settings['sitemap_change_freq'] ?? '', 'never'); ?>><?php _e('从不', 'xyseo-pro'); ?></option>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th>
                        <label for="sitemap_priority"><?php _e('默认优先级', 'xyseo-pro'); ?></label>
                    </th>
                    <td>
                        <input type="range" 
                               id="sitemap_priority" 
                               name="sitemap_priority" 
                               value="<?php echo esc_attr($settings['sitemap_priority'] ?? 0.5); ?>" 
                               min="0" 
                               max="1" 
                               step="0.1" 
                               class="xyseo-pro-range-input" />
                        <span id="sitemap_priority_value"><?php echo $settings['sitemap_priority'] ?? 0.5; ?></span>
                    </td>
                </tr>
            </table>

            <p class="submit">
                <input type="submit" 
                       name="xyseo_pro_save_sitemap_settings" 
                       class="button button-primary xyseo-pro-btn xyseo-pro-btn-success" 
                       value="<?php esc_attr_e('保存设置', 'xyseo-pro'); ?>" />
            </p>
        </form>
    </div>

    <!-- 手动操作 -->
    <div class="xyseo-pro-card">
        <h2><?php _e('手动操作', 'xyseo-pro'); ?></h2>
        <div style="display: flex; gap: 12px; flex-wrap: wrap;">
            <button type="button" 
                    class="xyseo-pro-btn xyseo-pro-btn-primary" 
                    id="xyseo_pro_regenerate_sitemap">
                <?php _e('立即生成站点地图', 'xyseo-pro'); ?>
            </button>
            <button type="button" 
                    class="xyseo-pro-btn xyseo-pro-btn-secondary" 
                    id="xyseo_pro_submit_sitemap">
                <?php _e('提交到搜索引擎', 'xyseo-pro'); ?>
            </button>
            <button type="button" 
                    class="xyseo-pro-btn xyseo-pro-btn-danger" 
                    id="xyseo_pro_clear_sitemap">
                <?php _e('清除站点地图缓存', 'xyseo-pro'); ?>
            </button>
        </div>
    </div>

    <!-- 搜索引擎提交 -->
    <div class="xyseo-pro-card">
        <h2><?php _e('搜索引擎提交', 'xyseo-pro'); ?></h2>
        <p><?php _e('将站点地图URL提交到各大搜索引擎，帮助它们更快地索引您的网站。', 'xyseo-pro'); ?></p>
        
        <table class="xyseo-pro-table">
            <thead>
                <tr>
                    <th><?php _e('搜索引擎', 'xyseo-pro'); ?></th>
                    <th><?php _e('提交URL', 'xyseo-pro'); ?></th>
                    <th><?php _e('操作', 'xyseo-pro'); ?></th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><?php _e('百度', 'xyseo-pro'); ?></td>
                    <td>https://ziyuan.baidu.com/linksubmit/url</td>
                    <td>
                        <a href="https://ziyuan.baidu.com/linksubmit/url" target="_blank" class="xyseo-pro-btn xyseo-pro-btn-sm">
                            <?php _e('前往提交', 'xyseo-pro'); ?>
                        </a>
                    </td>
                </tr>
                <tr>
                    <td>Google</td>
                    <td>https://search.google.com/search-console</td>
                    <td>
                        <a href="https://search.google.com/search-console" target="_blank" class="xyseo-pro-btn xyseo-pro-btn-sm">
                            <?php _e('前往提交', 'xyseo-pro'); ?>
                        </a>
                    </td>
                </tr>
                <tr>
                    <td>Bing</td>
                    <td>https://www.bing.com/webmasters</td>
                    <td>
                        <a href="https://www.bing.com/webmasters" target="_blank" class="xyseo-pro-btn xyseo-pro-btn-sm">
                            <?php _e('前往提交', 'xyseo-pro'); ?>
                        </a>
                    </td>
                </tr>
                <tr>
                    <td>Yandex</td>
                    <td>https://webmaster.yandex.com</td>
                    <td>
                        <a href="https://webmaster.yandex.com" target="_blank" class="xyseo-pro-btn xyseo-pro-btn-sm">
                            <?php _e('前往提交', 'xyseo-pro'); ?>
                        </a>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<script type="text/javascript">
jQuery(document).ready(function($) {
    // 优先级滑块显示
    $('#sitemap_priority').on('input', function() {
        $('#sitemap_priority_value').text($(this).val());
    });

    // 重新生成站点地图
    $('#xyseo_pro_regenerate_sitemap').on('click', function() {
        var $btn = $(this);
        $btn.prop('disabled', true).text('<?php echo esc_js(__('生成中...', 'xyseo-pro')); ?>');

        $.ajax({
            url: ajaxurl,
            type: 'POST',
            timeout: 30000, // 30秒超时
            data: {
                action: 'xyseo_pro_regenerate_sitemap',
                nonce: xyseo_pro_admin.nonce
            },
            success: function(response) {
                if (response.success) {
                    alert('<?php echo esc_js(__('站点地图生成成功！', 'xyseo-pro')); ?>');
                    location.reload();
                } else {
                    alert('<?php echo esc_js(__('生成失败', 'xyseo-pro')); ?>: ' + (response.data ? response.data.message : '<?php echo esc_js(__('未知错误', 'xyseo-pro')); ?>'));
                    $btn.prop('disabled', false).text('<?php echo esc_js(__('立即生成站点地图', 'xyseo-pro')); ?>');
                }
            },
            error: function(xhr, status, error) {
                var errorMsg = '<?php echo esc_js(__('请求失败', 'xyseo-pro')); ?>';
                if (status === 'timeout') {
                    errorMsg = '<?php echo esc_js(__('请求超时，请重试', 'xyseo-pro')); ?>';
                } else if (xhr.responseText) {
                    errorMsg += ': ' + error;
                }
                alert(errorMsg);
                $btn.prop('disabled', false).text('<?php echo esc_js(__('立即生成站点地图', 'xyseo-pro')); ?>');
            }
        });
    });

    // 清除缓存
    $('#xyseo_pro_clear_sitemap').on('click', function() {
        if (!confirm('<?php echo esc_js(__('确定要清除站点地图缓存吗？', 'xyseo-pro')); ?>')) {
            return;
        }

        var $btn = $(this);
        $btn.prop('disabled', true).text('<?php echo esc_js(__('清除中...', 'xyseo-pro')); ?>');

        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'xyseo_pro_clear_sitemap_cache',
                nonce: xyseo_pro_admin.nonce
            },
            success: function(response) {
                if (response.success) {
                    alert('<?php echo esc_js(__('缓存已清除！', 'xyseo-pro')); ?>');
                } else {
                    alert('<?php echo esc_js(__('清除失败', 'xyseo-pro')); ?>: ' + (response.data.message || '<?php echo esc_js(__('未知错误', 'xyseo-pro')); ?>'));
                }
            },
            complete: function() {
                $btn.prop('disabled', false).text('<?php echo esc_js(__('清除站点地图缓存', 'xyseo-pro')); ?>');
            }
        });
    });

    // 提交到搜索引擎
    $('#xyseo_pro_submit_sitemap').on('click', function() {
        alert('<?php echo esc_js(__('请手动到各大搜索引擎站长平台提交站点地图URL', 'xyseo-pro')); ?>');
    });
});
</script>
