<?php
/**
 * 死链检测管理页面（合并版）
 * 
 * 包含：死链列表、定时检测设置、检测历史
 * 
 * @package XYSEO_Pro
 * @since 3.1.0
 */

defined('ABSPATH') || exit;

$link_checker = XYSEO_Pro_Link_Checker::get_instance();
$stats = $link_checker->get_stats();
$config = $link_checker->get_config();
$status = $link_checker->get_detection_status();
$history = $link_checker->get_detection_history();

// 获取配置和状态
$all_config = $config->get_all();
$frequency_options = $config->get_frequency_options();
$current_status = $status->get_status();
$progress = $status->get_progress();
$last_check = $status->get_last_check_info();
$next_check = $status->get_next_check_time();

// 获取历史记录和文件信息
$history_records = $history->get_records(5);
$history_stats = $history->get_stats(30);
$files_info = XYSEO_Pro_Link_Checker::get_broken_links_files_info();

// 当前标签页
$current_tab = isset($_GET['tab']) ? sanitize_text_field($_GET['tab']) : 'overview';
?>

<div class="wrap xyseo-pro-wrapper">
    <h1><?php _e('死链检测', 'xyseo-pro'); ?></h1>
    
    <!-- 标签页导航 -->
    <nav class="nav-tab-wrapper xyseo-nav-tabs">
        <a href="?page=xyseo-pro-broken-links&tab=overview" class="nav-tab <?php echo $current_tab === 'overview' ? 'nav-tab-active' : ''; ?>">
            <span class="dashicons dashicons-dashboard"></span> <?php _e('概览', 'xyseo-pro'); ?>
        </a>
        <a href="?page=xyseo-pro-broken-links&tab=links" class="nav-tab <?php echo $current_tab === 'links' ? 'nav-tab-active' : ''; ?>">
            <span class="dashicons dashicons-warning"></span> <?php _e('死链列表', 'xyseo-pro'); ?>
        </a>
        <a href="?page=xyseo-pro-broken-links&tab=schedule" class="nav-tab <?php echo $current_tab === 'schedule' ? 'nav-tab-active' : ''; ?>">
            <span class="dashicons dashicons-clock"></span> <?php _e('定时设置', 'xyseo-pro'); ?>
        </a>
        <a href="?page=xyseo-pro-broken-links&tab=history" class="nav-tab <?php echo $current_tab === 'history' ? 'nav-tab-active' : ''; ?>">
            <span class="dashicons dashicons-backup"></span> <?php _e('检测历史', 'xyseo-pro'); ?>
        </a>
    </nav>

    <?php if ($current_tab === 'overview'): ?>
    <!-- ========== 概览标签页 ========== -->
    
    <!-- 统计卡片 -->
    <div class="xyseo-pro-stats-grid xyseo-stats-4col">
        <div class="xyseo-pro-stat-card red">
            <div class="xyseo-pro-stat-label"><?php _e('死链总数', 'xyseo-pro'); ?></div>
            <div class="xyseo-pro-stat-value" id="stat-total"><?php echo intval($stats['total']); ?></div>
        </div>
        <div class="xyseo-pro-stat-card orange">
            <div class="xyseo-pro-stat-label"><?php _e('内部死链', 'xyseo-pro'); ?></div>
            <div class="xyseo-pro-stat-value" id="stat-internal"><?php echo intval($stats['internal']); ?></div>
        </div>
        <div class="xyseo-pro-stat-card">
            <div class="xyseo-pro-stat-label"><?php _e('外部死链', 'xyseo-pro'); ?></div>
            <div class="xyseo-pro-stat-value" id="stat-external"><?php echo intval($stats['external']); ?></div>
        </div>
        <div class="xyseo-pro-stat-card blue">
            <div class="xyseo-pro-stat-label"><?php _e('已忽略', 'xyseo-pro'); ?></div>
            <div class="xyseo-pro-stat-value" id="stat-dismissed"><?php echo intval($stats['dismissed']); ?></div>
        </div>
    </div>
    
    <!-- 检测状态卡片 -->
    <div class="xyseo-pro-card">
        <h2>
            <?php _e('检测状态', 'xyseo-pro'); ?>
            <span class="xyseo-pro-badge xyseo-pro-badge-<?php echo $current_status === 'running' ? 'success' : ($current_status === 'paused' ? 'warning' : 'info'); ?>" id="current-status-badge">
                <?php echo esc_html($status->get_status_label()); ?>
            </span>
        </h2>
        
        <div class="xyseo-status-grid">
            <div class="xyseo-status-item">
                <span class="status-label"><?php _e('下次检测', 'xyseo-pro'); ?></span>
                <span class="status-value" id="next-check-time"><?php echo $next_check ? esc_html($next_check) : __('未安排', 'xyseo-pro'); ?></span>
            </div>
            <div class="xyseo-status-item">
                <span class="status-label"><?php _e('上次检测', 'xyseo-pro'); ?></span>
                <span class="status-value"><?php echo $last_check['time'] ? esc_html($last_check['time']) : __('从未', 'xyseo-pro'); ?></span>
            </div>
            <div class="xyseo-status-item">
                <span class="status-label"><?php _e('检测频率', 'xyseo-pro'); ?></span>
                <span class="status-value"><?php echo esc_html($frequency_options[$all_config['frequency']] ?? __('未设置', 'xyseo-pro')); ?></span>
            </div>
            <div class="xyseo-status-item">
                <span class="status-label"><?php _e('定时检测', 'xyseo-pro'); ?></span>
                <span class="status-value">
                    <?php if ($all_config['enabled']): ?>
                        <span class="xyseo-pro-badge xyseo-pro-badge-success"><?php _e('已启用', 'xyseo-pro'); ?></span>
                    <?php else: ?>
                        <span class="xyseo-pro-badge xyseo-pro-badge-info"><?php _e('未启用', 'xyseo-pro'); ?></span>
                    <?php endif; ?>
                </span>
            </div>
        </div>
        
        <!-- 进度条 -->
        <div id="detection-progress" class="xyseo-progress-wrapper" style="<?php echo $current_status === 'running' ? '' : 'display:none;'; ?>">
            <div class="progress-info">
                <span><?php _e('检测进度', 'xyseo-pro'); ?></span>
                <span id="progress-percent"><?php echo intval($progress['percentage']); ?>%</span>
            </div>
            <div class="progress-track">
                <div class="progress-fill" id="progress-fill" style="width: <?php echo intval($progress['percentage']); ?>%;"></div>
            </div>
            <div class="progress-detail" id="progress-detail">
                <?php printf(__('已检测 %d / %d 篇文章', 'xyseo-pro'), intval($progress['checked']), intval($progress['total'])); ?>
            </div>
        </div>
        
        <!-- 操作按钮 -->
        <div class="xyseo-pro-btn-group">
            <button type="button" id="btn-trigger-check" class="xyseo-pro-btn xyseo-pro-btn-primary" <?php echo $current_status === 'running' ? 'disabled' : ''; ?>>
                <span class="dashicons dashicons-search"></span> <?php _e('立即检测', 'xyseo-pro'); ?>
            </button>
            <button type="button" id="btn-pause-check" class="xyseo-pro-btn xyseo-pro-btn-warning" <?php echo $current_status !== 'running' ? 'disabled' : ''; ?>>
                <span class="dashicons dashicons-controls-pause"></span> <?php _e('暂停', 'xyseo-pro'); ?>
            </button>
            <button type="button" id="btn-resume-check" class="xyseo-pro-btn xyseo-pro-btn-success" <?php echo $current_status !== 'paused' ? 'disabled' : ''; ?>>
                <span class="dashicons dashicons-controls-play"></span> <?php _e('恢复', 'xyseo-pro'); ?>
            </button>
            <button type="button" id="btn-cancel-check" class="xyseo-pro-btn xyseo-pro-btn-danger" <?php echo $current_status === 'idle' ? 'disabled' : ''; ?>>
                <span class="dashicons dashicons-no"></span> <?php _e('取消', 'xyseo-pro'); ?>
            </button>
        </div>
    </div>
    
    <!-- 快速检查URL -->
    <div class="xyseo-pro-card">
        <h2><?php _e('快速检查URL', 'xyseo-pro'); ?></h2>
        <div class="xyseo-quick-check">
            <input type="url" id="check-url-input" class="xyseo-pro-form-input" placeholder="https://example.com/page" style="flex:1;" />
            <button type="button" id="btn-do-check" class="xyseo-pro-btn xyseo-pro-btn-primary"><?php _e('检查', 'xyseo-pro'); ?></button>
        </div>
        <div id="check-url-result" class="xyseo-check-result" style="display:none;"></div>
    </div>
    
    <!-- 30天统计 -->
    <div class="xyseo-pro-card">
        <h2><?php _e('30天统计', 'xyseo-pro'); ?></h2>
        <div class="xyseo-mini-stats">
            <div class="xyseo-mini-stat">
                <span class="mini-value"><?php echo intval($history_stats['total_checks']); ?></span>
                <span class="mini-label"><?php _e('检测次数', 'xyseo-pro'); ?></span>
            </div>
            <div class="xyseo-mini-stat">
                <span class="mini-value"><?php echo intval($history_stats['total_posts']); ?></span>
                <span class="mini-label"><?php _e('检测文章', 'xyseo-pro'); ?></span>
            </div>
            <div class="xyseo-mini-stat">
                <span class="mini-value"><?php echo intval($history_stats['total_broken']); ?></span>
                <span class="mini-label"><?php _e('发现死链', 'xyseo-pro'); ?></span>
            </div>
            <div class="xyseo-mini-stat">
                <span class="mini-value"><?php echo intval($history_stats['total_fixed']); ?></span>
                <span class="mini-label"><?php _e('已修复', 'xyseo-pro'); ?></span>
            </div>
        </div>
    </div>

    <?php elseif ($current_tab === 'links'): ?>
    <!-- ========== 死链列表标签页 ========== -->
    
    <!-- 操作栏 -->
    <div class="xyseo-action-bar">
        <div class="action-left">
            <button type="button" id="btn-scan-links" class="xyseo-pro-btn xyseo-pro-btn-primary">
                <span class="dashicons dashicons-update"></span> <?php _e('扫描全站', 'xyseo-pro'); ?>
            </button>
            <button type="button" id="btn-generate-files" class="xyseo-pro-btn xyseo-pro-btn-secondary">
                <span class="dashicons dashicons-media-text"></span> <?php _e('生成死链文件', 'xyseo-pro'); ?>
            </button>
        </div>
        <div class="action-right">
            <select id="filter-link-type" class="xyseo-select">
                <option value=""><?php _e('所有类型', 'xyseo-pro'); ?></option>
                <option value="internal"><?php _e('内部链接', 'xyseo-pro'); ?></option>
                <option value="external"><?php _e('外部链接', 'xyseo-pro'); ?></option>
            </select>
            <label class="xyseo-checkbox-label">
                <input type="checkbox" id="show-dismissed" /> <?php _e('显示已忽略', 'xyseo-pro'); ?>
            </label>
        </div>
    </div>
    
    <!-- 扫描进度 -->
    <div id="scan-progress" class="xyseo-progress-bar" style="display:none;">
        <div class="progress-info">
            <span class="progress-text"><?php _e('正在扫描...', 'xyseo-pro'); ?></span>
            <span class="progress-percent">0%</span>
        </div>
        <div class="progress-track"><div class="progress-fill"></div></div>
    </div>
    
    <!-- 死链文件下载区 -->
    <div id="files-section" class="xyseo-files-section" style="<?php echo empty($files_info['files']) ? 'display:none;' : ''; ?>">
        <div class="files-header">
            <span class="dashicons dashicons-download"></span>
            <strong><?php _e('死链文件', 'xyseo-pro'); ?></strong>
            <span class="files-meta"><?php echo $files_info['generated_at'] ? sprintf(__('生成于 %s', 'xyseo-pro'), $files_info['generated_at']) : ''; ?></span>
        </div>
        <div class="files-list" id="files-list">
            <?php if (!empty($files_info['files'])): ?>
            <?php foreach ($files_info['files'] as $file): ?>
            <a href="<?php echo esc_url(!empty($file['root_url']) && !empty($file['root_exists']) ? $file['root_url'] : $file['url']); ?>" class="file-item" target="_blank">
                <span class="file-icon <?php echo esc_attr($file['format']); ?>"></span>
                <span class="file-name"><?php echo esc_html($file['filename']); ?></span>
                <span class="file-count"><?php echo number_format($file['url_count']); ?> URLs</span>
            </a>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- 死链列表表格 -->
    <div class="xyseo-table-container">
        <table class="xyseo-pro-table" id="broken-links-table">
            <thead>
                <tr>
                    <th style="width:30%;"><?php _e('链接', 'xyseo-pro'); ?></th>
                    <th style="width:12%;"><?php _e('状态', 'xyseo-pro'); ?></th>
                    <th style="width:18%;"><?php _e('来源', 'xyseo-pro'); ?></th>
                    <th style="width:8%;"><?php _e('类型', 'xyseo-pro'); ?></th>
                    <th style="width:14%;"><?php _e('检测时间', 'xyseo-pro'); ?></th>
                    <th style="width:18%;"><?php _e('操作', 'xyseo-pro'); ?></th>
                </tr>
            </thead>
            <tbody id="broken-links-body">
                <tr class="loading-row">
                    <td colspan="6"><span class="xyseo-loading"></span> <?php _e('加载中...', 'xyseo-pro'); ?></td>
                </tr>
            </tbody>
        </table>
    </div>
    <div class="xyseo-pro-pagination" id="links-pagination"></div>

    <?php elseif ($current_tab === 'schedule'): ?>
    <!-- ========== 定时设置标签页 ========== -->
    
    <div class="xyseo-pro-notice xyseo-pro-notice-info">
        <?php _e('配置定时检测任务，系统将按照设定的频率自动检测网站中的死链。', 'xyseo-pro'); ?>
    </div>
    
    <form id="schedule-settings-form">
        <!-- 定时检测设置 -->
        <div class="xyseo-pro-card">
            <h2><?php _e('定时检测设置', 'xyseo-pro'); ?></h2>
            <table class="form-table">
                <tr>
                    <th><label><?php _e('启用定时检测', 'xyseo-pro'); ?></label></th>
                    <td>
                        <label class="xyseo-pro-switch">
                            <input type="checkbox" name="enabled" value="1" <?php checked($all_config['enabled']); ?> />
                            <span class="xyseo-pro-switch-slider"></span>
                        </label>
                        <p class="description"><?php _e('启用后将按照设定的频率自动检测死链', 'xyseo-pro'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><label for="frequency"><?php _e('检测频率', 'xyseo-pro'); ?></label></th>
                    <td>
                        <select name="frequency" id="frequency" class="xyseo-pro-form-input" style="width:200px;">
                            <?php foreach ($frequency_options as $value => $label): ?>
                            <option value="<?php echo esc_attr($value); ?>" <?php selected($all_config['frequency'], $value); ?>><?php echo esc_html($label); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th><label><?php _e('首选时间段', 'xyseo-pro'); ?></label></th>
                    <td>
                        <div style="display:flex;align-items:center;gap:10px;">
                            <select name="start_hour" class="xyseo-pro-form-input" style="width:100px;">
                                <?php for ($i = 0; $i < 24; $i++): ?>
                                <option value="<?php echo $i; ?>" <?php selected($all_config['preferred_start_hour'], $i); ?>><?php echo sprintf('%02d:00', $i); ?></option>
                                <?php endfor; ?>
                            </select>
                            <span>—</span>
                            <select name="end_hour" class="xyseo-pro-form-input" style="width:100px;">
                                <?php for ($i = 0; $i < 24; $i++): ?>
                                <option value="<?php echo $i; ?>" <?php selected($all_config['preferred_end_hour'], $i); ?>><?php echo sprintf('%02d:00', $i); ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <p class="description"><?php _e('建议选择网站访问量较低的时段执行检测', 'xyseo-pro'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><label for="batch_size"><?php _e('批量大小', 'xyseo-pro'); ?></label></th>
                    <td>
                        <input type="number" name="batch_size" id="batch_size" value="<?php echo intval($all_config['batch_size']); ?>" min="1" max="100" class="xyseo-pro-form-input" style="width:100px;" />
                        <span><?php _e('篇/批次', 'xyseo-pro'); ?></span>
                        <p class="description"><?php _e('每次检测处理的文章数量，较小的值可减少服务器负载', 'xyseo-pro'); ?></p>
                    </td>
                </tr>
            </table>
        </div>
        
        <!-- 通知设置 -->
        <div class="xyseo-pro-card">
            <h2><?php _e('通知设置', 'xyseo-pro'); ?></h2>
            <table class="form-table">
                <tr>
                    <th><label><?php _e('启用邮件通知', 'xyseo-pro'); ?></label></th>
                    <td>
                        <label class="xyseo-pro-switch">
                            <input type="checkbox" name="notification_enabled" value="1" <?php checked($all_config['notification_enabled']); ?> />
                            <span class="xyseo-pro-switch-slider"></span>
                        </label>
                        <p class="description"><?php _e('检测完成后发送邮件通知', 'xyseo-pro'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><label for="notification_email"><?php _e('通知邮箱', 'xyseo-pro'); ?></label></th>
                    <td>
                        <input type="email" name="notification_email" id="notification_email" value="<?php echo esc_attr($all_config['notification_email']); ?>" class="xyseo-pro-form-input" style="width:300px;" placeholder="admin@example.com" />
                        <p class="description"><?php _e('留空则使用管理员邮箱', 'xyseo-pro'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><label for="notification_threshold"><?php _e('通知阈值', 'xyseo-pro'); ?></label></th>
                    <td>
                        <input type="number" name="notification_threshold" id="notification_threshold" value="<?php echo intval($all_config['notification_threshold']); ?>" min="1" max="100" class="xyseo-pro-form-input" style="width:100px;" />
                        <span><?php _e('个新死链', 'xyseo-pro'); ?></span>
                        <p class="description"><?php _e('发现超过此数量的新死链时才发送通知', 'xyseo-pro'); ?></p>
                    </td>
                </tr>
            </table>
        </div>
        
        <p class="submit">
            <button type="submit" class="xyseo-pro-btn xyseo-pro-btn-success xyseo-pro-btn-lg">
                <?php _e('保存设置', 'xyseo-pro'); ?>
            </button>
            <span id="save-status" class="xyseo-save-status"></span>
        </p>
    </form>

    <?php elseif ($current_tab === 'history'): ?>
    <!-- ========== 检测历史标签页 ========== -->
    
    <div class="xyseo-pro-card">
        <h2><?php _e('检测历史记录', 'xyseo-pro'); ?></h2>
        <div class="xyseo-table-container">
            <table class="xyseo-pro-table">
                <thead>
                    <tr>
                        <th><?php _e('检测时间', 'xyseo-pro'); ?></th>
                        <th><?php _e('触发方式', 'xyseo-pro'); ?></th>
                        <th><?php _e('检测文章', 'xyseo-pro'); ?></th>
                        <th><?php _e('检测链接', 'xyseo-pro'); ?></th>
                        <th><?php _e('发现死链', 'xyseo-pro'); ?></th>
                        <th><?php _e('新增', 'xyseo-pro'); ?></th>
                        <th><?php _e('已修复', 'xyseo-pro'); ?></th>
                        <th><?php _e('耗时', 'xyseo-pro'); ?></th>
                    </tr>
                </thead>
                <tbody id="history-body">
                    <?php 
                    $all_records = $history->get_records(20);
                    if (empty($all_records)): ?>
                    <tr><td colspan="8" class="empty-row"><?php _e('暂无检测记录', 'xyseo-pro'); ?></td></tr>
                    <?php else: ?>
                    <?php foreach ($all_records as $record): ?>
                    <tr>
                        <td><?php echo esc_html($record['started_at']); ?></td>
                        <td>
                            <?php if ($record['trigger_type'] === 'scheduled'): ?>
                                <span class="xyseo-pro-badge xyseo-pro-badge-success"><?php _e('定时', 'xyseo-pro'); ?></span>
                            <?php else: ?>
                                <span class="xyseo-pro-badge xyseo-pro-badge-info"><?php _e('手动', 'xyseo-pro'); ?></span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo intval($record['posts_checked']); ?></td>
                        <td><?php echo intval($record['links_checked']); ?></td>
                        <td><strong><?php echo intval($record['broken_found']); ?></strong></td>
                        <td style="color:var(--xyseo-danger);"><?php echo intval($record['new_broken']); ?></td>
                        <td style="color:var(--xyseo-success);"><?php echo intval($record['fixed_count']); ?></td>
                        <td><?php echo intval($record['duration']); ?>s</td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
</div>


<style>
/* ========== 死链检测页面专用样式 ========== */

/* 标签页导航 */
.xyseo-nav-tabs {
    margin-bottom: 0;
    border-bottom: 1px solid var(--xyseo-gray-200);
}
.xyseo-nav-tabs .nav-tab {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 12px 20px;
    border: 1px solid transparent;
    border-bottom: none;
    margin-bottom: -1px;
    background: transparent;
    color: var(--xyseo-gray-600);
    text-decoration: none;
    font-weight: 500;
    transition: var(--xyseo-transition);
}
.xyseo-nav-tabs .nav-tab:hover {
    color: var(--xyseo-primary);
    background: var(--xyseo-gray-50);
}
.xyseo-nav-tabs .nav-tab-active {
    background: #fff;
    border-color: var(--xyseo-gray-200);
    border-bottom-color: #fff;
    color: var(--xyseo-primary);
}
.xyseo-nav-tabs .nav-tab .dashicons {
    font-size: 16px;
    width: 16px;
    height: 16px;
}

/* 4列统计卡片 */
.xyseo-stats-4col {
    grid-template-columns: repeat(4, 1fr);
    margin-top: var(--xyseo-spacing-5);
}

/* 状态网格 */
.xyseo-status-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: var(--xyseo-spacing-5);
    margin-bottom: var(--xyseo-spacing-5);
    padding: var(--xyseo-spacing-4) 0;
    border-bottom: 1px solid var(--xyseo-gray-100);
}
.xyseo-status-item {
    display: flex;
    flex-direction: column;
    gap: 4px;
}
.xyseo-status-item .status-label {
    font-size: var(--xyseo-font-size-xs);
    color: var(--xyseo-gray-500);
    text-transform: uppercase;
    letter-spacing: 0.5px;
}
.xyseo-status-item .status-value {
    font-size: var(--xyseo-font-size-sm);
    font-weight: 600;
    color: var(--xyseo-gray-800);
}

/* 进度条容器 */
.xyseo-progress-wrapper {
    background: var(--xyseo-gray-50);
    border-radius: var(--xyseo-radius-lg);
    padding: var(--xyseo-spacing-4);
    margin-bottom: var(--xyseo-spacing-5);
}
.xyseo-progress-wrapper .progress-detail {
    margin-top: var(--xyseo-spacing-2);
    font-size: var(--xyseo-font-size-xs);
    color: var(--xyseo-gray-500);
}

/* 快速检查 */
.xyseo-quick-check {
    display: flex;
    gap: var(--xyseo-spacing-3);
}
.xyseo-check-result {
    margin-top: var(--xyseo-spacing-4);
    padding: var(--xyseo-spacing-4);
    border-radius: var(--xyseo-radius-lg);
}
.xyseo-check-result.success {
    background: var(--xyseo-success-light);
    border: 1px solid var(--xyseo-success);
    color: #065f46;
}
.xyseo-check-result.error {
    background: var(--xyseo-danger-light);
    border: 1px solid var(--xyseo-danger);
    color: #991b1b;
}

/* 迷你统计 */
.xyseo-mini-stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: var(--xyseo-spacing-4);
}
.xyseo-mini-stat {
    text-align: center;
    padding: var(--xyseo-spacing-4);
    background: var(--xyseo-gray-50);
    border-radius: var(--xyseo-radius-lg);
}
.xyseo-mini-stat .mini-value {
    display: block;
    font-size: var(--xyseo-font-size-2xl);
    font-weight: 700;
    color: var(--xyseo-gray-800);
    line-height: 1.2;
}
.xyseo-mini-stat .mini-label {
    font-size: var(--xyseo-font-size-xs);
    color: var(--xyseo-gray-500);
    margin-top: var(--xyseo-spacing-1);
}

/* 文件下载区 */
.xyseo-files-section {
    margin-bottom: var(--xyseo-spacing-5);
    padding: var(--xyseo-spacing-4);
    background: var(--xyseo-success-light);
    border: 1px solid var(--xyseo-success);
    border-radius: var(--xyseo-radius-lg);
}
.xyseo-files-section .files-header {
    display: flex;
    align-items: center;
    gap: var(--xyseo-spacing-2);
    margin-bottom: var(--xyseo-spacing-3);
    font-size: var(--xyseo-font-size-sm);
    color: #065f46;
}
.xyseo-files-section .files-meta {
    margin-left: auto;
    font-size: var(--xyseo-font-size-xs);
    color: var(--xyseo-gray-500);
}
.xyseo-files-section .files-list {
    display: flex;
    gap: var(--xyseo-spacing-3);
    flex-wrap: wrap;
}
.xyseo-files-section .file-item {
    display: flex;
    align-items: center;
    gap: var(--xyseo-spacing-2);
    padding: var(--xyseo-spacing-2) var(--xyseo-spacing-3);
    background: #fff;
    border: 1px solid var(--xyseo-gray-200);
    border-radius: var(--xyseo-radius-md);
    text-decoration: none;
    color: var(--xyseo-gray-700);
    font-size: var(--xyseo-font-size-sm);
    transition: var(--xyseo-transition);
}
.xyseo-files-section .file-item:hover {
    border-color: var(--xyseo-primary);
    background: var(--xyseo-primary-light);
}
.xyseo-files-section .file-icon {
    width: 24px;
    height: 24px;
    border-radius: var(--xyseo-radius-sm);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 10px;
    font-weight: 700;
    color: #fff;
}
.xyseo-files-section .file-icon.txt { background: var(--xyseo-info); }
.xyseo-files-section .file-icon.txt::before { content: 'TXT'; }
.xyseo-files-section .file-icon.xml { background: var(--xyseo-warning); }
.xyseo-files-section .file-icon.xml::before { content: 'XML'; }
.xyseo-files-section .file-count {
    color: var(--xyseo-gray-500);
    font-size: var(--xyseo-font-size-xs);
}

/* 保存状态 */
.xyseo-save-status {
    margin-left: var(--xyseo-spacing-4);
    font-size: var(--xyseo-font-size-sm);
}
.xyseo-save-status.success { color: var(--xyseo-success); }
.xyseo-save-status.error { color: var(--xyseo-danger); }

/* 卡片标题徽章 */
.xyseo-pro-card h2 .xyseo-pro-badge {
    margin-left: var(--xyseo-spacing-3);
    vertical-align: middle;
}

/* 响应式 */
@media (max-width: 1200px) {
    .xyseo-stats-4col { grid-template-columns: repeat(2, 1fr); }
    .xyseo-status-grid { grid-template-columns: repeat(2, 1fr); }
    .xyseo-mini-stats { grid-template-columns: repeat(2, 1fr); }
}
@media (max-width: 768px) {
    .xyseo-stats-4col { grid-template-columns: 1fr; }
    .xyseo-status-grid { grid-template-columns: 1fr; }
    .xyseo-mini-stats { grid-template-columns: repeat(2, 1fr); }
    .xyseo-quick-check { flex-direction: column; }
}
</style>


<script>
jQuery(document).ready(function($) {
    var currentPage = 1;
    var isScanning = false;
    var statusCheckInterval = null;
    
    // ========== 死链列表功能 ==========
    function loadBrokenLinks(page) {
        page = page || 1;
        currentPage = page;
        
        var linkType = $('#filter-link-type').val();
        var showDismissed = $('#show-dismissed').is(':checked') ? '1' : '0';
        
        $('#broken-links-body').html('<tr class="loading-row"><td colspan="6"><span class="xyseo-loading"></span> <?php _e("加载中...", "xyseo-pro"); ?></td></tr>');
        
        $.post(xyseo_pro_admin.ajax_url, {
            action: 'xyseo_pro_get_broken_links',
            nonce: xyseo_pro_admin.nonce,
            page: page,
            per_page: 20,
            link_type: linkType,
            show_dismissed: showDismissed
        }, function(response) {
            if (response.success) {
                renderLinks(response.data.links);
                renderPagination(response.data.total, response.data.pages, page);
                updateStats(response.data.stats);
            }
        });
    }
    
    function renderLinks(links) {
        var html = '';
        if (links.length === 0) {
            html = '<tr class="empty-row"><td colspan="6"><?php _e("暂无死链记录", "xyseo-pro"); ?></td></tr>';
        } else {
            links.forEach(function(link) {
                var statusClass = link.status_code == 404 ? 'status-404' : (link.status_code >= 500 ? 'status-500' : 'status-0');
                var typeClass = link.link_type === 'internal' ? 'type-internal' : 'type-external';
                var typeText = link.link_type === 'internal' ? '<?php _e("内部", "xyseo-pro"); ?>' : '<?php _e("外部", "xyseo-pro"); ?>';
                
                html += '<tr data-id="' + link.id + '">';
                html += '<td><a href="' + link.url + '" target="_blank" class="link-url">' + link.url + '</a>';
                if (link.link_text) html += '<div class="link-text">' + link.link_text + '</div>';
                html += '</td>';
                html += '<td><span class="status-badge ' + statusClass + '">' + (link.status_code || '0') + ' ' + (link.error_message || '') + '</span></td>';
                html += '<td>' + (link.post_id > 0 ? '<a href="<?php echo admin_url("post.php?action=edit&post="); ?>' + link.post_id + '">' + link.post_title + '</a>' : '-') + '</td>';
                html += '<td><span class="type-badge ' + typeClass + '">' + typeText + '</span></td>';
                html += '<td>' + link.last_checked + '</td>';
                html += '<td>';
                html += '<button class="xyseo-pro-btn xyseo-pro-btn-sm xyseo-pro-btn-outline btn-recheck" data-id="' + link.id + '"><?php _e("重检", "xyseo-pro"); ?></button> ';
                html += '<button class="xyseo-pro-btn xyseo-pro-btn-sm xyseo-pro-btn-outline btn-dismiss" data-id="' + link.id + '"><?php _e("忽略", "xyseo-pro"); ?></button> ';
                html += '<button class="xyseo-pro-btn xyseo-pro-btn-sm xyseo-pro-btn-danger btn-delete" data-id="' + link.id + '"><?php _e("删除", "xyseo-pro"); ?></button>';
                html += '</td></tr>';
            });
        }
        $('#broken-links-body').html(html);
    }
    
    function renderPagination(total, pages, current) {
        if (pages <= 1) { $('#links-pagination').html(''); return; }
        var html = '<span class="displaying-num">' + total + ' <?php _e("条记录", "xyseo-pro"); ?></span>';
        if (current > 1) html += '<a href="#" class="page-link" data-page="' + (current - 1) + '">&laquo;</a>';
        html += '<span class="paging-input"><?php _e("第", "xyseo-pro"); ?> ' + current + ' / ' + pages + ' <?php _e("页", "xyseo-pro"); ?></span>';
        if (current < pages) html += '<a href="#" class="page-link" data-page="' + (current + 1) + '">&raquo;</a>';
        $('#links-pagination').html(html);
    }
    
    function updateStats(stats) {
        if (stats) {
            $('#stat-total').text(stats.total || 0);
            $('#stat-internal').text(stats.internal || 0);
            $('#stat-external').text(stats.external || 0);
            $('#stat-dismissed').text(stats.dismissed || 0);
        }
    }
    
    // 扫描全站
    function scanLinks(page) {
        $.post(xyseo_pro_admin.ajax_url, {
            action: 'xyseo_pro_scan_links',
            nonce: xyseo_pro_admin.nonce,
            page: page
        }, function(response) {
            if (response.success) {
                var data = response.data;
                $('#scan-progress .progress-fill').css('width', data.progress + '%');
                $('#scan-progress .progress-percent').text(data.progress + '%');
                $('#scan-progress .progress-text').text(data.message || '<?php _e("正在扫描...", "xyseo-pro"); ?>');
                
                if (!data.is_complete && isScanning) {
                    scanLinks(page + 1);
                } else {
                    isScanning = false;
                    $('#btn-scan-links').prop('disabled', false).html('<span class="dashicons dashicons-update"></span> <?php _e("扫描全站", "xyseo-pro"); ?>');
                    setTimeout(function() { $('#scan-progress').slideUp(); loadBrokenLinks(1); }, 1500);
                }
            }
        });
    }
    
    $('#btn-scan-links').on('click', function() {
        if (isScanning) return;
        isScanning = true;
        $(this).prop('disabled', true).html('<span class="xyseo-loading"></span> <?php _e("扫描中...", "xyseo-pro"); ?>');
        $('#scan-progress').slideDown();
        $('#scan-progress .progress-fill').css('width', '0%');
        scanLinks(1);
    });
    
    // 生成死链文件
    $('#btn-generate-files').on('click', function() {
        var $btn = $(this);
        $btn.prop('disabled', true).html('<span class="xyseo-loading"></span> <?php _e("生成中...", "xyseo-pro"); ?>');
        
        $.post(xyseo_pro_admin.ajax_url, {
            action: 'xyseo_pro_generate_broken_links_files',
            nonce: xyseo_pro_admin.nonce
        }, function(response) {
            $btn.prop('disabled', false).html('<span class="dashicons dashicons-media-text"></span> <?php _e("生成死链文件", "xyseo-pro"); ?>');
            if (response.success) {
                alert(response.data.message);
                location.reload();
            } else {
                alert(response.data.message || '<?php _e("生成失败", "xyseo-pro"); ?>');
            }
        });
    });
    
    // 筛选
    $('#filter-link-type, #show-dismissed').on('change', function() { loadBrokenLinks(1); });
    $(document).on('click', '.page-link', function(e) { e.preventDefault(); loadBrokenLinks($(this).data('page')); });
    
    // 重检、忽略、删除
    $(document).on('click', '.btn-recheck', function() {
        var $btn = $(this), id = $btn.data('id');
        $btn.prop('disabled', true).text('...');
        $.post(xyseo_pro_admin.ajax_url, { action: 'xyseo_pro_recheck_link', nonce: xyseo_pro_admin.nonce, id: id }, function(response) {
            alert(response.data.message);
            loadBrokenLinks(currentPage);
        });
    });
    
    $(document).on('click', '.btn-dismiss', function() {
        var id = $(this).data('id');
        $.post(xyseo_pro_admin.ajax_url, { action: 'xyseo_pro_dismiss_link', nonce: xyseo_pro_admin.nonce, id: id }, function() { loadBrokenLinks(currentPage); });
    });
    
    $(document).on('click', '.btn-delete', function() {
        if (!confirm('<?php _e("确定删除？", "xyseo-pro"); ?>')) return;
        var id = $(this).data('id');
        $.post(xyseo_pro_admin.ajax_url, { action: 'xyseo_pro_delete_broken_link', nonce: xyseo_pro_admin.nonce, id: id }, function() { loadBrokenLinks(currentPage); });
    });
    
    // 快速检查URL
    $('#btn-do-check').on('click', function() {
        var url = $('#check-url-input').val().trim();
        if (!url) { alert('<?php _e("请输入URL", "xyseo-pro"); ?>'); return; }
        
        var $btn = $(this);
        $btn.prop('disabled', true).text('<?php _e("检查中...", "xyseo-pro"); ?>');
        
        $.post(xyseo_pro_admin.ajax_url, { action: 'xyseo_pro_check_single_link', nonce: xyseo_pro_admin.nonce, url: url }, function(response) {
            $btn.prop('disabled', false).text('<?php _e("检查", "xyseo-pro"); ?>');
            var $result = $('#check-url-result');
            if (response.success) {
                var data = response.data;
                if (data.is_broken) {
                    $result.removeClass('success').addClass('error').html('<strong><?php _e("状态码:", "xyseo-pro"); ?></strong> ' + data.status_code + ' - ' + (data.error_message || '<?php _e("链接无效", "xyseo-pro"); ?>')).show();
                } else {
                    $result.removeClass('error').addClass('success').html('<strong><?php _e("状态码:", "xyseo-pro"); ?></strong> ' + data.status_code + ' - <?php _e("链接正常", "xyseo-pro"); ?>').show();
                }
            }
        });
    });
    
    $('#check-url-input').on('keypress', function(e) { if (e.which === 13) $('#btn-do-check').click(); });
    
    // ========== 定时检测功能 ==========
    // 保存设置
    $('#schedule-settings-form').on('submit', function(e) {
        e.preventDefault();
        var $form = $(this), $status = $('#save-status'), $btn = $form.find('button[type="submit"]');
        
        $btn.prop('disabled', true);
        $status.removeClass('success error').text('<?php _e("保存中...", "xyseo-pro"); ?>');
        
        $.post(xyseo_pro_admin.ajax_url, {
            action: 'xyseo_pro_schedule_settings',
            nonce: xyseo_pro_admin.nonce,
            enabled: $form.find('input[name="enabled"]').is(':checked') ? '1' : '0',
            frequency: $form.find('select[name="frequency"]').val(),
            start_hour: $form.find('select[name="start_hour"]').val(),
            end_hour: $form.find('select[name="end_hour"]').val(),
            batch_size: $form.find('input[name="batch_size"]').val(),
            notification_enabled: $form.find('input[name="notification_enabled"]').is(':checked') ? '1' : '0',
            notification_email: $form.find('input[name="notification_email"]').val(),
            notification_threshold: $form.find('input[name="notification_threshold"]').val()
        }, function(response) {
            $btn.prop('disabled', false);
            if (response.success) {
                $status.addClass('success').text(response.data.message);
                setTimeout(function() { $status.text(''); }, 3000);
            } else {
                $status.addClass('error').text(response.data.message || '<?php _e("保存失败", "xyseo-pro"); ?>');
            }
        });
    });
    
    // 立即检测
    $('#btn-trigger-check').on('click', function() {
        var $btn = $(this);
        $btn.prop('disabled', true).html('<span class="xyseo-loading"></span> <?php _e("启动中...", "xyseo-pro"); ?>');
        
        $.post(xyseo_pro_admin.ajax_url, { action: 'xyseo_pro_trigger_check', nonce: xyseo_pro_admin.nonce }, function(response) {
            if (response.success) {
                updateButtonStates('running');
                $('#detection-progress').slideDown();
                // 开始分批执行检测
                runBatchCheck();
            } else {
                alert(response.data.message);
                $btn.prop('disabled', false).html('<span class="dashicons dashicons-search"></span> <?php _e("立即检测", "xyseo-pro"); ?>');
            }
        });
    });
    
    // 分批执行检测
    function runBatchCheck() {
        $.post(xyseo_pro_admin.ajax_url, { action: 'xyseo_pro_run_batch', nonce: xyseo_pro_admin.nonce }, function(response) {
            if (response.success) {
                var data = response.data;
                
                // 更新进度
                if (data.progress) {
                    $('#progress-percent').text(data.progress.percentage + '%');
                    $('#progress-fill').css('width', data.progress.percentage + '%');
                    $('#progress-detail').text('<?php _e("已检测", "xyseo-pro"); ?> ' + data.progress.checked + ' / ' + data.progress.total + ' <?php _e("篇文章", "xyseo-pro"); ?>');
                }
                
                if (data.status === 'completed') {
                    // 检测完成
                    updateButtonStates('idle');
                    $('#detection-progress').slideUp();
                    alert('<?php _e("检测完成！", "xyseo-pro"); ?>');
                    setTimeout(function() { location.reload(); }, 500);
                } else if (data.status === 'running') {
                    // 继续下一批
                    setTimeout(runBatchCheck, 100);
                } else if (data.status === 'paused') {
                    // 已暂停
                    updateButtonStates('paused');
                }
            } else {
                // 出错或被取消
                if (response.data && response.data.status === 'not_running') {
                    updateButtonStates('idle');
                    $('#detection-progress').slideUp();
                } else {
                    alert(response.data.message || '<?php _e("检测出错", "xyseo-pro"); ?>');
                }
            }
        }).fail(function() {
            // 网络错误，稍后重试
            setTimeout(runBatchCheck, 2000);
        });
    }
    
    // 暂停、恢复、取消
    $('#btn-pause-check').on('click', function() {
        $(this).prop('disabled', true);
        $.post(xyseo_pro_admin.ajax_url, { action: 'xyseo_pro_pause_check', nonce: xyseo_pro_admin.nonce }, function(response) {
            if (response.success) { 
                updateButtonStates('paused'); 
            } else { 
                alert(response.data.message); 
                $('#btn-pause-check').prop('disabled', false); 
            }
        });
    });
    
    $('#btn-resume-check').on('click', function() {
        $(this).prop('disabled', true);
        $.post(xyseo_pro_admin.ajax_url, { action: 'xyseo_pro_resume_check', nonce: xyseo_pro_admin.nonce }, function(response) {
            if (response.success) { 
                updateButtonStates('running'); 
                // 继续分批执行
                runBatchCheck();
            } else { 
                alert(response.data.message); 
                $('#btn-resume-check').prop('disabled', false); 
            }
        });
    });
    
    $('#btn-cancel-check').on('click', function() {
        if (!confirm('<?php _e("确定取消？", "xyseo-pro"); ?>')) return;
        $(this).prop('disabled', true);
        $.post(xyseo_pro_admin.ajax_url, { action: 'xyseo_pro_cancel_check', nonce: xyseo_pro_admin.nonce }, function(response) {
            if (response.success) { 
                updateButtonStates('idle'); 
                $('#detection-progress').slideUp(); 
            }
            $('#btn-cancel-check').prop('disabled', false);
        });
    });
    
    function updateButtonStates(status) {
        var labels = { 'idle': '<?php _e("空闲", "xyseo-pro"); ?>', 'running': '<?php _e("检测中", "xyseo-pro"); ?>', 'paused': '<?php _e("已暂停", "xyseo-pro"); ?>' };
        var badgeClass = status === 'running' ? 'success' : (status === 'paused' ? 'warning' : 'info');
        
        $('#btn-trigger-check').prop('disabled', status !== 'idle').html('<span class="dashicons dashicons-search"></span> <?php _e("立即检测", "xyseo-pro"); ?>');
        $('#btn-pause-check').prop('disabled', status !== 'running');
        $('#btn-resume-check').prop('disabled', status !== 'paused');
        $('#btn-cancel-check').prop('disabled', status === 'idle');
        
        if (status === 'running') $('#detection-progress').slideDown();
        
        $('#current-status-badge').removeClass('xyseo-pro-badge-info xyseo-pro-badge-success xyseo-pro-badge-warning').addClass('xyseo-pro-badge-' + badgeClass).text(labels[status] || status);
    }
    
    function startStatusPolling() {
        if (statusCheckInterval) clearInterval(statusCheckInterval);
        statusCheckInterval = setInterval(fetchStatus, 3000);
        fetchStatus();
    }
    
    function stopStatusPolling() {
        if (statusCheckInterval) { clearInterval(statusCheckInterval); statusCheckInterval = null; }
    }
    
    function fetchStatus() {
        $.post(xyseo_pro_admin.ajax_url, { action: 'xyseo_pro_get_check_status', nonce: xyseo_pro_admin.nonce }, function(response) {
            if (response.success) {
                var data = response.data;
                if (data.progress) {
                    $('#progress-percent').text(data.progress.percentage + '%');
                    $('#progress-fill').css('width', data.progress.percentage + '%');
                    $('#progress-detail').text('<?php _e("已检测", "xyseo-pro"); ?> ' + data.progress.checked + ' / ' + data.progress.total + ' <?php _e("篇文章", "xyseo-pro"); ?>');
                }
                if (data.next_check) $('#next-check-time').text(data.next_check);
                updateButtonStates(data.status);
                
                if (data.status === 'idle' && statusCheckInterval) {
                    stopStatusPolling();
                    $('#detection-progress').slideUp();
                    setTimeout(function() { location.reload(); }, 1000);
                }
            }
        });
    }
    
    // 初始化
    var initialStatus = '<?php echo esc_js($current_status); ?>';
    if (initialStatus === 'running') {
        // 如果状态是运行中，继续分批执行
        runBatchCheck();
    }
    
    // 如果在死链列表标签页，加载列表
    if ($('#broken-links-table').length) loadBrokenLinks(1);
});
</script>
