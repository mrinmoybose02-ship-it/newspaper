<?php
// Prevent browser caching so new news shows up immediately on live server
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

require_once __DIR__ . '/config.php';

// Set timezone to IST (Indian Standard Time)
date_default_timezone_set('Asia/Kolkata');

// FIX: Sync MySQL session timezone to IST to match PHP timezone
try {
    if (isset($pdo)) {
        $pdo->exec("SET time_zone = '+05:30';");
    }
} catch (Exception $e) {}

// ============================================================
//   ★ v7.23 INTEGRATED ARCHIVE DEBUG MODE
//   URL: ?debug_archive=1              → current month
//   URL: ?debug_archive=1&y=2026&m=8   → August 2026
//   URL: ?debug_archive=1&y=2026&m=9   → September 2026
//   সাধারণ ভিজিটর দেখবে না — শুধু এই প্যারামিটার দিলেই ডিবাগ প্যানেল দেখাবে।
//   এটি index.php-এর ভেতরেই integrated, কোনো আলাদা ফাইল লাগবে না।
// ============================================================
if (isset($_GET['debug_archive'])) {
    @ini_set('display_errors', '1');
    @error_reporting(E_ALL);

    $dbgMonth = (int)($_GET['m'] ?? date('n'));
    $dbgYear  = (int)($_GET['y'] ?? date('Y'));

    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Archive Debug</title>';
    echo '<style>
        body{font-family:monospace;background:#f5f5f5;padding:20px;line-height:1.6;font-size:13px;color:#222}
        .box{background:#fff;border:1px solid #ddd;padding:15px;margin-bottom:15px;border-radius:5px}
        h2{color:#B71C1C;margin-top:0;border-bottom:2px solid #B71C1C;padding-bottom:5px;font-family:Hind Siliguri,sans-serif}
        .ok{color:#2e7d32;font-weight:700}.err{color:#c62828;font-weight:700}.warn{color:#f57f17;font-weight:700}
        table{border-collapse:collapse;width:100%}th,td{border:1px solid #ddd;padding:8px;text-align:left}th{background:#f0f0f0}
        .query{background:#1a1a1a;color:#0f0;padding:10px;border-radius:5px;white-space:pre-wrap;word-break:break-all}
        a.btn{display:inline-block;padding:5px 12px;margin:3px;border-radius:4px;text-decoration:none;background:#eee;color:#333;font-size:12px}
        a.btn.active{background:#B71C1C;color:#fff;font-weight:700}
    </style></head><body>';

    echo '<div class="box"><h2>1. Time Settings</h2>';
    echo 'PHP Timezone: <b>' . date_default_timezone_get() . '</b><br>';
    echo 'PHP Current Time: <b>' . date('Y-m-d H:i:s') . '</b><br>';
    echo 'PHP 30 Days Ago: <b>' . date('Y-m-d H:i:s', strtotime('-30 days')) . '</b><br>';
    try {
        $mysqlNow = $pdo->query("SELECT NOW() as n, @@time_zone as tz")->fetch();
        echo 'MySQL NOW(): <b>' . $mysqlNow['n'] . '</b><br>';
        echo 'MySQL Timezone: <b>' . $mysqlNow['tz'] . '</b><br>';
        if (strpos($mysqlNow['n'], date('Y-m-d')) !== 0) {
            echo '<span class="err">ERROR: PHP ও MySQL সময় মিলছে না — timezone mismatch! এটিই মূল সমস্যার কারণ।</span><br>';
        } else {
            echo '<span class="ok">OK: PHP ও MySQL একই দিনে আছে।</span><br>';
        }
    } catch (Exception $e) {
        echo '<span class="err">MySQL error: ' . htmlspecialchars($e->getMessage()) . '</span><br>';
    }
    echo '</div>';

    echo '<div class="box"><h2>2. নির্বাচিত মাস: ' . $dbgYear . '-' . str_pad($dbgMonth, 2, '0', STR_PAD_LEFT) . '</h2></div>';

    // Total published news
    echo '<div class="box"><h2>3. মোট Published News</h2>';
    try {
        $total = $pdo->query("SELECT COUNT(*) FROM news WHERE status='published'")->fetchColumn();
        echo '<b>' . $total . '</b>টি published news আছে।<br>';
    } catch (Exception $e) {
        echo '<span class="err">Error: ' . htmlspecialchars($e->getMessage()) . '</span>';
    }
    echo '</div>';

    // News in selected month
    echo '<div class="box"><h2>4. নির্বাচিত মাসের News</h2>';
    try {
        $stmt = $pdo->prepare("SELECT id, title, category_id, created_at, status FROM news WHERE status='published' AND YEAR(created_at)=? AND MONTH(created_at)=? ORDER BY created_at DESC");
        $stmt->execute([$dbgYear, $dbgMonth]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo '<p>এই মাসে <b>' . count($rows) . '</b>টি news পাওয়া গেছে।</p>';
        if (count($rows) > 0) {
            echo '<table><tr><th>ID</th><th>Title</th><th>category_id</th><th>created_at</th></tr>';
            foreach ($rows as $r) {
                echo '<tr><td>' . $r['id'] . '</td><td>' . htmlspecialchars($r['title']) . '</td><td>' . $r['category_id'] . '</td><td>' . $r['created_at'] . '</td></tr>';
            }
            echo '</table>';
            echo '<p class="ok">✓ এই মাসের news database-এ আছে। যদি আর্কাইভ পেজে না দেখায়, তবে index.php-এর query-তে সমস্যা।</p>';
        } else {
            echo '<span class="err">এই মাসে database-এ কোনো published news নেই।</span><br>';
            echo '<p>database-এ কোন মাসে news আছে দেখুন:</p>';
            $months = $pdo->query("SELECT YEAR(created_at) as y, MONTH(created_at) as m, COUNT(*) as c FROM news WHERE status='published' GROUP BY y, m ORDER BY y DESC, m DESC")->fetchAll(PDO::FETCH_ASSOC);
            echo '<table><tr><th>Year</th><th>Month</th><th>Count</th></tr>';
            foreach ($months as $m) {
                echo '<tr><td>' . $m['y'] . '</td><td>' . $m['m'] . '</td><td>' . $m['c'] . '</td></tr>';
            }
            echo '</table>';
        }
    } catch (Exception $e) {
        echo '<span class="err">Error: ' . htmlspecialchars($e->getMessage()) . '</span>';
    }
    echo '</div>';

    // Exact archive query
    echo '<div class="box"><h2>5. আর্কাইভ পেজের Exact SQL Query</h2>';
    $archYear = $dbgYear;
    $archMonth = $dbgMonth;
    $sql = "SELECT n.*, c.name as category_name FROM news n LEFT JOIN categories c ON n.category_id = c.id WHERE n.status = 'published'";
    $sql .= " AND YEAR(n.created_at) = " . (int)$archYear;
    $sql .= " AND MONTH(n.created_at) = " . (int)$archMonth;
    $sql .= " ORDER BY n.created_at DESC LIMIT 10";
    echo '<p>SQL Query:</p>';
    echo '<div class="query">' . htmlspecialchars($sql) . '</div>';
    try {
        $result = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        echo '<p>Query returned <b>' . count($result) . '</b> rows.</p>';
        if (count($result) > 0) {
            echo '<table><tr><th>ID</th><th>Title</th><th>Category</th><th>created_at</th></tr>';
            foreach ($result as $r) {
                echo '<tr><td>' . $r['id'] . '</td><td>' . htmlspecialchars($r['title']) . '</td><td>' . htmlspecialchars($r['category_name'] ?? 'NULL') . '</td><td>' . $r['created_at'] . '</td></tr>';
            }
            echo '</table>';
        }
    } catch (Exception $e) {
        echo '<span class="err">Query Error: ' . htmlspecialchars($e->getMessage()) . '</span>';
    }
    echo '</div>';

    // NULL category check
    echo '<div class="box"><h2>6. NULL category_id সহ News</h2>';
    try {
        $nulls = $pdo->query("SELECT COUNT(*) FROM news WHERE category_id IS NULL OR category_id = 0")->fetchColumn();
        echo '<p>News with NULL/0 category_id: <b>' . $nulls . '</b></p>';
        if ($nulls > 0) {
            $nullRows = $pdo->query("SELECT id, title, category_id, created_at FROM news WHERE category_id IS NULL OR category_id = 0 LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
            echo '<table><tr><th>ID</th><th>Title</th><th>category_id</th><th>created_at</th></tr>';
            foreach ($nullRows as $r) {
                echo '<tr><td>' . $r['id'] . '</td><td>' . htmlspecialchars($r['title']) . '</td><td>' . ($r['category_id'] ?? 'NULL') . '</td><td>' . $r['created_at'] . '</td></tr>';
            }
            echo '</table>';
            echo '<p class="warn">⚠ News with NULL category_id category filter-এ দেখাবে না।</p>';
        }
    } catch (Exception $e) {
        echo '<span class="err">Error: ' . htmlspecialchars($e->getMessage()) . '</span>';
    }
    echo '</div>';

    // Status breakdown
    echo '<div class="box"><h2>7. News Status Breakdown</h2>';
    try {
        $statuses = $pdo->query("SELECT status, COUNT(*) as c FROM news GROUP BY status")->fetchAll(PDO::FETCH_ASSOC);
        echo '<table><tr><th>Status</th><th>Count</th></tr>';
        foreach ($statuses as $s) {
            echo '<tr><td>' . htmlspecialchars($s['status']) . '</td><td>' . $s['c'] . '</td></tr>';
        }
        echo '</table>';
    } catch (Exception $e) {
        echo '<span class="err">Error: ' . htmlspecialchars($e->getMessage()) . '</span>';
    }
    echo '</div>';

    // Month navigation
    echo '<div class="box"><h2>8. অন্য মাস টেস্ট করুন</h2><p>';
    for ($m = 1; $m <= 12; $m++) {
        $active = ($m == $dbgMonth) ? ' active' : '';
        echo '<a class="btn' . $active . '" href="?debug_archive=1&y=' . $dbgYear . '&m=' . $m . '">' . $m . '</a>';
    }
    echo '</p><p>অন্য বছর:</p><p>';
    for ($y = 2024; $y <= 2027; $y++) {
        $active = ($y == $dbgYear) ? ' active' : '';
        echo '<a class="btn' . $active . '" href="?debug_archive=1&y=' . $y . '&m=' . $dbgMonth . '">' . $y . '</a>';
    }
    echo '</p></div>';

    echo '<div class="box"><p style="text-align:center;font-size:11px;color:#999">★ v7.23 Integrated Archive Debug — index.php-এর ভেতরে সংযুক্ত। URL-থেকে debug_archive প্যারামিটার সরালে এই প্যানেল আর দেখাবে না।</p></div>';

    echo '</body></html>';
    exit;
}
// ============================================================

// ============================================================
//   VISITOR TRACKING (database-based — Admin "Visitor Monitor" panel-er সাথে connected)
//   index.php footer count এবং admin Visitor Monitor একই সংখ্যা দেখাবে
//   কারণ দুটোই visitor_stats table থেকে read করছে।
//   ★ visitor_stats + visit_log table admin dashboard এবং এখানে একই schema।
// ============================================================

// ১. visitor_stats table তৈরি (না থাকলে — admin panel-er সাথে হুবহু ম্যাচ)
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS visitor_stats (
        id INT AUTO_INCREMENT PRIMARY KEY,
        visitor_hash VARCHAR(64) NOT NULL,
        ip_partial VARCHAR(50) DEFAULT '',
        os VARCHAR(50) DEFAULT '',
        browser VARCHAR(50) DEFAULT '',
        visit_count INT DEFAULT 1,
        first_visit DATETIME DEFAULT CURRENT_TIMESTAMP,
        last_activity DATETIME DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uk_visitor_hash (visitor_hash)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
} catch (Exception $e) {}

// ২. visit_log table তৈরি (admin panel-er daily graph-এর জন্য)
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS visit_log (
        id INT AUTO_INCREMENT PRIMARY KEY,
        visitor_hash VARCHAR(64) NOT NULL,
        visit_date DATE NOT NULL,
        visit_count INT DEFAULT 1,
        UNIQUE KEY uk_hash_date (visitor_hash, visit_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
} catch (Exception $e) {}

// ৩. Visitor detect: IP + User Agent থেকে unique hash
$__visitorIp = $_SERVER['REMOTE_ADDR'] ?? ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? '0.0.0.0');
if (strpos($__visitorIp, ',') !== false) $__visitorIp = trim(explode(',', $__visitorIp)[0]);
$__visitorUa = $_SERVER['HTTP_USER_AGENT'] ?? '';
$__visitorHash = hash('sha256', $__visitorIp . '|' . $__visitorUa);
$__visitorIpPartial = preg_replace('/^(\d+\.\d+)\..*$/', '$1.*', $__visitorIp);

// ৪. OS detect (User-Agent থেকে)
$__visitorOs = 'Other';
if (preg_match('/windows|win32|win64/i', $__visitorUa)) $__visitorOs = 'Windows';
elseif (preg_match('/android/i', $__visitorUa)) $__visitorOs = 'Android';
elseif (preg_match('/iphone|ipad|ipod/i', $__visitorUa)) $__visitorOs = 'iOS';
elseif (preg_match('/mac os x|macintosh/i', $__visitorUa)) $__visitorOs = 'macOS';
elseif (preg_match('/linux/i', $__visitorUa)) $__visitorOs = 'Linux';

// ৫. Browser detect (User-Agent থেকে)
$__visitorBrowser = 'Other';
if (preg_match('/edg\//i', $__visitorUa)) $__visitorBrowser = 'Edge';
elseif (preg_match('/opr\/|opera/i', $__visitorUa)) $__visitorBrowser = 'Opera';
elseif (preg_match('/chrome\//i', $__visitorUa) && !preg_match('/chromium/i', $__visitorUa)) $__visitorBrowser = 'Chrome';
elseif (preg_match('/firefox\//i', $__visitorUa)) $__visitorBrowser = 'Firefox';
elseif (preg_match('/safari\//i', $__visitorUa) && !preg_match('/chrome/i', $__visitorUa)) $__visitorBrowser = 'Safari';
elseif (preg_match('/samsungbrowser\//i', $__visitorUa)) $__visitorBrowser = 'Samsung';

// ৬. visitor_stats table-এ visitor insert/update (upsert)
//    নতুন ভিজিটর = নতুন row (count বাড়বে)
//    পুরোনো ভিজিটর = visit_count + 1, last_activity update
try {
    $stmt = $pdo->prepare("INSERT INTO visitor_stats (visitor_hash, ip_partial, os, browser, visit_count, first_visit, last_activity)
                           VALUES (?, ?, ?, ?, 1, NOW(), NOW())
                           ON DUPLICATE KEY UPDATE visit_count = visit_count + 1, last_activity = NOW(), os = VALUES(os), browser = VALUES(browser)");
    $stmt->execute([$__visitorHash, $__visitorIpPartial, $__visitorOs, $__visitorBrowser]);
} catch (Exception $e) {}

// ৭. visit_log table-এ daily count update (admin panel graph-এর জন্য)
try {
    $stmt = $pdo->prepare("INSERT INTO visit_log (visitor_hash, visit_date, visit_count)
                           VALUES (?, CURDATE(), 1)
                           ON DUPLICATE KEY UPDATE visit_count = visit_count + 1");
    $stmt->execute([$__visitorHash]);
} catch (Exception $e) {}

// ৮. Total visitor count — admin panel-er সাথে হুবহু একই query
//    admin: SELECT COUNT(*) FROM visitor_stats
try {
    $visitorCount = (int)$pdo->query("SELECT COUNT(*) FROM visitor_stats")->fetchColumn();
} catch (Exception $e) {
    $visitorCount = 0;
}
$visitorCountFormatted = number_format($visitorCount);

// ============================================================
//   LANGUAGE DETECTION — single-file bilingual support
//   ?lang=en  →  English UI (cookie persisted 1 year)
//   ?lang=bn  →  Bengali UI (default)
//   No external file, no Google Translate.
// ============================================================
$SITE_LANG = 'bn';
if (isset($_GET['lang']) && in_array($_GET['lang'], ['bn','en'], true)) {
    $SITE_LANG = $_GET['lang'];
    setcookie('site_lang', $SITE_LANG, time() + 86400 * 365, '/');
} elseif (isset($_COOKIE['site_lang']) && $_COOKIE['site_lang'] === 'en') {
    $SITE_LANG = 'en';
}
$GLOBALS['SITE_LANG'] = $SITE_LANG;
// ★ v7.24 FIX: language switcher keeps the current page's other URL params
// (?page, ?cat, ?id, ?y, ?m ...) and only swaps ?lang — previously clicking
// English/Bangla reset visitors back to the homepage.
if (!function_exists('lang_switch_url')) {
    function lang_switch_url($target) {
        $q = is_array($_GET) ? $_GET : [];
        $q['lang'] = $target;
        $qs = http_build_query($q);
        return $qs === '' ? '?' : '?' . $qs;
    }
}
$langBnUrl = lang_switch_url('bn');
$langEnUrl = lang_switch_url('en');
$current_lang = ($SITE_LANG === 'en') ? 'English' : 'বাংলা';

/**
 * en_label(): translates known Bengali category names to English.
 * In Bengali mode returns the input unchanged. In English mode looks up
 * a translation table — unknown names pass through unchanged so news
 * titles/excerpts stay Bengali.
 * ★ v7.32 FIX (English mode showed Bengali subcategories): subcategory
 *   names are now translated here too. Previously en_label() only knew
 *   the 20 main category names — subcategory names rendered straight
 *   from the DB ($ps['name'] etc.), so nav dropdowns, the sidebar
 *   "বিভাগসমূহ" list, golden subcategory badges and the subcategory
 *   page heading all stayed Bengali in English mode. Unknown names still
 *   pass through unchanged (see bn_to_en() note below).
 * ★ v7.32 NOTE: if a subcategory is NOT in this table, en_label() falls
 *   back to bn_to_en() (Google Translate + cache) so it still comes out
 *   in English instead of raw Bengali.
 */
if (!function_exists('en_label')) {
    function en_label($bn) {
        if ($bn === null || $bn === '') return $bn;
        if (empty($GLOBALS['SITE_LANG']) || $GLOBALS['SITE_LANG'] !== 'en') return $bn;
        static $map = [
            // ===== main categories =====
            'প্রধান খবর'  => 'Headlines',
            'জাতীয়'      => 'National',
            'রাজনীতি'     => 'Politics',
            'আন্তর্জাতিক'  => 'International',
            'অর্থনীতি'    => 'Economy',
            'খেলাধুলা'    => 'Sports',
            'বিনোদন'     => 'Entertainment',
            'শিক্ষা'      => 'Education',
            'প্রযুক্তি'    => 'Technology',
            'স্বাস্থ্য'     => 'Health',
            'বিশেষ সংবাদ' => 'Special News',
            'লাইফস্টাইল'   => 'Lifestyle',
            'ধর্ম'        => 'Religion',
            'সংস্কৃতি'    => 'Culture',
            'মতামত'      => 'Opinion',
            'ক্রাইম'      => 'Crime',
            'কৃষি'       => 'Agriculture',
            'ভ্রমণ'      => 'Travel',
            'চাকরি'      => 'Jobs',
            'আর্কাইভ'     => 'Archive',
            // ===== ★ v7.32 subcategories (common Bengali news-site names) =====
            'বাংলাদেশ'          => 'Bangladesh',
            'বিশ্ব'             => 'World',
            'কলকাতা'           => 'Kolkata',
            'রাজ্য'            => 'State',
            'জেলা'             => 'District',
            'ক্রীড়া'           => 'Sports',
            'সিনেমা'           => 'Cinema',
            'গণমাধ্যম'         => 'Media',
            'সাহিত্য'          => 'Literature',
            'উপন্যাস'           => 'Novel',
            'গল্প'             => 'Story',
            'কবিতা'            => 'Poetry',
            'প্রবাস'           => 'Expatriate',
            'প্রবাসী'           => 'Expatriates',
            'নির্বাচন'          => 'Election',
            'সংসদ'             => 'Parliament',
            'আইন'              => 'Law',
            'আদালত'            => 'Court',
            'পুলিশ'            => 'Police',
            'অপরাধ'            => 'Crime',
            'দুর্ঘটনা'          => 'Accident',
            'বাজার'            => 'Market',
            'ব্যবসা'           => 'Business',
            'ব্যাংকিং'          => 'Banking',
            'শেয়ার বাজার'      => 'Share Market',
            'ফুটবল'            => 'Football',
            'ক্রিকেট'           => 'Cricket',
            'টেনিস'            => 'Tennis',
            'অলিম্পিক'          => 'Olympics',
            'বিনোদন জগৎ'       => 'Entertainment World',
            'ধর্ম ও দর্শন'      => 'Religion & Philosophy',
            'শিক্ষা সংবাদ'      => 'Education News',
            'প্রযুক্তি সংবাদ'    => 'Technology News',
            'স্বাস্থ্য সংবাদ'    => 'Health News',
            'চাকরি সংবাদ'       => 'Job News',
            'ভ্রমণ গাইড'       => 'Travel Guide',
            'রান্না'            => 'Cooking',
            'রেসিপি'           => 'Recipe',
            'ফ্যাশন'           => 'Fashion',
            'ফটোগ্রাফি'         => 'Photography',
            'গেমস'             => 'Games',
            'গেম'              => 'Games',
            'মোবাইল'           => 'Mobile',
            'কম্পিউটার'         => 'Computer',
            'ইন্টারনেট'         => 'Internet',
            'সাইবার'            => 'Cyber',
            'কৃষি সংবাদ'        => 'Agriculture News',
            'মৎস্য'            => 'Fisheries',
            'পশুপালন'           => 'Livestock',
            'আবহাওয়া'          => 'Weather',
            'পরিবেশ'           => 'Environment',
            'দুর্যোগ'           => 'Disaster',
            'নারী'             => 'Women',
            'শিশু'             => 'Children',
            'যুবসমাজ'          => 'Youth',
            'প্রবাস জীবন'       => 'Expatriate Life',
            'লাইভস্টাইল'        => 'Lifestyle',
            'রূপচর্চা'          => 'Beauty',
            'সম্পর্ক'           => 'Relationships',
            'পোশাক'            => 'Clothing',
            'ভাইরাল'            => 'Viral',
            'অডিও'             => 'Audio',
            'ভিডিও'            => 'Video',
            'গান'              => 'Music',
            'নাচ'              => 'Dance',
            'নাটক'             => 'Drama',
            'টেলিভিশন'          => 'Television',
            'ওটিটি'            => 'OTT',
            'রাজনীতি সংবাদ'     => 'Politics News',
            'অর্থনীতি সংবাদ'    => 'Economy News',
            'আন্তর্জাতিক সংবাদ' => 'International News',
            'জাতীয় সংবাদ'      => 'National News',
            'পশ্চিমবঙ্গ'        => 'West Bengal',
            'বাংলা'            => 'Bengali',
            'দেশ'              => 'National',   // ★ matches the JS relabel rule: subcategory "দেশ" shows "National"
            'সারা দেশ'         => 'Across the Country',
            'জাতীয় ও রাজনীতি'   => 'National & Politics',
            'শরীরচর্চা'         => 'Fitness',
            'যোগব্যায়াম'        => 'Yoga',
            'ধ্যান'             => 'Meditation',
            'চিকিৎসা'           => 'Medical',
            'ঔষধ'              => 'Medicine',
            'ডায়াবেটিস'        => 'Diabetes',
            'করোনা'            => 'Corona',
            'কোভিড'            => 'COVID',
            'ভাইরাস'            => 'Virus',
            'পর্যটন'           => 'Tourism',
            'হোটেল'            => 'Hotel',
            'রেস্টুরেন্ট'        => 'Restaurant',
            'পাহাড়'            => 'Hills',
            'সমুদ্র'            => 'Sea',
            'ইতিহাস'           => 'History',
        ];
        $key = trim((string)$bn);
        if (isset($map[$key])) return $map[$key];
        // ★ v7.32: unknown subcategory/category name — let bn_to_en() try
        //   Google Translate (cached) instead of showing raw Bengali.
        if (preg_match('/[\x{0980}-\x{09FF}]/u', $key)) {
            return bn_to_en($key);
        }
        return $bn;
    }
}

/**
 * ★ tr_fix_en(): post-translation corrections for Google Translate mistakes.
 *   Google renders Bengali "কনকনে" as the region name "Konkan" (e.g.
 *   "দেশজুড়ে কনকনে শীত" → "Konkan is winter across the country"), but
 *   "কনকনে" means biting/bitter cold. This runs AFTER machine translation,
 *   in every translation path (bn_to_en, prewarm, client-side JS fallback),
 *   so cached files corrected too — old cache files with "Konkan" stay valid
 *   because the fix is applied at output time, not cache-write time.
 *   Note: real uses of the Konkan region (e.g. "কোঙ্কণ উপকূল" → "Konkan
 *   Coast") use the different Bengali spelling কোঙ্কণ, so those are untouched.
 */
if (!function_exists('tr_fix_en')) {
    function tr_fix_en($text) {
        if ($text === null || $text === '') return $text;
        $text = (string)$text;
        // Real-region guard: "Konkan Coast / region / railway / district ..."
        // refers to the actual place (Bengali কোঙ্কণ উপকূল) — leave those
        // untouched. Only a bare "Konkan" (from কনকনে) becomes "bitter cold".
        if (preg_match('/Konkan\s+(?:Coast|coast|Region|region|railway|Railway|district|District|area|Area|belt|Belt)/u', $text)) {
            return $text;
        }
        // \bKonkan\b anywhere else (any word order: "Konkan winter",
        // "in Konkan", "Konkan cyclone", sentence-initial ...) produced from
        // কনকনে → "bitter cold". Case preserved: sentence-start "Konkan"
        // becomes "Bitter cold" so headlines read naturally.
        if (preg_match('/\bKonkan\b/u', $text)) {
            $text = preg_replace_callback(
                '/\bKonkan\b/u',
                function ($m) { return 'bitter cold'; },
                $text
            );
            // Re-capitalise the very first letter if it now starts the sentence
            $text = preg_replace_callback(
                '/^(\p{Ll})/u',
                function ($m) { return mb_strtoupper($m[1], 'UTF-8'); },
                $text
            );
        }
        // Article fixes for the common patterns Google produces
        $text = preg_replace('/\bthe bitter cold winter\b/u', 'the bitter-cold winter', $text);
        $text = preg_replace('/\bis winter\b/u', 'is in the grip of winter', $text);
        $text = preg_replace('/\bin the bitter cold winter\b/u', 'in the bitter-cold winter', $text);
        return $text;
    }
}

/**
 * ★ Translate Bengali plain-text → English using Google Translate's free
 *   /translate_a/single endpoint (no API key needed).
 *   - Cached for 30 days in /cache_tr/ (file per hash)
 *   - Splits long text on sentence boundaries (~1500 chars per request)
 *   - On failure, returns original text unchanged (graceful fallback)
 *   - Returns text unchanged if not in English mode
 */
if (!function_exists('bn_to_en')) {
    function bn_to_en($text) {
        if ($text === null || $text === '') return $text;
        if (empty($GLOBALS['SITE_LANG']) || $GLOBALS['SITE_LANG'] !== 'en') return $text;
        $text = (string)$text;

        // ===== Cache check =====
        $cacheDir = __DIR__ . '/cache_tr';
        if (!is_dir($cacheDir)) @mkdir($cacheDir, 0775, true);
        $cacheKey = 'tr_' . hash('sha256', $text);
        $cacheFile = $cacheDir . '/' . $cacheKey . '.txt';
        if (file_exists($cacheFile) && (time() - filemtime($cacheFile) < 86400 * 30)) {
            $cached = @file_get_contents($cacheFile);
            // ★ Apply post-translation corrections to cached results too —
            //   cache files written before the Konkan fix exist contain the
            //   mistranslation and would otherwise bypass tr_fix_en().
            if ($cached !== false && $cached !== '') {
                if (function_exists('tr_fix_en')) $cached = tr_fix_en($cached);
                return $cached;
            }
        }

        // ===== Chunk long text at sentence boundaries (~1500 chars max per request) =====
        $chunks = [];
        if (mb_strlen($text, 'UTF-8') > 1500) {
            $sentences = preg_split('/(?<=[.!?।॥])\s+/u', $text);
            $current = '';
            foreach ($sentences as $sentence) {
                if (mb_strlen($current . ' ' . $sentence, 'UTF-8') > 1500) {
                    if ($current !== '') $chunks[] = $current;
                    $current = $sentence;
                } else {
                    $current = $current === '' ? $sentence : $current . ' ' . $sentence;
                }
            }
            if ($current !== '') $chunks[] = $current;
        } else {
            $chunks[] = $text;
        }

        $translated = '';
        foreach ($chunks as $chunk) {
            // ★ Shared-hosting safety: bail out if we've used too much time.
            // Better to show original Bengali than to crash the page.
            if (!empty($GLOBALS['__TR_BUDGET_START'])) {
                $elapsed = microtime(true) - $GLOBALS['__TR_BUDGET_START'];
                if ($elapsed > $GLOBALS['__TR_BUDGET_MAX']) {
                    $translated .= $chunk . ' ';
                    continue;
                }
            }
            // ★ Skip if cURL not available (some shared hosts disable it)
            if (!function_exists('curl_init')) {
                $translated .= $chunk . ' ';
                continue;
            }

            // ★ v7.24 FIX (main fix for "English switch still shows Bengali"):
            // try multiple Google Translate hosts. Many shared hosts
            // (InfinityFree etc.) block/challenge translate.google.com from
            // server IPs — the request fails silently and bn_to_en() returned
            // the original Bengali text, so English mode looked broken.
            // translate.googleapis.com is usually reachable and returns the
            // exact same JSON. If both hosts fail we keep the original text
            // and the client-side JS fallback (bottom of page) translates it
            // from the visitor's browser instead.
            $__trHosts = [
                'https://translate.googleapis.com/translate_a/single',
                'https://translate.google.com/translate_a/single',
            ];
            // ★ v7.27: after a Google 429 (rate limit), pause ALL server-side
            // translation for 60s (marker file). Hammering while blocked only
            // extends the ban and wastes the render-time budget; the browser
            // fallback retries from the visitor's IP, which is usually fine.
            $__trBlocked = @file_get_contents(__DIR__ . '/cache_tr/_429_until');
            if ($__trBlocked !== false && (int)$__trBlocked > time()) {
                $translated .= $chunk . ' ';
                continue;
            }
            $__trData = null;
            foreach ($__trHosts as $__trHost) {
                $url = $__trHost . '?client=gtx&sl=bn&tl=en&dt=t&q=' . rawurlencode($chunk);
                $resp = null; $code = 0;
                try {
                    $ch = @curl_init();
                    if ($ch === false) break; // no cURL at all on this host
                    @curl_setopt_array($ch, [
                        CURLOPT_URL             => $url,
                        CURLOPT_RETURNTRANSFER  => true,
                        CURLOPT_SSL_VERIFYPEER  => false,
                        CURLOPT_TIMEOUT         => 4,   // ★ reduced from 12s → 4s
                        CURLOPT_CONNECTTIMEOUT  => 3,   // ★ new: connection timeout
                        CURLOPT_FOLLOWLOCATION  => true,
                        CURLOPT_HTTPHEADER      => [
                            'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36',
                            'Accept: application/json, text/plain, */*',
                            'Accept-Language: en-US,en;q=0.5',
                        ],
                    ]);
                    $resp = @curl_exec($ch);
                    $code = @curl_getinfo($ch, CURLINFO_HTTP_CODE);
                    @curl_close($ch);
                } catch (\Exception $e) {
                    $resp = null;
                } catch (\Throwable $e) {
                    $resp = null;
                }
                // ★ v7.27: record rate-limit hits so the whole page stops trying
                if ($code === 429) {
                    @file_put_contents(__DIR__ . '/cache_tr/_429_until', time() + 60, LOCK_EX);
                    $__trData = null;
                    break;
                }
                if ($code === 200 && !empty($resp)) {
                    $d = json_decode($resp, true);
                    if (is_array($d) && isset($d[0]) && is_array($d[0])) { $__trData = $d; break; }
                }
            }

            if ($__trData === null) {
                $translated .= $chunk . ' ';   // fallback: keep original
                continue;
            }

            $data = $__trData;
            if (!is_array($data) || !isset($data[0]) || !is_array($data[0])) {
                $translated .= $chunk . ' ';
                continue;
            }

            // $data[0] is an array of [translated, original, ...] sentence pairs
            $chunkTrans = '';
            foreach ($data[0] as $pair) {
                if (is_array($pair) && isset($pair[0]) && is_string($pair[0])) {
                    $chunkTrans .= $pair[0];
                }
            }
            $translated .= $chunkTrans . ' ';
        }

        $translated = trim($translated);
        if ($translated === '') return $text;  // nothing translated; return original

        // ★ Apply post-translation corrections (Konkan → bitter cold etc.)
        $translated = tr_fix_en($translated);

        // ===== Save to cache =====
        @file_put_contents($cacheFile, $translated, LOCK_EX);

        return $translated;
    }
}

/**
 * ★ Translate HTML content (preserves HTML tags, translates only text nodes).
 *   Uses DOMDocument to parse HTML, walks text nodes, applies bn_to_en() to each.
 *   Falls back to plain bn_to_en() if DOMDocument is unavailable.
 */
if (!function_exists('bn_to_en_html')) {
    function bn_to_en_html($html) {
        if ($html === null || $html === '') return $html;
        if (empty($GLOBALS['SITE_LANG']) || $GLOBALS['SITE_LANG'] !== 'en') return $html;
        if (!class_exists('DOMDocument')) return bn_to_en($html);

        $dom = new DOMDocument('1.0', 'UTF-8');
        $prevErr = libxml_use_internal_errors(true);
        // Build libxml flags defensively - some constants don't exist on older
        // PHP / libxml builds (XAMPP, Windows). Typo fix: NODEFDT -> NODEFDTD.
        $flags = 0;
        if (defined('LIBXML_HTML_NOIMPLIED'))  $flags |= LIBXML_HTML_NOIMPLIED;
        if (defined('LIBXML_HTML_NODEFDTD'))   $flags |= LIBXML_HTML_NODEFDTD;
        if (defined('LIBXML_NOCDATA'))         $flags |= LIBXML_NOCDATA;
        if (defined('LIBXML_NOERROR'))         $flags |= LIBXML_NOERROR;
        // Wrap in <root> with explicit UTF-8 declaration to avoid encoding issues
        $dom->loadHTML('<?xml encoding="UTF-8"?><root>' . $html . '</root>', $flags);
        libxml_clear_errors();
        libxml_use_internal_errors($prevErr);

        $xpath = new DOMXPath($dom);
        $textNodes = $xpath->query('//text()[normalize-space()]');

        // Prewarm all text node values in parallel before translating
        // (massive speed-up for long article content with many paragraphs).
        $prewarmList = [];
        foreach ($textNodes as $node) {
            $v = $node->nodeValue;
            if (trim($v) !== '') $prewarmList[] = $v;
        }
        if (!empty($prewarmList) && function_exists('prewarm_translations_parallel')) {
            prewarm_translations_parallel($prewarmList);
        }

        // Now walk text nodes - bn_to_en() hits cache = instant
        foreach ($textNodes as $node) {
            $original = $node->nodeValue;
            if (trim($original) === '') continue;
            $translated = bn_to_en($original);
            if ($translated !== $original) {
                $node->nodeValue = $translated;
            }
        }

        $root = $dom->getElementsByTagName('root')->item(0);
        if (!$root) return $html;
        $innerHTML = '';
        foreach ($root->childNodes as $child) {
            $innerHTML .= $dom->saveHTML($child);
        }
        return $innerHTML;
    }
}

if (!function_exists('remove_empty_styled_boxes')) {
    /**
     * ★ v7.39 EMPTY-BOX GAP FIX (ছবি ও লেখার মাঝের ফাঁক সরানো):
     *  কনটেন্টে পেস্ট করা খালি বক্স রিমুভ করে — যে এলিমেন্টের ভেতরে কোনো
     *  লেখা নেই (শুধু whitespace/&nbsp;) এবং কোনো মিডিয়াও নেই, সেটি ব্রাউজারে
     *  খালি বক্স হিসেবে আঁকা হয় (সাধারণত লাল/রঙিন বর্ডার-ওয়ালা) এবং মূল ছবির
     *  নিচে লেখা শুরু হওয়ার আগে অযথা বড় গ্যাপ তৈরি করে। DOM-ভিত্তিক, নিরাপদ:
     *  ভেতরে লেখা/ছবি/ভিডিও/লিংক থাকলে এলিমেন্ট কখনো সরানো হয় না।
     */
    function remove_empty_styled_boxes($html) {
        if ($html === null || $html === '') return $html;
        if (!class_exists('DOMDocument')) return $html;

        $dom = new DOMDocument('1.0', 'UTF-8');
        $prevErr = libxml_use_internal_errors(true);
        $flags = 0;
        if (defined('LIBXML_HTML_NOIMPLIED'))  $flags |= LIBXML_HTML_NOIMPLIED;
        if (defined('LIBXML_HTML_NODEFDTD'))   $flags |= LIBXML_HTML_NODEFDTD;
        if (defined('LIBXML_NOERROR'))         $flags |= LIBXML_NOERROR;
        $dom->loadHTML('<?xml encoding="UTF-8"?><root>' . $html . '</root>', $flags);
        libxml_clear_errors();
        libxml_use_internal_errors($prevErr);

        $root = $dom->getElementsByTagName('root')->item(0);
        if (!$root) return $html;

        // মিডিয়া/ইন্টারঅ্যাক্টিভ ট্যাগ — এগুলোর একটিও সাবট্রিতে থাকলে এলিমেন্ট রাখব
        $keepTags = ['img','iframe','video','audio','embed','object','canvas','svg','input','button','select','textarea','a','form','map','area'];
        // ব্লক-লেভেল কনটেইনার — শুধু এগুলোর খালিত্ব পরীক্ষা করি (inline স্টাইল-স্প্যান ইত্যাদি স্পর্শ করি না)
        $blockTags = ['div','p','section','article','blockquote','table','tbody','thead','tfoot','tr','td','th','figure','figcaption','aside','main','ul','ol','li','span'];

        // বারবার স্ক্যান — ভেতরের সব খালি এলিমেন্ট সরার পর বাইরেরটিও খালি হলে সেটিও সরতে হয়
        $pass = 0;
        do {
            $removed = 0;
            $pass++;
            foreach (iterator_to_array($root->getElementsByTagName('*')) as $el) {
                if (!in_array(strtolower($el->nodeName), $blockTags, true)) continue;
                // সাবট্রিতে মিডিয়া ট্যাগ আছে কিনা — থাকলে অক্ষত রাখব
                $hasMedia = false;
                foreach ($keepTags as $kt) {
                    if ($el->getElementsByTagName($kt)->length > 0) { $hasMedia = true; break; }
                }
                if ($hasMedia) continue;
                // টেক্সট খালি কিনা (whitespace + nbsp বাদ দিয়ে)
                $txt = preg_replace('/[\s\x{00A0}\x{200B}\x{200C}\x{200D}\x{FEFF}]+/u', '', $el->textContent);
                if ($txt !== '') continue;
                // খালি এলিমেন্ট — সরাই। (a/button/input-ও নেই উপরের কিপ-লিস্টে)
                if ($el->parentNode) { $el->parentNode->removeChild($el); $removed++; }
            }
        } while ($removed > 0 && $pass < 10);

        $innerHTML = '';
        foreach ($root->childNodes as $child) {
            $innerHTML .= $dom->saveHTML($child);
        }
        return ($innerHTML === '') ? $html : $innerHTML;
    }
}

/**
 * Prewarm many Bengali texts in parallel using curl_multi.
 * After this call, bn_to_en() on the same texts hits cache = instant.
 * Total time ~= single slowest HTTP request (instead of N x request_time).
 *
 * @param array $texts  Indexed array of Bengali strings to translate.
 */
if (!function_exists('prewarm_translations_parallel')) {
    function prewarm_translations_parallel($texts) {
        if (empty($texts) || !is_array($texts)) return;
        if (empty($GLOBALS['SITE_LANG']) || $GLOBALS['SITE_LANG'] !== 'en') return;
        if (!function_exists('curl_multi_init')) return;

        // ★ Shared-hosting safety: check time budget — if exceeded, skip entirely
        if (!empty($GLOBALS['__TR_BUDGET_START'])) {
            $elapsed = microtime(true) - $GLOBALS['__TR_BUDGET_START'];
            if ($elapsed > $GLOBALS['__TR_BUDGET_MAX']) return;
        }

        $cacheDir = __DIR__ . '/cache_tr';
        if (!is_dir($cacheDir)) @mkdir($cacheDir, 0775, true);

        // Deduplicate + filter out already-cached texts
        $unique = [];
        foreach ($texts as $t) {
            if ($t === null || $t === '') continue;
            $t = (string)$t;
            if (mb_strlen($t, 'UTF-8') > 4500) continue;
            $key = 'tr_' . hash('sha256', $t);
            $cacheFile = $cacheDir . '/' . $key . '.txt';
            if (file_exists($cacheFile) && (time() - filemtime($cacheFile) < 86400 * 30)) continue;
            if (!isset($unique[$key])) $unique[$key] = $t;
        }

        if (empty($unique)) return;

        // ★ v7.27: skip prewarming entirely while rate-limited (429 marker).
        // Prewarm fires 5+ parallel requests at Google; during a rate-limit
        // ban they all fail AND extend the ban. Wait out the cooldown.
        $__trBlocked = @file_get_contents($cacheDir . '/_429_until');
        if ($__trBlocked !== false && (int)$__trBlocked > time()) return;

        // ★ Wrap entire multi-cURL in try-catch to prevent any fatal error
        try {
            $mh = @curl_multi_init();
            if ($mh === false) return;

            $handles = [];
            $i = 0;
            foreach ($unique as $key => $t) {
                // ★ v7.24: googleapis host — far less likely to be blocked
                // or challenged on shared hosting than translate.google.com
                // (render-time bn_to_en() retries translate.google.com too).
                $url = 'https://translate.googleapis.com/translate_a/single'
                     . '?client=gtx&sl=bn&tl=en&dt=t&q=' . rawurlencode($t);
                $ch = @curl_init();
                if ($ch === false) continue;
                @curl_setopt_array($ch, [
                    CURLOPT_URL             => $url,
                    CURLOPT_RETURNTRANSFER  => true,
                    CURLOPT_SSL_VERIFYPEER  => false,
                    CURLOPT_TIMEOUT         => 4,    // ★ reduced 20s → 4s
                    CURLOPT_CONNECTTIMEOUT  => 3,    // ★ new: connection timeout
                    CURLOPT_FOLLOWLOCATION  => true,
                    CURLOPT_HTTPHEADER      => [
                        'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36',
                        'Accept: application/json, text/plain, */*',
                        'Accept-Language: en-US,en;q=0.5',
                    ],
                ]);
                @curl_multi_add_handle($mh, $ch);
                $handles[$i] = ['key' => $key, 'handle' => $ch, 'text' => $t];
                $i++;
                if ($i >= 5) break;  // ★ reduced 30 → 5 concurrent (shared-host friendly)
            }

            if (empty($handles)) { @curl_multi_close($mh); return; }

            // Execute all requests in parallel with a hard time cap
            $multiStart = microtime(true);
            do {
                $status = @curl_multi_exec($mh, $active);
                if ($active) @curl_multi_select($mh, 1.0);
                // ★ Hard stop after 5 seconds to avoid page timeout
                if ((microtime(true) - $multiStart) > 5.0) break;
            } while ($active && $status === CURLM_OK);

            // Collect results and cache them
            foreach ($handles as $h) {
                $resp = @curl_multi_getcontent($h['handle']);
                $code = @curl_getinfo($h['handle'], CURLINFO_HTTP_CODE);
                @curl_multi_remove_handle($mh, $h['handle']);
                // ★ v7.27: a 429 anywhere in the batch → stop, start cooldown
                if ($code === 429) {
                    @file_put_contents($cacheDir . '/_429_until', time() + 60, LOCK_EX);
                    continue;
                }
                if ($code !== 200 || empty($resp)) continue;
                $data = json_decode($resp, true);
                if (!is_array($data) || !isset($data[0])) continue;
                $translated = '';
                foreach ($data[0] as $pair) {
                    if (is_array($pair) && isset($pair[0]) && is_string($pair[0])) {
                        $translated .= $pair[0];
                    }
                }
                $translated = trim($translated);
                if ($translated === '' || $translated === $h['text']) continue;
                // ★ Apply post-translation corrections before caching
                if (function_exists('tr_fix_en')) $translated = tr_fix_en($translated);
                @file_put_contents($cacheDir . '/' . $h['key'] . '.txt', $translated, LOCK_EX);
            }
            @curl_multi_close($mh);
        } catch (\Exception $e) {
            // Silent fail — page continues with Bengali text fallback
        } catch (\Throwable $e) {
            // Silent fail — page continues with Bengali text fallback
        }
    }
}

/**
 * Walk all news arrays on the page and prewarm their titles/excerpts.
 * Call this BEFORE rendering starts so all bn_to_en() calls during render
 * hit the cache (instant). Skips gracefully if not in English mode.
 */
if (!function_exists('prewarm_all_news_translations')) {
    function prewarm_all_news_translations() {
        if (empty($GLOBALS['SITE_LANG']) || $GLOBALS['SITE_LANG'] !== 'en') return;

        $texts = [];

        $collect = function($rows) use (&$texts) {
            if (empty($rows) || !is_array($rows)) return;
            foreach ($rows as $r) {
                if (!is_array($r)) continue;
                if (!empty($r['title']))   $texts[] = $r['title'];
                if (!empty($r['excerpt'])) $texts[] = $r['excerpt'];
                if (!empty($r['headline'])) $texts[] = $r['headline'];
            }
        };

        // Single news article (current page)
        if (!empty($GLOBALS['singleNews']) && is_array($GLOBALS['singleNews'])) {
            $texts[] = $GLOBALS['singleNews']['title'] ?? '';
            $texts[] = $GLOBALS['singleNews']['excerpt'] ?? '';
            $texts[] = $GLOBALS['singleNews']['headline'] ?? '';
        }

        if (!empty($GLOBALS['displayFeatured'])) $collect($GLOBALS['displayFeatured']);
        if (!empty($GLOBALS['pagedGrid']))      $collect($GLOBALS['pagedGrid']);
        if (!empty($GLOBALS['popularPosts']))   $collect($GLOBALS['popularPosts']);
        if (!empty($GLOBALS['related']))        $collect($GLOBALS['related']);

        if (!empty($GLOBALS['homePanelData']) && is_array($GLOBALS['homePanelData'])) {
            foreach ($GLOBALS['homePanelData'] as $hpName => $hpData) {
                if (!empty($hpData['items'])) $collect($hpData['items']);
            }
        }

        if (!empty($GLOBALS['homeVideos'])) {
            foreach ($GLOBALS['homeVideos'] as $v) {
                if (!empty($v['title'])) $texts[] = $v['title'];
            }
        }
        if (!empty($GLOBALS['videos'])) {
            foreach ($GLOBALS['videos'] as $v) {
                if (!empty($v['title'])) $texts[] = $v['title'];
            }
        }

        // ★ v7.32 FIX: prewarm ALL subcategory names too. en_label() now
        //   falls back to bn_to_en() for names not in its static table, so
        //   those names must already be in the translation cache when the
        //   nav/sidebar render — otherwise each name would be its own
        //   4-second Google call inside the page's 8-second budget.
        if (!empty($GLOBALS['catSubcategories']) && is_array($GLOBALS['catSubcategories'])) {
            foreach ($GLOBALS['catSubcategories'] as $__pwCn => $__pwSubs) {
                if (!is_array($__pwSubs)) continue;
                foreach ($__pwSubs as $__pwSub) {
                    if (!empty($__pwSub['name'])) $texts[] = (string)$__pwSub['name'];
                }
            }
        }
        // Current subcategory page heading name as well
        if (!empty($GLOBALS['currentSubData']) && is_array($GLOBALS['currentSubData'])
            && !empty($GLOBALS['currentSubData']['name'])) {
            $texts[] = (string)$GLOBALS['currentSubData']['name'];
        }

        $texts = array_values(array_unique(array_filter($texts, function($t) {
            return $t !== null && $t !== '';
        })));

        if (!empty($texts)) prewarm_translations_parallel($texts);
    }
}

/**
 * UI translation table for English mode (applied via output buffer at end).
 * ★ Only specific UI phrases/labels — never single words that could
 *   appear in news content. This keeps news titles/excerpts intact.
 */
$EN_TRANSLATIONS = [
    // Top bar
    'ই-পেপার'                => 'e-Paper',
    'লগইন'                  => 'Login',
    'অ্যাডমিন'                => 'Admin',
    // Breaking news
    'ব্রেকিং'                => 'Breaking',
    // Nav menu
    '<i class="fas fa-home"></i> হোম'               => '<i class="fas fa-home"></i> Home',
    '<i class="fas fa-video"></i> ভিডিও'             => '<i class="fas fa-video"></i> Videos',
    '<i class="far fa-newspaper"></i> ই-পেপার'       => '<i class="far fa-newspaper"></i> e-Paper',
    '<i class="fas fa-clock-rotate-left"></i> আর্কাইভ' => '<i class="fas fa-clock-rotate-left"></i> Archive',
    'আরও <i class="fas fa-chevron-down"></i>'        => 'More <i class="fas fa-chevron-down"></i>',
    // Search
    'খবর খুঁজুন...'        => 'Search news...',
    'খবর খুঁজুন'           => 'Search news',
    // Sidebar
    'সাইডবার লুকাও'        => 'Hide Sidebar',
    'বিভাগসমূহ'            => 'Categories',
    'জনপ্রিয় সংবাদ'        => 'Popular News',
    'জনপ্রিয় ট্যাগ'        => 'Popular Tags',
    // Section titles
    'সর্বশেষ সংবাদ'        => 'Latest News',
    'সম্পর্কিত সংবাদ'      => 'Related News',
    'শীর্ষ সংবাদ'          => 'Top Stories',
    'ভিডিও সংবাদ'         => 'Video News',
    'কোনো সংবাদ পাওয়া যায়নি' => 'No news found',
    'হোমে ফিরুন'          => 'Back to Home',
    // Single news meta
    'শেয়ার করুন:'          => 'Share:',
    'ট্যাগ:'                => 'Tags:',
    // Author byline label
    'লেখক'                  => 'Author',
    // Archive dropdown
    'কোনো আর্কাইভ নেই'     => 'No archives available',
    // Misc UI
    'সব দেখুন'             => 'View All',
    // Footer
    'সর্বস্বত্ব সংরক্ষিত।' => 'All rights reserved.',
    'দ্রুত লিংক'           => 'Quick Links',
    'যোগাযোগ'              => 'Contact',
    // TTS panel labels
    'সংবাদ শুনুন'                   => 'Listen to news',
    'বাংলা সংবাদ অ্যাঙ্কর'           => 'Bengali News Anchor',
    'প্রস্তুত। সংবাদ শুনতে ক্লিক করুন।'  => 'Ready. Click to listen to the news.',
    'শুনুন'                          => 'Listen',
    'থামান'                          => 'Stop',
    'প্যানেল হাইড করুন'              => 'Hide panel',
    'টেক্সট দেখান/লুকান'             => 'Show/hide text',
    'টেক্সট দেখান'                  => 'Show text',
    'টেক্সট লুকান'                  => 'Hide text',
    'বন্ধ করুন'                     => 'Close',
    'সংবাদ শুনুন (বাংলা অ্যাঙ্কর)'   => 'Listen to news (Bengali anchor)',
    'বাংলা নারী কণ্ঠ'                => 'Bengali female voice',
    // Time ago strings (from timeAgo function)
    'এইমাত্র'        => 'Just now',
    ' মিনিট আগে'   => ' minutes ago',
    ' ঘণ্টা আগে'   => ' hours ago',
    ' দিন আগে'     => ' days ago',
    ' মাস আগে'     => ' months ago',
    ' বছর আগে'     => ' years ago',
    // Bengali month names (in formatDate)
    'জানুয়ারি'  => 'January', 'ফেব্রুয়ারি' => 'February',
    'মার্চ'     => 'March',    'এপ্রিল'    => 'April',
    'জুন'      => 'June',     'জুলাই'    => 'July',
    'আগস্ট'    => 'August',   'সেপ্টেম্বর' => 'September',
    'অক্টোবর'  => 'October',  'নভেম্বর'   => 'November',
    'ডিসেম্বর' => 'December',
    // Bengali day names (in date display)
    'রবিবার'   => 'Sunday',    'সোমবার'    => 'Monday',
    'মঙ্গলবার' => 'Tuesday',   'বুধবার'    => 'Wednesday',
    'বৃহস্পতিবার' => 'Thursday', 'শুক্রবার'  => 'Friday',
    'শনিবার'   => 'Saturday',
    // ===== ★ v7.24 additions — UI strings that still showed Bengali in EN mode =====
    // Exact long literals only. Bare category names and short ambiguous words
    // (like 'মে', a substring of common words such as 'গ্রামে') are deliberately
    // NOT listed here — they also appear inside news titles and ?cat= URLs,
    // and a naive str_replace would corrupt them. Those are handled by
    // en_label()/language-aware PHP plus the client-side fallback script.
    'পূর্ববর্তী'            => 'Previous',
    'পরেরটা'               => 'Next',
    'সার্চ:'                => 'Search:',
    'aria-label="সার্চ"'    => 'aria-label="Search"',
    'সাব-ক্যাটাগরি'          => 'Sub-category',
    'আর্কাইভ:'              => 'Archive:',
    '<i class="fas fa-eye"></i> দেখান'       => '<i class="fas fa-eye"></i> Show',
    '<i class="fas fa-eye-slash"></i> লুকান' => '<i class="fas fa-eye-slash"></i> Hide',
    'ব্যবহৃত ভয়েস: '        => 'Voice used: ',
    '— অরিজিনাল বাংলা'       => '— Original Bengali',
    'আপনার ডিভাইসে অরিজিনাল বাংলা ভয়েস নেই — Google TTS ব্যবহৃত হচ্ছে' => 'No native Bengali voice on this device — using Google TTS',
    '<i class="fas fa-spinner fa-spin"></i> পড়া হচ্ছে…' => '<i class="fas fa-spinner fa-spin"></i> Reading…',
    'চলতি সংবাদ পড়া হচ্ছে…'  => 'Reading current news…',
    'পড়ার মতো টেক্সট নেই।'   => 'No text available to read.',
    'ট্যাব ব্যাকগ্রাউন্ডে — সাময়িক বিরতি।' => 'Tab in background — temporarily paused.',
    'এই ব্রাউজারে Notification সাপোর্ট নেই।' => 'Notifications are not supported in this browser.',
    'টেস্ট নোটিফিকেশন'       => 'Test notification',
    'নোটিফিকেশন পারমিশন পাওয়া যায়নি:' => 'Notification permission not obtained:',
    'শুভ দুর্গাপুজো'         => 'Happy Durga Puja',
    'শুভ মহাষষ্ঠী'           => 'Shubho Maha Shashthi',
    'শুভ মহাসপ্তমী'          => 'Shubho Maha Saptami',
    'শুভ মহা অষ্টমী'         => 'Shubho Maha Ashtami',
    'শুভ মহানবমী'            => 'Shubho Maha Navami',
    'শুভ বিজয়া দশমী'        => 'Shubho Bijoya Dashami',
    // ===== ★ v7.32 additions — UI strings found still Bengali in EN mode =====
    // Empty-state / placeholder texts (never appear inside news content).
    // NOTE: 'নির্মাণাধীন' bare word is deliberately NOT here — it can occur
    // in news titles ("নির্মাণাধীন সেতু"); only its aria/title phrase variants.
    'কোনো ভিডিও নেই'                      => 'No videos yet',
    'এই মুহূর্তে কোনো ভিডিও উপলব্ধ নেই।'       => 'No videos available at the moment.',
    'এই বিভাগে কোনো সংবাদ নেই।'            => 'No news in this category yet.',
    'অন্য কিছু দিয়ে খুঁজে দেখুন।'           => 'Try searching for something else.',
    'বিজ্ঞাপনের জায়গা'                    => 'Ad space',
    'নির্মাণাধীন — শীঘ্রই আসছে'             => 'Under construction — coming soon',
    'এই ফিচারটি খুব শীঘ্রই আসছে।'           => 'This feature is coming very soon.',
    'আমরা কাজ করে যাচ্ছি — অপেক্ষায় থাকুন!'  => 'We are working on it — stay tuned!',
    'QR কোড — নির্মাণাধীন'                 => 'QR code — under construction',
    '<h3 id="ucTitle">নির্মাণাধীন</h3>'    => '<h3 id="ucTitle">Under construction</h3>',
];

// Start output buffering in English mode so we can apply UI translations
// at the very end. In Bengali mode we output normally (no overhead).
// ★ Shared-hosting safety: suppress warnings/notices that could corrupt
//   the output buffer and cause HTTP 500 on InfinityFree/others.
if ($SITE_LANG === 'en') {
    @ini_set('display_errors', '0');
    @error_reporting(E_ERROR | E_PARSE);
    // Global time budget for ALL translation API calls (max 8 seconds).
    // If exceeded, translations gracefully fall back to original Bengali
    // text instead of causing a page timeout / HTTP 500.
    $GLOBALS['__TR_BUDGET_START'] = microtime(true);
    $GLOBALS['__TR_BUDGET_MAX']   = 8.0;  // seconds
    ob_start();
}

// ====== HD-QUALITY TTS PROXY (Bengali Female Voice) ======
// Quality priority (best -> fallback):
//   1. Azure Neural TTS  -> bn-IN-TanishaaNeural (HD neural female, 24kHz)
//                          [requires AZURE_TTS_KEY in tts_config.php]
//   2. Google TTS gtx    -> cleaner audio path vs tw-ob
//   3. Google TTS tw-ob  -> original fallback
// Audio is cached to disk so repeated Bengali chunks play instantly.
if (isset($_GET['tts_proxy'])) {
    @ini_set('display_errors', '0');
    @error_reporting(0);
    while (ob_get_level() > 0) { @ob_end_clean(); }

    $text = isset($_GET['text']) ? trim($_GET['text']) : '';
    if ($text === '') { http_response_code(400); exit; }
    // FIX: mb_substr for Bengali UTF-8 (no half-character cuts)
    // Google TTS reliably supports up to ~200 chars per request.
    $text = mb_substr($text, 0, 200, 'UTF-8');

    // ===== AUDIO CACHE (24h) -- repeated Bengali chunks play instantly =====
    $cacheDir = __DIR__ . '/cache_tts';
    if (!is_dir($cacheDir)) { @mkdir($cacheDir, 0775, true); }
    $cacheKey = 'bn_' . md5($text);
    $cacheFile = $cacheDir . '/' . $cacheKey . '.mp3';

    if (file_exists($cacheFile) && (time() - filemtime($cacheFile) < 86400)) {
        header('Content-Type: audio/mpeg');
        header('Cache-Control: public, max-age=86400, immutable');
        header('Content-Length: ' . filesize($cacheFile));
        readfile($cacheFile);
        exit;
    }
    // ============================================================

    $audioData = null;

    // ============================================================
    //   TTS API KEYS — edit directly here (no external file needed)
    // ============================================================
    //   Priority order:
    //     1) ElevenLabs "Tuli" (HD Bengali female)  — if ELEVENLABS_API_KEY set
    //     2) Google TTS gtx    (free, no key)        — fallback
    //     3) Google TTS tw-ob (free, no key)         — last-resort fallback
    //
    //   Leave '' to disable ElevenLabs. Google TTS works with zero config.
    // ============================================================

    // ----- ElevenLabs: Tuli (HD Bengali female voice) -----
    //   1. Get API key:  https://elevenlabs.io → Profile → API Keys
    //   2. Find "Tuli":  https://elevenlabs.io/voice-library → search "Tuli"
    //   3. Click on it → copy the voice_id (looks like "21m00Tcm4TlvDq8ikWAM")
    //   4. Paste both values below.
    //
    //   Free tier: 10,000 chars/month. Paid plans from $5/mo (30k chars).
    $ELEVENLABS_API_KEY   = '';                              // ← paste ElevenLabs API key
    $ELEVENLABS_VOICE_ID  = '';                              // ← paste Tuli's voice_id
    $ELEVENLABS_MODEL     = 'eleven_multilingual_v2';        // supports Bengali natively
    $ELEVENLABS_STABILITY = 0.50;                            // 0..1 (lower = more variable)
    $ELEVENLABS_SIMILAR   = 0.75;                            // 0..1 (voice similarity boost)

    // ====== 1. ElevenLabs "Tuli" — HD Bengali female voice ======
    if (!empty($ELEVENLABS_API_KEY) && !empty($ELEVENLABS_VOICE_ID)) {
        $audioData = ttsElevenLabs(
            $text, $ELEVENLABS_API_KEY, $ELEVENLABS_VOICE_ID,
            $ELEVENLABS_MODEL, $ELEVENLABS_STABILITY, $ELEVENLABS_SIMILAR
        );
    }

    // ====== 2. Google TTS via client=gtx (free fallback) ======
    if (empty($audioData)) {
        $audioData = ttsGoogleTranslate($text, 'gtx');
    }

    // ====== 3. Google TTS via client=tw-ob (last-resort fallback) ======
    if (empty($audioData)) {
        $audioData = ttsGoogleTranslate($text, 'tw-ob');
    }

    if (!empty($audioData)) {
        // Save to cache for instant replay (24h)
        @file_put_contents($cacheFile, $audioData, LOCK_EX);
        header('Content-Type: audio/mpeg');
        header('Cache-Control: public, max-age=86400, immutable');
        header('Content-Length: ' . strlen($audioData));
        echo $audioData;
    } else {
        http_response_code(502);
    }
    exit;
}

/**
 * ElevenLabs -- HD Bengali female voice (default: "Tuli" via voice_id).
 * https://elevenlabs.io/docs/api-reference/text-to-speech
 *
 * Request:  POST https://api.elevenlabs.io/v1/text-to-speech/{voice_id}
 *           Header: xi-api-key: <key>
 *           Body JSON: {
 *             "text":          "...",
 *             "model_id":      "eleven_multilingual_v2",   // supports Bengali
 *             "voice_settings": {
 *               "stability":         0.50,
 *               "similarity_boost":  0.75,
 *               "style":             0.00,
 *               "use_speaker_boost": true
 *             }
 *           }
 * Response: audio stream (audio/mpeg) — MP3 bytes returned directly.
 *
 * Voice ID examples (replace with Tuli's actual voice_id from Voice Library):
 *   Rachel       : 21m00Tcm4TlvDq8ikWAM   (default female, conversational)
 *   Tuli         : <find in https://elevenlabs.io/voice-library by searching "Tuli">
 */
function ttsElevenLabs($text, $apiKey, $voiceId,
                       $model = 'eleven_multilingual_v2',
                       $stability = 0.50, $similarity = 0.75) {
    if (empty($apiKey) || empty($voiceId) || empty($text)) return null;

    $url = 'https://api.elevenlabs.io/v1/text-to-speech/' . urlencode($voiceId);

    $payload = [
        'text'      => $text,
        'model_id'  => $model ?: 'eleven_multilingual_v2',
        'voice_settings' => [
            'stability'         => (float)$stability,
            'similarity_boost'  => (float)$similarity,
            'style'             => 0.0,
            'use_speaker_boost' => true,
        ],
    ];

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL             => $url,
        CURLOPT_POST            => true,
        CURLOPT_RETURNTRANSFER  => true,
        CURLOPT_SSL_VERIFYPEER  => false,
        CURLOPT_TIMEOUT         => 15,
        CURLOPT_HTTPHEADER      => [
            'xi-api-key: ' . $apiKey,
            'Content-Type: application/json',
            'Accept: audio/mpeg',          // we want MP3 audio back
            'User-Agent: SangbadSankalanTTS/1.0',
        ],
        CURLOPT_POSTFIELDS      => json_encode($payload, JSON_UNESCAPED_UNICODE),
    ]);
    $data = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $ct   = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
    curl_close($ch);

    // ElevenLabs returns audio/mpeg on success; JSON error object on failure.
    if ($code === 200 && !empty($data) && stripos($ct, 'audio') !== false) {
        return $data;
    }
    return null;
}

/**
 * Google Translate TTS -- Bengali female voice.
 * client=gtx usually returns a cleaner MP3 than tw-ob.
 */
function ttsGoogleTranslate($text, $client = 'gtx') {
    $textLen = mb_strlen($text, 'UTF-8');
    $url = 'https://translate.google.com/translate_tts?ie=UTF-8'
         . '&q=' . rawurlencode($text)
         . '&tl=bn'
         . '&client=' . $client
         . '&total=1'
         . '&idx=0'
         . '&textlen=' . $textLen
         . '&prev=input';

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_TIMEOUT => 6,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTPHEADER => [
            'Referer: https://translate.google.com/',
            'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36',
            'Accept: audio/mpeg, audio/*;q=0.9, */*;q=0.5',
            'Accept-Language: en-US,en;q=0.5',
            'Accept-Encoding: identity',
            'Connection: keep-alive',
        ],
    ]);
    $data = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $ct = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
    curl_close($ch);
    if ($code === 200 && !empty($data) && stripos($ct, 'audio') !== false) {
        return $data;
    }
    return null;
}
// =====================================================================

// রিয়েল-টাইম নিউজ আনার জন্য API
if (isset($_GET['action']) && $_GET['action'] === 'api_latest_news') {
    header('Content-Type: application/json; charset=utf-8');
    try {
        $__ajaxNow = date('Y-m-d H:i:s');
        $stmt = $pdo->prepare("SELECT id, title, slug, image FROM news WHERE status='published' AND created_at <= ? ORDER BY created_at DESC LIMIT 1");
        $stmt->execute([$__ajaxNow]);
        $latest = $stmt->fetch(PDO::FETCH_ASSOC);
        // ★ English mode: translate the title for the TTS/anchor widget
        if ($latest && !empty($GLOBALS['SITE_LANG']) && $GLOBALS['SITE_LANG'] === 'en'
            && function_exists('bn_to_en') && !empty($latest['title'])) {
            $latest['title'] = bn_to_en($latest['title']);
        }
        echo json_encode($latest ?: ["error" => "no_news"]);
    } catch (Exception $e) {
        echo json_encode(["error" => "db_error"]);
    }
    exit;
}

// ====== BACKGROUND AJAX FETCH FOR NSE STOCKS TO SPEED UP PAGE LOAD ======
if (isset($_GET['ajax_nse'])) {
    header('Content-Type: application/json');
    $nseStockList = [
        ['s'=>'RELIANCE.NS','short'=>'RELIANCE'],['s'=>'TCS.NS','short'=>'TCS'],['s'=>'INFY.NS','short'=>'INFY'],
        ['s'=>'HDFCBANK.NS','short'=>'HDFCBANK'],['s'=>'ICICIBANK.NS','short'=>'ICICIBANK'],['s'=>'SBIN.NS','short'=>'SBIN'],
        ['s'=>'KOTAKBANK.NS','short'=>'KOTAKBANK'],['s'=>'AXISBANK.NS','short'=>'AXISBANK'],['s'=>'INDUSINDBK.NS','short'=>'INDUSINDBK'],
        ['s'=>'WIPRO.NS','short'=>'WIPRO'],['s'=>'HCLTECH.NS','short'=>'HCLTECH'],['s'=>'TECHM.NS','short'=>'TECHM'],
        ['s'=>'BHARTIARTL.NS','short'=>'BHARTIARTL'],['s'=>'ITC.NS','short'=>'ITC'],['s'=>'LT.NS','short'=>'LT'],
        ['s'=>'HINDUNILVR.NS','short'=>'HINDUNILVR'],['s'=>'NESTLEIND.NS','short'=>'NESTLEIND'],['s'=>'BRITANNIA.NS','short'=>'BRITANNIA'],
        ['s'=>'TATACONSUM.NS','short'=>'TATACONSUM'],['s'=>'VARUNBEVERAGES.NS','short'=>'VARUNBEV'],['s'=>'BAJFINANCE.NS','short'=>'BAJFINANCE'],
        ['s'=>'BAJAJFINSV.NS','short'=>'BAJAJFINSV'],['s'=>'MARUTI.NS','short'=>'MARUTI'],['s'=>'M&M.NS','short'=>'M&M'],
        ['s'=>'EICHERMOT.NS','short'=>'EICHERMOT'],['s'=>'HEROMOTOCO.NS','short'=>'HEROMOTOCO'],['s'=>'TATAMOTORS.NS','short'=>'TATAMOTORS'],
        ['s'=>'ASHOKLEY.NS','short'=>'ASHOKLEY'],['s'=>'ADANIENT.NS','short'=>'ADANIENT'],['s'=>'ADANIPORTS.NS','short'=>'ADANIPORTS'],
        ['s'=>'SUNPHARMA.NS','short'=>'SUNPHARMA'],['s'=>'DRREDDY.NS','short'=>'DRREDDY'],['s'=>'CIPLA.NS','short'=>'CIPLA'],
        ['s'=>'DIVISLAB.NS','short'=>'DIVISLAB'],['s'=>'APOLLOHOSP.NS','short'=>'APOLLOHOSP'],['s'=>'ASIANPAINT.NS','short'=>'ASIANPAINT'],
        ['s'=>'TITAN.NS','short'=>'TITAN'],['s'=>'TATASTEEL.NS','short'=>'TATASTEEL'],['s'=>'JSWSTEEL.NS','short'=>'JSWSTEEL'],
        ['s'=>'HINDALCO.NS','short'=>'HINDALCO'],['s'=>'VEDL.NS','short'=>'VEDL'],['s'=>'NTPC.NS','short'=>'NTPC'],
        ['s'=>'POWERGRID.NS','short'=>'POWERGRID'],['s'=>'ONGC.NS','short'=>'ONGC'],['s'=>'COALINDIA.NS','short'=>'COALINDIA'],
        ['s'=>'GAIL.NS','short'=>'GAIL'],['s'=>'IOC.NS','short'=>'IOC'],['s'=>'GRASIM.NS','short'=>'GRASIM'],
        ['s'=>'ULTRACEMCO.NS','short'=>'ULTRACEMCO'],['s'=>'SHREECEM.NS','short'=>'SHREECEM'],['s'=>'IRCTC.NS','short'=>'IRCTC'],
        ['s'=>'PIDILITIND.NS','short'=>'PIDILITIND'],['s'=>'DABUR.NS','short'=>'DABUR'],['s'=>'AMBUJACEM.NS','short'=>'AMBUJACEM'],['s'=>'SAIL.NS','short'=>'SAIL']
    ];
    $nseCacheFile = __DIR__ . '/cache_nse_stocks.json';
    $nseData = [];
    
    // Return cached data if fresh (prevents spamming Yahoo API on rapid page loads)
    if (file_exists($nseCacheFile) && (time() - filemtime($nseCacheFile) < 300)) { 
        $nseCached = json_decode(file_get_contents($nseCacheFile), true); 
        if (is_array($nseCached)) {
            echo json_encode(['status' => 'cached', 'data' => $nseCached]);
            exit;
        }
    }

    if (function_exists('curl_init')) {
        foreach ($nseStockList as $st) {
            $ch = curl_init();
            curl_setopt_array($ch, [
                CURLOPT_URL => "https://query1.finance.yahoo.com/v8/finance/chart/".$st['s']."?range=1d&interval=1d",
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 2, 
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_HTTPHEADER => ['User-Agent: Mozilla/5.0'],
                CURLOPT_FOLLOWLOCATION => true
            ]);
            $resp = curl_exec($ch);
            $hc = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            $p=0; $c=0; $cp=0; $ok=false;
            if($resp && $hc===200){
                $j=json_decode($resp,true);
                if(isset($j['chart']['result'][0]['meta'])){
                    $m=$j['chart']['result'][0]['meta'];
                    if(isset($m['regularMarketPrice'])){
                        $p=round($m['regularMarketPrice'],2);
                        $pc2=$m['chartPreviousClose']??$p;
                        $c=round($p-$pc2,2);
                        $cp=$pc2>0?round(($c/$pc2)*100,2):0;
                        $ok=true;
                    }
                }
            }
            $nseData[]=['short'=>$st['short'],'price'=>$p,'change'=>$c,'changePct'=>$cp,'fetched'=>$ok];
        }
        @file_put_contents($nseCacheFile, json_encode($nseData), LOCK_EX);
    } else {
        foreach ($nseStockList as $st) {
            $nseData[] = ['short'=>$st['short'],'price'=>0,'change'=>0,'changePct'=>0,'fetched'=>false];
        }
    }
    echo json_encode(['status' => 'fresh', 'data' => $nseData]);
    exit;
}
// =====================================================

// ====== AJAX ENDPOINT FOR NEW NEWS NOTIFICATION & AUTO FETCH ======
if (isset($_GET['ajax_check_new_news'])) {
    // ★ v6.8 FIX: PHP warning/notice রেসপন্সে ঢুকে গেলে ব্রাউজারের JSON.parse ফেল করে এবং
    // নতুন খবর এলেও নোটিফিকেশন চুপচাপ মিস হয়ে যেত — তাই রেসপন্স সম্পূর্ণ পরিষ্কার করা হচ্ছে।
    @ini_set('display_errors', '0');
    @error_reporting(0);
    while (ob_get_level() > 0) { @ob_end_clean(); }
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, max-age=0');
    $last_id = isset($_GET['last_id']) ? (int)$_GET['last_id'] : 0;
    try {
        $stmt = $pdo->prepare("SELECT n.id, n.title, n.excerpt, n.image, n.created_at, n.views, c.name as category_name, sc.name as subcategory_name 
                               FROM news n 
                               LEFT JOIN categories c ON n.category_id = c.id 
                               LEFT JOIN (SELECT news_id, subcategory_id FROM news_subcategories GROUP BY news_id) nsc ON n.id = nsc.news_id 
                               LEFT JOIN subcategories sc ON nsc.subcategory_id = sc.id 
                               WHERE n.status = 'published' AND n.id > ? AND n.created_at <= ?
                               ORDER BY n.id ASC");
        $__ajaxCheckNow = date('Y-m-d H:i:s');
        $stmt->execute([$last_id, $__ajaxCheckNow]);
        $newNewsList = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (!empty($newNewsList)) {
            $maxId = $last_id;
            $placeholderImg = "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='400' height='250'%3E%3Crect width='400' height='250' fill='%23e8e4de'/%3E%3Ctext x='50%25' y='50%25' dominant-baseline='middle' text-anchor='middle' fill='%23999' font-family='sans-serif' font-size='14'%3E%E0%A6%9B%E0%A6%AC%E0%A6%BF%3C/text%3E%3C/svg%3E";
            
            foreach($newNewsList as &$n) {
                if($n['id'] > $maxId) $maxId = (int)$n['id'];
                $imgUrl = $placeholderImg;
                if (!empty($n['image'])) {
                    $img = trim($n['image']);
                    if ($img !== '' && $img !== '0') {
                        if (preg_match('#^https?://#i', $img) || strpos($img, '//') === 0) {
                            $imgUrl = $img;
                        } else {
                            while (strpos($img, 'uploads/uploads/') === 0) { $img = substr($img, 8); }
                            $imgUrl = (strpos($img, '/') === 0 ? '' : 'uploads/') . $img;
                        }
                    }
                }
                $n['image_url'] = $imgUrl;
                // ★ English mode: translate title + excerpt for the popup notification
                if (!empty($GLOBALS['SITE_LANG']) && $GLOBALS['SITE_LANG'] === 'en'
                    && function_exists('bn_to_en')) {
                    if (!empty($n['title']))   $n['title']   = bn_to_en($n['title']);
                    if (!empty($n['excerpt'])) $n['excerpt'] = bn_to_en($n['excerpt']);
                }
            }
            echo json_encode(['status' => 'new', 'last_id' => $maxId, 'items' => $newNewsList]);
        } else {
            echo json_encode(['status' => 'no_new']);
        }
    } catch (Exception $e) {
        echo json_encode(['status' => 'error']);
    }
    exit;
}
// =====================================================

try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS password_reset_requests (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(255) NOT NULL,
        status ENUM('pending','approved','rejected') DEFAULT 'pending',
        new_password VARCHAR(255) DEFAULT NULL,
        requested_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        approved_at TIMESTAMP NULL DEFAULT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
} catch (PDOException $e) {}

if (!function_exists('loadSettings')) {
    function loadSettings($pdo, $keys) {
        $v = [];
        try {
            $in = implode(",", array_fill(0, count($keys), "?"));
            $st = $pdo->prepare("SELECT setting_key, setting_value FROM site_settings WHERE setting_key IN ($in)");
            $st->execute($keys);
            $rows = $st->fetchAll(PDO::FETCH_KEY_PAIR);
            foreach ($keys as $k) { $v[$k] = $rows[$k] ?? ""; }
        } catch (Exception $e) { foreach ($keys as $k) { $v[$k] = ""; } }
        return $v;
    }
}

// ★ FIX v7.34 — ARCHIVE LOCATION SWITCHES (admin_dashboard.php → Home Page Panels):
//   admin panel-এর "Home Page Panels" সেকশনে এখন আর্কাইভের ৩টা SEPARATE সুইচ আছে:
//     ১) archive_nav_bar    → নেভিগেশন বারের "আর্কাইভ" মেনু
//     ২) archive_home_page  → হোম পেজে আর্কাইভ ক্যাটাগরি প্যানেল
//     ৩) archive_sidebar   → বাম সাইডবারের "বিভাগসমূহ" লিস্টে আর্কাইভ ক্যাটাগরি
//   (ফুটারের বিভাগসমূহ-ও সাইডবার সুইচ মেনে চলে — দুটোই ক্যাটাগরি লিস্ট।)
//   site_settings-এ '1'/'0' সেভ হয়। key না থাকলে ডিফল্ট: nav=ON, home=OFF, sidebar=ON
//   (হোম প্যানেলে আর্কাইভ এর আগেও চাওয়া হয়নি — তাই ডিফল্ট OFF)।
if (!function_exists('archive_location_flags')) {
    function archive_location_flags($pdo) {
        $flags = ['nav_bar' => true, 'home_page' => false, 'sidebar' => true]; // ডিফল্ট
        try {
            $vals = loadSettings($pdo, ['archive_nav_bar', 'archive_home_page', 'archive_sidebar']);
        } catch (Exception $e) {
            return $flags; // টেবিল/query-তে সমস্যা → ডিফল্ট
        }
        if (is_array($vals)) {
            if (($vals['archive_nav_bar'] ?? '') !== '')    { $flags['nav_bar']   = ($vals['archive_nav_bar'] === '1'); }
            if (($vals['archive_home_page'] ?? '') !== '')  { $flags['home_page'] = ($vals['archive_home_page'] === '1'); }
            if (($vals['archive_sidebar'] ?? '') !== '')    { $flags['sidebar']   = ($vals['archive_sidebar'] === '1'); }
        }
        return $flags;
    }
}

if (!function_exists('formatDateI18n')) {
    function formatDateI18n($dateStr) {
        $bn = ['০','১','২','৩','৪','৫','৬','৭','৮','৯'];
        $en = ['0','1','2','3','4','5','6','7','8','9'];
        $bn_months = ['জানুয়ারি','ফেব্রুয়ারি','মার্চ','এপ্রিল','মে','জুন','জুলাই','আগস্ট','সেপ্টেম্বর','অক্টোবর','নভেম্বর','ডিসেম্বর'];
        $en_months = ['January','February','March','April','May','June','July','August','September','October','November','December'];
        try {
            $d = new DateTime($dateStr);
            // v7.18: English mode shows English month + English numerals
            if (!empty($GLOBALS['SITE_LANG']) && $GLOBALS['SITE_LANG'] === 'en') {
                return $en_months[(int)$d->format('m') - 1] . ' ' . $d->format('d') . ', ' . $d->format('Y');
            }
            $out = $d->format('d') . ' ' . $bn_months[(int)$d->format('m') - 1] . ' ' . $d->format('Y');
            return str_replace($en, $bn, $out);
        } catch (Exception $e) { return htmlspecialchars($dateStr); }
    }
}

if (!function_exists('timeAgoI18n')) {
    function timeAgoI18n($dateStr) {
        $bn = ['০','১','২','৩','৪','৫','৬','৭','৮','৯'];
        $en = ['0','1','2','3','4','5','6','7','8','9'];
        $now = time();
        try { $d = new DateTime($dateStr); $ts = $d->getTimestamp(); } catch (Exception $e) { return ''; }
        $diff = $now - $ts;
        // v7.18: English mode shows English text + English numerals
        if (!empty($GLOBALS['SITE_LANG']) && $GLOBALS['SITE_LANG'] === 'en') {
            if ($diff < 60) return 'just now';
            if ($diff < 3600) { $m = (int)($diff / 60); return $m . ' minute' . ($m > 1 ? 's' : '') . ' ago'; }
            if ($diff < 86400) { $h = (int)($diff / 3600); return $h . ' hour' . ($h > 1 ? 's' : '') . ' ago'; }
            if ($diff < 2592000) { $d2 = (int)($diff / 86400); return $d2 . ' day' . ($d2 > 1 ? 's' : '') . ' ago'; }
            if ($diff < 31536000) { $mo = (int)($diff / 2592000); return $mo . ' month' . ($mo > 1 ? 's' : '') . ' ago'; }
            $y = (int)($diff / 31536000); return $y . ' year' . ($y > 1 ? 's' : '') . ' ago';
        }
        // Bengali mode (default)
        if ($diff < 60) return 'এইমাত্র';
        if ($diff < 3600) { $m = (int)($diff / 60); return str_replace($en, $bn, $m) . ' মিনিট আগে'; }
        if ($diff < 86400) { $h = (int)($diff / 3600); return str_replace($en, $bn, $h) . ' ঘণ্টা আগে'; }
        if ($diff < 2592000) { $d2 = (int)($diff / 86400); return str_replace($en, $bn, $d2) . ' দিন আগে'; }
        if ($diff < 31536000) { $mo = (int)($diff / 2592000); return str_replace($en, $bn, $mo) . ' মাস আগে'; }
        $y = (int)($diff / 31536000); return str_replace($en, $bn, $y) . ' বছর আগে';
    }
}

// v7.18: Wrapper functions that always use our i18n versions (override config.php if needed)
if (!function_exists('timeAgo')) {
    function timeAgo($dateStr) { return timeAgoI18n($dateStr); }
}
if (!function_exists('formatDate')) {
    function formatDate($dateStr) { return formatDateI18n($dateStr); }
}

if (!function_exists('newsImage')) {
    function newsImage($img, $placeholder) {
        if (empty($img)) return $placeholder;
        $img = trim($img);
        if ($img === '' || $img === '0') return $placeholder;
        if (preg_match('#^https?://#i', $img)) return $img;
        if (strpos($img, '//') === 0) return $img;
        if (strpos($img, 'uploads/') === 0) {
            while (strpos($img, 'uploads/uploads/') === 0) { $img = substr($img, 8); }
        } elseif (strpos($img, '/') !== 0) {
            $img = 'uploads/' . $img;
        }
        // ★ Auto cache-buster (?v=file mtime): the admin panel moves the watermark by re-stamping
        //   the image file in place. Without this, the browser kept showing the OLD cached copy
        //   (old watermark position) until a manual Ctrl+F5. The URL now changes the moment the
        //   file is re-stamped, so the new watermark appears on index.php instantly — for everyone.
        $m = @filemtime(__DIR__ . '/' . ltrim($img, '/'));
        if ($m) return $img . '?v=' . $m;
        return $img;
    }
}

if (!function_exists('videoEmbedUrl')) {
    function videoEmbedUrl($url) {
        if (empty($url)) return '';
        if (preg_match('#(?:youtube\.com/watch\?v=|youtu\.be/|youtube\.com/embed/)([a-zA-Z0-9_-]{11})#', $url, $m)) {
            return 'https://www.youtube.com/embed/' . $m[1] . '?rel=0&modestbranding=1';
        }
        if (preg_match('#vimeo\.com/(\d+)#', $url, $m)) {
            return 'https://player.vimeo.com/video/' . $m[1];
        }
        if (preg_match('#https?://(?:www\.)?(?:twitter|x)\.com/(?:[^/]+/status|i/web/status)/([0-9]+)#i', $url, $m)) {
            return 'https://platform.twitter.com/embed/Tweet.html?id=' . $m[1];
        }
        if (strpos($url, 'youtube.com/embed/') !== false || strpos($url, 'player.vimeo.com') !== false || strpos($url, 'platform.twitter.com') !== false) return $url;
        return $url;
    }
}

if (!function_exists('videoThumbUrl')) {
    function videoThumbUrl($url) {
        if (preg_match('#(?:youtube\.com/watch\?v=|youtu\.be/|youtube\.com/embed/)([a-zA-Z0-9_-]{11})#', $url, $m)) {
            return 'https://img.youtube.com/vi/' . $m[1] . '/mqdefault.jpg';
        }
        return '';
    }
}

if (!function_exists('extractVideoEmbedUrl')) {
    function extractVideoEmbedUrl($rawCode) {
        if (empty($rawCode)) return '';
        $url = '';
        if (preg_match('/src=[\"\']?([^\"\'>\s]+)[\"\']?/i', $rawCode, $match)) {
            $url = $match[1];
        } else {
            $url = trim($rawCode);
        }
        if (preg_match('#(?:youtube\.com/watch\?v=|youtu\.be/|youtube\.com/embed/|youtube-nocookie\.com/embed/)([a-zA-Z0-9_-]{11})#', $url, $m)) {
            $url = 'https://www.youtube.com/embed/' . $m[1];
        }
        if (preg_match('#vimeo\.com/(\d+)#', $url, $m)) {
            $url = 'https://player.vimeo.com/video/' . $m[1];
        }
        if (preg_match('#https?://(?:www\.)?(?:twitter|x)\.com/(?:[^/]+/status|i/web/status)/([0-9]+)#i', $url, $m)) {
            $url = 'https://platform.twitter.com/embed/Tweet.html?id=' . $m[1];
        }
        if (strpos($url, 'http://') !== 0 && strpos($url, 'https://') !== 0) {
            if (strpos($url, '//') === 0) { $url = 'https:' . $url; } else { $url = 'https://' . $url; }
        }
        if (strpos($url, 'youtube.com/embed/') !== false || strpos($url, 'player.vimeo.com/video/') !== false || strpos($url, 'platform.twitter.com/embed/') !== false) {
            if (strpos($url, 'autoplay=1') === false) {
                $url .= (strpos($url, '?') !== false ? '&' : '?') . 'autoplay=1&rel=0';
            }
        }
        return $url;
    }
}

if (!function_exists('getActiveAds')) {
    function getActiveAds($pdo, $position) {
        try {
            $stmt = $pdo->prepare("SELECT * FROM advertisements WHERE position = ? AND is_active = 1 AND (start_date IS NULL OR start_date <= CURDATE()) AND (end_date IS NULL OR end_date >= CURDATE()) ORDER BY sort_order ASC, id DESC");
            $stmt->execute([$position]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) { return []; }
    }
}

if (!function_exists('renderAd')) {
    function renderAd($ad) {
        if (!$ad) return '';
        $html = '<div class="ad-wrapper" style="margin:15px auto;text-align:center;max-width:100%;overflow:hidden;">';
        $html .= '<div class="ad-label">- Sponsored -</div>';
        if ($ad['ad_type'] === 'image' && !empty($ad['image'])) {
            $link = !empty($ad['link_url']) ? $ad['link_url'] : '#';
            $html .= '<a href="' . htmlspecialchars($link) . '" target="_blank" rel="nofollow sponsored">';
            $html .= '<img src="' . htmlspecialchars($ad['image']) . '" alt="' . htmlspecialchars($ad['title']) . '" style="max-width:100%;height:auto;border-radius:8px;" loading="lazy" decoding="async">';
            $html .= '</a>';
        } elseif ($ad['ad_type'] === 'code' && !empty($ad['ad_code'])) {
            $html .= $ad['ad_code'];
        }
        $html .= '</div>';
        return $html;
    }
}

if (!function_exists('renderAdsByPos')) {
    function renderAdsByPos($pdo, $position) {
        $ads = getActiveAds($pdo, $position);
        $out = '';
        foreach ($ads as $ad) { $out .= renderAd($ad); }
        return $out;
    }
}

 $page = $_GET['page'] ?? 'home';

if (isset($_GET['action']) && $_GET['action'] === 'logout') { session_unset(); session_destroy(); header('Location: ?page=home'); exit; }

if ($page === 'admin_login') {
    require_once __DIR__ . '/admin_login.php';
    exit;
}

 $otherAdminPages = ['admin_dashboard','admin_add','admin_edit','admin_manage','admin_breaking','admin_categories','admin_cat_edit','admin_password','admin_epaper'];
if (in_array($page, $otherAdminPages)) {
    if (!isset($_SESSION['user_id'])) { header('Location: ?page=admin_login'); exit; }
    $filePath = __DIR__ . '/' . $page . '.php';
    if (file_exists($filePath)) { require_once $filePath; exit; }
    header('Location: ?page=admin_dashboard'); exit;
}

try { $pdo->exec("DELETE t1 FROM categories t1 INNER JOIN categories t2 WHERE t1.name = t2.name AND t1.id > t2.id"); } catch(PDOException $e) {}

// ★ v7.28 FIX: hidden-character/normalization-নিরপেক্ষ category-name key —
//   দুটো নাম "দেখতে একই" কিনা তা এই key দিয়ে মাপা হয়। নিচের সব dedupe
//   (DB merge + display list + render guard) এটিই ব্যবহার করে।
if (!function_exists('cat_norm_key')) {
    function cat_norm_key($name) {
        $s = (string)$name;
        // zero-width / invisible অক্ষর সরাও (ZWNJ, ZWJ, ZWSP, BOM ইত্যাদি)
        $s = str_replace(["\u{200B}", "\u{200C}", "\u{200D}", "\u{2060}", "\u{FEFF}", "\u{00AD}"], '', $s);
        // NBSP (U+00A0) সহ সব ধরনের space → একটা ASCII space, তারপর trim
        $s = preg_replace('/[\s\x{00A0}\x{2000}-\x{200A}\x{202F}\x{205F}\x{3000}]+/u', ' ', $s);
        $s = trim($s);
        // intl extension থাকলে NFC normalization — য়/ড়/ঢ়-এর ভিন্ন Unicode
        // sequence (যেমন U+09AF U+09BC বনাম precomposed) এক হয়ে যায়
        if (class_exists('Normalizer')) {
            $n = @Normalizer::normalize($s, Normalizer::FORM_C);
            if (is_string($n) && $n !== '') $s = $n;
        }
        return mb_strtolower($s, 'UTF-8');
    }
}

 $defaultCategories = ['প্রধান খবর','জাতীয়','রাজনীতি','আন্তর্জাতিক','অর্থনীতি','খেলাধুলা','বিনোদন','শিক্ষা','প্রযুক্তি','স্বাস্থ্য','বিশেষ সংবাদ','লাইফস্টাইল','ধর্ম','সংস্কৃতি','মতামত','ক্রাইম','কৃষি','ভ্রমণ','চাকরি','আর্কাইভ'];
 $existingCats = $pdo->query("SELECT name FROM categories GROUP BY name ORDER BY MIN(id) ASC")->fetchAll(PDO::FETCH_COLUMN);
 $existingCatKeys = array_map('cat_norm_key', $existingCats); // ★ v7.28: hidden-char variant থাকলেও নতুন duplicate insert হবে না
foreach ($defaultCategories as $cat) {
    if (!in_array(cat_norm_key($cat), $existingCatKeys, true)) {
        $catSlug = generateSlug($cat); if (empty($catSlug)) $catSlug = 'cat-' . time() . '-' . rand(100, 9999);
        $checkCatSlug = $pdo->prepare("SELECT id FROM categories WHERE slug = ?"); $checkCatSlug->execute([$catSlug]);
        $slugBase = $catSlug; $slugCounter = 1;
        while ($checkCatSlug->fetch()) { $catSlug = $slugBase . '-' . $slugCounter; $slugCounter++; $checkCatSlug->execute([$catSlug]); }
        $pdo->prepare("INSERT INTO categories (name, slug) VALUES (?, ?)")->execute([$cat, $catSlug]);
    }
}
try { $pdo->exec("ALTER TABLE news ADD COLUMN tags VARCHAR(500) DEFAULT '' AFTER image"); } catch(PDOException $e) {}

 $pdo->exec("CREATE TABLE IF NOT EXISTS subcategories (id INT AUTO_INCREMENT PRIMARY KEY,category_id INT NOT NULL,name VARCHAR(255) NOT NULL,slug VARCHAR(255) NOT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,INDEX idx_category (category_id),INDEX idx_slug (slug)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
 $pdo->exec("CREATE TABLE IF NOT EXISTS news_subcategories (news_id INT NOT NULL,subcategory_id INT NOT NULL,PRIMARY KEY (news_id, subcategory_id),INDEX idx_sub (subcategory_id),INDEX idx_news (news_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
// ============================================================
//   ★ v7.31 MULTI-CATEGORY SUPPORT — news_categories junction table
//   Add News-এ একটি সংবাদে একাধিক category/subcategory select করা
//   যায় — admin সেগুলো news_categories / news_subcategories টেবিলে
//   রাখে (news.category_id শুধু প্রথম/primary ক্যাটাগরিটি রাখে)।
//   এখন থেকে frontend-এর query-গুলো এই junction টেবিলও দেখবে, তাই
//   multi-select করা সংবাদ তার প্রতিটি ক্যাটাগরি/সাব-ক্যাটাগরির
//   পেজে দেখাবে। টেবিলটি না থাকলে এখানেই তৈরি হবে এবং দিনে একবার
//   primary category থেকে backfill হবে — যাতে পুরোনো সংবাদও ঠিক থাকে।
// ============================================================
$GLOBALS['__newsCategoriesReady'] = false;
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS news_categories (news_id INT NOT NULL, category_id INT NOT NULL, PRIMARY KEY (news_id, category_id), INDEX idx_nc_cat (category_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $__ncExists = $pdo->query("SHOW TABLES LIKE 'news_categories'")->fetch();
    if (!empty($__ncExists)) {
        $GLOBALS['__newsCategoriesReady'] = true;
        // দিনে একবার backfill: news.category_id থেকে junction row না থাকলে যোগ হবে
        $__ncFlag = __DIR__ . '/cache_tr/.nc_sync_' . date('Ymd');
        if (!file_exists($__ncFlag)) {
            try { $pdo->exec("ALTER TABLE news_categories ADD INDEX idx_nc_cat (category_id)"); } catch (Exception $e2) {}
            $pdo->exec("INSERT IGNORE INTO news_categories (news_id, category_id) SELECT id, category_id FROM news WHERE category_id IS NOT NULL AND category_id > 0");
            if (!is_dir(dirname($__ncFlag))) @mkdir(dirname($__ncFlag), 0775, true);
            @file_put_contents($__ncFlag, '1');
        }
    }
} catch (Exception $e) {}

// ============================================================
//   ★ v7.28 DUPLICATE-CATEGORY MERGE — dropdown-এ "একই ক্যাটাগরি বারবার"
//   সমস্যার ROOT-CAUSE fix। categories টেবিলে এমন duplicate row থাকতে পারে
//   যার নাম দেখতে হুবহু একই কিন্তু bytes আলাদা (লুকানো NBSP/ZWNJ/ZWJ/
//   zero-width অক্ষর, বা আলাদা Unicode normalization)। উপরের SQL dedup ও
//   GROUP BY name byte-ভিন্ন নাম ধরতে পারে না — ফলে নেভ "আরও" প্যানেল,
//   সাইডবার "বিভাগসমূহ" লিস্ট ও ফুটারে একই ক্যাটাগরি দুবার দেখাত।
//   এখানে একই visible নামের rows merge হয়: সবচেয়ে ছোট id-টা থাকে,
//   news ও subcategories সেই id-তে re-point হয়, বাকিগুলো delete হয়।
//   প্রতি page load-এ চলে — ভবিষ্যতে admin থেকে duplicate তৈরি হলেও
//   পরের লোডেই auto-merge হয়ে যাবে।
// ============================================================
$__canonicalCatMap = [];
try {
    $__allCatRows = $pdo->query("SELECT id, name FROM categories ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
    $__catGroupIds = [];
    foreach ($__allCatRows as $__catRow) {
        $__ckey = cat_norm_key($__catRow['name']);
        if ($__ckey === '') continue;
        if (!isset($__canonicalCatMap[$__ckey])) $__canonicalCatMap[$__ckey] = ['id' => (int)$__catRow['id'], 'name' => $__catRow['name']]; // lowest id = canonical
        $__catGroupIds[$__ckey][] = (int)$__catRow['id'];
    }
    foreach ($__catGroupIds as $__ids) {
        if (count($__ids) < 2) continue;
        $__keepId = $__ids[0];
        $__dupIds = array_slice($__ids, 1);
        $__inIds = implode(',', $__dupIds);
        try { $pdo->exec("UPDATE news SET category_id = {$__keepId} WHERE category_id IN ({$__inIds})"); } catch (Exception $e) {}
        try { $pdo->exec("UPDATE subcategories SET category_id = {$__keepId} WHERE category_id IN ({$__inIds})"); } catch (Exception $e) {}
        try { $pdo->exec("DELETE FROM categories WHERE id IN ({$__inIds})"); } catch (Exception $e) {}
    }
    // ২০টা বিল্ট-ইন ক্যাটাগরির spelling-ও exact নামে align করা হয়
    // (যেমন 'আর্কাইভ␣' → 'আর্কাইভ') — যাতে en_label(), আইকন ও
    // আর্কাইভ-গার্ড ঠিকমতো কাজ করে।
    foreach ($defaultCategories as $__defCat) {
        $__defKey = cat_norm_key($__defCat);
        if ($__defKey === '' || !isset($__canonicalCatMap[$__defKey])) continue;
        if ($__canonicalCatMap[$__defKey]['name'] !== $__defCat) {
            try {
                $pdo->prepare("UPDATE categories SET name = ? WHERE id = ?")->execute([$__defCat, $__canonicalCatMap[$__defKey]['id']]);
                $__canonicalCatMap[$__defKey]['name'] = $__defCat;
            } catch (Exception $e) {}
        }
    }
} catch (Exception $e) {}

// ★ v7.28 (part 2): subcategories-এর duplicate row merge — একই ক্যাটাগরির
//   নিচে একই visible নামের সাব-ক্যাটাগরি দুবার থাকলে sub-dropdown-এ দুবার
//   দেখাত। নিচ id-টা থাকে, news_subcategories লিংক re-point হয়
//   (UPDATE IGNORE duplicate PK স্কিপ করে), তারপর বাকি লিংক/row মুছে যায়।
try {
    $__allSubRows = $pdo->query("SELECT id, category_id, name FROM subcategories ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
    if (count($__allSubRows) > 1) {
        $__subGroupIds = [];
        foreach ($__allSubRows as $__srow) {
            $__skey = (int)$__srow['category_id'] . '|' . cat_norm_key($__srow['name']);
            $__subGroupIds[$__skey][] = (int)$__srow['id'];
        }
        foreach ($__subGroupIds as $__ids) {
            if (count($__ids) < 2) continue;
            $__keepId = $__ids[0];
            $__dupIds = array_slice($__ids, 1);
            $__inIds = implode(',', $__dupIds);
            try { $pdo->exec("UPDATE IGNORE news_subcategories SET subcategory_id = {$__keepId} WHERE subcategory_id IN ({$__inIds})"); } catch (Exception $e) {}
            try { $pdo->exec("DELETE FROM news_subcategories WHERE subcategory_id IN ({$__inIds})"); } catch (Exception $e) {}
            try { $pdo->exec("DELETE FROM subcategories WHERE id IN ({$__inIds})"); } catch (Exception $e) {}
        }
    }
} catch (Exception $e) {}

// ====== AUTO-MOVE OLD NEWS TO ARCHIVE CATEGORY ======
// ★ FIX (v7.20): Auto-archive DISABLED on page load.
//   আগে প্রতি page load-এ এই query চলতো যার ফলে ৫০ দিনের পুরোনা news
//   তার আসল category থেকে সরে "আর্কাইভ" category-তে চলে যেত।
//   ফলে admin-এ আপলোড করা news হঠাৎ frontend-এ দেখা যাচ্ছিল না।
//   এখন archive-এ যাওয়া শুধু display filter হিসাবে কাজ করবে,
//   category_id পরিবর্তন হবে না।
$__phpNow = date('Y-m-d H:i:s');                    // current IST time
$__php30DaysAgo = date('Y-m-d H:i:s', strtotime('-30 days'));  // 30 days ago IST
// =====================================================

 $currentCat = $_GET['cat'] ?? '';

// ★ Unread news count per category — cookie-based tracking
//   (like the mobile app screenshot user shared: red badge per category
//    showing how many news items were added since the visitor last opened
//    that category page). When visitor opens a category, the cookie
//    timestamp is updated, so the badge for that category resets to 0.
$catVisits = [];
if (isset($_COOKIE['cat_visits'])) {
    $catVisits = @json_decode($_COOKIE['cat_visits'], true) ?: [];
}
// Update visit timestamp for the category the visitor is currently opening.
// (Must run BEFORE the unread count is computed — but the count reads the
//  OLD cookie value first, so even on a category page the badge shows the
//  correct count of newly-arrived news before the cookie is refreshed.)
if ($currentCat !== '') {
    $catVisits[$currentCat] = date('Y-m-d H:i:s');
    @setcookie('cat_visits', json_encode($catVisits, JSON_UNESCAPED_UNICODE), time() + 86400 * 365, '/');
}
// ★ v7.28 FIX: ?cat= -এ পুরোনো variant নাম (লুকানো স্পেস/অক্ষর সহ) এলে
//   canonical category নামে ম্যাপ হবে — নাহলে সেই URL-এ "কোনো সংবাদ পাওয়া যায়নি" দেখাত।
if ($currentCat !== '' && !empty($__canonicalCatMap)) {
    $__reqCatKey = cat_norm_key($currentCat);
    if ($__reqCatKey !== '' && isset($__canonicalCatMap[$__reqCatKey])) {
        $currentCat = $__canonicalCatMap[$__reqCatKey]['name'];
    }
}
// ★ FIX v7.34 — ARCHIVE LOCATION SWITCHES: admin_dashboard.php-এর "Home Page
//   Panels" সেকশনের ৩টা আলাদা সুইচ থেকে আর্কাইভ কোথায় দেখাবে তা ঠিক হয়:
//   $ARCHIVE_NAV_BAR (নেভ বার মেনু) / $ARCHIVE_HOME_PAGE (হোম প্যানেল) /
//   $ARCHIVE_SIDEBAR (বাম সাইডবার + ফুটারের ক্যাটাগরি লিস্ট)।
//   ★ আর্কাইভ পেজ (?y=&m= মাস-ভিউ / ?cat=আর্কাইভ) তখনই খোলা থাকে যখন অন্তত
//   একটা লোকেশন সুইচ ON — সবগুলো OFF হলে সেগুলোও হোম ভিউ হয়ে যায়।
 $__archiveLocs = archive_location_flags($pdo);
 $ARCHIVE_NAV_BAR   = $__archiveLocs['nav_bar'];
 $ARCHIVE_HOME_PAGE = $__archiveLocs['home_page'];
 $ARCHIVE_SIDEBAR   = $__archiveLocs['sidebar'];
 $ARCHIVE_ANY = ($ARCHIVE_NAV_BAR || $ARCHIVE_HOME_PAGE || $ARCHIVE_SIDEBAR);
// ★ v7.36 — ভিডিও সংবাদ লোকেশন সুইচ (admin → Home Page Panels):
//   videos_nav_bar → nav-এর "ভিডিও" মেনু / videos_home_page → হোমের ভিডিও সেকশন
//   (home_cat_panels-এর 'videos_section' দিয়েই চলে — নিচে $showHomeVideos) /
//   videos_sidebar → বাম সাইডবার (এখন সাইডবারে ভিডিও ব্লক নেই — ভবিষ্যতে ব্লক এলে এই ফ্ল্যাগ মানবে)।
//   key না থাকলে ডিফল্ট ON।
 $VIDEOS_NAV_BAR = true; $VIDEOS_SIDEBAR = true;
try {
    $__vidLoc = loadSettings($pdo, ['videos_nav_bar', 'videos_sidebar']);
    if (is_array($__vidLoc)) {
        if (($__vidLoc['videos_nav_bar'] ?? '') !== '') $VIDEOS_NAV_BAR = ($__vidLoc['videos_nav_bar'] === '1');
        if (($__vidLoc['videos_sidebar'] ?? '') !== '') $VIDEOS_SIDEBAR = ($__vidLoc['videos_sidebar'] === '1');
    }
} catch (Exception $e) {}

 $searchQuery = trim($_GET['q'] ?? '');
 $currentSub = isset($_GET['sub']) ? (int)$_GET['sub'] : 0;
// ★ v7.34: সব লোকেশন সুইচ OFF হলে ?y=&m= প্যারামিটার বাতিল — সাধারণ হোম ভিউ দেখাবে
 $archYear = ($ARCHIVE_ANY && isset($_GET['y'])) ? (int)$_GET['y'] : 0;
 $archMonth = ($ARCHIVE_ANY && isset($_GET['m'])) ? (int)$_GET['m'] : 0;
// ★ v7.34: সব লোকেশন সুইচ OFF হলে ?cat=আর্কাইভ URL-টাও হোম ভিউ হিসাবে দেখাবে (variant নাম ধরতে cat_norm_key)
if (!$ARCHIVE_ANY && cat_norm_key($currentCat) === cat_norm_key('আর্কাইভ')) { $currentCat = ''; }
// ★ v7.26 FIX: চলতি মাস (বা ভবিষ্যতের মাস) কখনো আর্কাইভে দেখাবে না — মাস শেষ হওয়ার পরই কেবল
//   সেই মাসের খবর আর্কাইভ ভিউতে যাবে। ?y=&m= দিয়ে চলতি/ভবিষ্যতের মাস চাওয়া হলে প্যারামিটার
//   বাতিল হবে এবং সাধারণ ভিউ দেখাবে। (নভেম্বর শেষ না হওয়া পর্যন্ত ?y=2026&m=11 আর্কাইভ নয়)
//   ★ গুরুত্বপূর্ণ: এই গার্ড অবশ্যই $is_archive_view হিসাব হওয়ার আগে চলবে — নাহলে রিসেটের
//   পরেও $pastLimit খালি থেকে সব খবর হোমে দেখা যেত।
$__arcCurY = (int)date('Y');
$__arcCurM = (int)date('n');
if ($archYear > 0) {
    $__arcValid = ($archYear < $__arcCurY) || ($archYear === $__arcCurY && $archMonth > 0 && $archMonth < $__arcCurM);
    if (!$__arcValid) { $archYear = 0; $archMonth = 0; }
}

 $currentSubData = null;
if ($currentSub) {
    $subStmt = $pdo->prepare("SELECT s.*, c.name as category_name FROM subcategories s JOIN categories c ON s.category_id = c.id WHERE s.id = ?");
    $subStmt->execute([$currentSub]); $currentSubData = $subStmt->fetch();
    if ($currentSubData) { $currentCat = $currentSubData['category_name']; } else { $currentSub = 0; }
}

// Date Limit Logic ★ v6.7: প্রতিটি খবর ৩০ দিন valid — ৩০ দিনের বেশি পুরোনো হলে সেটি শুধুমাত্র
// আর্কাইভে (আর্কাইভ ক্যাটাগরি + আর্কাইভ মাস-ভিউ) দেখাবে। আর্কাইভে ৩০ দিনের কম পুরোনো কোনো খবর
// কখনোই দেখাবে না — অ্যাডমিন ভুলে নতুন খবর আর্কাইভ ক্যাটাগরিতে দিলেও না (30 days na hole আর্কাইভ e jabe na)。
// NEVER show future-dated news.
 $show_all_news = isset($_COOKIE['show_all_news']) && $_COOKIE['show_all_news'] === 'yes';
 $is_archive_cat = (cat_norm_key($currentCat) === cat_norm_key('আর্কাইভ')); // ★ v7.32: variant নামও ধরতে cat_norm_key (আগে exact match ছিল)
 $is_archive_view = $is_archive_cat || ($archYear > 0); // ?y=&m= মাস-ভিউগুলোও আর্কাইভের অংশ
// ★ $__phpNow and $__php30DaysAgo already defined above (before auto-archive block)
// Using PHP-computed timestamps (IST) instead of MySQL NOW() to avoid timezone mismatch
// on shared hosting where SET time_zone fails silently.
 $futureLimit = ""; // FIX v7.20: future-date filter সরানো হয়েছে — timezone mismatch-এ news লুকাত
if ($show_all_news) {
    $pastLimit = ""; // মালিকের escape-hatch cookie: সব খবর সব জায়গায়
} elseif ($is_archive_view) {
    // FIX v7.21: Archive page-এ সব published news দেখাবে — ৩০ দিনের পুরোনো হওয়ার বাধ্যবাধকতা সরানো হয়েছে
    // আগে ছিল: AND n.created_at < '{$__php30DaysAgo}' — যার ফলে নতুন news-যুক্ত মাস archive-এ দেখাত না
    $pastLimit = "";
    // ★ v7.26 FIX: আর্কাইভ ক্যাটাগরি পেজেও চলতি মাসের খবর দেখাবে না — মাস শেষ হলেই তবে আর্কাইভে যাবে
    //   (আগের মাসগুলোর খবর সব দেখাবে, শুধু চলতি মাসের খবর বাদ যাবে)
    if ($is_archive_cat) {
        $pastLimit = " AND NOT (YEAR(n.created_at) = {$__arcCurY} AND MONTH(n.created_at) = {$__arcCurM})";
    }
} else {
    $pastLimit = " AND n.created_at >= '{$__php30DaysAgo}'"; // সাধারণ ভিউ: শেষ ৩০ দিনের খবর (homepage/category)
}
 $dateLimitSQL = $futureLimit . $pastLimit;

// Archive Dropdown ★ v7.26 FIX: শুধু শেষ হয়ে যাওয়া মাস দেখাবে — চলতি মাস মাস শেষ না হওয়া পর্যন্ত
//   ড্রপডাউনে দেখাবে না (v7.21-এর "সব মাস" নিয়ম বদলে গেল; নভেম্বর শেষ হলে ডিসেম্বর থেকে দেখা যাবে)
// ★ v7.34: nav-bar সুইচ OFF থাকলে ড্রপডাউনের জন্য query চলবেই না — $archiveDates খালি থাকবে
 $archiveDates = [];
if ($ARCHIVE_NAV_BAR) {
    try {
        $archStmt = $pdo->query("SELECT YEAR(n.created_at) as y, MONTH(n.created_at) as m FROM news n WHERE n.status = 'published' GROUP BY y, m ORDER BY y DESC, m DESC");
        $archiveDates = $archStmt->fetchAll(PDO::FETCH_ASSOC);
        // ★ v7.26 FIX: চলতি মাস ও ভবিষ্যতের মাস ড্রপডাউন থেকে বাদ (PHP time = Asia/Kolkata)
        $archiveDates = array_values(array_filter($archiveDates, function ($ad) use ($__arcCurY, $__arcCurM) {
            $ay = (int)$ad['y']; $am = (int)$ad['m'];
            return ($ay < $__arcCurY) || ($ay === $__arcCurY && $am < $__arcCurM);
        }));
    } catch (Exception $e) {}
}
 $bnMonths = [1=>'জানুয়ারি', 2=>'ফেব্রুয়ারি', 3=>'মার্চ', 4=>'এপ্রিল', 5=>'মে', 6=>'জুন', 7=>'জুলাই', 8=>'আগস্ট', 9=>'সেপ্টেম্বর', 10=>'অক্টোবর', 11=>'নভেম্বর', 12=>'ডিসেম্বর'];
 // ★ v7.24: English month names for archive dropdown/page in EN mode
 $enMonths = [1=>'January', 2=>'February', 3=>'March', 4=>'April', 5=>'May', 6=>'June', 7=>'July', 8=>'August', 9=>'September', 10=>'October', 11=>'November', 12=>'December'];

// ★ v7.28 FIX: ডিসপ্লে লিস্ট cat_norm_key() দিয়ে dedupe — DB merge কোনো কারণে
//   না চললেও (host permission ইত্যাদি) "আরও" প্যানেল / সাইডবার "বিভাগসমূহ" /
//   ফুটারে একই ক্যাটাগরি দুবার দেখাতে পারবে না। id = canonical (lowest-id) row।
 $categories = [];
 $__seenCatKeys = [];
foreach ($pdo->query("SELECT id, name FROM categories ORDER BY id ASC")->fetchAll() as $__crow) {
    $__ckey = cat_norm_key($__crow['name']);
    if ($__ckey === '' || isset($__seenCatKeys[$__ckey])) continue;
    $__seenCatKeys[$__ckey] = true;
    $categories[] = ['id' => (int)$__crow['id'], 'name' => $__crow['name']];
}
unset($__seenCatKeys, $__crow, $__ckey);
 $catIdMap = [];
foreach ($pdo->query("SELECT id, name FROM categories")->fetchAll() as $c) { $catIdMap[$c['id']] = $c['name']; }

// ============================================================
//   ★ v7.31 MULTI-CATEGORY QUERY HELPERS
//   ক্যাটাগরির নাম (variant/ডুপ্লিকেট নামসহ) থেকে তার সব id বের
//   করে SQL condition বানায়: সংবাদটির primary category হোক বা
//   news_categories junction-এ নির্বাচিত যেকোনো ক্যাটাগরি হোক —
//   দুই ক্ষেত্রেই সংবাদটি সেই ক্যাটাগরির পেজে দেখাবে।
// ============================================================
if (!function_exists('news_cat_ids_for')) {
    function news_cat_ids_for($catName, $catList) {
        $ids = [];
        $nk = cat_norm_key((string)$catName);
        if ($nk === '') return $ids;
        foreach ($catList as $cc) {
            $ck = cat_norm_key((string)($cc['name'] ?? ''));
            if ($ck !== '' && $ck === $nk) $ids[] = (int)$cc['id'];
        }
        return $ids;
    }
}
if (!function_exists('news_multi_cat_sql')) {
    // ফেরত দেওয়া fragment-এ ঠিক একটি ? থাকে (ক্যাটাগরির নাম) —
    // execute() params-এ শুধু নামটি push করলেই হবে।
    function news_multi_cat_sql($catName, $catList) {
        $ids = news_cat_ids_for($catName, $catList);
        if (empty($ids) || empty($GLOBALS['__newsCategoriesReady'])) return "c.name = ?";
        return "(c.name = ? OR n.id IN (SELECT news_id FROM news_categories WHERE category_id IN (" . implode(',', $ids) . ")))";
    }
}
if (!function_exists('news_related_cat_sql')) {
    // Related news: বর্তমান সংবাদের যেকোনো নির্বাচিত ক্যাটাগরির
    // অন্য সংবাদগুলোকে "সম্পর্কিত সংবাদ" হিসেবে দেখাবে।
    function news_related_cat_sql($newsId, $primaryName) {
        if (!empty($GLOBALS['__newsCategoriesReady'])) {
            $newsId = (int)$newsId;
            if ($newsId > 0) {
                return "(c.name = ? OR n.id IN (SELECT news_id FROM news_categories WHERE category_id IN (SELECT category_id FROM news_categories WHERE news_id = " . $newsId . ")))";
            }
        }
        return "c.name = ?";
    }
}

// ====== PERFORMANCE FIX: Fetch Latest News ID directly instead of loading all news ======
// ★ v6.6: id + title দুটোই নেওয়া হচ্ছে — পেজ লোডেই সর্বশেষ খবরের পপ-আপ দেখানোর জন্য।
// created_at <= NOW() যোগ করা হয়েছে — ফিউচার-ডেটেড খবর seed হিসেবে ধরা হবে না
// (নাহলে সেটা প্রকাশের সময় নোটিফিকেশন মিস হয়ে যেত)।
$latestNewsId = 0; $latestNewsTitle = '';
try {
    $lnRow = $pdo->query("SELECT id, title FROM news WHERE status='published' ORDER BY id DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    if ($lnRow) { $latestNewsId = (int)$lnRow['id']; $latestNewsTitle = (string)bn_to_en($lnRow['title']); }
} catch (Exception $e) {}
// ★ v6.6: true = পেজ খুললেই (৪ সেকেন্ড পর) সর্বশেষ খবরের পপ-আপ দেখাবে; false = শুধু নতুন খবর এলে দেখাবে
$NEWS_POPUP_ON_LOAD = true;
$latestNewsFallback = ($SITE_LANG === 'en') ? 'New news has arrived' : 'নতুন খবর এসেছে';
$latestNewsTitleJS = json_encode(($latestNewsTitle !== '' ? $latestNewsTitle : $latestNewsFallback), JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP);

// ====== PERFORMANCE FIX: Fetch Popular Posts directly with LIMIT ======
 $popularPosts = [];
try {
    $ppStmt = $pdo->query("SELECT n.*, c.name as category_name, sc.name as subcategory_name, sc.id as subcategory_id FROM news n LEFT JOIN categories c ON n.category_id = c.id LEFT JOIN (SELECT news_id, subcategory_id FROM news_subcategories GROUP BY news_id) nsc ON n.id = nsc.news_id LEFT JOIN subcategories sc ON nsc.subcategory_id = sc.id WHERE n.status = 'published' AND n.created_at >= '{$__php30DaysAgo}' ORDER BY n.is_featured DESC, n.created_at DESC LIMIT 6");
    $popularPosts = array_map(function($row) { $row['subcategory'] = $row['subcategory_name'] ?? ''; return $row; }, array_map('safeMapNewsKeys', $ppStmt->fetchAll()));
} catch (Exception $e) {}

// ====== PERFORMANCE FIX: Fetch Category Post Counts directly ======
 $catPostCounts = [];
try {
    // ★ v7.28 FIX: একই visible নামের গণনা একত্রিত — আগে duplicate variant-এ
    //   count ভাগ হয়ে যেত (একটায় সংখ্যা, আরেকটায় 0 দেখাত)।
    // ★ v7.31 MULTI-CATEGORY FIX: কাউন্ট এখন news_categories junction-ও
    //   দেখে — একটি সংবাদে একাধিক ক্যাটাগরি নির্বাচিত থাকলে প্রতিটি
    //   ক্যাটাগরির নেভ/সাইডবার কাউন্টে সেটি গণনা হবে।
    if (!empty($GLOBALS['__newsCategoriesReady'])) {
        $cntStmt = $pdo->query("SELECT c.id, c.name, COUNT(DISTINCT CASE WHEN n.status = 'published' THEN n.id END) as cnt FROM categories c LEFT JOIN news_categories nc ON nc.category_id = c.id LEFT JOIN news n ON n.id = nc.news_id GROUP BY c.id, c.name");
    } else {
        $cntStmt = $pdo->query("SELECT c.id, c.name, COUNT(n.id) as cnt FROM categories c LEFT JOIN news n ON n.category_id = c.id AND n.status = 'published' GROUP BY c.id, c.name");
    }
    $__cntByNorm = []; $__cntNameMap = [];
    foreach ($cntStmt->fetchAll() as $r) {
        $__nkey = cat_norm_key($r['name']);
        $__cntByNorm[$__nkey] = ($__cntByNorm[$__nkey] ?? 0) + (int)$r['cnt'];
        $__cntNameMap[$__nkey][$r['name']] = true;
    }
    foreach ($__cntNameMap as $__nkey => $__nmSet) {
        foreach (array_keys($__nmSet) as $__nname) { $catPostCounts[$__nname] = $__cntByNorm[$__nkey]; }
    }
    unset($__cntByNorm, $__cntNameMap, $__nkey, $__nname, $__nmSet);
} catch (Exception $e) {}

// ★ Unread count per category — news published AFTER visitor's last visit.
//   Cookie tracks when each category was last opened; news added after
//   that shows up as a pulsing red badge — exactly like the mobile app.
//   If never visited (no cookie), we show news from the last 7 days as
//   "new" so a fresh visitor still sees meaningful badges.
$catUnreadCounts = [];
if (!empty($categories)) {
    foreach ($categories as $__ucat) {
        $__ucn   = $__ucat['name'];
        $__ucid  = (int)$__ucat['id'];
        $__ulast = $catVisits[$__ucn] ?? null;
        try {
            if ($__ulast) {
                if (!empty($GLOBALS['__newsCategoriesReady'])) {
                    // ★ v7.31: junction-সহ গোনা — multi-category সংবাদ
                    //   তার প্রতিটি নির্বাচিত ক্যাটাগরির unread badge-এ ধরা পড়বে।
                    $__ustmt = $pdo->prepare("SELECT COUNT(*) FROM news WHERE (category_id = ? OR id IN (SELECT news_id FROM news_categories WHERE category_id = ?)) AND status = 'published' AND created_at > ?");
                    $__ustmt->execute([$__ucid, $__ucid, $__ulast]);
                } else {
                    $__ustmt = $pdo->prepare("SELECT COUNT(*) FROM news WHERE category_id = ? AND status = 'published' AND created_at > ?");
                    $__ustmt->execute([$__ucid, $__ulast]);
                }
                $catUnreadCounts[$__ucn] = (int)$__ustmt->fetchColumn();
            } else {
                if (!empty($GLOBALS['__newsCategoriesReady'])) {
                    $__ustmt = $pdo->prepare("SELECT COUNT(*) FROM news WHERE (category_id = ? OR id IN (SELECT news_id FROM news_categories WHERE category_id = ?)) AND status = 'published' AND created_at >= ?");
                    $__ustmt->execute([$__ucid, $__ucid, date('Y-m-d H:i:s', strtotime('-7 days'))]);
                } else {
                    $__ustmt = $pdo->prepare("SELECT COUNT(*) FROM news WHERE category_id = ? AND status = 'published' AND created_at >= ?");
                    $__ustmt->execute([$__ucid, date('Y-m-d H:i:s', strtotime('-7 days'))]);
                }
                $catUnreadCounts[$__ucn] = (int)$__ustmt->fetchColumn();
            }
        } catch (Exception $e) {
            $catUnreadCounts[$__ucn] = 0;
        }
    }
    unset($__ucat, $__ucn, $__ucid, $__ulast, $__ustmt);
}

 $catSubcategories = [];
 $__catSubAliases = [];  // ★ v7.28: একই ক্যাটাগরির সব name-variant → canonical sub লিস্ট
 $__seenSubKeys = [];    // ★ v7.28: একই (category, subcategory-name) দ্বিতীয়বার এলে বাদ
 $subRows = $pdo->query("SELECT s.id, s.category_id, s.name, s.slug FROM subcategories s ORDER BY s.category_id ASC, s.id ASC")->fetchAll();
foreach ($subRows as $sr) {
    $catName = $catIdMap[$sr['category_id']] ?? '';
    if (!$catName) continue;
    $__ckey2 = cat_norm_key($catName);
    $__skey2 = cat_norm_key($sr['name']);
    if ($__ckey2 === '' || $__skey2 === '') continue;
    // ★ v7.30 FIX: সাব-ক্যাটাগরির নাম parent ক্যাটাগরির নামের হুবহু সমান হলে
    //   dropdown/লিস্টে আর দেখানো হবে না — নাহলে "আন্তর্জাতিক" নেভ-আইটেমের
    //   dropdown-এ আবার "আন্তর্জাতিক" দেখায় (duplicate মনে হয়)।
    //   cat_norm_key() দিয়ে তুলনা — hidden-char/NBSP/normalization variant
    //   হলেও ধরা পড়বে। সব dropdown (নেভ kn-drop, আরও-প্যানেল, সাইডবার)
    //   এই একই অ্যারে থেকে রেন্ডার হয় — এখানে filter করলেই সব জায়গায় ঠিক।
    if ($__skey2 === $__ckey2) continue;
    if (!isset($__catSubAliases[$__ckey2])) $__catSubAliases[$__ckey2] = [];
    $__catSubAliases[$__ckey2][$catName] = true;
    if (isset($__seenSubKeys[$__ckey2][$__skey2])) continue; // ★ একই সাব-ক্যাটাগরি dropdown-এ দ্বিতীয়বার দেখাবে না
    $__seenSubKeys[$__ckey2][$__skey2] = true;
    if (!isset($catSubcategories[$catName])) $catSubcategories[$catName] = [];
    $__subName = (mb_strtolower(trim($catName)) === 'the country') ? ucfirst($sr['name']) : $sr['name'];
    $catSubcategories[$catName][] = ['id' => (int)$sr['id'], 'name' => $__subName, 'slug' => $sr['slug']];
}
// name-variant গুলোর sub লিস্ট একত্রিত (union) করে প্রতিটি variant-এ assign করা
foreach ($__catSubAliases as $__ckey2 => $__nmSet2) {
    $__unionList = []; $__seenUnion = [];
    foreach (array_keys($__nmSet2) as $__nname2) {
        foreach (($catSubcategories[$__nname2] ?? []) as $__subIt) {
            $__ukey = cat_norm_key($__subIt['name']);
            if (isset($__seenUnion[$__ukey])) continue;
            $__seenUnion[$__ukey] = true;
            $__unionList[] = $__subIt;
        }
    }
    foreach (array_keys($__nmSet2) as $__nname2) { $catSubcategories[$__nname2] = $__unionList; }
}
unset($__catSubAliases, $__seenSubKeys, $__ckey2, $__skey2, $__nmSet2, $__nname2, $__unionList, $__seenUnion, $__ukey, $__subIt);

 $subPostCounts = [];
if (!empty($subRows)) {
    $subIds = array_column($subRows, 'id');
    if (!empty($subIds)) {
        $countStmt = $pdo->query("SELECT ns.subcategory_id, COUNT(DISTINCT ns.news_id) as cnt FROM news_subcategories ns JOIN news n ON ns.news_id = n.id AND n.status = 'published' WHERE ns.subcategory_id IN (" . implode(',', array_map('intval', $subIds)) . ") GROUP BY ns.subcategory_id");
        foreach ($countStmt->fetchAll() as $cr) { $subPostCounts[(int)$cr['subcategory_id']] = (int)$cr['cnt']; }
    }
}

// ====== PERFORMANCE FIX: Fetch Popular Tags directly (limit to recent 500 to avoid heavy load) ======
 $tagCounts = [];
 $popularTags = [];
try {
    $tagStmt = $pdo->query("SELECT tags FROM news WHERE status='published' AND tags IS NOT NULL AND tags != '' ORDER BY created_at DESC LIMIT 500");
    while($tr = $tagStmt->fetch()) {
        $tags = array_filter(array_map('trim', explode(',', $tr['tags'])));
        foreach ($tags as $tag) { if ($tag !== '') { if (!isset($tagCounts[$tag])) $tagCounts[$tag] = 0; $tagCounts[$tag]++; } }
    }
    arsort($tagCounts); 
    $popularTags = array_slice($tagCounts, 0, 25, true);
} catch (Exception $e) {}
// =====================================================

// ★ v7.36 — CATEGORY LOCATION SWITCHES (admin_dashboard.php → Home Page Panels):
//   admin-এ প্রতিটি ক্যাটাগরির জন্য ৩টা আলাদা সুইচ (আর্কাইভের মতো): nav_bar / home_page / sidebar।
//   site_settings key 'cat_locations' = JSON {"<cat_id>":{"nav_bar":"1|0","home_page":"1|0","sidebar":"1|0"}}
//   • nav_bar   → নেভিগেশন বারের ক্যাটাগরি মেনু
//   • home_page → হোম প্যানেল (admin এটি পুরনো home_cat_panels লিস্টেও মিরর করে — উপরের কোড সেটাই পড়ে)
//   • sidebar   → বাম সাইডবারের "বিভাগসমূহ" + ফুটারের "বিভাগসমূহ" লিস্ট
//   key/মান না থাকলে ডিফল্ট: সব ON (আগের আচরণের মতো)। আর্কাইভের নিজস্ব archive_* key আলাদা — এখানে স্পর্শ হয় না।
 $__catLocs = [];
try {
    $__clSet = loadSettings($pdo, ['cat_locations']);
    if (is_array($__clSet)) { $__catLocs = json_decode($__clSet['cat_locations'] ?? '{}', true); }
} catch (Exception $e) { $__catLocs = []; }
if (!is_array($__catLocs)) $__catLocs = [];
if (!function_exists('cat_location_on')) {
    /** ক্যাটাগরি একটি লোকেশনে দেখাবে কি না — 'nav_bar' | 'sidebar' ('home_page' home_cat_panels দিয়েই চলে)। */
    function cat_location_on($catLocs, $catId, $which) {
        $cid = (string)$catId;
        if (!isset($catLocs[$cid]) || !is_array($catLocs[$cid]) || !isset($catLocs[$cid][$which])) return true; // সেভ না হলে → ON
        return ($catLocs[$cid][$which] === '1');
    }
}
 $__navCats = array_values(array_filter($categories, function ($c) use ($__catLocs) { return cat_location_on($__catLocs, $c['id'], 'nav_bar'); }));
 $__sbCats  = array_values(array_filter($categories, function ($c) use ($__catLocs) { return cat_location_on($__catLocs, $c['id'], 'sidebar'); }));
 $navInlineCats = array_slice(array_column($__navCats, 'name'), 0, 5);
 $singleNews = null; $related = []; $displayFeatured = []; $pagedGrid = []; $totalGrid = 0; $totalPages = 1; $currentPage = 1;

 $panelDefaults = [
    'জাতীয়' => ['icon' => 'fa-flag', 'color' => '#1565C0'],
    'আন্তর্জাতিক' => ['icon' => 'fa-globe', 'color' => '#2E7D32'],
    'খেলাধুলা' => ['icon' => 'fa-futbol', 'color' => '#E65100'],
    'বিনোদন' => ['icon' => 'fa-film', 'color' => '#7B1FA2'],
    'প্রযুক্তি' => ['icon' => 'fa-microchip', 'color' => '#1976D2'],
    'স্বাস্থ্য' => ['icon' => 'fa-heart-pulse', 'color' => '#388E3C'],
    'রাজনীতি' => ['icon' => 'fa-landmark', 'color' => '#5E35B1'],
    'অর্থনীতি' => ['icon' => 'fa-chart-line', 'color' => '#00838F'],
    'শিক্ষা' => ['icon' => 'fa-graduation-cap', 'color' => '#F57F17'],
    'লাইফস্টাইল' => ['icon' => 'fa-spa', 'color' => '#00897B'],
    'কৃষি' => ['icon' => 'fa-seedling', 'color' => '#8BC34A'],
];
 $homeCatPanels = [];
 $showHomeVideos = false;
 $showLatestNews = false;

try {
    $homeSettings = loadSettings($pdo, ['home_cat_panels']);
    $activeCatIds = json_decode($homeSettings['home_cat_panels'] ?? '[]', true);
    if (!is_array($activeCatIds)) $activeCatIds = [];
    if (in_array('videos_section', $activeCatIds)) $showHomeVideos = true;
    if (in_array('latest_news_section', $activeCatIds)) $showLatestNews = true;

    $numericCatIds = array_filter($activeCatIds, 'is_numeric');
    if (!empty($numericCatIds)) {
        $inQuery = implode(',', array_fill(0, count($numericCatIds), '?'));
        $catStmt = $pdo->prepare("SELECT name FROM categories WHERE id IN ($inQuery) ORDER BY id ASC");
        $catStmt->execute($numericCatIds);
        $activeCatNames = $catStmt->fetchAll(PDO::FETCH_COLUMN);
        foreach ($activeCatNames as $hpName) {
            if (cat_norm_key($hpName) === cat_norm_key('আর্কাইভ')) { continue; } // ★ v7.34: আর্কাইভ পুরোনো selected-id থেকে আসবে না — হোম প্যানেল এখন শুধু নিজের সুইচ দিয়ে (নিচে)
            $homeCatPanels[] = ['name' => $hpName, 'icon' => $panelDefaults[$hpName]['icon'] ?? 'fa-folder', 'color' => $panelDefaults[$hpName]['color'] ?? '#B71C1C'];
        }
    }
} catch (Exception $e) {}

if (empty($homeCatPanels)) {
    foreach (['জাতীয়', 'আন্তর্জাতিক', 'খেলাধুলা', 'বিনোদন'] as $defName) {
        $homeCatPanels[] = ['name' => $defName, 'icon' => $panelDefaults[$defName]['icon'] ?? 'fa-folder', 'color' => $panelDefaults[$defName]['color'] ?? '#B71C1C'];
    }
}
// ★ v7.34: "আর্কাইভ — হোম পেজ" সুইচ ON হলে হোম প্যানেল হিসেবে আর্কাইভ যোগ হবে
//   (OFF/ডিফল্ট = আর্কাইভ হোম প্যানেলে থাকবে না — আগের চাওয়া অনুযায়ী)
if ($ARCHIVE_HOME_PAGE) {
    $homeCatPanels[] = ['name' => 'আর্কাইভ', 'icon' => 'fa-clock-rotate-left', 'color' => '#8A6D3B'];
}

 $homePanelData = [];
foreach ($homeCatPanels as $hcp) {
    $hpStmt = $pdo->prepare("SELECT n.*, c.name as category_name, sc.name as subcategory_name, sc.id as subcategory_id FROM news n LEFT JOIN categories c ON n.category_id = c.id LEFT JOIN (SELECT news_id, subcategory_id FROM news_subcategories GROUP BY news_id) nsc ON n.id = nsc.news_id LEFT JOIN subcategories sc ON nsc.subcategory_id = sc.id WHERE " . news_multi_cat_sql($hcp['name'], $categories) . " AND n.status = 'published'{$dateLimitSQL} ORDER BY n.created_at DESC LIMIT 5");
    $hpStmt->execute([$hcp['name']]);
    $homePanelData[$hcp['name']] = ['info' => $hcp, 'items' => array_map(function($row) { $row['subcategory'] = $row['subcategory_name'] ?? ''; return $row; }, array_map('safeMapNewsKeys', $hpStmt->fetchAll()))];
}

 $videos = [];
try {
    if (isset($pdo)) {
        $videos = $pdo->query("SELECT * FROM videos ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Exception $e) {
    $videos = [];
}
 $homeVideos = array_slice($videos, 0, 6);

if ($page === 'single') {
    $stmt = $pdo->prepare("SELECT n.*, c.name as category_name, sc.name as subcategory_name, sc.id as subcategory_id FROM news n LEFT JOIN categories c ON n.category_id = c.id LEFT JOIN (SELECT news_id, subcategory_id FROM news_subcategories GROUP BY news_id) nsc ON n.id = nsc.news_id LEFT JOIN subcategories sc ON nsc.subcategory_id = sc.id WHERE n.id = ? AND n.status = 'published' AND n.created_at <= '{$__phpNow}'");
    $stmt->execute([(int)($_GET['id'] ?? 0)]);
    if ($row = $stmt->fetch()) {
        $row = safeMapNewsKeys($row);
        $row['subcategory'] = $row['subcategory_name'] ?? '';
        $singleNews = $row;
        // ★ v7.31 MULTI-CATEGORY FIX: সংবাদটির নির্বাচিত সব ক্যাটাগরি ও
        //   সাব-ক্যাটাগরি আনা হচ্ছে — single পেজের breadcrumb-এ সবগুলো
        //   badge হিসেবে দেখানো হবে (আগে শুধু প্রথমটি দেখাত)।
        $singleNews['all_categories'] = [];
        $singleNews['all_subcategories'] = [];
        if (!empty($GLOBALS['__newsCategoriesReady'])) {
            try {
                $__snCatStmt = $pdo->prepare("SELECT c.name FROM news_categories nc JOIN categories c ON c.id = nc.category_id WHERE nc.news_id = ? ORDER BY nc.category_id ASC");
                $__snCatStmt->execute([(int)$singleNews['id']]);
                $__snCatNames = $__snCatStmt->fetchAll(PDO::FETCH_COLUMN);
                if (!empty($singleNews['category'])) {
                    // primary ক্যাটাগরি সবার আগে, তারপর বাকি নির্বাচিতগুলো
                    $__snCatNames = array_values(array_unique(array_merge([$singleNews['category']], $__snCatNames)));
                }
                $singleNews['all_categories'] = $__snCatNames;
            } catch (Exception $e) { $singleNews['all_categories'] = []; }
            try {
                $__snSubStmt = $pdo->prepare("SELECT s.id, s.name FROM news_subcategories ns JOIN subcategories s ON s.id = ns.subcategory_id WHERE ns.news_id = ? ORDER BY ns.subcategory_id ASC");
                $__snSubStmt->execute([(int)$singleNews['id']]);
                $singleNews['all_subcategories'] = $__snSubStmt->fetchAll(PDO::FETCH_ASSOC);
            } catch (Exception $e) { $singleNews['all_subcategories'] = []; }
        }
        if (empty($singleNews['all_categories']) && !empty($singleNews['category'])) $singleNews['all_categories'] = [$singleNews['category']];
        if (empty($singleNews['all_subcategories']) && !empty($singleNews['subcategory'])) $singleNews['all_subcategories'] = [['id' => (int)($singleNews['subcategory_id'] ?? 0), 'name' => $singleNews['subcategory']]];
        $singleRelatedTags = !empty($singleNews['tags']) ? array_filter(array_map('trim', explode(',', $singleNews['tags']))) : [];
        $related = [];
        if (!empty($singleRelatedTags)) {
            // PERFORMANCE FIX: Limit tag search to first 2 tags to prevent slow LIKE queries
            // ★ FIX v7.29: "সম্পর্কিত সংবাদ" section-এ শুধু ৩টি news দেখাবে (আগে ছিল ৬টি)
            $searchTags = array_slice($singleRelatedTags, 0, 2);
            $stmt2 = $pdo->prepare("SELECT n.*, c.name as category_name, sc.name as subcategory_name, sc.id as subcategory_id FROM news n LEFT JOIN categories c ON n.category_id = c.id LEFT JOIN (SELECT news_id, subcategory_id FROM news_subcategories GROUP BY news_id) nsc ON n.id = nsc.news_id LEFT JOIN subcategories sc ON nsc.subcategory_id = sc.id WHERE n.id != ? AND n.status = 'published'{$dateLimitSQL} AND (" . implode(' OR ', array_fill(0, count($searchTags), 'n.tags LIKE ?')) . ") ORDER BY n.created_at DESC LIMIT 3");
            $stmt2->execute(array_merge([$singleNews['id']], array_map(function($t){ return "%$t%"; }, $searchTags)));
            $related = array_map(function($row) { $row['subcategory'] = $row['subcategory_name'] ?? ''; return $row; }, array_map('safeMapNewsKeys', $stmt2->fetchAll()));
        }
        if (empty($related)) {
            $stmt2 = $pdo->prepare("SELECT n.*, c.name as category_name, sc.name as subcategory_name, sc.id as subcategory_id FROM news n LEFT JOIN categories c ON n.category_id = c.id LEFT JOIN (SELECT news_id, subcategory_id FROM news_subcategories GROUP BY news_id) nsc ON n.id = nsc.news_id LEFT JOIN subcategories sc ON nsc.subcategory_id = sc.id WHERE n.id != ? AND " . news_related_cat_sql($singleNews['id'], $singleNews['category']) . " AND n.status = 'published'{$dateLimitSQL} ORDER BY n.created_at DESC LIMIT 3");
            $stmt2->execute([$singleNews['id'], $singleNews['category']]);
            $related = array_map(function($row) { $row['subcategory'] = $row['subcategory_name'] ?? ''; return $row; }, array_map('safeMapNewsKeys', $stmt2->fetchAll()));
        }
    }
    if (!$singleNews) $page = 'home';
} elseif ($page !== 'video' && $page !== 'videos') {
    $sql = "SELECT n.*, c.name as category_name, sc.name as subcategory_name, sc.id as subcategory_id FROM news n LEFT JOIN categories c ON n.category_id = c.id LEFT JOIN (SELECT news_id, subcategory_id FROM news_subcategories GROUP BY news_id) nsc ON n.id = nsc.news_id LEFT JOIN subcategories sc ON nsc.subcategory_id = sc.id WHERE n.status = 'published'";
    $countSql = "SELECT COUNT(*) FROM news n LEFT JOIN categories c ON n.category_id = c.id WHERE n.status = 'published'";
    $params = [];
    // ★ v7.31 MULTI-CATEGORY FIX: সংবাদটি তার প্রথম (primary) ক্যাটাগরি ছাড়াও
    //   news_categories junction-এ নির্বাচিত যেকোনো ক্যাটাগরিতে থাকলে সেই
    //   ক্যাটাগরির পেজেও দেখাবে (banner + শীর্ষ সংবাদ + grid + pagination)।
    if ($currentCat) { $__mcatCond = news_multi_cat_sql($currentCat, $categories); $sql .= " AND " . $__mcatCond; $countSql .= " AND " . $__mcatCond; $params[] = $currentCat; }
    // ★ FIX: ট্যাগ ক্লিক (?q=ট্যাগ) কাজ করার জন্য n.tags কলামও সার্চে যোগ করা হলো —
    //   আগে শুধু title/content খোঁজা হতো, তাই ট্যাগের নাম শিরোনামে না থাকলে কিছুই মেলে না।
    if ($searchQuery) { $sql .= " AND (n.title LIKE ? OR n.content LIKE ? OR n.tags LIKE ?)"; $countSql .= " AND (n.title LIKE ? OR n.content LIKE ? OR n.tags LIKE ?)"; $params[] = "%$searchQuery%"; $params[] = "%$searchQuery%"; $params[] = "%$searchQuery%"; }
    if ($currentSub) { $sql .= " AND n.id IN (SELECT news_id FROM news_subcategories WHERE subcategory_id = ?)"; $countSql .= " AND n.id IN (SELECT news_id FROM news_subcategories WHERE subcategory_id = ?)"; $params[] = $currentSub; }

    if ($archYear) {
        $sql .= " AND YEAR(n.created_at) = ?"; $countSql .= " AND YEAR(n.created_at) = ?"; $params[] = $archYear;
        if ($archMonth) {
            $sql .= " AND MONTH(n.created_at) = ?"; $countSql .= " AND MONTH(n.created_at) = ?"; $params[] = $archMonth;
        }
    }
    $sql .= $dateLimitSQL;
    $countSql .= $dateLimitSQL;

    // v7.13: Force NEWS_PER_PAGE = 6 for category pages (home page keeps its own logic)
    if (!defined('NEWS_PER_PAGE')) define('NEWS_PER_PAGE', 6);
    $perPage = 6;

    $gridSql = $sql . " ORDER BY n.created_at DESC";
    $gridCountSql = $countSql;

    // ★ FIX v7.22: Archive month/year view (?y=&m=) এর জন্য news grid load করার logic
    // আগে condition ছিল: if (!$searchQuery && !$currentSub && !$archYear && !$archMonth)
    // যার ফলে archive month view-তে গেলে কোনো news grid-এ load হত না (empty page দেখাত)
    if ($archYear || $archMonth) {
        // ===== ARCHIVE MONTH VIEW: directly load grid (no banner, no side panel) =====
        $currentPage = max(1, intval($_GET['p'] ?? 1));
        $perPage = 12; // আর্কাইভে প্রতি পেজে ১২টা খবর দেখাবে
        $stmt = $pdo->prepare($gridCountSql); $stmt->execute($params);
        $totalGrid = (int)$stmt->fetchColumn();
        $totalPages = max(1, ceil($totalGrid / $perPage));
        if ($currentPage > $totalPages) $currentPage = $totalPages;
        $offset = ($currentPage - 1) * $perPage;
        $stmt = $pdo->prepare($gridSql . " LIMIT " . $perPage . " OFFSET " . $offset);
        $stmt->execute($params);
        $pagedGrid = array_map(function($row) { $row['subcategory'] = $row['subcategory_name'] ?? ''; return $row; }, array_map('safeMapNewsKeys', $stmt->fetchAll()));
        $displayFeatured = []; // আর্কাইভে banner দেখাবে না
    } elseif ($searchQuery) {
        // ★ FIX (tag/search redirect): জনপ্রিয় ট্যাগ বা সার্চ বক্স থেকে ?q= দিয়ে আসলে
        //   আগে grid লোডই হতো না — নিচের branch ছিল `elseif (!$searchQuery)`, তাই
        //   $pagedGrid সবসময় empty থেকে সবসময় "" পাওয়া যায়নি" দেখাত।
        //   এখন archive view-এর মতো সরাসরি grid লোড হবে (ট্যাগ/সার্চ ভিউতে
        //   featured banner দেখানো হবে না — রেন্ডার gate আগেই সেটা বন্ধ করে)।
        $currentPage = max(1, intval($_GET['p'] ?? 1));
        $stmt = $pdo->prepare($gridCountSql); $stmt->execute($params);
        $totalGrid = (int)$stmt->fetchColumn();
        $totalPages = max(1, ($perPage > 0) ? (int)ceil($totalGrid / $perPage) : 1);
        if ($currentPage > $totalPages) $currentPage = $totalPages;
        $offset = ($currentPage - 1) * $perPage;
        $stmt = $pdo->prepare($gridSql . " LIMIT " . $perPage . " OFFSET " . $offset);
        $stmt->execute($params);
        $pagedGrid = array_map(function($row) { $row['subcategory'] = $row['subcategory_name'] ?? ''; return $row; }, array_map('safeMapNewsKeys', $stmt->fetchAll()));
        $displayFeatured = []; // সার্চ/ট্যাগ ভিউতে banner দেখাবে না
    } elseif (!$searchQuery) {
        // ★ FIX v7.27: আগে শর্ত ছিল `!$searchQuery && !$currentSub` — তাই $currentSub
        //   set থাকলে (subcategory page) এই branch-ই execute হত না; $pagedGrid empty
        //   থেকে "কোনো সংবাদ পাওয়া যায়নি" দেখাত। এখন `!$searchQuery` করায় subcategory
        //   page-ও এখানে আসে। $currentSub থাকলে line 1429 থেকে $currentCat-ও set হয়,
        //   তাই $isCategoryPage=true হবে এবং নিচের category-page logic (top-5 banner
        //   + side panel "শীর্ষ সংবাদ" + 6-card grid) subcategory-র জন্যও চলবে।
        //   Banner feat-section template gate ও no-res gate থেকেও $currentSub সরানো
        //   হয়েছে (line ~3286, ~3431) যাতে banner দেখায় এবং empty grid-এ "no results"
        //   না দেখায় যখন banner আছে।
        $isCategoryPage = !empty($currentCat);

        if ($isCategoryPage) {
            // ===== v7.16 CATEGORY PAGE =====
            // ★ v7.28: side panel "শীর্ষ সংবাদ"-এ এখন ৪টা খবর — আগে ৩টা দেখাত
            //   (LIMIT 4 = 1 banner + 3 panel; হোম পেজ LIMIT 5 দেখাত, তাই
            //   অসঙ্গতি ছিল)। এখন: 1 big banner + 4 side panel (top 5 latest) + 6 grid।
            // Banner + side panel are always the same (top 5 latest); grid shows items 6-11, 12-17, etc.
            $currentPage = max(1, intval($_GET['p'] ?? 1));

            // ----- Step 1: Fetch top 5 latest news for banner (1) + side panel (4) -----
            // These 5 items show on EVERY page (banner + "শীর্ষ সংবাদ" side panel)
            $displayFeatured = [];
            $hasRealFeatured = false;
            try {
                $stmt = $pdo->prepare($sql . " ORDER BY n.created_at DESC, n.id DESC LIMIT 5");
                $stmt->execute($params);
                $displayFeatured = array_map(function($row) { $row['subcategory'] = $row['subcategory_name'] ?? ''; return $row; }, array_map('safeMapNewsKeys', $stmt->fetchAll()));
                if (!empty($displayFeatured)) $hasRealFeatured = true;
            } catch (PDOException $e) {}

            // ----- Step 2: Exclude banner + side panel items from grid + fetch 6 cards per page -----
            if ($hasRealFeatured && !empty($displayFeatured)) {
                $topFeatIds = array_map(function($r){ return (int)$r['id']; }, $displayFeatured);
                $topFeatIds = array_filter($topFeatIds, function($x){ return $x > 0; });
                if (!empty($topFeatIds)) {
                    $excludeClause = " AND n.id NOT IN (" . implode(',', $topFeatIds) . ")";
                    $gridSql = $sql . $excludeClause . " ORDER BY n.created_at DESC";
                    $gridCountSql = $countSql . $excludeClause;
                }
            }

            // Grid: 6 items per page (banner + 4 side panel are additional, shown on every page)
            $gridLimit = 6;

            // Fetch total grid count (excluding banner + side panel items)
            $stmt = $pdo->prepare($gridCountSql); $stmt->execute($params);
            $remainingCount = (int)$stmt->fetchColumn();
            $totalGrid = $remainingCount + count($displayFeatured); // total including banner + side
            // Total pages = ceil(remainingCount / 6)
            $totalPages = max(1, ($gridLimit > 0) ? (int)ceil($remainingCount / $gridLimit) : 1);
            if ($currentPage > $totalPages) $currentPage = $totalPages;

            // Grid offset: page 1 -> 0, page 2 -> 6, page 3 -> 12, etc.
            $gridOffset = ($currentPage - 1) * $gridLimit;

            // Fetch 6 grid items
            $stmt = $pdo->prepare($gridSql . " LIMIT " . $gridLimit . " OFFSET " . $gridOffset);
            $stmt->execute($params);
            $pagedGrid = array_map(function($row) { $row['subcategory'] = $row['subcategory_name'] ?? ''; return $row; }, array_map('safeMapNewsKeys', $stmt->fetchAll()));
        } else {
            // ===== HOME PAGE: original is_featured priority logic (unchanged) =====
            $hasRealFeatured = false;
            try { $stmt = $pdo->prepare($sql . " AND n.is_featured = 1 ORDER BY n.created_at DESC LIMIT 5"); $stmt->execute($params); $displayFeatured = array_map(function($row) { $row['subcategory'] = $row['subcategory_name'] ?? ''; return $row; }, array_map('safeMapNewsKeys', $stmt->fetchAll())); if (!empty($displayFeatured)) $hasRealFeatured = true; } catch (PDOException $e) {}
            if (!$hasRealFeatured) { try { $stmt = $pdo->prepare($sql . " AND n.featured = 1 ORDER BY n.created_at DESC LIMIT 5"); $stmt->execute($params); $displayFeatured = array_map(function($row) { $row['subcategory'] = $row['subcategory_name'] ?? ''; return $row; }, array_map('safeMapNewsKeys', $stmt->fetchAll())); if (!empty($displayFeatured)) $hasRealFeatured = true; } catch (PDOException $e) {} }
            if (!$hasRealFeatured) { $stmt = $pdo->prepare($sql . " ORDER BY n.created_at DESC LIMIT 5"); $stmt->execute($params); $displayFeatured = array_map(function($row) { $row['subcategory'] = $row['subcategory_name'] ?? ''; return $row; }, array_map('safeMapNewsKeys', $stmt->fetchAll())); }
            if ($hasRealFeatured) { try { $gridSql = $sql . " AND n.is_featured = 0 ORDER BY n.created_at DESC"; $gridCountSql = $countSql . " AND n.is_featured = 0"; } catch (PDOException $e) { try { $gridSql = $sql . " AND n.featured = 0 ORDER BY n.created_at DESC"; $gridCountSql = $countSql . " AND n.featured = 0"; } catch (PDOException $e) { $gridSql = $sql . " ORDER BY n.created_at DESC"; $gridCountSql = $countSql; } } }
            $stmt = $pdo->prepare($gridCountSql); $stmt->execute($params); $totalGrid = (int)$stmt->fetchColumn();
            $currentPage = max(1, intval($_GET['p'] ?? 1)); $totalPages = max(1, ceil($totalGrid / $perPage));
            if ($currentPage > $totalPages) $currentPage = $totalPages;
            $offset = ($currentPage - 1) * $perPage;
            $stmt = $pdo->prepare($gridSql . " LIMIT " . $perPage . " OFFSET " . $offset); $stmt->execute($params);
            $pagedGrid = array_map(function($row) { $row['subcategory'] = $row['subcategory_name'] ?? ''; return $row; }, array_map('safeMapNewsKeys', $stmt->fetchAll()));
            if (empty($pagedGrid) && !empty($displayFeatured) && !$searchQuery && !$currentSub && !$archYear && !$archMonth) {
                $stmt = $pdo->prepare($sql . " LIMIT " . $perPage . " OFFSET 0"); $stmt->execute($params);
                $pagedGrid = array_map(function($row) { $row['subcategory'] = $row['subcategory_name'] ?? ''; return $row; }, array_map('safeMapNewsKeys', $stmt->fetchAll()));
                $stmt = $pdo->prepare($countSql); $stmt->execute($params); $totalGrid = (int)$stmt->fetchColumn();
                $totalPages = max(1, ceil($totalGrid / $perPage));
            }
        }
    }
}

 $seo = buildSEO($page, $singleNews, $currentCat, $searchQuery);
// ★ v7.24: English mode — translate SEO title/description too (browser tab
// + Google/OG previews). bn_to_en() falls back to the original on failure.
// ★ v7.25: the newspaper name stays in Bengali even in English mode — it is
// masked before the API call and restored afterwards, so the browser tab /
// OG preview keep the Bengali brand with English text around it.
if ($SITE_LANG === 'en') {
    $__BRAND = 'সংবাদ সংকলন';
    $__keepBrand = function ($t) use ($__BRAND) {
        if (!is_string($t) || $t === '') return $t;
        // No brand in this string → translate the whole string (v7.24 behaviour)
        if (strpos($t, $__BRAND) === false) return bn_to_en($t);
        // Brand present → mask it, translate the rest, put the Bengali brand back
        $masked     = str_replace($__BRAND, '[[SITENAME]]', $t);
        $translated = bn_to_en($masked);
        if (!is_string($translated) || $translated === '') return $t;
        if (preg_match('/\[\[\s*SITENAME\s*\]\]|\[\s*SITENAME\s*\]|SITENAME/i', $translated)) {
            return preg_replace('/\[\[\s*SITENAME\s*\]\]|\[\s*SITENAME\s*\]|SITENAME/i', $__BRAND, $translated);
        }
        if (strpos($translated, $__BRAND) !== false) return $translated; // brand survived on its own
        return $t; // token lost in translation — keep original (brand intact)
    };
    if (!empty($seo['title']))       $seo['title'] = $__keepBrand($seo['title']);
    if (!empty($seo['description'])) $seo['description'] = $__keepBrand($seo['description']);
}
 $canonicalUrl = getCanonicalURL();
 $pagBase = '?page=home';
if ($currentCat) $pagBase .= '&cat=' . urlencode($currentCat);
if ($searchQuery) $pagBase .= '&q=' . urlencode($searchQuery);
if ($currentSub) $pagBase .= '&sub=' . $currentSub;
if ($archYear) $pagBase .= '&y=' . $archYear;
if ($archMonth) $pagBase .= '&m=' . $archMonth;
 // v7.14: ALWAYS use our new stylish pagination (override config.php renderPagination if it exists)
$paginationHTML = '';
if ($totalPages > 1) {
    $paginationHTML .= '<div class="pg">';
    // Previous button - just arrow
    if ($currentPage > 1) {
        $paginationHTML .= '<a href="' . htmlspecialchars($pagBase . '&p=' . ($currentPage - 1)) . '" title="পূর্ববর্তী"><i class="fas fa-chevron-left"></i></a> ';
    } else {
        $paginationHTML .= '<span class="pdd" title="পূর্ববর্তী"><i class="fas fa-chevron-left"></i></span> ';
    }
    $startP = max(1, $currentPage - 2);
    $endP = min($totalPages, $currentPage + 2);
    if ($startP > 1) {
        $paginationHTML .= '<a href="' . htmlspecialchars($pagBase . '&p=1') . '">1</a> ';
        if ($startP > 2) $paginationHTML .= '<span class="pdd">...</span> ';
    }
    for ($i = $startP; $i <= $endP; $i++) {
        if ($i == $currentPage) {
            $paginationHTML .= '<span class="pa">' . $i . '</span> ';
        } else {
            $paginationHTML .= '<a href="' . htmlspecialchars($pagBase . '&p=' . $i) . '">' . $i . '</a> ';
        }
    }
    if ($endP < $totalPages) {
        if ($endP < $totalPages - 1) $paginationHTML .= '<span class="pdd">...</span> ';
        $paginationHTML .= '<a href="' . htmlspecialchars($pagBase . '&p=' . $totalPages) . '">' . $totalPages . '</a> ';
    }
    // Next button - arrow + "পরেরটা" text
    if ($currentPage < $totalPages) {
        $paginationHTML .= '<a href="' . htmlspecialchars($pagBase . '&p=' . ($currentPage + 1)) . '" title="পরেরটা">পরেরটা <i class="fas fa-chevron-right"></i></a>';
    } else {
        $paginationHTML .= '<span class="pdd" title="পরেরটা">পরেরটা <i class="fas fa-chevron-right"></i></span>';
    }
    $paginationHTML .= '</div>';
}

 $navCatIcons = ['প্রধান খবর'=>'fa-fire','জাতীয়'=>'fa-flag','রাজনীতি'=>'fa-landmark','আন্তর্জাতিক'=>'fa-globe','অর্থনীতি'=>'fa-chart-line','খেলাধুলা'=>'fa-futbol','বিনোদন'=>'fa-film','শিক্ষা'=>'fa-graduation-cap','প্রযুক্তি'=>'fa-microchip','স্বাস্থ্য'=>'fa-heart-pulse','বিশেষ সংবাদ'=>'fa-star','লাইফস্টাইল'=>'fa-spa','ধর্ম'=>'fa-mosque','সংস্কৃতি'=>'fa-masks-theater','মতামত'=>'fa-comment-dots','ক্রাইম'=>'fa-gavel','কৃষি'=>'fa-seedling','ভ্রমণ'=>'fa-plane','চাকরি'=>'fa-briefcase','আর্কাইভ'=>'fa-clock-rotate-left'];

 $bnDays = ['Sunday'=>'রবিবার','Monday'=>'সোমবার','Tuesday'=>'মঙ্গলবার','Wednesday'=>'বুধবার','Thursday'=>'বৃহস্পতিবার','Friday'=>'শুক্রবার','Saturday'=>'শনিবার'];

 $todayStr = date('d F Y') . ', ' . date('l');

 $isLoggedIn = isset($_SESSION['user_id']);
 $loginLink = $isLoggedIn ? '?page=admin_dashboard' : '?page=admin_login';
 $loginLabel = $isLoggedIn ? 'অ্যাডমিন' : 'লগইন';

 $contactKeys = ['contact_address','contact_email_1','contact_email_2','contact_email_3','contact_phone','contact_phone_2','contact_phone_3','contact_whatsapp','contact_office_hours'];
 $contactVals = [];
try { $in = implode(",", array_fill(0, count($contactKeys), "?")); $cs = $pdo->prepare("SELECT setting_key, setting_value FROM site_settings WHERE setting_key IN ($in)"); $cs->execute($contactKeys); $csRows = $cs->fetchAll(PDO::FETCH_KEY_PAIR); foreach ($contactKeys as $ck) { $contactVals[$ck] = $csRows[$ck] ?? ""; } } catch (Exception $e) { foreach ($contactKeys as $ck) { $contactVals[$ck] = ""; } }

 $adKeys = ['ad_bottom_1_embed', 'ad_bottom_2_embed'];
 $adVals = loadSettings($pdo, $adKeys);

 $adHeaderBanner = renderAdsByPos($pdo, 'header_banner');
 $adContentTop = renderAdsByPos($pdo, 'content_top');
 $adAfter1st = renderAdsByPos($pdo, 'after_1st_para');
 $adAfter2nd = renderAdsByPos($pdo, 'after_2nd_para');
 $adAfter3rd = renderAdsByPos($pdo, 'after_3rd_para');
 $adContentMiddle = renderAdsByPos($pdo, 'content_middle');
 $adContentBottom = renderAdsByPos($pdo, 'content_bottom');
 $adSidebarTop = renderAdsByPos($pdo, 'sidebar_top');
 $adSidebarMiddle = renderAdsByPos($pdo, 'sidebar_middle');
 $adFooterBanner = renderAdsByPos($pdo, 'footer_banner');

// ====== FETCH ALL POPUP ADS (popup, popup_1, popup_2, popup_3, etc.) ======
 $popupAdsArr = [];
try {
    $stmtPop = $pdo->prepare("SELECT * FROM advertisements WHERE position LIKE 'popup%' AND is_active = 1 AND (start_date IS NULL OR start_date <= CURDATE()) AND (end_date IS NULL OR end_date >= CURDATE()) ORDER BY id DESC");
    $stmtPop->execute();
    $popupAdsArr = $stmtPop->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}
 $adPopup = '';
foreach ($popupAdsArr as $pad) { $adPopup .= renderAd($pad); }
// =========================================================================

// ====== INSTANTLY LOAD NSE DATA FROM CACHE (NO SERVER BLOCKING) ======
 $nseCacheFile = __DIR__ . '/cache_nse_stocks.json';
 $nseData = [];
if (file_exists($nseCacheFile)) { 
    $nseCached = json_decode(@file_get_contents($nseCacheFile), true); 
    if (is_array($nseCached)) $nseData = $nseCached; 
}
// =====================================================

 $placeholderImg = "data:image/svg+xml," . urlencode("<svg xmlns='http://www.w3.org/2000/svg' width='400' height='250'><rect width='400' height='250' fill='%23e8e4de'/><text x='50%25' y='50%25' dominant-baseline='middle' text-anchor='middle' fill='%23999' font-family='sans-serif' font-size='14'>ছবি</text></svg>");
 $placeholderImgSm = "data:image/svg+xml," . urlencode("<svg xmlns='http://www.w3.org/2000/svg' width='120' height='90'><rect width='120' height='90' fill='%23e8e4de'/><text x='50%25' y='50%25' dominant-baseline='middle' text-anchor='middle' fill='%23999' font-family='sans-serif' font-size='10'>ছবি</text></svg>");

 $nseItems = []; foreach ($nseData as $ni) { if (!$ni['fetched']) continue; $cls = $ni['change'] >= 0 ? 'nse-up' : 'nse-down'; $sign = $ni['change'] >= 0 ? '+' : ''; $nseItems[] = '<div class="nse-si"><span class="nse-sym">' . htmlspecialchars($ni['short']) . '</span><span class="nse-pr">' . number_format($ni['price'], 2) . '</span><span class="nse-chg ' . $cls . '">' . $sign . number_format($ni['change'], 2) . ' (' . $sign . number_format($ni['changePct'], 2) . '%)</span></div>'; }
 $nseTrackHTML = !empty($nseItems) ? implode('', $nseItems) . implode('', $nseItems) : '';

// ====== FESTIVAL LOGIC (v4: bengali_calendar.php কানেক্টেড + smart folder auto-detect) ======
// তারিখ অনুযায়ী প্রতিদিনের সঠিক লোগো + গ্রিটিং ব্যানার অটোমেটিক দেখায়।
// ⚠ প্রতি বছর শুধু নিচের তারিখগুলো আপডেট করলেই হবে (ফরম্যাট: 'YYYY-MM-DD')।
// ★ স্মার্ট ফোল্ডার ডিটেকশন (v3): "festivals" ফোল্ডারটি যেখানেই রাখুন না কেন, কোড নিজেই খুঁজে নেবে।
//    সমর্থিত লোকেশন (ক্রমানুসারে খোঁজা হয়):
//    1) uploads/festivals/              ← আদর্শ লোকেশন
//    2) festivals/                      ← সাইট রুটে সরাসরি (index.php-এর পাশে) রাখলেও চলবে
//    3) uploads/festival/ বা festival/  ← একবচন নাম হলেও চলবে
$FEST_CANDIDATES = ['uploads/festivals', 'festivals', 'uploads/festival', 'festival'];
$FEST_BASE = '';
foreach ($FEST_CANDIDATES as $__fc) {
    if (is_dir(__DIR__ . '/' . $__fc)) { $FEST_BASE = $__fc; break; }
}
$FEST_BANNER_BASE = '';
foreach ($FEST_CANDIDATES as $__fc) {
    if (is_dir(__DIR__ . '/' . $__fc . '/banners')) { $FEST_BANNER_BASE = $__fc; break; }
}
if ($FEST_BASE === '')        $FEST_BASE        = 'uploads/festivals'; // কিছু পাওয়া না গেলে আদর্শ পাথ ধরে রাখা হয়
if ($FEST_BANNER_BASE === '') $FEST_BANNER_BASE = $FEST_BASE;

// ★ v4: bengali_calendar.php কানেকশন — এই একটি ফাইলেই সব উৎসবের তারিখ ও লোগোর তালিকা থাকে।
//   ফাইলটি index.php-এর পাশে (সাইট রুটে) রাখলেই সব উৎসব অটোমেটিক কাজ করবে;
//   ফাইল না থাকলেও সমস্যা নেই — নিচের হাতে-লেখা $FESTIVAL_LOGOS তালিকা আগের মতোই চলবে।
//   (config.php-তে একই নামের ক্লাস আগে থেকে থাকলে দ্বিগুণ ঘোষণার এরর এড়াতে গার্ড লাগানো আছে)
$bengaliCalendarFile = __DIR__ . '/bengali_calendar.php';
if (file_exists($bengaliCalendarFile) && !class_exists('BengaliFestivalCalendar') && !class_exists('BengaliCalendar')) {
    ob_start();
    require_once $bengaliCalendarFile;
    ob_end_clean(); // ফাইলটি সরাসরি খুললে যে টেস্ট-আউটপুট আসে, পেজে যেন না আসে
}

// ★ v4: বাংলা তারিখ — BengaliCalendar ক্লাস পেলেই topbar-এ ইংরেজি তারিখের পাশে বাংলা তারিখ দেখাবে
$bengaliDateStr = '';
if (class_exists('BengaliCalendar')) {
    try {
        $__bnDate = BengaliCalendar::toBengaliDate();
        $bengaliDateStr = $__bnDate['formatted'] ?? '';
    } catch (Throwable $ex) { $bengaliDateStr = ''; }
}

$FESTIVAL_LOGOS = [
    // ---- দুর্গাপুজো ২০২৬ (সংশোধিত পঞ্জিকা অনুযায়ী (★ v4.1): অষ্টমী ১৯ অক্টোবর, নবমী ২০, বিজয়া দশমী ২১ — এই তারিখগুলোর অগ্রাধিকার সবার উপরে) ----
    // 'durga' => true মানে: ব্যানার ফাইল না পাওয়া গেলে জেনেরিক দুর্গাপুজো ব্যানার ফল-ব্যাক চলবে
    '2026-10-16' => ['name' => 'শুভ দুর্গাপুজো',   'logo' => 'durgapujo.png',      'banner' => 'banners/durgapujo.png', 'durga' => true],
    '2026-10-17' => ['name' => 'শুভ মহাষষ্ঠী',     'logo' => 'maha_shashthi.png',  'banner' => 'banners/shashthi.png',  'durga' => true],
    '2026-10-18' => ['name' => 'শুভ মহাসপ্তমী',    'logo' => 'maha_saptami.png',   'banner' => 'banners/saptami.png',   'durga' => true],
    '2026-10-19' => ['name' => 'শুভ মহা অষ্টমী',   'logo' => 'maha_ashtami.png',   'banner' => 'banners/ashtami.png',   'durga' => true],
    '2026-10-20' => ['name' => 'শুভ মহানবমী',      'logo' => 'maha_navami.png',    'banner' => 'banners/navami.png',    'durga' => true],
    '2026-10-21' => ['name' => 'শুভ বিজয়া দশমী',  'logo' => 'bijoya_dashami.png', 'banner' => 'banners/dashami.png',   'durga' => true],
];

// ★ v4: bengali_calendar.php-এর সব উৎসব $FESTIVAL_LOGOS-এ অটো যোগ হয়
//   (দুর্গাপুজো, কালীপুজো, লক্ষ্মীপুজো, সরস্বতীপুজো, রথযাত্রা, পহেলা বৈশাখ, বড়দিন সহ ২৫+ উৎসব;
//    হাতে-লেখা এন্ট্রি থাকলে সেটারই অগ্রাধিকার — উৎসবের নাম/লোগো bengali_calendar.php থেকেই আসে)
if (class_exists('BengaliFestivalCalendar')) {
    try {
        $__calAll = BengaliFestivalCalendar::getAllFestivals();
        foreach ($__calAll as $__cf) {
            if (empty($__cf['logo']) || empty($__cf['start']) || empty($__cf['end'])) continue;
            $__cs = strtotime($__cf['start']);
            $__ce = strtotime($__cf['end']);
            if ($__cs === false || $__ce === false || $__ce < $__cs) continue;
            $__isDurga = preg_match('/(durga|maha_|bijoya_|mahalaya)/i', (string)$__cf['logo']) === 1;
            for ($__ct = $__cs; $__ct <= $__ce; $__ct += 86400) {
                $__ck = date('Y-m-d', $__ct);
                if (isset($FESTIVAL_LOGOS[$__ck])) continue; // হাতে-লেখা এন্ট্রির অগ্রাধিকার
                $FESTIVAL_LOGOS[$__ck] = [
                    'name'   => $__cf['name'],
                    'logo'   => $__cf['logo'],
                    'banner' => 'banners/' . $__cf['logo'],
                    'durga'  => $__isDurga,
                ];
            }
        }
        unset($__calAll, $__cf, $__cs, $__ce, $__ct, $__ck, $__isDurga);
    } catch (Throwable $ex) { /* ক্যালেন্ডার ফাইলে সমস্যা থাকলেও সাইট স্বাভাবিক চলবে */ }
}

// হেল্পার: ফাইলটি সার্ভারে সত্যিই আছে কিনা যাচাই করে পাথ দেয় (না থাকলে খালি স্ট্রিং)
// ★ v5 ফিক্স-১: একই ফাইলের একাধিক কপি (uploads/festivals ও festivals) থাকলে
//   "সবচেয়ে নতুন" (filemtime) কপিটি জেতে — আগে প্রথম ফোল্ডারের পুরোনো কপিই দেখাত,
//   ফলে নতুন আপলোড করা ছবি সাইটে বদলাচ্ছিল না।
// ★ v5 ফিক্স-২: ভিন্ন নামে আপলোড করা নতুন ভ্যারিয়েন্টও অটো-ডিটেক্ট হয়
//   (যেমন maha_ashtami_new.png / ashtami_fixed.png — নামে "ashtami" থাকলেই হবে;
//    জন্মাষ্টমী (janmashtami) ইচ্ছাকৃতভাবে বাদ — ভুল উৎসবের ছবি যেন না আসে)।
$festResolve = function ($rel) use ($FEST_BASE, $FEST_BANNER_BASE, $FEST_CANDIDATES) {
    $rel = trim((string)$rel);
    if ($rel === '') return '';
    if (filter_var($rel, FILTER_VALIDATE_URL)) return $rel;
    // প্রথমে অটো-ডিটেক্ট করা ফোল্ডারে খোঁজা হয়, তারপর বাকি সম্ভাব্য লোকেশনগুলোতে
    $__bases = array_values(array_unique(array_merge(
        [$FEST_BASE, $FEST_BANNER_BASE],
        $FEST_CANDIDATES
    )));
    $__winner = '';
    $__winnerM = -1;
    foreach ($__bases as $__b) {
        if ($__b === '') continue;
        $__cand = $__b . '/' . $rel;
        if (file_exists(__DIR__ . '/' . $__cand)) {
            $__m = @filemtime(__DIR__ . '/' . $__cand) ?: 0;
            if ($__m > $__winnerM) { $__winnerM = $__m; $__winner = $__cand; }
        }
    }
    if ($__winner === '') $__winner = file_exists(__DIR__ . '/' . $rel) ? $rel : '';
    if ($__winner === '') return '';
    // ★ v5: সব ক্যান্ডিডেট ফোল্ডারে নতুন ভ্যারিয়েন্ট খোঁজা হয় — সবচেয়ে নতুন ফাইলই জেতে
    $__stem = preg_replace('/\.(png|jpe?g|gif|webp)$/i', '', basename($rel));
    if ($__stem !== 'durgapujo') {
        $__kw = preg_replace('/^(maha_|durga_|bijoya_)/i', '', $__stem);
        $__sub = dirname($rel) === '.' ? '' : '/' . dirname($rel); // ব্যানার হলে banners/ সাব-ফোল্ডারেও খোঁজা হয়
        foreach ($__bases as $__b) {
            if ($__b === '' || !is_dir(__DIR__ . '/' . $__b . $__sub)) continue;
            foreach ((glob(__DIR__ . '/' . $__b . $__sub . '/*' . $__kw . '*') ?: []) as $__f) {
                $__bn = basename($__f);
                if (!is_file($__f)) continue;
                if (stripos($__bn, 'janmashtami') !== false) continue;
                if (!preg_match('/\.(png|jpe?g|gif|webp)$/i', $__bn)) continue;
                $__m = @filemtime($__f) ?: 0;
                if ($__m > $__winnerM) {
                    $__winnerM = $__m;
                    $__winner  = $__b . $__sub . '/' . $__bn;
                }
            }
        }
    }
    return $__winner;
};

// ★ v5: ব্রাউজার-ক্যাশ বাস্টার — একই নামে ছবি রিপ্লেস করলে শুধু রিফ্রেশেই নতুন ছবি
// দেখাবে (আগে ব্রাউজার পুরোনো ক্যাশ-করা ছবিই দেখাত, Ctrl+F5ও অনেক সময় লাগত)।
$festUrl = function ($p) {
    $p = trim((string)$p);
    if ($p === '' || filter_var($p, FILTER_VALIDATE_URL)) return $p;
    $m = @filemtime(__DIR__ . '/' . $p);
    return $m ? $p . '?v=' . $m : $p;
};

// অ্যাডমিন কাস্টম সেটিংস (ডাটাবেস)
$customVals = loadSettings($pdo, ['festival_logo_img', 'festival_logo_text']);
$custom_img = $customVals['festival_logo_img'] ?? '';
$custom_text = $customVals['festival_logo_text'] ?? '';

// আজকের তারিখ মিলিয়ে দেখুন (উপরে Asia/Kolkata টাইমজোন সেট করা আছে)
$activeEvent = $FESTIVAL_LOGOS[date('Y-m-d')] ?? null;

// ফল-ব্যাক: কনফিগ.php-তে পুরোনো BengaliFestivalCalendar ক্লাস থাকলে সেটিও কাজ করবে
if (!$activeEvent && class_exists('BengaliFestivalCalendar')) {
    $legacyEvent = BengaliFestivalCalendar::getActiveFestival();
    if (!empty($legacyEvent) && !empty($legacyEvent['logo'])) {
        $activeEvent = [
            'name'   => $legacyEvent['name'],
            'logo'   => $legacyEvent['logo'],
            'banner' => '',
        ];
    }
}

$festival_logo_img = '';
$festival_logo_text = '';
$festival_banner_img = '';
$hasFestivalLogo = false;

if ($activeEvent) {
    // দিনের লোগো না পাওয়া গেলে জেনেরিক দুর্গাপুজো লোগো — সেটিও না পেলে টেক্সট ফল-ব্যাক
    $festival_logo_img = $festResolve($activeEvent['logo']);
    if ($festival_logo_img === '') $festival_logo_img = $festResolve('durgapujo.png');
    $festival_logo_text = $activeEvent['name'];
    // দিনের ব্যানার না পাওয়া গেলে জেনেরিক ব্যানার ফল-ব্যাক
    $festival_banner_img = $festResolve($activeEvent['banner']);
    // ★ v4: শুধু দুর্গাপুজো-সেটের দিনে ব্যানার না পাওয়া গেলে জেনেরিক দুর্গাপুজো ব্যানার দেখাবে;
    //   অন্য উৎসবে (কালীপুজো, বড়দিন ইত্যাদি) ভুল দিনের ব্যানার দেখানো হবে না — ব্যানার বাদ থাকবে।
    if ($festival_banner_img === '' && !empty($activeEvent['durga'])) {
        $festival_banner_img = $festResolve('banners/durgapujo.png');
    }
    $hasFestivalLogo = true;
}

// অ্যাডমিন কাস্টম ইমেজ — ফাইল/URL বৈধ হলে তবেই অটোমেটিক লোগোর বদলে দেখাবে।
// ★ নতুন ফিক্স: ডাটাবেসে পুরোনো/ভাঙা পাথ সেট থাকলে সেটিকে উপেক্ষা করে
//   অটোমেটিক দুর্গাপুজো লোগোই দেখাবে (আগে এখানেই ছবি হারিয়ে যাচ্ছিল)।
if (!empty($custom_img)) {
    $resolvedCustomImg = $festResolve($custom_img);
    if ($resolvedCustomImg !== '') {
        $festival_logo_img = $resolvedCustomImg;
        $hasFestivalLogo = true;
    }
}
if (!empty($custom_text)) {
    $festival_logo_text = $custom_text;
    if (!$activeEvent) $hasFestivalLogo = true;
}
// ==============================================================
?>
<?php
// Prewarm all news translations in parallel before rendering.
// After this call, bn_to_en() during rendering hits cache = instant.
if (function_exists('prewarm_all_news_translations')) {
    prewarm_all_news_translations();
}
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($SITE_LANG) ?>" dir="ltr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title><?= htmlspecialchars($seo['title']) ?></title>
<meta name="description" content="<?= htmlspecialchars($seo['description']) ?>">
<meta name="robots" content="<?= $seo['robots'] ?>">
<link rel="canonical" href="<?= htmlspecialchars($canonicalUrl) ?>">
<meta property="og:title" content="<?= htmlspecialchars($seo['title']) ?>">
<meta property="og:description" content="<?= htmlspecialchars($seo['description']) ?>">
<meta property="og:image" content="<?= htmlspecialchars($seo['image']) ?>">
<meta property="og:url" content="<?= htmlspecialchars($canonicalUrl) ?>">
<meta property="og:locale" content="<?= ($SITE_LANG === 'en') ? 'en_US' : 'bn_BD' ?>">
<meta name="twitter:card" content="summary_large_image">

<!-- PERFORMANCE OPTIMIZATIONS: Preconnect & Preload -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="preconnect" href="https://cdnjs.cloudflare.com">
<link rel="preconnect" href="https://query1.finance.yahoo.com">
<link rel="preconnect" href="https://translate.google.com">
<link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@300;400;500;600;700&family=Noto+Serif+Bengali:wght@400;600;700;900&display=swap" rel="stylesheet">
<link rel="preload" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" as="style" onload="this.onload=null;this.rel='stylesheet'">
<noscript><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"></noscript>
<!-- ★ QR Code JS library (pure client-side, no external image API needed) -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>

<style>
:root{--red:#B71C1C;--red-dark:#7F0000;--gold:#D4950A;--bg:#F4F1EB;--fg:#1A1A1A;--muted:#666;--card:#FFF;--border:#DDD5C8;--nav-bg:#1A1A1A;--sidebar-w:260px}
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:'Hind Siliguri',sans-serif;background:var(--bg);color:var(--fg);line-height:1.6;position:relative;top:0}
body.top-margin { top: 0px !important; }
a{color:inherit;text-decoration:none}img{max-width:100%;display:block}
.kol-topbar{background:var(--red);color:#fff;padding:6px 0;font-size:12px;border-bottom:1px solid rgba(0,0,0,.2)}
.kol-topbar .container{display:grid;grid-template-columns:1fr auto 1fr;align-items:center;gap:8px;max-width:100%;padding:0 12px 0 0}
.kol-topbar .tl{display:flex;align-items:center;gap:10px;flex:1;min-width:0;margin-left:0;padding-left:0}
.kol-topbar .tr{display:flex;align-items:center;gap:8px;padding-right:12px;justify-content:flex-end}
.kol-topbar .clock{font-family:monospace;font-size:13px;color:var(--gold);font-weight:700;letter-spacing:.5px;min-width:90px;display:inline-flex;align-items:center;justify-content:center;margin-left:12px;padding:3px 10px;background:var(--red-dark);border:1px solid rgba(212,149,10,.3);border-radius:4px;height:24px}
.kol-topbar .date{color:rgba(255,255,255,.85);font-size:12px;border-left:1px solid rgba(255,255,255,.2);padding-left:12px}
.kol-topbar .date i{margin-right:4px;opacity:.7}
.kol-topbar .kol-epaper{justify-self:center;display:inline-flex;align-items:center;gap:6px;height:24px;padding:0 14px;border-radius:20px;background:rgba(0,0,0,.22);border:1px solid rgba(255,255,255,.28);color:#fff;font-size:12px;font-weight:600;text-decoration:none;transition:all .2s}
.kol-topbar .kol-epaper i{color:var(--gold);font-size:11px}
.kol-topbar .kol-epaper:hover{background:#fff;color:var(--red);border-color:#fff}
.kol-si{display:inline-flex;align-items:center;justify-content:center;width:24px;height:24px;border-radius:50%;background:rgba(0,0,0,.2);color:#fff;font-size:10px;transition:all .2s}
.kol-si:hover{background:rgba(255,255,255,.3);transform:translateY(-1px)}
.kol-si.si-fb:hover{background:#1877F2}.kol-si.si-tw:hover{background:#000}.kol-si.si-yt:hover{background:#FF0000}.kol-si.si-ig:hover{background:linear-gradient(45deg,#f09433,#dc2743,#bc1888)}.kol-si.si-tg:hover{background:#0088cc}
.kol-login{font-family:'Hind Siliguri',sans-serif;background:var(--red);color:#fff;border:none;padding:6px 14px;border-radius:4px;cursor:pointer;font-size:12px;font-weight:600;transition:all .2s}
.kol-login:hover{background:var(--red-dark)}
/* ====== HAMBURGER MENU (header topbar — admin option inside) ====== */
.ham-menu{position:relative;margin-right:4px}
.ham-btn{display:flex;align-items:center;justify-content:center;width:30px;height:26px;border-radius:5px;background:rgba(255,255,255,.1);color:#fff;border:1px solid rgba(255,255,255,.2);cursor:pointer;font-size:14px;transition:all .2s;font-family:inherit}
.ham-btn:hover{background:rgba(255,255,255,.2);border-color:rgba(255,255,255,.4)}
.ham-btn.open{background:var(--gold);color:#000;border-color:var(--gold)}
.ham-btn .ham-bars{display:inline-flex;flex-direction:column;gap:3px}
.ham-btn .ham-bars span{display:block;width:16px;height:2px;background:currentColor;border-radius:1px;transition:all .2s}
.ham-btn.open .ham-bars span:nth-child(1){transform:translateY(5px) rotate(45deg)}
.ham-btn.open .ham-bars span:nth-child(2){opacity:0}
.ham-btn.open .ham-bars span:nth-child(3){transform:translateY(-5px) rotate(-45deg)}
.ham-dropdown{display:none;position:absolute;top:100%;right:0;margin-top:6px;background:#fff;border-radius:8px;box-shadow:0 8px 24px rgba(0,0,0,.25);overflow:hidden;z-index:1000;min-width:170px;border:1px solid rgba(0,0,0,.08);animation:hamSlide .15s ease}
@keyframes hamSlide{from{opacity:0;transform:translateY(-6px)}to{opacity:1;transform:translateY(0)}}
.ham-dropdown.open{display:block}
.ham-item{display:flex;align-items:center;gap:10px;padding:11px 16px;font-size:13px;color:#333;text-decoration:none;transition:background .15s, color .15s;white-space:nowrap;font-weight:600;border-bottom:1px solid #f0f0f0}
.ham-item:last-child{border-bottom:none}
.ham-item:hover{background:#fdf2f2;color:var(--red)}
.ham-item i{color:var(--red);font-size:13px;width:16px;text-align:center;flex-shrink:0}
.ham-item .ham-sub{font-size:10px;color:#999;font-weight:400;margin-left:auto}

.lang-switcher{position:relative;margin-right:8px}
.lang-btn{display:flex;align-items:center;gap:5px;background:rgba(255,255,255,.1);color:#fff;padding:4px 10px;border-radius:4px;font-size:11px;font-weight:600;cursor:pointer;border:none;transition:all .2s;font-family:inherit}
.lang-btn:hover{background:rgba(255,255,255,.2)}
.lang-btn i.fa-globe{font-size:11px}
.lang-btn i.fa-chevron-down{font-size:7px;transition:transform .2s}
.lang-btn.open i.fa-chevron-down{transform:rotate(180deg)}
.lang-dropdown{display:none;position:absolute;top:100%;right:0;margin-top:5px;background:#fff;border-radius:5px;box-shadow:0 5px 15px rgba(0,0,0,.2);overflow:hidden;z-index:1000;min-width:100px}
.lang-dropdown.open{display:block}
.lang-dropdown a{display:block;padding:8px 15px;font-size:12px;color:#333;text-decoration:none;transition:background .2s}
.lang-dropdown a:hover{background:#f0f0f0}

/* ====== HEADER WITH DYNAMIC PENDULUM LOGO ====== */
.kol-header{text-align:center;padding:30px 0 15px;border-bottom:3px solid var(--red);background:#fff;position:relative;overflow:visible}
.kol-header .container{position:relative;display:flex;align-items:center;justify-content:center;min-height:120px}
.header-content{position:relative;z-index:1;text-align:center;flex:1}
.header-content.has-logo{padding-left:200px /* Pushes text right to prevent overlap */}
.header-content.no-logo{padding-left:0}
.kol-header h1{font-family:'Noto Serif Bengali',serif;font-weight:900;font-size:clamp(28px,5vw,48px);color:var(--red);letter-spacing:3px;line-height:1.1}
.kol-header .tagline{font-size:12px;color:var(--muted);letter-spacing:4px;text-transform:uppercase;margin-top:2px}

.logo-pendulum{position:absolute;top:-15px;left:20px;display:flex;flex-direction:column;align-items:center;transform-origin:top center;animation:swing 3s ease-in-out infinite alternate;z-index:10}
.pendulum-string{width:2px;height:20px;background:#777;margin-bottom:-2px}
.logo-box{width:170px;height:120px;background:#fff;border:4px solid var(--red);box-shadow:0 5px 15px rgba(0,0,0,.2);overflow:hidden;border-radius:8px;display:flex;justify-content:center;align-items:center}
.festival-logo-img{width:100%;height:100%;object-fit:contain;background:#fff;padding:6px}
.festival-logo-text{font-family:'Noto Serif Bengali',serif;color:var(--red);font-weight:700;font-size:16px;text-align:center;padding:5px}
/* ====== FESTIVAL GREETING BANNER (transparent Bengali text art) ====== */
.festival-greeting{display:flex;justify-content:center;align-items:center;background:linear-gradient(180deg,#FFFDF7 0%,#F8F0DC 100%);border-bottom:2px solid var(--gold);position:relative;padding:14px 20px}
.festival-greeting img{max-width:min(560px,86vw);height:auto;filter:drop-shadow(0 2px 4px rgba(127,0,0,.15))}
.festival-greeting .fg-close{position:absolute;top:4px;right:10px;background:none;border:none;font-size:22px;color:var(--muted);cursor:pointer;line-height:1;padding:2px 6px}
.festival-greeting .fg-close:hover{color:var(--red)}

@keyframes swing {
    0% { transform: rotate(-12deg); }
    100% { transform: rotate(12deg); }
}
/* ================================================== */

.kol-nav{background:var(--nav-bg);position:sticky;top:0;z-index:100;border-bottom:2px solid var(--red)}
.kol-nav .container{display:flex;align-items:stretch;overflow-x:auto;scrollbar-width:none}
.kol-nav .container::-webkit-scrollbar{display:none}
.kn-link{color:#ccc;padding:12px 14px;font-size:12.5px;font-weight:600;white-space:nowrap;transition:all .2s;border-bottom:2px solid transparent;display:flex;align-items:center;gap:6px;flex-shrink:0}
.kn-link i{font-size:11px;opacity:.4;transition:opacity .2s}
.kn-link:hover{color:var(--gold);background:rgba(255,255,255,.04);border-bottom-color:rgba(212,149,67,.3)}
.kn-link:hover i{opacity:1}
.kn-link.active{color:var(--gold);background:rgba(212,149,67,.08);border-bottom-color:var(--gold)}
.kn-link.active i{opacity:1}
.kn-home{color:#fff!important;font-weight:700!important}
.kn-home i{font-size:13px;opacity:.9!important}
.kn-sep{width:1px;background:rgba(255,255,255,.08);flex-shrink:0;margin:10px 2px}
.kn-inline{position:relative;flex-shrink:0;display:inline-flex;align-items:stretch}
.kn-inline .kn-link{padding-right:6px}
.kn-inline .kn-arrow{font-size:7px;opacity:.4;cursor:pointer;padding:4px 8px 4px 4px;transition:all .2s;color:#ccc;display:flex;align-items:center}
.kn-inline .kn-arrow:hover{opacity:1;color:var(--gold)}
.kn-inline.open .kn-arrow{transform:rotate(180deg);opacity:1;color:var(--gold)}
.kn-drop{display:none;position:fixed;min-width:220px;background:var(--nav-bg);border:1px solid rgba(255,255,255,.12);border-top:2px solid var(--gold);border-radius:0 0 6px 6px;box-shadow:0 10px 30px rgba(0,0,0,.7);z-index:10000;padding:4px 0;animation:kdSlide .15s ease}
.kn-inline.open .kn-drop{display:block}
@keyframes kdSlide{from{opacity:0;transform:translateY(-4px)}to{opacity:1;transform:translateY(0)}}
.kn-drop-link{display:flex;align-items:center;gap:6px;padding:9px 14px;font-size:12px;color:rgba(255,255,255,.6);transition:all .15s}
.kn-drop-link:hover{color:var(--gold);background:rgba(212,149,67,.1);padding-left:20px}
.kn-drop-link.active{color:var(--gold);background:rgba(212,149,67,.12)}
.kn-drop-link .kn-dc{font-size:9px;color:#fff;background:var(--red);padding:0;height:13px;width:13px;border-radius:50%;margin-left:auto;font-weight:700;display:inline-flex;align-items:center;justify-content:center;white-space:nowrap;vertical-align:middle;flex-shrink:0;line-height:1;box-sizing:border-box;overflow:hidden}
.kn-drop-all{padding:9px 14px;font-size:11.5px;font-weight:600;color:var(--gold);border-top:1px solid rgba(255,255,255,.08);margin-top:3px;cursor:pointer;transition:background .15s;display:block}
.kn-drop-all:hover{background:rgba(212,149,67,.1)}
.kn-more-btn{color:#ccc;padding:12px 12px;font-size:12px;font-weight:600;white-space:nowrap;transition:all .2s;display:inline-flex;align-items:center;gap:6px;cursor:pointer;background:none;border:none;font-family:inherit;border-bottom:2px solid transparent;flex-shrink:0}
.kn-more-btn i.fa-th{font-size:11px;opacity:.5}
.kn-more-btn i.fa-chevron-down{font-size:8px;opacity:.3;transition:transform .2s}
.kn-more-btn:hover{color:var(--gold);background:rgba(255,255,255,.04)}
.kn-more-btn:hover i{opacity:1}
.kn-more-btn:hover i.fa-chevron-down{transform:rotate(180deg)}
.kn-more-btn.is-active{color:var(--gold);border-bottom-color:var(--gold)}
.kn-panel{display:none;position:absolute;top:calc(100% + 2px);right:120px;min-width:320px;max-width:380px;max-height:70vh;overflow-y:auto;background:var(--nav-bg);border:1px solid rgba(255,255,255,.1);border-top:2px solid var(--gold);border-radius:0 0 8px 8px;box-shadow:0 8px 24px rgba(0,0,0,.6);z-index:999;padding:6px 0;scrollbar-width:4px}
.kn-panel::-webkit-scrollbar{width:4px}.kn-panel::-webkit-scrollbar-thumb{background:rgba(255,255,255,.1);border-radius:2px}
.kn-panel.open{display:block;animation:kdSlide .15s ease}
.kn-pl-link{display:flex;align-items:center;gap:8px;padding:9px 14px;font-size:12.5px;font-weight:500;color:#ccc;transition:all .15s;position:relative;cursor:pointer}
.kn-pl-link:hover{background:rgba(255,255,255,.04);color:var(--gold)}
.kn-pl-link.active{color:var(--gold);background:rgba(212,149,67,.08)}
.kn-pl-link .kpi{width:28px;height:28px;display:flex;align-items:center;justify-content:center;background:rgba(255,255,255,.06);border-radius:5px;font-size:11px;color:#aaa;flex-shrink:0;transition:all .15s}
.kn-pl-link:hover .kpi{background:rgba(212,149,67,.15);color:var(--gold)}
.kn-pl-link .kpn{flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:inherit;text-decoration:none}
.kn-pl-link.has-psubs{padding-right:44px}
.kpc{font-size:9px;color:#fff;background:var(--red);padding:0;height:13px;width:13px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;white-space:nowrap;vertical-align:middle;font-weight:700;flex-shrink:0;line-height:1;box-sizing:border-box;overflow:hidden}
.kn-pl-link.has-psubs .kpc{margin-right:0}
.kn-sub-tog{position:absolute;right:6px;top:50%;transform:translateY(-50%);width:30px;height:30px;display:flex;align-items:center;justify-content:center;background:rgba(212,149,67,.2);border:1px solid rgba(212,149,67,.35);color:var(--gold);font-size:10px;cursor:pointer;border-radius:5px;transition:all .2s;z-index:20}
.kn-sub-tog:hover{background:rgba(212,149,67,.4);transform:translateY(-50%) scale(1.1)}
.kn-sub-tog.open{background:var(--gold);color:#000;border-color:var(--gold)}
.kn-sub-tog i{transition:transform .3s}.kn-sub-tog.open i{transform:rotate(180deg)}
.kn-subs{display:none;padding:4px 0;border-top:1px solid rgba(255,255,255,.06);margin:0 8px 4px;background:rgba(0,0,0,.25);border-radius:0 0 5px 5px}
.kn-subs.open{display:block}
.kn-sub-link{display:flex;align-items:center;gap:6px;padding:7px 14px 7px 42px;font-size:11.5px;color:rgba(255,255,255,.5);transition:all .15s;position:relative}
.kn-sub-link::before{content:'';position:absolute;left:30px;top:50%;transform:translateY(-50%);width:5px;height:5px;border-radius:50%;background:rgba(255,255,255,.15);transition:all .15s}
.kn-sub-link:hover{color:var(--gold);background:rgba(212,149,67,.06)}
.kn-sub-link:hover::before{background:var(--gold);left:34px;box-shadow:0 0 6px rgba(212,149,67,.5)}
.kn-sub-link.active{color:var(--gold);background:rgba(212,149,67,.1)}
.kn-sub-link.active::before{background:var(--gold);box-shadow:0 0 6px rgba(212,149,67,.5)}
.kn-sub-link .ksn{flex:1}
.kn-sub-link .ksc{font-size:9px;color:#fff;background:var(--red);padding:0;height:13px;width:13px;border-radius:50%;font-weight:700;display:inline-flex;align-items:center;justify-content:center;white-space:nowrap;vertical-align:middle;flex-shrink:0;line-height:1;box-sizing:border-box;overflow:hidden}
.kn-search{margin-left:auto;display:flex;align-items:center;flex-shrink:0}
.kn-search form{display:flex;align-items:center;background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.08);border-radius:4px;height:32px;margin:6px 10px 6px 4px;overflow:hidden;transition:all .2s}
.kn-search form:focus-within{border-color:rgba(212,149,67,.4);background:rgba(255,255,255,.06)}
.kn-search input{width:120px;padding:0 8px;height:100%;border:none;background:transparent;color:#ddd;font-size:12px;font-family:inherit;outline:none;transition:width .3s}
.kn-search input::placeholder{color:rgba(255,255,255,.2);font-size:11px}
.kn-search input:focus{width:160px;color:#fff}
.kn-search button{display:flex;align-items:center;justify-content:center;width:30px;height:100%;background:transparent;color:rgba(255,255,255,.3);border:none;border-left:1px solid rgba(255,255,255,.08);cursor:pointer;transition:color .2s}
.kn-search button:hover{color:var(--gold)}
.container{max-width:1200px;margin:0 auto;padding:0 12px}
.kol-layout{display:grid;grid-template-columns:var(--sidebar-w) 1fr;gap:16px;align-items:start}
.kol-layout.sb-hidden{grid-template-columns:minmax(0,0px) 1fr;gap:0}
.kol-sidebar{position:sticky;top:72px;max-height:calc(100vh - 72px);overflow-y:auto;scrollbar-width:3px;transition:max-height .4s,opacity .4s;min-width:0}
.kol-sidebar::-webkit-scrollbar{width:3px}.kol-sidebar::-webkit-scrollbar-thumb{background:#ccc;border-radius:2px}
.sb-close{display:flex;align-items:center;justify-content:center;gap:6px;width:100%;padding:8px 12px;background:var(--bg);border-bottom:1px solid var(--border);color:var(--muted);font-size:11px;font-weight:600;cursor:pointer;transition:all .15s;border-radius:6px 6px 0 0;margin:-1px -1px 0 -1px}
.sb-close:hover{background:var(--red);color:#fff}
.sb-close i{font-size:10px}
.kol-main{min-width:0;overflow:hidden}
/* ====== DESKTOP ONLY: both panels shift outward toward viewport edges ====== */
@media(min-width:1025px){.kol-sidebar{margin-left:-20px}.kol-main{margin-right:-20px}.kol-layout.sb-hidden .kol-sidebar{visibility:hidden;height:0;max-height:0;padding:0;overflow:hidden;pointer-events:none}}
.ad-bottom-sec{margin:24px 0;display:flex;flex-wrap:wrap;gap:16px;justify-content:center}
.ad-bottom-sec .ad-block{flex:1;min-width:300px;max-width:728px;background:var(--card);border:1px solid var(--border);border-radius:6px;overflow:hidden;text-align:center;margin-bottom:0}
.ad-block .ad-label{font-size:10px;color:var(--muted);text-transform:uppercase;letter-spacing:1px;padding:5px 0;background:var(--bg);border-bottom:1px solid var(--border)}
.ad-block .ad-content{padding:15px;min-height:100px;display:flex;align-items:center;justify-content:center;flex-direction:column}
.ad-block .ad-content img{max-width:100%;height:auto;border-radius:4px}
.ad-wrapper{margin:15px auto;text-align:center;max-width:100%;overflow:hidden}
.ad-wrapper img{max-width:100%;height:auto;border-radius:8px}
.ad-label{font-size:10px;color:#999;text-transform:uppercase;letter-spacing:1px;margin-bottom:5px}
.sb-block{background:var(--card);border:1px solid var(--border);border-radius:6px;margin-bottom:12px;overflow:hidden}
.sb-block h3{font-family:'Noto Serif Bengali',serif;font-size:14px;font-weight:700;color:var(--red);padding:10px 12px 8px;border-bottom:2px solid var(--red);display:flex;align-items:center;gap:6px}
.sb-block h3 i{font-size:12px}
/* ★ FIX v7.26: Categories panel বাম দিকে সরানো হয়েছে — list-এর padding কমানো হয়েছে
   যাতে panel-টি সাইডবারের পুরো প্রস্থ ব্যবহার করে এবং কন্টেন্ট বামে চলে আসে। */
.sb-cat-list{list-style:none;padding:0;margin:0}
.sb-ci{position:relative}
.sb-ci a{display:flex;align-items:center;gap:8px;padding:8px 12px;border-radius:0;font-size:12.5px;font-weight:500;color:var(--fg);transition:all .15s;text-decoration:none;border-left:3px solid transparent}
/* ★ আগে has-subs আইটেমে padding-right:32px ছিল (chevron-এর জন্য), যা ব্যাজের
   ডান-প্রান্তিক অবস্থান পরিবর্তন করত — তাই has-subs ও সাধারণ আইটেমের ব্যাজ আলাদা
   উল্লম্ব রেখায় পড়ত। এখন chevron absolute positioned (right:4px), তাই এই
   extra padding সরানো হয়েছে — সব ব্যাজ এখন একই ডান-প্রান্তে, এক সোজা রেখায়। */
.sb-ci.has-subs a{padding-right:12px}
.sb-ci a:hover,.sb-ci a.active{background:rgba(183,28,28,.06);color:var(--red);border-left-color:var(--red)}
.sb-ci a i{width:24px;height:24px;display:flex;align-items:center;justify-content:center;background:rgba(183,28,28,.08);border-radius:4px;font-size:10px;color:var(--red);flex-shrink:0}
/* ★ "ekta line" fix: প্রতিটি ক্যাটাগরি আইটেম (icon + name + badge) সবসময়
   এক লাইনে থাকবে — নাম দীর্ঘ হলে ellipsis (...) দিয়ে ছোট হবে, ব্যাজ
   ডানদিকে একই সারিতে aligned থাকবে। কখনো wrap/double-line হবে না। */
.sb-ci a span{flex:1;min-width:0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
/* ★ সব ব্যাজ (sb-cc, sb-unread, ssc) একই ডান-প্রান্তিক অবস্থান —
   যাতে সংখ্যাগুলো এক সোজা উল্লম্ব রেখায় (vertical line) সাজে।
   ★ সংখ্যা একটু বড় করা হয়েছে: ব্যাজ 18px গোল + font-size 12px
   (আগে 14px গোল + 10px ছিল — সংখ্যা ছোট দেখাত)। */
.sb-cc{font-size:12px;color:#fff;background:var(--red);padding:0;height:18px;width:18px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;white-space:nowrap;vertical-align:middle;font-weight:700;flex-shrink:0;line-height:1;margin-left:auto;box-sizing:border-box;overflow:hidden}
/* ★ Unread/new news badge — সম্পূর্ণ গোলাকার (perfect circle), pulsing red.
   fixed width=height=18px + border-radius:50% → সংখ্যা যতই বড় হোক না কেন গোল থাকবে।
   ★ সংখ্যা বড় করা হয়েছে: font-size 12px (আগে 10px)। */
.sb-unread{font-size:12px;color:#fff;background:linear-gradient(135deg,#e53935,#b71c1c);padding:0;height:18px;width:18px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;white-space:nowrap;vertical-align:middle;font-weight:800;flex-shrink:0;line-height:1;box-shadow:0 1px 4px rgba(183,28,28,.5);animation:sbUnreadPulse 1.8s ease-in-out infinite;border:1px solid #fff;margin-left:auto;box-sizing:border-box;overflow:hidden}
/* ★ "ekta column" fix: সব ব্যাজ (sb-cc ও sb-unread) একই উল্লম্ব রেখায়।
   আসল সমস্যা ছিল ২টো:
   ১) ওপরের `.sb-ci a span{flex:1}` নিয়মটি ব্যাজের span-এও প্রযোজ্য হয়ে
      যাচ্ছিল — এই নিয়মের specificity বেশি হওয়ায় ব্যাজের width:18px আর
      flex-shrink:0 কাজ করত না, flex-basis:0% হয়ে যেত। ফলে ব্যাজ flex-item
      হয়ে অনুভূমিকভাবে প্রসারিত (লম্বা ডিম্বাকৃতি/oval) হয়ে যাচ্ছিল এবং
      প্রতি সারিতে প্রস্থ-অবস্থান বদলে যাচ্ছিল। flex:0 0 auto দিলে ব্যাজ
      সবসময় 18px-এর গোল থাকবে।
   ২) আগে শুধু has-subs আইটেমে margin-right:30px ছিল — chevron-সহ ও
      chevron-ছাড়া আইটেমের ব্যাজ দুই আলাদা উল্লম্ব রেখায় পড়ত। এখন সব
      আইটেমেই একই margin-right:30px — সব ব্যাজ এক সোজা কলামে বসবে, আর
      has-subs আইটেমে chevron (absolute, right:4px) তার ঠিক ডান পাশে
      নিজের আলাদা কলামে থাকবে — overlap হবে না। */
.sb-ci a .sb-cc,.sb-ci a .sb-unread{flex:0 0 auto;margin-right:30px}
@keyframes sbUnreadPulse{0%,100%{box-shadow:0 2px 6px rgba(183,28,28,.5),0 0 0 0 rgba(229,57,53,.55)}50%{box-shadow:0 3px 10px rgba(183,28,28,.65),0 0 0 6px rgba(229,57,53,0)}}
.sb-st{position:absolute;right:4px;top:50%;transform:translateY(-50%);width:26px;height:26px;display:flex;align-items:center;justify-content:center;background:rgba(183,28,28,.08);border:1px solid rgba(183,28,28,.15);color:var(--red);font-size:8px;cursor:pointer;border-radius:4px;transition:all .2s;z-index:20}
.sb-st:hover{background:rgba(183,28,28,.18);transform:translateY(-50%) scale(1.05)}
.sb-st.open{background:var(--red);color:#fff;border-color:var(--red)}
.sb-st i{transition:transform .3s}.sb-st.open i{transform:rotate(180deg)}
.sb-sl{display:none;list-style:none;padding:2px 0 2px 10px;margin:0 0 4px 18px;border-left:2px solid var(--border)}
.sb-sl.open{display:block}
.sb-si a{display:flex;align-items:center;gap:5px;padding:5px 8px;border-radius:4px;font-size:11.5px;color:var(--muted);transition:all .15s;text-decoration:none;min-width:0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.sb-si a:hover,.sb-si a.active{background:rgba(183,28,28,.06);color:var(--red)}
.sb-si a i{font-size:7px;opacity:.4;width:10px;text-align:center;flex-shrink:0}
.sb-si a .ssn{flex:1;min-width:0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.sb-si a:hover i{opacity:1}
/* ★ সাব-ক্যাটাগরির ব্যাজও একই নিয়মে বড় করা হয়েছে: 16px গোল + font-size 11px
   (আগে 13px গোল + 9px) — মূল ক্যাটাগরির ব্যাজের সাথে সামঞ্জস্য রাখতে। */
.sb-si .ssc{font-size:11px;color:#fff;background:var(--red);padding:0;height:16px;width:16px;border-radius:50%;margin-left:auto;font-weight:700;display:inline-flex;align-items:center;justify-content:center;white-space:nowrap;vertical-align:middle;flex-shrink:0;line-height:1;box-sizing:border-box;overflow:hidden}
.pop-item{display:flex;gap:10px;padding:8px 0;border-bottom:1px solid var(--border);cursor:pointer;transition:background .15s;border-radius:4px;padding-left:4px}
.pop-item:hover{background:rgba(183,28,28,.04)}
.pop-item:last-child{border-bottom:none}
.pop-item img{width:58px;height:44px;object-fit:cover;border-radius:3px;flex-shrink:0}
.pop-item .pi-info{flex:1;min-width:0}
.pop-item .pi-t{font-size:12px;font-weight:600;line-height:1.4;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.pop-item .pi-m{font-size:10px;color:var(--muted);margin-top:2px}
.tag-pill{display:inline-flex;align-items:center;gap:3px;padding:3px 10px;border-radius:16px;background:rgba(183,28,28,.06);color:var(--red);font-size:11px;font-weight:600;transition:all .15s;line-height:1.5}
.tag-pill:hover{background:var(--red);color:#fff}
.tag-pill i{font-size:8px}
.cat-panel-sec{margin-bottom:28px}
.cat-panel-head{display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;border-bottom:2px solid var(--red);padding-bottom:8px}
.cat-panel-title{font-family:'Noto Serif Bengali',serif;font-size:18px;font-weight:700;color:var(--fg);display:flex;align-items:center;gap:8px;margin:0}
.cat-panel-title i{font-size:14px}
.cat-panel-all{font-size:12px;font-weight:600;color:var(--red);text-decoration:none;transition:all .2s;display:flex;align-items:center;gap:4px}
.cat-panel-all:hover{color:var(--red-dark);gap:6px}
.cat-panel-row{display:grid;grid-template-columns:repeat(5,1fr);gap:12px}
.cat-panel-card{background:var(--card);border:1px solid var(--border);border-radius:6px;overflow:hidden;transition:all .25s;cursor:pointer;text-decoration:none;color:inherit;border-top:3px solid transparent}
.cat-panel-card:hover{transform:translateY(-4px);box-shadow:0 8px 24px rgba(0,0,0,.12);border-top-color:var(--red)}
.cpc-img{height:120px;overflow:hidden}
.cpc-img img{width:100%;height:100%;object-fit:cover;transition:transform .4s}
.cat-panel-card:hover .cpc-img img{transform:scale(1.08)}
.cpc-body{padding:10px 16px 12px}
.cpc-body h3{font-size:13px;font-weight:600;line-height:1.4;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;color:var(--fg)}
.cpc-time{font-size:11px;color:var(--muted);margin-top:6px;display:flex;flex-direction:column-reverse;align-items:flex-start;gap:4px}
.cpc-time i{font-size:10px}
.feat-section{margin-bottom:32px}
.feat-grid{display:grid;grid-template-columns:1.5fr 1fr;gap:12px;align-items:stretch}
/* ====== AUTHOR BYLINE on featured news cards (overlay on image) ====== */
.feat-author{display:inline-flex;align-items:center;gap:6px;margin:2px 0 0 0;padding:5px 12px 5px 5px;background:rgba(183,28,28,.06);border:1px solid rgba(183,28,28,.25);border-radius:18px;color:var(--red);font-family:'Hind Siliguri',sans-serif;font-size:12px;font-weight:600;letter-spacing:.2px;max-width:fit-content;line-height:1.4}
.feat-author .fa-icon{display:inline-flex;align-items:center;justify-content:center;width:18px;height:18px;border-radius:50%;background:var(--red);color:#fff;font-size:9px;flex-shrink:0;box-shadow:0 2px 6px rgba(183,28,28,.25)}
.feat-author .fa-label{font-size:10px;color:rgba(255,255,255,.85);font-weight:500;text-transform:uppercase;letter-spacing:.4px}
.feat-author .fa-divider{display:inline-block;width:1px;height:14px;background:rgba(255,255,255,.4);margin:0 2px}
.feat-author .fa-name{font-family:'Noto Serif Bengali',serif;font-size:13px;font-weight:700;color:var(--red);letter-spacing:.3px}
.feat-main{position:relative;display:flex;flex-direction:column;border-radius:8px;overflow:hidden;cursor:pointer;min-height:380px;background:var(--card);border:1px solid var(--border);transition:box-shadow .25s,transform .25s}.feat-main:hover{box-shadow:0 8px 24px rgba(0,0,0,.12);transform:translateY(-4px)}.feat-main .feat-img{width:100%;flex:1;flex-shrink:1;overflow:hidden;background:#1a1a1a;position:relative;min-height:280px}.feat-main .feat-img img{width:100%;height:100%;object-fit:cover;transition:transform .5s ease}.feat-main:hover .feat-img img{transform:scale(1.05)}
.feat-main .ov{padding:14px 18px 16px 18px;background:#f4f1eb;color:var(--fg);flex-shrink:0;display:flex;flex-direction:column}
.feat-main .ov .cb{display:inline-block;background:var(--red);color:#fff;padding:2px 10px;border-radius:2px;font-size:11px;font-weight:700;margin-bottom:8px;align-self:flex-start}
.feat-main .ov h2{font-size:19px;font-weight:700;line-height:1.4;margin:0 0 6px 0;color:var(--fg);font-family:'Noto Serif Bengali',serif;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.feat-main .ov p{font-size:13px;line-height:1.6;color:var(--muted);display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;margin:0}
.feat-side{display:flex;flex-direction:column;gap:0;overflow:hidden;border-radius:8px;background:var(--card);border:1px solid var(--border)}
.feat-side-title{background:var(--nav-bg);color:#fff;padding:10px 15px;font-family:'Noto Serif Bengali',serif;font-size:16px;font-weight:700;border-bottom:2px solid var(--red);display:flex;align-items:center;gap:8px}
.feat-side-title i{color:var(--gold)}
.feat-si{display:flex;gap:0;border-left:3px solid var(--red);overflow:hidden;transition:background .2s}
.feat-si+.feat-si{border-top:1px solid var(--border)}
.feat-si:first-child{border-radius:0}
.feat-si:last-child{border-radius:0 0 0 8px}
.feat-si:hover{background:#fdf6f6}
.feat-si img{width:110px;height:90px;object-fit:cover;flex-shrink:0}
.feat-si .pi{padding:12px 14px;display:flex;flex-direction:column;justify-content:center;min-width:0}
.feat-si .fcs{font-size:10px;color:var(--red);font-weight:700;text-transform:uppercase;letter-spacing:.4px;margin-bottom:3px}
.feat-si h3{font-size:12.5px;font-weight:600;line-height:1.35;margin:0;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.feat-si .fdt{font-size:10px;color:var(--muted);margin-top:5px;display:flex;align-items:center;gap:4px}
.feat-si .fdt i{font-size:9px}
.vid-sec{margin-bottom:28px}
.vid-grid{display:grid;grid-template-columns:1.4fr 1fr;gap:14px}
.vid-main{position:relative;border-radius:8px;overflow:hidden;background:#000;cursor:pointer;min-height:340px}
.vid-poster{width:100%;height:100%;object-fit:cover;position:absolute;top:0;left:0;z-index:2;transition:transform .4s}
.vid-main:hover .vid-poster{transform:scale(1.04)}
.vid-play{position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);width:68px;height:68px;background:rgba(183,28,28,.85);border-radius:50%;color:#fff;font-size:24px;display:flex;align-items:center;justify-content:center;z-index:3;transition:all .2s;box-shadow:0 4px 20px rgba(0,0,0,.5)}
.vid-main:hover .vid-play{background:var(--red);transform:translate(-50%,-50%) scale(1.12)}
.vid-info{position:absolute;bottom:0;left:0;right:0;padding:18px 20px;background:linear-gradient(transparent,rgba(0,0,0,.9));color:#fff;z-index:4}
.vid-info .cb{display:inline-block;background:var(--red);padding:2px 10px;border-radius:2px;font-size:11px;font-weight:700;margin-bottom:6px}
.vid-info h3{font-size:18px;font-weight:700;line-height:1.4}
.vid-info .vdt{font-size:11px;color:rgba(255,255,255,.7);margin-top:4px;display:flex;align-items:center;gap:6px}
.vid-info .vdt i{font-size:10px}
.vid-side{display:flex;flex-direction:column;gap:10px}
.vid-card{display:flex;gap:0;border-radius:6px;overflow:hidden;background:var(--card);border:1px solid var(--border);cursor:pointer;transition:all .2s}
.vid-card:hover{box-shadow:0 4px 12px rgba(0,0,0,.08);transform:translateX(2px)}
.vid-thumb{width:160px;min-height:100px;position:relative;overflow:hidden;flex-shrink:0;background:#000}
.vid-thumb img{width:100%;height:100%;object-fit:cover;transition:transform .3s}
.vid-card:hover .vid-thumb img{transform:scale(1.06)}
.vid-sm-play{position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);width:36px;height:36px;background:rgba(183,28,28,.85);border-radius:50%;color:#fff;font-size:11px;display:flex;align-items:center;justify-content:center;z-index:3;transition:all .2s}
.vid-card:hover .vid-sm-play{background:var(--red);transform:translate(-50%,-50%) scale(1.15)}
.vid-card .vc-info{padding:20px 14px 12px;display:flex;flex-direction:column;justify-content:center;min-width:0;flex:1}
.vid-card .vc-cat{font-size:10px;color:var(--red);font-weight:700}
.vid-card h4{font-size:12.5px;font-weight:600;line-height:1.4;margin:2px 0 0;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.vid-card .vc-time{font-size:10px;color:var(--muted);margin-top:4px}
.vid-card .vc-time i{font-size:9px;margin-right:3px}
.news-sec{padding:18px 0 24px}
.sec-title{font-family:'Noto Serif Bengali',serif;font-size:20px;font-weight:700;color:var(--fg);padding-bottom:8px;margin-bottom:14px;border-bottom:3px solid var(--red);display:inline-block}

.news-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:14px}
/* ====== THUMBNAIL-STYLE NEWS CARD (★ image fills card, title overlaid) ====== */
.nc{position:relative;display:block;background:#1a1a1a;border-radius:8px;overflow:hidden;cursor:pointer;transition:box-shadow .25s,transform .25s;border:1px solid var(--border);min-height:240px;height:240px;text-decoration:none;color:inherit}
.nc:hover{box-shadow:0 8px 24px rgba(0,0,0,.18);transform:translateY(-4px)}
/* Image fills entire card — explicit width/height so it always renders */
.nc .nc-img{position:absolute;inset:0;width:100%;height:100%;overflow:hidden;background:#1a1a1a;z-index:1}
.nc .nc-img img{display:block;width:100%;height:100%;object-fit:cover;transition:transform .5s ease}
.nc:hover .nc-img img{transform:scale(1.08)}
/* Body overlay — sits on top of image, full height */
.nc .nc-body{position:absolute;inset:0;display:flex;flex-direction:column;justify-content:space-between;padding:0;background:linear-gradient(180deg,rgba(0,0,0,.65) 0%,rgba(0,0,0,0) 28%,rgba(0,0,0,0) 45%,rgba(0,0,0,.92) 100%);z-index:2}
/* Category badge — top-left, red */
.nc .nc-cat{display:inline-block;background:var(--red);color:#fff;padding:5px 11px;border-radius:0 0 6px 0;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.4px;align-self:flex-start;box-shadow:0 2px 6px rgba(0,0,0,.4)}
.nc .nc-cat span{color:#FFD54F}
/* Footer group (title + meta) at bottom of card */
.nc .nc-foot{padding:0;margin-top:auto;width:100%}
/* Title — bottom of card, white text */
.nc h3{color:#fff;font-size:14px;font-weight:700;margin:0;padding:10px 14px 4px;line-height:1.4;text-shadow:0 1px 3px rgba(0,0,0,.7);display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;font-family:'Noto Serif Bengali',serif}
/* Excerpt hidden in thumbnail mode (kept for SEO) */
.nc p{display:none}
/* Meta — bottom of card, semi-transparent */
.nc .nc-meta{display:flex;justify-content:space-between;padding:0 14px 11px;font-size:10px;color:rgba(255,255,255,.9);border-top:none;margin-top:0}
.nc .nc-meta i{margin-right:3px;opacity:.85}
/* ====== SOURCE NAME CHIP (★ matches user image — সংবাদ সংকলন) ====== */
.nc .nc-source{display:inline-flex;align-items:center;gap:4px;color:#FFD54F;font-size:10px;font-weight:700;letter-spacing:.2px;text-shadow:0 1px 2px rgba(0,0,0,.5);white-space:nowrap}
.nc .nc-source i{color:var(--red);background:#fff;width:14px;height:14px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;font-size:7px;margin-right:2px;opacity:1;text-shadow:none;box-shadow:0 1px 3px rgba(0,0,0,.3)}
.nc .nc-source span{color:#fff;font-weight:700}
.single-wrap{background:var(--card);border:1px solid var(--border);border-radius:6px;padding:24px}
.single-wrap .cb{display:inline-block;background:var(--red);color:#fff;padding:3px 12px;border-radius:3px;font-size:12px;font-weight:700;margin-bottom:10px;text-decoration:none}
.single-wrap h1{font-family:'Noto Serif Bengali',serif;font-size:24px;font-weight:900;line-height:1.35}
.single-meta{display:flex;gap:16px;color:var(--muted);font-size:13px;margin-top:8px;padding-bottom:10px;border-bottom:2px solid var(--border);flex-wrap:wrap}
/* ★ v7.37 FIX (নতুন লাল মার্ক অনুযায়ী): মূল ছবি ঠিক লাল দাগ পর্যন্ত প্রস্থ নেবে —
   লেখার কলামের 91.5% (দুপাশে ~4.25% করে সমান ফাঁক, মাঝখানে সেন্টারড)।
   আপনার 956px কলামে ছবি ~875px হবে — লাল দাগের (x≈42..917) হুবহু মিল।
   আগের v7.36-এর 82% ফাঁক বেশি বড় ছিল; এখন লাল মার্ক অনুযায়ী ঠিক করা হলো।
   (portrait ছবির উচ্চতা-ক্যাপ পরে v7.38-এ লাল মার্ক অনুযায়ী আপডেট হয়েছে — নিচে দেখুন)। */
.single-img{margin:8px auto 6px;border-radius:4px;overflow:hidden;width:91.5%}
/* ★ v7.38 FIX (নতুন লাল মার্ক — উচ্চতা): মূল ছবির height এখন লাল দাগ পর্যন্ত নামবে।
   নতুন লাল box ছবির ওপর থেকে ~90% নিচে পর্যন্ত টানা
   (একদম নিচের ফাঁকা রাস্তার অংশটুকু বাদ)।
   আপনার 875px প্রশস্ত ছবিতে লাল দাগ পড়ে ছবির শীর্ষ থেকে
   ~684px-এ, তাই max-height: 480px → 684px করা হলো।
   object-position: center → center top — আগে মাঝখান থেকে ক্রপ হতো
   (ওপরের আকাশ ও নিচের রাস্তা দুটোই কাটা পড়ত),
   এখন ছবির একদম ওপর থেকে দেখাবে আর লাল দাগ পর্যন্তই নামবে।
   Landscape/চওড়া ছবি 684px-এর কম হলে ক্রপই হবে না — পুরোটাই দেখাবে। */
.single-img img{width:100%;height:auto;max-height:684px;object-fit:cover;object-position:center top;border-radius:4px;display:block}
.single-content{font-size:16px;line-height:1.9;color:#333}
.single-content p{margin-bottom:14px}
.single-content h2,.single-content h3,.single-content h4{font-family:'Noto Serif Bengali',serif;margin:20px 0 10px;color:#1a1a1a}
/* ★ বুলেট লিস্ট ফিক্স: হেডিংয়ের গা-ঘেঁষা গ্যাপ সরিয়ে বুলেটগুলো ঠিক কালো লেখার নিচে বসবে,
   বুলেট ডট কালো ও একটু বড়, আইটেমগুলোর উপর-নিচ ফাঁক কম, আর পুরো লিস্ট ডানে একটু সরানো। */
.single-content ul,.single-content ol{margin:10px 0 16px 0;padding-left:45px;list-style:disc}
.single-content ul li,.single-content ol li{margin:0 0 5px 0;padding:0;line-height:1.9}
.single-content ul li::marker,.single-content ol li::marker{color:#1a1a1a;font-size:1.25em;line-height:1}
.single-content ul li:last-child,.single-content ol li:last-child{margin-bottom:0}
.single-content h2 + ul,.single-content h3 + ul,.single-content h4 + ul,.single-content h2 + ol,.single-content h3 + ol,.single-content h4 + ol{margin-top:6px}
/* ★ v7.33: আর্টিকেলের ভেতরের ছবি একটু wide — 80% প্রস্থ, 420px উচ্চতা ক্যাপ */
.single-content img {
    max-width: 80%;
    max-height: 420px;
    width: auto;
    height: auto;
    border-radius: 8px;
    margin: 8px auto;
    display: block;
    box-shadow: 0 4px 10px rgba(0,0,0,0.1);
}
/* ★ v7.39 EMPTY-BOX GAP FIX (CSS রক্ষাকবচ): কনটেন্টে যদি কোনোভাবে খালি
   বক্স থেকে যায়, সেটির উচ্চতা/মার্জিন সংকুচিত করে দেয় — ছবি ও লেখার
   মাঝে অযথা ফাঁক আটকে থাকবে না। */
.single-content > div:empty, .single-content > p:empty,
.single-content > table:empty, .single-content > section:empty,
.single-content > figure:empty, .single-content > blockquote:empty {
    display: none !important;
    height: 0 !important;
    min-height: 0 !important;
    margin: 0 !important;
    border: none !important;
}
/* ★ v7.40: কনটেন্টের প্রথম এলিমেন্টের ওপরের margin জোর করে 0 — মূল ছবির সাথে
   লেখা গা-ঘেঁসে বসবে, কোনো অবস্থাতেই ওপরে অযথা ফাঁক থাকবে না। */
.single-content > *:first-child { margin-top: 0 !important; }
/* ★ v7.40: ছবির আগে-পরে টানা একাধিক খালি লাইন (<br>) থাকলে সেগুলোও ফাঁক বানায় —
   কনটেন্টের শুরু/শেষের br চেইন লুকিয়ে দেওয়া হয় (ভেতরের স্বাভাবিক br অক্ষত)। */
.single-content > br:first-child, .single-content > br:last-child,
.single-content > br:first-child + br, .single-content > br:last-child + br { display: none; }

.single-headline { margin: 12px 0 6px; padding: 10px 15px; background: #f8f9fa; border-left: 4px solid var(--red); font-size: 11px; font-weight: normal; color: #444; line-height: 1.5; }
.single-tags{margin-top:18px;padding-top:14px;border-top:1px solid var(--border);display:flex;flex-wrap:wrap;gap:6px;align-items:center}
.single-tags-label{font-size:12px;font-weight:700;color:var(--muted);margin-right:4px}

/* ====== NEWS SHARE BUTTONS ====== */
.news-share-container{display:flex;align-items:center;gap:10px;margin:15px 0;flex-wrap:wrap;background:#f8f9fa;padding:10px 15px;border-radius:8px;border:1px solid var(--border)}
.news-share-label{font-size:13px;font-weight:600;color:var(--muted);margin-right:5px}
.news-share-btn{display:inline-flex;align-items:center;justify-content:center;width:36px;height:36px;border-radius:50%;color:#fff;font-size:14px;transition:transform .2s,opacity .2s;text-decoration:none;cursor:pointer;border:none}
.news-share-btn:hover{transform:translateY(-2px);opacity:.9}
.share-fb{background:#1877F2}.share-x{background:#000}.share-wa{background:#25D366}.share-li{background:#0A66C2}.share-copy{background:var(--muted)}
/* ================================ */

/* ====== VIDEO PAGE GRID ====== */
.video-page-sec{padding:12px 0 24px}
.video-page-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:20px}
.vp-card{background:#fff;border-radius:8px;overflow:hidden;box-shadow:0 4px 10px rgba(0,0,0,0.05);transition:all .2s;border:1px solid var(--border)}
.vp-card:hover{transform:translateY(-4px);box-shadow:0 8px 20px rgba(0,0,0,0.1);border-color:rgba(183,28,28,0.3)}
.vp-card .video-embed{border-bottom:3px solid var(--red)}
.vp-card .vp-body{padding:26px 16px 16px}
.vp-card .vp-title{font-size:16px;font-weight:700;color:#1a1a1a;line-height:1.4;margin:0 0 8px 0;font-family:'Noto Serif Bengali',serif}
.vp-card .vp-date{font-size:12px;color:#888;margin:0}
.vp-card .vp-date i{margin-right:5px;color:var(--red)}
@media(max-width:1024px){.video-page-grid{grid-template-columns:repeat(2,1fr)}}
@media(max-width:640px){.video-page-grid{grid-template-columns:1fr}}
/* ============================== */

/* ====== v7.12 STYLISH PAGINATION (red theme, centered) ====== */
.pg{display:flex;justify-content:center;align-items:center;gap:8px;padding:32px 0 18px;flex-wrap:wrap;background:transparent;margin:24px auto;max-width:100%}
.pg a,.pg span{display:inline-flex;align-items:center;justify-content:center;min-width:44px;height:44px;padding:0 16px;background:#fff;border:2px solid var(--border);border-radius:10px;font-size:15px;font-weight:700;color:var(--fg);transition:all .3s cubic-bezier(.4,0,.2,1);cursor:pointer;text-decoration:none;box-shadow:0 3px 8px rgba(0,0,0,.08);font-family:'Hind Siliguri',sans-serif;position:relative;overflow:hidden}
.pg a::before{content:'';position:absolute;inset:0;background:linear-gradient(135deg,rgba(183,28,28,.05),rgba(212,149,10,.05));opacity:0;transition:opacity .3s}
.pg a:hover{background:#fff;border-color:var(--red);color:var(--red);transform:translateY(-3px);box-shadow:0 8px 18px rgba(183,28,28,.22)}
.pg a:hover::before{opacity:1}
/* Active page (current) - red stylish */
.pg .pa{background:linear-gradient(135deg,var(--red) 0%,var(--red-dark) 100%);color:#fff;border-color:var(--red-dark);box-shadow:0 6px 16px rgba(183,28,28,.42);transform:translateY(-2px);font-weight:800;text-shadow:0 1px 2px rgba(0,0,0,.2)}
.pg .pa:hover{background:linear-gradient(135deg,var(--red-dark) 0%,#5a0000 100%);color:#fff;border-color:#5a0000;transform:translateY(-3px)}
/* Disabled buttons */
.pg .pd{opacity:.5;pointer-events:none;background:#f5f1eb;border-color:var(--border)}
/* Ellipsis (...) - no box */
.pg .pdd{border:none;background:transparent;box-shadow:none;cursor:default;color:var(--red);font-weight:800;font-size:18px;letter-spacing:2px;min-width:24px;padding:0 4px;display:inline-flex;align-items:center;justify-content:center}
/* Prev/Next arrow buttons - red text on hover */
.pg a[title="পূর্ববর্তী"],
.pg a[title="পরেরটা"]{background:#fff;color:var(--red);border-color:var(--red);box-shadow:0 3px 10px rgba(183,28,28,.18)}
.pg a[title="পূর্ববর্তী"]:hover,
.pg a[title="পরেরটা"]:hover{background:var(--red);color:#fff;border-color:var(--red-dark);box-shadow:0 8px 20px rgba(183,28,28,.35)}
/* Mobile responsive */
@media(max-width:640px){
    .pg a,.pg span{min-width:38px;height:38px;padding:0 12px;font-size:14px;border-radius:8px;border-width:2px}
    .pg{gap:6px;padding:24px 0 14px}
}
.rel-sec{padding:20px 0 8px}
.rel-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:14px}
.no-res{text-align:center;padding:50px 20px;color:var(--muted)}
.no-res i{font-size:42px;color:var(--border);margin-bottom:12px}
.no-res h3{font-size:18px;color:var(--fg);margin-bottom:6px}
.no-res a{display:inline-block;margin-top:12px;padding:8px 20px;background:var(--red);color:#fff;border-radius:4px;font-weight:600;text-decoration:none}
.kol-footer{background:var(--nav-bg);color:#aaa;padding:24px 0 16px;margin-top:30px;border-top:3px solid var(--red)}
.ft-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:24px;margin-bottom:18px}
.ft-grid h3{font-family:'Noto Serif Bengali',serif;font-size:18px;font-weight:900;color:#fff;margin-bottom:10px;padding-bottom:8px;border-bottom:2px solid var(--red)}
.ft-grid h4{color:var(--gold);font-size:13px;font-weight:700;margin-bottom:10px}
.ft-about p{font-size:12px;line-height:1.7;color:#888;margin-bottom:12px}
.ft-social{display:flex;gap:8px;flex-wrap:wrap}
.ft-social a{display:inline-flex;align-items:center;justify-content:center;width:32px;height:32px;border-radius:50%;background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.1);color:#888;font-size:13px;transition:all .2s;text-decoration:none}
.ft-social a:hover{transform:translateY(-2px);color:#fff;border-color:transparent}
.ft-social a.sf:hover{background:#1877F2}.ft-social a.sx:hover{background:#000}.ft-social a.sy:hover{background:#FF0000}.ft-social a.si:hover{background:linear-gradient(45deg,#f09433,#dc2743,#bc1888)}.ft-social a.st:hover{background:#0088cc}
.ft-links{list-style:none}
.ft-links li{margin-bottom:6px}
.ft-links li a{font-size:12px;color:#888;transition:color .15s;text-decoration:none}
.ft-links li a:hover{color:var(--gold);padding-left:3px}
.ft-bottom{position:relative;border-top:1px solid rgba(255,255,255,.06);padding-top:14px;text-align:center;font-size:11px;color:#555}
.ft-bottom a{color:var(--gold)}
.ft-bottom a:hover{color:var(--red)}
/* ====== VISITOR LIVE COUNTER (footer left, copyright stays centered) ====== */
.ft-visitor{position:absolute;left:0;top:50%;transform:translateY(-50%);display:inline-flex;align-items:center;gap:6px;font-size:11px}
.ft-visitor .v-dot{display:inline-block;width:6px;height:6px;border-radius:50%;background:#00c853;box-shadow:0 0 6px rgba(0,200,83,.7);flex-shrink:0;animation:vLivePulse 1.5s ease-in-out infinite}
.ft-visitor .v-label{color:#888;font-weight:700;font-size:10px;letter-spacing:1.2px;text-transform:uppercase;font-family:'Hind Siliguri',sans-serif}
.ft-visitor .v-count{color:#00e676;font-weight:700;font-size:12px;font-family:monospace,consolas,monospace;letter-spacing:1px;text-shadow:0 0 6px rgba(0,230,118,.55);min-width:32px}
@keyframes vLivePulse{0%,100%{opacity:1;transform:scale(1);box-shadow:0 0 6px rgba(0,200,83,.7)}50%{opacity:.55;transform:scale(1.35);box-shadow:0 0 10px rgba(0,200,83,.95)}}
@media(max-width:640px){.ft-bottom{padding-top:30px}.ft-visitor{position:static;transform:none;margin:0 auto 8px;text-align:center}}
.ft-contact h4{display:flex;align-items:center}
.ft-contact-list{list-style:none;padding:0;margin:0}
.ft-addr-item{display:flex;gap:10px;margin-bottom:10px;font-size:12px;color:#888;line-height:1.6;align-items:flex-start}
.ft-addr-item i{color:var(--gold);font-size:11px;width:16px;height:16px;display:flex;align-items:center;justify-content:center;flex-shrink:0;margin-top:3px;background:rgba(212,149,67,.15);border-radius:3px;padding:2px}
.ft-addr-item a{color:#888;transition:color .15s;text-decoration:none}
.ft-addr-item a:hover{color:var(--gold)}

.nse-bar{background:#080810;color:#ccc;display:flex;align-items:stretch;height:36px;overflow:hidden;border-top:1px solid rgba(255,255,255,.04);position:relative}
.nse-bar::before{content:'';position:absolute;inset:0;background:linear-gradient(90deg,rgba(0,0,0,.8) 0%,transparent 6%,transparent 94%,rgba(0,0,0,.8) 100%);z-index:2;pointer-events:none}
.nse-lbl{background:linear-gradient(135deg,#0d47a1,#1565c0);padding:0 14px;display:flex;align-items:center;gap:5px;font-size:10px;font-weight:700;color:#fff;flex-shrink:0;z-index:3;white-space:nowrap;letter-spacing:.4px}
.nse-lbl i{color:#64b5f6;font-size:12px}
.nse-scroll{flex:1;overflow:hidden}
.nse-track{display:inline-flex;align-items:center;white-space:nowrap;animation:nseSc 70s linear infinite;height:100%}
.nse-bar:hover .nse-track{animation-play-state:paused}
@keyframes nseSc{0%{transform:translateX(0)}100%{transform:translateX(-50%)}}
.nse-si{display:inline-flex;align-items:center;gap:6px;padding:0 16px;height:100%;border-right:1px solid rgba(255,255,255,.04);transition:background .15s}
.nse-sym{font-size:10px;font-weight:700;color:#90caf9;letter-spacing:.3px;min-width:60px}
.nse-pr{font-size:12px;font-weight:600;color:#e0e0e0;font-variant-numeric:tabular-nums;min-width:55px}
.nse-chg{font-size:9px;font-weight:700;font-variant-numeric:tabular-nums}
.nse-up{color:#00c853}.nse-down{color:#ff1744}

.nse-live-badge {
    display: none;
    background: #ff1744;
    color: #fff;
    font-size: 9px;
    font-weight: 800;
    padding: 2px 6px;
    border-radius: 3px;
    margin-left: 6px;
    letter-spacing: 0.5px;
    vertical-align: middle;
    text-transform: uppercase;
    box-shadow: 0 0 6px rgba(255, 23, 68, 0.6);
    animation: nseLivePulse 1.5s ease-in-out infinite;
}
.nse-live-badge.show {
    display: inline-block;
}
.nse-live-badge::before {
    content: '';
    display: inline-block;
    width: 6px;
    height: 6px;
    background: #fff;
    border-radius: 50%;
    margin-right: 4px;
    vertical-align: middle;
    animation: nseDotBlink 1s ease-in-out infinite;
}
@keyframes nseLivePulse {
    0%, 100% { opacity: 1; box-shadow: 0 0 6px rgba(255, 23, 68, 0.6); }
    50% { opacity: 0.85; box-shadow: 0 0 12px rgba(255, 23, 68, 0.9); }
}
@keyframes nseDotBlink {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.3; }
}
.nse-closed-badge {
    display: inline-block;
    background: #555;
    color: #aaa;
    font-size: 9px;
    font-weight: 700;
    padding:2px 6px;
    border-radius: 3px;
    margin-left: 6px;
    letter-spacing: 0.5px;
    vertical-align: middle;
    text-transform: uppercase;
}
.nse-closed-badge.hide {
    display: none;
}

.sb-toggle{position:fixed;bottom:20px;right:20px;width:44px;height:44px;border-radius:50%;background:var(--red);color:#fff;border:none;font-size:18px;z-index:90;box-shadow:0 4px 16px rgba(183,28,28,.4);transition:all .2s;align-items:center;justify-content:center;display:flex}
.sb-toggle:hover{transform:scale(1.1);box-shadow:0 6px 20px rgba(183,28,28,.5)}
.video-embed { position: relative; width: 100%; padding-bottom: 56.25%; height: 0; background: #000; overflow: hidden; }
.video-embed iframe, .video-embed video, .video-embed object, .video-embed embed { position: absolute; top: 0; left: 0; width: 100% !important; height: 100% !important; border: 0; }
.news-video-wrapper {
    position: relative;
    width: 100%;
    max-width: 700px;
    margin: 20px auto;
    aspect-ratio: 16 / 9;
    background: #000;
    border-radius: 8px;
    overflow: hidden;
}
.news-video-wrapper iframe {
    position: absolute;
    top: 0;
    left: 0;
    width: 100% !important;
    height: 100% !important;
    border: 0;
}
.single-content iframe[src*="youtube.com"],
.single-content iframe[src*="vimeo.com"] {
    max-width: 700px;
    width: 100%;
    height: auto;
    aspect-ratio: 16 / 9;
    margin: 20px auto;
    display: block;
    border: none;
    border-radius: 8px;
}
.twitter-embed-wrapper {
    position: relative;
    width: 100%;
    max-width: 550px;
    margin: 20px auto;
    background: #fff;
    border: 1px solid #e1e8ed;
    border-radius: 8px;
    overflow: hidden;
}
.twitter-embed-wrapper iframe {
    width: 100% !important;
    height: 500px !important;
    border: none;
    display: block;
    background: #fff;
}
/* (Old TTS button CSS removed — now using Bengali Female Anchor widget) */

/* ====== HIDE GOOGLE TRANSLATE TOP BAR & LOGO ====== */
body { top: 0 !important; }
.goog-te-banner-frame.skiptranslate { display: none !important; }
.goog-te-gadget { font-size: 0 !important; line-height: 0 !important; height: 0 !important; overflow: hidden !important; }
.goog-logo-link, .goog-te-balloon-frame { display: none !important; }
.skiptranslate.goog-te-gadget { height: 0 !important; white-space: nowrap; }
#goog-gt-tt { display: none !important; }
.goog-tooltip { display: none !important; }
.goog-tooltip:hover { display: none !important; }

/* ====== RESPONSIVE DESIGN FOR SMARTPHONS ====== */
@media(max-width:1024px){
    .kol-layout{grid-template-columns:1fr}
    .kol-sidebar{position:fixed;left:-280px;top:0;bottom:0;width:280px;background:var(--bg);z-index:200;box-shadow:4px 0 24px rgba(0,0,0,.2);transition:left .3s;max-height:100vh;overflow-y:auto}
    .kol-sidebar.open{left:0}
    .sb-close{display:none}
    .vid-grid{grid-template-columns:1fr}
    .cat-panel-row{grid-template-columns:repeat(3,1fr)}
    .feat-grid{grid-template-columns:1fr}
    .feat-main{min-height:280px}
    .feat-main .feat-img{min-height:180px}
    .news-grid{grid-template-columns:repeat(2,1fr)}
}
@media(max-width:768px){
    .kol-header .container{flex-direction:column;justify-content:flex-start;padding-top:100px}
    .header-content.has-logo, .header-content.no-logo { padding-left: 0; }
    .logo-pendulum{position:relative;top:auto;left:auto;margin:0 auto 15px auto}
    .logo-box{width:140px;height:100px}
    .pendulum-string{height:15px}
}
@media(max-width:640px){
    .kol-topbar .container{display:flex;flex-direction:column;gap:5px;align-items:center}
    .kol-topbar .kol-epaper{order:-1}
    .kol-topbar .tl, .kol-topbar .tr{width:100%;justify-content:center;flex-wrap:wrap;padding:0}
    .kol-topbar .clock{margin-left:0}
    .kol-topbar .date{display:none}
    .kol-si.si-ig, .kol-si.si-tg { display: none; } 
    .kn-search input{width:70px}
    .kn-search input:focus{width:100px}
    .kn-panel{min-width:280px;max-width:calc(100vw - 24px);right:0}
    .vid-main{min-height:220px}
    .vid-grid{grid-template-columns:1fr}
    .vid-card{flex-direction:column}
    .vid-thumb{width:100%;min-height:180px}
    .cat-panel-row{grid-template-columns:repeat(2,1fr)}
    .news-grid{grid-template-columns:1fr}
    .feat-side .feat-si img{width:90px;height:72px}
    .rel-grid{grid-template-columns:1fr}
    .single-wrap{padding:16px}
    .single-wrap h1{font-size:20px}
    /* ★ v7.38: মোবাইলে লাল-দাগ অনুপাতে height ক্যাপ (ছবির প্রস্থের ~78%) — 70vw। আগের ফিক্সড 320px ক্যাপ বড় স্ক্রিনে ছবির বেশি অংশ কেটে ফেলত; এখন লাল দাগের ~90% পর্যন্ত স্কেল হয়ে দেখায় */
    .single-img img{max-height:70vw}
    .single-content img{max-width:100%;max-height:300px}
}
@media(max-width:480px){
    .kol-header{padding-top:15px}
    .kol-header .container{padding-top:85px}
    .logo-box{width:110px;height:80px;border-width:3px}
    .kol-header h1{font-size:26px;letter-spacing:1px}
    .kol-header .tagline{letter-spacing:2px}
    .cat-panel-row{grid-template-columns:1fr}
    .ad-bottom-sec .ad-block{min-width:100%}
    .sb-toggle{bottom:15px;right:15px;width:40px;height:40px;font-size:16px}
    .kol-nav .container{padding:0 5px}
    .kn-link{padding:12px 10px;font-size:12px}
    .sec-title{font-size:18px}
    .vid-info h3{font-size:16px}
    .vid-info{padding:12px 15px}
}

/* ===== App Download Icons (Google Play + App Store) ★ v6.3 — শুধু আইকন, কোনো ছবি/ফোল্ডার লাগে না ===== */
.ft-app-badges{display:flex;gap:10px;flex-wrap:wrap;align-items:center;margin-top:14px}
.app-badge{display:inline-flex;align-items:center;justify-content:center;width:40px;height:40px;border-radius:9px;background:#000;border:1px solid rgba(255,255,255,.22);color:#fff;font-size:19px;line-height:1;transition:transform .15s,box-shadow .15s,border-color .15s;text-decoration:none}
.app-badge:hover{transform:translateY(-2px);border-color:rgba(255,255,255,.5);box-shadow:0 6px 18px rgba(0,0,0,.45)}
.app-badge .fa-google-play{background:linear-gradient(135deg,#00d7fe,#00f076 45%,#ffd500 70%,#ff3a44);-webkit-background-clip:text;background-clip:text;-webkit-text-fill-color:transparent}

/* ===== QR Code (★ App badges-এর পরে — ছোট, সাদা ব্যাকগ্রাউন্ড সহ) ===== */
/* ভিজিটর মোবাইল ক্যামেরা দিয়ে স্ক্যান করলে সরাসরি সাইট/অ্যাপ লিংকে যাবে।
   QR কোড qrcodejs লাইব্রেরি দিয়ে ব্রাউজারে তৈরি হয় — কোনো বাহ্যিক image API লাগে না। */
.ft-qr{display:inline-flex;align-items:center;justify-content:center;width:44px;height:44px;border-radius:9px;background:#fff;border:1px solid rgba(255,255,255,.22);padding:3px;box-sizing:border-box;transition:transform .15s,box-shadow .15s,border-color .15s;text-decoration:none;overflow:hidden}
.ft-qr img{width:38px!important;height:38px!important;display:block;border-radius:3px}
.ft-qr canvas{width:38px!important;height:38px!important;display:block;border-radius:3px}
.ft-qr #ftQrCode{display:flex;align-items:center;justify-content:center;width:38px;height:38px;overflow:hidden}
.ft-qr #ftQrCode img,.ft-qr #ftQrCode canvas{width:38px!important;height:38px!important}
.ft-qr:hover{transform:translateY(-2px);border-color:rgba(255,255,255,.6);box-shadow:0 6px 18px rgba(0,0,0,.45)}
/* ★ QR কোড আলাদা লাইনে — App badges-এর নিচে। উপরে margin দিয়ে আলাদা করা। */
.ft-qr-wrap{display:flex;align-items:center;gap:10px;margin-top:10px}

/* ===== "নির্মাণাধীন" MODAL — QR কোডে ক্লিক করলে এই মডাল দেখাবে ===== */
/* পুরো স্ক্রিন জুড়ে কালো overlay + মাঝখানে সাদা বক্স */
.qr-modal{position:fixed;inset:0;display:none;align-items:center;justify-content:center;z-index:99999;padding:20px}
.qr-modal.open{display:flex}
.qr-modal-backdrop{position:absolute;inset:0;background:rgba(0,0,0,.65);backdrop-filter:blur(4px)}
.qr-modal-box{position:relative;background:#fff;border-radius:14px;padding:32px 28px;max-width:360px;width:100%;text-align:center;box-shadow:0 20px 60px rgba(0,0,0,.4);animation:qrModalIn .3s ease-out;z-index:1}
@keyframes qrModalIn{from{opacity:0;transform:translateY(-20px) scale(.95)}to{opacity:1;transform:translateY(0) scale(1)}}
.qr-modal-icon{width:72px;height:72px;border-radius:50%;background:linear-gradient(135deg,#fff3cd,#ffe082);color:#B71C1C;font-size:32px;display:flex;align-items:center;justify-content:center;margin:0 auto 18px;border:3px solid #B71C1C;animation:qrModalIconBounce 2s ease-in-out infinite}
@keyframes qrModalIconBounce{0%,100%{transform:translateY(0)}50%{transform:translateY(-6px)}}
.qr-modal-box h3{font-family:'Hind Siliguri',sans-serif;font-size:22px;font-weight:700;color:#B71C1C;margin:0 0 10px}
.qr-modal-box p{font-family:'Hind Siliguri',sans-serif;font-size:14px;color:#555;line-height:1.7;margin:0 0 22px}
.qr-modal-close{font-family:'Hind Siliguri',sans-serif;background:#B71C1C;color:#fff;border:none;padding:10px 28px;border-radius:8px;font-size:14px;font-weight:600;cursor:pointer;transition:background .2s,transform .15s}
.qr-modal-close:hover{background:#7F0000;transform:translateY(-2px)}
.qr-modal-x{position:absolute;top:12px;right:12px;width:32px;height:32px;border-radius:50%;background:#f5f5f5;border:none;color:#666;font-size:16px;cursor:pointer;display:flex;align-items:center;justify-content:center;transition:background .2s,color .2s}
.qr-modal-x:hover{background:#B71C1C;color:#fff}

/* ====== BENGALI FEMALE ANCHOR WIDGET (TTS News Reader) ====== */
.bn-anchor-fab{position:fixed;bottom:80px;right:20px;width:60px;height:60px;border-radius:50%;background:#fff;border:3px solid var(--red);box-shadow:0 6px 20px rgba(183,28,28,.4);cursor:pointer;z-index:9998;display:flex;align-items:center;justify-content:center;overflow:hidden;transition:all .25s ease;animation:bnAnchorPulse 2.5s infinite}
.bn-anchor-fab:hover{transform:scale(1.08);box-shadow:0 8px 28px rgba(183,28,28,.55)}
.bn-anchor-fab.hidden{transform:scale(0);opacity:0;pointer-events:none}
.bn-anchor-fab svg{width:100%;height:100%;display:block}
.bn-anchor-fab .fab-pulse-ring{position:absolute;inset:-3px;border-radius:50%;border:3px solid var(--red);opacity:0;animation:bnPulseRing 2.5s infinite}
/* "Now playing" live indicator on FAB when panel is hidden but audio is running */
.bn-anchor-fab.fab-playing::after{content:'';position:absolute;bottom:-1px;right:-1px;width:18px;height:18px;background:#00c853;border:3px solid #fff;border-radius:50%;z-index:5;animation:bnFabPlayingPulse 1.3s infinite}
@keyframes bnFabPlayingPulse{0%,100%{box-shadow:0 0 0 0 rgba(0,200,83,.75)}70%{box-shadow:0 0 0 10px rgba(0,200,83,0)}}
.bn-anchor-fab.fab-playing{animation:bnAnchorPulse 1.5s infinite}
.bn-anchor-fab.fab-playing .fab-pulse-ring{animation:bnPulseRing 1.3s infinite;border-color:#00c853}
@keyframes bnAnchorPulse{0%,100%{box-shadow:0 6px 20px rgba(183,28,28,.4)}50%{box-shadow:0 6px 26px rgba(183,28,28,.65)}}
@keyframes bnPulseRing{0%{transform:scale(1);opacity:.7}100%{transform:scale(1.45);opacity:0}}

.bn-anchor-panel{position:fixed;bottom:80px;right:20px;width:320px;max-width:calc(100vw - 30px);background:#fff;border-radius:14px;box-shadow:0 12px 40px rgba(0,0,0,.25);z-index:9999;overflow:hidden;border:1px solid var(--border);transform:translateY(20px) scale(.95);opacity:0;pointer-events:none;transition:all .3s cubic-bezier(.4,0,.2,1)}
.bn-anchor-panel.open{transform:translateY(0) scale(1);opacity:1;pointer-events:auto}
.bn-anchor-header{background:linear-gradient(135deg,var(--red) 0%,var(--red-dark) 100%);color:#fff;padding:10px 14px;display:flex;align-items:center;justify-content:space-between}
.bn-anchor-header .ah-title{font-family:'Noto Serif Bengali',serif;font-size:14px;font-weight:700;display:flex;align-items:center;gap:6px}
.bn-anchor-header .ah-title i{color:var(--gold);font-size:13px}
.bn-anchor-close{background:rgba(255,255,255,.15);border:none;color:#fff;width:26px;height:26px;border-radius:50%;cursor:pointer;font-size:14px;line-height:1;display:flex;align-items:center;justify-content:center;transition:background .2s}
.bn-anchor-close:hover{background:rgba(255,255,255,.35)}

.bn-anchor-body{display:flex;align-items:center;gap:12px;padding:14px;background:linear-gradient(180deg,#FFFDF7 0%,#F8F0DC 100%)}
.bn-anchor-avatar{width:110px;height:110px;flex-shrink:0;position:relative}
.bn-anchor-avatar svg{width:100%;height:100%;display:block}
.bn-anchor-info{flex:1;min-width:0}
.bn-anchor-name{font-family:'Noto Serif Bengali',serif;font-size:15px;font-weight:700;color:var(--fg);margin-bottom:2px}
.bn-anchor-status{font-size:11.5px;color:var(--muted);line-height:1.4;margin-bottom:8px;min-height:30px}
.bn-anchor-status .stat-dot{display:inline-block;width:8px;height:8px;border-radius:50%;background:#999;margin-right:5px;vertical-align:middle}
.bn-anchor-status.reading .stat-dot{background:#00c853;animation:bnDotBlink 1s infinite}
.bn-anchor-status.paused .stat-dot{background:#ff9800}
@keyframes bnDotBlink{0%,100%{opacity:1}50%{opacity:.3}}

.bn-anchor-controls{padding:8px 10px;background:var(--bg);border-top:1px solid var(--border);display:flex;gap:6px;flex-wrap:nowrap}
.bn-act-btn{flex:1;background:#fff;border:1px solid var(--border);color:var(--fg);padding:8px 6px;border-radius:6px;cursor:pointer;font-size:11.5px;font-weight:600;font-family:inherit;display:flex;align-items:center;justify-content:center;gap:4px;transition:all .2s;white-space:nowrap}
.bn-act-btn:hover{background:var(--red);color:#fff;border-color:var(--red)}
.bn-act-btn.primary{background:var(--red);color:#fff;border-color:var(--red);flex:1.3}
.bn-act-btn.primary:hover{background:var(--red-dark);border-color:var(--red-dark)}
.bn-act-btn:disabled{opacity:.5;cursor:not-allowed}
.bn-act-btn i{font-size:10px}
.bn-act-btn#bnPanelHideBtn{background:var(--nav-bg);color:#fff;border-color:var(--nav-bg)}
.bn-act-btn#bnPanelHideBtn:hover{background:var(--red);border-color:var(--red)}

.bn-anchor-text-wrap{background:#fff;border-top:1px solid var(--border);overflow:hidden}
.bn-anchor-text-wrap.collapsed .bn-anchor-text-preview{display:none}
.bn-anchor-text-wrap.collapsed .bn-text-toggle .fa-eye{transform:scale(1)}
.bn-text-head{display:flex;align-items:center;justify-content:space-between;padding:7px 14px;background:var(--bg);border-bottom:1px solid var(--border)}
.bn-text-label{font-size:11.5px;font-weight:700;color:var(--fg);display:flex;align-items:center;gap:6px;font-family:'Noto Serif Bengali',serif}
.bn-text-label i{color:var(--red);font-size:11px}
.bn-text-toggle{background:#fff;border:1px solid var(--border);color:var(--muted);width:28px;height:28px;border-radius:5px;cursor:pointer;font-size:11px;display:flex;align-items:center;justify-content:center;transition:all .2s;font-family:inherit}
.bn-text-toggle:hover{background:var(--red);color:#fff;border-color:var(--red)}
.bn-anchor-text-preview{padding:12px 16px;font-size:15px;color:#1a1a1a;line-height:1.85;max-height:240px;overflow-y:auto;scrollbar-width:thin;font-family:'Hind Siliguri',sans-serif;letter-spacing:.2px}
.bn-anchor-text-preview::-webkit-scrollbar{width:6px}
.bn-anchor-text-preview::-webkit-scrollbar-track{background:var(--bg)}
.bn-anchor-text-preview::-webkit-scrollbar-thumb{background:#c9c2b6;border-radius:3px}
.bn-chunk{display:inline;padding:1px 2px;border-radius:2px;transition:background .15s,box-shadow .15s}
.bn-chunk.bn-chunk-active{background:#FFF3B0;box-shadow:0 0 0 1px #D4950A;border-radius:3px}
.bn-chunk.bn-chunk-done{color:#888}
.bn-anchor-text-wrap.collapsed{max-height:40px}
.bn-anchor-text-wrap.collapsed .bn-text-head{border-bottom:none}

/* Mouth animation while speaking */
.bn-anchor-avatar .bn-mouth-open{display:none;transform-origin:center}
.bn-anchor-avatar.speaking .bn-mouth-closed{display:none}
.bn-anchor-avatar.speaking .bn-mouth-open{display:block;animation:bnMouthTalk .32s ease-in-out infinite alternate}
@keyframes bnMouthTalk{0%{transform:scaleY(.35) scaleX(.92)}100%{transform:scaleY(1.25) scaleX(1.1)}}

/* Eye blink animation */
.bn-anchor-eye{transform-origin:center;animation:bnEyeBlink 4s infinite}
.bn-anchor-eye.right{animation-delay:0s}
.bn-anchor-eye.left{animation-delay:0s}
@keyframes bnEyeBlink{0%,92%,100%{transform:scaleY(1)}95%{transform:scaleY(.15)}}
.bn-anchor-avatar.speaking .bn-anchor-eye{animation-duration:2.5s}

/* Head subtle movement while speaking */
.bn-anchor-avatar.speaking .bn-head-group{animation:bnHeadBob 2.2s ease-in-out infinite;transform-origin:center bottom}
@keyframes bnHeadBob{0%,100%{transform:translateY(0) rotate(0)}50%{transform:translateY(-1px) rotate(.6deg)}}

@media(max-width:640px){
    .bn-anchor-fab{width:50px;height:50px;bottom:75px;right:14px}
    .bn-anchor-panel{width:calc(100vw - 28px);right:14px;bottom:135px}
}
/* ====== END BENGALI FEMALE ANCHOR WIDGET ====== */
</style>
</head>
<body>
<!-- Google Translate Hidden Element -->
<div id="google_translate_element" style="display:none;"></div>
<iframe id="google_esf" name="google_esf" src="https://googleads.g.doubleclick.net/pagead/html/r20260929/r20190131/zrt_lookup_fy2021.html" style="display: none;" loading="lazy"></iframe>

<?php
// ====== ই-পেপার (ePaper) লিংক ★ v6.4 ======
// আপনার ePaper পেজ রেডি হলে এখানে লিংক বসান (যেমন: 'epaper.php')।
// খালি স্ট্রিং ('') দিলে বাটনটি লুকিয়ে যাবে। **
$EPAPER_URL = 'epaper.php';
?>
<div class="kol-topbar">
<div class="container">
<div class="tl">
<span class="clock" id="liveClock">--:--:--</span>
<span class="date" id="liveDate"><i class="far fa-calendar-alt"></i> <?= htmlspecialchars($todayStr . (!empty($bengaliDateStr) ? ' । ' . $bengaliDateStr : '')) ?></span>
</div>
<?php if (trim($EPAPER_URL) !== ''): ?>
<a href="<?= htmlspecialchars($EPAPER_URL) ?>" class="kol-epaper" target="_blank" rel="noopener" aria-label="ই-পেপার"><i class="far fa-newspaper"></i> ই-পেপার</a>
<?php endif; ?>
<div class="tr">
    <!-- Language Switcher (Bengali ↔ English) -->
    <div class="lang-switcher">
        <button class="lang-btn" id="langBtn" type="button" aria-haspopup="true" aria-expanded="false">
            <i class="fas fa-globe"></i>
            <span id="currentLangText"><?= htmlspecialchars($current_lang) ?></span>
            <i class="fas fa-chevron-down" style="font-size:7px;margin-left:3px;opacity:0.7;transition:transform .2s"></i>
        </button>
        <div class="lang-dropdown" id="langDropdown" style="display:none;">
            <a href="<?= htmlspecialchars($langBnUrl) ?>">বাংলা</a>
            <a href="<?= htmlspecialchars($langEnUrl) ?>">English</a>
        </div>
    </div>
    <a href="#" class="kol-si si-fb" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
    <a href="#" class="kol-si si-tw" aria-label="Twitter"><i class="fab fa-x-twitter"></i></a>
    <a href="#" class="kol-si si-yt" aria-label="YouTube"><i class="fab fa-youtube"></i></a>
    <a href="#" class="kol-si si-ig" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
    <a href="#" class="kol-si si-tg" aria-label="Telegram"><i class="fab fa-telegram-plane"></i></a>
    <!-- Hamburger Menu (admin option inside) -->
    <div class="ham-menu" id="hamMenu">
        <button class="ham-btn" id="hamBtn" type="button" aria-label="Menu" aria-haspopup="true" aria-expanded="false">
            <span class="ham-bars"><span></span><span></span><span></span></span>
        </button>
        <div class="ham-dropdown" id="hamDropdown">
            <a href="<?= htmlspecialchars($loginLink) ?>" class="ham-item" target="_blank" rel="noopener noreferrer">
                <i class="fas fa-user-shield"></i>
                <span><?= htmlspecialchars($loginLabel) ?></span>
                <span class="ham-sub"><?= $isLoggedIn ? 'Dashboard' : 'Login' ?></span>
            </a>
        </div>
    </div>
</div>
</div>
</div>

<?php /* ★ Breaking News ticker — code moved to breaking-news.php (same folder) */ include __DIR__ . '/breaking-news.php'; ?>

<header class="kol-header">
    <div class="container">
        <?php if ($hasFestivalLogo): ?>
        <!-- Pendulum Hanging Logo (Shows only if festival date matches today) -->
        <div class="logo-pendulum">
            <div class="pendulum-string"></div>
            <div class="logo-box">
                <?php 
                $fileExists = file_exists(__DIR__ . '/' . $festival_logo_img) || filter_var($festival_logo_img, FILTER_VALIDATE_URL);
                if (!empty($festival_logo_img) && $fileExists): ?>
                    <img src="<?= htmlspecialchars($festUrl($festival_logo_img)) ?>" alt="<?= htmlspecialchars($festival_logo_text) ?>" class="festival-logo-img" loading="eager" decoding="async">
                <?php else: ?>
                    <div class="festival-logo-text"><?= htmlspecialchars($festival_logo_text) ?></div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
        
        <div class="header-content <?= $hasFestivalLogo ? 'has-logo' : 'no-logo'; ?>">
            <h1 translate="no" class="notranslate">সংবাদ সংকলন</h1>
            <div class="tagline">Truthy &amp; Trusted News Portal</div>
        </div>
    </div>
</header>

<?php if (!empty($festival_banner_img)): ?>
<!-- FESTIVAL GREETING BANNER (তারিখ অনুযায়ী অটোমেটিক আসে, × চেপে বন্ধ করা যায়) -->
<div class="festival-greeting" id="festivalGreeting">
    <button type="button" class="fg-close" onclick="document.getElementById('festivalGreeting').style.display='none'" aria-label="বন্ধ করুন">&times;</button>
    <img src="<?= htmlspecialchars($festUrl($festival_banner_img)) ?>" alt="<?= htmlspecialchars($festival_logo_text) ?>" decoding="async">
</div>
<?php endif; ?>

<?php if (!empty($bengaliDateStr)): ?>
<!-- ★ v4: বাংলা তারিখ — লাইভ ঘড়ির JS এটিকে ইংরেজি তারিখের পাশে জুড়ে দেয় -->
<script>window.__bengaliDateStr = <?= json_encode($bengaliDateStr, JSON_UNESCAPED_UNICODE) ?>;</script>
<?php endif; ?>

<?php if (!empty($adHeaderBanner)) echo $adHeaderBanner; ?>

<nav class="kol-nav" id="kolNav">
<div class="container">
<a href="?" class="kn-link kn-home"><i class="fas fa-home"></i> হোম</a>
<div class="kn-sep"></div>
<?php if ($VIDEOS_NAV_BAR): // ★ v7.36: "ভিডিও সংবাদ — নেভিগেশন বার" সুইচ OFF → nav-এর ভিডিও মেনু দেখাবে না ?>
<a href="?page=videos" class="kn-link<?= ($page === 'videos' || $page === 'video') ? ' active' : '' ?>"><i class="fas fa-video"></i> ভিডিও</a>
<div class="kn-sep"></div>
<?php endif; ?>
<a href="<?= htmlspecialchars($EPAPER_URL) ?>" class="kn-link" target="_blank" rel="noopener"><i class="far fa-newspaper"></i> ই-পেপার</a>
<div class="kn-sep"></div>
<?php foreach ($navInlineCats as $nci): ?>
<?php
 $ncIcon = $navCatIcons[$nci] ?? 'fa-folder';
 $ncSubs = $catSubcategories[$nci] ?? [];
 $ncHasSubs = !empty($ncSubs);
 $ncActive = ($currentCat === $nci && !$currentSub);
?>
<?php if ($ncHasSubs): ?>
<div class="kn-inline" data-cat="<?= htmlspecialchars(en_label($nci)) ?>">
<a href="?cat=<?= urlencode($nci) ?>" class="kn-link<?= $ncActive ? ' active' : '' ?>"><i class="fas <?= $ncIcon ?>"></i> <?= htmlspecialchars(en_label($nci)) ?></a>
<span class="kn-arrow"><i class="fas fa-chevron-down"></i></span>
<div class="kn-drop">
<?php foreach ($ncSubs as $ns): $nsActive = ($currentSub === (int)$ns['id']); ?>
<a href="?cat=<?= urlencode($nci) ?>&sub=<?= $ns['id'] ?>" class="kn-drop-link<?= $nsActive ? ' active' : '' ?>"><?= htmlspecialchars(en_label($ns['name'])) ?><?php $sc = $subPostCounts[$ns['id']] ?? 0; if ($sc > 0): ?><span class="kn-dc"><?= $sc ?></span><?php endif; ?></a>
<?php endforeach; ?>
<a href="?cat=<?= urlencode($nci) ?>" class="kn-drop-all"><i class="fas fa-th-list"></i> সব দেখুন</a>
</div>
</div>
<?php else: ?>
<a href="?cat=<?= urlencode($nci) ?>" class="kn-link<?= $ncActive ? ' active' : '' ?>"><i class="fas <?= $ncIcon ?>"></i> <?= htmlspecialchars(en_label($nci)) ?></a>
<?php endif; ?>
<?php endforeach; ?>

<?php if ($ARCHIVE_NAV_BAR): // ★ v7.34: "আর্কাইভ — নেভিগেশন বার" সুইচ OFF → nav-এর আর্কাইভ মেনু দেখাবে না ?>
<div class="kn-sep"></div>
<div class="kn-inline" id="archiveMenu">
    <a href="#" class="kn-link" onclick="event.preventDefault()"><i class="fas fa-clock-rotate-left"></i> আর্কাইভ</a>
    <span class="kn-arrow"><i class="fas fa-chevron-down"></i></span>
    <div class="kn-drop" style="min-width: 180px;">
        <?php if(!empty($archiveDates)): ?>
            <?php foreach($archiveDates as $ad):
                $y = $ad['y'];
                $m = $ad['m'];
                $mName = ($SITE_LANG === 'en') ? ($enMonths[$m] ?? '') : ($bnMonths[$m] ?? '');
                $archActive = ($archYear == $y && $archMonth == $m);
            ?>
                <a href="?y=<?= $y ?>&m=<?= $m ?>" class="kn-drop-link<?= $archActive ? ' active' : '' ?>">
                    <i class="far fa-calendar-alt"></i> <?= htmlspecialchars($mName . ' ' . $y) ?>
                </a>
            <?php endforeach; ?>
        <?php else: ?>
            <span class="kn-drop-link" style="cursor:default; justify-content:center;">কোনো আর্কাইভ নেই</span>
        <?php endif; ?>
    </div>
</div>
<?php endif; // ★ v7.34: nav-bar সুইচ OFF → উপরের আর্কাইভ মেনু block লুকানো ?>

<div class="kn-sep"></div>
<button class="kn-more-btn" id="knMoreBtn"><i class="fas fa-th"></i> আরও <i class="fas fa-chevron-down"></i></button>
<div class="kn-search">
<form action="?" method="GET"><input type="hidden" name="page" value="home"><input type="text" name="q" placeholder="খবর খুঁজুন..." value="<?= htmlspecialchars($searchQuery) ?>" aria-label="খবর খুঁজুন"><button type="submit" aria-label="সার্চ"><i class="fas fa-search"></i></button></form>
</div>
</div>
<div class="kn-panel" id="knPanel">
<?php $__knRenderedCats = []; // ★ v7.28 render-guard: একই ক্যাটাগরি এই dropdown-এ দুবার render হবে না ?>
<?php /* ★ v7.36: nav_bar সুইচ OFF ক্যাটাগরি $__navCats-এই নেই */ foreach ($__navCats as $cat): $cn = $cat['name']; if (isset($__knRenderedCats[cat_norm_key($cn)])) continue; $__knRenderedCats[cat_norm_key($cn)] = true; $cIcon = $navCatIcons[$cn] ?? 'fa-folder'; $cSubs = $catSubcategories[$cn] ?? []; $cHasSubs = !empty($cSubs); $cActive = ($currentCat === $cn && !$currentSub); $cPostCNT = $catPostCounts[$cn] ?? 0; if (in_array($cn, $navInlineCats)) continue; if ($cn === 'আর্কাইভ') continue; ?>
<div class="kn-pl-link<?= $cActive ? ' active' : '' ?><?= $cHasSubs ? ' has-psubs' : '' ?>" data-pcat="<?= htmlspecialchars(en_label($cn)) ?>">
<div class="kpi"><i class="fas <?= $cIcon ?>"></i></div>
<a href="?cat=<?= urlencode($cn) ?>" class="kpn"><?= htmlspecialchars(en_label($cn)) ?></a>
<?php if ($cPostCNT > 0): ?><span class="kpc"><?= $cPostCNT ?></span><?php endif; ?>
<?php if ($cHasSubs): ?><span class="kn-sub-tog" data-ptog="<?= htmlspecialchars(en_label($cn)) ?>" title="সাব-ক্যাটাগরি"><i class="fas fa-chevron-down"></i></span><?php endif; ?>
</div>
<?php if ($cHasSubs): ?>
<div class="kn-subs" data-psubs="<?= htmlspecialchars(en_label($cn)) ?>">
<?php foreach ($cSubs as $ps): $psActive = ($currentSub === (int)$ps['id']); $psc = $subPostCounts[$ps['id']] ?? 0; ?>
<a href="?cat=<?= urlencode($cn) ?>&sub=<?= $ps['id'] ?>" class="kn-sub-link<?= $psActive ? ' active' : '' ?>"><span class="ksn"><?= htmlspecialchars(en_label($ps['name'])) ?></span><?php if ($psc > 0): ?><span class="ksc"><?= $psc ?></span><?php endif; ?></a>
<?php endforeach; ?>
</div>
<?php endif; ?>
<?php endforeach; ?>
</div>
</nav>

<div class="container" style="padding-top:16px;padding-bottom:16px">
<div class="kol-layout" id="kolLayout">

<aside class="kol-sidebar" id="kolSidebar">
<button class="sb-close" id="sbClose"><i class="fas fa-chevron-left"></i> সাইডবার লুকাও</button>

<?php if (!empty($adSidebarTop)): ?>
<div class="sb-block" style="text-align:center;padding:10px;">
<?= $adSidebarTop ?>
</div>
<?php endif; ?>

<div class="sb-block">
<h3><i class="fas fa-layer-group"></i> বিভাগসমূহ</h3>
<ul class="sb-cat-list">
<?php $__sbRenderedCats = []; // ★ v7.28 render-guard: সাইডবার লিস্টে একই ক্যাটাগরি দুবার নয় ?>
<?php /* ★ v7.36: sidebar সুইচ OFF ক্যাটাগরি $__sbCats-এই নেই */ foreach ($__sbCats as $cat): $cn = $cat['name']; if (isset($__sbRenderedCats[cat_norm_key($cn)])) continue; $__sbRenderedCats[cat_norm_key($cn)] = true; if (!$ARCHIVE_SIDEBAR && cat_norm_key($cn) === cat_norm_key('আর্কাইভ')) continue; /* ★ v7.34: "আর্কাইভ — বাম সাইডবার" সুইচ OFF → সাইডবারে আর্কাইভ ক্যাটাগরি বাদ (variant নামও ধরতে cat_norm_key) */ $cIcon = $navCatIcons[$cn] ?? 'fa-folder'; $cSubs = $catSubcategories[$cn] ?? []; $cHasSubs = !empty($cSubs); $cActive = ($currentCat === $cn && !$currentSub); $cCnt = $catPostCounts[$cn] ?? 0; ?>
<li class="sb-ci<?= $cHasSubs ? ' has-subs' : '' ?>">
<a href="?cat=<?= urlencode($cn) ?>" class="<?= $cActive ? 'active' : '' ?>"><i class="fas <?= $cIcon ?>"></i><span><?= htmlspecialchars(en_label($cn)) ?></span><?php $__uCnt = $catUnreadCounts[$cn] ?? 0; if ($__uCnt > 0): ?><span class="sb-unread" title="নতুন সংবাদ"><?= $__uCnt ?></span><?php elseif ($cCnt > 0): ?><span class="sb-cc" title="মোট সংবাদ"><?= $cCnt ?></span><?php endif; ?></a>
<?php if ($cHasSubs): ?><span class="sb-st" data-stog="<?= htmlspecialchars(en_label($cn)) ?>"><i class="fas fa-chevron-down"></i></span>
<ul class="sb-sl" data-ssubs="<?= htmlspecialchars(en_label($cn)) ?>">
<?php foreach ($cSubs as $ss): $ssActive = ($currentSub === (int)$ss['id']); $ssc = $subPostCounts[$ss['id']] ?? 0; ?>
<li class="sb-si"><a href="?cat=<?= urlencode($cn) ?>&sub=<?= $ss['id'] ?>" class="<?= $ssActive ? ' active' : '' ?>"><i class="fas fa-circle"></i><span class="ssn"><?= htmlspecialchars(en_label($ss['name'])) ?></span><?php if ($ssc > 0): ?><span class="ssc"><?= $ssc ?></span><?php endif; ?></a></li>
<?php endforeach; ?>
</ul><?php endif; ?>
</li>
<?php endforeach; ?>
</ul>
</div>

<?php if (!empty($popularPosts)): ?>
<div class="sb-block">
<h3><i class="fas fa-fire-alt"></i> জনপ্রিয় সংবাদ</h3>
<?php foreach ($popularPosts as $pp): ?>
<a href="?page=single&id=<?= $pp['id'] ?>" class="pop-item">
<img src="<?= newsImage($pp['image'], $placeholderImgSm) ?>" alt="" loading="lazy" decoding="async">
<div class="pi-info">
<div class="pi-t"><?= htmlspecialchars(bn_to_en($pp['title'])) ?></div>
<div class="pi-m"><?= timeAgoI18n($pp['created_at']) ?></div>
</div>
</a>
<?php endforeach; ?>
</div>
<?php endif; ?>

<?php if (!empty($adSidebarMiddle)): ?>
<div class="sb-block" style="text-align:center;padding:10px;">
<?= $adSidebarMiddle ?>
</div>
<?php endif; ?>

<?php if (!empty($popularTags)): ?>
<div class="sb-block">
<h3><i class="fas fa-tags"></i> জনপ্রিয় ট্যাগ</h3>
<div style="padding:10px 12px;display:flex;flex-wrap:wrap;gap:5px">
<?php foreach ($popularTags as $pt => $ptc): ?>
<a href="?q=<?= urlencode($pt) ?>" class="tag-pill"><i class="fas fa-hashtag"></i> <?= htmlspecialchars($pt) ?></a>
<?php endforeach; ?>
</div>
</div>
<?php endif; ?>
</aside>

<main class="kol-main">

<?php if (!empty($adContentTop)) echo $adContentTop; ?>

<?php if ($page === 'videos' || $page === 'video'): ?>
<div class="video-page-sec">
    <h2 class="sec-title"><span style="background:var(--red);color:#fff;width:32px;height:32px;border-radius:7px;display:inline-flex;align-items:center;justify-content:center;font-size:14px;margin-right:8px"><i class="fas fa-video"></i></span> ভিডিও সংবাদ</h2>
    <?php if (!empty($videos)): ?>
        <div class="video-page-grid">
            <?php foreach ($videos as $vid):
                $videoCode = $vid['code'] ?? '';
                $_vpEmbedUrl = '';
                $_vpPoster = '';
                $_vpIsVideoFile = false;

                // Extract embed URL from the code field
                if (!empty($videoCode)) {
                    if (preg_match('/src=["\']?([^"\'>\s]+)["\']?/i', $videoCode, $_srcM)) {
                        $_vpEmbedUrl = $_srcM[1];
                    } else {
                        $_vpEmbedUrl = trim($videoCode);
                    }
                }

                // Convert to embed URL + get poster
                if (!empty($_vpEmbedUrl)) {
                    // YouTube
                    if (preg_match('#(?:youtube\.com/(?:watch\?v=|embed/|v/|shorts/)|youtu\.be/|youtube-nocookie\.com/embed/)([A-Za-z0-9_-]{6,15})#', $_vpEmbedUrl, $_ytM)) {
                        $_vpEmbedUrl = 'https://www.youtube.com/embed/' . $_ytM[1] . '?autoplay=1&rel=0';
                        $_vpPoster = 'https://img.youtube.com/vi/' . $_ytM[1] . '/hqdefault.jpg';
                    }
                    // Vimeo
                    elseif (preg_match('#vimeo\.com/(?:video/)?(\d+)#', $_vpEmbedUrl, $_vmM)) {
                        $_vpEmbedUrl = 'https://player.vimeo.com/video/' . $_vmM[1] . '?autoplay=1';
                    }
                    // Facebook
                    elseif (preg_match('#facebook\.com#i', $_vpEmbedUrl)) {
                        $_vpEmbedUrl = 'https://www.facebook.com/plugins/video.php?href=' . rawurlencode($_vpEmbedUrl) . '&show_text=false&width=560&height=315&autoplay=1';
                    }
                    // Direct video file
                    elseif (preg_match('#\.(mp4|webm|ogg|mov|m4v)#i', $_vpEmbedUrl)) {
                        $_vpIsVideoFile = true;
                    }
                    // Already an embed URL — ensure autoplay=1 for click-to-play
                    elseif (strpos($_vpEmbedUrl, 'youtube.com/embed/') !== false || strpos($_vpEmbedUrl, 'player.vimeo.com') !== false) {
                        if (strpos($_vpEmbedUrl, 'autoplay=1') === false) {
                            $_vpEmbedUrl .= (strpos($_vpEmbedUrl, '?') !== false ? '&' : '?') . 'autoplay=1';
                        }
                    }
                }
            ?>
            <div class="vp-card" data-embed="<?= htmlspecialchars($_vpEmbedUrl) ?>"<?= $_vpIsVideoFile ? ' data-video-file="' . htmlspecialchars($_vpEmbedUrl) . '"' : '' ?> style="cursor:pointer">
                <div class="video-embed vp-embed-box">
                    <?php if (!empty($_vpPoster)): ?>
                        <img class="vp-poster" src="<?= htmlspecialchars($_vpPoster) ?>" alt="<?= htmlspecialchars(bn_to_en($vid['title'])) ?>" loading="lazy" style="width:100%;height:100%;object-fit:cover;position:absolute;top:0;left:0;z-index:2;">
                    <?php elseif ($_vpIsVideoFile): ?>
                        <video class="vp-poster" src="<?= htmlspecialchars($_vpEmbedUrl) ?>" muted preload="metadata" style="width:100%;height:100%;object-fit:cover;position:absolute;top:0;left:0;z-index:2;"></video>
                    <?php else: ?>
                        <div style="position:absolute;inset:0;background:linear-gradient(135deg,#1a1a1a,#2d2d2d);display:flex;align-items:center;justify-content:center;z-index:1;">
                            <span style="color:rgba(255,255,255,.4);font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:1px;"><i class="fas fa-video"></i> Video</span>
                        </div>
                    <?php endif; ?>
                    <div class="vp-play-btn" style="position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);width:56px;height:56px;background:rgba(183,28,28,.85);border-radius:50%;display:flex;align-items:center;justify-content:center;z-index:3;box-shadow:0 2px 12px rgba(0,0,0,.4);pointer-events:none;">
                        <i class="fas fa-play" style="color:#fff;font-size:20px;margin-left:3px;"></i>
                    </div>
                </div>
                <div class="vp-body">
                    <h3 class="vp-title"><?= htmlspecialchars(bn_to_en($vid['title'])) ?></h3>
                    <p class="vp-date"><i class="far fa-calendar-alt"></i> <?= date("d M Y", strtotime($vid['created_at'])) ?></p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="no-res">
            <i class="fas fa-video"></i>
            <h3>কোনো ভিডিও নেই</h3>
            <p>এই মুহূর্তে কোনো ভিডিও উপলব্ধ নেই।</p>
        </div>
    <?php endif; ?>
</div>
<style>
.vp-embed-box{position:relative;overflow:hidden}
.vp-card:hover .vp-play-btn{background:var(--red);transform:translate(-50%,-50%) scale(1.12);box-shadow:0 4px 20px rgba(183,28,28,.5)}
.vp-play-btn{transition:all .2s}
.vp-card:hover .vp-poster{transform:scale(1.05)}
.vp-poster{transition:transform .3s}
</style>
<?php elseif ($page === 'single' && $singleNews): 
    $shareUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://" . ($_SERVER['HTTP_HOST'] ?? 'localhost') . ($_SERVER['REQUEST_URI'] ?? '/');
    $shareTitle = htmlspecialchars(bn_to_en($singleNews['title']));
    $shareTitleEnc = urlencode($shareTitle);
    $shareUrlEnc = urlencode($shareUrl);
?>
<article class="single-wrap">
<div style="margin-bottom:10px;">
<?php
// ★ v7.31 MULTI-CATEGORY FIX: সংবাদে একাধিক ক্যাটাগরি নির্বাচিত থাকলে
//   breadcrumb-এ সবগুলো দেখাবে (আগে শুধু প্রথমটি দেখাত)।
$__snCats = !empty($singleNews['all_categories']) ? $singleNews['all_categories'] : (array)($singleNews['category'] ?? '');
foreach ($__snCats as $__snCi => $__snCn): if ($__snCn === '' || $__snCn === null) continue; ?>
<a href="?cat=<?= urlencode($__snCn) ?>" class="cb"<?= $__snCi > 0 ? ' style="margin-left:5px"' : '' ?>><?= htmlspecialchars(en_label($__snCn)) ?></a>
<?php endforeach; ?>
<?php
// ★ v7.31: নির্বাচিত সব সাব-ক্যাটাগরি golden badge হিসেবে দেখাবে
$__snSubs = $singleNews['all_subcategories'] ?? [];
$__snCatKeys = [];
foreach ($__snCats as $__snCn2) { $k = cat_norm_key((string)$__snCn2); if ($k !== '') $__snCatKeys[$k] = true; }
foreach ($__snSubs as $__snSb): if (empty($__snSb['name'])) continue; if (isset($__snCatKeys[cat_norm_key((string)$__snSb['name'])])) continue; ?>
<a href="?cat=<?= urlencode($__snCats[0] ?? ($singleNews['category'] ?? '')) ?>&sub=<?= (int)$__snSb['id'] ?>" class="cb" style="background:var(--gold);color:#000;margin-left:5px;text-transform:capitalize;"><?= htmlspecialchars(en_label($__snSb['name'])) ?></a>
<?php endforeach; ?>
</div>

<!-- মূল টাইটেল এখানে দেখাবে (পরিবর্তন করা হবে না) -->
<h1 class="news-title"><?= $shareTitle ?></h1>

<!-- NEWS SHARE BUTTONS START -->
<div class="news-share-container">
    <span class="news-share-label">শেয়ার করুন:</span>
    <a href="https://www.facebook.com/sharer/sharer.php?u=<?= $shareUrlEnc ?>" target="_blank" rel="noopener noreferrer" class="news-share-btn share-fb" aria-label="Share on Facebook"><i class="fab fa-facebook-f"></i></a>
    <a href="https://twitter.com/intent/tweet?text=<?= $shareTitleEnc ?>&url=<?= $shareUrlEnc ?>" target="_blank" rel="noopener noreferrer" class="news-share-btn share-x" aria-label="Share on Twitter"><i class="fab fa-x-twitter"></i></a>
    <a href="https://api.whatsapp.com/send?text=<?= $shareTitleEnc ?>%20<?= $shareUrlEnc ?>" target="_blank" rel="noopener noreferrer" class="news-share-btn share-wa" aria-label="Share on WhatsApp"><i class="fab fa-whatsapp"></i></a>
    <a href="https://www.linkedin.com/sharing/share-offsite/?url=<?= $shareUrlEnc ?>" target="_blank" rel="noopener noreferrer" class="news-share-btn share-li" aria-label="Share on LinkedIn"><i class="fab fa-linkedin-in"></i></a>
    <button class="news-share-btn share-copy" id="copyLinkBtn" aria-label="Copy Link"><i class="fas fa-link"></i></button>
</div>
<!-- NEWS SHARE BUTTONS END -->

<div class="single-meta">
<span><i class="far fa-clock"></i> <?= formatDateI18n($singleNews['created_at']) ?></span>
<span><i class="far fa-user"></i> <span translate="no" class="notranslate">সংবাদ সংকলন</span></span>
<?php if (!empty($singleNews['tags'])): ?>
<span><i class="fas fa-tags"></i> <?= htmlspecialchars(bn_to_en($singleNews['tags'])) ?></span>
<?php endif; ?>
</div>

<!-- হেডলাইন এখানে দেখাবে (ছবির আগে) -->
<?php if (!empty($singleNews['headline'])): ?>
    <div class="single-headline">
        <?= htmlspecialchars(bn_to_en($singleNews['headline'])) ?>
    </div>
<?php endif; ?>

<?php if (!empty($singleNews['image'])): ?>
<div class="single-img"><img src="<?= newsImage($singleNews['image'], $placeholderImg) ?>" alt="<?= htmlspecialchars(bn_to_en($singleNews['title'])) ?>" decoding="async" fetchpriority="high"></div>
<?php endif; ?>
<?php
 $content = $singleNews['content'];

 $content = preg_replace_callback(
    '~(?<!src=["\'])https?://(?:www\.)?(?:youtube\.com/(?:watch\?v=|embed/|v/)|youtu\.be/)([a-zA-Z0-9_-]{11})(?:\S*)~i',
    function($matches) {
        return '<div class="news-video-wrapper"><iframe src="https://www.youtube.com/embed/' . $matches[1] . '?rel=0&modestbranding=1" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe></div>';
    },
    $content
);

 $content = preg_replace_callback(
    '/<iframe[^>]+src=["\'](https?:\/\/(?:www\.)?(?:youtube(?:-nocookie)?\.com\/(?:embed\/|v\/)|youtu\.be\/)([a-zA-Z0-9_-]{11})\S*)["\'][^>]*><\/iframe>/i',
    function($matches) {
        return '<div class="news-video-wrapper"><iframe src="https://www.youtube.com/embed/' . $matches[2] . '?rel=0&modestbranding=1" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe></div>';
    },
    $content
);

 $content = preg_replace_callback(
    '~(?<!src=["\'])https?://(?:www\.)?vimeo\.com/([0-9]+)(?:\S*)~i',
    function($matches) {
        return '<div class="news-video-wrapper"><iframe src="https://player.vimeo.com/video/' . $matches[1] . '" frameborder="0" allow="autoplay; fullscreen; picture-in-picture" allowfullscreen></iframe></div>';
    },
    $content
);

 $content = preg_replace_callback(
    '/<iframe[^>]+src=["\'](https?:\/\/(?:www\.)?player\.vimeo\.com\/video\/([0-9]+)\S*)["\'][^>]*><\/iframe>/i',
    function($matches) {
        return '<div class="news-video-wrapper"><iframe src="https://player.vimeo.com/video/' . $matches[2] . '" frameborder="0" allow="autoplay; fullscreen; picture-in-picture" allowfullscreen></iframe></div>';
    },
    $content
);

 $content = preg_replace_callback(
    '~(?<!src=["\'])https?://(?:www\.)?(?:twitter|x)\.com/(?:[^/]+/status|i/web/status)/([0-9]+)(?:\S*)~i',
    function($matches) {
        $tweet_id = $matches[1];
        $embed_url = 'https://platform.twitter.com/embed/Tweet.html?id=' . $tweet_id;
        return '<div class="twitter-embed-wrapper"><iframe src="' . $embed_url . '" frameborder="0" allow="autoplay; fullscreen" allowfullscreen></iframe></div>';
    },
    $content
);

 $content = preg_replace_callback(
    '/<iframe[^>]+src=["\'](https?:\/\/platform\.twitter\.com\/embed\/Tweet\.html\?[^"\']+)["\'][^>]*><\/iframe>/i',
    function($matches) {
        return '<div class="twitter-embed-wrapper"><iframe src="' . $matches[1] . '" frameborder="0" allow="autoplay; fullscreen" allowfullscreen></iframe></div>';
    },
    $content
);

  // ★ v7.39 EMPTY-BOX GAP FIX: মূল ছবির নিচে লেখা শুরুর আগের খালি বক্স
 //   (লাল দাগ-ওয়ালা ফাঁক) সরানো — DOM-ভিত্তিক নিরাপদ ফিল্টার, ভেতরে
 //   লেখা/ছবি/ভিডিও থাকা এলিমেন্ট কখনো স্পর্শ করে না।
 if (function_exists('remove_empty_styled_boxes')) {
     $content = remove_empty_styled_boxes($content);
 }

// ★ v7.32 IMAGE SIZE FIX: content-এর <img> ট্যাগ থেকে inline width/height ও
 //   style-এর সাইজ-প্রপার্টি সরিয়ে দেওয়া হচ্ছে — এডিটরে পেস্ট করা বিশাল ছবি
 //   অন্যথায় CSS-এর max-width/max-height সীমা override করে পুরো পর্দা দখল করত।
 $content = preg_replace_callback('/<img\b[^>]*>/i', function($m) {
     $tag = $m[0];
     // (১) width=".."/height=".." অ্যাট্রিবিউট সরাই — কোটেড ভ্যালুর ভেতরের width=.. রক্ষা পাবে
     $tag = preg_replace_callback(
         '/("[^"]*"|\'[^\']*\')|((?<![-\w])(?:width|height)\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+))/i',
         function($mm) { return $mm[1]; },
         $tag
     );
     // (২) style="width:800px;height:600px" — শুধু সাইজ-প্রপার্টি সরাই, বাকি style থাকবে
     //     ([\"\']) কোট-অক্ষর ধরে রাখে, \2 ব্যাকরেফারেন্স একই কোট বন্ধ করে — দুই ধরনের কোটই কাজ করে
     $tag = preg_replace_callback(
         '/((?<![-\w])style\s*=\s*)(["\'])((?:(?!\2).)*)\2/i',
         function($s) {
             $clean = preg_replace('/(?:^|;)\s*(?:width|height|min-width|min-height|max-width|max-height)\s*:[^;]*/i', '', $s[3]);
             $clean = trim($clean, " ;");
             if ($clean === '') return '';   // খালি হলে style অ্যাট্রিবিউটই সরে যাবে
             return $s[1] . $s[2] . $clean . $s[2];
         },
         $tag
     );
     // (৩) সরে যাওয়া অ্যাট্রিবিউটের ফাঁকা স্পেস গুছিয়ে দিই (কোটেড ভ্যালু অপরিবর্তিত থাকবে)
     $tag = preg_replace_callback(
         '/("[^"]*"|\'[^\']*\')|\s{2,}/',
         function($mm) { return $mm[1] !== '' ? $mm[1] : ' '; },
         $tag
     );
     return $tag;
 }, $content);

 $paragraphs = preg_split('/(<\/p>)/', $content, -1, PREG_SPLIT_DELIM_CAPTURE);
 $out = ''; $paraCount = 0;
foreach ($paragraphs as $i => $p) {
    $out .= $p;
    if ($p === '</p>') {
        $paraCount++;
        if ($paraCount === 1 && !empty($adAfter1st)) $out .= $adAfter1st;
        if ($paraCount === 2 && !empty($adAfter2nd)) $out .= $adAfter2nd;
        if ($paraCount === 3 && !empty($adAfter3rd)) $out .= $adAfter3rd;
        if ($paraCount === 5 && !empty($adContentMiddle)) $out .= $adContentMiddle;
    }
}
echo '<div class="single-content">' . bn_to_en_html($out) . '</div>';
?>
<!-- ★ v7.40 EMPTY-BLOCK JS NET: সার্ভারে DOMDocument না থাকলেও যেন খালি বক্স/
   খালি প্যারা বাদ না পড়ে না যায় সে জন্য ব্রাউজার-সাইডেও একবার পরিষ্কার —
   শুধু whitespace/&nbsp; আছে এমন (লেখা/ছবি/ভিডিও-বিহীন) ব্লক সরানো হয়। -->
<script>
(function(){
    var root = document.querySelector('.single-content');
    if (!root) return;
    var keep = 'img,iframe,video,audio,object,embed,canvas,svg,input,button,select,textarea,a,form';
    var sel = 'p,div,span,table,figure,figcaption,blockquote,aside,section,article,h1,h2,h3,h4,h5,h6,ul,ol,li';
    function clean(scope){
        var nodes = scope.querySelectorAll(sel);
        for (var i = nodes.length - 1; i >= 0; i--) {
            var el = nodes[i];
            if (el.querySelector(keep)) continue;
            var t = (el.textContent || '').replace(/[\s\u00A0\u200B\u200C\u200D\uFEFF]+/g, '');
            if (t === '') { el.parentNode && el.parentNode.removeChild(el); }
        }
    }
    try { clean(root); } catch(e) {}
    document.addEventListener('DOMContentLoaded', function(){ try { clean(root); } catch(e) {} });
})();
</script>

<?php
// ★ FIX: "ট্যাগ:" লেবেল সবসময় দেখাবে — ট্যাগ না থাকলেও লেবেল ফাঁকা থাকবে (blank)
$sTags = !empty($singleNews['tags']) ? array_filter(array_map('trim', explode(',', $singleNews['tags']))) : [];
?>
<div class="single-tags">
<span class="single-tags-label"><i class="fas fa-tags"></i> ট্যাগ:</span>
<?php if (!empty($sTags)): foreach ($sTags as $st): ?>
<a href="?q=<?= urlencode($st) ?>" class="tag-pill"><i class="fas fa-hashtag"></i> <?= htmlspecialchars($st) ?></a>
<?php endforeach; endif; ?>
</div>
</article>

<?php if (!empty($adContentBottom)) echo $adContentBottom; ?>

<?php if (!empty($related)): ?>
<div class="rel-sec">
<h2 class="sec-title">সম্পর্কিত সংবাদ</h2>
<div class="rel-grid">
<?php foreach ($related as $ri): ?>
<a href="?page=single&id=<?= $ri['id'] ?>" class="nc">
<div class="nc-img"><img src="<?= newsImage($ri['image'], $placeholderImg) ?>" alt="" loading="lazy" decoding="async"></div>
<div class="nc-body">
<div class="nc-cat"><?= htmlspecialchars(en_label($ri['category'])) ?><?php if (!empty($ri['subcategory'])): ?> <span style="color:#D4950A">/ <?= htmlspecialchars(en_label($ri['subcategory'])) ?></span><?php endif; ?></div>
<div class="nc-foot">
<h3><?= htmlspecialchars(bn_to_en($ri['title'])) ?></h3>
<div class="nc-meta"><span class="nc-source"><i class="fas fa-user"></i><span translate="no" class="notranslate">সংবাদ সংকলন</span></span><span><i class="far fa-clock"></i> <?= timeAgoI18n($ri['created_at']) ?></span></div>
</div>
</div>
</a>
<?php endforeach; ?>
</div>
</div>
<?php endif; ?>

<?php elseif ($searchQuery && empty($pagedGrid) && empty($displayFeatured)): ?>
<div class="no-res">
<i class="fas fa-search"></i>
<h3>"<?= htmlspecialchars($searchQuery) ?>" পাওয়া যায়নি</h3>
<p>অন্য কিছু দিয়ে খুঁজে দেখুন।</p>
<a href="?">হোমে ফিরুন</a>
</div>

<?php else: ?>

<?php /* ★ FIX v7.27: !$currentSub সরানো হয়েছে — যাতে subcategory page-এও
   feat-section (1 boro latest news banner + "শীর্ষ সংবাদ" side panel) দেখায়। */ ?>
<?php if (!empty($displayFeatured) && !$searchQuery && !$archYear && !$archMonth): ?>
<div class="feat-section">
<?php $fm = $displayFeatured[0]; $fsItems = array_slice($displayFeatured, 1); ?>
<div class="feat-grid">
<a href="?page=single&id=<?= $fm['id'] ?>" class="feat-main">
<div class="feat-img"><img src="<?= newsImage($fm['image'], $placeholderImg) ?>" alt="" loading="lazy" decoding="async"></div>
<div class="ov">
<span class="cb"><?= htmlspecialchars(en_label($fm['category'])) ?><?php if (!empty($fm['subcategory'])): ?> / <?= htmlspecialchars(en_label($fm['subcategory'])) ?><?php endif; ?></span>
<h2><?= htmlspecialchars(bn_to_en($fm['title'])) ?></h2>
<div class="feat-author"><span class="fa-icon"><i class="fas fa-user-edit"></i></span><span class="fa-name" translate="no">সংবাদ সংকলন</span></div>
<?php if (!empty($fm['excerpt'])): ?><p><?= htmlspecialchars(bn_to_en($fm['excerpt'])) ?></p><?php endif; ?>
</div>
</a>
<?php /* ★ FIX v7.25: feat-side panel সবসময় দেখাবে — এতে কিছু news না থাকলেও
   panel (title সহ) দেখাবে এবং ভেতরে "শীর্ষ সংবাদ নেই" বার্তা দেখাবে। */ ?>
<div class="feat-side">
    <div class="feat-side-title"><i class="fas fa-star"></i> শীর্ষ সংবাদ</div>
    <?php if (!empty($fsItems)): ?>
    <?php foreach ($fsItems as $fsi): ?>
    <a href="?page=single&id=<?= $fsi['id'] ?>" class="feat-si">
    <img src="<?= newsImage($fsi['image'], $placeholderImgSm) ?>" alt="" loading="lazy" decoding="async">
    <div class="pi">
    <div class="fcs"><?= htmlspecialchars(en_label($fsi['category'])) ?><?php if (!empty($fsi['subcategory'])): ?> / <?= htmlspecialchars(en_label($fsi['subcategory'])) ?><?php endif; ?></div>
    <h3><?= htmlspecialchars(bn_to_en($fsi['title'])) ?></h3>
    <div class="fdt"><i class="far fa-clock"></i> <?= timeAgoI18n($fsi['created_at']) ?></div>
    </div>
    </a>
    <?php endforeach; ?>
    <?php else: ?>
    <div style="padding:30px 15px;text-align:center;color:var(--muted);font-size:13px">
        <i class="fas fa-newspaper" style="font-size:28px;opacity:.3;display:block;margin-bottom:8px"></i>
        শীর্ষ সংবাদ নেই
    </div>
    <?php endif; ?>
</div>
</div>
</div>
<?php endif; ?>

<?php if (!$searchQuery && !$currentSub && !$currentCat && !$archYear && !$archMonth && $page === 'home' && !empty($homeVideos) && $showHomeVideos): ?>
<div class="vid-sec">
<h2 class="sec-title"><span style="background:var(--red);color:#fff;width:32px;height:32px;border-radius:7px;display:inline-flex;align-items:center;justify-content:center;font-size:14px;margin-right:8px"><i class="fas fa-play" style="margin-left:2px"></i></span> ভিডিও সংবাদ</h2>
<div class="vid-grid">
<?php
 $vidMain = array_shift($homeVideos);
 $vidEmbed = '';
if (!empty($vidMain['code'])) { $vidEmbed = extractVideoEmbedUrl($vidMain['code']); } elseif (!empty($vidMain['video_url'])) { $vidEmbed = extractVideoEmbedUrl($vidMain['video_url']); }
 $vidPoster = !empty($vidMain['thumbnail']) ? newsImage($vidMain['thumbnail'], '') : '';
if (empty($vidPoster)) { $vidPoster = videoThumbUrl($vidEmbed); }
if (empty($vidPoster)) $vidPoster = $placeholderImg;
 $vidCat = $vidMain['category_name'] ?? 'ভিডিও';
?>
<?php if(!empty($vidEmbed)): ?>
<div class="vid-main" data-embed="<?= htmlspecialchars($vidEmbed) ?>">
<img class="vid-poster" src="<?= htmlspecialchars($vidPoster) ?>" alt="<?= htmlspecialchars(bn_to_en($vidMain['title'] ?? '')) ?>" loading="lazy" decoding="async">
<span class="vid-play"><i class="fas fa-play" style="margin-left:3px"></i></span>
<div class="vid-info">
<span class="cb"><?= htmlspecialchars($vidCat) ?></span>
<h3><?= htmlspecialchars(bn_to_en($vidMain['title'] ?? '')) ?></h3>
<div class="vdt"><i class="far fa-clock"></i> <?= timeAgoI18n($vidMain['created_at'] ?? 'now') ?></div>
</div>
</div>
<?php else: ?>
<div style="grid-column: 1/-1; text-align:center; padding: 30px; color:var(--muted);">
    <i class="fas fa-video-slash" style="font-size:32px; margin-bottom:10px; opacity:0.3; display:block;"></i>
    <p>No videos available at the moment.</p>
</div>
<?php endif; ?>

<?php if (!empty($homeVideos)): ?>
<div class="vid-side">
<?php foreach ($homeVideos as $v):
 $vEmbed = '';
if (!empty($v['code'])) { $vEmbed = extractVideoEmbedUrl($v['code']); } elseif (!empty($v['video_url'])) { $vEmbed = extractVideoEmbedUrl($v['video_url']); }
 $vThumb = !empty($v['thumbnail']) ? newsImage($v['thumbnail'], '') : '';
if (empty($vThumb)) { $vThumb = videoThumbUrl($vEmbed); }
if (empty($vThumb)) $vThumb = $placeholderImgSm;
 $vCat = $v['category_name'] ?? 'ভিডিও';
?>
<?php if(!empty($vEmbed)): ?>
<div class="vid-card" data-embed="<?= htmlspecialchars($vEmbed) ?>">
<div class="vid-thumb">
<img src="<?= htmlspecialchars($vThumb) ?>" alt="" loading="lazy" decoding="async">
<span class="vid-sm-play"><i class="fas fa-play" style="margin-left:2px"></i></span>
</div>
<div class="vc-info">
<?php if ($vCat !== 'ভিডিও'): ?><div class="vc-cat"><?= htmlspecialchars($vCat) ?></div><?php endif; ?>
<h4><?= htmlspecialchars(bn_to_en($v['title'] ?? '')) ?></h4>
<div class="vc-time"><i class="far fa-clock"></i> <?= timeAgoI18n($v['created_at'] ?? 'now') ?></div>
</div>
</div>
<?php endif; ?>
<?php endforeach; ?>
</div>
<?php endif; ?>
</div>
</div>
<?php endif; ?>

<?php
 $showStandardNewsGrid = !empty($pagedGrid);
// ★ FIX v7.24: Homepage-এ "সর্বশেষ সংবাদ" news grid বন্ধ করা হলো (user request)।
//   feat-section-এর ভেতরে feat-side "শীর্ষ সংবাদ" panel আগের মতোই দেখাবে।
//   Homepage-এর জন্য শুধু cat-panel-sec (জাতীয়/আন্তর্জাতিক/খেলাধুলা ইত্যাদি) + feat-section দেখাবে।
//   Category page / search / archive page-এ news grid আগের মতোই কাজ করবে।
if ($page === 'home' && !$searchQuery && !$currentSub && !$currentCat && !$archYear && !$archMonth) {
    $showStandardNewsGrid = false;
}
?>

<?php if ($showStandardNewsGrid): ?>
<div class="news-sec">
    <?php if ($searchQuery): ?>
    <h2 class="sec-title">সার্চ: "<?= htmlspecialchars($searchQuery) ?>"</h2>
    <?php elseif ($archYear && $archMonth): ?>
    <h2 class="sec-title">আর্কাইভ: <?= htmlspecialchars((($SITE_LANG === 'en') ? ($enMonths[$archMonth] ?? '') : ($bnMonths[$archMonth] ?? '')) . ' ' . $archYear) ?></h2>
    <?php elseif ($currentSub && $currentSubData): ?>
    <h2 class="sec-title"><?= htmlspecialchars(en_label((mb_strtolower(trim($currentSubData['category_name'] ?? '')) === 'the country') ? ucfirst($currentSubData['name']) : $currentSubData['name'])) ?></h2>
    <?php elseif ($currentCat): ?>
    <h2 class="sec-title"><?= htmlspecialchars(en_label($currentCat)) ?></h2>
    <?php else: ?>
    <h2 class="sec-title">সর্বশেষ সংবাদ</h2>
    <?php endif; ?>
    <div class="news-grid" id="newsGridContainer">
        <?php foreach ($pagedGrid as $ni): ?>
        <a href="?page=single&id=<?= $ni['id'] ?>" class="nc">
            <div class="nc-img"><img src="<?= newsImage($ni['image'], $placeholderImg) ?>" alt="" loading="lazy" decoding="async"></div>
            <div class="nc-body">
                <div class="nc-cat"><?= htmlspecialchars(en_label($ni['category'])) ?><?php if (!empty($ni['subcategory'])): ?> <span style="color:#D4950A">/ <?= htmlspecialchars(en_label($ni['subcategory'])) ?></span><?php endif; ?></div>
                <div class="nc-foot">
                <h3><?= htmlspecialchars(bn_to_en($ni['title'])) ?></h3>
                <?php if (!empty($ni['excerpt'])): ?><p><?= htmlspecialchars(bn_to_en($ni['excerpt'])) ?></p><?php endif; ?>
                <div class="nc-meta">
                    <span class="nc-source"><i class="fas fa-user"></i><span translate="no" class="notranslate">সংবাদ সংকলন</span></span>
                    <span><i class="far fa-clock"></i> <?= timeAgoI18n($ni['created_at']) ?></span>
                    <span><i class="far fa-eye"></i> <?= htmlspecialchars($ni['views'] ?? '0') ?></span>
                </div>
                </div>
            </div>
        </a>
        <?php endforeach; ?>
    </div>
    <?= $paginationHTML ?>
</div>
<?php if (!empty($adContentMiddle)) echo $adContentMiddle; ?>
<?php /* ★ FIX v7.27: $currentSub সরানো হয়েছে — subcategory page-এ banner
   ($displayFeatured) থাকলে "no results" দেখাবে না; শুধু সত্যিই খালি থাকলেই
   দেখাবে (empty($displayFeatured) তখন true)। */ ?>
<?php elseif (empty($displayFeatured) || $searchQuery || $archYear || $archMonth): ?>
<div class="no-res">
    <i class="fas fa-newspaper"></i>
    <h3>কোনো সংবাদ পাওয়া যায়নি</h3>
    <a href="?">হোমে ফিরুন</a>
</div>
<?php endif; ?>

<?php if (!$searchQuery && !$currentSub && !$currentCat && !$archYear && !$archMonth && $page === 'home'): ?>
    <?php foreach ($homePanelData as $hpName => $hpData): $hpInfo = $hpData['info']; $hpItems = $hpData['items']; ?>
    <div class="cat-panel-sec">
        <div class="cat-panel-head">
            <h2 class="cat-panel-title" style="color:<?= $hpInfo['color'] ?>"><i class="fas <?= $hpInfo['icon'] ?>"></i> <?= htmlspecialchars(en_label($hpName)) ?></h2>
            <a href="?cat=<?= urlencode($hpName) ?>" class="cat-panel-all">সব দেখুন <i class="fas fa-arrow-right"></i></a>
        </div>
        <div class="cat-panel-row">
            <?php if (empty($hpItems)): ?>
            <p style="grid-column:1/-1;text-align:center;color:var(--muted);padding:20px;">এই বিভাগে কোনো সংবাদ নেই।</p>
            <?php else: ?>
            <?php foreach ($hpItems as $hpi): ?>
            <a href="?page=single&id=<?= $hpi['id'] ?>" class="cat-panel-card">
                <div class="cpc-img"><img src="<?= newsImage($hpi['image'], $placeholderImg) ?>" alt="" loading="lazy" decoding="async"></div>
                <div class="cpc-body">
                    <h3><?= htmlspecialchars(bn_to_en($hpi['title'])) ?></h3>
                    <div class="cpc-time"><span class="cpc-ts"><i class="far fa-clock"></i> <?= timeAgoI18n($hpi['created_at']) ?></span> <span style="margin-left:5px;color:var(--red)"><?= htmlspecialchars(en_label($hpi['category'])) ?><?php if (!empty($hpi['subcategory'])): ?> / <?= htmlspecialchars(en_label($hpi['subcategory'])) ?><?php endif; ?></span></div>
                </div>
            </a>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
    <?php endforeach; ?>
<?php endif; ?>

<?php endif; ?>

</main>
</div>

<div class="ad-bottom-sec">
    <div class="ad-block">
        <div class="ad-label">- Advertisement -</div>
        <div class="ad-content">
            <?php if (!empty($adVals['ad_bottom_1_embed'])): ?>
                <?= $adVals['ad_bottom_1_embed'] ?>
            <?php else: ?>
                <div style="width:100%;max-width:728px;height:90px;margin:0 auto;display:flex;align-items:center;justify-content:center;background:repeating-linear-gradient(45deg,#f3efe9,#f3efe9 12px,#ece7df 12px,#ece7df 24px);border:1px dashed #c9c2b6;border-radius:6px;color:#8a8378;font-size:14px;font-weight:600;letter-spacing:1px;">বিজ্ঞাপনের জায়গা</div>
            <?php endif; ?>
        </div>
    </div>

    <div class="ad-block">
        <div class="ad-label">- Sponsored -</div>
        <div class="ad-content">
            <?php if (!empty($adVals['ad_bottom_2_embed'])): ?>
                <?= $adVals['ad_bottom_2_embed'] ?>
            <?php else: ?>
                <div style="width:100%;max-width:300px;height:250px;margin:0 auto;display:flex;align-items:center;justify-content:center;background:repeating-linear-gradient(45deg,#f3efe9,#f3efe9 12px,#ece7df 12px,#ece7df 24px);border:1px dashed #c9c2b6;border-radius:6px;color:#8a8378;font-size:14px;font-weight:600;letter-spacing:1px;">বিজ্ঞাপনের জায়গা</div>
            <?php endif; ?>
        </div>
    </div>
</div>

</div>

<?php if (!empty($nseTrackHTML) || empty($nseData)): ?>
<div class="nse-bar">
<div class="nse-lbl">
    <i class="fas fa-chart-line"></i> Share Market
    <span class="nse-live-badge" id="nseLiveBadge">LIVE</span>
    <span class="nse-closed-badge" id="nseClosedBadge">CLOSED</span>
</div>
<div class="nse-scroll">
<div class="nse-track" id="nseTrackContainer"><?= $nseTrackHTML ?></div>
</div>
</div>
<?php endif; ?>

<?php if (!empty($adFooterBanner)) echo $adFooterBanner; ?>

<?php
// ====== APP DOWNLOAD ICONS (Google Play + App Store) ★ v6.3 ======
// ★★ আপনার অ্যাপ পাবলিশ হলে শুধু নিচের ২টি লাইন বদলাবেন (অন্য কিছু ধরতে হবে না):
//   ('#' থাকা অবস্থায় ক্লিক করলে "নির্মাণাধীন" মডাল দেখাবে; আসল URL বসালে সরাসরি স্টোরে যাবে)
$PLAY_STORE_URL = '#';   // যেমন: 'https://play.google.com/store/apps/details?id=com.yoursite.app'
$APP_STORE_URL  = '#';   // যেমন: 'https://apps.apple.com/app/id123456789'
// আইকন দুটি সরাতে চাইলে false করুন:
$SHOW_APP_DOWNLOAD = true;

// ★ QR Code — অ্যাপ ডাউনলোড বা সাইট শেয়ার করার জন্য। QR-এর ভেতরে যে URL এম্বেড হবে
//   সেটি $QR_CODE_URL-এ দিন। খালি ('') রাখলে QR কোড দেখাবে না।
//   ডিফল্ট: বর্তমান সাইটের হোম URL। ভিজিটর মোবাইলে স্ক্যান করলে সরাসরি সেই পেজে যাবে।
$QR_CODE_URL = '';   // যেমন: 'https://play.google.com/store/apps/details?id=com.yoursite.app'
// QR কোডের ছবি সরাসরি api.qrserver.com থেকে ব্রাউজারে লোড হয় — সার্ভারে কোনো ফাইল লাগে না।
$SHOW_QR_CODE = true;
// --- নিচের অংশ অটোমেটিক; আইকন সাইটের Font Awesome ৬.৫ থেকে আসে, কোনো ছবি/ফোল্ডার লাগে না ---
$mkAppBadge = function ($href, $iconClass, $label) {
    $href = trim((string)$href);
    if (!$href) return '';
    // ★ URL এখনো '#' (অ্যাপ এখনো পাবলিশ হয়নি) → ক্লিক করলে "নির্মাণাধীন" মডাল দেখাবে
    //   QR কোডের মতোই একই পপআপ — window.showUnderConstruction()
    if ($href === '#') {
        return '<a class="app-badge app-badge-uc" href="#under-construction" data-uc-trigger="1" aria-label="' . $label . ' — নির্মাণাধীন" title="নির্মাণাধীন — শীঘ্রই আসছে"><i class="' . $iconClass . '"></i></a>';
    }
    // আসল স্টোর URL বসানো হলে নতুন ট্যাবে সরাসরি স্টোরে নিয়ে যাবে
    return '<a class="app-badge" href="' . htmlspecialchars($href) . '" target="_blank" rel="noopener" aria-label="' . $label . '"><i class="' . $iconClass . '"></i></a>';
};
$playBadgeHTML  = $SHOW_APP_DOWNLOAD ? $mkAppBadge($PLAY_STORE_URL, 'fab fa-google-play', 'Google Play') : '';
$appleBadgeHTML = $SHOW_APP_DOWNLOAD ? $mkAppBadge($APP_STORE_URL,  'fab fa-apple',       'App Store') : '';

// ★ QR code HTML তৈরি — ছবি এখন JS লাইব্রেরি দিয়ে ব্রাউজারেই তৈরি হয়
//   (কোনো বাহ্যিক image API লাগে না — api.qrserver.com ব্লক হলেও কাজ করবে)
$qrBadgeHTML = '';
if ($SHOW_QR_CODE) {
    // QR-এ যে URL এম্বেড হবে — $QR_CODE_URL খালি হলে বর্তমান সাইটের canonical URL ব্যবহার
    $qrTarget = trim((string)$QR_CODE_URL);
    if ($qrTarget === '') {
        // বর্তমান সাইটের হোম URL — ভিজিটর স্ক্যান করলে একই সাইটে আসবে
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $qrTarget = $scheme . '://' . $host . '/';
    }
    // খালি div — JS লাইব্রেরি লোড হলে এই div-এ QR canvas/svg তৈরি হবে
    // data-url অ্যাট্রিবিউটে টার্গেট URL রাখা হয়েছে
    // ★ ক্লিক করলে সরাসরি লিংকে না গিয়ে "নির্মাণাধীন" মডাল দেখাবে
    //   (QR স্ক্যান করলে তবুও $qrTarget-এ যাবে — শুধু ডেস্কটপে ক্লিকে মডাল)
    $qrBadgeHTML  = '<a class="ft-qr" href="#under-construction" id="ftQrTrigger" data-uc-trigger="1" aria-label="QR কোড — নির্মাণাধীন" title="নির্মাণাধীন — শীঘ্রই আসছে">';
    $qrBadgeHTML .= '<div id="ftQrCode" data-url="' . htmlspecialchars($qrTarget, ENT_QUOTES) . '" style="width:38px;height:38px"></div>';
    $qrBadgeHTML .= '</a>';
}
?>
<footer class="kol-footer">
<div class="container">
<div class="ft-grid">
<div class="ft-about">
<h3 translate="no" class="notranslate">সংবাদ সংকলন</h3>
<p translate="no" class="notranslate">সত্য ও বিশ্বস্ত সংবাদ প্রতিদিন। বাংলায় সর্বশেষ খবর, বিশ্লেষণ ও মতামত পড়ুন <span translate="no" class="notranslate">সংবাদ সংকলনে</span>।</p>
<div class="ft-social">
<a href="#" class="sf" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
<a href="#" class="sx" aria-label="Twitter"><i class="fab fa-x-twitter"></i></a>
<a href="#" class="sy" aria-label="YouTube"><i class="fab fa-youtube"></i></a>
<a href="#" class="si" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
<a href="#" class="st" aria-label="Telegram"><i class="fab fa-telegram-plane"></i></a>
</div>
<?php if ($playBadgeHTML !== '' || $appleBadgeHTML !== ''): ?>
<div class="ft-app-badges"><?= $playBadgeHTML ?><?= $appleBadgeHTML ?></div>
<?php endif; ?>
<?php if ($qrBadgeHTML !== ''): ?>
<div class="ft-qr-wrap"><?= $qrBadgeHTML ?></div>
<?php endif; ?>
</div>
<div>
<h3>বিভাগসমূহ</h3>
<ul class="ft-links">
<?php /* ★ v7.34: sidebar সুইচ OFF → ফুটারের ক্যাটাগরি লিস্টেও আর্কাইভ বাদ (ফুটার সাইডবার সুইচ মেনে চলে) */
$__ftCats = $ARCHIVE_SIDEBAR ? $__sbCats : array_values(array_filter($__sbCats, function ($ffc) { return cat_norm_key($ffc['name']) !== cat_norm_key('আর্কাইভ'); }));
foreach (array_slice($__ftCats, 0, 6) as $fc): ?>
<li><a href="?cat=<?= urlencode($fc['name']) ?>"><?= htmlspecialchars(en_label($fc['name'])) ?></a></li>
<?php endforeach; ?>
</ul>
</div>
<div>
<h3>দ্রুত লিংক</h3>
<ul class="ft-links">
<li><a href="?">হোম</a></li>
<li><a href="<?= htmlspecialchars($EPAPER_URL) ?>" target="_blank" rel="noopener"><i class="far fa-newspaper"></i> ই-পেপার</a></li>
<li><a href="?cat=জাতীয়">জাতীয়</a></li>
<li><a href="?cat=আন্তর্জাতিক">আন্তর্জাতিক</a></li>
<li><a href="?cat=খেলাধুলা">খেলাধুলা</a></li>
<li><a href="?cat=বিনোদন">বিনোদন</a></li>
<li><a href="?cat=প্রযুক্তি">প্রযুক্তি</a></li>
</ul>
</div>
<div class="ft-contact">
<h4><i class="fas fa-address-card"></i>&nbsp; যোগাযোগ</h4>
<ul class="ft-contact-list">
<?php if (!empty($contactVals['contact_address'])): ?>
<li class="ft-addr-item"><i class="fas fa-map-marker-alt"></i><span><?= htmlspecialchars($contactVals['contact_address']) ?></span></li>
<?php endif; ?>
<?php if (!empty($contactVals['contact_email_1'])): ?>
<li class="ft-addr-item"><i class="fas fa-envelope"></i><a href="mailto:<?= htmlspecialchars($contactVals['contact_email_1']) ?>"><?= htmlspecialchars($contactVals['contact_email_1']) ?></a></li>
<?php endif; ?>
<?php if (!empty($contactVals['contact_phone'])): ?>
<li class="ft-addr-item"><i class="fas fa-phone"></i><a href="tel:<?= htmlspecialchars($contactVals['contact_phone']) ?>"><?= htmlspecialchars($contactVals['contact_phone']) ?></a></li>
<?php endif; ?>
<?php if (!empty($contactVals['contact_whatsapp'])): ?>
<li class="ft-addr-item"><i class="fab fa-whatsapp"></i><a href="https://wa.me/<?= preg_replace('/[^0-9+]/', '', $contactVals['contact_whatsapp']) ?>" target="_blank" rel="noopener"><?= htmlspecialchars($contactVals['contact_whatsapp']) ?></a></li>
<?php endif; ?>
<?php if (!empty($contactVals['contact_office_hours'])): ?>
<li class="ft-addr-item"><i class="far fa-clock"></i><span><?= htmlspecialchars($contactVals['contact_office_hours']) ?></span></li>
<?php endif; ?>
</ul>
</div>
</div>
<div class="ft-bottom">
<div class="ft-visitor" title="Live Visitor Counter">
<span class="v-dot" aria-hidden="true"></span>
<span class="v-label">Visitor</span>
<span class="v-count"><?= $visitorCountFormatted ?></span>
</div>
&copy; <?= date('Y') ?> <a href="?" translate="no" class="notranslate">সংবাদ সংকলন</a>। সর্বস্বত্ব সংরক্ষিত।
</div>
</div>
</footer>

<button class="sb-toggle" id="sbToggle" aria-label="Sidebar Toggle"><i class="fas fa-bars"></i></button>

<?php
// ★ v2: শুধুমাত্র single news page-এ TTS প্যানেল দেখাবে (হোমপেজে নয়)।
// ইউজার যখন কোনো খবরে ক্লিক করে পড়তে যাবে, তখনই এই প্যানেল দেখাবে।
if ($page === 'single' && !empty($singleNews)): ?>
<!-- ====== BENGALI FEMALE ANCHOR WIDGET (TTS News Reader) ====== -->
<!-- Floating Avatar Button -->
<button id="bnAnchorFab" class="bn-anchor-fab" aria-label="সংবাদ শুনুন" title="সংবাদ শুনুন (বাংলা অ্যাঙ্কর)">
    <span class="fab-pulse-ring"></span>
    <svg viewBox="0 0 200 200" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
        <defs>
            <radialGradient id="bnGradFace" cx="50%" cy="40%" r="60%">
                <stop offset="0%" stop-color="#FBD9B6"/>
                <stop offset="100%" stop-color="#E8B89A"/>
            </radialGradient>
            <linearGradient id="bnGradHair" x1="0%" y1="0%" x2="0%" y2="100%">
                <stop offset="0%" stop-color="#3a1f10"/>
                <stop offset="100%" stop-color="#1a0e08"/>
            </linearGradient>
            <linearGradient id="bnGradBlouse" x1="0%" y1="0%" x2="0%" y2="100%">
                <stop offset="0%" stop-color="#D32F2F"/>
                <stop offset="100%" stop-color="#7F0000"/>
            </linearGradient>
        </defs>
        <!-- Bg circle -->
        <circle cx="100" cy="100" r="98" fill="#FFFDF7" stroke="#B71C1C" stroke-width="3"/>
        <!-- Body (saree blouse) -->
        <path d="M 30 200 Q 30 160 80 145 Q 100 142 120 145 Q 170 160 170 200 Z" fill="url(#bnGradBlouse)"/>
        <!-- Neck -->
        <rect x="88" y="120" width="24" height="22" fill="#E8B89A"/>
        <!-- Necklace -->
        <path d="M 85 138 Q 100 145 115 138" stroke="#D4950A" stroke-width="1.5" fill="none"/>
        <circle cx="100" cy="146" r="2.5" fill="#D4950A"/>
        <!-- Hair back -->
        <path d="M 55 95 Q 50 50 100 42 Q 150 50 145 95 L 145 130 Q 130 110 100 110 Q 70 110 55 130 Z" fill="url(#bnGradHair)"/>
        <g class="bn-head-group">
            <!-- Face -->
            <ellipse cx="100" cy="95" rx="36" ry="42" fill="url(#bnGradFace)"/>
            <!-- Hair front (side-swept bangs) -->
            <path d="M 62 80 Q 70 55 100 53 Q 130 55 138 80 Q 130 70 115 72 Q 95 75 80 88 Q 70 80 62 80 Z" fill="url(#bnGradHair)"/>
            <!-- Eyebrows -->
            <path d="M 76 86 Q 84 83 92 86" stroke="#2a1810" stroke-width="1.8" fill="none" stroke-linecap="round"/>
            <path d="M 108 86 Q 116 83 124 86" stroke="#2a1810" stroke-width="1.8" fill="none" stroke-linecap="round"/>
            <!-- Eyes -->
            <ellipse class="bn-anchor-eye left" cx="84" cy="96" rx="3.5" ry="4.5" fill="#1a1a1a"/>
            <ellipse class="bn-anchor-eye right" cx="116" cy="96" rx="3.5" ry="4.5" fill="#1a1a1a"/>
            <!-- Eye highlights -->
            <circle cx="85" cy="94" r="1" fill="#fff"/>
            <circle cx="117" cy="94" r="1" fill="#fff"/>
            <!-- Nose -->
            <path d="M 100 100 L 97 112 Q 100 114 103 112 Z" fill="#D4A582" opacity="0.6"/>
            <!-- Lips (closed mouth - default state) -->
            <g class="bn-mouth-closed">
                <path d="M 90 122 Q 100 126 110 122 Q 100 130 90 122 Z" fill="#B03A2E"/>
                <path d="M 90 122 Q 100 124 110 122" stroke="#7B1F1A" stroke-width="0.5" fill="none"/>
            </g>
            <!-- Lips (open mouth - speaking state) -->
            <g class="bn-mouth-open">
                <ellipse cx="100" cy="125" rx="9" ry="5" fill="#7B1F1A"/>
                <ellipse cx="100" cy="124" rx="6" ry="3" fill="#C0392B"/>
                <path d="M 91 122 Q 100 126 109 122" stroke="#5a1a15" stroke-width="1" fill="none"/>
            </g>
            <!-- Earrings -->
            <circle cx="65" cy="108" r="2.5" fill="#D4950A"/>
            <circle cx="65" cy="113" r="1.5" fill="#D4950A"/>
            <circle cx="135" cy="108" r="2.5" fill="#D4950A"/>
            <circle cx="135" cy="113" r="1.5" fill="#D4950A"/>
            <!-- Bindi (red dot on forehead) -->
            <circle cx="100" cy="74" r="2.5" fill="#B71C1C"/>
        </g>
    </svg>
</button>

<!-- Anchor Panel (expanded) -->
<div id="bnAnchorPanel" class="bn-anchor-panel" role="dialog" aria-label="বাংলা সংবাদ অ্যাঙ্কর">
    <div class="bn-anchor-header">
        <div class="ah-title"><i class="fas fa-microphone"></i> বাংলা সংবাদ অ্যাঙ্কর</div>
        <button type="button" class="bn-anchor-close" id="bnAnchorClose" aria-label="বন্ধ করুন">&times;</button>
    </div>
    <div class="bn-anchor-body">
        <div class="bn-anchor-avatar" id="bnAnchorAvatar">
            <svg viewBox="0 0 200 200" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <defs>
                    <radialGradient id="bnGradFace2" cx="50%" cy="40%" r="60%">
                        <stop offset="0%" stop-color="#FBD9B6"/>
                        <stop offset="100%" stop-color="#E8B89A"/>
                    </radialGradient>
                    <linearGradient id="bnGradHair2" x1="0%" y1="0%" x2="0%" y2="100%">
                        <stop offset="0%" stop-color="#3a1f10"/>
                        <stop offset="100%" stop-color="#1a0e08"/>
                    </linearGradient>
                    <linearGradient id="bnGradBlouse2" x1="0%" y1="0%" x2="0%" y2="100%">
                        <stop offset="0%" stop-color="#D32F2F"/>
                        <stop offset="100%" stop-color="#7F0000"/>
                    </linearGradient>
                </defs>
                <circle cx="100" cy="100" r="98" fill="#FFFDF7" stroke="#B71C1C" stroke-width="3"/>
                <path d="M 30 200 Q 30 160 80 145 Q 100 142 120 145 Q 170 160 170 200 Z" fill="url(#bnGradBlouse2)"/>
                <rect x="88" y="120" width="24" height="22" fill="#E8B89A"/>
                <path d="M 85 138 Q 100 145 115 138" stroke="#D4950A" stroke-width="1.5" fill="none"/>
                <circle cx="100" cy="146" r="2.5" fill="#D4950A"/>
                <path d="M 55 95 Q 50 50 100 42 Q 150 50 145 95 L 145 130 Q 130 110 100 110 Q 70 110 55 130 Z" fill="url(#bnGradHair2)"/>
                <g class="bn-head-group">
                    <ellipse cx="100" cy="95" rx="36" ry="42" fill="url(#bnGradFace2)"/>
                    <path d="M 62 80 Q 70 55 100 53 Q 130 55 138 80 Q 130 70 115 72 Q 95 75 80 88 Q 70 80 62 80 Z" fill="url(#bnGradHair2)"/>
                    <path d="M 76 86 Q 84 83 92 86" stroke="#2a1810" stroke-width="1.8" fill="none" stroke-linecap="round"/>
                    <path d="M 108 86 Q 116 83 124 86" stroke="#2a1810" stroke-width="1.8" fill="none" stroke-linecap="round"/>
                    <ellipse class="bn-anchor-eye left" cx="84" cy="96" rx="3.5" ry="4.5" fill="#1a1a1a"/>
                    <ellipse class="bn-anchor-eye right" cx="116" cy="96" rx="3.5" ry="4.5" fill="#1a1a1a"/>
                    <circle cx="85" cy="94" r="1" fill="#fff"/>
                    <circle cx="117" cy="94" r="1" fill="#fff"/>
                    <path d="M 100 100 L 97 112 Q 100 114 103 112 Z" fill="#D4A582" opacity="0.6"/>
                    <g class="bn-mouth-closed">
                        <path d="M 90 122 Q 100 126 110 122 Q 100 130 90 122 Z" fill="#B03A2E"/>
                        <path d="M 90 122 Q 100 124 110 122" stroke="#7B1F1A" stroke-width="0.5" fill="none"/>
                    </g>
                    <g class="bn-mouth-open">
                        <ellipse cx="100" cy="125" rx="9" ry="5" fill="#7B1F1A"/>
                        <ellipse cx="100" cy="124" rx="6" ry="3" fill="#C0392B"/>
                        <path d="M 91 122 Q 100 126 109 122" stroke="#5a1a15" stroke-width="1" fill="none"/>
                    </g>
                    <circle cx="65" cy="108" r="2.5" fill="#D4950A"/>
                    <circle cx="65" cy="113" r="1.5" fill="#D4950A"/>
                    <circle cx="135" cy="108" r="2.5" fill="#D4950A"/>
                    <circle cx="135" cy="113" r="1.5" fill="#D4950A"/>
                    <circle cx="100" cy="74" r="2.5" fill="#B71C1C"/>
                </g>
            </svg>
        </div>
        <div class="bn-anchor-info">
            <div class="bn-anchor-status" id="bnAnchorStatus"><span class="stat-dot"></span><span id="bnStatusText">প্রস্তুত। সংবাদ শুনতে ক্লিক করুন।</span></div>
            <div id="bnVoiceBadge" style="display:flex;gap:6px;align-items:center;font-size:10px;color:var(--muted)"><i class="fas fa-volume-up" style="color:var(--gold)"></i> <span>বাংলা নারী কণ্ঠ</span></div>
        </div>
    </div>
    <div class="bn-anchor-controls">
        <button type="button" class="bn-act-btn primary" id="bnReadBtn"><i class="fas fa-play"></i> শুনুন</button>
        <button type="button" class="bn-act-btn" id="bnStopBtn" disabled><i class="fas fa-stop"></i> থামান</button>
        <button type="button" class="bn-act-btn" id="bnHideBtn" title="টেক্সট দেখান/লুকান"><i class="fas fa-eye-slash"></i> লুকান</button>
        <button type="button" class="bn-act-btn" id="bnPanelHideBtn" title="প্যানেল হাইড করুন"><i class="fas fa-chevron-down"></i> হাইড</button>
    </div>
    <div class="bn-anchor-text-wrap" id="bnTextWrap" style="display:none;">
        <div class="bn-text-head">
            <span class="bn-text-label"><i class="fas fa-align-left"></i> পড়া হচ্ছে</span>
            <button type="button" class="bn-text-toggle" id="bnTextToggle" aria-label="টেক্সট দেখান/লুকান" title="টেক্সট দেখান/লুকান"><i class="fas fa-eye"></i></button>
        </div>
        <div class="bn-anchor-text-preview" id="bnTextPreview"></div>
    </div>
</div>
<!-- ====== END BENGALI FEMALE ANCHOR WIDGET ====== -->
<?php endif; // end single-news-only widget ?>

<!-- Permission Popup -->
<div id="allowNewsPopup" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.7);z-index:100000;align-items:center;justify-content:center;">
    <div style="background:#fff;padding:40px 30px;border-radius:12px;text-align:center;max-width:380px;width:90%;box-shadow:0 10px 30px rgba(0,0,0,.3);">
        <div style="width:70px;height:70px;background:#FFF0F0;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 20px;">
            <i class="fas fa-bell" style="font-size:32px;color:var(--red);"></i>
        </div>
        <h3 style="font-family:'Noto Serif Bengali',serif;margin-bottom:15px;color:#333;font-size:22px;font-weight:700;"><?= ($SITE_LANG === 'en') ? 'Enable Notifications?' : 'নোটিফিকেশন চালু করবেন?' ?></h3>
        <p style="font-size:16px;color:#333;margin-bottom:25px;font-weight:600;"><?= ($SITE_LANG === 'en') ? 'You will receive system notifications (on Windows) when new news is published.' : 'নতুন খবর প্রকাশিত হলে সিস্টেমে (Windows-এ) নোটিফিকেশন পাবেন।' ?></p>
        <div style="display:flex;justify-content:center;gap:15px;">
            <button id="btnAllowYes" style="background:var(--red);color:#fff;border:none;padding:10px 40px;border-radius:5px;cursor:pointer;font-weight:bold;font-size:16px;font-family:'Hind Siliguri',sans-serif;"><?= ($SITE_LANG === 'en') ? 'Yes' : 'হ্যাঁ' ?></button>
            <button id="btnAllowNo" style="background:#fff;color:var(--red);border:1px solid var(--red);padding:10px 40px;border-radius:5px;cursor:pointer;font-weight:bold;font-size:16px;font-family:'Hind Siliguri',sans-serif;"><?= ($SITE_LANG === 'en') ? 'No' : 'না' ?></button>
        </div>
    </div>
</div>

<!-- HTML Fallback Popup for New News -->
<style>
@keyframes nnPopupSlideIn { 0% { transform: translateX(120%); opacity: 0; } 100% { transform: translateX(0); opacity: 1; } }
@keyframes nnPopupPulse { 0%,100% { box-shadow: 0 10px 30px rgba(0,0,0,.3), 0 0 0 0 rgba(183,28,28,.5); } 50% { box-shadow: 0 10px 30px rgba(0,0,0,.3), 0 0 0 12px rgba(183,28,28,0); } }
#newNewsPopup { animation: nnPopupSlideIn .4s ease-out, nnPopupPulse 2s infinite 0.4s !important; }
</style>
<div id="newNewsPopup" style="display:none;position:fixed;bottom:20px;right:20px;width:350px;max-width:90%;background:#fff;border-radius:10px;box-shadow:0 10px 30px rgba(0,0,0,.3);z-index:100000;overflow:hidden;border-top:4px solid var(--red);">
    <div style="padding:15px 20px;display:flex;align-items:center;gap:15px;">
        <div style="width:40px;height:40px;background:rgba(183,28,28,.1);border-radius:50%;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
            <i class="fas fa-bell" style="color:var(--red);font-size:18px;"></i>
        </div>
        <div style="flex:1;">
            <h4 style="font-family:'Noto Serif Bengali',serif;font-size:14px;font-weight:700;margin:0 0 4px 0;color:#333;"><?= ($SITE_LANG === 'en') ? 'New news has been published!' : 'নতুন খবর প্রকাশিত হয়েছে!' ?></h4>
            <p id="newNewsTitleFallback" style="font-size:13px;color:#666;margin:0;line-height:1.4;"></p>
        </div>
        <button id="btnCloseNewNews" style="background:none;border:none;color:#999;cursor:pointer;font-size:16px;padding:5px;">&times;</button>
    </div>
    <a id="newNewsLinkFallback" href="#" style="display:block;text-align:center;padding:10px;background:var(--red);color:#fff;text-decoration:none;font-weight:bold;font-size:13px;font-family:'Hind Siliguri',sans-serif;"><?= ($SITE_LANG === 'en') ? 'Read Now' : 'এখনই পড়ুন' ?></a>
</div>

<!-- ★ v6.8: নোটিফিকেশন বেল বাটন — সিস্টেম নোটিফিকেশন চালু না থাকলে বাম-নিচে কর্নারে ভাসবে;
     ক্লিক করলে পারমিশন পপ-আপ খুলবে (JS শর্ত অনুযায়ী দেখানো/লুকানো হয়) -->
<style>
@keyframes nnBellPulse { 0% { box-shadow: 0 0 0 0 rgba(183,28,28,.45); } 70% { box-shadow: 0 0 0 14px rgba(183,28,28,0); } 100% { box-shadow: 0 0 0 0 rgba(183,28,28,0); } }
#notifyBellBtn { animation: nnBellPulse 2s infinite; transition: transform .2s ease; }
#notifyBellBtn:hover { transform: scale(1.08); }
</style>
<div id="notifyBellBtn" style="display:none;position:fixed;bottom:20px;left:20px;width:48px;height:48px;background:var(--red);color:#fff;border-radius:50%;z-index:99999;align-items:center;justify-content:center;cursor:pointer;box-shadow:0 4px 15px rgba(0,0,0,.3);">
    <i class="fas fa-bell" style="font-size:20px;"></i>
</div>

<?php if (!empty($adPopup)): ?>
<!-- FIX: Changed from display:none to opacity:0 to prevent AdSense/script blocking -->
<div id="popupAdOverlay" style="opacity:0;pointer-events:none;visibility:hidden;position:fixed;inset:0;background:rgba(0,0,0,.6);z-index:100001;align-items:center;justify-content:center;transition:opacity .3s ease;">
    <div style="position:relative;max-width:500px;width:90%;background:#fff;border-radius:10px;overflow:hidden;box-shadow:0 10px 40px rgba(0,0,0,.3);">
        <button onclick="closePopupAd()" style="position:absolute;top:8px;right:10px;z-index:10;background:rgba(0,0,0,.5);color:#fff;border:none;width:28px;height:28px;border-radius:50%;cursor:pointer;font-size:16px;">&times;</button>
        <?= $adPopup ?>
    </div>
</div>
<script>
function closePopupAd() {
    var o = document.getElementById('popupAdOverlay');
    if (o) {
        o.style.opacity = '0';
        o.style.pointerEvents = 'none';
        o.style.visibility = 'hidden';
    }
}
setTimeout(function(){
    var o=document.getElementById('popupAdOverlay');
    if(o){
        o.style.opacity='1';
        o.style.pointerEvents='auto';
        o.style.visibility='visible';
        o.style.display='flex';
    }
},5000);
document.addEventListener('click',function(e){
    if(e.target.id==='popupAdOverlay') closePopupAd();
});
</script>
<?php endif; ?>

<!-- Google Translate removed — separate index-en.php file used instead -->
<!-- Hidden Google Translate container kept for safety in case any old code references it -->
<div id="google_translate_element" style="display:none;"></div>

<!-- ================================================== -->
<!-- LIVE CLOCK & DATE UPDATE SCRIPT                  -->
<!-- JS Clock added to completely remove white bg      -->
<!-- ================================================== -->
<script>
(function () {
  function pad(n) {
    n = String(n);
    return n.length < 2 ? '0' + n : n;
  }

  var dayNames = ['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];
  var monthNames = ['January','February','March','April','May','June','July','August','September','October','November','December'];

  var IST_OFFSET_MS = 5.5 * 60 * 60 * 1000;
  var serverOffset = 0;

  function fetchApiTime() {
    try {
      fetch('https://timeapi.world/api/time/Asia/Kolkata')
        .then(function(response) {
          if (!response.ok) throw new Error('API error');
          return response.json();
        })
        .then(function(data) {
          var apiTimestamp = null;
          if (data.unixtime) {
            apiTimestamp = parseInt(data.unixtime, 10) * 1000;
          } else if (data.datetime) {
            var d = new Date(data.datetime);
            if (!isNaN(d.getTime())) apiTimestamp = d.getTime();
          } else if (data.year && data.month && data.day) {
            var h = data.hour || data.hours || 0;
            var m = data.minute || data.minutes || 0;
            var s = data.second || data.seconds || 0;
            var d2 = new Date(Date.UTC(data.year, data.month - 1, data.day, h, m, s));
            if (!isNaN(d2.getTime())) apiTimestamp = d2.getTime();
          }
          if (apiTimestamp !== null && !isNaN(apiTimestamp)) {
            serverOffset = apiTimestamp - Date.now();
          }
        })
        .catch(function(e) {
          console.warn('Time API fetch failed, using browser time with IST offset');
        });
    } catch (e) {}
  }

  function updateClock() {
    try {
      var istTimestamp = Date.now() + serverOffset;
      istTimestamp = istTimestamp + IST_OFFSET_MS;
      var istDate = new Date(istTimestamp);

      var h = istDate.getUTCHours();
      var m = istDate.getUTCMinutes();
      var s = istDate.getUTCSeconds();
      
      // Convert to 12-hour format
      var ampm = h >= 12 ? 'PM' : 'AM';
      h = h % 12;
      h = h ? h : 12; // the hour '0' should be '12'
      
      var timeStr = pad(h) + ':' + pad(m) + ':' + pad(s) + ' ' + ampm;
      var clockEl = document.getElementById('liveClock');
      if (clockEl) {
        clockEl.textContent = timeStr;
      }
    } catch (e) {}
  }

  function updateDate() {
    try {
      var istTimestamp = Date.now() + serverOffset;
      istTimestamp = istTimestamp + IST_OFFSET_MS;
      var istDate = new Date(istTimestamp);

      var dateEl = document.getElementById('liveDate');
      if (dateEl) {
        var day = dayNames[istDate.getUTCDay()];
        var month = monthNames[istDate.getUTCMonth()];
        var dateStr = pad(istDate.getUTCDate()) + ' ' + month + ' ' + istDate.getUTCFullYear() + ', ' + day;
        // ★ v7.25: Bengali calendar date shows again in English mode too (as before)
        if (window.__bengaliDateStr) dateStr += ' । ' + window.__bengaliDateStr;
        dateEl.innerHTML = '<i class="far fa-calendar-alt"></i> ' + dateStr;
      }
    } catch (e) {}
  }

  fetchApiTime();
  updateClock();
  updateDate();
  setInterval(function() {
    updateClock();
    updateDate();
  }, 1000);
  setInterval(fetchApiTime, 5 * 60 * 1000);
})();
</script>

<!-- ================================================== -->
<!-- NSE MARKET HOURS CHECK - Auto Live/Closed Badge   -->
<!-- UPDATED: Included Indian Stock Market Holidays    -->
<!-- ================================================== -->
<script>
(function () {
  function checkMarketStatus() {
    try {
      var now = new Date();
      var istTimestamp = now.getTime() + (5.5 * 60 * 60 * 1000);
      var istDate = new Date(istTimestamp);

      var day = istDate.getUTCDay();
      var hours = istDate.getUTCHours();
      var minutes = istDate.getUTCMinutes();
      var timeInMinutes = hours * 60 + minutes;

      var year = istDate.getUTCFullYear();
      var month = istDate.getUTCMonth() + 1; // 1-12
      var date = istDate.getUTCDate();

      // Format current date to YYYY-MM-DD
      var dateStr = year + '-' + (month < 10 ? '0' + month : month) + '-' + (date < 10 ? '0' + date : date);

      // List of NSE/BSE Trading Holidays (2024 to 2028)
      var marketHolidays = [
        // 2024 Holidays
        "2024-01-26", "2024-03-25", "2024-03-29", "2024-04-11", "2024-04-17",
        "2024-04-23", "2024-05-01", "2024-05-23", "2024-06-17", "2024-07-17",
        "2024-08-15", "2024-10-02", "2024-11-01", "2024-11-15", "2024-12-25",
        
        // 2025 Holidays
        "2025-02-26", "2025-03-14", "2025-03-31", "2025-04-10", "2025-04-14",
        "2025-04-18", "2025-05-01", "2025-08-15", "2025-08-16", "2025-10-02",
        "2025-10-21", "2025-11-05", "2025-12-25",
        
        // 2026 Holidays
        "2026-01-26", "2026-02-16", "2026-03-04", "2026-03-26", "2026-04-02",
        "2026-04-10", "2026-05-01", "2026-08-15", "2026-10-02", "2026-11-10",
        "2026-12-25",
        
        // 2027 Holidays
        "2027-01-26", "2027-03-24", "2027-03-26", "2027-05-01", "2027-08-15",
        "2027-10-02", "2027-10-30", "2027-12-25",
        
        // 2028 Holidays
        "2028-01-26", "2028-03-13", "2028-03-31", "2028-05-01", "2028-08-15",
        "2028-10-02", "2028-10-18", "2028-12-25"
      ];

      // Check if today is a holiday
      var isHoliday = marketHolidays.indexOf(dateStr) !== -1;

      var isWeekday = day >= 1 && day <= 5;
      
      // Market hours: 9:15 AM to 3:30 PM
      // 9 * 60 + 15 = 555
      // 15 * 60 + 30 = 930
      var isMarketHours = timeInMinutes >= 555 && timeInMinutes < 930; 
      
      var isMarketOpen = isWeekday && isMarketHours && !isHoliday;

      var liveBadge = document.getElementById('nseLiveBadge');
      var closedBadge = document.getElementById('nseClosedBadge');

      if (liveBadge && closedBadge) {
        if (isMarketOpen) {
          liveBadge.classList.add('show');
          closedBadge.classList.add('hide');
        } else {
          liveBadge.classList.remove('show');
          closedBadge.classList.remove('hide');
        }
      }
    } catch (e) {
      console.warn('Market status check error:', e);
    }
  }

  checkMarketStatus();
  setInterval(checkMarketStatus, 60000);
})();
</script>

<!-- ================================================== -->
<!-- MAIN APPLICATION SCRIPT                           -->
<!-- ================================================== -->
<script>
function escapeHtml(text) {
    if(!text) return '';
    var map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
    return String(text).replace(/[&<>"']/g, function(m) { return map[m]; });
}

(function(){
var sbToggle=document.getElementById('sbToggle'),kolSidebar=document.getElementById('kolSidebar'),kolLayout=document.getElementById('kolLayout'),sbClose=document.getElementById('sbClose');

function toggleSidebar(){
    kolLayout.classList.toggle('sb-hidden');
    var icon=sbToggle.querySelector('i');
    if(kolLayout.classList.contains('sb-hidden')){icon.className='fas fa-bars';sbToggle.title='Show Sidebar';}
    else{icon.className='fas fa-times';sbToggle.title='Hide Sidebar';}
}
if(sbToggle)sbToggle.addEventListener('click',toggleSidebar);
if(sbClose)sbClose.addEventListener('click',function(){if(!kolLayout.classList.contains('sb-hidden'))toggleSidebar();});
if(sbToggle){if(kolLayout.classList.contains('sb-hidden')){sbToggle.querySelector('i').className='fas fa-bars';}else{sbToggle.querySelector('i').className='fas fa-times';}}

document.querySelectorAll('.sb-st').forEach(function(btn){btn.addEventListener('click',function(e){e.preventDefault();e.stopPropagation();var cat=this.getAttribute('data-stog');var sl=document.querySelector('.sb-sl[data-ssubs="'+cat+'"]');if(sl)sl.classList.toggle('open');this.classList.toggle('open');});});

function closeAllInlineDrops(){document.querySelectorAll('.kn-inline.open').forEach(function(el){el.classList.remove('open');var d=el.querySelector('.kn-drop');if(d){d.style.top='';d.style.left='';}});}
document.querySelectorAll('.kn-inline .kn-arrow').forEach(function(arrow){arrow.addEventListener('click',function(e){e.preventDefault();e.stopPropagation();var inline=this.closest('.kn-inline'),drop=inline.querySelector('.kn-drop'),wasOpen=inline.classList.contains('open');closeAllInlineDrops();if(!wasOpen){inline.classList.add('open');var r=inline.getBoundingClientRect();drop.style.top=r.bottom+'px';drop.style.left=r.left+'px';}});});
document.addEventListener('click',function(e){if(!e.target.closest('.kn-inline'))closeAllInlineDrops();});
window.addEventListener('scroll',function(){closeAllInlineDrops();},{passive:true});

var moreBtn=document.getElementById('knMoreBtn'),morePanel=document.getElementById('knPanel');
if(moreBtn&&morePanel){
    moreBtn.addEventListener('click',function(e){e.stopPropagation();morePanel.classList.toggle('open');moreBtn.classList.toggle('is-active');});
    document.addEventListener('click',function(e){if(!morePanel.contains(e.target)&&e.target!==moreBtn&&!moreBtn.contains(e.target)){morePanel.classList.remove('open');moreBtn.classList.remove('is-active');}});
}

// FIX: If clicking the text link, navigate normally instead of just toggling
document.querySelectorAll('.kn-pl-link.has-psubs').forEach(function(row){row.addEventListener('click',function(e){if(e.target.closest('.kn-sub-link')||e.target.closest('.kpn'))return;var cat=this.getAttribute('data-pcat');var sl=document.querySelector('.kn-subs[data-psubs="'+cat+'"]');var tb=this.querySelector('.kn-sub-tog');if(sl)sl.classList.toggle('open');if(tb)tb.classList.toggle('open');});});
document.querySelectorAll('.kn-sub-tog').forEach(function(btn){btn.addEventListener('click',function(e){e.preventDefault();e.stopPropagation();var cat=this.getAttribute('data-ptog');var sl=document.querySelector('.kn-subs[data-psubs="'+cat+'"]');if(sl)sl.classList.toggle('open');this.classList.toggle('open');});});

document.addEventListener('click',function(e){
    // ★ v3.107: Click-to-play for .vid-main, .vid-card (home) AND .vp-card (video page)
    //    Videos DON'T load until user clicks. On click, poster+play button is replaced
    //    with an iframe (YouTube/Vimeo/Facebook) or <video> (direct files).
    var vm=e.target.closest('.vid-main,.vid-card,.vp-card');
    if(!vm)return;
    // Don't re-load if already playing
    if(vm.classList.contains('video-playing'))return;
    var emb=vm.getAttribute('data-embed');
    var videoFile=vm.getAttribute('data-video-file');
    if(!emb && !videoFile)return;
    vm.classList.add('video-playing');

    // For .vp-card: only replace the embed box (keep title/date below)
    // For .vid-main/.vid-card: replace entire content (poster IS the card)
    var target = vm.querySelector('.vp-embed-box') || vm;
    target.innerHTML='';

    if(videoFile){
        // Direct video file → <video> tag with controls
        var vid=document.createElement('video');
        vid.controls=true;vid.autoplay=true;vid.preload='metadata';
        vid.style.cssText='width:100%;height:100%;position:absolute;top:0;left:0;border:0;object-fit:contain;z-index:10;';
        var src=document.createElement('source');
        src.src=videoFile;
        vid.appendChild(src);
        target.appendChild(vid);
    } else if(emb){
        // YouTube/Vimeo/Facebook → <iframe>
        var ifr=document.createElement('iframe');
        ifr.src=emb;
        ifr.setAttribute('frameborder','0');ifr.setAttribute('allowfullscreen','1');
        ifr.setAttribute('allow','accelerometer;autoplay;clipboard-write;encrypted-media;gyroscope;picture-in-picture');
        ifr.style.cssText='width:100%;height:100%;position:absolute;top:0;left:0;border:0;z-index:10';
        target.appendChild(ifr);
    }
});

if(window.innerWidth<=1024){document.querySelectorAll('.kol-sidebar a').forEach(function(link){link.addEventListener('click',function(){kolSidebar.classList.remove('open');kolLayout.classList.remove('sb-hidden');});});}

// ====== Language Switcher dropdown (single-file mode) ======
var langBtn      = document.getElementById('langBtn');
var langDropdown = document.getElementById('langDropdown');
function closeLangDD() {
    if (!langDropdown) return;
    langDropdown.style.display = 'none';
    if (langBtn) {
        langBtn.setAttribute('aria-expanded', 'false');
        langBtn.classList.remove('open');
        var c = langBtn.querySelector('.fa-chevron-down');
        if (c) c.style.transform = '';
    }
}
function openLangDD() {
    if (!langDropdown) return;
    langDropdown.style.display = 'block';
    if (langBtn) {
        langBtn.setAttribute('aria-expanded', 'true');
        langBtn.classList.add('open');
        var c = langBtn.querySelector('.fa-chevron-down');
        if (c) c.style.transform = 'rotate(180deg)';
    }
}
if (langBtn && langDropdown) {
    langBtn.addEventListener('click', function(e) {
        e.preventDefault(); e.stopPropagation();
        if (langDropdown.style.display === 'block') closeLangDD(); else openLangDD();
    });
    document.addEventListener('click', function(e) {
        if (!langDropdown.contains(e.target) && e.target !== langBtn && !langBtn.contains(e.target)) {
            closeLangDD();
        }
    });
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') closeLangDD();
    });
}

// ====== Hamburger Menu dropdown (admin option) ======
var hamBtn      = document.getElementById('hamBtn');
var hamDropdown = document.getElementById('hamDropdown');
function closeHamDD() {
    if (!hamDropdown) return;
    hamDropdown.classList.remove('open');
    if (hamBtn) {
        hamBtn.classList.remove('open');
        hamBtn.setAttribute('aria-expanded', 'false');
    }
}
function openHamDD() {
    if (!hamDropdown) return;
    hamDropdown.classList.add('open');
    if (hamBtn) {
        hamBtn.classList.add('open');
        hamBtn.setAttribute('aria-expanded', 'true');
    }
}
if (hamBtn && hamDropdown) {
    hamBtn.addEventListener('click', function(e) {
        e.preventDefault(); e.stopPropagation();
        if (hamDropdown.classList.contains('open')) closeHamDD(); else openHamDD();
    });
    document.addEventListener('click', function(e) {
        if (!hamDropdown.contains(e.target) && e.target !== hamBtn && !hamBtn.contains(e.target)) {
            closeHamDD();
        }
    });
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') closeHamDD();
    });
}

// (Old single-button TTS removed — now using Bengali Female Anchor widget)

// ====== COPY LINK FUNCTIONALITY FOR SHARE BUTTONS ======
var copyBtn = document.getElementById('copyLinkBtn');
if(copyBtn) {
    copyBtn.addEventListener('click', function(e) {
        e.preventDefault();
        e.stopPropagation();
        var tempInput = document.createElement("input");
        tempInput.value = window.location.href;
        document.body.appendChild(tempInput);
        tempInput.select();
        tempInput.setSelectionRange(0, 99999); // For mobile devices
        try {
            document.execCommand('copy');
            var icon = copyBtn.querySelector('i');
            var oldClass = icon.className;
            icon.className = 'fas fa-check';
            setTimeout(function() { icon.className = oldClass; }, 2000);
        } catch(err) {}
        document.body.removeChild(tempInput);
    });
}
// ======================================================

// ====== BACKGROUND AJAX FETCH FOR NSE STOCKS (SPEEDS UP PAGE LOAD) ======
setTimeout(function(){
    fetch('?ajax_nse=1').then(function(r){return r.json();}).then(function(res){
        if(res.status === 'fresh' && res.data) {
            var track = document.getElementById('nseTrackContainer');
            if(track) {
                var items = [];
                res.data.forEach(function(ni){
                    if(!ni.fetched) return;
                    var cls = ni.change >= 0 ? 'nse-up' : 'nse-down';
                    var sign = ni.change >= 0 ? '+' : '';
                    items.push('<div class="nse-si"><span class="nse-sym">' + escapeHtml(ni.short) + '</span><span class="nse-pr">' + number_format(ni.price, 2) + '</span><span class="nse-chg ' + cls + '">' + sign + number_format(ni.change, 2) + ' (' + sign + number_format(ni.changePct, 2) + '%)</span></div>');
                });
                if(items.length > 0) {
                    track.innerHTML = items.join('') + items.join('');
                }
            }
        }
    }).catch(function(e){console.warn('NSE background fetch error:', e);});
}, 100);

function number_format(number, decimals) {
    if (isNaN(number)) return '0.00';
    return parseFloat(number).toFixed(decimals);
}
// =====================================================

var latestNewsId = <?= $latestNewsId ?>;
var allowNewsPopup = document.getElementById('allowNewsPopup');
var newNewsPopup = document.getElementById('newNewsPopup');
var newNewsTitleFallback = document.getElementById('newNewsTitleFallback');
var newNewsLinkFallback = document.getElementById('newNewsLinkFallback');
var btnCloseNewNews = document.getElementById('btnCloseNewNews');
var currentNewNewsId = 0;
var newsInterval;

// ★ v6.5: sw.js ফাইল নেই — service worker registration বাদ (পেজ-লেভেল Notification যথেষ্ট, localhost-এ কাজ করে)

// FIX: bell icon theke Yes/No click na howa porjonto kono notification dekhabe na.
//   - "granted" = user Yes click koreche -> notification on
//   - "denied"  = user No click koreche  -> notification off
//   - null      = ekhono Yes/No click koreni -> kono notification na
function getNewsAllowed() {
    try { return localStorage.getItem('news_popup_allowed'); } catch(e) { return null; }
}

function showSystemNotification(title, body, url) {
    if (!("Notification" in window) || Notification.permission !== "granted") return false;
    var options = {
        body: body,
        icon: 'data:image/svg+xml,%3Csvg xmlns="http://www.w3.org/2000/svg" width="96" height="96"%3E%3Crect width="96" height="96" rx="18" fill="%23B71C1C"/%3E%3Ctext x="50%25" y="54%25" dominant-baseline="middle" text-anchor="middle" font-size="46" fill="%23fff" font-family="sans-serif"%3E%E0%A6%B8%E0%A6%82%3C/text%3E%3C/svg%3E',
        tag: 'new-news-' + url,
        data: { url: url }
    };
    try {
        // ★ v6.5: সরাসরি পেজ-লেভেল Notification (async SW-এর অপেক্ষায় আটকে থাকত না — এটাই ছিল মূল বাগ)
        var notification = new Notification(title, options);
        notification.onclick = function() {
            window.focus();
            window.location.href = url;
            notification.close();
        };
        return true;
    } catch (e) {
        console.error("Notification error:", e);
        return false;
    }
}

// ★ v6.8 FIX: আগে পপ-আপ আগেই খোলা থাকলে (যেমন লোড-পপ-আপ) নতুন খবরের পপ-আপ সম্পূর্ণ স্কিপ হয়ে যেত।
// এখন খোলা থাকলেও নতুন শিরোনাম আপডেট হবে ও হাইড টাইমার রিসেট হবে।
function showHtmlPopup(title, url) {
    if (!newNewsPopup) return;
    if (newNewsTitleFallback) newNewsTitleFallback.textContent = title;
    if (newNewsLinkFallback) newNewsLinkFallback.href = url;
    newNewsPopup.style.display = 'block';
    if (window.__nnPopupHideTimer) clearTimeout(window.__nnPopupHideTimer);
    window.__nnPopupHideTimer = setTimeout(function() {
        if (newNewsPopup) newNewsPopup.style.display = 'none';
    }, 10000);
}

if (btnCloseNewNews) {
    btnCloseNewNews.addEventListener('click', function() {
        if (newNewsPopup) newNewsPopup.style.display = 'none';
    });
}

// ★ v6.9 (সিস্টেম নোটিফিকেশন মোড): পেজ লোডের ৪ সেকেন্ড পর সর্বশেষ খবরটিও সিস্টেম
// নোটিফিকেশন (Windows টোস্ট) হিসেবে যাবে — ইউজারের নির্দেশে পেজের ভিতরের পপ-আপ বাদ।
// পারমিশন granted না হলে কিছুই দেখানো হবে না — পারমিশন পপ-আপ/বেল বাটন চালু করার পথ দেখাবে।
var NEWS_POPUP_ON_LOAD = <?= $NEWS_POPUP_ON_LOAD ? 'true' : 'false' ?>;
var latestNewsTitleJS = <?= $latestNewsTitleJS ?>;
function showLatestOnLoad() {
    if (!NEWS_POPUP_ON_LOAD || latestNewsId <= 0) return;
    // FIX: bell icon e Yes click na hole kono notification/popup dekhabe na
    if (getNewsAllowed() !== 'granted') return;
    var url = '?page=single&id=' + latestNewsId;
    // ★ FIX: সিস্টেম নোটিফিকেশন পাঠানোর চেষ্টা করা হবে; ব্যর্থ হলে (permission default/denied,
    // API অসমর্থিত, OS ব্লক) সবসময় পেজের ভিতরের HTML পপ-আপ দেখাবে — আগে পপ-আপ চুপচাপ মিস হতো।
    var systemShown = false;
    try {
        systemShown = showSystemNotification(<?= json_encode($SITE_LANG === 'en' ? 'New news published' : 'নতুন খবর প্রকাশিত হয়েছে') ?>, latestNewsTitleJS, url);
    } catch (e) { systemShown = false; }
    if (!systemShown) showHtmlPopup(latestNewsTitleJS, url);
}
if (NEWS_POPUP_ON_LOAD) {
    setTimeout(function() {
        if (allowNewsPopup && allowNewsPopup.style.display === 'flex') {
            // পারমিশন পপ-আপ খোলা থাকলে সেটা বন্ধ হওয়া পর্যন্ত অপেক্ষা (সর্বোচ্চ ~১৫ সেকেন্ড)
            var waitTries = 0;
            var waitIv = setInterval(function() {
                waitTries++;
                if (!allowNewsPopup || allowNewsPopup.style.display !== 'flex' || waitTries > 10) {
                    clearInterval(waitIv);
                    showLatestOnLoad();
                }
            }, 1500);
        } else {
            showLatestOnLoad();
        }
    }, 4000);
}

var __nnChecking = false;
function checkForNewNews() {
    if (__nnChecking) return;
    __nnChecking = true;
    // ★ v6.8: t= cache-buster + cache:'no-store' — পুরোনো ক্যাশ হিট করে নতুন খবর মিস হওয়া বন্ধ
    fetch('?ajax_check_new_news=1&last_id=' + latestNewsId + '&t=' + Date.now(), { cache: 'no-store' })
    .then(function(response){ return response.text(); })
    .then(function(txt){
        __nnChecking = false;
        // ★ v6.8 FIX: response.json() নয় — text→JSON.parse try/catch, রেসপন্সে warning ঢুকে গেলেও
        // পুরো চেকার চুপচাপ মরে যাবে না
        var data = null;
        try { data = JSON.parse(txt); } catch (e) { console.warn('New-news check: invalid JSON response'); return; }
        if (data && data.status === 'new' && data.last_id > latestNewsId) {
            latestNewsId = data.last_id;
            // FIX: bell icon e Yes/No click na hole kono notification ba popup dekhabe na.
            // latestNewsId update hoyeche jate ekhono khobor bar bar check na hoy;
            // shudhu popup off thakbe. Yes dile er por theke notification asbe.
            if (getNewsAllowed() !== 'granted') return;
            var latestItem = data.items[data.items.length - 1];
            var url = '?page=single&id=' + latestItem.id;
            var newsTitle = (latestItem.title && String(latestItem.title).trim()) ? latestItem.title : <?= json_encode($SITE_LANG === 'en' ? 'New news has arrived' : 'নতুন খবর এসেছে') ?>;

            // ★ FIX: সিস্টেম নোটিফিকেশন (Windows টোস্ট) পাঠানোর চেষ্টা করা হবে; ব্যর্থ হলে
            // (permission default/denied, API অসমর্থিত, OS ব্লক) সবসময় পেজের ভিতরের HTML পপ-আপ
            // দেখাবে — আগে permission না থাকলে কিছুই দেখা যেত না, খবর মিস হতো।
            var systemShown = false;
            try {
                systemShown = showSystemNotification(<?= json_encode($SITE_LANG === 'en' ? 'New news published' : 'নতুন খবর প্রকাশিত হয়েছে') ?>, newsTitle, url);
            } catch (e) { systemShown = false; }
            if (!systemShown) {
                showHtmlPopup(newsTitle, url);
            }

            // নোটিফিকেশন (সিস্টেম টোস্ট অথবা HTML পপ-আপ) দেখানো গেলে ৬ সেকেন্ড পর পেজ রিফ্রেশ
            // (নতুন খবর হোমপেজে চলে আসবে)।
            var popupVisible = (newNewsPopup && newNewsPopup.style.display === 'block');
            if (systemShown || popupVisible) {
                if (window.__nnReloadTimer) clearTimeout(window.__nnReloadTimer);
                window.__nnReloadTimer = setTimeout(function(){ window.location.reload(); }, 6000);
            }
        }
    }).catch(function(error){ __nnChecking = false; console.error('Error checking for new news:', error); });
}

function startNewsCheck() {
    if (!newsInterval) {
        checkForNewNews();
        newsInterval = setInterval(checkForNewNews, 20000);
        // ★ v6.8: ব্যাকগ্রাউন্ড ট্যাবে টাইমার থ্রটল হয় — ট্যাবে ফিরে এলেই/ফোকাসে সাথে সাথে চেক হবে
        document.addEventListener('visibilitychange', function(){ if (!document.hidden) checkForNewNews(); });
        window.addEventListener('focus', checkForNewNews);
    }
}

var newsAllowed = null;
try { newsAllowed = localStorage.getItem('news_popup_allowed'); } catch(e) {}

setTimeout(startNewsCheck, 5000);

// ★ v6.8 FIX: আগে একবার 'না' চাপলে আর কখনোই পারমিশন চাওয়া হত না — সিস্টেম নোটিফিকেশন
// চালু করার পথ স্থায়ীভাবে বন্ধ হয়ে যেত। এখন: ব্রাউজার-লেভেল পারমিশন 'default' থাকলে
// ১ ঘণ্টা পর পর আবার জিজ্ঞেস করা হবে; Chrome-এ সরাসরি ব্লক করা থাকলে আর চাওয়া হবে না।
function shouldAskNewsPermission() {
    if (!("Notification" in window)) return false;
    if (Notification.permission === 'granted') return false;
    if (Notification.permission === 'denied') return false;
    if (newsAllowed === 'granted') return false;
    if (newsAllowed === 'denied') {
        var deniedAt = 0;
        try { deniedAt = parseInt(localStorage.getItem('news_popup_denied_at'), 10) || 0; } catch(e) {}
        return (Date.now() - deniedAt) > 3600000; // ১ ঘণ্টা পর আবার সুযোগ
    }
    return true;
}
// FIX: auto-open popup removed. Ekhon shudhu matro bell icon e click korle Yes/No popup khulbe.
// User jotokhun na porjonto bell e click kore Yes/No na dey, totokhun kono notification asbe na.

// ★ v6.8: ভাসমান নোটিফিকেশন বেল (বাম-নিচে) — সিস্টেম নোটিফিকেশন চালু না থাকলে সবসময়
// দেখা যাবে; ক্লিক করলে পারমিশন পপ-আপ খুলবে। চালু হয়ে গেলে (granted) নিজে থেকেই লুকাবে।
var notifyBellBtn = document.getElementById('notifyBellBtn');
function refreshNotifyBell() {
    if (!notifyBellBtn) return;
    // FIX: bell icon Yes/No click na howa porjonto dekhabe.
    //   Yes (granted) -> bell lukabe, notification on
    //   No  (denied)  -> bell lukabe, 1 ghonta por abar dekhabe
    //   null          -> bell dekhabe (ekhono Yes/No click koreni)
    var allowed = getNewsAllowed();
    var showBell;
    if (allowed === 'granted') {
        showBell = false;
    } else if (allowed === 'denied') {
        var deniedAt = 0;
        try { deniedAt = parseInt(localStorage.getItem('news_popup_denied_at'), 10) || 0; } catch(e) {}
        showBell = (Date.now() - deniedAt) > 3600000;
    } else {
        showBell = true;
    }
    notifyBellBtn.style.display = showBell ? 'flex' : 'none';
}
refreshNotifyBell();
if (notifyBellBtn) {
    notifyBellBtn.addEventListener('click', function() {
        if (allowNewsPopup) allowNewsPopup.style.display = 'flex';
    });
}

var btnAllowYes = document.getElementById('btnAllowYes');
if (btnAllowYes) {
    btnAllowYes.addEventListener('click', function() {
        if (allowNewsPopup) allowNewsPopup.style.display = 'none';
        if (!("Notification" in window)) {
            // FIX: Notification API na thakleo localStorage "granted" set korbe + bell lukabe
            try { localStorage.setItem('news_popup_allowed', 'granted'); } catch(e){}
            if (typeof refreshNotifyBell === 'function') refreshNotifyBell();
            return;
        }
        Notification.requestPermission().then(function (permission) {
            if (permission === "granted") {
                try { localStorage.setItem('news_popup_allowed', 'granted'); } catch(e){}
                showSystemNotification(<?= json_encode($SITE_LANG === 'en' ? 'Notifications enabled!' : 'নোটিফিকেশন চালু হয়েছে!') ?>, <?= json_encode($SITE_LANG === 'en' ? 'You will now be notified when new news is published.' : 'এখন থেকে নতুন খবর প্রকাশিত হলে জানতে পারবেন।') ?>, '?page=home');
            } else {
                try { localStorage.setItem('news_popup_allowed', 'denied'); localStorage.setItem('news_popup_denied_at', String(Date.now())); } catch(e){}
            }
            if (typeof refreshNotifyBell === 'function') refreshNotifyBell();
        });
    });
}

var btnAllowNo = document.getElementById('btnAllowNo');
if (btnAllowNo) {
    btnAllowNo.addEventListener('click', function() {
        try { localStorage.setItem('news_popup_allowed', 'denied'); localStorage.setItem('news_popup_denied_at', String(Date.now())); } catch(e){}
        if (allowNewsPopup) allowNewsPopup.style.display='none';
        // FIX: No click korle bell sathhe sathhe lukabe
        if (typeof refreshNotifyBell === 'function') refreshNotifyBell();
    });
}

// ★ v6.8: টেস্ট মোড — ব্রাউজারে index.php?notify_test=1 খুললে সাথে সাথে একটা টেস্ট সিস্টেম
// নোটিফিকেশন পাঠানো হবে; Windows/Chrome যদি আটকে দায় তাহলে সেটাও মেসেজে জানানো হবে।
if (<?= isset($_GET['notify_test']) ? 'true' : 'false' ?>) {
    setTimeout(function() {
        if (!("Notification" in window)) { alert('এই ব্রাউজারে Notification সাপোর্ট নেই।'); return; }
        function __fireTestNotification() {
            var ok = showSystemNotification('টেস্ট নোটিফিকেশন', 'সিস্টেম নোটিফিকেশন কাজ করছে! নতুন খবর এলে এভাবেই জানতে পারবেন।', '?page=home');
            if (!ok) {
                alert('পারমিশন granted, তবুও নোটিফিকেশন দেখানো যায়নি।\n\nWindows Settings > System > Notifications এ Google Chrome চালু আছে কিনা এবং Focus Assist অফ আছে কিনা দেখুন।');
            }
        }
        if (Notification.permission === 'granted') { __fireTestNotification(); return; }
        if (Notification.permission === 'denied') { alert('নোটিফিকেশন ব্লক করা আছে। অ্যাড্রেসবারের পাশের আইকনে ক্লিক করে Notifications > Allow করুন।'); return; }
        Notification.requestPermission().then(function(p) {
            if (p === 'granted') { __fireTestNotification(); } else { alert('নোটিফিকেশন পারমিশন পাওয়া যায়নি: ' + p); }
        });
    }, 1000);
}
})();
</script>

<?php // ★ v2: TTS widget JS — শুধুমাত্র single news page-এ লোড হবে।
if ($page === 'single' && !empty($singleNews)): ?>
<!-- ====== BENGALI FEMALE ANCHOR SCRIPT (TTS News Reader) ====== -->
<script>
(function(){
    'use strict';

    var fab       = document.getElementById('bnAnchorFab');
    var panel    = document.getElementById('bnAnchorPanel');
    var closeBtn = document.getElementById('bnAnchorClose');
    var avatar   = document.getElementById('bnAnchorAvatar');
    var statusEl = document.getElementById('bnAnchorStatus');
    var statusTxt= document.getElementById('bnStatusText');
    var readBtn  = document.getElementById('bnReadBtn');
    var stopBtn  = document.getElementById('bnStopBtn');
    var hideBtn  = document.getElementById('bnHideBtn');
    var panelHideBtn = document.getElementById('bnPanelHideBtn');
    var preview  = document.getElementById('bnTextPreview');
    var textWrap = document.getElementById('bnTextWrap');
    var textToggle = document.getElementById('bnTextToggle');

    // ===== Toggle: show/hide the Bengali text being read =====
    // Both the small eye-icon in the text-wrap header AND the prominent লুকান button sync.
    var textCollapsed = false;
    function applyTextCollapse() {
        if (textCollapsed) {
            textWrap.classList.add('collapsed');
            if (textToggle) textToggle.innerHTML = '<i class="fas fa-eye-slash"></i>';
            if (textToggle) textToggle.title = 'টেক্সট দেখান';
            if (hideBtn)    hideBtn.innerHTML = '<i class="fas fa-eye"></i> দেখান';
            if (hideBtn)    hideBtn.title = 'টেক্সট দেখান';
        } else {
            textWrap.classList.remove('collapsed');
            if (textToggle) textToggle.innerHTML = '<i class="fas fa-eye"></i>';
            if (textToggle) textToggle.title = 'টেক্সট লুকান';
            if (hideBtn)    hideBtn.innerHTML = '<i class="fas fa-eye-slash"></i> লুকান';
            if (hideBtn)    hideBtn.title = 'টেক্সট লুকান';
        }
    }
    function toggleText() { textCollapsed = !textCollapsed; applyTextCollapse(); }
    if (textToggle) textToggle.addEventListener('click', toggleText);
    if (hideBtn)    hideBtn.addEventListener('click', toggleText);

    // ===== Voice Engine: Prefer native Bengali voice (Web Speech API), fall back to Google TTS proxy =====
    var bnVoice = null;
    var speechReady = false;
    function loadBengaliVoice() {
        if (!('speechSynthesis' in window)) { speechReady = true; return; }
        var voices = window.speechSynthesis.getVoices() || [];
        // Match any Bengali voice (bn, bn-IN, bn-BD)
        var bnVoices = voices.filter(function(v){
            var L = (v.lang || '').toLowerCase();
            return L === 'bn' || L === 'bn-in' || L === 'bn-bd' || L.indexOf('bn-') === 0 || L.indexOf('bn_') === 0;
        });
        // HD female voice preference list (neural/premium Bengali female voices).
        // Order = preference. Tanishaa is Azure neural HD voice (24kHz).
        // HD female Bengali voice names — priority order.
        // 'tuli' = ElevenLabs Bengali HD female voice (when configured server-side).
        var FEMALE_HD_NAMES = ['tuli','annwesha','anwesha','tanishaa','kalpana',
                                'aditi','saraswati','lipsa','tara','sara','swapna',
                                'arnab','ananya','female','woman','google বাংলা'];
        var female = null;
        // First pass: pick the highest-priority HD female voice available
        for (var fi = 0; fi < FEMALE_HD_NAMES.length && !female; fi++) {
            female = bnVoices.find(function(v){
                var n = (v.name || '').toLowerCase();
                return n.indexOf(FEMALE_HD_NAMES[fi]) >= 0;
            });
        }
        // Fallback: any voice whose name explicitly mentions female
        if (!female) {
            female = bnVoices.find(function(v){
                var n = (v.name || '').toLowerCase();
                return n.indexOf('female') >= 0 || n.indexOf('woman') >= 0
                    || n.indexOf('nadira') >= 0 || n.indexOf('diya') >= 0;
            });
        }
        bnVoice = female || bnVoices[0] || null;
        speechReady = true;
    }
    loadBengaliVoice();
    if ('speechSynthesis' in window) {
        try { window.speechSynthesis.onvoiceschanged = loadBengaliVoice; } catch(e){}
        // Some browsers populate voices a moment later; retry once.
        setTimeout(loadBengaliVoice, 600);
    }

    // Update the voice badge dynamically based on detected engine
    function refreshVoiceBadge() {
        var badge = document.getElementById('bnVoiceBadge');
        if (!badge) return;
        var span = badge.querySelector('span');
        if (!span) return;
        if (bnVoice) {
            // Show the actual voice name (cleaned up) + native indicator
            var nm = bnVoice.name || 'বাংলা নারী কণ্ঠ';
            // Strip language tags like "Microsoft Hemant - Bengali (India)" → "Hemant"
            var clean = nm.replace(/^(Microsoft|Google|Apple)\s+/i,'').replace(/\s*-\s*Bengali.*$/i,'').replace(/\s*\(.*\)\s*$/,'').trim();
            span.textContent = clean + ' — অরিজিনাল বাংলা';
            badge.title = 'ব্যবহৃত ভয়েস: ' + nm + ' (' + (bnVoice.lang || 'bn') + ')';
        } else {
            span.textContent = 'Google বাংলা নারী কণ্ঠ';
            badge.title = 'আপনার ডিভাইসে অরিজিনাল বাংলা ভয়েস নেই — Google TTS ব্যবহৃত হচ্ছে';
        }
    }
    setTimeout(refreshVoiceBadge, 700);

    // Play one chunk via the best available engine.
    // Returns an object with a .cancel() method to stop playback.
    function playChunk(text, onEnd, onError) {
        // ----- Path A: Native Bengali voice (Web Speech API) -- HD on supported devices -----
        if (bnVoice && 'speechSynthesis' in window) {
            try {
                var u = new SpeechSynthesisUtterance(text);
                u.voice = bnVoice;
                u.lang  = bnVoice.lang || 'bn-IN';
                // HD-quality female voice tuning (a bit faster, per user request):
                //   rate 1.25  -> slightly faster than previous 1.15
                //   pitch 1.05 -> small lift = warmer, more feminine timbre
                //   volume 1.0 -> full volume
                u.rate  = 1.25;
                u.pitch = 1.05;
                u.volume = 1.0;
                var ended = false;
                u.onend = function(){ if (ended) return; ended = true; onEnd(); };
                u.onerror = function(){ if (ended) return; ended = true; onError(); };
                // Cancel anything queued, then speak
                try { window.speechSynthesis.cancel(); } catch(e){}
                window.speechSynthesis.speak(u);
                return {
                    engine: 'webspeech',
                    cancel: function(){ try { window.speechSynthesis.cancel(); } catch(e){} }
                };
            } catch (e) { /* fall through to proxy */ }
        }
        // ----- Path B: HD TTS proxy (Murf Anwesha -> Azure -> Google gtx -> tw-ob) -----
        // playbackRate = 1.25 (a bit faster, per user request).
        // The proxy caches audio on the server, so repeat plays are instant.
        var url = '?tts_proxy=1&text=' + encodeURIComponent(text);
        var a = new Audio(url);
        try { a.playbackRate = 1.25; } catch(e){}  // a bit faster than previous 1.15
        a.onended  = onEnd;
        a.onerror  = onError;
        var p = a.play();
        if (p && typeof p.then === 'function') {
            p.catch(function(err){ onError(err); });
        }
        return { engine: 'proxy', cancel: function(){ try { a.pause(); } catch(e){} } };
    }

    if (!fab || !panel) return;

    // ===== State =====
    var isSpeaking = false;
    var chunks = [];
    var chunkIdx = 0;
    var currentAudio = null;
    var mouthTimer = null;
    var lastFetchedText = '';

    // ===== Helpers =====
    function setStatus(text, state) {
        if (statusTxt) statusTxt.textContent = text;
        statusEl.className = 'bn-anchor-status ' + (state || '');
    }

    function showPanel() {
        panel.classList.add('open');
        fab.classList.add('hidden');
        // Panel visible again — clear the FAB playing badge (status shows in panel now)
        fab.classList.remove('fab-playing');
    }
    function hidePanel() {
        panel.classList.remove('open');
        fab.classList.remove('hidden');
        // ★ If audio is still playing, show a live badge on FAB so user knows voice is running
        if (isSpeaking) fab.classList.add('fab-playing');
    }

    fab.addEventListener('click', showPanel);
    // ★ Hide button & close button: just hide panel — audio keeps playing (per user request)
    if (closeBtn) closeBtn.addEventListener('click', function(){ hidePanel(); });
    if (panelHideBtn) panelHideBtn.addEventListener('click', function(){ hidePanel(); });

    // ===== Split Bengali text into TTS-safe chunks (Google limit ~140 chars) =====
    function splitIntoChunks(text, maxLen) {
        if (!text) return [];
        // Sentence boundaries for Bengali: । ॥ ? ! .
        var sentences = text.match(/[^.!?।॥\n]+[.!?।॥]*\s*/g) || [text];
        var out = [];
        var cur = '';
        for (var i = 0; i < sentences.length; i++) {
            var s = sentences[i];
            if (s.length > maxLen) {
                if (cur) { out.push(cur.trim()); cur = ''; }
                // Word-split long sentences
                var words = s.split(/\s+/);
                var wc = '';
                for (var j = 0; j < words.length; j++) {
                    if ((wc + ' ' + words[j]).length > maxLen) {
                        if (wc) out.push(wc.trim());
                        wc = words[j];
                    } else { wc += ' ' + words[j]; }
                }
                if (wc) cur = wc;
            } else if ((cur + s).length > maxLen) {
                if (cur) out.push(cur.trim());
                cur = s;
            } else {
                cur += s;
            }
        }
        if (cur) out.push(cur.trim());
        return out.filter(function(c){ return c.length > 0; });
    }

    function setSpeaking(on) {
        isSpeaking = on;
        if (on) avatar.classList.add('speaking');
        else avatar.classList.remove('speaking');
        readBtn.disabled = on;
        stopBtn.disabled = !on;
        readBtn.innerHTML = on ? '<i class="fas fa-spinner fa-spin"></i> পড়া হচ্ছে…' : '<i class="fas fa-play"></i> সংবাদ শুনুন';
        // ★ Sync FAB live badge: show only when panel is hidden but audio is still playing
        if (on && !panel.classList.contains('open')) fab.classList.add('fab-playing');
        else if (!on) fab.classList.remove('fab-playing');
    }

    function stopSpeaking() {
        isSpeaking = false;
        chunks = [];
        chunkIdx = 0;
        if (currentAudio) {
            try { currentAudio.cancel && currentAudio.cancel(); } catch(e){}
            try { currentAudio.pause && currentAudio.pause(); } catch(e){}
            currentAudio = null;
        }
        if ('speechSynthesis' in window) { try { window.speechSynthesis.cancel(); } catch(e){} }
        if (mouthTimer) { clearInterval(mouthTimer); mouthTimer = null; }
        setSpeaking(false);
        setStatus('থামানো হয়েছে। আবার শুনতে ক্লিক করুন।', 'paused');
    }

    // ===== Play next chunk via best available engine (Web Speech API first, Google TTS proxy as fallback) =====
    function playNext() {
        if (!isSpeaking) return;
        if (chunkIdx >= chunks.length) {
            setSpeaking(false);
            // ★ After playback: text stays visible; user can hide text (লুকান) or hide whole panel (হাইড)
            var engineLabel = bnVoice
                ? 'অরিজিনাল বাংলা ভয়েসে পড়া শেষ। প্যানেল হাইড করতে “হাইড”, টেক্সট লুকাতে “লুকান” বোতামে ক্লিক করুন।'
                : 'সংবাদ শেষ। প্যানেল হাইড করতে “হাইড”, টেক্সট লুকাতে “লুকান” বোতামে ক্লিক করুন।';
            setStatus(engineLabel, 'paused');
            // Only the active highlight is cleared — text remains visible
            var allChunks = preview ? preview.querySelectorAll('.bn-chunk.bn-chunk-active') : [];
            for (var ac = 0; ac < allChunks.length; ac++) allChunks[ac].classList.remove('bn-chunk-active');
            return;
        }
        var text = chunks[chunkIdx];
        if (!text) { chunkIdx++; playNext(); return; }

        // Highlight the currently-reading chunk in the full text preview
        if (preview) {
            var prevActive = preview.querySelector('.bn-chunk.bn-chunk-active');
            if (prevActive) { prevActive.classList.remove('bn-chunk-active'); prevActive.classList.add('bn-chunk-done'); }
            var activeEl = preview.querySelector('.bn-chunk[data-idx="' + chunkIdx + '"]');
            if (activeEl) {
                activeEl.classList.add('bn-chunk-active');
                activeEl.classList.remove('bn-chunk-done');
                // Scroll the active chunk into view (centered)
                try {
                    var pH = preview.getBoundingClientRect().height;
                    var aH = activeEl.getBoundingClientRect().height;
                    preview.scrollTop = preview.scrollTop + (activeEl.getBoundingClientRect().top - preview.getBoundingClientRect().top) - (pH - aH) / 2;
                } catch(e){}
            }
        }

        currentAudio = playChunk(
            text,
            function onEnd() {                       // success → next chunk
                chunkIdx++;
                setTimeout(playNext, 50);
            },
            function onError(err) {                   // skip problematic chunk, keep going
                console.warn('[BN Anchor] chunk error, skipping:', err);
                chunkIdx++;
                setTimeout(playNext, 50);
            }
        );
    }

    // ===== Fetch latest news (existing endpoint) for homepage =====
    function fetchLatestNewsText(cb) {
        setStatus('সর্বশেষ সংবাদ আনা হচ্ছে…', 'paused');
        try {
            fetch('?action=api_latest_news&t=' + Date.now(), { cache: 'no-store' })
                .then(function(r){ return r.json(); })
                .then(function(data){
                    if (!data || data.error || !data.title) {
                        // Fallback: try breaking news ticker text
                        var bnText = '';
                        var firstBreak = document.querySelector('.breaking-track span');
                        if (firstBreak) bnText = firstBreak.textContent.trim();
                        if (!bnText) {
                            // Last resort: site tagline + h1
                            var h1 = document.querySelector('.kol-header h1');
                            if (h1) bnText = h1.textContent + '। স্বাগতম।';
                        }
                        if (bnText) cb(bnText);
                        else cb(null);
                        return;
                    }
                    var title = (data.title || '').trim();
                    var slug  = (data.slug || '').trim();
                    var fullText = 'আপনাদের স্বাগতম জানাই। সংবাদ সংকলনের সর্বশেষ খবর। ' + title + (slug ? '। ' + slug : '');
                    cb(fullText);
                })
                .catch(function(){
                    // Try breaking news fallback
                    var firstBreak = document.querySelector('.breaking-track span');
                    if (firstBreak) cb(firstBreak.textContent.trim());
                    else cb(null);
                });
        } catch (e) { cb(null); }
    }

    // ===== On single news page: read the article content =====
    function getCurrentArticleText() {
        var titleEl = document.querySelector('.news-title');
        var headlineEl = document.querySelector('.single-headline');
        var contentEl = document.querySelector('.single-content');
        if (!titleEl && !contentEl) return null;

        var text = '';
        if (titleEl) text += titleEl.textContent + '. ';
        if (headlineEl) text += headlineEl.textContent + '. ';

        if (contentEl) {
            var nodes = contentEl.querySelectorAll('p, h2, h3, h4, li');
            for (var i = 0; i < nodes.length; i++) {
                var n = nodes[i];
                if (n.closest('.ad-wrapper') || n.closest('.news-video-wrapper') || n.closest('.twitter-embed-wrapper') || n.closest('.ad-label')) continue;
                text += n.textContent + '. ';
            }
        }
        return text.trim();
    }

    // ===== Main read button =====
    readBtn.addEventListener('click', function(){
        if (isSpeaking) { stopSpeaking(); return; }

        // Try current article first (single news page)
        var articleText = getCurrentArticleText();
        if (articleText && articleText.length > 10) {
            startReading(articleText, 'চলতি সংবাদ পড়া হচ্ছে…');
            return;
        }

        // Otherwise fetch latest news
        fetchLatestNewsText(function(text){
            if (!text || !text.trim()) {
                setStatus('কোনো সংবাদ পাওয়া যায়নি।', 'paused');
                return;
            }
            // Avoid re-reading the same text twice in a row
            if (lastFetchedText === text) {
                text = 'আপনি এইমাত্র শেষ সংবাদটি শুনেছেন। ' + text;
            }
            lastFetchedText = text;
            startReading(text, 'সর্বশেষ সংবাদ পড়া হচ্ছে…');
        });
    });

    function startReading(fullText, statusMsg) {
        setStatus(statusMsg, 'reading');
        // Chunk size 200 chars (matches PHP proxy limit). Fewer chunks = smoother flow.
        chunks = splitIntoChunks(fullText, 200);
        chunkIdx = 0;
        if (chunks.length === 0) {
            setStatus('পড়ার মতো টেক্সট নেই।', 'paused');
            return;
        }
        // Render the full Bengali text with per-chunk spans for highlighting
        if (preview) {
            var html = '';
            for (var ci = 0; ci < chunks.length; ci++) {
                html += '<span class="bn-chunk" data-idx="' + ci + '">' + escapeForHtml(chunks[ci]) + '</span>' + (ci < chunks.length - 1 ? ' ' : '');
            }
            preview.innerHTML = html;
            preview.scrollTop = 0;
        }
        if (textWrap) textWrap.style.display = 'block';
        setSpeaking(true);
        playNext();
    }

    function escapeForHtml(s){
        if(!s) return '';
        return String(s).replace(/[&<>"]/g, function(c){ return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]; });
    }

    stopBtn.addEventListener('click', stopSpeaking);

    // ===== Keyboard shortcut: Ctrl+Shift+A toggles anchor =====
    document.addEventListener('keydown', function(e){
        if (e.ctrlKey && e.shiftKey && (e.key === 'A' || e.key === 'a')) {
            e.preventDefault();
            if (panel.classList.contains('open')) {
                stopSpeaking();
                hidePanel();
            } else {
                showPanel();
            }
        }
        // Esc closes panel & stops
        if (e.key === 'Escape' && panel.classList.contains('open')) {
            stopSpeaking();
            hidePanel();
        }
    });

    // ===== Auto-pause when tab is hidden, resume on focus =====
    document.addEventListener('visibilitychange', function(){
        if (document.hidden && isSpeaking && currentAudio) {
            try { currentAudio.pause(); } catch(e){}
            setStatus('ট্যাব ব্যাকগ্রাউন্ডে — সাময়িক বিরতি।', 'paused');
        } else if (!document.hidden && isSpeaking && currentAudio && currentAudio.paused) {
            try { currentAudio.play().catch(function(){}); setStatus('চালু হচ্ছে…', 'reading'); } catch(e){}
        }
    });

    // Show FAB on first scroll past 200px on home page (optional UX hint)
    var hasPulsed = false;
    window.addEventListener('scroll', function(){
        if (!hasPulsed && window.scrollY > 200) {
            hasPulsed = true;
            // Brief attention pulse — already pulsing by default, no-op
        }
    }, { passive: true });

    // ============================================================
    //   NO AUTOPLAY — user must click "শুনুন" button to start.
    //   Panel still opens automatically on single news pages so the
    //   button is right there; the female anchor only starts speaking
    //   when the user explicitly taps শুনুন.
    // ============================================================

    console.log('[BN Anchor] Bengali female anchor TTS widget loaded. (manual play)');
})();
</script>
<!-- ====== END BENGALI FEMALE ANCHOR SCRIPT ====== -->
<?php endif; // end single-news-only widget JS ?>


<?php if ($SITE_LANG === 'en'): ?>
<!-- ================================================== -->
<!-- ★ v7.24 CLIENT-SIDE TRANSLATION FALLBACK (English mode only) -->
<!-- WHY: server-side bn_to_en() calls Google Translate from the HOST's own
     IP. On many shared hosts (InfinityFree etc.) those outbound calls are
     blocked, challenged or rate-limited, so news titles/excerpts silently
     stayed Bengali even after switching to English.
     This script finds any Bengali text left in the page and translates it
     directly from the VISITOR's browser using Google's free
     translate_a/single endpoint (CORS-enabled). Cached in sessionStorage,
     with a MutationObserver catching JS-rendered Bengali (notifications,
     timeAgo re-renders etc.). The Bengali-anchor TTS panel and the language
     dropdown are intentionally skipped. -->
<!-- ================================================== -->
<script>
(function () {
    'use strict';
    if (document.documentElement.lang !== 'en') return;

    var BN_RE   = /[\u0980-\u09FF]/;
    var DANDA_RE = /[\u0964\u0965\s]+/g;
    var SKIP_TAGS = { SCRIPT:1, STYLE:1, NOSCRIPT:1, CODE:1, PRE:1, TEXTAREA:1,
                      INPUT:1, SELECT:1, OPTION:1, IFRAME:1, SVG:1, CANVAS:1, TITLE:1 };
    // ★ v7.25: also skip .notranslate / [translate="no"] (newspaper masthead,
    // footer brand, copyright link, source chips) and #liveDate (topbar date
    // with the Bengali calendar suffix) — the paper name & Bengali date stay Bengali.
    var SKIP_SEL  = '.lang-switcher, .bn-anchor-panel, .bn-anchor-fab, [data-no-tr], [contenteditable="true"], .notranslate, [translate="no"], #liveDate';

    function skipEl(el) {
        if (!el || el.nodeType !== 1) return true;
        if (SKIP_TAGS[el.tagName]) return true;
        if (el.closest && el.closest(SKIP_SEL)) return true;
        return false;
    }

    // ---------- translation cache (per browser session) ----------
    // ★ v7.27: entries whose value still contains Bengali are POISONED
    // results from earlier failures (old bug cached the untranslated text).
    // Purge them once at startup so they get retried this session.
    var mem = {};
    try {
        mem = JSON.parse(sessionStorage.getItem('trCacheV1') || '{}') || {};
        var keep = {};
        for (var k in mem) { if (mem.hasOwnProperty(k) && !BN_RE.test(mem[k])) keep[k] = mem[k]; }
        mem = keep;
        sessionStorage.setItem('trCacheV1', JSON.stringify(mem));
    } catch (e) { mem = {}; }
    var saveTimer = null;
    function saveCache() { try { sessionStorage.setItem('trCacheV1', JSON.stringify(mem)); } catch (e) {} }

    // ---------- request queue with light concurrency ----------
    var queue = [], queued = {}, active = 0, MAX_ACTIVE = 4;
    // ★ v7.27: Google rate-limit (HTTP 429) backoff. While cooling down,
    // defer new requests; first one after the cooldown probes the endpoint.
    var rateLimitedUntil = 0, retryTimer = null, rewalks = 0;
    function request(text, cb) {
        if (!text || !BN_RE.test(text)) { cb(text || ''); return; }
        if (mem[text] != null) { cb(mem[text]); return; }
        if (queued[text]) { queued[text].push(cb); return; }
        queued[text] = [cb];
        queue.push(text);
        pump();
    }
    function pump() {
        // ★ During 429 cooldown, hold the queue and schedule an automatic
        //   retry — a failed headline must not stay Bengali all session.
        var now = Date.now();
        if (rateLimitedUntil > now) {
            if (!retryTimer) retryTimer = setTimeout(function () {
                retryTimer = null; pump();
            }, Math.max(500, rateLimitedUntil - now));
            return;
        }
        while (active < MAX_ACTIVE && queue.length) {
            var t = queue.shift();
            active++;
            (function (text) {
                translateOne(text, function (res) {
                    active--;
                    // ★ v7.27: NEVER cache a result that is still Bengali —
                    //   that is a failed/rate-limited request, not a
                    //   translation. Retrying later in the same session now
                    //   works instead of being locked out by poisoned cache.
                    if (res && BN_RE.test(res) && res === text) { res = null; }
                    if (res != null && !BN_RE.test(res)) mem[text] = res;
                    var cbs = queued[text] || []; delete queued[text];
                    clearTimeout(saveTimer); saveTimer = setTimeout(saveCache, 800);
                    for (var i = 0; i < cbs.length; i++) { try { cbs[i](res); } catch (e) {} }
                    pump();
                });
            })(t);
        }
    }
    function splitText(text) {
        var maxLen = 1200;
        if (text.length <= maxLen) return [text];
        var sentences = text.match(/[^।॥.!?]+[।॥.!?]*\s*/g) || [text];
        var chunks = [], cur = '';
        for (var i = 0; i < sentences.length; i++) {
            var s = sentences[i];
            if (s.length > maxLen) { if (cur) { chunks.push(cur); cur = ''; } chunks.push(s); continue; }
            if ((cur ? (cur + ' ' + s) : s).length > maxLen) { if (cur) chunks.push(cur); cur = s; }
            else { cur = cur ? (cur + ' ' + s) : s; }
        }
        if (cur) chunks.push(cur);
        return chunks.length ? chunks : [text];
    }
    // Try both Google hosts (same JSON response shape); keep the original
    // text if every host fails so the page never breaks.
    var TR_HOSTS = [
        'https://translate.googleapis.com/translate_a/single',
        'https://translate.google.com/translate_a/single'
    ];
    // ★ v7.27: on HTTP 429 (rate limit) set a 45s cooldown and stop hammering
    // the endpoint — requests resume automatically after the cooldown.
    function gapi(q, cb) { gapiHost(q, 0, cb); }
    function gapiHost(q, hi, cb) {
        if (hi >= TR_HOSTS.length) { cb(q); return; }
        var xhr = new XMLHttpRequest();
        xhr.open('GET', TR_HOSTS[hi] + '?client=gtx&sl=bn&tl=en&dt=t&q=' + encodeURIComponent(q), true);
        xhr.timeout = 8000;
        xhr.onload = function () {
            var out = null;
            try {
                var d = JSON.parse(xhr.responseText);
                if (d && d[0]) {
                    var s = '';
                    for (var i = 0; i < d[0].length; i++) {
                        var p = d[0][i];
                        if (p && typeof p[0] === 'string') s += p[0];
                    }
                    if (s.trim()) out = s.trim();
                }
            } catch (e) {}
            if (out === null) {
                // ★ v7.27: a 429 = rate-limited → cooldown + auto re-walk of
                //   the page after it lifts, so headlines that failed during
                //   the ban get a second chance this same visit.
                if (xhr.status === 429) {
                    rateLimitedUntil = Math.max(rateLimitedUntil, Date.now() + 45000);
                    if (rewalks < 2) {
                        rewalks++;
                        setTimeout(function () { walk(document.body); }, 46000);
                    }
                }
                gapiHost(q, hi + 1, cb); return;
            }
            cb(out);
        };
        xhr.onerror   = function () { gapiHost(q, hi + 1, cb); };
        xhr.ontimeout = function () { gapiHost(q, hi + 1, cb); };
        try { xhr.send(); } catch (e) { gapiHost(q, hi + 1, cb); }
    }
    function translateOne(text, cb) {
        var parts = splitText(text), out = new Array(parts.length), done = 0;
        if (parts.length === 1) { gapi(parts[0], cb); return; }
        for (var i = 0; i < parts.length; i++) {
            (function (idx) {
                gapi(parts[idx], function (res) {
                    out[idx] = res;
                    if (++done === parts.length) {
                        cb(out.join(' ').replace(/\s+/g, ' ').trim() || text);
                    }
                });
            })(i);
        }
    }

    // ---------- ★ post-translation corrections (same as PHP tr_fix_en) ----------
    // Google renders Bengali "কনকনে" as the region name "Konkan"; it means
    // biting/bitter cold. Applied after every successful translation so the
    // browser-session cache is corrected too.
    function trFixEn(s) {
        if (!s) return s;
        // Real-region guard: "Konkan Coast/Region/..." is the actual place — untouched.
        if (/Konkan\s+(Coast|coast|Region|region|railway|Railway|district|District|area|Area|belt|Belt)/.test(s)) return s;
        s = s.replace(/\bKonkan\b/g, 'bitter cold')
             .replace(/\bthe bitter cold winter\b/gi, 'the bitter-cold winter')
             .replace(/\bis winter\b/g, 'is in the grip of winter')
             .replace(/\bin the bitter cold winter\b/gi, 'in the bitter-cold winter');
        // Re-capitalise if "bitter cold" now starts the sentence (headline case)
        s = s.replace(/^([a-z])/, function (m) { return m.toUpperCase(); });
        return s;
    }

    // ---------- DOM processing ----------
    var seen = new WeakSet();
    function handleText(node) {
        if (!node || node.nodeType !== 3 || seen.has(node)) return;
        var v = node.nodeValue;
        if (!v || !BN_RE.test(v)) return;
        if (!v.replace(DANDA_RE, '')) return;          // bare danda / whitespace only
        var parent = node.parentNode;
        if (skipEl(parent)) return;
        seen.add(node);                                 // never retry a SUCCEEDED node
        var orig = v;
        request(v, function (t) {
            if (t && t !== orig && document.contains(node)) {
                // ★ Post-translation corrections (Konkan → bitter cold etc.)
                t = trFixEn(t);
                // ★ Relabel "country" → "National" everywhere it appears as a
                //   label (badges, nav/sidebar lists, card labels, page heading).
                //   Google Translate returns the Bengali subcategory name as
                //   "the country"; show "National" instead. Scoped to label
                //   elements only, so news article titles/excerpts that happen
                //   to contain the word "country" are never changed.
                if (parent && parent.closest && parent.closest('.cb, .fcs, .sec-title, .nc-cat, .cpc-time, .ksn, .sb-si, .kn-sub-link')) {
                    t = t.replace(/\bthe country\b/gi, 'National').replace(/\bcountry\b/gi, 'National');
                }
                node.nodeValue = t;
            } else if (t == null) {
                // ★ v7.27: failed (rate-limited) translation — release the
                //   node so the post-cooldown re-walk can translate it.
                seen.delete(node);
            }
        });
    }
    function walk(root) {
        if (!root) return;
        if (root.nodeType === 3) { handleText(root); return; }
        if (root.nodeType !== 1 || skipEl(root)) return;
        try {
            var w = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, null, false);
            while (w.nextNode()) handleText(w.currentNode);
        } catch (e) {}
    }

    // ---------- browser-tab title ----------
    // ★ v7.25: the newspaper name stays Bengali in the tab — translate only
    // the parts around the brand, then join with the Bengali brand restored.
    var BRAND = 'সংবাদ সংকলন';
    if (BN_RE.test(document.title)) {
        var t0 = document.title;
        if (t0.indexOf(BRAND) !== -1) {
            var parts0 = t0.split(BRAND), outs0 = new Array(parts0.length), done0 = 0;
            for (var pi = 0; pi < parts0.length; pi++) {
                (function (idx) {
                    request(parts0[idx], function (res) {
                        outs0[idx] = res == null ? parts0[idx] : trFixEn(res);
                        if (++done0 === parts0.length) {
                            var nt = outs0.join(BRAND);
                            if (nt && nt !== t0) document.title = nt;
                        }
                    });
                })(pi);
            }
        } else {
            request(t0, function (t) { if (t && t !== t0) document.title = trFixEn(t); });
        }
    }

    // ---------- initial pass ----------
    walk(document.body);

    // ---------- catch JS-rendered Bengali (notifications, popups, re-renders) ----------
    var pending = [], moTimer = null;
    function flush() {
        moTimer = null;
        var batch = pending; pending = [];
        for (var i = 0; i < batch.length; i++) {
            var m = batch[i];
            try {
                if (m.type === 'characterData' && m.target) handleText(m.target);
                var added = m.addedNodes;
                for (var j = 0; j < added.length; j++) {
                    var n = added[j];
                    if (n.nodeType === 3) handleText(n);
                    else if (n.nodeType === 1) walk(n);
                }
            } catch (e) {}
        }
    }
    try {
        var mo = new MutationObserver(function (muts) {
            for (var i = 0; i < muts.length; i++) pending.push(muts[i]);
            if (!moTimer) moTimer = setTimeout(flush, 600);
        });
        mo.observe(document.body, { childList: true, subtree: true, characterData: true });
    } catch (e) {}
})();
</script>
<?php endif; // ★ v7.24 client-side translation fallback ?>

<!-- ====== UNDER CONSTRUCTION MODAL (QR কোডে ক্লিক করলে দেখাবে) ====== -->
<div class="qr-modal" id="qrUnderConstructionModal" role="dialog" aria-modal="true" aria-labelledby="ucTitle">
    <div class="qr-modal-backdrop" data-uc-close></div>
    <div class="qr-modal-box">
        <button class="qr-modal-x" data-uc-close aria-label="বন্ধ করুন"><i class="fas fa-times"></i></button>
        <div class="qr-modal-icon"><i class="fas fa-helmet-safety"></i></div>
        <h3 id="ucTitle">নির্মাণাধীন</h3>
        <p>এই ফিচারটি খুব শীঘ্রই আসছে।<br>আমরা কাজ করে যাচ্ছি — অপেক্ষায় থাকুন!</p>
        <button class="qr-modal-close" data-uc-close>বন্ধ করুন</button>
    </div>
</div>
<script>
(function () {
    'use strict';
    var modal = document.getElementById('qrUnderConstructionModal');
    function openModal(e) {
        if (e) e.preventDefault();
        if (modal) modal.classList.add('open');
        document.body.style.overflow = 'hidden';
    }
    function closeModal() {
        if (modal) modal.classList.remove('open');
        document.body.style.overflow = '';
    }
    // ★ QR কোড + Google Play + App Store — সব ব্যাজে data-uc-trigger আছে,
    //   এক ক্লিকেই "নির্মাণাধীন" মডাল খুলবে
    document.querySelectorAll('[data-uc-trigger]').forEach(function (el) {
        el.addEventListener('click', openModal);
    });
    // backdrop, X বোতাম ও "বন্ধ করুন" বোতাম — সবগুলোতে ক্লিক করলে বন্ধ
    if (modal) {
        modal.querySelectorAll('[data-uc-close]').forEach(function (el) {
            el.addEventListener('click', closeModal);
        });
    }
    // Escape চাপলেও বন্ধ হবে
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeModal();
    });
    // গ্লোবাল এক্সপোজ (PHP-র onclick থেকেও কল করা যায়)
    window.showUnderConstruction = openModal;
})();
</script>
<!-- ====== END UNDER CONSTRUCTION MODAL ====== -->

<!-- ====== QR CODE GENERATOR (★ client-side — কোনো বাহ্যিক image API লাগে না) ====== -->
<script>
(function () {
    'use strict';
    function renderQR() {
        var el = document.getElementById('ftQrCode');
        if (!el) return;
        var url = el.getAttribute('data-url') || '';
        if (!url) return;
        try {
            // qrcodejs লাইব্রেরি লোড হয়ে থাকলে সরাসরি canvas/svg তৈরি করে
            if (typeof QRCode === 'function') {
                el.innerHTML = '';
                new QRCode(el, {
                    text: url,
                    width: 38,
                    height: 38,
                    colorDark: '#000000',
                    colorLight: '#ffffff',
                    correctLevel: QRCode.CorrectLevel.M
                });
                // qrcodejs দুটি এলিমেন্ট (canvas + img) তৈরি করে — শুধু img রাখি যাতে
                // সাইজ নিয়ন্ত্রণে থাকে এবং হোভারে স্কেল হয়
                var imgs = el.querySelectorAll('img');
                if (imgs.length > 0) {
                    imgs.forEach(function (img) { img.style.width = '38px'; img.style.height = '38px'; });
                }
                var canvases = el.querySelectorAll('canvas');
                if (canvases.length > 0) {
                    canvases.forEach(function (c) { c.style.width = '38px'; c.style.height = '38px'; });
                }
                return;
            }
        } catch (e) { console.warn('QRCode library error:', e); }
        // লাইব্রেরি লোড হয়নি বা ব্যর্থ হলে — fallback হিসেবে বাহ্যিক image API ব্যবহার
        el.innerHTML = '<img src="https://api.qrserver.com/v1/create-qr-code/?size=76x76&data=' +
            encodeURIComponent(url) + '&margin=1" alt="QR Code" width="38" height="38" loading="lazy" decoding="async" style="width:38px;height:38px">';
    }
    // DOM ready হলেই রেন্ডার করো; লাইব্রেরি পরে লোড হলে একবার আবার চেষ্টা করো
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', renderQR);
    } else {
        renderQR();
    }
    // লাইব্রেরি অ্যাসিঙ্ক্রোনাস লোড হতে পারে — সামান্য দেরি করে আবার চেষ্টা করো
    setTimeout(renderQR, 500);
    setTimeout(renderQR, 1500);
})();
</script>
<!-- ====== END QR CODE GENERATOR ====== -->

</body>
</html>
<?php
// ============================================================
//   OUTPUT BUFFER FLUSH — apply UI translations in English mode
//   (news content stays Bengali because it's stored in DB)
// ============================================================
if (!empty($SITE_LANG) && $SITE_LANG === 'en' && ob_get_level() > 0) {
    $html = ob_get_clean();
    if (!empty($EN_TRANSLATIONS) && is_array($EN_TRANSLATIONS)) {
        foreach ($EN_TRANSLATIONS as $bn => $en) {
            // Skip empty strings to avoid weird replacements
            if ($bn === '' || $en === '') continue;
            $html = str_replace($bn, $en, $html);
        }
    }
    echo $html;
}
?>