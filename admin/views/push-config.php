<?php
/**
 * 推送配置视图
 */

defined('ABSPATH') || exit;
?>

<div class="wrap xyseo-pro-wrapper">
    <h1><?php _e('星耀云SEO - 推送配置', 'xyseo-pro'); ?></h1>

    <?php settings_errors('xyseo_pro_settings'); ?>

    <div class="xyseo-pro-notice xyseo-pro-notice-info">
        <?php _e('配置各搜索引擎的API密钥，启用后新发布的文章将自动推送。', 'xyseo-pro'); ?>
    </div>

    <form method="post" action="">
        <?php wp_nonce_field('xyseo_pro_settings'); ?>

        <!-- 百度推送 -->
        <div class="xyseo-pro-card">
            <h2>🔍 <?php _e('百度推送', 'xyseo-pro'); ?></h2>
            <table class="form-table">
                <tr>
                    <th>
                        <label for="baidu_api_url"><?php _e('完整接口地址', 'xyseo-pro'); ?></label>
                    </th>
                    <td>
                        <input type="text" 
                               id="baidu_api_url" 
                               name="baidu_api_url" 
                               value="<?php echo esc_attr($settings['baidu_api_url'] ?? ''); ?>" 
                               class="large-text xyseo-pro-form-input"
                               placeholder="http://data.zz.baidu.com/urls?site=https://xxx.com&token=xxx" />
                        <p class="description">
                            <?php printf(__('从 %s 复制完整的API推送地址（包含site和token参数）', 'xyseo-pro'), '<a href="https://ziyuan.baidu.com/linksubmit/index" target="_blank">' . __('百度搜索资源平台', 'xyseo-pro') . '</a>'); ?><br>
                            <strong style="color: #d63638;"><?php _e('示例：', 'xyseo-pro'); ?></strong>
                            <code>http://data.zz.baidu.com/urls?site=https://xxx.com&token=xxxxxx</code>
                        </p>
                    </td>
                </tr>
                <tr>
                    <th>
                        <label><?php _e('启用百度推送', 'xyseo-pro'); ?></label>
                    </th>
                    <td>
                        <label class="xyseo-pro-switch">
                            <input type="checkbox" 
                                   name="enable_baidu_push" 
                                   value="1" 
                                   <?php checked(isset($settings['enable_baidu_push']) && $settings['enable_baidu_push']); ?> />
                            <span class="xyseo-pro-switch-slider"></span>
                        </label>
                    </td>
                </tr>
                <tr>
                    <th>
                        <label for="baidu_push_limit"><?php _e('推送限制', 'xyseo-pro'); ?></label>
                    </th>
                    <td>
                        <input type="number" 
                               id="baidu_push_limit" 
                               name="baidu_push_limit" 
                               value="<?php echo esc_attr($settings['baidu_push_limit'] ?? 10); ?>" 
                               min="1" 
                               max="100" 
                               class="small-text xyseo-pro-form-input" />
                        <p class="description"><?php _e('每次推送的最大数量（最多100条）', 'xyseo-pro'); ?></p>
                    </td>
                </tr>
            </table>

            <div style="margin-top: 20px;">
                <button type="button" 
                        class="xyseo-pro-btn xyseo-pro-btn-primary xyseo-pro-batch-btn" 
                        data-action="xyseo_pro_batch_push" 
                        data-platform="baidu" 
                        data-limit="<?php echo esc_attr($settings['baidu_push_limit'] ?? 10); ?>">
                    <?php _e('立即批量推送', 'xyseo-pro'); ?>
                </button>
                <button type="button" 
                        class="xyseo-pro-btn xyseo-pro-btn-secondary" 
                        id="xyseo-baidu-diagnose"
                        style="margin-left: 10px;">
                    <?php _e('诊断推送配置', 'xyseo-pro'); ?>
                </button>
            </div>
            
            <!-- 诊断结果区域 -->
            <div id="xyseo-baidu-diagnose-result" style="display: none; margin-top: 15px; padding: 15px; background: #f8f9fa; border-radius: 5px; border-left: 4px solid #0073aa;">
                <h4 style="margin-top: 0;"><?php _e('百度推送配置诊断', 'xyseo-pro'); ?></h4>
                <div id="xyseo-diagnose-content"></div>
            </div>
        </div>

        <!-- Google推送 -->
        <div class="xyseo-pro-card">
            <h2>🌍 <?php _e('Google推送', 'xyseo-pro'); ?></h2>
            <table class="form-table">
                <tr>
                    <th>
                        <label for="google_api_key">API Key</label>
                    </th>
                    <td>
                        <input type="text" 
                               id="google_api_key" 
                               name="google_api_key" 
                               value="<?php echo esc_attr($settings['google_api_key'] ?? ''); ?>" 
                               class="regular-text xyseo-pro-form-input" />
                        <p class="description">
                            <?php printf(__('访问 %s 生成API密钥', 'xyseo-pro'), '<a href="https://search.google.com/search-console" target="_blank">Google Search Console</a>'); ?>
                        </p>
                    </td>
                </tr>
                <tr>
                    <th>
                        <label><?php _e('启用Google推送', 'xyseo-pro'); ?></label>
                    </th>
                    <td>
                        <label class="xyseo-pro-switch">
                            <input type="checkbox" 
                                   name="enable_google_push" 
                                   value="1" 
                                   <?php checked(isset($settings['enable_google_push']) && $settings['enable_google_push']); ?> />
                            <span class="xyseo-pro-switch-slider"></span>
                        </label>
                    </td>
                </tr>
            </table>

            <div style="margin-top: 20px;">
                <button type="button" 
                        class="xyseo-pro-btn xyseo-pro-btn-primary xyseo-pro-batch-btn" 
                        data-action="xyseo_pro_batch_push" 
                        data-platform="google" 
                        data-limit="10">
                    <?php _e('立即批量推送', 'xyseo-pro'); ?>
                </button>
            </div>
        </div>

        <!-- Bing推送 -->
        <div class="xyseo-pro-card">
            <h2>🔎 <?php _e('Bing推送', 'xyseo-pro'); ?></h2>
            <table class="form-table">
                <tr>
                    <th>
                        <label for="bing_api_token">API Key</label>
                    </th>
                    <td>
                        <input type="text" 
                               id="bing_api_token" 
                               name="bing_api_token" 
                               value="<?php echo esc_attr($settings['bing_api_token'] ?? ''); ?>" 
                               class="regular-text xyseo-pro-form-input" />
                        <p class="description">
                            <?php printf(__('访问 %s 获取API密钥', 'xyseo-pro'), '<a href="https://www.bing.com/webmasters" target="_blank">Bing Webmaster Tools</a>'); ?>
                        </p>
                    </td>
                </tr>
                <tr>
                    <th>
                        <label><?php _e('启用Bing推送', 'xyseo-pro'); ?></label>
                    </th>
                    <td>
                        <label class="xyseo-pro-switch">
                            <input type="checkbox" 
                                   name="enable_bing_push" 
                                   value="1" 
                                   <?php checked(isset($settings['enable_bing_push']) && $settings['enable_bing_push']); ?> />
                            <span class="xyseo-pro-switch-slider"></span>
                        </label>
                    </td>
                </tr>
            </table>

            <div style="margin-top: 20px;">
                <button type="button" 
                        class="xyseo-pro-btn xyseo-pro-btn-primary xyseo-pro-batch-btn" 
                        data-action="xyseo_pro_batch_push" 
                        data-platform="bing" 
                        data-limit="10">
                    <?php _e('立即批量推送', 'xyseo-pro'); ?>
                </button>
            </div>
        </div>

        <!-- 保存按钮 -->
        <div class="xyseo-pro-card">
            <p class="submit">
                <input type="submit" 
                       name="xyseo_pro_save_settings" 
                       id="xyseo_pro_save_settings" 
                       class="button button-primary xyseo-pro-btn xyseo-pro-btn-success" 
                       value="<?php esc_attr_e('保存设置', 'xyseo-pro'); ?>" />
                <a href="<?php echo admin_url('admin.php?page=xyseo-pro-logs'); ?>" class="button">
                    <?php _e('查看推送日志', 'xyseo-pro'); ?>
                </a>
            </p>
        </div>
    </form>
</div>
