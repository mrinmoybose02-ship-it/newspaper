<?php
/**
 * ============================================================
 *  ★ BREAKING NEWS TICKER — separate component
 *  (moved out of index.php — linked via include)
 *
 *  Included from index.php. Keep both files in the same folder.
 *  Needs in scope at include time: $pdo, $SITE_LANG,
 *  loadSettings(), bn_to_en()  — all defined in index.php.
 *
 *  Output: <style> + .breaking-bar markup (only if there is
 *  breaking news from the last 10 days).
 *
 *  ★ FIX — "10 diner besi breaking news show korche":
 *  the SQL filter (created_at >= 'YYYY-MM-DD ...') only works when
 *  created_at is a real DATETIME column. If the column is INT
 *  (unix timestamp) or VARCHAR, MySQL compares it as a plain
 *  number/string ('2026-12-19...' becomes just 2026), the filter
 *  silently passes and OLD news shows. Now every row is age-checked
 *  again in PHP before it is rendered — news older than 10 days
 *  (or dated in the future) can NEVER appear, whatever the column
 *  type is.
 * ============================================================
 */

// ====== Breaking News Speed Controller — load from DB (set in Admin Dashboard) ======
$breakingNewsSpeed = 45;
try {
    $brkSpeedSettings = loadSettings($pdo, ['breaking_news_speed']);
    $breakingNewsSpeed = (int)($brkSpeedSettings['breaking_news_speed'] ?? 45);
} catch (Exception $e) {}
if ($breakingNewsSpeed < 10) $breakingNewsSpeed = 10;
if ($breakingNewsSpeed > 180) $breakingNewsSpeed = 180;

// ====== Breaking News: Valid for 10 days only (older breaking news will not show), no future dates ======
$bnNow       = time();                // now
$bnCutoff    = $bnNow - 10 * 86400;  // exactly 10 days ago — anything older than this is dropped
$bnFutureMax = $bnNow + 86400;       // max 1 day ahead allowed (clock/timezone skew) — anything more is future-dated, dropped
$__php10DaysAgo = date('Y-m-d H:i:s', $bnCutoff);  // 10 days ago IST (breaking news only) — SQL pre-filter

// Any created_at value -> unix timestamp. Handles DATETIME strings, 'YYYY-MM-DD'
// and INT/unix-timestamp columns. Returns false when it cannot be parsed.
if (!function_exists('bn_created_ts')) {
    function bn_created_ts($v) {
        if ($v === null) return false;
        if (is_numeric($v)) return (int)$v;   // INT column storing a unix timestamp
        return strtotime((string)$v);          // normal datetime / date string
    }
}

// Fetch candidate rows (SQL pre-filter — exact for DATETIME columns; harmless otherwise)
$breakingData = [];
if (isset($pdo)) {
    try {
        $breakingData = array_map(function($b){ return ['id'=>$b['id'],'text'=>$b['text'],'time'=>$b['created_at']]; }, $pdo->query("SELECT * FROM breaking_news WHERE created_at >= '{$__php10DaysAgo}' ORDER BY created_at DESC")->fetchAll());
    } catch (\Throwable $e) { $breakingData = []; }
}

// Build ticker items — ★ PHP-side age gate (the real 10-day rule).
// Even if the SQL filter silently fails (wrong column type / bad date format),
// news older than 10 days can never reach the ticker from here.
$breakingItems = []; foreach ($breakingData as $bi) {
    $bnTs = bn_created_ts($bi['time']);
    if ($bnTs === false) continue;      // unparseable / missing date -> skip row
    if ($bnTs < $bnCutoff) continue;    // ★ older than 10 days -> skip row (the fix)
    if ($bnTs > $bnFutureMax) continue; // future-dated -> skip row
    $biText = $bi['text'];
    // ★ English mode: translate breaking news text via bn_to_en()
    if (!empty($GLOBALS['SITE_LANG']) && $GLOBALS['SITE_LANG'] === 'en' && function_exists('bn_to_en')) {
        $biText = bn_to_en($biText);
    }
    $breakingItems[] = '<span>' . htmlspecialchars((string)$biText) . '</span>';
}
$breakingTrackHTML = !empty($breakingItems) ? implode('', $breakingItems) . implode('', $breakingItems) : '';
?>
<?php if (!empty($breakingTrackHTML)): ?>
<style>
/* ====== Breaking News Bar ====== */
.breaking-bar{background:var(--red-dark);color:#fff;overflow:hidden;white-space:nowrap;height:42px;display:flex;align-items:center;position:relative}
.breaking-bar::before{content:'';position:absolute;left:0;top:0;bottom:0;width:110px;background:linear-gradient(to right,var(--red-dark) 0%,var(--red-dark) 25%,rgba(127,0,0,0.4) 60%,transparent 100%);z-index:3;pointer-events:none}
.breaking-bar::after{content:'';position:absolute;right:0;top:0;bottom:0;width:50px;background:linear-gradient(to left,var(--red-dark) 0%,transparent 100%);z-index:3;pointer-events:none}
.breaking-label{background:var(--gold);color:#000;padding:0 16px;font-weight:700;font-size:12px;height:100%;display:flex;align-items:center;justify-content:center;flex-shrink:0;letter-spacing:.5px;position:relative;z-index:5;box-shadow:4px 0 10px rgba(127,0,0,0.45);align-self:stretch}
.breaking-track{display:flex;align-items:center;height:100%;width:max-content;animation:bts <?= (int)$breakingNewsSpeed ?>s linear infinite;padding-left:55px;will-change:transform;position:relative;z-index:1;font-family:'Noto Serif Bengali','Hind Siliguri',sans-serif}
.breaking-track span{padding:0 40px;font-size:15px;font-weight:700;white-space:nowrap;display:inline-flex;align-items:center;line-height:1.6;font-family:'Noto Serif Bengali','Hind Siliguri',sans-serif;-webkit-font-smoothing:antialiased;-moz-osx-font-smoothing:grayscale;text-rendering:optimizeLegibility;letter-spacing:.3px;text-shadow:0 0 1px rgba(255,255,255,.45)}
@keyframes bts{0%{transform:translateX(0)}100%{transform:translateX(-50%)}}
.breaking-bar:hover .breaking-track{animation-play-state:paused}
</style>
<div class="breaking-bar">
<div class="breaking-label"><i class="fas fa-bolt"></i> <?= ($SITE_LANG === 'en') ? 'Breaking' : 'ব্রেকিং' ?></div>
<div class="breaking-track"><?= $breakingTrackHTML ?></div>
</div>
<?php endif; ?>
