<?php
/**
 * ★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★
 * ★  visitor_tracker.php  —  RECORDS REAL VISITORS (no fake data, no bots)
 * ★
 * ★  INSTALLATION (ONE line):
 * ★    1. Upload this file to the SAME folder as your main site page
 * ★       (the page visitors open, e.g. index_mo.php).
 * ★    2. Open that page in a text editor and add this line near the top,
 * ★       RIGHT AFTER the $pdo database connection is created:
 * ★
 * ★           require_once __DIR__ . '/visitor_tracker.php';
 * ★
 * ★    That's all — every real visitor is now counted.
 * ★
 * ★  IMPORTANT — DO NOT DOUBLE-COUNT:
 * ★    If your site ALREADY writes into visitor_stats / visit_log (old
 * ★    tracking code inside index_mo.php), do NOT add this file as well.
 * ★    Use the old tracker OR this one — never both at the same time.
 * ★
 * ★  WHAT IT COUNTS (all genuine):
 * ★    • Visitor = one unique browser on one device (hash of IP + browser).
 * ★    • Visit   = a new session (30+ minutes since that visitor's last
 * ★                click, or their very first time on the site).
 * ★    • Bots & crawlers (Googlebot, Bing, Facebook scraper, curl,
 * ★      scanners...) are skipped completely — they never reach the counts.
 * ★    • Only a masked IP is stored (like 103.21.58.*) — privacy safe.
 * ★    • Timezone Asia/Kolkata — matches the Visitor Monitor page.
 * ★
 * ★  NOTE: your own visits (you opening the site) count too, because they
 * ★    are real. If you want your own IP excluded, ask and a filter can be added.
 * ★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★★
 */

// ── Small helpers (safe even if this file is included twice) ──
if (!function_exists('vt_is_bot')) {

    /** True if the user agent looks like a bot / crawler / tool (never counted). */
    function vt_is_bot($ua) {
        if ($ua === '' || strlen($ua) < 8) return true; // no/short UA = almost always a bot
        // Every real browser sends the "Mozilla" compatibility token; short
        // fetchers like "WhatsApp/2.23.20.0" do not.
        if (stripos($ua, 'mozilla') === false) return true;
        return (bool)preg_match(
            '/bot|crawl|spider|slurp|headless|lighthouse|curl\/|wget|python-requests|python-urllib|' .
            'okhttp|libwww|scrapy|axios|postman|insomnia|bingpreview|facebookexternalhit|facebookcatalog|' .
            'petalbot|ahrefs|semrush|mj12|dotbot|yandexbot|duckduck|archiver|uptime|scraper|fetcher|' .
            'java\/|go-http-client|preview/i',
            $ua
        );
    }

    /** Detect OS from a real user agent. */
    function vt_detect_os($ua) {
        if (preg_match('/Windows/i', $ua))             return 'Windows';
        if (preg_match('/Android/i', $ua))             return 'Android';   // Android UA also contains "Linux"
        if (preg_match('/iPhone|iPad|iPod/i', $ua))    return 'iOS';
        if (preg_match('/Mac OS X|Macintosh/i', $ua))  return 'macOS';
        if (preg_match('/Linux|X11|Ubuntu/i', $ua))    return 'Linux';
        return 'Other';
    }

    /** Detect browser from a real user agent. ORDER MATTERS: Edge/Opera/Samsung
     *  user agents also contain "Chrome" and "Safari", so they must be checked first. */
    function vt_detect_browser($ua) {
        if (preg_match('/Edg(e)?\//i', $ua))        return 'Edge';        // before Chrome
        if (preg_match('/SamsungBrowser/i', $ua))   return 'Samsung';     // before Chrome
        if (preg_match('/\bOPR\/|Opera/i', $ua))    return 'Opera';       // before Chrome
        if (preg_match('/UCBrowser/i', $ua))        return 'UC Browser';  // before Chrome
        if (preg_match('/MiBrowser/i', $ua))        return 'Mi Browser';  // before Chrome
        if (preg_match('/;\s*wv\)/i', $ua))         return 'WebView';     // Android WebView, before Chrome
        if (preg_match('/Firefox\//i', $ua))        return 'Firefox';
        if (preg_match('/Chrome\//i', $ua))         return 'Chrome';      // before Safari
        if (preg_match('/Safari\//i', $ua))         return 'Safari';
        return 'Other';
    }

    /** Mask an IP for privacy (only a rough prefix is stored). */
    function vt_mask_ip($ip) {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $p = explode('.', $ip);
            $p[3] = '*';
            return implode('.', $p);
        }
        return substr($ip, 0, 14) . '*'; // IPv6: keep a rough prefix only
    }
}

// ── Main tracking (runs only when included from a page that has $pdo) ──
if (isset($pdo) && empty($GLOBALS['__visitor_tracker_done'])) {
    $GLOBALS['__visitor_tracker_done'] = true;

    try {
        date_default_timezone_set('Asia/Kolkata');
        try { $pdo->exec("SET time_zone = '+05:30';"); } catch (Exception $tzEx) {}

        // 1) Real user agent — skip bots entirely
        $ua = isset($_SERVER['HTTP_USER_AGENT']) ? trim($_SERVER['HTTP_USER_AGENT']) : '';
        if (vt_is_bot($ua)) return;

        // 2) Real visitor IP (Cloudflare / proxy aware).
        //    X-Forwarded-For is trusted ONLY when the server itself sits behind
        //    a proxy (REMOTE_ADDR is a private address), so it cannot be abused
        //    to invent fake visitors on a normal server.
        $remote = isset($_SERVER['REMOTE_ADDR']) ? trim($_SERVER['REMOTE_ADDR']) : '';
        $isPrivate = ($remote !== '') && (
            substr($remote, 0, 4) === '127.' ||
            substr($remote, 0, 8) === '192.168.' ||
            substr($remote, 0, 3) === '10.' ||
            (bool)preg_match('/^172\.(1[6-9]|2\d|3[01])\./', $remote) ||
            $remote === '::1' ||
            substr($remote, 0, 5) === 'fe80:'
        );
        $ip = '';
        if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) {
            $ip = trim(explode(',', $_SERVER['HTTP_CF_CONNECTING_IP'])[0]);
        } elseif ($isPrivate && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ip = trim(explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0]);
        } else {
            $ip = $remote;
        }
        if ($ip === '' || filter_var($ip, FILTER_VALIDATE_IP) === false) return;

        // 3) Tables (created ONLY if they don't exist yet)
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

        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS visit_log (
                id INT AUTO_INCREMENT PRIMARY KEY,
                visitor_hash VARCHAR(64) NOT NULL,
                visit_date DATE NOT NULL,
                visit_count INT DEFAULT 1,
                UNIQUE KEY uk_hash_date (visitor_hash, visit_date)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        } catch (Exception $e) {}

        // 4) Safety: if an old visitor_stats table exists WITHOUT a visitor_hash
        //    column (different schema), do NOT write wrong data — stop here.
        try {
            $hasCol = $pdo->query("SHOW COLUMNS FROM visitor_stats LIKE 'visitor_hash'")->fetchColumn();
            if ($hasCol === false) return;
        } catch (Exception $e) { return; }

        // 5) Unique visitor key (hash of IP + browser)
        $hash = hash('sha256', strtolower($ip) . '|' . substr($ua, 0, 120));

        // 6) Previous activity → is this a NEW session? (30-minute window,
        //    same rule Google Analytics uses)
        $prev = false;
        $newSession = true;
        try {
            $st = $pdo->prepare("SELECT last_activity FROM visitor_stats WHERE visitor_hash = ? LIMIT 1");
            $st->execute([$hash]);
            $row = $st->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $prev = true;
                if (!empty($row['last_activity'])) {
                    $lastTs = strtotime($row['last_activity']);
                    if ($lastTs !== false && (time() - $lastTs) < 1800) $newSession = false;
                }
            }
        } catch (Exception $e) { $prev = false; }

        // 7) Write visitor_stats (real OS / browser / masked IP)
        $ipPartial = vt_mask_ip($ip);
        $os        = vt_detect_os($ua);
        $br        = vt_detect_browser($ua);

        if ($prev) {
            try {
                if ($newSession) {
                    $st = $pdo->prepare("UPDATE visitor_stats
                        SET last_activity = NOW(), visit_count = visit_count + 1, os = ?, browser = ?, ip_partial = ?
                        WHERE visitor_hash = ?");
                } else {
                    $st = $pdo->prepare("UPDATE visitor_stats
                        SET last_activity = NOW(), os = ?, browser = ?, ip_partial = ?
                        WHERE visitor_hash = ?");
                }
                $st->execute([$os, $br, $ipPartial, $hash]);
            } catch (Exception $e) {}
        } else {
            try {
                $st = $pdo->prepare("INSERT INTO visitor_stats
                    (visitor_hash, ip_partial, os, browser, visit_count, first_visit, last_activity)
                    VALUES (?, ?, ?, ?, 1, NOW(), NOW())");
                $st->execute([$hash, $ipPartial, $os, $br]);
            } catch (Exception $e) {
                // Almost certainly inserted at the same moment by another request
                try {
                    $st = $pdo->prepare("UPDATE visitor_stats SET last_activity = NOW() WHERE visitor_hash = ?");
                    $st->execute([$hash]);
                } catch (Exception $e2) {}
            }
        }

        // 8) Daily counter (one row per visitor per day; +1 per new session)
        if ($newSession) {
            try {
                $st = $pdo->prepare("SELECT id FROM visit_log WHERE visitor_hash = ? AND visit_date = CURDATE() LIMIT 1");
                $st->execute([$hash]);
                if ($st->fetch()) {
                    $st = $pdo->prepare("UPDATE visit_log SET visit_count = visit_count + 1
                                         WHERE visitor_hash = ? AND visit_date = CURDATE()");
                    $st->execute([$hash]);
                } else {
                    try {
                        $st = $pdo->prepare("INSERT INTO visit_log (visitor_hash, visit_date, visit_count)
                                             VALUES (?, CURDATE(), 1)");
                        $st->execute([$hash]);
                    } catch (Exception $e2) {
                        try {
                            $st = $pdo->prepare("UPDATE visit_log SET visit_count = visit_count + 1
                                                 WHERE visitor_hash = ? AND visit_date = CURDATE()");
                            $st->execute([$hash]);
                        } catch (Exception $e3) {}
                    }
                }
            } catch (Exception $e) {}
        }

    } catch (Exception $e) {
        // Tracking must NEVER break the site — fail silently.
    }
}
