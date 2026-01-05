<?php
/**
 * 系统设置视图
 */

defined('ABSPATH') || exit;
?>

<div class="wrap xyseo-pro-wrapper">
    <h1><?php esc_html_e('星耀云SEO - 系统设置', 'xyseo-pro'); ?></h1>

    <div class="xyseo-pro-notice xyseo-pro-notice-info">
        <?php esc_html_e('配置插件的全局设置和选项。', 'xyseo-pro'); ?>
    </div>

    <!-- 基本设置 -->
    <div class="xyseo-pro-card">
        <h2><?php esc_html_e('基本设置', 'xyseo-pro'); ?></h2>
        <form id="xyseo-basic-settings-form">
            <table class="form-table">
                <tr>
                    <th>
                        <label for="plugin_language"><?php esc_html_e('插件语言', 'xyseo-pro'); ?></label>
                    </th>
                    <td>
                        <select id="plugin_language" name="plugin_language" class="xyseo-pro-form-input">
                            <option value="zh_CN" <?php selected($settings['plugin_language'] ?? 'zh_CN', 'zh_CN'); ?>><?php esc_html_e('简体中文', 'xyseo-pro'); ?></option>
                            <option value="en_US" <?php selected($settings['plugin_language'] ?? 'zh_CN', 'en_US'); ?>>English</option>
                        </select>
                        <p class="description"><?php esc_html_e('选择插件界面显示语言', 'xyseo-pro'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th>
                        <label for="site_name"><?php esc_html_e('网站名称', 'xyseo-pro'); ?></label>
                    </th>
                    <td>
                        <input type="text" 
                               id="site_name" 
                               name="site_name" 
                               value="<?php echo esc_attr($settings['site_name'] ?? get_bloginfo('name')); ?>" 
                               class="regular-text xyseo-pro-form-input" />
                        <p class="description"><?php esc_html_e('用于SEO标题的网站名称', 'xyseo-pro'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th>
                        <label for="site_description"><?php esc_html_e('网站描述', 'xyseo-pro'); ?></label>
                    </th>
                    <td>
                        <textarea id="site_description" 
                                  name="site_description" 
                                  class="large-text xyseo-pro-form-input" 
                                  rows="3"><?php echo esc_textarea($settings['site_description'] ?? get_bloginfo('description')); ?></textarea>
                        <p class="description"><?php esc_html_e('网站的默认描述信息', 'xyseo-pro'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th>
                        <label for="site_keywords"><?php esc_html_e('网站关键词', 'xyseo-pro'); ?></label>
                    </th>
                    <td>
                        <input type="text" 
                               id="site_keywords" 
                               name="site_keywords" 
                               value="<?php echo esc_attr($settings['site_keywords'] ?? ''); ?>" 
                               class="large-text xyseo-pro-form-input" />
                        <p class="description"><?php esc_html_e('多个关键词用逗号分隔', 'xyseo-pro'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th>
                        <label for="default_og_image"><?php esc_html_e('默认OG图片', 'xyseo-pro'); ?></label>
                    </th>
                    <td>
                        <input type="text" 
                               id="default_og_image" 
                               name="default_og_image" 
                               value="<?php echo esc_attr($settings['default_og_image'] ?? ''); ?>" 
                               class="large-text xyseo-pro-form-input" />
                        <button type="button" class="button xyseo-pro-btn xyseo-pro-btn-sm" onclick="xyseo_pro_upload_image('default_og_image')">
                            <?php esc_html_e('选择图片', 'xyseo-pro'); ?>
                        </button>
                        <p class="description"><?php esc_html_e('社交媒体分享时使用的默认图片', 'xyseo-pro'); ?></p>
                    </td>
                </tr>
            </table>

            <p class="submit">
                <button type="button" 
                        class="button button-primary xyseo-pro-btn xyseo-pro-btn-success xyseo-pro-save-settings" 
                        data-action="xyseo_pro_save_basic_settings"
                        data-form="xyseo-basic-settings-form">
                    <?php esc_html_e('保存基本设置', 'xyseo-pro'); ?>
                </button>
            </p>
        </form>
    </div>

    <!-- 元数据设置 -->
    <div class="xyseo-pro-card">
        <h2><?php esc_html_e('元数据设置', 'xyseo-pro'); ?></h2>
        <form id="xyseo-metadata-settings-form">
            <table class="form-table">
                <tr>
                    <th>
                        <label for="title_format"><?php esc_html_e('标题格式', 'xyseo-pro'); ?></label>
                    </th>
                    <td>
                        <input type="text" 
                               id="title_format" 
                               name="title_format" 
                               value="<?php echo esc_attr($settings['title_format'] ?? '%title% - %site_name%'); ?>" 
                               class="regular-text xyseo-pro-form-input" />
                        <p class="description"><?php esc_html_e('可用标签: %title%, %site_name%, %category%, %date%', 'xyseo-pro'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th>
                        <label for="description_format"><?php esc_html_e('描述格式', 'xyseo-pro'); ?></label>
                    </th>
                    <td>
                        <textarea id="description_format" 
                                  name="description_format" 
                                  class="large-text xyseo-pro-form-input" 
                                  rows="2"><?php echo esc_textarea($settings['description_format'] ?? '%excerpt%'); ?></textarea>
                        <p class="description"><?php esc_html_e('可用标签: %excerpt%, %content%', 'xyseo-pro'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th>
                        <label for="meta_title_length"><?php esc_html_e('标题最大长度', 'xyseo-pro'); ?></label>
                    </th>
                    <td>
                        <input type="number" 
                               id="meta_title_length" 
                               name="meta_title_length" 
                               value="<?php echo esc_attr($settings['meta_title_length'] ?? 60); ?>" 
                               min="30" 
                               max="100" 
                               class="small-text xyseo-pro-form-input" />
                        <p class="description"><?php esc_html_e('标题的最大字符数（推荐60）', 'xyseo-pro'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th>
                        <label for="meta_description_length"><?php esc_html_e('描述最大长度', 'xyseo-pro'); ?></label>
                    </th>
                    <td>
                        <input type="number" 
                               id="meta_description_length" 
                               name="meta_description_length" 
                               value="<?php echo esc_attr($settings['meta_description_length'] ?? 160); ?>" 
                               min="100" 
                               max="300" 
                               class="small-text xyseo-pro-form-input" />
                        <p class="description"><?php esc_html_e('描述的最大字符数（推荐160）', 'xyseo-pro'); ?></p>
                    </td>
                </tr>
            </table>

            <p class="submit">
                <button type="button" 
                        class="button button-primary xyseo-pro-btn xyseo-pro-btn-success xyseo-pro-save-settings" 
                        data-action="xyseo_pro_save_metadata_settings"
                        data-form="xyseo-metadata-settings-form">
                    <?php esc_html_e('保存元数据设置', 'xyseo-pro'); ?>
                </button>
            </p>
        </form>
    </div>


    <!-- 结构化数据设置 -->
    <div class="xyseo-pro-card">
        <h2><?php esc_html_e('结构化数据 (Schema.org)', 'xyseo-pro'); ?></h2>
        <form id="xyseo-schema-settings-form">
            <table class="form-table">
                <tr>
                    <th>
                        <label><?php esc_html_e('启用结构化数据', 'xyseo-pro'); ?></label>
                    </th>
                    <td>
                        <label class="xyseo-pro-switch">
                            <input type="checkbox" 
                                   name="enable_schema" 
                                   value="1" 
                                   <?php checked(isset($settings['enable_schema']) && $settings['enable_schema']); ?> />
                            <span class="xyseo-pro-switch-slider"></span>
                        </label>
                        <p class="description"><?php esc_html_e('在页面中输出Schema.org结构化数据，帮助搜索引擎更好地理解内容', 'xyseo-pro'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th>
                        <label><?php esc_html_e('组织信息Schema', 'xyseo-pro'); ?></label>
                    </th>
                    <td>
                        <label class="xyseo-pro-switch">
                            <input type="checkbox" 
                                   name="schema_organization" 
                                   value="1" 
                                   <?php checked(isset($settings['schema_organization']) && $settings['schema_organization']); ?> />
                            <span class="xyseo-pro-switch-slider"></span>
                        </label>
                        <p class="description"><?php esc_html_e('输出Organization结构化数据', 'xyseo-pro'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th>
                        <label><?php esc_html_e('面包屑Schema', 'xyseo-pro'); ?></label>
                    </th>
                    <td>
                        <label class="xyseo-pro-switch">
                            <input type="checkbox" 
                                   name="schema_breadcrumb" 
                                   value="1" 
                                   <?php checked(isset($settings['schema_breadcrumb']) && $settings['schema_breadcrumb']); ?> />
                            <span class="xyseo-pro-switch-slider"></span>
                        </label>
                        <p class="description"><?php esc_html_e('输出BreadcrumbList面包屑导航结构化数据', 'xyseo-pro'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th>
                        <label for="organization_logo"><?php esc_html_e('组织Logo', 'xyseo-pro'); ?></label>
                    </th>
                    <td>
                        <input type="text" 
                               id="organization_logo" 
                               name="organization_logo" 
                               value="<?php echo esc_attr($settings['organization_logo'] ?? ''); ?>" 
                               class="large-text xyseo-pro-form-input" />
                        <button type="button" class="button xyseo-pro-btn xyseo-pro-btn-sm" onclick="xyseo_pro_upload_image('organization_logo')">
                            <?php esc_html_e('选择图片', 'xyseo-pro'); ?>
                        </button>
                        <p class="description"><?php esc_html_e('组织/公司Logo图片URL', 'xyseo-pro'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th>
                        <label for="contact_email"><?php esc_html_e('联系邮箱', 'xyseo-pro'); ?></label>
                    </th>
                    <td>
                        <input type="email" 
                               id="contact_email" 
                               name="contact_email" 
                               value="<?php echo esc_attr($settings['contact_email'] ?? ''); ?>" 
                               class="regular-text xyseo-pro-form-input" />
                    </td>
                </tr>
                <tr>
                    <th>
                        <label for="contact_phone"><?php esc_html_e('联系电话', 'xyseo-pro'); ?></label>
                    </th>
                    <td>
                        <input type="text" 
                               id="contact_phone" 
                               name="contact_phone" 
                               value="<?php echo esc_attr($settings['contact_phone'] ?? ''); ?>" 
                               class="regular-text xyseo-pro-form-input" />
                    </td>
                </tr>
            </table>
            
            <h3><?php esc_html_e('社交媒体链接', 'xyseo-pro'); ?></h3>
            <p class="description" style="margin-bottom: 15px;"><?php esc_html_e('填写您的社交媒体主页链接，将添加到Organization结构化数据中', 'xyseo-pro'); ?></p>
            <table class="form-table">
                <tr>
                    <th><label for="social_weibo"><?php esc_html_e('微博', 'xyseo-pro'); ?></label></th>
                    <td>
                        <input type="url" id="social_weibo" name="social_weibo" value="<?php echo esc_attr($settings['social_weibo'] ?? ''); ?>" class="regular-text xyseo-pro-form-input" placeholder="https://weibo.com/yourpage" />
                    </td>
                </tr>
                <tr>
                    <th><label for="social_facebook"><?php esc_html_e('Facebook', 'xyseo-pro'); ?></label></th>
                    <td>
                        <input type="url" id="social_facebook" name="social_facebook" value="<?php echo esc_attr($settings['social_facebook'] ?? ''); ?>" class="regular-text xyseo-pro-form-input" placeholder="https://facebook.com/yourpage" />
                    </td>
                </tr>
                <tr>
                    <th><label for="social_twitter"><?php esc_html_e('Twitter/X', 'xyseo-pro'); ?></label></th>
                    <td>
                        <input type="url" id="social_twitter" name="social_twitter" value="<?php echo esc_attr($settings['social_twitter'] ?? ''); ?>" class="regular-text xyseo-pro-form-input" placeholder="https://twitter.com/yourpage" />
                    </td>
                </tr>
                <tr>
                    <th><label for="social_youtube"><?php esc_html_e('YouTube', 'xyseo-pro'); ?></label></th>
                    <td>
                        <input type="url" id="social_youtube" name="social_youtube" value="<?php echo esc_attr($settings['social_youtube'] ?? ''); ?>" class="regular-text xyseo-pro-form-input" placeholder="https://youtube.com/c/yourchannel" />
                    </td>
                </tr>
                <tr>
                    <th><label for="social_linkedin"><?php esc_html_e('LinkedIn', 'xyseo-pro'); ?></label></th>
                    <td>
                        <input type="url" id="social_linkedin" name="social_linkedin" value="<?php echo esc_attr($settings['social_linkedin'] ?? ''); ?>" class="regular-text xyseo-pro-form-input" placeholder="https://linkedin.com/company/yourcompany" />
                    </td>
                </tr>
            </table>

            <p class="submit">
                <button type="button" 
                        class="button button-primary xyseo-pro-btn xyseo-pro-btn-success xyseo-pro-save-settings" 
                        data-action="xyseo_pro_save_schema_settings"
                        data-form="xyseo-schema-settings-form">
                    <?php esc_html_e('保存结构化数据设置', 'xyseo-pro'); ?>
                </button>
            </p>
        </form>
    </div>

    <!-- 死链检测设置 -->
    <div class="xyseo-pro-card">
        <h2><?php esc_html_e('死链检测', 'xyseo-pro'); ?></h2>
        <form id="xyseo-linkchecker-settings-form">
            <table class="form-table">
                <tr>
                    <th>
                        <label><?php esc_html_e('启用死链检测', 'xyseo-pro'); ?></label>
                    </th>
                    <td>
                        <label class="xyseo-pro-switch">
                            <input type="checkbox" 
                                   name="enable_link_checker" 
                                   value="1" 
                                   <?php checked(isset($settings['enable_link_checker']) && $settings['enable_link_checker']); ?> />
                            <span class="xyseo-pro-switch-slider"></span>
                        </label>
                        <p class="description"><?php esc_html_e('自动检测文章中的死链接', 'xyseo-pro'); ?></p>
                    </td>
                </tr>
            </table>

            <p class="submit">
                <button type="button" 
                        class="button button-primary xyseo-pro-btn xyseo-pro-btn-success xyseo-pro-save-settings" 
                        data-action="xyseo_pro_save_linkchecker_settings"
                        data-form="xyseo-linkchecker-settings-form">
                    <?php esc_html_e('保存死链检测设置', 'xyseo-pro'); ?>
                </button>
                <a href="<?php echo admin_url('admin.php?page=xyseo-pro-broken-links'); ?>" class="button xyseo-pro-btn">
                    <?php esc_html_e('查看死链报告', 'xyseo-pro'); ?>
                </a>
            </p>
        </form>
    </div>

    <!-- 性能设置 -->
    <div class="xyseo-pro-card">
        <h2><?php esc_html_e('性能设置', 'xyseo-pro'); ?></h2>
        <form id="xyseo-performance-settings-form">
            <table class="form-table">
                <tr>
                    <th>
                        <label><?php esc_html_e('启用缓存', 'xyseo-pro'); ?></label>
                    </th>
                    <td>
                        <label class="xyseo-pro-switch">
                            <input type="checkbox" 
                                   name="enable_cache" 
                                   value="1" 
                                   <?php checked(isset($settings['enable_cache']) && $settings['enable_cache']); ?> />
                            <span class="xyseo-pro-switch-slider"></span>
                        </label>
                        <p class="description"><?php esc_html_e('启用缓存以提高性能', 'xyseo-pro'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th>
                        <label for="cache_duration"><?php esc_html_e('缓存时长（秒）', 'xyseo-pro'); ?></label>
                    </th>
                    <td>
                        <input type="number" 
                               id="cache_duration" 
                               name="cache_duration" 
                               value="<?php echo esc_attr($settings['cache_duration'] ?? 3600); ?>" 
                               min="60" 
                               max="86400" 
                               class="small-text xyseo-pro-form-input" />
                        <p class="description"><?php esc_html_e('缓存数据的保留时间（秒）', 'xyseo-pro'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th>
                        <label><?php esc_html_e('启用懒加载', 'xyseo-pro'); ?></label>
                    </th>
                    <td>
                        <label class="xyseo-pro-switch">
                            <input type="checkbox" 
                                   name="enable_lazy_load" 
                                   value="1" 
                                   <?php checked(isset($settings['enable_lazy_load']) && $settings['enable_lazy_load']); ?> />
                            <span class="xyseo-pro-switch-slider"></span>
                        </label>
                        <p class="description"><?php esc_html_e('延迟加载图片和iframe内容', 'xyseo-pro'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th>
                        <label><?php esc_html_e('压缩输出', 'xyseo-pro'); ?></label>
                    </th>
                    <td>
                        <label class="xyseo-pro-switch">
                            <input type="checkbox" 
                                   name="compress_output" 
                                   value="1" 
                                   <?php checked(isset($settings['compress_output']) && $settings['compress_output']); ?> />
                            <span class="xyseo-pro-switch-slider"></span>
                        </label>
                        <p class="description"><?php esc_html_e('压缩HTML输出以减少传输大小', 'xyseo-pro'); ?></p>
                    </td>
                </tr>
            </table>

            <p class="submit">
                <button type="button" 
                        class="button button-primary xyseo-pro-btn xyseo-pro-btn-success xyseo-pro-save-settings" 
                        data-action="xyseo_pro_save_performance_settings"
                        data-form="xyseo-performance-settings-form">
                    <?php esc_html_e('保存性能设置', 'xyseo-pro'); ?>
                </button>
            </p>
        </form>
    </div>

    <!-- 安全设置 -->
    <div class="xyseo-pro-card">
        <h2><?php esc_html_e('安全设置', 'xyseo-pro'); ?></h2>
        <form id="xyseo-security-settings-form">
            <table class="form-table">
                <tr>
                    <th>
                        <label><?php esc_html_e('启用IP限制', 'xyseo-pro'); ?></label>
                    </th>
                    <td>
                        <label class="xyseo-pro-switch">
                            <input type="checkbox" 
                                   name="enable_ip_limit" 
                                   value="1" 
                                   <?php checked(isset($settings['enable_ip_limit']) && $settings['enable_ip_limit']); ?> />
                            <span class="xyseo-pro-switch-slider"></span>
                        </label>
                        <p class="description"><?php esc_html_e('限制API调用频率（基于IP）', 'xyseo-pro'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th>
                        <label for="ip_rate_limit"><?php esc_html_e('IP调用限制（每分钟）', 'xyseo-pro'); ?></label>
                    </th>
                    <td>
                        <input type="number" 
                               id="ip_rate_limit" 
                               name="ip_rate_limit" 
                               value="<?php echo esc_attr($settings['ip_rate_limit'] ?? 60); ?>" 
                               min="10" 
                               max="600" 
                               class="small-text xyseo-pro-form-input" />
                    </td>
                </tr>
                <tr>
                    <th>
                        <label><?php esc_html_e('启用CSRF保护', 'xyseo-pro'); ?></label>
                    </th>
                    <td>
                        <label class="xyseo-pro-switch">
                            <input type="checkbox" 
                                   name="enable_csrf_protection" 
                                   value="1" 
                                   <?php checked(isset($settings['enable_csrf_protection']) && $settings['enable_csrf_protection']); ?> />
                            <span class="xyseo-pro-switch-slider"></span>
                        </label>
                        <p class="description"><?php esc_html_e('防止跨站请求伪造攻击', 'xyseo-pro'); ?></p>
                    </td>
                </tr>
            </table>

            <p class="submit">
                <button type="button" 
                        class="button button-primary xyseo-pro-btn xyseo-pro-btn-success xyseo-pro-save-settings" 
                        data-action="xyseo_pro_save_security_settings"
                        data-form="xyseo-security-settings-form">
                    <?php esc_html_e('保存安全设置', 'xyseo-pro'); ?>
                </button>
            </p>
        </form>
    </div>

    <!-- 调试设置 -->
    <div class="xyseo-pro-card">
        <h2><?php esc_html_e('调试设置', 'xyseo-pro'); ?></h2>
        <form id="xyseo-debug-settings-form">
            <table class="form-table">
                <tr>
                    <th>
                        <label><?php esc_html_e('启用调试模式', 'xyseo-pro'); ?></label>
                    </th>
                    <td>
                        <label class="xyseo-pro-switch">
                            <input type="checkbox" 
                                   name="enable_debug" 
                                   value="1" 
                                   <?php checked(isset($settings['enable_debug']) && $settings['enable_debug']); ?> />
                            <span class="xyseo-pro-switch-slider"></span>
                        </label>
                        <p class="description"><?php esc_html_e('显示详细的错误和调试信息（仅用于开发）', 'xyseo-pro'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th>
                        <label><?php esc_html_e('启用日志记录', 'xyseo-pro'); ?></label>
                    </th>
                    <td>
                        <label class="xyseo-pro-switch">
                            <input type="checkbox" 
                                   name="enable_logging" 
                                   value="1" 
                                   <?php checked(isset($settings['enable_logging']) && $settings['enable_logging']); ?> />
                            <span class="xyseo-pro-switch-slider"></span>
                        </label>
                        <p class="description"><?php esc_html_e('记录详细的操作日志', 'xyseo-pro'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th>
                        <label><?php esc_html_e('启用性能监控', 'xyseo-pro'); ?></label>
                    </th>
                    <td>
                        <label class="xyseo-pro-switch">
                            <input type="checkbox" 
                                   name="enable_performance_monitor" 
                                   value="1" 
                                   <?php checked(isset($settings['enable_performance_monitor']) && $settings['enable_performance_monitor']); ?> />
                            <span class="xyseo-pro-switch-slider"></span>
                        </label>
                        <p class="description"><?php esc_html_e('监控插件性能和资源使用', 'xyseo-pro'); ?></p>
                    </td>
                </tr>
            </table>

            <p class="submit">
                <button type="button" 
                        class="button button-primary xyseo-pro-btn xyseo-pro-btn-success xyseo-pro-save-settings" 
                        data-action="xyseo_pro_save_debug_settings"
                        data-form="xyseo-debug-settings-form">
                    <?php esc_html_e('保存调试设置', 'xyseo-pro'); ?>
                </button>
            </p>
        </form>
    </div>

    <!-- 自动清理设置 -->
    <div class="xyseo-pro-card">
        <h2><?php esc_html_e('自动清理设置', 'xyseo-pro'); ?></h2>
        <form id="xyseo-cleanup-settings-form">
            <table class="form-table">
                <tr>
                    <th>
                        <label><?php esc_html_e('启用自动清理', 'xyseo-pro'); ?></label>
                    </th>
                    <td>
                        <label class="xyseo-pro-switch">
                            <input type="checkbox" 
                                   name="cleanup_old_logs" 
                                   value="1" 
                                   <?php checked(isset($settings['cleanup_old_logs']) && $settings['cleanup_old_logs']); ?> />
                            <span class="xyseo-pro-switch-slider"></span>
                        </label>
                        <p class="description"><?php esc_html_e('自动清理过期的推送日志、蜘蛛日志和流量记录', 'xyseo-pro'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th>
                        <label for="cleanup_days"><?php esc_html_e('保留天数', 'xyseo-pro'); ?></label>
                    </th>
                    <td>
                        <input type="number" 
                               id="cleanup_days" 
                               name="cleanup_days" 
                               value="<?php echo esc_attr($settings['cleanup_days'] ?? 30); ?>" 
                               min="7" 
                               max="365" 
                               class="small-text xyseo-pro-form-input" />
                        <p class="description"><?php esc_html_e('保留最近多少天的日志数据（7-365天）', 'xyseo-pro'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th>
                        <label for="cleanup_frequency"><?php esc_html_e('清理频率', 'xyseo-pro'); ?></label>
                    </th>
                    <td>
                        <select id="cleanup_frequency" name="cleanup_frequency" class="xyseo-pro-form-input">
                            <option value="daily" <?php selected($settings['cleanup_frequency'] ?? 'weekly', 'daily'); ?>><?php esc_html_e('每天', 'xyseo-pro'); ?></option>
                            <option value="weekly" <?php selected($settings['cleanup_frequency'] ?? 'weekly', 'weekly'); ?>><?php esc_html_e('每周', 'xyseo-pro'); ?></option>
                            <option value="monthly" <?php selected($settings['cleanup_frequency'] ?? 'weekly', 'monthly'); ?>><?php esc_html_e('每月', 'xyseo-pro'); ?></option>
                        </select>
                        <p class="description"><?php esc_html_e('自动清理任务的执行频率', 'xyseo-pro'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th>
                        <label><?php esc_html_e('清理状态', 'xyseo-pro'); ?></label>
                    </th>
                    <td>
                        <?php
                        // 获取下次清理时间
                        $next_cleanup = wp_next_scheduled('xyseo_pro_cleanup_task');
                        if ($next_cleanup) {
                            $next_time = date_i18n('Y-m-d H:i:s', $next_cleanup);
                            echo '<span class="xyseo-pro-status-badge xyseo-pro-status-success">' . esc_html__('已启用', 'xyseo-pro') . '</span>';
                            echo '<p class="description">' . sprintf(esc_html__('下次清理时间: %s', 'xyseo-pro'), $next_time) . '</p>';
                        } else {
                            echo '<span class="xyseo-pro-status-badge xyseo-pro-status-warning">' . esc_html__('未调度', 'xyseo-pro') . '</span>';
                            echo '<p class="description">' . esc_html__('清理任务尚未调度，保存设置后将自动启用', 'xyseo-pro') . '</p>';
                        }
                        ?>
                    </td>
                </tr>
            </table>

            <p class="submit">
                <button type="button" 
                        class="button button-primary xyseo-pro-btn xyseo-pro-btn-success xyseo-pro-save-settings" 
                        data-action="xyseo_pro_save_cleanup_settings"
                        data-form="xyseo-cleanup-settings-form">
                    <?php esc_html_e('保存清理设置', 'xyseo-pro'); ?>
                </button>
                <button type="button" 
                        class="xyseo-pro-btn xyseo-pro-btn-warning" 
                        id="xyseo-run-cleanup-now-btn">
                    <?php esc_html_e('立即执行清理', 'xyseo-pro'); ?>
                </button>
            </p>
        </form>
    </div>

    <!-- 数据管理 -->
    <div class="xyseo-pro-card">
        <h2><?php esc_html_e('数据管理', 'xyseo-pro'); ?></h2>
        <div style="display: flex; gap: 12px; flex-wrap: wrap;">
            <button type="button" 
                    class="xyseo-pro-btn xyseo-pro-btn-warning" 
                    id="xyseo-clear-cache-btn">
                <?php esc_html_e('清除缓存', 'xyseo-pro'); ?>
            </button>
            <button type="button" 
                    class="xyseo-pro-btn xyseo-pro-btn-warning" 
                    id="xyseo-clear-logs-btn">
                <?php esc_html_e('清除旧日志', 'xyseo-pro'); ?>
            </button>
            <button type="button" 
                    class="xyseo-pro-btn xyseo-pro-btn-secondary" 
                    id="xyseo-export-data-btn">
                <?php esc_html_e('导出数据', 'xyseo-pro'); ?>
            </button>
            <button type="button" 
                    class="xyseo-pro-btn xyseo-pro-btn-danger" 
                    id="xyseo-reset-settings-btn">
                <?php esc_html_e('重置所有设置', 'xyseo-pro'); ?>
            </button>
        </div>
    </div>
</div>

<script type="text/javascript">
jQuery(document).ready(function($) {
    // 使用全局 nonce
    var settingsNonce = xyseo_pro_admin.nonce;
    
    // 上传图片
    window.xyseo_pro_upload_image = function(field_id) {
        var custom_uploader = wp.media({
            title: '<?php echo esc_js(__('选择图片', 'xyseo-pro')); ?>',
            button: { text: '<?php echo esc_js(__('使用此图片', 'xyseo-pro')); ?>' },
            multiple: false
        });

        custom_uploader.on('select', function() {
            var attachment = custom_uploader.state().get('selection').first().toJSON();
            $('#' + field_id).val(attachment.url);
        });

        custom_uploader.open();
    };

    // 保存设置通用处理
    $(document).on('click', '.xyseo-pro-save-settings', function() {
        var $btn = $(this);
        var action = $btn.data('action');
        var formId = $btn.data('form');
        var $form = $('#' + formId);
        var originalText = $btn.text();
        
        // 收集表单数据
        var formData = $form.serializeArray();
        formData.push({ name: 'action', value: action });
        formData.push({ name: 'nonce', value: settingsNonce });
        
        // 处理复选框（未选中的不会被序列化）
        $form.find('input[type="checkbox"]').each(function() {
            var name = $(this).attr('name');
            var exists = formData.some(function(item) { return item.name === name; });
            if (!exists) {
                formData.push({ name: name, value: '0' });
            }
        });
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: formData,
            beforeSend: function() {
                $btn.prop('disabled', true).text('<?php echo esc_js(__('保存中...', 'xyseo-pro')); ?>');
            },
            success: function(response) {
                if (response.success) {
                    xyseo_show_notice('success', response.data.message);
                } else {
                    xyseo_show_notice('error', response.data.message || '<?php echo esc_js(__('保存失败', 'xyseo-pro')); ?>');
                }
            },
            error: function() {
                xyseo_show_notice('error', '<?php echo esc_js(__('网络错误，请重试', 'xyseo-pro')); ?>');
            },
            complete: function() {
                $btn.prop('disabled', false).text(originalText);
            }
        });
    });

    // 清除缓存
    $('#xyseo-clear-cache-btn').on('click', function() {
        if (!confirm('<?php echo esc_js(__('确定要清除所有缓存吗？', 'xyseo-pro')); ?>')) {
            return;
        }
        
        var $btn = $(this);
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'xyseo_pro_clear_cache',
                nonce: settingsNonce
            },
            beforeSend: function() {
                $btn.prop('disabled', true);
            },
            success: function(response) {
                if (response.success) {
                    xyseo_show_notice('success', response.data.message);
                } else {
                    xyseo_show_notice('error', response.data.message);
                }
            },
            complete: function() {
                $btn.prop('disabled', false);
            }
        });
    });

    // 清除旧日志
    $('#xyseo-clear-logs-btn').on('click', function() {
        var cleanupDays = $('#cleanup_days').val() || 30;
        if (!confirm('<?php echo esc_js(__('确定要清除', 'xyseo-pro')); ?>' + cleanupDays + '<?php echo esc_js(__('天前的日志吗？', 'xyseo-pro')); ?>')) {
            return;
        }
        
        var $btn = $(this);
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'xyseo_pro_clear_old_logs',
                days: cleanupDays,
                nonce: settingsNonce
            },
            beforeSend: function() {
                $btn.prop('disabled', true);
            },
            success: function(response) {
                if (response.success) {
                    xyseo_show_notice('success', response.data.message);
                } else {
                    xyseo_show_notice('error', response.data.message);
                }
            },
            complete: function() {
                $btn.prop('disabled', false);
            }
        });
    });

    // 立即执行清理
    $('#xyseo-run-cleanup-now-btn').on('click', function() {
        var cleanupDays = $('#cleanup_days').val() || 30;
        if (!confirm('<?php echo esc_js(__('确定要立即执行清理吗？将删除', 'xyseo-pro')); ?>' + cleanupDays + '<?php echo esc_js(__('天前的所有日志数据。', 'xyseo-pro')); ?>')) {
            return;
        }
        
        var $btn = $(this);
        var originalText = $btn.text();
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'xyseo_pro_run_cleanup_now',
                nonce: settingsNonce
            },
            beforeSend: function() {
                $btn.prop('disabled', true).text('<?php echo esc_js(__('清理中...', 'xyseo-pro')); ?>');
            },
            success: function(response) {
                if (response.success) {
                    xyseo_show_notice('success', response.data.message);
                } else {
                    xyseo_show_notice('error', response.data.message || '<?php echo esc_js(__('清理失败', 'xyseo-pro')); ?>');
                }
            },
            error: function() {
                xyseo_show_notice('error', '<?php echo esc_js(__('网络错误，请重试', 'xyseo-pro')); ?>');
            },
            complete: function() {
                $btn.prop('disabled', false).text(originalText);
            }
        });
    });

    // 导出数据
    $('#xyseo-export-data-btn').on('click', function() {
        var $btn = $(this);
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'xyseo_pro_export_data',
                nonce: settingsNonce
            },
            beforeSend: function() {
                $btn.prop('disabled', true);
            },
            success: function(response) {
                if (response.success) {
                    window.location.href = response.data.url;
                    xyseo_show_notice('success', response.data.message);
                } else {
                    xyseo_show_notice('error', response.data.message);
                }
            },
            complete: function() {
                $btn.prop('disabled', false);
            }
        });
    });

    // 重置设置
    $('#xyseo-reset-settings-btn').on('click', function() {
        if (!confirm('<?php echo esc_js(__('确定要重置所有设置吗？此操作不可撤销！', 'xyseo-pro')); ?>')) {
            return;
        }
        
        var $btn = $(this);
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'xyseo_pro_reset_settings',
                nonce: settingsNonce
            },
            beforeSend: function() {
                $btn.prop('disabled', true);
            },
            success: function(response) {
                if (response.success) {
                    xyseo_show_notice('success', response.data.message);
                    setTimeout(function() {
                        location.reload();
                    }, 1000);
                } else {
                    xyseo_show_notice('error', response.data.message);
                }
            },
            complete: function() {
                $btn.prop('disabled', false);
            }
        });
    });

    // 显示通知
    function xyseo_show_notice(type, message) {
        var noticeClass = type === 'success' ? 'xyseo-pro-notice-success' : 'xyseo-pro-notice-error';
        var notice = $('<div class="xyseo-pro-notice ' + noticeClass + ' xyseo-pro-animate-fadeIn">' + message + '</div>');
        
        $('.xyseo-pro-notice').not('.xyseo-pro-notice-info').remove();
        $('.wrap h1').after(notice);
        
        setTimeout(function() {
            notice.fadeOut(300, function() {
                $(this).remove();
            });
        }, 3000);
    }
});
</script>
