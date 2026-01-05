<?php
/**
 * 搜索引擎推送类
 * 
 * 支持百度、Google、Bing等搜索引擎的URL推送
 * 
 * @package XYSEO_Pro
 * @since 3.0.0
 */

defined('ABSPATH') || exit;

class XYSEO_Pro_Pusher {
    
    /**
     * 单例实例
     * @var XYSEO_Pro_Pusher
     */
    private static $instance = null;
    
    /**
     * 最大重试次数
     */
    const MAX_RETRY_COUNT = 3;

    /**
     * 获取单例实例
     * 
     * @return XYSEO_Pro_Pusher
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * 初始化推送功能
     */
    public function initialize() {
        // 文章发布时自动推送
        add_action('save_post', array($this, 'on_save_post'), 10, 3);
        
        // AJAX处理
        add_action('wp_ajax_xyseo_pro_manual_push', array($this, 'ajax_manual_push'));
        add_action('wp_ajax_xyseo_pro_batch_push', array($this, 'ajax_batch_push'));
        add_action('wp_ajax_xyseo_pro_retry_push', array($this, 'ajax_retry_push'));
    }

    /**
     * 验证推送URL是否与站点配置匹配
     * 
     * @param string $url 要推送的URL
     * @param string $site_url 站点URL
     * @return array ['valid' => bool, 'message' => string]
     */
    public function validate_push_url($url, $site_url) {
        // 验证URL格式是否有效
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            return array('valid' => false, 'message' => 'URL格式无效');
        }
        
        // 解析URL和站点的域名
        $url_parsed = wp_parse_url($url);
        $site_parsed = wp_parse_url($site_url);
        
        // 获取域名（忽略大小写）
        $url_host = isset($url_parsed['host']) ? strtolower($url_parsed['host']) : '';
        $site_host = isset($site_parsed['host']) ? strtolower($site_parsed['host']) : '';
        
        // 验证域名是否一致
        if ($url_host !== $site_host) {
            return array(
                'valid' => false, 
                'message' => sprintf('URL域名(%s)与站点配置(%s)不匹配', $url_host, $site_host)
            );
        }
        
        return array('valid' => true, 'message' => '');
    }

    /**
     * 验证百度API接口地址格式
     * 
     * @param string $api_url 接口地址
     * @return bool 是否有效
     */
    public function validate_baidu_api_url($api_url) {
        // 检查URL格式
        if (!filter_var($api_url, FILTER_VALIDATE_URL)) {
            return false;
        }
        
        // 检查是否包含必要的参数
        $parsed = wp_parse_url($api_url);
        if (empty($parsed['query'])) {
            return false;
        }
        
        // 解析查询参数
        parse_str($parsed['query'], $params);
        
        // 必须包含site和token参数
        if (empty($params['site']) || empty($params['token'])) {
            return false;
        }
        
        return true;
    }

    /**
     * 从API URL中提取站点URL
     * 
     * @param string $api_url 完整的API接口地址
     * @return string 站点URL（已解码）
     */
    public function get_site_from_api_url($api_url) {
        $parsed = wp_parse_url($api_url);
        if (empty($parsed['query'])) {
            return '';
        }
        
        parse_str($parsed['query'], $params);
        
        // 返回解码后的站点URL
        $site = isset($params['site']) ? $params['site'] : '';
        
        // 确保URL已解码
        return urldecode($site);
    }

    /**
     * 将URL转换为与百度站长平台配置一致的格式
     * 
     * 自动处理http/https和www的差异
     * 
     * @param string $url 原始URL
     * @param string $baidu_site_url 百度站长平台配置的站点URL
     * @return string 转换后的URL
     */
    public function convert_url_to_baidu_site($url, $baidu_site_url) {
        if (empty($baidu_site_url)) {
            return $url;
        }
        
        // 解析原始URL
        $url_parsed = wp_parse_url($url);
        if (empty($url_parsed['host'])) {
            return $url;
        }
        
        // 解析百度站点URL
        $baidu_parsed = wp_parse_url($baidu_site_url);
        if (empty($baidu_parsed['host'])) {
            return $url;
        }
        
        // 使用百度配置的协议和主机名
        $new_scheme = isset($baidu_parsed['scheme']) ? $baidu_parsed['scheme'] : 'https';
        $new_host = $baidu_parsed['host'];
        
        // 构建新URL
        $new_url = $new_scheme . '://' . $new_host;
        
        // 保留原始URL的路径
        if (!empty($url_parsed['path'])) {
            $new_url .= $url_parsed['path'];
        }
        
        // 保留原始URL的查询参数
        if (!empty($url_parsed['query'])) {
            $new_url .= '?' . $url_parsed['query'];
        }
        
        // 保留原始URL的锚点
        if (!empty($url_parsed['fragment'])) {
            $new_url .= '#' . $url_parsed['fragment'];
        }
        
        return $new_url;
    }

    /**
     * 解析百度API错误响应
     * 
     * @param int $http_code HTTP状态码
     * @param string $body 响应体
     * @return string 错误描述
     */
    public function parse_baidu_error($http_code, $body) {
        $data = json_decode($body, true);
        
        // 百度API错误码映射表 - 使用易懂的中文说明
        $error_messages = array(
            // HTTP状态码错误
            400 => '请求参数错误 - 请检查接口地址中的站点URL是否与百度站长平台验证的站点完全一致（包括http/https和www）',
            401 => '身份验证失败 - Token无效或已过期，请重新从百度站长平台复制完整的接口地址',
            403 => '访问被拒绝 - 您没有权限使用此API，请确认站点已在百度站长平台验证',
            404 => '接口地址错误 - 请检查API地址是否正确',
            405 => '请求方式错误 - 内部错误，请联系插件开发者',
            500 => '百度服务器繁忙 - 请稍后再试',
            502 => '百度服务器网关错误 - 请稍后再试',
            503 => '百度服务暂时不可用 - 请稍后再试',
            // 百度API业务错误码
            'not_same_site' => '域名不匹配 - 推送的URL域名必须与接口地址中的site参数完全一致',
            'not_valid' => 'URL格式错误 - 推送的URL格式不正确，请检查URL是否有效',
            'over_quota' => '🎉 配置正确！今日推送配额已用完，明天0点自动重置',
            'over_quota_daily' => '🎉 配置正确！今日推送配额已用完，明天0点自动重置',
            'over_quota_total' => '总配额已用完 - 您的站点总推送配额已耗尽，请登录百度站长平台查看详情',
            'empty_content' => '推送内容为空 - 没有需要推送的URL',
            'only_site_perm' => '权限不足 - 只有站点管理员才能使用此功能',
            'token_error' => 'Token错误 - 请重新从百度站长平台复制完整的接口地址'
        );
        
        // 优先使用API返回的错误码
        if ($data && isset($data['error'])) {
            $error_code = $data['error'];
            if (isset($error_messages[$error_code])) {
                return $error_messages[$error_code];
            }
            // 如果有message字段，显示原始错误信息
            if (isset($data['message'])) {
                return '百度返回: ' . $data['message'] . ' (错误码: ' . $error_code . ')';
            }
            return '未知错误 (错误码: ' . $error_code . ')';
        }
        
        // 使用HTTP状态码映射
        if (isset($error_messages[$http_code])) {
            return $error_messages[$http_code];
        }
        
        return '网络错误 (HTTP ' . $http_code . ') - 请检查网络连接或稍后重试';
    }

    public function on_save_post($post_id, $post, $update) {
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
        if (wp_is_post_revision($post_id)) return;
        if ($post->post_status !== 'publish') return;
        
        $noindex = get_post_meta($post_id, '_seo_noindex', true);
        if ($noindex === '1') return;
        
        $url = get_permalink($post_id);
        if (empty($url)) return;
        
        $options = XYSEO_Pro_Common::get_option();
        
        if (!empty($options['enable_baidu_push']) && !empty($options['baidu_api_url'])) {
            $this->push_to_baidu($url);
        }
        if (!empty($options['enable_google_push']) && !empty($options['google_api_key'])) {
            $this->push_to_google($url);
        }
        if (!empty($options['enable_bing_push']) && !empty($options['bing_api_token'])) {
            $this->push_to_bing($url);
        }
    }

    /**
     * 推送URL到百度站长平台
     * 
     * 使用用户配置的完整接口地址进行推送
     * 自动将URL转换为与百度站长平台配置一致的格式
     * 
     * @param string $url 要推送的URL
     * @return bool 是否成功
     */
    public function push_to_baidu($url) {
        // 获取完整的API接口地址
        $api_url = XYSEO_Pro_Common::get_option('baidu_api_url');
        if (empty($api_url)) {
            XYSEO_Pro_Common::log_push($url, 'baidu', false, '百度推送接口地址未配置');
            return false;
        }
        
        // 验证接口地址格式
        if (!$this->validate_baidu_api_url($api_url)) {
            XYSEO_Pro_Common::log_push($url, 'baidu', false, '百度推送接口地址格式错误，请检查是否包含site和token参数');
            return false;
        }
        
        // 从API URL中获取百度站长平台配置的站点URL（已解码）
        $baidu_site_url = $this->get_site_from_api_url($api_url);
        
        // 自动转换推送URL的域名为百度配置的域名
        $push_url = $this->convert_url_to_baidu_site($url, $baidu_site_url);
        
        // 记录调试信息
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log(sprintf('XYSEO Pro 百度推送: api=%s, baidu_site=%s, original_url=%s, push_url=%s', 
                $api_url, $baidu_site_url, $url, $push_url));
        }
        
        $response = wp_remote_post($api_url, array(
            'timeout' => 15,
            'sslverify' => false,
            'headers' => array(
                'Content-Type' => 'text/plain; charset=utf-8',
                'User-Agent' => 'XYSEO Pro/' . XYSEO_PRO_VERSION
            ),
            'body' => $push_url
        ));
        
        $result = array('success' => false, 'message' => '');
        
        if (is_wp_error($response)) {
            $result['message'] = $response->get_error_message();
        } else {
            $code = wp_remote_retrieve_response_code($response);
            $body = wp_remote_retrieve_body($response);
            $data = json_decode($body, true);
            
            if ($code >= 200 && $code < 300 && $data) {
                if (isset($data['success']) && $data['success'] > 0) {
                    $result['success'] = true;
                    $result['message'] = '成功推送 ' . $data['success'] . ' 条';
                    if (isset($data['remain'])) {
                        $result['message'] .= '，剩余配额: ' . $data['remain'];
                    }
                } elseif (isset($data['error'])) {
                    // 使用错误解析方法
                    $result['message'] = $this->parse_baidu_error($code, $body);
                } else {
                    $result['message'] = $body;
                }
            } else {
                // 使用错误解析方法
                $result['message'] = $this->parse_baidu_error($code, $body);
                
                // 记录详细调试信息
                if (defined('WP_DEBUG') && WP_DEBUG) {
                    error_log(sprintf(
                        'XYSEO Pro 百度推送失败: code=%d, body=%s, api=%s, push_url=%s',
                        $code, $body, $api_url, $push_url
                    ));
                }
            }
        }
        
        XYSEO_Pro_Common::log_push($url, 'baidu', $result['success'], $result['message']);
        return $result['success'];
    }

    /**
     * 推送URL到Google Indexing API
     * 
     * @param string $url 要推送的URL
     * @return bool 是否成功
     */
    public function push_to_google($url) {
        $key = XYSEO_Pro_Common::get_option('google_api_key');
        if (empty($key)) {
            XYSEO_Pro_Common::log_push($url, 'google', false, 'Google API Key未配置');
            return false;
        }
        
        // 验证URL格式
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            XYSEO_Pro_Common::log_push($url, 'google', false, 'URL格式无效');
            return false;
        }
        
        $api = 'https://www.googleapis.com/indexing/v3/urlNotifications:publish?key=' . urlencode($key);
        $response = wp_remote_post($api, array(
            'timeout' => 15,
            'sslverify' => false,
            'headers' => array(
                'Content-Type' => 'application/json',
                'User-Agent' => 'XYSEO Pro/' . XYSEO_PRO_VERSION
            ),
            'body' => wp_json_encode(array('url' => $url, 'type' => 'URL_UPDATED'))
        ));
        
        $result = array('success' => false, 'message' => '');
        
        if (is_wp_error($response)) {
            $result['message'] = $response->get_error_message();
        } else {
            $code = wp_remote_retrieve_response_code($response);
            $body = wp_remote_retrieve_body($response);
            $data = json_decode($body, true);
            
            if ($code >= 200 && $code < 300) {
                if (isset($data['error'])) {
                    $result['message'] = isset($data['error']['message']) ? $data['error']['message'] : '未知错误';
                } else {
                    $result['success'] = true;
                    $result['message'] = '推送成功';
                }
            } else {
                // 处理HTTP错误响应
                if (isset($data['error']['message'])) {
                    $result['message'] = $data['error']['message'];
                } elseif ($code === 401) {
                    $result['message'] = 'API密钥无效或已过期';
                } elseif ($code === 403) {
                    $result['message'] = '没有权限访问此API';
                } elseif ($code === 429) {
                    $result['message'] = 'API调用频率超限';
                } else {
                    $result['message'] = 'HTTP错误: ' . $code;
                }
            }
        }
        
        XYSEO_Pro_Common::log_push($url, 'google', $result['success'], $result['message']);
        return $result['success'];
    }

    /**
     * 推送URL到Bing Webmaster API
     * 
     * @param string $url 要推送的URL
     * @return bool 是否成功
     */
    public function push_to_bing($url) {
        $key = XYSEO_Pro_Common::get_option('bing_api_token');
        if (empty($key)) {
            XYSEO_Pro_Common::log_push($url, 'bing', false, 'Bing API Key未配置');
            return false;
        }
        
        // 验证URL格式
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            XYSEO_Pro_Common::log_push($url, 'bing', false, 'URL格式无效');
            return false;
        }
        
        $api = 'https://www.bing.com/webmaster/api.svc/json/SubmitUrlbatch?apikey=' . urlencode($key);
        $site_url = XYSEO_Pro_Common::get_domain(true);
        
        $response = wp_remote_post($api, array(
            'timeout' => 15,
            'sslverify' => false,
            'headers' => array(
                'Content-Type' => 'application/json; charset=utf-8',
                'User-Agent' => 'XYSEO Pro/' . XYSEO_PRO_VERSION
            ),
            'body' => wp_json_encode(array('siteUrl' => $site_url, 'urlList' => array($url)))
        ));
        
        $result = array('success' => false, 'message' => '');
        
        if (is_wp_error($response)) {
            $result['message'] = $response->get_error_message();
        } else {
            $code = wp_remote_retrieve_response_code($response);
            $body = wp_remote_retrieve_body($response);
            $data = json_decode($body, true);
            
            if ($code >= 200 && $code < 300) {
                if (isset($data['d'])) {
                    $result['success'] = true;
                    $result['message'] = '推送成功';
                } elseif (isset($data['ErrorCode'])) {
                    $result['message'] = '错误代码: ' . $data['ErrorCode'];
                    if (isset($data['Message'])) {
                        $result['message'] .= ' - ' . $data['Message'];
                    }
                } else {
                    $result['success'] = true;
                    $result['message'] = '推送成功';
                }
            } else {
                // 处理HTTP错误响应
                if ($code === 401) {
                    $result['message'] = 'API密钥无效或已过期';
                } elseif ($code === 403) {
                    $result['message'] = '没有权限访问此API，请检查站点是否已验证';
                } elseif ($code === 429) {
                    $result['message'] = 'API调用频率超限';
                } elseif (isset($data['ErrorCode'])) {
                    $result['message'] = '错误代码: ' . $data['ErrorCode'];
                } else {
                    $result['message'] = 'HTTP错误: ' . $code;
                }
            }
        }
        
        XYSEO_Pro_Common::log_push($url, 'bing', $result['success'], $result['message']);
        return $result['success'];
    }

    public function ajax_manual_push() {
        check_ajax_referer('xyseo_pro_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => '权限不足'));
        }
        
        $post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;
        $platform = isset($_POST['platform']) ? sanitize_text_field($_POST['platform']) : '';
        
        if (empty($post_id) || empty($platform)) {
            wp_send_json_error(array('message' => '参数错误'));
        }
        
        $url = get_permalink($post_id);
        if (empty($url)) {
            wp_send_json_error(array('message' => '无法获取文章链接'));
        }
        
        $success = false;
        switch ($platform) {
            case 'baidu': $success = $this->push_to_baidu($url); break;
            case 'google': $success = $this->push_to_google($url); break;
            case 'bing': $success = $this->push_to_bing($url); break;
            default: wp_send_json_error(array('message' => '不支持的推送平台'));
        }
        
        if ($success) {
            wp_send_json_success(array('message' => '推送成功'));
        } else {
            wp_send_json_error(array('message' => '推送失败，请查看日志'));
        }
    }

    public function ajax_batch_push() {
        check_ajax_referer('xyseo_pro_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => '权限不足'));
        }
        
        $platform = isset($_POST['platform']) ? sanitize_text_field($_POST['platform']) : '';
        $limit = isset($_POST['limit']) ? intval($_POST['limit']) : 10;
        
        if (empty($platform)) {
            wp_send_json_error(array('message' => '请选择推送平台'));
        }
        
        $limit = min($limit, 100);
        $posts = get_posts(array(
            'post_type' => array('post', 'page'),
            'post_status' => 'publish',
            'posts_per_page' => $limit,
            'orderby' => 'date',
            'order' => 'DESC'
        ));
        
        $success_count = 0;
        $fail_count = 0;
        
        foreach ($posts as $post) {
            $url = get_permalink($post->ID);
            if (empty($url)) continue;
            
            $result = false;
            switch ($platform) {
                case 'baidu': $result = $this->push_to_baidu($url); break;
                case 'google': $result = $this->push_to_google($url); break;
                case 'bing': $result = $this->push_to_bing($url); break;
            }
            
            if ($result) $success_count++; else $fail_count++;
            
            // 添加延迟，避免API调用过于频繁被封禁
            usleep(200000); // 200毫秒
        }
        
        wp_send_json_success(array('message' => "批量推送完成", 'success_count' => $success_count, 'fail_count' => $fail_count));
    }

    public function execute_scheduled_push() {
        $options = XYSEO_Pro_Common::get_option();
        
        if (empty($options['enable_baidu_push']) && empty($options['enable_google_push']) && empty($options['enable_bing_push'])) {
            return;
        }
        
        $this->process_retry_queue();
        
        $limit = !empty($options['push_batch_size']) ? intval($options['push_batch_size']) : 10;
        
        $posts = get_posts(array(
            'post_type' => array('post', 'page'),
            'post_status' => 'publish',
            'posts_per_page' => $limit,
            'orderby' => 'date',
            'order' => 'DESC',
            'date_query' => array(array('after' => '1 day ago'))
        ));
        
        if (empty($posts)) return;
        
        global $wpdb;
        $db = XYSEO_Pro_Database::get_instance();
        
        foreach ($posts as $post) {
            $url = get_permalink($post->ID);
            if (empty($url)) continue;
            
            $exists = $wpdb->get_var($wpdb->prepare(
                "SELECT log_id FROM {$db->get_table('push_log')} WHERE page_url = %s AND engine_name = %s AND log_timestamp > DATE_SUB(NOW(), INTERVAL 24 HOUR)",
                $url, 'baidu'
            ));
            
            if ($exists) continue;
            
            if (!empty($options['enable_baidu_push']) && !empty($options['baidu_api_url'])) {
                if (!$this->push_to_baidu($url)) {
                    $this->add_to_retry_queue($url, 'baidu', __('推送失败', 'xyseo-pro'));
                }
            }
            if (!empty($options['enable_google_push']) && !empty($options['google_api_key'])) {
                if (!$this->push_to_google($url)) {
                    $this->add_to_retry_queue($url, 'google', __('推送失败', 'xyseo-pro'));
                }
            }
            if (!empty($options['enable_bing_push']) && !empty($options['bing_api_token'])) {
                if (!$this->push_to_bing($url)) {
                    $this->add_to_retry_queue($url, 'bing', __('推送失败', 'xyseo-pro'));
                }
            }
        }
    }

    /**
     * 添加URL到重试队列
     * 
     * @param string $url 要重试的URL
     * @param string $engine 推送引擎名称
     * @param string $error_message 错误信息
     * @return bool 是否成功添加
     * 
     * [修复 M1] 添加表存在性检查，避免在表不存在时执行操作导致错误
     */
    public function add_to_retry_queue($url, $engine, $error_message) {
        global $wpdb;
        $db = XYSEO_Pro_Database::get_instance();
        
        // [修复 M1] 检查重试队列表是否存在
        if (!$db->table_exists('push_retry')) {
            // 尝试创建表
            $db->create_tables();
            // 如果仍然不存在，记录错误并返回
            if (!$db->table_exists('push_retry')) {
                if (defined('WP_DEBUG') && WP_DEBUG) {
                    error_log('XYSEO Pro: push_retry表不存在，无法添加重试队列');
                }
                return false;
            }
        }
        
        $table = $db->get_table('push_retry');
        
        $exists = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$table} WHERE page_url = %s AND engine_name = %s AND status = 'pending'",
            $url, $engine
        ));
        
        if ($exists) {
            $new_count = $exists->retry_count + 1;
            if ($new_count >= self::MAX_RETRY_COUNT) {
                $wpdb->update($table, array('retry_count' => $new_count, 'last_error' => $error_message, 'status' => 'failed'), array('retry_id' => $exists->retry_id), array('%d', '%s', '%s'), array('%d'));
            } else {
                $delay = pow(2, $new_count) * 3600;
                $wpdb->update($table, array('retry_count' => $new_count, 'last_error' => $error_message, 'next_retry_at' => date('Y-m-d H:i:s', time() + $delay)), array('retry_id' => $exists->retry_id), array('%d', '%s', '%s'), array('%d'));
            }
        } else {
            $wpdb->insert($table, array(
                'page_url' => $url,
                'engine_name' => $engine,
                'retry_count' => 0,
                'last_error' => $error_message,
                'created_at' => current_time('mysql'),
                'next_retry_at' => date('Y-m-d H:i:s', time() + 3600),
                'status' => 'pending'
            ), array('%s', '%s', '%d', '%s', '%s', '%s', '%s'));
        }
    }

    /**
     * 处理重试队列
     * 
     * [修复 M1] 添加表存在性检查
     */
    public function process_retry_queue() {
        global $wpdb;
        $db = XYSEO_Pro_Database::get_instance();
        
        // [修复 M1] 检查重试队列表是否存在
        if (!$db->table_exists('push_retry')) {
            return;
        }
        
        $table = $db->get_table('push_retry');
        
        $items = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$table} WHERE status = 'pending' AND next_retry_at <= %s LIMIT 10",
            current_time('mysql')
        ));
        
        if (empty($items)) return;
        
        foreach ($items as $item) {
            $success = false;
            switch ($item->engine_name) {
                case 'baidu': $success = $this->push_to_baidu($item->page_url); break;
                case 'google': $success = $this->push_to_google($item->page_url); break;
                case 'bing': $success = $this->push_to_bing($item->page_url); break;
            }
            
            if ($success) {
                $wpdb->delete($table, array('retry_id' => $item->retry_id), array('%d'));
            } else {
                $this->add_to_retry_queue($item->page_url, $item->engine_name, __('重试失败', 'xyseo-pro'));
            }
        }
    }

    public function ajax_retry_push() {
        check_ajax_referer('xyseo_pro_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('权限不足', 'xyseo-pro')));
        }
        
        $retry_id = isset($_POST['retry_id']) ? intval($_POST['retry_id']) : 0;
        if (empty($retry_id)) {
            wp_send_json_error(array('message' => __('参数错误', 'xyseo-pro')));
        }
        
        global $wpdb;
        $db = XYSEO_Pro_Database::get_instance();
        $table = $db->get_table('push_retry');
        
        $item = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE retry_id = %d", $retry_id));
        if (!$item) {
            wp_send_json_error(array('message' => __('记录不存在', 'xyseo-pro')));
        }
        
        $success = false;
        switch ($item->engine_name) {
            case 'baidu': $success = $this->push_to_baidu($item->page_url); break;
            case 'google': $success = $this->push_to_google($item->page_url); break;
            case 'bing': $success = $this->push_to_bing($item->page_url); break;
        }
        
        if ($success) {
            $wpdb->delete($table, array('retry_id' => $retry_id), array('%d'));
            wp_send_json_success(array('message' => __('推送成功', 'xyseo-pro')));
        } else {
            wp_send_json_error(array('message' => __('推送失败', 'xyseo-pro')));
        }
    }

    public static function get_retry_stats() {
        global $wpdb;
        $db = XYSEO_Pro_Database::get_instance();
        $table = $db->get_table('push_retry');
        
        $stats = array('pending' => 0, 'failed' => 0);
        if ($db->table_exists('push_retry')) {
            $stats['pending'] = $wpdb->get_var("SELECT COUNT(*) FROM {$table} WHERE status = 'pending'");
            $stats['failed'] = $wpdb->get_var("SELECT COUNT(*) FROM {$table} WHERE status = 'failed'");
        }
        return $stats;
    }
}
