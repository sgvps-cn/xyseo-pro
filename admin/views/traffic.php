<?php
/**
 * 流量统计视图
 */

defined('ABSPATH') || exit;
?>

<div class="wrap xyseo-pro-wrapper">
    <h1><?php _e('星耀云SEO - 流量统计', 'xyseo-pro'); ?></h1>

    <div class="xyseo-pro-notice xyseo-pro-notice-info">
        <?php _e('统计和分析网站访问流量，了解用户行为和访问来源。', 'xyseo-pro'); ?>
    </div>

    <!-- 时间范围选择 -->
    <div class="xyseo-pro-card">
        <form method="get" action="">
            <input type="hidden" name="page" value="xyseo-pro-traffic" />
            <label><?php _e('统计天数', 'xyseo-pro'); ?>：</label>
            <select name="days" class="xyseo-pro-form-input" onchange="this.form.submit()">
                <option value="7" <?php selected($days, 7); ?>>7天</option>
                <option value="14" <?php selected($days, 14); ?>>14天</option>
                <option value="30" <?php selected($days, 30); ?>>30天</option>
                <option value="90" <?php selected($days, 90); ?>>90天</option>
            </select>
        </form>
    </div>

    <!-- 流量统计 -->
    <div class="xyseo-pro-stats-grid">
        <div class="xyseo-pro-stat-card">
            <div class="xyseo-pro-stat-label"><?php _e('总访问量', 'xyseo-pro'); ?></div>
            <div class="xyseo-pro-stat-value"><?php echo number_format($stats['total_visits'] ?? 0); ?></div>
        </div>

        <div class="xyseo-pro-stat-card green">
            <div class="xyseo-pro-stat-label"><?php _e('今日访问', 'xyseo-pro'); ?></div>
            <div class="xyseo-pro-stat-value"><?php echo number_format($stats['today_visits'] ?? 0); ?></div>
        </div>

        <div class="xyseo-pro-stat-card orange">
            <div class="xyseo-pro-stat-label"><?php _e('新访客', 'xyseo-pro'); ?></div>
            <div class="xyseo-pro-stat-value"><?php echo number_format($stats['new_visitors'] ?? 0); ?></div>
        </div>

        <div class="xyseo-pro-stat-card blue">
            <div class="xyseo-pro-stat-label"><?php _e('独立访客', 'xyseo-pro'); ?></div>
            <div class="xyseo-pro-stat-value"><?php echo number_format($stats['unique_visitors'] ?? 0); ?></div>
        </div>
    </div>

    <!-- 图表区域 -->
    <div class="xyseo-pro-charts-grid" style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; margin-bottom: 20px;">
        <!-- 访问趋势 -->
        <div class="xyseo-pro-card">
            <h2><?php _e('访问趋势', 'xyseo-pro'); ?></h2>
            <div class="xyseo-pro-chart-container">
                <canvas id="xyseo_pro_traffic_chart" height="250"></canvas>
            </div>
        </div>
        
        <!-- 设备类型饼图 -->
        <div class="xyseo-pro-card">
            <h2><?php _e('设备类型分布', 'xyseo-pro'); ?></h2>
            <div class="xyseo-pro-chart-container">
                <canvas id="xyseo_pro_device_pie_chart" height="250"></canvas>
            </div>
        </div>
    </div>

    <!-- 设备统计 -->
    <div class="xyseo-pro-card">
        <h2><?php _e('设备统计', 'xyseo-pro'); ?></h2>
        <table class="xyseo-pro-table">
            <thead>
                <tr>
                    <th><?php _e('设备类型', 'xyseo-pro'); ?></th>
                    <th><?php _e('访问次数', 'xyseo-pro'); ?></th>
                    <th><?php _e('占比', 'xyseo-pro'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $device_stats = $stats['by_device'] ?? array();
                $total = $stats['total_visits'] > 0 ? $stats['total_visits'] : 1;
                if (!empty($device_stats)): 
                    $labels_map = array(
                        'desktop' => __('桌面端', 'xyseo-pro'),
                        'mobile' => __('移动端', 'xyseo-pro'),
                        'tablet' => __('平板', 'xyseo-pro')
                    );
                    foreach ($device_stats as $device): 
                        $percentage = round(($device['visits'] / $total) * 100, 1);
                ?>
                    <tr>
                        <td>
                            <?php 
                            $device_type = $device['device_category'] ?? 'unknown';
                            echo isset($labels_map[$device_type]) ? $labels_map[$device_type] : esc_html($device_type); 
                            ?>
                        </td>
                        <td><?php echo number_format($device['visits']); ?></td>
                        <td>
                            <div class="xyseo-pro-progress-bar">
                                <div class="xyseo-pro-progress-fill" style="width: <?php echo esc_attr($percentage); ?>%;"></div>
                            </div>
                            <?php echo esc_html($percentage); ?>%
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="3"><?php _e('暂无数据', 'xyseo-pro'); ?></td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- 浏览器统计 -->
    <div class="xyseo-pro-card">
        <h2><?php _e('浏览器统计', 'xyseo-pro'); ?></h2>
        <table class="xyseo-pro-table">
            <thead>
                <tr>
                    <th><?php _e('浏览器', 'xyseo-pro'); ?></th>
                    <th><?php _e('访问次数', 'xyseo-pro'); ?></th>
                    <th><?php _e('占比', 'xyseo-pro'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $browser_stats = $stats['by_browser'] ?? array();
                if (!empty($browser_stats)): 
                    foreach ($browser_stats as $browser): 
                        $percentage = round(($browser['visits'] / $total) * 100, 1);
                ?>
                    <tr>
                        <td><?php echo esc_html($browser['browser']); ?></td>
                        <td><?php echo number_format($browser['visits']); ?></td>
                        <td>
                            <div class="xyseo-pro-progress-bar">
                                <div class="xyseo-pro-progress-fill" style="width: <?php echo esc_attr($percentage); ?>%;"></div>
                            </div>
                            <?php echo esc_html($percentage); ?>%
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="3"><?php _e('暂无数据', 'xyseo-pro'); ?></td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- 热门页面 -->
    <div class="xyseo-pro-card">
        <h2><?php _e('热门页面', 'xyseo-pro'); ?></h2>
        <table class="xyseo-pro-table">
            <thead>
                <tr>
                    <th><?php _e('页面URL', 'xyseo-pro'); ?></th>
                    <th><?php _e('访问次数', 'xyseo-pro'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $top_pages = $stats['top_pages'] ?? array();
                if (!empty($top_pages)): 
                    foreach ($top_pages as $page): 
                ?>
                    <tr>
                        <td>
                            <a href="<?php echo esc_url($page['page_url']); ?>" target="_blank">
                                <?php echo esc_html(XYSEO_Pro_Common::truncate_string($page['page_url'], 60)); ?>
                            </a>
                        </td>
                        <td><?php echo number_format($page['visits']); ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="2"><?php _e('暂无数据', 'xyseo-pro'); ?></td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
// 准备图表数据
$chart_labels = array();
$chart_data = array();
$chart_unique = array();

if (!empty($stats['by_date'])) {
    foreach ($stats['by_date'] as $date_stat) {
        $chart_labels[] = date('m/d', strtotime($date_stat['date']));
        $chart_data[] = intval($date_stat['visits']);
        $chart_unique[] = intval($date_stat['unique_visitors'] ?? 0);
    }
    // 反转数组使日期从旧到新排列
    $chart_labels = array_reverse($chart_labels);
    $chart_data = array_reverse($chart_data);
    $chart_unique = array_reverse($chart_unique);
}

// 设备类型饼图数据
$device_labels = array();
$device_data = array();
$device_colors = array('#4CAF50', '#2196F3', '#FF9800', '#E91E63', '#9C27B0');

$labels_map = array(
    'desktop' => __('桌面端', 'xyseo-pro'),
    'mobile' => __('移动端', 'xyseo-pro'),
    'tablet' => __('平板', 'xyseo-pro')
);

if (!empty($device_stats)) {
    foreach ($device_stats as $device) {
        $device_type = $device['device_category'] ?? 'unknown';
        $device_labels[] = isset($labels_map[$device_type]) ? $labels_map[$device_type] : $device_type;
        $device_data[] = intval($device['visits']);
    }
}
?>

<script type="text/javascript">
jQuery(document).ready(function($) {
    // 绘制访问趋势图
    if (typeof Chart !== 'undefined' && document.getElementById('xyseo_pro_traffic_chart')) {
        var ctx = document.getElementById('xyseo_pro_traffic_chart').getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($chart_labels); ?>,
                datasets: [{
                    label: '<?php echo esc_js(__('访问量', 'xyseo-pro')); ?>',
                    data: <?php echo json_encode($chart_data); ?>,
                    borderColor: '#2196F3',
                    backgroundColor: 'rgba(33, 150, 243, 0.1)',
                    fill: true,
                    tension: 0.4
                }, {
                    label: '<?php echo esc_js(__('独立访客', 'xyseo-pro')); ?>',
                    data: <?php echo json_encode($chart_unique); ?>,
                    borderColor: '#4CAF50',
                    backgroundColor: 'rgba(76, 175, 80, 0.1)',
                    fill: false,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: true, position: 'top' }
                },
                scales: {
                    y: { beginAtZero: true }
                }
            }
        });
    }
    
    // 绘制设备类型饼图
    if (typeof Chart !== 'undefined' && document.getElementById('xyseo_pro_device_pie_chart')) {
        var pieCtx = document.getElementById('xyseo_pro_device_pie_chart').getContext('2d');
        new Chart(pieCtx, {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode($device_labels); ?>,
                datasets: [{
                    data: <?php echo json_encode($device_data); ?>,
                    backgroundColor: <?php echo json_encode(array_slice($device_colors, 0, max(1, count($device_labels)))); ?>,
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'right',
                        labels: { padding: 15 }
                    }
                }
            }
        });
    }
});
</script>
