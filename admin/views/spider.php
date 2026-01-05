<?php
/**
 * 蜘蛛追踪视图
 */

defined('ABSPATH') || exit;
?>

<div class="wrap xyseo-pro-wrapper">
    <h1><?php _e('星耀云SEO - 蜘蛛追踪', 'xyseo-pro'); ?></h1>

    <div class="xyseo-pro-notice xyseo-pro-notice-info">
        <?php _e('追踪和统计搜索引擎蜘蛛的访问情况，了解网站收录状态。', 'xyseo-pro'); ?>
    </div>

    <!-- 蜘蛛统计 -->
    <div class="xyseo-pro-stats-grid">
        <div class="xyseo-pro-stat-card">
            <div class="xyseo-pro-stat-label"><?php _e('总访问次数', 'xyseo-pro'); ?></div>
            <div class="xyseo-pro-stat-value"><?php echo number_format($stats['total_visits'] ?? 0); ?></div>
        </div>

        <div class="xyseo-pro-stat-card green">
            <div class="xyseo-pro-stat-label"><?php _e('今日访问', 'xyseo-pro'); ?></div>
            <div class="xyseo-pro-stat-value"><?php echo number_format($stats['today_visits'] ?? 0); ?></div>
        </div>

        <div class="xyseo-pro-stat-card orange">
            <div class="xyseo-pro-stat-label"><?php _e('蜘蛛种类', 'xyseo-pro'); ?></div>
            <div class="xyseo-pro-stat-value"><?php echo number_format(count($stats['by_spider'] ?? array())); ?></div>
        </div>

        <div class="xyseo-pro-stat-card blue">
            <div class="xyseo-pro-stat-label"><?php _e('统计天数', 'xyseo-pro'); ?></div>
            <div class="xyseo-pro-stat-value"><?php echo intval($days); ?></div>
        </div>
    </div>

    <!-- 图表区域 -->
    <div class="xyseo-pro-charts-grid" style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; margin-bottom: 20px;">
        <!-- 访问趋势 -->
        <div class="xyseo-pro-card">
            <h2><?php _e('访问趋势（最近7天）', 'xyseo-pro'); ?></h2>
            <div class="xyseo-pro-chart-container">
                <canvas id="xyseo_pro_spider_chart" height="250"></canvas>
            </div>
        </div>
        
        <!-- 蜘蛛占比饼图 -->
        <div class="xyseo-pro-card">
            <h2><?php _e('蜘蛛访问占比', 'xyseo-pro'); ?></h2>
            <div class="xyseo-pro-chart-container">
                <canvas id="xyseo_pro_spider_pie_chart" height="250"></canvas>
            </div>
        </div>
    </div>

    <!-- 各搜索引擎统计 -->
    <div class="xyseo-pro-card">
        <h2><?php _e('搜索引擎统计', 'xyseo-pro'); ?></h2>
        <table class="xyseo-pro-table">
            <thead>
                <tr>
                    <th><?php _e('搜索引擎', 'xyseo-pro'); ?></th>
                    <th><?php _e('访问次数', 'xyseo-pro'); ?></th>
                    <th><?php _e('占比', 'xyseo-pro'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($stats['by_spider'])): ?>
                    <?php 
                    $total = $stats['total_visits'] > 0 ? $stats['total_visits'] : 1;
                    foreach ($stats['by_spider'] as $spider): 
                        $percentage = round(($spider['visits'] / $total) * 100, 1);
                    ?>
                        <tr>
                            <td>
                                <span class="xyseo-pro-spider-icon"></span>
                                <?php echo esc_html($spider['spider_identifier']); ?>
                            </td>
                            <td><?php echo number_format($spider['visits']); ?></td>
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

    <!-- 访问记录 -->
    <div class="xyseo-pro-card">
        <h2><?php _e('最近访问记录', 'xyseo-pro'); ?></h2>

        <form method="get" action="">
            <input type="hidden" name="page" value="xyseo-pro-spider" />

            <table class="form-table">
                <tr>
                    <th><?php _e('筛选搜索引擎', 'xyseo-pro'); ?></th>
                    <td>
                        <select name="spider" class="xyseo-pro-form-input">
                            <option value=""><?php _e('全部', 'xyseo-pro'); ?></option>
                            <?php foreach ($spider_list as $s): ?>
                                <option value="<?php echo esc_attr($s); ?>" <?php selected($spider ?? '', $s); ?>>
                                    <?php echo esc_html($s); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                </tr>
            </table>

            <p class="submit">
                <input type="submit" 
                       class="button button-primary xyseo-pro-btn xyseo-pro-btn-sm" 
                       value="<?php esc_attr_e('筛选', 'xyseo-pro'); ?>" />
                <a href="<?php echo admin_url('admin.php?page=xyseo-pro-spider'); ?>" class="button">
                    <?php _e('重置', 'xyseo-pro'); ?>
                </a>
            </p>
        </form>

        <table class="xyseo-pro-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th><?php _e('搜索引擎', 'xyseo-pro'); ?></th>
                    <th><?php _e('访问页面', 'xyseo-pro'); ?></th>
                    <th><?php _e('IP地址', 'xyseo-pro'); ?></th>
                    <th>User Agent</th>
                    <th><?php _e('访问时间', 'xyseo-pro'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($logs)): ?>
                    <?php foreach ($logs as $visit): ?>
                        <tr>
                            <td>#<?php echo esc_html($visit['log_id']); ?></td>
                            <td>
                                <span class="xyseo-pro-badge xyseo-pro-badge-info">
                                    <?php echo esc_html($visit['spider_identifier']); ?>
                                </span>
                            </td>
                            <td>
                                <a href="<?php echo esc_url($visit['visited_page']); ?>" target="_blank">
                                    <?php echo esc_html(XYSEO_Pro_Common::truncate_string($visit['visited_page'], 50)); ?>
                                </a>
                            </td>
                            <td><?php echo esc_html($visit['client_ip']); ?></td>
                            <td>
                                <div class="xyseo-pro-user-agent" title="<?php echo esc_attr($visit['user_agent_str']); ?>">
                                    <?php echo esc_html(XYSEO_Pro_Common::truncate_string($visit['user_agent_str'], 30)); ?>
                                </div>
                            </td>
                            <td>
                                <?php echo XYSEO_Pro_Common::time_ago($visit['visit_time']); ?><br>
                                <small><?php echo date('Y-m-d H:i:s', strtotime($visit['visit_time'])); ?></small>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6"><?php _e('暂无访问记录', 'xyseo-pro'); ?></td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
// 准备图表数据
$pie_labels = array();
$pie_data = array();
$pie_colors = array('#4CAF50', '#2196F3', '#FF9800', '#E91E63', '#9C27B0', '#00BCD4', '#795548', '#607D8B');

// 准备趋势图数据
$chart_labels = array();
$chart_data = array();

if (!empty($stats['by_spider'])) {
    foreach ($stats['by_spider'] as $index => $spider) {
        $pie_labels[] = $spider['spider_identifier'];
        $pie_data[] = intval($spider['visits']);
    }
}

if (!empty($stats['by_date'])) {
    foreach ($stats['by_date'] as $date_stat) {
        $chart_labels[] = date('m/d', strtotime($date_stat['date']));
        $chart_data[] = intval($date_stat['visits']);
    }
    // 反转数组使日期从旧到新排列
    $chart_labels = array_reverse($chart_labels);
    $chart_data = array_reverse($chart_data);
}
?>

<script type="text/javascript">
jQuery(document).ready(function($) {
    // 绘制访问趋势图
    if (typeof Chart !== 'undefined' && document.getElementById('xyseo_pro_spider_chart')) {
        var ctx = document.getElementById('xyseo_pro_spider_chart').getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode(isset($chart_labels) ? $chart_labels : array()); ?>,
                datasets: [{
                    label: '<?php echo esc_js(__('蜘蛛访问次数', 'xyseo-pro')); ?>',
                    data: <?php echo json_encode(isset($chart_data) ? $chart_data : array()); ?>,
                    borderColor: '#4CAF50',
                    backgroundColor: 'rgba(76, 175, 80, 0.1)',
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: { beginAtZero: true }
                }
            }
        });
    }
    
    // 绘制蜘蛛占比饼图
    if (typeof Chart !== 'undefined' && document.getElementById('xyseo_pro_spider_pie_chart')) {
        var pieCtx = document.getElementById('xyseo_pro_spider_pie_chart').getContext('2d');
        new Chart(pieCtx, {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode($pie_labels); ?>,
                datasets: [{
                    data: <?php echo json_encode($pie_data); ?>,
                    backgroundColor: <?php echo json_encode(array_slice($pie_colors, 0, count($pie_labels))); ?>,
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
