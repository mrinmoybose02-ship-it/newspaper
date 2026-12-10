<?php
/**
 * ★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★
 * ★  Visitor_Monitor.php  —  VISITOR MONITOR (v4.00 — 100% REAL DATA, NO FAKES)
 * ★
 * ★  WHAT CHANGED IN v4.00 (this version):
 * ★  • ALL demo / fake numbers REMOVED. The old file invented numbers
 * ★    (156 total visitors, fake recent-visitor IPs, fake OS/browser charts,
 * ★    fake graph bars) whenever the database was empty. That never happens now.
 * ★  • Every number on this page comes ONLY from the database.
 * ★    Empty database = honest 0 and a "no data yet" message.
 * ★  • NEW "Online Now" card — visitors active in the last 5 minutes.
 * ★  • Auto-refreshes every 30 seconds while the tab is open (live view).
 * ★  • Removed the old "Source 4" graph fallback (it put the all-time total
 * ★    on today's bar, which was misleading).
 * ★
 * ★  UNCHANGED:
 * ★  • Included by admin_dashboard.php when the URL has &section=visitor_stats
 * ★    (same $pdo connection, same hasPerm('visitor_stats') check).
 * ★  • Upload to the SAME FOLDER as admin_dashboard.php.
 * ★  • Opening the file URL directly is still blocked by the guard below.
 * ★  • All numbers shown in English digits.
 * ★
 * ★  IF ALL NUMBERS STAY 0:
 * ★  → Your site is not writing visitor data yet. Upload visitor_tracker.php
 * ★    (delivered together with this file) and add ONE line to your main page —
 * ★    the exact steps are written at the top of visitor_tracker.php.
 * ★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★
 */

// ★ Direct-access guard: this file is meant to be INCLUDED by admin_dashboard.php.
//   If $pdo is not set (someone opened this URL directly), bounce to the admin login.
if (!isset($pdo)) {
    header('Location: ?page=admin_login');
    exit;
}
?>
<!-- ★ Visitor Monitor — REAL data only (demo/fake fallbacks removed in v4.00) -->
<?php
error_reporting(E_ALL);
ini_set('display_errors', '1');

try {

// Set timezone (same as main site)
date_default_timezone_set('Asia/Kolkata');
try { $pdo->exec("SET time_zone = '+05:30';"); } catch (Exception $e) {}

// ★ English-only counts: every number is shown in plain English digits.

// ── Safety-net tables (created ONLY if missing — existing tables untouched) ──
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS visit_log (
        id INT AUTO_INCREMENT PRIMARY KEY,
        visitor_hash VARCHAR(64) NOT NULL,
        visit_date DATE NOT NULL,
        visit_count INT DEFAULT 1,
        UNIQUE KEY uk_hash_date (visitor_hash, visit_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
} catch (Exception $e) {}

try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS visitor_stats (
        id INT AUTO_INCREMENT PRIMARY KEY,
        visitor_hash VARCHAR(64) NOT NULL,
        ip_partial VARCHAR(30) NOT NULL DEFAULT '',
        os VARCHAR(30) NOT NULL DEFAULT '',
        browser VARCHAR(30) NOT NULL DEFAULT '',
        visit_count INT NOT NULL DEFAULT 1,
        first_visit DATETIME DEFAULT NULL,
        last_activity DATETIME DEFAULT NULL,
        UNIQUE KEY uk_visitor_hash (visitor_hash),
        KEY idx_vs_last_activity (last_activity)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
} catch (Exception $e) {}

// ── Summary stats (100% REAL — straight from the database) ──
$totalVisitors = 0;
$todayVisitors = 0;
$weekVisitors  = 0;
$onlineNow     = 0;
try {
    $totalVisitors = (int)$pdo->query("SELECT COUNT(*) FROM visitor_stats")->fetchColumn();
    $todayVisitors = (int)$pdo->query("SELECT COUNT(*) FROM visitor_stats WHERE last_activity >= CURDATE()")->fetchColumn();
    $weekVisitors  = (int)$pdo->query("SELECT COUNT(*) FROM visitor_stats WHERE last_activity >= (NOW() - INTERVAL 7 DAY)")->fetchColumn();
    $onlineNow     = (int)$pdo->query("SELECT COUNT(*) FROM visitor_stats WHERE last_activity >= (NOW() - INTERVAL 5 MINUTE)")->fetchColumn();
} catch (Exception $e) {}

// ── Daily visits graph (last 7 days) — REAL data only ──
// Source 1: visit_log                    → visits per day
// Source 2: visitor_stats.last_activity  → visitors active per day
// Source 3: visitor_stats.first_visit    → all-time first visits (last resort)
// (The old "Source 4" — putting the all-time total on today's bar — was REMOVED
//  in v4.00 because it showed a misleading number on the wrong day.)
$enDays = ['Sunday'=>'Sun','Monday'=>'Mon','Tuesday'=>'Tue','Wednesday'=>'Wed','Thursday'=>'Thu','Friday'=>'Fri','Saturday'=>'Sat'];
$dailyData = [];
$rows = [];
$graphSource = 'none';

// Source 1: visit_log
try {
    $stmt = $pdo->query("SELECT visit_date as d, SUM(visit_count) as c
                         FROM visit_log
                         WHERE visit_date >= (CURDATE() - INTERVAL 6 DAY)
                         GROUP BY visit_date
                         ORDER BY d ASC");
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $rows[$r['d']] = (int)$r['c'];
    }
    if (!empty($rows)) $graphSource = 'visit_log';
} catch (Exception $e) { $rows = []; }

// Source 2: visitor_stats.last_activity (if visit_log empty or failed)
if (empty($rows)) {
    try {
        $stmt = $pdo->query("SELECT DATE(last_activity) as d, COUNT(*) as c
                             FROM visitor_stats
                             WHERE last_activity >= (NOW() - INTERVAL 6 DAY)
                             GROUP BY DATE(last_activity)
                             ORDER BY d ASC");
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $rows[$r['d']] = (int)$r['c'];
        }
        if (!empty($rows)) $graphSource = 'visitor_stats.last_activity';
    } catch (Exception $e) { $rows = []; }
}

// Source 3: visitor_stats.first_visit (final fallback — still real data)
if (empty($rows)) {
    try {
        $stmt = $pdo->query("SELECT DATE(first_visit) as d, COUNT(*) as c
                             FROM visitor_stats
                             GROUP BY DATE(first_visit)
                             ORDER BY d DESC
                             LIMIT 7");
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $rows[$r['d']] = (int)$r['c'];
        }
        if (!empty($rows)) $graphSource = 'visitor_stats.first_visit';
    } catch (Exception $e) { $rows = []; }
}

// Fill all 7 days with REAL numbers (0 where nothing happened — no invented data)
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-{$i} days"));
    $dayName = $enDays[date('l', strtotime($date))];
    $count = isset($rows[$date]) ? (int)$rows[$date] : 0;
    $dailyData[] = ['date' => $date, 'day' => $dayName, 'count' => $count];
}

// Check if graph has ANY non-zero data
$graphHasData = false;
foreach ($dailyData as $d) {
    if ($d['count'] > 0) { $graphHasData = true; break; }
}

// ── Fetch OS breakdown ── (separate try-catch)
$osData = [];
try {
    $stmt = $pdo->query("SELECT os, COUNT(*) as c FROM visitor_stats WHERE os != '' GROUP BY os ORDER BY c DESC");
    $osData = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

// ── Fetch browser breakdown ── (separate try-catch)
$browserData = [];
try {
    $stmt = $pdo->query("SELECT browser, COUNT(*) as c FROM visitor_stats WHERE browser != '' GROUP BY browser ORDER BY c DESC");
    $browserData = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

// ── Fetch recent visitors ── (separate try-catch)
$recentVisitors = [];
try {
    $stmt = $pdo->query("SELECT ip_partial, os, browser, visit_count, last_activity, first_visit
                         FROM visitor_stats
                         ORDER BY last_activity DESC
                         LIMIT 15");
    $recentVisitors = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

// ★ v4.00: NO demo data is injected anywhere below. If the database is empty,
//   every section shows an honest empty state instead of invented numbers.
$hasAnyData = ($totalVisitors > 0 || $graphHasData || !empty($osData) || !empty($recentVisitors));

// Scale calculations for the bars
$osTotal = array_sum(array_column($osData, 'c') ?: [1]);
$browserTotal = array_sum(array_column($browserData, 'c') ?: [1]);
$maxDaily = max(array_column($dailyData, 'count') ?: [1]);
if ($maxDaily < 5) $maxDaily = 5;

// OS icons
$osIcons = [
    'Windows' => 'fab fa-windows',
    'Android' => 'fab fa-android',
    'iOS' => 'fab fa-apple',
    'macOS' => 'fab fa-apple',
    'Linux' => 'fab fa-linux',
    'Other' => 'fas fa-mobile-screen',
];
// Browser icons
$browserIcons = [
    'Chrome' => 'fab fa-chrome',
    'Firefox' => 'fab fa-firefox-browser',
    'Safari' => 'fab fa-safari',
    'Edge' => 'fab fa-edge',
    'Samsung' => 'fas fa-tv',
    'Opera' => 'fab fa-opera',
    'UC Browser' => 'fas fa-globe',
    'Mi Browser' => 'fas fa-globe',
    'WebView' => 'fas fa-mobile-screen',
    'Other' => 'fas fa-globe',
];
?>
<!-- ====== Visitor Stats Panel ====== -->
<style>
.vsp-panel {
    background: #fff;
    border-radius: 10px;
    box-shadow: 0 2px 8px rgba(0,0,0,.08);
    overflow: hidden;
    margin-bottom: 20px;
    font-family: 'Segoe UI', Roboto, Arial, 'Hind Siliguri', sans-serif;
}
.vsp-header {
    background: linear-gradient(135deg, #B71C1C 0%, #7F0000 100%);
    color: #fff;
    padding: 12px 16px;
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 14px;
    font-weight: 700;
}
.vsp-header i { color: #D4950A; }
.vsp-body { padding: 14px; }

/* LIVE badge in the header */
.vsp-live {
    margin-left: auto;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 1px;
    color: #B9F6CA;
}
.vsp-live-dot {
    width: 8px; height: 8px; border-radius: 50%;
    background: #2ECC71;
    animation: vspPulse 1.6s infinite;
}
@keyframes vspPulse {
    0%   { box-shadow: 0 0 0 0 rgba(46,204,113,.7); }
    70%  { box-shadow: 0 0 0 7px rgba(46,204,113,0); }
    100% { box-shadow: 0 0 0 0 rgba(46,204,113,0); }
}

/* Summary cards */
.vsp-summary {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 8px;
    margin-bottom: 16px;
}
.vsp-card {
    background: #f8f9fa;
    border-radius: 8px;
    padding: 10px 6px;
    text-align: center;
    border: 1px solid #e9ecef;
}
.vsp-card .num {
    font-size: 20px;
    font-weight: 700;
    color: #B71C1C;
    line-height: 1.2;
}
.vsp-card .lbl {
    font-size: 10px;
    color: #666;
    margin-top: 2px;
}
.vsp-card.vsp-online .num { color: #1E8E3E; }
.vsp-dot {
    display: inline-block;
    width: 8px; height: 8px; border-radius: 50%;
    background: #2ECC71;
    margin-right: 4px;
    animation: vspPulse 1.6s infinite;
}

/* Daily graph */
.vsp-section-title {
    font-size: 12px;
    font-weight: 700;
    color: #333;
    margin-bottom: 8px;
    border-left: 3px solid #B71C1C;
    padding-left: 6px;
}
.vsp-graph {
    display: flex;
    align-items: flex-end;
    gap: 4px;
    height: 80px;
    padding: 0 4px;
    border-bottom: 1px solid #e9ecef;
    margin-bottom: 16px;
}
.vsp-bar {
    flex: 1;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: flex-end;
    height: 100%;
    position: relative;
}
.vsp-bar-fill {
    width: 100%;
    background: linear-gradient(180deg, #B71C1C 0%, #7F0000 100%);
    border-radius: 3px 3px 0 0;
    min-height: 3px !important;
    transition: height .3s;
    position: relative;
    display: block !important;
}
.vsp-bar-fill::after {
    content: attr(data-count);
    position: absolute;
    top: -16px;
    left: 50%;
    transform: translateX(-50%);
    font-size: 9px;
    color: #B71C1C;
    font-weight: 700;
    white-space: nowrap;
}
.vsp-bar-label {
    font-size: 9px;
    color: #666;
    margin-top: 4px;
}

/* OS / Browser breakdown */
.vsp-breakdown { margin-bottom: 16px; }
.vsp-br-row {
    display: flex;
    align-items: center;
    gap: 6px;
    margin-bottom: 6px;
    font-size: 11px;
}
.vsp-br-icon {
    width: 20px;
    text-align: center;
    color: #B71C1C;
    font-size: 12px;
    flex-shrink: 0;
}
.vsp-br-name {
    width: 60px;
    color: #333;
    flex-shrink: 0;
}
.vsp-br-bar {
    flex: 1;
    height: 14px;
    background: #f0f0f0;
    border-radius: 7px;
    overflow: hidden;
}
.vsp-br-fill {
    height: 100%;
    background: linear-gradient(90deg, #B71C1C 0%, #D4950A 100%);
    border-radius: 7px;
    transition: width .3s;
}
.vsp-br-count {
    width: 35px;
    text-align: right;
    color: #666;
    font-weight: 600;
    flex-shrink: 0;
}

/* Recent visitors table */
.vsp-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 10px;
}
.vsp-table th {
    background: #f8f9fa;
    padding: 6px 4px;
    text-align: left;
    font-weight: 600;
    color: #555;
    border-bottom: 2px solid #B71C1C;
    font-size: 9px;
    text-transform: uppercase;
}
.vsp-table td {
    padding: 6px 4px;
    border-bottom: 1px solid #f0f0f0;
    color: #333;
}
.vsp-table tr:hover td { background: #fff8f8; }
.vsp-table .ip { font-family: monospace; font-size: 10px; color: #B71C1C; }
.vsp-table .os-badge {
    display: inline-flex;
    align-items: center;
    gap: 3px;
    background: #f0f0f0;
    padding: 1px 6px;
    border-radius: 8px;
    font-size: 9px;
}
.vsp-table .visits {
    text-align: center;
    font-weight: 700;
    color: #B71C1C;
}
.vsp-table .time { color: #999; font-size: 9px; }

/* Honest empty states (shown instead of the old fake demo data) */
.vsp-empty {
    font-size: 11px;
    color: #999;
    text-align: center;
    padding: 8px 0 14px;
}
.vsp-note {
    font-size: 10px;
    color: #aaa;
    text-align: center;
    margin-top: -10px;
    margin-bottom: 12px;
}
.vsp-footer {
    font-size: 9px;
    color: #bbb;
    text-align: center;
    margin-top: 14px;
}
@media (max-width: 480px) {
    .vsp-summary { grid-template-columns: repeat(2, 1fr); }
}
</style>

<div class="vsp-panel">
    <div class="vsp-header">
        <i class="fas fa-chart-line"></i>
        Visitor Monitor
        <span class="vsp-live"><span class="vsp-live-dot"></span>LIVE</span>
    </div>
    <div class="vsp-body">

        <?php if (!$hasAnyData): ?>
        <div style="background:#eef6ff;border:1px solid #b6d4f5;color:#084298;padding:10px 12px;border-radius:6px;margin-bottom:14px;font-size:11px;font-weight:600;text-align:center;">
            <i class="fas fa-database"></i>
            No visitor data recorded yet. Every number on this page is REAL — it fills in
            automatically as soon as actual visitors open your site. (If it stays at 0,
            install visitor_tracker.php on your main page — see the top of that file.)
        </div>
        <?php endif; ?>

        <!-- Summary Cards (real numbers only) -->
        <div class="vsp-summary">
            <div class="vsp-card">
                <div class="num"><?= number_format($totalVisitors) ?></div>
                <div class="lbl">Total</div>
            </div>
            <div class="vsp-card">
                <div class="num"><?= number_format($todayVisitors) ?></div>
                <div class="lbl">Today</div>
            </div>
            <div class="vsp-card">
                <div class="num"><?= number_format($weekVisitors) ?></div>
                <div class="lbl">7 Days</div>
            </div>
            <div class="vsp-card vsp-online">
                <div class="num"><span class="vsp-dot"></span><?= number_format($onlineNow) ?></div>
                <div class="lbl">Online Now</div>
            </div>
        </div>

        <!-- Daily Graph (real visits) -->
        <div class="vsp-section-title">Visits — Last 7 Days
            <span style="float:right;font-size:9px;color:#999;font-weight:400;">source: <?= htmlspecialchars($graphSource) ?></span>
        </div>
        <div class="vsp-graph">
            <?php foreach ($dailyData as $d):
                $barH = $d['count'] > 0 ? max(8, round(($d['count'] / $maxDaily) * 75)) : 3;
            ?>
                <div class="vsp-bar">
                    <div class="vsp-bar-fill" data-count="<?= $d['count'] ?>" style="height:<?= $barH ?>px"></div>
                    <div class="vsp-bar-label"><?= $d['day'] ?></div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php if (!$graphHasData): ?>
        <div class="vsp-note">No visits recorded in the last 7 days.</div>
        <?php endif; ?>

        <!-- OS Breakdown -->
        <div class="vsp-section-title">By Operating System</div>
        <?php if (!empty($osData)): ?>
        <div class="vsp-breakdown">
            <?php foreach ($osData as $os): ?>
                <?php $pct = $osTotal > 0 ? round(($os['c'] / $osTotal) * 100) : 0; ?>
                <div class="vsp-br-row">
                    <div class="vsp-br-icon"><i class="<?= $osIcons[$os['os']] ?? 'fas fa-question-circle' ?>"></i></div>
                    <div class="vsp-br-name"><?= htmlspecialchars($os['os']) ?></div>
                    <div class="vsp-br-bar"><div class="vsp-br-fill" style="width: <?= $pct ?>%"></div></div>
                    <div class="vsp-br-count"><?= (int)$os['c'] ?></div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="vsp-empty">No data yet</div>
        <?php endif; ?>

        <!-- Browser Breakdown -->
        <div class="vsp-section-title">By Browser</div>
        <?php if (!empty($browserData)): ?>
        <div class="vsp-breakdown">
            <?php foreach ($browserData as $br): ?>
                <?php $pct = $browserTotal > 0 ? round(($br['c'] / $browserTotal) * 100) : 0; ?>
                <div class="vsp-br-row">
                    <div class="vsp-br-icon"><i class="<?= $browserIcons[$br['browser']] ?? 'fas fa-globe' ?>"></i></div>
                    <div class="vsp-br-name"><?= htmlspecialchars($br['browser']) ?></div>
                    <div class="vsp-br-bar"><div class="vsp-br-fill" style="width: <?= $pct ?>%"></div></div>
                    <div class="vsp-br-count"><?= (int)$br['c'] ?></div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="vsp-empty">No data yet</div>
        <?php endif; ?>

        <!-- Recent Visitors Table -->
        <div class="vsp-section-title">Recent Visitors</div>
        <?php if (!empty($recentVisitors)): ?>
        <table class="vsp-table">
            <thead>
                <tr>
                    <th>IP</th>
                    <th>OS</th>
                    <th>Browser</th>
                    <th style="text-align:center">Visits</th>
                    <th>Last Seen</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recentVisitors as $v): ?>
                    <?php
                    // Time ago
                    $timeAgo = '';
                    $ts = strtotime($v['last_activity']);
                    if ($ts) {
                        $diff = time() - $ts;
                        if ($diff < 60) $timeAgo = 'just now';
                        elseif ($diff < 3600) $timeAgo = floor($diff/60) . ' min ago';
                        elseif ($diff < 86400) $timeAgo = floor($diff/3600) . ' hr ago';
                        else $timeAgo = date('d M', $ts);
                    }
                    ?>
                    <tr>
                        <td class="ip"><?= htmlspecialchars($v['ip_partial'] ?: '—') ?></td>
                        <td><span class="os-badge"><i class="<?= $osIcons[$v['os']] ?? 'fas fa-question-circle' ?>"></i> <?= htmlspecialchars($v['os'] ?: '?') ?></span></td>
                        <td><i class="<?= $browserIcons[$v['browser']] ?? 'fas fa-globe' ?>" style="color:#666"></i> <?= htmlspecialchars($v['browser'] ?: '?') ?></td>
                        <td class="visits"><?= (int)$v['visit_count'] ?></td>
                        <td class="time"><?= $timeAgo ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
        <div class="vsp-empty">No visitors recorded yet</div>
        <?php endif; ?>

        <div class="vsp-footer">
            Auto-refresh every 30s &bull; Last updated: <?= date('d M Y, h:i:s A') ?> (IST)
        </div>

    </div>
</div>

<script>
/* Live auto-refresh: reloads this page every 30 seconds, but only when the
   tab is visible AND the admin is not typing in a field (so nothing is lost). */
(function () {
    setInterval(function () {
        if (document.hidden) return;
        var a = document.activeElement;
        if (a && (a.tagName === 'INPUT' || a.tagName === 'TEXTAREA' || a.tagName === 'SELECT' || a.isContentEditable)) return;
        location.reload();
    }, 30000);
})();
</script>

<?php
} catch (Exception $e) {
    // Show error instead of white page
    echo '<div style="background:#fff;border:1px solid #C41E3A;border-radius:10px;padding:20px;margin:20px;">';
    echo '<h2 style="color:#C41E3A;font-size:16px;margin-bottom:10px;"><i class="fas fa-exclamation-triangle"></i> Visitor Monitor Error</h2>';
    echo '<p style="font-size:13px;color:#333;margin-bottom:10px;">Error: ' . htmlspecialchars($e->getMessage()) . '</p>';
    echo '<p style="font-size:11px;color:#999;">File: ' . htmlspecialchars($e->getFile()) . ' | Line: ' . $e->getLine() . '</p>';
    echo '<p style="font-size:12px;color:#666;margin-top:15px;">Please report this exact error message so it can be fixed.</p>';
    echo '</div>';
}
?>
