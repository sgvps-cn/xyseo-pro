/**
 * 星耀云SEO专业版 - 后台JavaScript
 */

(function($) {
    'use strict';

    const XYSEOPro = {
        init: function() {
            this.bindEvents();
            this.initTooltips();
        },

        bindEvents: function() {
            // 表单提交
            $(document).on('submit', '.xyseo-pro-form', this.handleFormSubmit.bind(this));

            // AJAX删除
            $(document).on('click', '.xyseo-pro-delete-btn', this.handleDelete.bind(this));

            // AJAX推送
            $(document).on('click', '.xyseo-pro-push-btn', this.handlePush.bind(this));

            // AJAX保存
            $(document).on('click', '.xyseo-pro-save-btn', this.handleSave.bind(this));

            // 批量操作
            $(document).on('click', '.xyseo-pro-batch-btn', this.handleBatch.bind(this));

            // 筛选器
            $(document).on('change', '.xyseo-pro-filter', this.handleFilter.bind(this));

            // 复制功能
            $(document).on('click', '.xyseo-pro-copy-btn', this.handleCopy.bind(this));
        },

        initTooltips: function() {
            // 初始化工具提示（如果使用了tooltip插件）
            if ($.fn.tooltip) {
                $('.xyseo-pro-tooltip').tooltip();
            }
        },

        handleFormSubmit: function(e) {
            const $form = $(e.currentTarget);
            const $btn = $form.find('[type="submit"]');
            const originalText = $btn.text();

            // 显示加载状态
            $btn.prop('disabled', true).text('处理中...');

            // 表单会正常提交，这里只是添加一些反馈
            setTimeout(function() {
                $btn.prop('disabled', false).text(originalText);
            }, 1000);
        },

        handleDelete: function(e) {
            e.preventDefault();
            const $btn = $(e.currentTarget);
            const id = $btn.data('id');
            const action = $btn.data('action');
            // 兼容两种变量名
            const adminConfig = typeof xyseo_pro_admin !== 'undefined' ? xyseo_pro_admin : (typeof XYSEOProAdmin !== 'undefined' ? XYSEOProAdmin : {});
            const confirmMsg = $btn.data('confirm') || (adminConfig.strings ? adminConfig.strings.confirm_delete : '确定要删除吗？');

            if (!confirm(confirmMsg)) {
                return;
            }

            $.ajax({
                url: adminConfig.ajax_url || ajaxurl,
                type: 'POST',
                data: {
                    action: action,
                    nonce: adminConfig.nonce || '',
                    id: id
                },
                beforeSend: function() {
                    $btn.prop('disabled', true).html('<span class="xyseo-pro-loading"></span>');
                },
                success: function(response) {
                    // 兼容两种变量名
                    const adminConfig = typeof xyseo_pro_admin !== 'undefined' ? xyseo_pro_admin : (typeof XYSEOProAdmin !== 'undefined' ? XYSEOProAdmin : {});
                    if (response.success) {
                        // 显示成功消息
                        XYSEOPro.showNotice('success', response.data.message || (adminConfig.strings ? adminConfig.strings.success : '操作成功'));
                        // 移除对应的行
                        $btn.closest('tr').fadeOut(300, function() {
                            $(this).remove();
                        });
                    } else {
                        XYSEOPro.showNotice('error', response.data.message || (adminConfig.strings ? adminConfig.strings.error : '操作失败'));
                    }
                },
                error: function() {
                    const adminConfig = typeof xyseo_pro_admin !== 'undefined' ? xyseo_pro_admin : (typeof XYSEOProAdmin !== 'undefined' ? XYSEOProAdmin : {});
                    XYSEOPro.showNotice('error', adminConfig.strings ? adminConfig.strings.error : '操作失败');
                },
                complete: function() {
                    $btn.prop('disabled', false).html('删除');
                }
            });
        },

        handlePush: function(e) {
            e.preventDefault();
            const $btn = $(e.currentTarget);
            const postId = $btn.data('post-id');
            const platform = $btn.data('platform');
            const action = 'xyseo_pro_manual_push';
            // 兼容两种变量名
            const adminConfig = typeof xyseo_pro_admin !== 'undefined' ? xyseo_pro_admin : (typeof XYSEOProAdmin !== 'undefined' ? XYSEOProAdmin : {});

            $.ajax({
                url: adminConfig.ajax_url || ajaxurl,
                type: 'POST',
                data: {
                    action: action,
                    nonce: adminConfig.nonce || '',
                    post_id: postId,
                    platform: platform
                },
                beforeSend: function() {
                    $btn.prop('disabled', true).text('推送中...');
                },
                success: function(response) {
                    if (response.success) {
                        XYSEOPro.showNotice('success', response.data.message || '推送成功');
                    } else {
                        XYSEOPro.showNotice('error', response.data.message || '推送失败');
                    }
                },
                error: function() {
                    XYSEOPro.showNotice('error', '网络错误，请重试');
                },
                complete: function() {
                    $btn.prop('disabled', false).text('推送');
                }
            });
        },

        handleSave: function(e) {
            e.preventDefault();
            const $btn = $(e.currentTarget);
            const $form = $btn.closest('form');
            const action = $btn.data('action');
            const data = $form.serializeArray();
            // 兼容两种变量名
            const adminConfig = typeof xyseo_pro_admin !== 'undefined' ? xyseo_pro_admin : (typeof XYSEOProAdmin !== 'undefined' ? XYSEOProAdmin : {});

            data.push({ name: 'action', value: action });
            data.push({ name: 'nonce', value: adminConfig.nonce || '' });

            $.ajax({
                url: adminConfig.ajax_url || ajaxurl,
                type: 'POST',
                data: data,
                beforeSend: function() {
                    $btn.prop('disabled', true).text('保存中...');
                },
                success: function(response) {
                    if (response.success) {
                        XYSEOPro.showNotice('success', response.data.message || '保存成功');
                    } else {
                        XYSEOPro.showNotice('error', response.data.message || '保存失败');
                    }
                },
                error: function() {
                    XYSEOPro.showNotice('error', '网络错误，请重试');
                },
                complete: function() {
                    $btn.prop('disabled', false).text('保存');
                }
            });
        },

        handleBatch: function(e) {
            e.preventDefault();
            const $btn = $(e.currentTarget);
            const platform = $btn.data('platform');
            const limit = $btn.data('limit') || 10;
            const action = 'xyseo_pro_batch_push';
            // 兼容两种变量名
            const adminConfig = typeof xyseo_pro_admin !== 'undefined' ? xyseo_pro_admin : (typeof XYSEOProAdmin !== 'undefined' ? XYSEOProAdmin : {});

            if (!confirm(`确定要批量推送到${platform}吗？最多推送${limit}条。`)) {
                return;
            }

            $.ajax({
                url: adminConfig.ajax_url || ajaxurl,
                type: 'POST',
                data: {
                    action: action,
                    nonce: adminConfig.nonce || '',
                    platform: platform,
                    limit: limit
                },
                beforeSend: function() {
                    $btn.prop('disabled', true).text('推送中...');
                },
                success: function(response) {
                    if (response.success) {
                        const msg = `推送完成！成功：${response.data.success_count}条，失败：${response.data.fail_count}条`;
                        XYSEOPro.showNotice('success', msg);
                    } else {
                        XYSEOPro.showNotice('error', response.data.message || '推送失败');
                    }
                },
                error: function() {
                    XYSEOPro.showNotice('error', '网络错误，请重试');
                },
                complete: function() {
                    $btn.prop('disabled', false).text('批量推送');
                }
            });
        },

        handleFilter: function(e) {
            const $select = $(e.currentTarget);
            const value = $select.val();
            const url = new URL(window.location.href);
            url.searchParams.set($select.data('filter'), value);
            window.location.href = url.toString();
        },

        handleCopy: function(e) {
            e.preventDefault();
            const $btn = $(e.currentTarget);
            const text = $btn.data('copy');

            // 使用现代API复制
            if (navigator.clipboard) {
                navigator.clipboard.writeText(text).then(function() {
                    XYSEOPro.showNotice('success', '复制成功');
                }).catch(function() {
                    XYSEOPro.fallbackCopy(text);
                });
            } else {
                XYSEOPro.fallbackCopy(text);
            }
        },

        fallbackCopy: function(text) {
            const textarea = document.createElement('textarea');
            textarea.value = text;
            textarea.style.position = 'fixed';
            document.body.appendChild(textarea);
            textarea.select();
            try {
                document.execCommand('copy');
                XYSEOPro.showNotice('success', '复制成功');
            } catch (err) {
                XYSEOPro.showNotice('error', '复制失败');
            }
            document.body.removeChild(textarea);
        },

        showNotice: function(type, message) {
            const notice = $(`
                <div class="xyseo-pro-notice xyseo-pro-notice-${type} xyseo-pro-animate-fadeIn">
                    ${message}
                </div>
            `);

            // 移除已存在的通知
            $('.xyseo-pro-notice').remove();

            // 添加新通知
            $('.wrap h1').after(notice);

            // 3秒后自动消失
            setTimeout(function() {
                notice.fadeOut(300, function() {
                    $(this).remove();
                });
            }, 3000);
        }
    };

    // 初始化
    $(document).ready(function() {
        XYSEOPro.init();
        
        // 百度推送诊断功能
        $('#xyseo-baidu-diagnose').on('click', function(e) {
            e.preventDefault();
            const $btn = $(this);
            const $result = $('#xyseo-baidu-diagnose-result');
            const $content = $('#xyseo-diagnose-content');
            const adminConfig = typeof xyseo_pro_admin !== 'undefined' ? xyseo_pro_admin : {};
            
            $btn.prop('disabled', true).text('诊断中...');
            
            $.ajax({
                url: adminConfig.ajax_url || ajaxurl,
                type: 'POST',
                data: {
                    action: 'xyseo_pro_diagnose_baidu',
                    nonce: adminConfig.nonce || ''
                },
                success: function(response) {
                    if (response.success) {
                        const data = response.data;
                        let html = '<ul style="margin: 0; padding-left: 20px;">';
                        
                        // 站点URL检测
                        html += '<li><strong>WordPress站点URL:</strong> <code>' + data.wordpress_url + '</code></li>';
                        
                        // API接口地址检测
                        if (data.has_api_url) {
                            html += '<li style="color: green;">✓ 百度推送接口地址已配置</li>';
                            if (data.api_url_valid) {
                                html += '<li style="color: green;">✓ 接口地址格式正确</li>';
                                html += '<li><strong>百度站点URL:</strong> <code>' + data.push_site_url + '</code></li>';
                                
                                // 显示自动转换功能
                                if (data.converted_url) {
                                    html += '<li style="color: blue;"><strong>🔄 自动URL转换:</strong></li>';
                                    html += '<li style="margin-left: 20px;">原始URL: <code>' + data.wordpress_url + '/sample-post/</code></li>';
                                    html += '<li style="margin-left: 20px;">推送URL: <code>' + data.converted_url + '</code></li>';
                                    html += '<li style="color: green; margin-left: 20px;">✓ 插件会自动将URL转换为百度配置的域名格式</li>';
                                }
                                
                                // 显示实际测试的URL
                                if (data.test_url) {
                                    html += '<li><strong>测试推送URL:</strong> <code>' + data.test_url + '</code></li>';
                                }
                            } else {
                                html += '<li style="color: red;">✗ 接口地址格式错误，请检查是否包含site和token参数</li>';
                            }
                        } else {
                            html += '<li style="color: red;">✗ 百度推送接口地址未配置</li>';
                        }
                        
                        // 推送启用状态
                        if (data.push_enabled) {
                            html += '<li style="color: green;">✓ 百度推送已启用</li>';
                        } else {
                            html += '<li style="color: orange;">⚠ 百度推送未启用</li>';
                        }
                        
                        // 测试推送结果
                        if (data.test_result) {
                            if (data.test_result.success) {
                                html += '<li style="color: green;">✓ 测试推送成功: ' + data.test_result.message + '</li>';
                            } else {
                                html += '<li style="color: red;">✗ 测试推送失败: ' + data.test_result.message + '</li>';
                                // 显示HTTP状态码
                                if (data.test_result.http_code) {
                                    html += '<li style="margin-left: 20px; color: #666;"><small>HTTP状态码: ' + data.test_result.http_code + '</small></li>';
                                }
                                // 显示原始响应用于调试
                                if (data.test_result.raw_response) {
                                    html += '<li style="margin-left: 20px; color: #666;"><small>原始响应: ' + data.test_result.raw_response + '</small></li>';
                                }
                            }
                        }
                        
                        // 显示调试信息
                        if (data.debug_info) {
                            html += '<li style="margin-top: 10px;"><strong>🔧 调试信息:</strong></li>';
                            html += '<li style="margin-left: 20px; color: #666;"><small>API URL (原始): ' + (data.debug_info.raw_api_url || '无') + '</small></li>';
                            if (data.debug_info.api_url_contains_encoded && data.debug_info.api_url_contains_encoded.indexOf('是') === 0) {
                                html += '<li style="margin-left: 20px; color: red;"><strong>⚠️ ' + data.debug_info.api_url_contains_encoded + '</strong></li>';
                            }
                            if (data.debug_info.request_body) {
                                html += '<li style="margin-left: 20px; color: #666;"><small>请求体: ' + data.debug_info.request_body + '</small></li>';
                            }
                            if (data.debug_info.response_code) {
                                html += '<li style="margin-left: 20px; color: #666;"><small>响应状态码: ' + data.debug_info.response_code + '</small></li>';
                            }
                            if (data.debug_info.response_body) {
                                html += '<li style="margin-left: 20px; color: #666;"><small>响应内容: ' + data.debug_info.response_body + '</small></li>';
                            }
                        }
                        
                        html += '</ul>';
                        
                        // 建议
                        if (data.suggestions && data.suggestions.length > 0) {
                            html += '<div style="margin-top: 15px; padding: 10px; background: #fff3cd; border-radius: 3px;">';
                            html += '<strong>💡 建议:</strong><ul style="margin: 5px 0 0 20px; padding: 0;">';
                            data.suggestions.forEach(function(suggestion) {
                                html += '<li>' + suggestion + '</li>';
                            });
                            html += '</ul></div>';
                        }
                        
                        $content.html(html);
                        $result.slideDown();
                    } else {
                        $content.html('<p style="color: red;">诊断失败: ' + (response.data ? response.data.message : '未知错误') + '</p>');
                        $result.slideDown();
                    }
                },
                error: function() {
                    $content.html('<p style="color: red;">网络错误，请重试</p>');
                    $result.slideDown();
                },
                complete: function() {
                    $btn.prop('disabled', false).text('诊断推送配置');
                }
            });
        });
    });

})(jQuery);
