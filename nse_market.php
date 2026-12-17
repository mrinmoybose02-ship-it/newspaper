<?php
// ============================================================================
//  nse_market.php — "Dalal Street — Live Stock Market" module
//  STATUS: UNDER CONSTRUCTION (clean placeholder build)
// ============================================================================
//  Drop-in module for admin_dashboard.php. Keep this file in the SAME folder as
//  admin_dashboard.php (XAMPP example: C:\xampp\htdocs\Newspaper\admin\nse_market.php).
//
//  Integration contract with admin_dashboard.php — unchanged, zero edits needed:
//    PART 1 — require_once __DIR__ . '/nse_market.php';
//             → ?page=admin_dashboard&section=api_nse_data  → JSON reply + exit.
//    PART 2 — elseif ($section === "nse_market" && hasPerm('nse_market')):  nse_market_page();
//
//  This build contains NO data-fetching code by design: no scraping, no Breeze
//  API calls, no curl, no cache files, no JavaScript. The page is a static
//  "Under Construction" placeholder, and the JSON endpoint answers with empty
//  datasets under the SAME key names as before (indices / gainers / losers /
//  watchlist / market_status / last_updated / error), so any existing dashboard
//  JS that calls the endpoint keeps working and simply shows the notice below.
//
//  Housekeeping: cache/nse_market.json and cache/breeze_config.php from the
//  previous builds are no longer used and can be deleted safely.
//
//  To go live again later: restore the Breeze build (nse_market_v4_breeze_backup.php)
//  or drop in a new implementation exposing the same two entry points above.
// ============================================================================

// --- Direct-access guard: opening this file directly in a browser is blocked ---
if (!defined('ADMIN_DASHBOARD')) { http_response_code(403); exit('Direct access not allowed.'); }

// ==================== PART 1: API endpoint — ?page=admin_dashboard&section=api_nse_data ====================
// Any request (GET or POST) gets the same "under construction" JSON envelope.
if (($section ?? '') === "api_nse_data") {
    header('Content-Type: application/json; charset=utf-8');
    @session_write_close();
    echo json_encode([
        'indices'            => [],
        'gainers'            => [],
        'losers'             => [],
        'watchlist'          => [],
        'market_status'      => 'closed',
        'last_updated'       => '',
        'error'              => 'Dalal Street is under construction — the live market feed is being upgraded and will return shortly.',
        'under_construction' => true,
    ]);
    exit;
}

// ==================== PART 2: Page renderer — ?page=admin_dashboard&section=nse_market ====================
if (!function_exists('nse_market_page')) {
    function nse_market_page() {
        ?>
<style>
/* ===== Under Construction — styles scoped to .nse-india-theme (no global leakage) ===== */
.nse-india-theme .nse-uc-wrap{display:flex;justify-content:center;padding:36px 12px 46px}
.nse-india-theme .nse-uc-card{background:#fff;border:1px solid #FF9933;border-radius:14px;box-shadow:0 10px 30px rgba(0,0,0,0.08);max-width:680px;width:100%;overflow:hidden;text-align:center}
.nse-india-theme .nse-uc-stripe{height:6px;background:linear-gradient(90deg,#FF9933 0%,#FFFFFF 50%,#138808 100%)}
.nse-india-theme .nse-uc-inner{padding:38px 30px 34px}
.nse-india-theme .nse-uc-icon{width:86px;height:86px;margin:0 auto 18px;border-radius:50%;background:linear-gradient(135deg,rgba(255,153,51,0.16),rgba(19,136,8,0.14));display:flex;align-items:center;justify-content:center;font-size:34px;color:#000080}
.nse-india-theme .nse-uc-badge{display:inline-block;font-size:10px;font-weight:800;letter-spacing:1.6px;text-transform:uppercase;color:#92400e;background:rgba(255,153,51,0.16);border:1px solid #FF9933;border-radius:999px;padding:5px 14px;margin-bottom:16px}
.nse-india-theme .nse-uc-dot{display:inline-block;width:7px;height:7px;border-radius:50%;background:#138808;margin-right:7px;animation:nseUcPulse 1.6s infinite}
.nse-india-theme .nse-uc-title{font-size:26px;font-weight:800;color:#000080;margin:0 0 4px}
.nse-india-theme .nse-uc-bn{font-size:15px;color:#b45309;font-weight:700;margin-bottom:14px}
.nse-india-theme .nse-uc-text{font-size:13.5px;color:#444;line-height:1.75;max-width:540px;margin:0 auto 22px}
.nse-india-theme .nse-uc-features{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:10px;max-width:600px;margin:0 auto 24px;text-align:left}
.nse-india-theme .nse-uc-feat{border:1px solid #f0e2cf;background:#fffaf3;border-radius:10px;padding:12px 14px;display:flex;gap:10px;align-items:flex-start}
.nse-india-theme .nse-uc-feat i{color:#138808;margin-top:3px}
.nse-india-theme .nse-uc-feat b{display:block;font-size:12.5px;color:#000080}
.nse-india-theme .nse-uc-feat small{display:block;font-size:11px;color:#777;line-height:1.5;margin-top:2px}
.nse-india-theme .nse-uc-progress{height:10px;border-radius:999px;background:#f1f5f9;max-width:420px;margin:0 auto;overflow:hidden;border:1px solid #e2e8f0}
.nse-india-theme .nse-uc-bar{display:block;height:100%;width:40%;border-radius:999px;background:repeating-linear-gradient(45deg,#FF9933 0 12px,#ffb866 12px 24px);animation:nseUcSlide 1.4s linear infinite}
.nse-india-theme .nse-uc-note{font-size:11px;color:#999;margin-top:16px}
@keyframes nseUcPulse{0%,100%{opacity:1;transform:scale(1)}50%{opacity:0.35;transform:scale(0.8)}}
@keyframes nseUcSlide{0%{transform:translateX(-100%)}100%{transform:translateX(260%)}}
@media (prefers-reduced-motion:reduce){.nse-india-theme .nse-uc-dot,.nse-india-theme .nse-uc-bar{animation:none}}
</style>
<div class="nse-india-theme">
    <div class="nse-uc-wrap">
        <div class="nse-uc-card">
            <div class="nse-uc-stripe"></div>
            <div class="nse-uc-inner">
                <div class="nse-uc-icon"><i class="fas fa-helmet-safety"></i></div>
                <span class="nse-uc-badge"><span class="nse-uc-dot"></span> Module Paused — Data Feed Upgrade in Progress</span>
                <h2 class="nse-uc-title">Under Construction</h2>
                <div class="nse-uc-bn">নির্মাণাধীন — শীঘ্রই ফিরে আসছে</div>
                <p class="nse-uc-text">The live market module is temporarily offline. The data feed is being upgraded.</p>
                <div class="nse-uc-features">
                    <div class="nse-uc-feat"><i class="fas fa-chart-line"></i><div><b>Live Indices</b><small>SENSEX, BANKEX, NIFTY 50, NIFTY BANK &amp; more</small></div></div>
                    <div class="nse-uc-feat"><i class="fas fa-arrow-trend-up"></i><div><b>Top Gainers / Losers</b><small>Daily movers of the Indian market</small></div></div>
                    <div class="nse-uc-feat"><i class="fas fa-table-list"></i><div><b>Live Watchlist</b><small>About 50 leading NSE stocks</small></div></div>
                </div>
                <div class="nse-uc-progress"><span class="nse-uc-bar"></span></div>
                <div class="nse-uc-note">Nothing to configure right now — the live market view will return automatically once the upgrade is complete.</div>
            </div>
        </div>
    </div>
</div>
<?php
    }
}
