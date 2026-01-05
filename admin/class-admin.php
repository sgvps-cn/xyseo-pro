<?php
defined('ABSPATH') || exit;

class XYSEO_Pro_Admin {
    
    private static $instance = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function initialize() {
        add_action('admin_menu', array($this, 'setup_admin_menu'));
        add_action('admin_init', array($this, 'handle_form_submission'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_assets'));
        add_filter('plugin_action_links_' . XYSEO_PRO_PLUGIN_BASENAME, array($this, 'add_plugin_action_links'));
        
        add_action('wp_ajax_xyseo_pro_save_basic_settings', array($this, 'ajax_save_basic_settings'));
        add_action('wp_ajax_xyseo_pro_save_metadata_settings', array($this, 'ajax_save_metadata_settings'));
        add_action('wp_ajax_xyseo_pro_save_performance_settings', array($this, 'ajax_save_performance_settings'));
        add_action('wp_ajax_xyseo_pro_save_security_settings', array($this, 'ajax_save_security_settings'));
        add_action('wp_ajax_xyseo_pro_save_debug_settings', array($this, 'ajax_save_debug_settings'));
        add_action('wp_ajax_xyseo_pro_clear_cache', array($this, 'ajax_clear_cache'));
        add_action('wp_ajax_xyseo_pro_clear_old_logs', array($this, 'ajax_clear_old_logs'));
        add_action('wp_ajax_xyseo_pro_save_cleanup_settings', array($this, 'ajax_save_cleanup_settings'));
        add_action('wp_ajax_xyseo_pro_run_cleanup_now', array($this, 'ajax_run_cleanup_now'));
        add_action('wp_ajax_xyseo_pro_export_data', array($this, 'ajax_export_data'));
        add_action('wp_ajax_xyseo_pro_reset_settings', array($this, 'ajax_reset_settings'));
        add_action('wp_ajax_xyseo_pro_get_chart_data', array($this, 'ajax_get_chart_data'));
        add_action('wp_ajax_xyseo_pro_refresh_ads', array($this, 'ajax_refresh_ads'));
        add_action('wp_ajax_xyseo_pro_check_update', array($this, 'ajax_check_update'));
        add_action('wp_ajax_xyseo_pro_do_update', array($this, 'ajax_do_update'));
        add_action('wp_ajax_xyseo_pro_save_linkchecker_settings', array($this, 'ajax_save_linkchecker_settings'));
        add_action('wp_ajax_xyseo_pro_save_schema_settings', array($this, 'ajax_save_schema_settings'));
        add_action('wp_ajax_xyseo_pro_regenerate_sitemap', array($this, 'ajax_regenerate_sitemap'));
        add_action('wp_ajax_xyseo_pro_clear_sitemap_cache', array($this, 'ajax_clear_sitemap_cache'));
        // [修复 M7] 添加安全的导出文件下载处理
        add_action('wp_ajax_xyseo_pro_download_export', array($this, 'ajax_download_export'));
        // [新增] 手动刷新时区
        add_action('wp_ajax_xyseo_pro_refresh_timezone', array($this, 'ajax_refresh_timezone'));
        // [新增] 百度推送诊断
        add_action('wp_ajax_xyseo_pro_diagnose_baidu', array($this, 'ajax_diagnose_baidu'));
    }

    /**
     * [新增] AJAX手动刷新时区
     * 清除时区缓存，重新根据IP获取时区
     */
    public function ajax_refresh_timezone() {
        check_ajax_referer('xyseo_pro_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('权限不足', 'xyseo-pro')));
        }
        
        // 清除时区缓存
        delete_transient('xyseo_pro_auto_timezone');
        
        // 获取服务器公网IP
        $plugin = XYSEO_Pro_Plugin::get_instance();
        
        // 使用反射调用私有方法获取IP和时区
        $server_ip = '';
        $timezone_from_ip = '';
        
        // 尝试获取公网IP
        $ip_services = array(
            'https://api.ipify.org',
            'https://icanhazip.com',
            'https://ipecho.net/plain'
        );
        
        foreach ($ip_services as $service) {
            $response = wp_remote_get($service, array(
                'timeout' => 5,
                'sslverify' => false
            ));
            
            if (!is_wp_error($response)) {
                $ip = trim(wp_remote_retrieve_body($response));
                if (filter_var($ip, FILTER_VALIDATE_IP)) {
                    $server_ip = $ip;
                    break;
                }
            }
        }
        
        // 通过IP获取时区
        if (!empty($server_ip)) {
            $response = wp_remote_get('http://ip-api.com/json/' . $server_ip . '?fields=timezone,city,country', array(
                'timeout' => 5,
                'sslverify' => false
            ));
            
            if (!is_wp_error($response)) {
                $body = wp_remote_retrieve_body($response);
                $data = json_decode($body, true);
                if (!empty($data['timezone'])) {
                    $timezone_from_ip = $data['timezone'];
                    // 设置时区
                    date_default_timezone_set($timezone_from_ip);
                    // 缓存时区
                    set_transient('xyseo_pro_auto_timezone', $timezone_from_ip, DAY_IN_SECONDS);
                }
            }
        }
        
        // 获取当前时区
        $current_timezone = date_default_timezone_get();
        $current_time = date('Y-m-d H:i:s');
        
        wp_send_json_success(array(
            'message' => __('时区已刷新', 'xyseo-pro'),
            'server_ip' => $server_ip,
            'timezone' => $current_timezone,
            'timezone_from_ip' => $timezone_from_ip,
            'current_time' => $current_time
        ));
    }

    /**
     * [新增] 百度推送配置诊断
     * 检测推送配置是否正确，并提供修复建议
     */
    public function ajax_diagnose_baidu() {
        check_ajax_referer('xyseo_pro_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('权限不足', 'xyseo-pro')));
        }
        
        $settings = get_option('xyseo_pro_settings', array());
        $pusher = XYSEO_Pro_Pusher::get_instance();
        
        // 获取配置信息
        $wordpress_url = XYSEO_Pro_Common::get_domain(true);
        $api_url = !empty($settings['baidu_api_url']) ? $settings['baidu_api_url'] : '';
        $push_enabled = !empty($settings['enable_baidu_push']);
        
        // 检测接口地址是否配置
        $has_api_url = !empty($api_url);
        $api_url_valid = $has_api_url && $pusher->validate_baidu_api_url($api_url);
        
        // 从API URL中提取站点URL
        $push_site_url = $has_api_url ? $pusher->get_site_from_api_url($api_url) : '';
        
        // 建议列表
        $suggestions = array();
        
        // 调试信息
        $debug_info = array(
            'raw_api_url' => $api_url,
            'decoded_api_url' => urldecode($api_url),
            'push_site_url_raw' => $push_site_url,
            'push_site_url_decoded' => urldecode($push_site_url),
            'api_url_contains_encoded' => (strpos($api_url, '%') !== false) ? '是 (URL被编码了!)' : '否',
            'site_param_contains_encoded' => (strpos($push_site_url, '%') !== false) ? '是 (site参数被编码了!)' : '否'
        );
        
        if (!$has_api_url) {
            $suggestions[] = '请先配置百度推送完整接口地址';
        } elseif (!$api_url_valid) {
            $suggestions[] = '接口地址格式错误，请确保包含site和token参数';
            $suggestions[] = '正确格式示例: http://data.zz.baidu.com/urls?site=https://xxx.com&token=xxxxxx';
        }
        
        if (!$push_enabled && $has_api_url) {
            $suggestions[] = '已配置接口地址但未启用推送，请启用百度推送';
        }
        
        // 测试推送（仅当接口地址有效时）
        $test_result = null;
        $actual_request_body = '';
        $test_url = '';
        
        if ($api_url_valid) {
            // 直接使用百度站点URL构建测试URL
            $push_site_decoded = urldecode($push_site_url);
            // 确保站点URL末尾没有斜杠，然后添加测试路径
            $test_url = rtrim($push_site_decoded, '/') . '/';
            
            // 请求体
            $actual_request_body = $test_url;
            
            // 记录请求详情
            $debug_info['request_url'] = $api_url;
            $debug_info['request_body'] = $test_url;
            $debug_info['request_headers'] = array(
                'Content-Type' => 'text/plain; charset=utf-8',
                'User-Agent' => 'XYSEO Pro/' . XYSEO_PRO_VERSION
            );
            
            $response = wp_remote_post($api_url, array(
                'timeout' => 10,
                'sslverify' => false,
                'headers' => array(
                    'Content-Type' => 'text/plain; charset=utf-8',
                    'User-Agent' => 'XYSEO Pro/' . XYSEO_PRO_VERSION
                ),
                'body' => $test_url
            ));
            
            if (is_wp_error($response)) {
                $test_result = array(
                    'success' => false,
                    'message' => '网络错误: ' . $response->get_error_message()
                );
                $debug_info['error_type'] = 'wp_error';
                $debug_info['error_message'] = $response->get_error_message();
            } else {
                $code = wp_remote_retrieve_response_code($response);
                $body = wp_remote_retrieve_body($response);
                $headers = wp_remote_retrieve_headers($response);
                $data = json_decode($body, true);
                
                // 记录完整响应
                $debug_info['response_code'] = $code;
                $debug_info['response_body'] = $body;
                $debug_info['response_headers'] = is_object($headers) ? $headers->getAll() : (array)$headers;
                
                if ($code >= 200 && $code < 300 && $data && isset($data['success']) && $data['success'] > 0) {
                    $test_result = array(
                        'success' => true,
                        'message' => '成功推送，剩余配额: ' . (isset($data['remain']) ? $data['remain'] : '未知')
                    );
                } elseif ($data && isset($data['error']) && in_array($data['error'], array('over_quota', 'over_quota_daily'))) {
                    // over_quota 说明配置是正确的，只是配额用完了
                    $test_result = array(
                        'success' => true,  // 标记为成功，因为配置是正确的
                        'message' => '🎉 配置正确！今日推送配额已用完，明天0点自动重置',
                        'quota_exceeded' => true
                    );
                } else {
                    // 解析错误
                    $error_msg = $pusher->parse_baidu_error($code, $body);
                    $test_result = array(
                        'success' => false,
                        'message' => $error_msg,
                        'raw_response' => $body,
                        'http_code' => $code
                    );
                    
                    // 根据错误添加易懂的建议
                    if ($code === 400) {
                        // 检查具体错误类型
                        if ($data && isset($data['error'])) {
                            if ($data['error'] === 'not_same_site') {
                                $suggestions[] = '❌ 域名不匹配问题';
                                $suggestions[] = '您推送的URL域名与百度站长平台验证的站点不一致';
                            }
                        }
                        $suggestions[] = '📋 解决步骤：';
                        $suggestions[] = '1. 登录百度搜索资源平台 https://ziyuan.baidu.com';
                        $suggestions[] = '2. 进入"用户中心" → "站点管理"，查看已验证的站点';
                        $suggestions[] = '3. 确认站点格式（是否带www、是http还是https）';
                        $suggestions[] = '4. 进入"普通收录" → "API提交"，直接复制完整接口地址';
                        $suggestions[] = '5. 粘贴到本插件设置中保存';
                    } elseif ($code === 401) {
                        $suggestions[] = '❌ Token验证失败';
                        $suggestions[] = '请重新从百度站长平台复制完整的接口地址（包含token参数）';
                    }
                }
            }
        }
        
        // 计算转换后的推送URL示例
        $converted_url = '';
        if ($api_url_valid && !empty($push_site_url)) {
            $push_site_decoded = urldecode($push_site_url);
            $converted_url = $pusher->convert_url_to_baidu_site(home_url('/sample-post/'), $push_site_decoded);
        }
        
        wp_send_json_success(array(
            'wordpress_url' => $wordpress_url,
            'api_url' => $api_url,
            'push_site_url' => urldecode($push_site_url),
            'converted_url' => $converted_url,
            'test_url' => $test_url,
            'actual_request_body' => $actual_request_body,
            'has_api_url' => $has_api_url,
            'api_url_valid' => $api_url_valid,
            'push_enabled' => $push_enabled,
            'test_result' => $test_result,
            'suggestions' => $suggestions,
            'debug_info' => $debug_info
        ));
    }

    /**
     * 保存死链检测设置
     */
    public function ajax_save_linkchecker_settings() {
        check_ajax_referer('xyseo_pro_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('权限不足', 'xyseo-pro')));
        }
        
        $settings = get_option('xyseo_pro_settings', array());
        $settings['enable_link_checker'] = isset($_POST['enable_link_checker']) && $_POST['enable_link_checker'] === '1';
        
        $result = update_option('xyseo_pro_settings', $settings);
        if ($result !== false) {
            wp_send_json_success(array('message' => __('死链检测设置已保存', 'xyseo-pro')));
        } else {
            wp_send_json_error(array('message' => __('保存失败，请重试', 'xyseo-pro')));
        }
    }

    /**
     * 保存Schema结构化数据设置
     */
    public function ajax_save_schema_settings() {
        check_ajax_referer('xyseo_pro_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('权限不足', 'xyseo-pro')));
        }
        
        $settings = get_option('xyseo_pro_settings', array());
        
        // 基本Schema设置
        $settings['enable_schema'] = isset($_POST['enable_schema']) && $_POST['enable_schema'] === '1';
        $settings['schema_organization'] = isset($_POST['schema_organization']) && $_POST['schema_organization'] === '1';
        $settings['schema_breadcrumb'] = isset($_POST['schema_breadcrumb']) && $_POST['schema_breadcrumb'] === '1';
        
        // 组织信息
        $settings['organization_logo'] = isset($_POST['organization_logo']) ? esc_url_raw(wp_unslash($_POST['organization_logo'])) : '';
        $settings['contact_email'] = isset($_POST['contact_email']) ? sanitize_email(wp_unslash($_POST['contact_email'])) : '';
        $settings['contact_phone'] = isset($_POST['contact_phone']) ? sanitize_text_field(wp_unslash($_POST['contact_phone'])) : '';
        
        // 社交媒体链接
        $settings['social_weibo'] = isset($_POST['social_weibo']) ? esc_url_raw(wp_unslash($_POST['social_weibo'])) : '';
        $settings['social_facebook'] = isset($_POST['social_facebook']) ? esc_url_raw(wp_unslash($_POST['social_facebook'])) : '';
        $settings['social_twitter'] = isset($_POST['social_twitter']) ? esc_url_raw(wp_unslash($_POST['social_twitter'])) : '';
        $settings['social_youtube'] = isset($_POST['social_youtube']) ? esc_url_raw(wp_unslash($_POST['social_youtube'])) : '';
        $settings['social_linkedin'] = isset($_POST['social_linkedin']) ? esc_url_raw(wp_unslash($_POST['social_linkedin'])) : '';
        
        $result = update_option('xyseo_pro_settings', $settings);
        if ($result !== false) {
            wp_send_json_success(array('message' => __('结构化数据设置已保存', 'xyseo-pro')));
        } else {
            wp_send_json_error(array('message' => __('保存失败，请重试', 'xyseo-pro')));
        }
    }

    /**
     * AJAX重新生成站点地图
     */
    public function ajax_regenerate_sitemap() {
        check_ajax_referer('xyseo_pro_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('权限不足', 'xyseo-pro')));
        }
        
        $sitemap = XYSEO_Pro_Sitemap::get_instance();
        $result = $sitemap->regenerate();
        
        // 检查返回值，处理生成失败的情况
        if (is_wp_error($result)) {
            wp_send_json_error(array('message' => $result->get_error_message()));
        }
        
        if ($result === false) {
            wp_send_json_error(array('message' => __('站点地图生成失败，请检查文件写入权限', 'xyseo-pro')));
        }
        
        // 返回站点地图信息，便于前端更新显示
        // 检查两个可能的位置
        $upload_dir = wp_upload_dir();
        $sitemap_files = array(
            $upload_dir['basedir'] . '/xyseo-pro/sitemap.xml',  // uploads目录
            ABSPATH . 'sitemap.xml'  // 网站根目录
        );
        
        $sitemap_info = array(
            'last_updated' => __('从未生成', 'xyseo-pro'),
            'urls_count' => 0,
            'file_size' => 0
        );
        
        foreach ($sitemap_files as $sitemap_file) {
            if (file_exists($sitemap_file) && filesize($sitemap_file) > 0) {
                $sitemap_info['last_updated'] = date('Y-m-d H:i:s', filemtime($sitemap_file));
                $sitemap_info['file_size'] = filesize($sitemap_file);
                $content = @file_get_contents($sitemap_file);
                if ($content !== false) {
                    $sitemap_info['urls_count'] = substr_count($content, '<url>');
                }
                break;
            }
        }
        
        wp_send_json_success(array(
            'message' => __('站点地图生成成功', 'xyseo-pro'),
            'sitemap_info' => $sitemap_info
        ));
    }

    /**
     * AJAX清除站点地图缓存
     */
    public function ajax_clear_sitemap_cache() {
        check_ajax_referer('xyseo_pro_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('权限不足', 'xyseo-pro')));
        }
        
        $sitemap = XYSEO_Pro_Sitemap::get_instance();
        $sitemap->clear_sitemap_cache();
        
        wp_send_json_success(array('message' => __('缓存已清除', 'xyseo-pro')));
    }

    /**
     * [修复 M7] AJAX安全下载导出文件
     * 验证权限和nonce后提供文件下载
     */
    public function ajax_download_export() {
        // 验证管理员权限
        if (!current_user_can('manage_options')) {
            wp_die(__('权限不足', 'xyseo-pro'), 403);
        }
        
        $filename = isset($_GET['file']) ? sanitize_file_name($_GET['file']) : '';
        $nonce = isset($_GET['nonce']) ? sanitize_text_field($_GET['nonce']) : '';
        
        // 验证nonce
        if (!wp_verify_nonce($nonce, 'xyseo_pro_download_' . $filename)) {
            wp_die(__('安全验证失败', 'xyseo-pro'), 403);
        }
        
        // 验证文件名格式
        if (empty($filename) || !preg_match('/^xyseo-pro-export-[\d\-]+-[a-zA-Z0-9]+\.json$/', $filename)) {
            wp_die(__('无效的文件名', 'xyseo-pro'), 400);
        }
        
        $upload_dir = wp_upload_dir();
        $filepath = $upload_dir['basedir'] . '/xyseo-pro/exports/' . $filename;
        
        // 验证文件存在
        if (!file_exists($filepath)) {
            wp_die(__('文件不存在或已过期', 'xyseo-pro'), 404);
        }
        
        // 检查文件是否过期
        $file_option = get_option('xyseo_pro_export_file_' . md5($filename));
        if ($file_option && isset($file_option['expiry']) && time() > $file_option['expiry']) {
            // 删除过期文件
            @unlink($filepath);
            delete_option('xyseo_pro_export_file_' . md5($filename));
            wp_die(__('文件已过期', 'xyseo-pro'), 410);
        }
        
        // 设置下载头
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . filesize($filepath));
        header('Cache-Control: no-cache, must-revalidate');
        header('Pragma: no-cache');
        
        // 输出文件内容
        readfile($filepath);
        
        // 下载后删除文件和选项
        @unlink($filepath);
        delete_option('xyseo_pro_export_file_' . md5($filename));
        
        exit;
    }

    public function setup_admin_menu() {
        add_menu_page(
            '星耀云SEO专业版',
            '星耀云SEO',
            'manage_options',
            'xyseo-pro-dashboard',
            array($this, 'render_dashboard_page'),
            'dashicons-search',
            25
        );

        add_submenu_page('xyseo-pro-dashboard', '控制面板', '控制面板', 'manage_options', 'xyseo-pro-dashboard', array($this, 'render_dashboard_page'));
        add_submenu_page('xyseo-pro-dashboard', '推送配置', '推送配置', 'manage_options', 'xyseo-pro-push-config', array($this, 'render_push_config_page'));
        add_submenu_page('xyseo-pro-dashboard', '站点地图', '站点地图', 'manage_options', 'xyseo-pro-sitemap', array($this, 'render_sitemap_page'));
        add_submenu_page('xyseo-pro-dashboard', '内链管理', '内链管理', 'manage_options', 'xyseo-pro-internal-links', array($this, 'render_internal_links_page'));
        add_submenu_page('xyseo-pro-dashboard', '推送记录', '推送记录', 'manage_options', 'xyseo-pro-logs', array($this, 'render_logs_page'));
        add_submenu_page('xyseo-pro-dashboard', '蜘蛛追踪', '蜘蛛追踪', 'manage_options', 'xyseo-pro-spider', array($this, 'render_spider_page'));
        add_submenu_page('xyseo-pro-dashboard', '流量统计', '流量统计', 'manage_options', 'xyseo-pro-traffic', array($this, 'render_traffic_page'));
        add_submenu_page('xyseo-pro-dashboard', '系统设置', '系统设置', 'manage_options', 'xyseo-pro-settings', array($this, 'render_settings_page'));
        add_submenu_page('xyseo-pro-dashboard', 'SEO分析', 'SEO分析', 'manage_options', 'xyseo-pro-seo-analysis', array($this, 'render_seo_analysis_page'));
        add_submenu_page('xyseo-pro-dashboard', '死链检测', '死链检测', 'manage_options', 'xyseo-pro-broken-links', array($this, 'render_broken_links_page'));
    }

    public function enqueue_assets($hook) {
        if (false === strpos($hook, 'xyseo-pro')) {
            return;
        }

        wp_enqueue_style('xyseo-pro-admin-styles', XYSEO_PRO_PLUGIN_URL . 'admin/css/admin.css', array(), XYSEO_PRO_VERSION . '.' . time());
        wp_enqueue_script('chartjs', 'https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js', array(), '4.4.1', true);
        wp_enqueue_script('xyseo-pro-admin-scripts', XYSEO_PRO_PLUGIN_URL . 'admin/js/admin.js', array('jquery', 'chartjs'), XYSEO_PRO_VERSION, true);

        wp_localize_script('xyseo-pro-admin-scripts', 'xyseo_pro_admin', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('xyseo_pro_nonce'),
            'strings' => array(
                'confirm_delete' => __('确定要删除吗？', 'xyseo-pro'),
                'processing' => __('处理中...', 'xyseo-pro'),
                'success' => __('操作成功', 'xyseo-pro'),
                'error' => __('操作失败', 'xyseo-pro')
            )
        ));
    }

    public function handle_form_submission() {
        // 处理推送配置设置
        if (isset($_POST['xyseo_pro_save_settings']) && check_admin_referer('xyseo_pro_settings')) {
            if (!current_user_can('manage_options')) {
                return;
            }
            
            $settings = get_option('xyseo_pro_settings', array());
            // 保存百度推送完整接口地址
            // 注意：不使用esc_url_raw，因为它会编码URL中的参数，导致百度API无法识别
            // 使用sanitize_text_field进行基本清理，保留原始URL格式
            $baidu_api_url = isset($_POST['baidu_api_url']) ? wp_unslash($_POST['baidu_api_url']) : '';
            // 验证是否是有效的百度API URL格式
            if (!empty($baidu_api_url)) {
                // 只允许http和https协议
                if (preg_match('/^https?:\/\/data\.zz\.baidu\.com\/urls\?/', $baidu_api_url)) {
                    $settings['baidu_api_url'] = $baidu_api_url;
                } else {
                    // 如果不是标准百度API格式，尝试基本清理
                    $settings['baidu_api_url'] = filter_var($baidu_api_url, FILTER_SANITIZE_URL);
                }
            } else {
                $settings['baidu_api_url'] = '';
            }
            $settings['enable_baidu_push'] = isset($_POST['enable_baidu_push']);
            $settings['baidu_push_limit'] = isset($_POST['baidu_push_limit']) ? intval($_POST['baidu_push_limit']) : 10;
            $settings['google_api_key'] = isset($_POST['google_api_key']) ? sanitize_text_field(wp_unslash($_POST['google_api_key'])) : '';
            $settings['enable_google_push'] = isset($_POST['enable_google_push']);
            $settings['bing_api_token'] = isset($_POST['bing_api_token']) ? sanitize_text_field(wp_unslash($_POST['bing_api_token'])) : '';
            $settings['enable_bing_push'] = isset($_POST['enable_bing_push']);
            $settings['push_batch_size'] = isset($_POST['push_batch_size']) ? intval($_POST['push_batch_size']) : 10;
            $settings['enable_auto_links'] = isset($_POST['enable_auto_links']);
            $settings['max_links_per_post'] = isset($_POST['max_links_per_post']) ? intval($_POST['max_links_per_post']) : 5;
            $settings['track_spiders'] = isset($_POST['track_spiders']);
            $settings['track_traffic'] = isset($_POST['track_traffic']);
            $settings['traffic_retention_days'] = isset($_POST['traffic_retention_days']) ? intval($_POST['traffic_retention_days']) : 30;
            $settings['auto_image_alt'] = isset($_POST['auto_image_alt']);
            $settings['cleanup_old_logs'] = isset($_POST['cleanup_old_logs']);
            $settings['cleanup_days'] = isset($_POST['cleanup_days']) ? intval($_POST['cleanup_days']) : 30;
            
            update_option('xyseo_pro_settings', $settings);
            add_settings_error('xyseo_pro_settings', 'settings_saved', '设置已保存', 'updated');
            return;
        }
        
        // 处理站点地图设置
        if (isset($_POST['xyseo_pro_save_sitemap_settings']) && check_admin_referer('xyseo_pro_sitemap_settings')) {
            if (!current_user_can('manage_options')) {
                return;
            }
            
            $settings = get_option('xyseo_pro_settings', array());
            $settings['enable_sitemap'] = isset($_POST['enable_sitemap']);
            $settings['sitemap_include_posts'] = isset($_POST['sitemap_include_posts']);
            $settings['sitemap_include_pages'] = isset($_POST['sitemap_include_pages']);
            $settings['sitemap_include_categories'] = isset($_POST['sitemap_include_categories']);
            $settings['sitemap_include_tags'] = isset($_POST['sitemap_include_tags']);
            $settings['sitemap_change_freq'] = isset($_POST['sitemap_change_freq']) ? sanitize_text_field(wp_unslash($_POST['sitemap_change_freq'])) : 'weekly';
            $settings['sitemap_priority'] = isset($_POST['sitemap_priority']) ? floatval($_POST['sitemap_priority']) : 0.5;
            
            update_option('xyseo_pro_settings', $settings);
            add_settings_error('xyseo_pro_settings', 'sitemap_settings_saved', '站点地图设置已保存', 'updated');
            return;
        }
        
        // 处理内链设置
        if (isset($_POST['xyseo_pro_save_internal_links_settings']) && check_admin_referer('xyseo_pro_internal_links_settings')) {
            if (!current_user_can('manage_options')) {
                return;
            }
            
            $settings = get_option('xyseo_pro_settings', array());
            $settings['enable_auto_links'] = isset($_POST['enable_auto_links']);
            $settings['max_links_per_post'] = isset($_POST['max_links_per_post']) ? intval($_POST['max_links_per_post']) : 5;
            $settings['max_same_keyword'] = isset($_POST['max_same_keyword']) ? intval($_POST['max_same_keyword']) : 1;
            $settings['link_nofollow'] = isset($_POST['link_nofollow']);
            $settings['link_new_window'] = isset($_POST['link_new_window']);
            $settings['link_case_sensitive'] = isset($_POST['link_case_sensitive']);
            
            update_option('xyseo_pro_settings', $settings);
            add_settings_error('xyseo_pro_settings', 'internal_links_settings_saved', '内链设置已保存', 'updated');
            return;
        }
        
        // 处理添加关键词
        if (isset($_POST['xyseo_pro_add_keyword']) && check_admin_referer('xyseo_pro_add_keyword')) {
            if (!current_user_can('manage_options')) {
                return;
            }
            
            global $wpdb;
            $db = XYSEO_Pro_Database::get_instance();
            
            $keyword = isset($_POST['new_keyword']) ? sanitize_text_field(wp_unslash($_POST['new_keyword'])) : '';
            $url = isset($_POST['new_keyword_url']) ? esc_url_raw(wp_unslash($_POST['new_keyword_url'])) : '';
            
            if (!empty($keyword) && !empty($url)) {
                $settings = get_option('xyseo_pro_settings', array());
                $wpdb->insert(
                    $db->get_table('keywords'),
                    array(
                        'keyword_text' => $keyword,
                        'target_url' => $url,
                        'open_new_tab' => isset($settings['link_new_window']) && $settings['link_new_window'] ? 1 : 0,
                        'add_nofollow' => isset($settings['link_nofollow']) && $settings['link_nofollow'] ? 1 : 0,
                        'priority_level' => 5,
                        'created_date' => current_time('mysql')
                    ),
                    array('%s', '%s', '%d', '%d', '%d', '%s')
                );
                
                // 清除关键词缓存
                if (class_exists('XYSEO_Pro_Internal_Links')) {
                    XYSEO_Pro_Internal_Links::clear_cache();
                }
                
                add_settings_error('xyseo_pro_settings', 'keyword_added', '关键词已添加', 'updated');
            } else {
                add_settings_error('xyseo_pro_settings', 'keyword_error', '请填写关键词和目标URL', 'error');
            }
            return;
        }
    }

    public function render_dashboard_page() {
        $db = XYSEO_Pro_Database::get_instance();
        $stats = $db->get_table_stats();
        require XYSEO_PRO_PLUGIN_DIR . 'admin/views/dashboard.php';
    }

    public function render_push_config_page() {
        $settings = XYSEO_Pro_Common::get_option();
        require XYSEO_PRO_PLUGIN_DIR . 'admin/views/push-config.php';
    }

    public function render_sitemap_page() {
        $settings = XYSEO_Pro_Common::get_option();
        $sitemap_url = XYSEO_Pro_Sitemap::get_sitemap_url();
        
        // 获取站点地图信息
        $sitemap_info = array(
            'last_updated' => __('从未生成', 'xyseo-pro'),
            'urls_count' => 0,
            'file_size' => 0
        );
        
        // 检查两个可能的位置
        $upload_dir = wp_upload_dir();
        $sitemap_files = array(
            $upload_dir['basedir'] . '/xyseo-pro/sitemap.xml',  // uploads目录
            ABSPATH . 'sitemap.xml'  // 网站根目录
        );
        
        $sitemap_file = null;
        foreach ($sitemap_files as $file) {
            if (file_exists($file) && filesize($file) > 0) {
                $sitemap_file = $file;
                break;
            }
        }
        
        // 如果找到有效的站点地图文件
        if ($sitemap_file) {
            $sitemap_info['last_updated'] = date('Y-m-d H:i:s', filemtime($sitemap_file));
            $sitemap_info['file_size'] = filesize($sitemap_file);
            
            // 统计URL数量
            $content = @file_get_contents($sitemap_file);
            if ($content !== false) {
                $sitemap_info['urls_count'] = substr_count($content, '<url>');
            }
        }
        
        require XYSEO_PRO_PLUGIN_DIR . 'admin/views/sitemap.php';
    }

    public function render_internal_links_page() {
        $settings = XYSEO_Pro_Common::get_option();
        // [重构] 使用内链类获取关键词，不再依赖数据库表
        $internal_links = XYSEO_Pro_Internal_Links::get_instance();
        $keywords = $internal_links->get_keywords();
        require XYSEO_PRO_PLUGIN_DIR . 'admin/views/internal-links.php';
    }

    public function render_logs_page() {
        global $wpdb;
        $db = XYSEO_Pro_Database::get_instance();
        
        $current_page = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
        $per_page = 20;
        $offset = ($current_page - 1) * $per_page;
        $engine_filter = isset($_GET['engine']) ? sanitize_text_field($_GET['engine']) : '';
        
        $where_clause = '';
        $params = array();
        
        if (!empty($engine_filter)) {
            $where_clause = "WHERE engine_name = %s";
            $params[] = $engine_filter;
        }
        
        if (!empty($where_clause)) {
            $total_records = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$db->get_table('push_log')} {$where_clause}", $params));
        } else {
            $total_records = $wpdb->get_var("SELECT COUNT(*) FROM {$db->get_table('push_log')}");
        }

        if (!empty($where_clause)) {
            $logs = $wpdb->get_results($wpdb->prepare("SELECT * FROM {$db->get_table('push_log')} {$where_clause} ORDER BY log_timestamp DESC LIMIT %d OFFSET %d", array_merge($params, array($per_page, $offset))), ARRAY_A);
        } else {
            $logs = $wpdb->get_results($wpdb->prepare("SELECT * FROM {$db->get_table('push_log')} ORDER BY log_timestamp DESC LIMIT %d OFFSET %d", array($per_page, $offset)), ARRAY_A);
        }
        
        $total_pages = ceil($total_records / $per_page);
        require XYSEO_PRO_PLUGIN_DIR . 'admin/views/logs.php';
    }

    public function render_spider_page() {
        $days = isset($_GET['days']) ? max(1, min(90, intval($_GET['days']))) : 7;
        $spider = isset($_GET['spider']) ? sanitize_text_field($_GET['spider']) : '';
        $stats = XYSEO_Pro_Tracker::get_spider_stats($days);
        $logs = XYSEO_Pro_Tracker::get_spider_logs(50, 0, $spider);
        $spider_list = XYSEO_Pro_Tracker::get_spider_list();
        require XYSEO_PRO_PLUGIN_DIR . 'admin/views/spider.php';
    }

    public function render_traffic_page() {
        $days = isset($_GET['days']) ? max(1, min(90, intval($_GET['days']))) : 7;
        $stats = XYSEO_Pro_Tracker::get_traffic_stats($days);
        require XYSEO_PRO_PLUGIN_DIR . 'admin/views/traffic.php';
    }

    public function render_settings_page() {
        $settings = XYSEO_Pro_Common::get_option();
        require XYSEO_PRO_PLUGIN_DIR . 'admin/views/settings.php';
    }

    public function render_seo_analysis_page() {
        require XYSEO_PRO_PLUGIN_DIR . 'admin/views/seo-analysis.php';
    }

    public function render_broken_links_page() {
        require XYSEO_PRO_PLUGIN_DIR . 'admin/views/broken-links.php';
    }

    public function add_plugin_action_links($links) {
        $settings_link = '<a href="' . admin_url('admin.php?page=xyseo-pro-settings') . '">' . __('设置', 'xyseo-pro') . '</a>';
        array_unshift($links, $settings_link);
        return $links;
    }

    public function ajax_save_basic_settings() {
        check_ajax_referer('xyseo_pro_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('权限不足', 'xyseo-pro')));
        }
        
        $settings = get_option('xyseo_pro_settings', array());
        $settings['site_name'] = isset($_POST['site_name']) ? sanitize_text_field(wp_unslash($_POST['site_name'])) : '';
        $settings['site_description'] = isset($_POST['site_description']) ? sanitize_textarea_field(wp_unslash($_POST['site_description'])) : '';
        $settings['site_keywords'] = isset($_POST['site_keywords']) ? sanitize_text_field(wp_unslash($_POST['site_keywords'])) : '';
        $settings['default_og_image'] = isset($_POST['default_og_image']) ? esc_url_raw(wp_unslash($_POST['default_og_image'])) : '';
        $settings['plugin_language'] = isset($_POST['plugin_language']) ? sanitize_text_field(wp_unslash($_POST['plugin_language'])) : 'zh_CN';
        
        $result = update_option('xyseo_pro_settings', $settings);
        if ($result !== false) {
            wp_send_json_success(array('message' => __('基本设置已保存', 'xyseo-pro')));
        } else {
            wp_send_json_error(array('message' => __('保存失败，请重试', 'xyseo-pro')));
        }
    }

    public function ajax_save_metadata_settings() {
        check_ajax_referer('xyseo_pro_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('权限不足', 'xyseo-pro')));
        }
        
        $settings = get_option('xyseo_pro_settings', array());
        $settings['title_format'] = isset($_POST['title_format']) ? sanitize_text_field(wp_unslash($_POST['title_format'])) : '%title% - %site_name%';
        $settings['description_format'] = isset($_POST['description_format']) ? sanitize_textarea_field(wp_unslash($_POST['description_format'])) : '%excerpt%';
        $settings['meta_title_length'] = isset($_POST['meta_title_length']) ? intval($_POST['meta_title_length']) : 60;
        $settings['meta_description_length'] = isset($_POST['meta_description_length']) ? intval($_POST['meta_description_length']) : 160;
        
        $result = update_option('xyseo_pro_settings', $settings);
        if ($result !== false) {
            wp_send_json_success(array('message' => __('元数据设置已保存', 'xyseo-pro')));
        } else {
            wp_send_json_error(array('message' => __('保存失败，请重试', 'xyseo-pro')));
        }
    }

    public function ajax_save_performance_settings() {
        check_ajax_referer('xyseo_pro_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('权限不足', 'xyseo-pro')));
        }
        
        $settings = get_option('xyseo_pro_settings', array());
        $settings['enable_cache'] = isset($_POST['enable_cache']) && $_POST['enable_cache'] === '1';
        $settings['cache_duration'] = isset($_POST['cache_duration']) ? intval($_POST['cache_duration']) : 3600;
        $settings['enable_lazy_load'] = isset($_POST['enable_lazy_load']) && $_POST['enable_lazy_load'] === '1';
        $settings['compress_output'] = isset($_POST['compress_output']) && $_POST['compress_output'] === '1';
        
        $result = update_option('xyseo_pro_settings', $settings);
        if ($result !== false) {
            wp_send_json_success(array('message' => __('性能设置已保存', 'xyseo-pro')));
        } else {
            wp_send_json_error(array('message' => __('保存失败，请重试', 'xyseo-pro')));
        }
    }

    public function ajax_save_security_settings() {
        check_ajax_referer('xyseo_pro_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('权限不足', 'xyseo-pro')));
        }
        
        $settings = get_option('xyseo_pro_settings', array());
        $settings['enable_ip_limit'] = isset($_POST['enable_ip_limit']) && $_POST['enable_ip_limit'] === '1';
        $settings['ip_rate_limit'] = isset($_POST['ip_rate_limit']) ? intval($_POST['ip_rate_limit']) : 60;
        $settings['enable_csrf_protection'] = isset($_POST['enable_csrf_protection']) && $_POST['enable_csrf_protection'] === '1';
        
        $result = update_option('xyseo_pro_settings', $settings);
        if ($result !== false) {
            wp_send_json_success(array('message' => __('安全设置已保存', 'xyseo-pro')));
        } else {
            wp_send_json_error(array('message' => __('保存失败，请重试', 'xyseo-pro')));
        }
    }

    public function ajax_save_debug_settings() {
        check_ajax_referer('xyseo_pro_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('权限不足', 'xyseo-pro')));
        }
        
        $settings = get_option('xyseo_pro_settings', array());
        $settings['enable_debug'] = isset($_POST['enable_debug']) && $_POST['enable_debug'] === '1';
        $settings['enable_logging'] = isset($_POST['enable_logging']) && $_POST['enable_logging'] === '1';
        $settings['enable_performance_monitor'] = isset($_POST['enable_performance_monitor']) && $_POST['enable_performance_monitor'] === '1';
        
        $result = update_option('xyseo_pro_settings', $settings);
        if ($result !== false) {
            wp_send_json_success(array('message' => __('调试设置已保存', 'xyseo-pro')));
        } else {
            wp_send_json_error(array('message' => __('保存失败，请重试', 'xyseo-pro')));
        }
    }

    public function ajax_clear_cache() {
        check_ajax_referer('xyseo_pro_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('权限不足', 'xyseo-pro')));
        }
        
        global $wpdb;
        $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_xyseo_pro_%'");
        $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_timeout_xyseo_pro_%'");
        
        if (class_exists('XYSEO_Pro_Sitemap')) {
            $sitemap = XYSEO_Pro_Sitemap::get_instance();
            $sitemap->clear_sitemap_cache();
        }
        
        wp_send_json_success(array('message' => __('缓存已清除', 'xyseo-pro')));
    }

    public function ajax_clear_old_logs() {
        check_ajax_referer('xyseo_pro_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('权限不足', 'xyseo-pro')));
        }
        
        $days = isset($_POST['days']) ? intval($_POST['days']) : 30;
        
        global $wpdb;
        $db = XYSEO_Pro_Database::get_instance();
        $date = date('Y-m-d H:i:s', strtotime("-{$days} days"));
        
        $count = 0;
        $count += $wpdb->query($wpdb->prepare("DELETE FROM {$db->get_table('push_log')} WHERE log_timestamp < %s", $date));
        $count += $wpdb->query($wpdb->prepare("DELETE FROM {$db->get_table('spider_logs')} WHERE visit_time < %s", $date));
        $count += $wpdb->query($wpdb->prepare("DELETE FROM {$db->get_table('traffic')} WHERE record_time < %s", $date));
        
        wp_send_json_success(array('message' => sprintf(__('已清除 %d 条旧日志', 'xyseo-pro'), $count), 'count' => $count));
    }

    /**
     * 保存自动清理设置
     * 包括启用/禁用、保留天数、清理频率
     */
    public function ajax_save_cleanup_settings() {
        check_ajax_referer('xyseo_pro_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('权限不足', 'xyseo-pro')));
        }
        
        $settings = get_option('xyseo_pro_settings', array());
        
        // 保存清理设置
        $settings['cleanup_old_logs'] = isset($_POST['cleanup_old_logs']) && $_POST['cleanup_old_logs'] === '1';
        $settings['cleanup_days'] = isset($_POST['cleanup_days']) ? max(7, min(365, intval($_POST['cleanup_days']))) : 30;
        $settings['cleanup_frequency'] = isset($_POST['cleanup_frequency']) ? sanitize_text_field(wp_unslash($_POST['cleanup_frequency'])) : 'weekly';
        
        // 验证清理频率
        $allowed_frequencies = array('daily', 'weekly', 'monthly');
        if (!in_array($settings['cleanup_frequency'], $allowed_frequencies)) {
            $settings['cleanup_frequency'] = 'weekly';
        }
        
        $result = update_option('xyseo_pro_settings', $settings);
        
        // 重新调度清理任务
        $this->reschedule_cleanup_cron($settings['cleanup_frequency'], $settings['cleanup_old_logs']);
        
        if ($result !== false) {
            $next_cleanup = wp_next_scheduled('xyseo_pro_cleanup_task');
            $next_time = $next_cleanup ? date_i18n('Y-m-d H:i:s', $next_cleanup) : __('未调度', 'xyseo-pro');
            
            wp_send_json_success(array(
                'message' => __('清理设置已保存', 'xyseo-pro'),
                'next_cleanup' => $next_time
            ));
        } else {
            wp_send_json_error(array('message' => __('保存失败，请重试', 'xyseo-pro')));
        }
    }

    /**
     * 重新调度清理定时任务
     * 
     * @param string $frequency 清理频率 (daily/weekly/monthly)
     * @param bool $enabled 是否启用
     */
    private function reschedule_cleanup_cron($frequency, $enabled) {
        // 先清除现有的清理任务
        wp_clear_scheduled_hook('xyseo_pro_cleanup_task');
        
        // 如果启用，重新调度
        if ($enabled) {
            // 将monthly转换为WordPress支持的调度间隔
            $schedule = $frequency;
            if ($frequency === 'monthly') {
                // WordPress没有内置monthly，使用自定义间隔或weekly*4
                // 这里简化处理，使用weekly
                $schedule = 'weekly';
            }
            
            wp_schedule_event(time(), $schedule, 'xyseo_pro_cleanup_task');
        }
    }

    /**
     * 立即执行清理任务
     */
    public function ajax_run_cleanup_now() {
        check_ajax_referer('xyseo_pro_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('权限不足', 'xyseo-pro')));
        }
        
        $db = XYSEO_Pro_Database::get_instance();
        $settings = get_option('xyseo_pro_settings', array());
        $days = isset($settings['cleanup_days']) ? intval($settings['cleanup_days']) : 30;
        
        global $wpdb;
        $date = date('Y-m-d H:i:s', strtotime("-{$days} days"));
        
        // 统计清理前的记录数
        $push_log_before = $wpdb->get_var("SELECT COUNT(*) FROM {$db->get_table('push_log')} WHERE log_timestamp < '{$date}'");
        $spider_log_before = $wpdb->get_var("SELECT COUNT(*) FROM {$db->get_table('spider_logs')} WHERE visit_time < '{$date}'");
        $traffic_before = $wpdb->get_var("SELECT COUNT(*) FROM {$db->get_table('traffic')} WHERE record_time < '{$date}'");
        
        // 执行清理
        $db->cleanup_old_logs();
        
        $total_cleaned = intval($push_log_before) + intval($spider_log_before) + intval($traffic_before);
        
        wp_send_json_success(array(
            'message' => sprintf(
                __('清理完成！已删除 %d 条推送日志、%d 条蜘蛛日志、%d 条流量记录（共 %d 条）', 'xyseo-pro'),
                intval($push_log_before),
                intval($spider_log_before),
                intval($traffic_before),
                $total_cleaned
            ),
            'details' => array(
                'push_logs' => intval($push_log_before),
                'spider_logs' => intval($spider_log_before),
                'traffic_logs' => intval($traffic_before),
                'total' => $total_cleaned
            )
        ));
    }

    /**
     * AJAX导出数据
     * 
     * [修复 M7] 添加导出文件访问控制，使用随机文件名和.htaccess保护
     */
    public function ajax_export_data() {
        check_ajax_referer('xyseo_pro_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('权限不足', 'xyseo-pro')));
        }
        
        $db = XYSEO_Pro_Database::get_instance();
        $data = $db->export_data();
        
        $upload_dir = wp_upload_dir();
        $export_dir = $upload_dir['basedir'] . '/xyseo-pro/exports/';
        
        if (!file_exists($export_dir)) {
            wp_mkdir_p($export_dir);
        }
        
        // [修复 M7] 创建.htaccess文件保护导出目录
        $htaccess_file = $export_dir . '.htaccess';
        if (!file_exists($htaccess_file)) {
            $htaccess_content = "# 保护导出文件目录\n";
            $htaccess_content .= "Order deny,allow\n";
            $htaccess_content .= "Deny from all\n";
            $htaccess_content .= "<FilesMatch \"^index\\.php$\">\n";
            $htaccess_content .= "    Allow from all\n";
            $htaccess_content .= "</FilesMatch>\n";
            file_put_contents($htaccess_file, $htaccess_content);
        }
        
        // [修复 M7] 创建空的index.php防止目录浏览
        $index_file = $export_dir . 'index.php';
        if (!file_exists($index_file)) {
            file_put_contents($index_file, '<?php // Silence is golden');
        }
        
        // [修复 M7] 使用随机令牌生成文件名，增加安全性
        $random_token = wp_generate_password(16, false);
        $filename = 'xyseo-pro-export-' . date('Y-m-d-His') . '-' . $random_token . '.json';
        $filepath = $export_dir . $filename;
        
        file_put_contents($filepath, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        
        // [修复 M7] 设置文件过期时间（1小时后自动删除）
        $expiry_time = time() + HOUR_IN_SECONDS;
        update_option('xyseo_pro_export_file_' . md5($filename), array(
            'file' => $filepath,
            'expiry' => $expiry_time
        ));
        
        // [修复 M7] 通过AJAX返回下载链接，需要管理员权限才能下载
        // 使用admin-ajax.php作为下载入口，而不是直接暴露文件URL
        $download_url = add_query_arg(array(
            'action' => 'xyseo_pro_download_export',
            'file' => $filename,
            'nonce' => wp_create_nonce('xyseo_pro_download_' . $filename)
        ), admin_url('admin-ajax.php'));
        
        wp_send_json_success(array('message' => __('数据导出成功', 'xyseo-pro'), 'url' => $download_url, 'filename' => $filename));
    }

    public function ajax_reset_settings() {
        check_ajax_referer('xyseo_pro_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('权限不足', 'xyseo-pro')));
        }
        
        delete_option('xyseo_pro_settings');
        $db = XYSEO_Pro_Database::get_instance();
        $db->set_default_options();
        
        wp_send_json_success(array('message' => __('设置已重置为默认值', 'xyseo-pro')));
    }

    public function ajax_get_chart_data() {
        check_ajax_referer('xyseo_pro_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('权限不足', 'xyseo-pro')));
        }
        
        global $wpdb;
        $db = XYSEO_Pro_Database::get_instance();
        
        $labels = array();
        $spider_values = array();
        $traffic_values = array();
        
        for ($i = 6; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime("-{$i} days"));
            $labels[] = date('m/d', strtotime($date));
            
            $spider_count = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$db->get_table('spider_logs')} WHERE DATE(visit_time) = %s", $date));
            $spider_values[] = intval($spider_count);
            
            $traffic_count = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$db->get_table('traffic')} WHERE DATE(record_time) = %s", $date));
            $traffic_values[] = intval($traffic_count);
        }
        
        wp_send_json_success(array(
            'spider_trend' => array('labels' => $labels, 'values' => $spider_values),
            'traffic_trend' => array('labels' => $labels, 'values' => $traffic_values)
        ));
    }

    public function ajax_refresh_ads() {
        check_ajax_referer('xyseo_pro_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('权限不足', 'xyseo-pro')));
        }
        
        delete_transient('xyseo_pro_text_ads');
        
        $remote_url = 'https://api.sgvps.cn/api/ad.php';
        $response = wp_remote_get($remote_url, array(
            'timeout' => 10,
            'sslverify' => false,
            'headers' => array(
                'X-Site-URL' => home_url(), 
                'X-Plugin-Slug' => 'xyseo-pro',
                'X-Plugin-Version' => XYSEO_PRO_VERSION
            )
        ));
        
        if (is_wp_error($response)) {
            wp_send_json_error(array('message' => __('获取广告失败', 'xyseo-pro'), 'error' => $response->get_error_message()));
        }
        
        $response_code = wp_remote_retrieve_response_code($response);
        if ($response_code !== 200) {
            wp_send_json_error(array('message' => __('远程服务器响应错误', 'xyseo-pro'), 'code' => $response_code));
        }
        
        $response_data = json_decode(wp_remote_retrieve_body($response), true);
        
        if (!empty($response_data['success']) && !empty($response_data['ads'])) {
            set_transient('xyseo_pro_text_ads', $response_data['ads'], 5 * MINUTE_IN_SECONDS);
            wp_send_json_success(array('message' => __('广告刷新成功', 'xyseo-pro'), 'ads' => $response_data['ads']));
        } else {
            wp_send_json_success(array('message' => __('暂无广告数据', 'xyseo-pro'), 'ads' => array()));
        }
    }


    public function ajax_check_update() {
        check_ajax_referer('xyseo_pro_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('权限不足', 'xyseo-pro')));
        }
        
        $cached_update = get_transient('xyseo_pro_update_info');
        $force_check = isset($_POST['force']) && $_POST['force'] === '1';
        
        if ($force_check) {
            delete_transient('xyseo_pro_update_info');
            $cached_update = false;
        }
        
        if ($cached_update !== false && !$force_check) {
            wp_send_json_success($cached_update);
            return;
        }
        
        $remote_url = 'https://api.sgvps.cn/api/check-update.php';
        $response = wp_remote_post($remote_url, array(
            'timeout' => 15,
            'sslverify' => false,
            'headers' => array('Content-Type' => 'application/json'),
            'body' => json_encode(array(
                'plugin_slug' => 'xyseo-pro',
                'current_version' => XYSEO_PRO_VERSION,
                'site_url' => home_url(),
                'php_version' => PHP_VERSION,
                'wp_version' => get_bloginfo('version')
            ))
        ));
        
        if (is_wp_error($response)) {
            wp_send_json_error(array('message' => __('检查更新失败', 'xyseo-pro'), 'error' => $response->get_error_message()));
            return;
        }
        
        $response_code = wp_remote_retrieve_response_code($response);
        if ($response_code !== 200) {
            wp_send_json_error(array('message' => __('远程服务器响应错误', 'xyseo-pro'), 'code' => $response_code));
            return;
        }
        
        $response_data = json_decode(wp_remote_retrieve_body($response), true);
        
        if (!empty($response_data['success'])) {
            $update_info = array(
                'current_version' => XYSEO_PRO_VERSION,
                'has_update' => false,
                'latest_version' => XYSEO_PRO_VERSION,
                'download_url' => '',
                'package_url' => '',
                'changelog' => '',
                'upgrade_notice' => '',
                'checked_at' => current_time('mysql')
            );
            
            if (!empty($response_data['update'])) {
                $update = $response_data['update'];
                $update_info['has_update'] = !empty($update['has_update']);
                
                if (!empty($update['version'])) {
                    $update_info['latest_version'] = $update['version'];
                }
                if (!empty($update['download_url'])) {
                    $update_info['download_url'] = $update['download_url'];
                }
                if (!empty($update['package_url'])) {
                    $update_info['package_url'] = $update['package_url'];
                }
                if (!empty($update['sections']['changelog'])) {
                    $update_info['changelog'] = $update['sections']['changelog'];
                }
                if (!empty($update['upgrade_notice'])) {
                    $update_info['upgrade_notice'] = $update['upgrade_notice'];
                }
                if (!empty($update['requires_php'])) {
                    $update_info['requires_php'] = $update['requires_php'];
                }
                if (!empty($update['requires_wp'])) {
                    $update_info['requires_wp'] = $update['requires_wp'];
                }
            }
            
            set_transient('xyseo_pro_update_info', $update_info, HOUR_IN_SECONDS);
            wp_send_json_success($update_info);
        } else {
            $error_msg = isset($response_data['message']) ? $response_data['message'] : __('检查更新失败', 'xyseo-pro');
            wp_send_json_error(array('message' => $error_msg));
        }
    }

    public function ajax_do_update() {
        check_ajax_referer('xyseo_pro_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('权限不足', 'xyseo-pro')));
        }
        
        $package_url = isset($_POST['package_url']) ? esc_url_raw($_POST['package_url']) : '';
        $version = isset($_POST['version']) ? sanitize_text_field($_POST['version']) : '';
        
        if (empty($package_url)) {
            wp_send_json_error(array('message' => __('更新包地址无效', 'xyseo-pro')));
        }
        
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/plugin.php';
        require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
        
        $backup_dir = WP_CONTENT_DIR . '/xyseo-pro-backups/';
        if (!file_exists($backup_dir)) {
            wp_mkdir_p($backup_dir);
        }
        
        $plugin_dir = XYSEO_PRO_PLUGIN_DIR;
        $backup_file = $backup_dir . 'xyseo-pro-backup-' . XYSEO_PRO_VERSION . '-' . date('YmdHis') . '.zip';
        
        if (class_exists('ZipArchive')) {
            $zip = new ZipArchive();
            if ($zip->open($backup_file, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
                $this->add_folder_to_zip($zip, $plugin_dir, 'xyseo-pro');
                $zip->close();
            }
        }
        
        $download_file = download_url($package_url, 300);
        
        if (is_wp_error($download_file)) {
            wp_send_json_error(array('message' => __('下载更新包失败', 'xyseo-pro'), 'error' => $download_file->get_error_message()));
        }
        
        WP_Filesystem();
        global $wp_filesystem;
        
        if (!$wp_filesystem) {
            @unlink($download_file);
            wp_send_json_error(array('message' => __('文件系统初始化失败，请检查服务器权限', 'xyseo-pro')));
        }
        
        if (!$wp_filesystem->is_writable(WP_PLUGIN_DIR)) {
            @unlink($download_file);
            wp_send_json_error(array('message' => __('插件目录不可写，请检查目录权限', 'xyseo-pro'), 'error' => 'WP_PLUGIN_DIR: ' . WP_PLUGIN_DIR));
        }
        
        $temp_dir = WP_CONTENT_DIR . '/upgrade/xyseo-pro-temp-' . time();
        $result = unzip_file($download_file, $temp_dir);
        
        @unlink($download_file);
        
        if (is_wp_error($result)) {
            $wp_filesystem->delete($temp_dir, true);
            wp_send_json_error(array('message' => __('解压更新包失败', 'xyseo-pro') . ': ' . $result->get_error_message(), 'error' => $result->get_error_message(), 'error_code' => $result->get_error_code()));
        }
        
        $extracted_dir = $temp_dir . '/xyseo-pro';
        if (!$wp_filesystem->exists($extracted_dir)) {
            $dirs = glob($temp_dir . '/*', GLOB_ONLYDIR);
            if (!empty($dirs)) {
                $extracted_dir = $dirs[0];
            } else {
                $wp_filesystem->delete($temp_dir, true);
                wp_send_json_error(array('message' => __('更新包结构无效，找不到插件目录', 'xyseo-pro')));
            }
        }
        
        $target_dir = WP_PLUGIN_DIR . '/xyseo-pro';
        if ($wp_filesystem->exists($target_dir)) {
            $wp_filesystem->delete($target_dir, true);
        }
        
        $move_result = $wp_filesystem->move($extracted_dir, $target_dir);
        $wp_filesystem->delete($temp_dir, true);
        
        if (!$move_result) {
            wp_send_json_error(array('message' => __('移动更新文件失败，请检查目录权限', 'xyseo-pro')));
        }
        
        delete_transient('xyseo_pro_update_info');
        wp_cache_delete('plugins', 'plugins');
        
        wp_send_json_success(array('message' => sprintf(__('更新成功！已更新到 v%s', 'xyseo-pro'), $version), 'version' => $version, 'backup_file' => basename($backup_file)));
    }
    
    private function add_folder_to_zip($zip, $folder, $zip_path) {
        $handle = opendir($folder);
        while (false !== ($entry = readdir($handle))) {
            if ($entry != '.' && $entry != '..') {
                $full_path = $folder . '/' . $entry;
                $local_path = $zip_path . '/' . $entry;
                
                if (is_dir($full_path)) {
                    $zip->addEmptyDir($local_path);
                    $this->add_folder_to_zip($zip, $full_path, $local_path);
                } else {
                    $zip->addFile($full_path, $local_path);
                }
            }
        }
        closedir($handle);
    }
}
