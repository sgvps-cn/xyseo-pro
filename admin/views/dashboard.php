<?php
/**
 * 控制面板视图
 */

defined('ABSPATH') || exit;
?>

<div class="wrap xyseo-pro-wrapper">
    <h1><?php _e('星耀云SEO专业版 - 控制面板', 'xyseo-pro'); ?></h1>

    <!-- 广告区域（支持自动刷新） -->
    <div class="xyseo-pro-ads-box" id="xyseo-pro-text-ads">
        <div class="xyseo-pro-ads-box-header">
            <span class="xyseo-pro-ads-box-title">
                <i class="dashicons dashicons-megaphone"></i>
                <?php _e('推荐', 'xyseo-pro'); ?>
            </span>
        </div>
        <div class="xyseo-pro-ads-box-content" id="xyseo-pro-ads-content">
            <!-- 广告内容通过AJAX加载 -->
        </div>
    </div>

    <!-- 版本信息与更新检查（紧凑一行） -->
    <div class="xyseo-pro-version-bar" id="xyseo-pro-version-card">
        <div class="xyseo-pro-version-left">
            <span class="xyseo-pro-version-label"><?php _e('当前版本', 'xyseo-pro'); ?></span>
            <span class="xyseo-pro-version-number">v<?php echo XYSEO_PRO_VERSION; ?></span>
            <span class="xyseo-pro-update-status" id="xyseo-pro-update-status">
                <span class="xyseo-pro-update-checking" style="display:none;">
                    <i class="dashicons dashicons-update spin"></i>
                    <?php _e('检查中...', 'xyseo-pro'); ?>
                </span>
                <span class="xyseo-pro-update-latest" style="display:none;">
                    <i class="dashicons dashicons-yes-alt"></i>
                    <?php _e('已是最新', 'xyseo-pro'); ?>
                </span>
                <span class="xyseo-pro-update-available" style="display:none;">
                    <i class="dashicons dashicons-warning"></i>
                    <?php _e('最新版本', 'xyseo-pro'); ?>: <strong id="xyseo-latest-ver">--</strong>
                </span>
                <span class="xyseo-pro-update-error" style="display:none;">
                    <i class="dashicons dashicons-dismiss"></i>
                    <span class="xyseo-pro-error-message"></span>
                </span>
                <!-- 更新进度 -->
                <span class="xyseo-pro-update-progress" style="display:none;">
                    <i class="dashicons dashicons-update spin"></i>
                    <span class="xyseo-pro-progress-message"><?php _e('正在更新...', 'xyseo-pro'); ?></span>
                </span>
            </span>
        </div>
        <div class="xyseo-pro-version-right">
            <button type="button" class="xyseo-pro-btn xyseo-pro-btn-sm xyseo-pro-btn-outline" id="xyseo-pro-check-update-btn">
                <i class="dashicons dashicons-update"></i>
                <?php _e('检查更新', 'xyseo-pro'); ?>
            </button>
            <button type="button" class="xyseo-pro-btn xyseo-pro-btn-sm xyseo-pro-btn-success" id="xyseo-pro-do-update-btn" style="display:none;">
                <i class="dashicons dashicons-download"></i>
                <?php _e('一键更新', 'xyseo-pro'); ?>
            </button>
        </div>
    </div>

    <?php
    // 获取重试队列统计
    $retry_stats = XYSEO_Pro_Pusher::get_retry_stats();
    ?>
    
    <!-- 统计卡片 -->
    <div class="xyseo-pro-stats-grid">
        <div class="xyseo-pro-stat-card">
            <div class="xyseo-pro-stat-label"><?php _e('总推送次数', 'xyseo-pro'); ?></div>
            <div class="xyseo-pro-stat-value"><?php echo number_format($stats['push_log_count']); ?></div>
        </div>

        <div class="xyseo-pro-stat-card green">
            <div class="xyseo-pro-stat-label"><?php _e('成功推送', 'xyseo-pro'); ?></div>
            <div class="xyseo-pro-stat-value"><?php echo number_format($stats['success_pushes']); ?></div>
        </div>

        <div class="xyseo-pro-stat-card orange">
            <div class="xyseo-pro-stat-label"><?php _e('蜘蛛访问（今日）', 'xyseo-pro'); ?></div>
            <div class="xyseo-pro-stat-value"><?php echo number_format($stats['spider_visits_today']); ?></div>
        </div>

        <div class="xyseo-pro-stat-card blue">
            <div class="xyseo-pro-stat-label"><?php _e('内链关键词', 'xyseo-pro'); ?></div>
            <div class="xyseo-pro-stat-value"><?php echo number_format($stats['keywords_count']); ?></div>
        </div>
        
        <div class="xyseo-pro-stat-card yellow">
            <div class="xyseo-pro-stat-label"><?php _e('待重试推送', 'xyseo-pro'); ?></div>
            <div class="xyseo-pro-stat-value"><?php echo number_format($retry_stats['pending']); ?></div>
        </div>
        
        <div class="xyseo-pro-stat-card red">
            <div class="xyseo-pro-stat-label"><?php _e('推送失败', 'xyseo-pro'); ?></div>
            <div class="xyseo-pro-stat-value"><?php echo number_format($retry_stats['failed']); ?></div>
        </div>
    </div>

    <!-- 快捷操作 -->
    <div class="xyseo-pro-card">
        <h2><?php _e('快捷操作', 'xyseo-pro'); ?></h2>
        <div style="display: flex; gap: 12px; flex-wrap: wrap;">
            <a href="<?php echo admin_url('admin.php?page=xyseo-pro-push-config'); ?>" class="xyseo-pro-btn xyseo-pro-btn-primary">
                <?php _e('配置推送', 'xyseo-pro'); ?>
            </a>
            <a href="<?php echo admin_url('admin.php?page=xyseo-pro-internal-links'); ?>" class="xyseo-pro-btn xyseo-pro-btn-success">
                <?php _e('管理内链', 'xyseo-pro'); ?>
            </a>
            <a href="<?php echo admin_url('admin.php?page=xyseo-pro-logs'); ?>" class="xyseo-pro-btn xyseo-pro-btn-secondary">
                <?php _e('查看日志', 'xyseo-pro'); ?>
            </a>
            <a href="<?php echo home_url('/sitemap.xml'); ?>" class="xyseo-pro-btn xyseo-pro-btn-secondary" target="_blank">
                <?php _e('查看Sitemap', 'xyseo-pro'); ?>
            </a>
        </div>
    </div>
    
    <!-- 数据趋势图表 -->
    <div class="xyseo-pro-card">
        <h2><?php _e('数据趋势', 'xyseo-pro'); ?></h2>
        <div class="xyseo-pro-charts-grid" style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px;">
            <div class="xyseo-pro-chart-container">
                <h3><?php _e('蜘蛛访问趋势（近7天）', 'xyseo-pro'); ?></h3>
                <canvas id="spider-trend-chart" height="200"></canvas>
            </div>
            <div class="xyseo-pro-chart-container">
                <h3><?php _e('流量趋势（近7天）', 'xyseo-pro'); ?></h3>
                <canvas id="traffic-trend-chart" height="200"></canvas>
            </div>
        </div>
    </div>

    <!-- 功能状态 -->
    <div class="xyseo-pro-card">
        <h2><?php _e('功能状态', 'xyseo-pro'); ?></h2>
        <table class="xyseo-pro-table">
            <thead>
                <tr>
                    <th><?php _e('功能模块', 'xyseo-pro'); ?></th>
                    <th><?php _e('状态', 'xyseo-pro'); ?></th>
                    <th><?php _e('说明', 'xyseo-pro'); ?></th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><?php _e('百度推送', 'xyseo-pro'); ?></td>
                    <td>
                        <?php if (XYSEO_Pro_Common::get_option('enable_baidu_push')): ?>
                            <span class="xyseo-pro-badge xyseo-pro-badge-success"><?php _e('已启用', 'xyseo-pro'); ?></span>
                        <?php else: ?>
                            <span class="xyseo-pro-badge xyseo-pro-badge-info"><?php _e('未启用', 'xyseo-pro'); ?></span>
                        <?php endif; ?>
                    </td>
                    <td><?php _e('自动推送到百度搜索引擎', 'xyseo-pro'); ?></td>
                </tr>
                <tr>
                    <td><?php _e('Google推送', 'xyseo-pro'); ?></td>
                    <td>
                        <?php if (XYSEO_Pro_Common::get_option('enable_google_push')): ?>
                            <span class="xyseo-pro-badge xyseo-pro-badge-success"><?php _e('已启用', 'xyseo-pro'); ?></span>
                        <?php else: ?>
                            <span class="xyseo-pro-badge xyseo-pro-badge-info"><?php _e('未启用', 'xyseo-pro'); ?></span>
                        <?php endif; ?>
                    </td>
                    <td><?php _e('自动推送到Google搜索引擎', 'xyseo-pro'); ?></td>
                </tr>
                <tr>
                    <td><?php _e('Bing推送', 'xyseo-pro'); ?></td>
                    <td>
                        <?php if (XYSEO_Pro_Common::get_option('enable_bing_push')): ?>
                            <span class="xyseo-pro-badge xyseo-pro-badge-success"><?php _e('已启用', 'xyseo-pro'); ?></span>
                        <?php else: ?>
                            <span class="xyseo-pro-badge xyseo-pro-badge-info"><?php _e('未启用', 'xyseo-pro'); ?></span>
                        <?php endif; ?>
                    </td>
                    <td><?php _e('自动推送到Bing搜索引擎', 'xyseo-pro'); ?></td>
                </tr>
                <tr>
                    <td><?php _e('站点地图', 'xyseo-pro'); ?></td>
                    <td>
                        <?php if (XYSEO_Pro_Common::get_option('enable_sitemap')): ?>
                            <span class="xyseo-pro-badge xyseo-pro-badge-success"><?php _e('已启用', 'xyseo-pro'); ?></span>
                        <?php else: ?>
                            <span class="xyseo-pro-badge xyseo-pro-badge-info"><?php _e('未启用', 'xyseo-pro'); ?></span>
                        <?php endif; ?>
                    </td>
                    <td><?php _e('自动生成XML站点地图', 'xyseo-pro'); ?></td>
                </tr>
                <tr>
                    <td><?php _e('自动内链', 'xyseo-pro'); ?></td>
                    <td>
                        <?php if (XYSEO_Pro_Common::get_option('enable_auto_links')): ?>
                            <span class="xyseo-pro-badge xyseo-pro-badge-success"><?php _e('已启用', 'xyseo-pro'); ?></span>
                        <?php else: ?>
                            <span class="xyseo-pro-badge xyseo-pro-badge-info"><?php _e('未启用', 'xyseo-pro'); ?></span>
                        <?php endif; ?>
                    </td>
                    <td><?php _e('自动为文章内容添加内链', 'xyseo-pro'); ?></td>
                </tr>
                <tr>
                    <td><?php _e('蜘蛛追踪', 'xyseo-pro'); ?></td>
                    <td>
                        <?php if (XYSEO_Pro_Common::get_option('track_spiders')): ?>
                            <span class="xyseo-pro-badge xyseo-pro-badge-success"><?php _e('已启用', 'xyseo-pro'); ?></span>
                        <?php else: ?>
                            <span class="xyseo-pro-badge xyseo-pro-badge-info"><?php _e('未启用', 'xyseo-pro'); ?></span>
                        <?php endif; ?>
                    </td>
                    <td><?php _e('追踪搜索引擎蜘蛛访问', 'xyseo-pro'); ?></td>
                </tr>
                <tr>
                    <td><?php _e('流量统计', 'xyseo-pro'); ?></td>
                    <td>
                        <?php if (XYSEO_Pro_Common::get_option('track_traffic')): ?>
                            <span class="xyseo-pro-badge xyseo-pro-badge-success"><?php _e('已启用', 'xyseo-pro'); ?></span>
                        <?php else: ?>
                            <span class="xyseo-pro-badge xyseo-pro-badge-info"><?php _e('未启用', 'xyseo-pro'); ?></span>
                        <?php endif; ?>
                    </td>
                    <td><?php _e('统计网站访问流量', 'xyseo-pro'); ?></td>
                </tr>
                <tr>
                    <td><?php _e('图片Alt优化', 'xyseo-pro'); ?></td>
                    <td>
                        <?php if (XYSEO_Pro_Common::get_option('auto_image_alt')): ?>
                            <span class="xyseo-pro-badge xyseo-pro-badge-success"><?php _e('已启用', 'xyseo-pro'); ?></span>
                        <?php else: ?>
                            <span class="xyseo-pro-badge xyseo-pro-badge-info"><?php _e('未启用', 'xyseo-pro'); ?></span>
                        <?php endif; ?>
                    </td>
                    <td><?php _e('自动为图片添加Alt标签', 'xyseo-pro'); ?></td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- 系统信息 -->
    <div class="xyseo-pro-card">
        <h2><?php _e('系统信息', 'xyseo-pro'); ?></h2>
        <table class="xyseo-pro-table">
            <tbody>
                <tr>
                    <td><?php _e('PHP版本', 'xyseo-pro'); ?></td>
                    <td><?php echo PHP_VERSION; ?></td>
                    <td>
                        <?php if (version_compare(PHP_VERSION, '7.2.0', '>=')): ?>
                            <span class="xyseo-pro-badge xyseo-pro-badge-success"><?php _e('兼容', 'xyseo-pro'); ?></span>
                        <?php else: ?>
                            <span class="xyseo-pro-badge xyseo-pro-badge-danger"><?php _e('不兼容', 'xyseo-pro'); ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td><?php _e('WordPress版本', 'xyseo-pro'); ?></td>
                    <td><?php echo get_bloginfo('version'); ?></td>
                    <td>
                        <?php if (version_compare(get_bloginfo('version'), '5.0', '>=')): ?>
                            <span class="xyseo-pro-badge xyseo-pro-badge-success"><?php _e('兼容', 'xyseo-pro'); ?></span>
                        <?php else: ?>
                            <span class="xyseo-pro-badge xyseo-pro-badge-danger"><?php _e('不兼容', 'xyseo-pro'); ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td><?php _e('插件版本', 'xyseo-pro'); ?></td>
                    <td><?php echo XYSEO_PRO_VERSION; ?></td>
                    <td>-</td>
                </tr>
                <tr>
                    <td><?php _e('数据库版本', 'xyseo-pro'); ?></td>
                    <td><?php echo get_option('xyseo_pro_db_version', __('未安装', 'xyseo-pro')); ?></td>
                    <td>-</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<script>
// 图表数据加载和广告自动刷新
jQuery(document).ready(function($) {
    // 广告刷新间隔（毫秒），默认5分钟
    var adsRefreshInterval = 300000;
    
    // 加载广告数据
    function loadAds() {
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'xyseo_pro_refresh_ads',
                nonce: xyseo_pro_admin.nonce
            },
            success: function(response) {
                if (response.success && response.data && response.data.ads && response.data.ads.length > 0) {
                    var html = '';
                    var count = 0;
                    $.each(response.data.ads, function(index, ad) {
                        if (count >= 16) return false; // 最多显示16个（2行）
                        // 只显示已发布的广告 (status == 1)
                        if (ad.status == 1) {
                            var title = ad.title || '';
                            var description = ad.description || '';
                            var url = ad.url || '#';
                            var color = ad.color || '#334155';
                            
                            // 卡片式布局，显示标题和描述
                            html += '<a href="' + url + '" class="xyseo-pro-ad-card" target="_blank" rel="noopener">';
                            html += '<div class="xyseo-pro-ad-card-title" style="color: ' + color + '">' + title + '</div>';
                            html += '<div class="xyseo-pro-ad-card-desc">' + description + '</div>';
                            html += '</a>';
                            count++;
                        }
                    });
                    
                    if (html) {
                        $('#xyseo-pro-ads-content').html(html);
                    } else {
                        $('#xyseo-pro-ads-content').html('<div style="text-align:center;color:#94a3b8;padding:10px;">暂无推荐内容</div>');
                    }
                } else {
                    $('#xyseo-pro-ads-content').html('<div style="text-align:center;color:#94a3b8;padding:10px;">暂无推荐内容</div>');
                }
            },
            error: function() {
                $('#xyseo-pro-ads-content').html('<div style="text-align:center;color:#94a3b8;padding:10px;">加载中...</div>');
            }
        });
    }
    
    // 页面加载时立即获取广告
    loadAds();
    
    // 设置定时自动刷新广告
    setInterval(loadAds, adsRefreshInterval);
    
    // 检查更新功能
    var updateData = null; // 保存更新信息
    
    function checkUpdate(force) {
        var $status = $('#xyseo-pro-update-status');
        var $btn = $('#xyseo-pro-check-update-btn');
        var $updateBtn = $('#xyseo-pro-do-update-btn');
        
        // 显示检查中状态
        $status.find('span').hide();
        $status.find('.xyseo-pro-update-checking').show();
        $btn.prop('disabled', true);
        $updateBtn.hide();
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'xyseo_pro_check_update',
                nonce: xyseo_pro_admin.nonce,
                force: force ? '1' : '0'
            },
            success: function(response) {
                $status.find('span').hide();
                $btn.prop('disabled', false);
                
                if (response.success && response.data) {
                    var data = response.data;
                    updateData = data; // 保存更新信息
                    
                    // 调试：在控制台输出完整返回数据
                    console.log('=== XYSEO Pro 更新检查 ===');
                    console.log('完整响应:', response);
                    console.log('数据对象:', data);
                    console.log('has_update:', data.has_update);
                    console.log('latest_version:', data.latest_version);
                    console.log('package_url:', data.package_url);
                    console.log('download_url:', data.download_url);
                    
                    if (data.has_update) {
                        // 有新版本 - 显示最新版本号
                        var latestVersion = data.latest_version || '未知';
                        console.log('显示版本号:', latestVersion);
                        
                        // 设置版本号（带错误处理）
                        try {
                            var verEl = document.getElementById('xyseo-latest-ver');
                            if (verEl) {
                                verEl.innerHTML = 'v' + latestVersion;
                            } else {
                                console.log('警告：找不到版本号元素 xyseo-latest-ver');
                            }
                        } catch(e) {
                            console.log('设置版本号出错:', e);
                        }
                        
                        $status.find('.xyseo-pro-update-available').show();
                        
                        // 显示一键更新按钮
                        if (data.package_url || data.download_url) {
                            $updateBtn.show();
                        }
                    } else {
                        // 已是最新版本
                        $status.find('.xyseo-pro-update-latest').show();
                        $updateBtn.hide();
                    }
                } else {
                    // 检查失败
                    var errorMsg = response.data && response.data.message ? response.data.message : '检查更新失败';
                    $status.find('.xyseo-pro-error-message').text(errorMsg);
                    $status.find('.xyseo-pro-update-error').show();
                }
            },
            error: function() {
                $status.find('span').hide();
                $btn.prop('disabled', false);
                $status.find('.xyseo-pro-error-message').text('网络错误，请稍后重试');
                $status.find('.xyseo-pro-update-error').show();
            }
        });
    }
    
    // 一键更新功能
    function doUpdate() {
        console.log('=== 一键更新 ===');
        console.log('updateData:', updateData);
        
        if (!updateData || !updateData.has_update) {
            alert('请先点击"检查更新"按钮');
            return;
        }
        
        var $status = $('#xyseo-pro-update-status');
        var $btn = $('#xyseo-pro-check-update-btn');
        var $updateBtn = $('#xyseo-pro-do-update-btn');
        
        // 确认更新
        if (!confirm('确定要更新到 v' + updateData.latest_version + ' 吗？\n\n更新前会自动备份当前版本。')) {
            return;
        }
        
        console.log('开始更新，package_url:', updateData.package_url || updateData.download_url);
        
        // 显示更新进度
        $status.find('span').hide();
        $status.find('.xyseo-pro-update-progress').show();
        $status.find('.xyseo-pro-progress-message').text('正在下载更新包...');
        $btn.prop('disabled', true);
        $updateBtn.prop('disabled', true);
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'xyseo_pro_do_update',
                nonce: xyseo_pro_admin.nonce,
                package_url: updateData.package_url || updateData.download_url,
                version: updateData.latest_version
            },
            success: function(response) {
                console.log('更新响应:', response);
                $btn.prop('disabled', false);
                $updateBtn.prop('disabled', false);
                
                if (response.success) {
                    $status.find('span').hide();
                    $status.find('.xyseo-pro-update-latest').show();
                    $updateBtn.hide();
                    
                    // 更新成功提示
                    alert('更新成功！页面将自动刷新。');
                    location.reload();
                } else {
                    $status.find('span').hide();
                    // 显示详细错误信息
                    var errorMsg = '更新失败';
                    if (response.data) {
                        if (response.data.message) {
                            errorMsg = response.data.message;
                        }
                        // 如果有额外的错误详情，也显示出来
                        if (response.data.error && response.data.error !== response.data.message) {
                            errorMsg += ' (' + response.data.error + ')';
                        }
                    }
                    console.log('更新失败详情:', response.data);
                    $status.find('.xyseo-pro-error-message').text(errorMsg);
                    $status.find('.xyseo-pro-update-error').show();
                    $updateBtn.show();
                }
            },
            error: function(xhr, status, error) {
                console.log('AJAX错误:', status, error);
                $status.find('span').hide();
                $btn.prop('disabled', false);
                $updateBtn.prop('disabled', false);
                $status.find('.xyseo-pro-error-message').text('更新请求失败，请稍后重试');
                $status.find('.xyseo-pro-update-error').show();
                $updateBtn.show();
            }
        });
    }
    
    // 页面加载时自动检查更新（使用缓存）
    checkUpdate(false);
    
    // 点击按钮强制检查更新
    $('#xyseo-pro-check-update-btn').on('click', function() {
        checkUpdate(true);
    });
    
    // 点击一键更新按钮
    $('#xyseo-pro-do-update-btn').on('click', function() {
        doUpdate();
    });
    
    // 加载图表数据
    $.ajax({
        url: ajaxurl,
        type: 'POST',
        data: {
            action: 'xyseo_pro_get_chart_data',
            nonce: xyseo_pro_admin.nonce
        },
        success: function(response) {
            if (response.success && response.data) {
                renderCharts(response.data);
            }
        }
    });
    
    function renderCharts(data) {
        // 蜘蛛访问趋势图
        if (typeof Chart !== 'undefined' && document.getElementById('spider-trend-chart')) {
            new Chart(document.getElementById('spider-trend-chart'), {
                type: 'line',
                data: {
                    labels: data.spider_trend.labels,
                    datasets: [{
                        label: '<?php echo esc_js(__('蜘蛛访问', 'xyseo-pro')); ?>',
                        data: data.spider_trend.values,
                        borderColor: '#4CAF50',
                        backgroundColor: 'rgba(76, 175, 80, 0.1)',
                        fill: true,
                        tension: 0.4
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        y: { beginAtZero: true }
                    }
                }
            });
        }
        
        // 流量趋势图
        if (typeof Chart !== 'undefined' && document.getElementById('traffic-trend-chart')) {
            new Chart(document.getElementById('traffic-trend-chart'), {
                type: 'line',
                data: {
                    labels: data.traffic_trend.labels,
                    datasets: [{
                        label: '<?php echo esc_js(__('访问量', 'xyseo-pro')); ?>',
                        data: data.traffic_trend.values,
                        borderColor: '#2196F3',
                        backgroundColor: 'rgba(33, 150, 243, 0.1)',
                        fill: true,
                        tension: 0.4
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        y: { beginAtZero: true }
                    }
                }
            });
        }
    }
});
</script>
