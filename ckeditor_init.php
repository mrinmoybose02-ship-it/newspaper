<?php
/*
 * ckeditor_init.php
 * -------------------------------------------------------------
 * CKEditor er sompurno code - admin_dashboard.php theke alada kora.
 * admin_dashboard.php ei file-ti dui jaygay include kore:
 *
 *   1) <head> section-e (CDN script load korar jonno):
 *        $ck_part = 'head';  include __DIR__ . '/ckeditor_init.php';
 *
 *   2) Add/Edit form-er script ongsho-e (editor initialization):
 *        $ck_part = 'init';  include __DIR__ . '/ckeditor_init.php';
 *
 * Ei file-ti admin_dashboard.php er sathe EKII FOLDER-e rakhte hobe.
 *
 * ★ LANGUAGE ENGINE (v18): English→Bengali list + bhasha-rupantor er
 * puro code ekhon alada file "lang_convert.js"-e. Ei file theke shudhu
 * <script src="lang_convert.js"> diye link kora hoy — tai lang_convert.js
 * file-tio admin_dashboard.php-r EKII FOLDER-e rakhte hobe. Bhasha-r
 * shobdo-talikay notun word jog korte hole lang_convert.js badlaben,
 * ei file na.
 * -------------------------------------------------------------
 */

if (($ck_part ?? '') === 'head') {
    // CKEditor 4.22.1 CDN - shudhu Add/Edit section-e load hoy
    if (($section ?? '') === "add" || ($section ?? '') === "edit") {
        echo '<script src="https://cdn.ckeditor.com/4.22.1/standard-all/ckeditor.js"></script>' . "\r\n";
    }
} elseif (($ck_part ?? '') === 'init') {
    // Editor initialization + helper code (age admin_dashboard.php-e inline chilo)

    // ★ COMPUTER UPLOAD (নতুন): ckeditor_upload.php এই ফাইলের একই ফোল্ডারে থাকলে
    // Image dialog-এর "Upload" ট্যাব আর drag & drop / paste upload সার্ভারে সেভ করা
    // মোডে চলবে। ফাইলটা না থাকলে টুলবারের "Upload from Computer" বাটন ছবিটা
    // base64 করে সরাসরি এডিটরে বসাবে — দুই ক্ষেত্রেই কাজ করে, কোনো error আসবে না।
    $ck_server_upload = is_file(__DIR__ . '/ckeditor_upload.php');

    // ★ LANGUAGE ENGINE (আলাদা ফাইল, নতুন): বাংলিশ→বাংলা অভিধান + হরফ-নিয়ম,
    // বাংলা→বাংলিশ, অনুবাদ (MyMemory) আর কুইক-কনভার্ট — পুরো কোড এখন
    // lang_convert.js ফাইলে। এখানে শুধু লিংক — ফাইলটা এই ফাইলের একই ফোল্ডারে
    // রাখতে হবে (admin_dashboard.php-র পাশে)। ফাইল না পাওয়া গেলে ভাষা-বদল
    // বাটন নোটিশ দেখাবে, বাকি সব কাজ করবে।
    echo '<script src="lang_convert.js"></script>' . "\r\n";
?>
<script>
// CKEditor Initialization
if (typeof CKEDITOR !== 'undefined') {

    // ============================================================
    // ★ DEFAULT FONT / FONT SIZE (নতুন)
    // এডিটরে নতুন লেখা বা paste করা text এই font আর size-এ দেখাবে।
    // Site-এর font-এর সাথে মেলাতে হলে শুধু নিচের ৩টা value বদলান:
    //   CK_DEFAULT_FONT_FAMILY      -> default font (CSS font-family)
    //   CK_DEFAULT_FONT_SIZE        -> default size (যেমন '18px' বা '16px')
    //   CK_PASTE_FORCE_DEFAULT_FONT -> true = paste করা content-এর
    //      আগের font-family/font-size মুছে default-এ দেখাবে
    // ============================================================
    var CK_DEFAULT_FONT_FAMILY = "'Arial', sans-serif";
    var CK_DEFAULT_FONT_SIZE = '18px';
    var CK_PASTE_FORCE_DEFAULT_FONT = true;
    // Toolbar-এর Font box-এ এই নামটা label হিসেবে দেখাবে (font list-এর প্রথম নাম)
    var CK_DEFAULT_FONT_LABEL = String(CK_DEFAULT_FONT_FAMILY).split(',')[0].replace(/['"]/g, '').trim();
    // Toolbar-এর FontSize box-এ শুধু সংখ্যাটা দেখাবে ("18" — "18px" নয়)
    var CK_DEFAULT_FONT_LABEL_SIZE = String(CK_DEFAULT_FONT_SIZE).replace(/[^0-9.]/g, '');

    // ============================================================
    // ★ COMPUTER UPLOAD (নতুন) — কম্পিউটার থেকে ছবি আপলোড
    // টুলবারে Image বাটনের পাশে "Upload from Computer" বাটন যোগ হয়েছে।
    // বাটনে ক্লিক করলে কম্পিউটারের ফাইল পিকার খুলবে; ছবি বেছে নিলে
    // কার্সর থাকা জায়গায় ছবিটা বসে যাবে। একসাথে একাধিক ছবিও বেছে
    // নেওয়া যাবে (Ctrl / Shift চেপে ধরে)।
    //
    // এই বাটন ছবিটা base64 হিসেবে এডিটরে ঢোকায় — অর্থাৎ সার্ভারে
    // আলাদা কোনো ফাইল বা ফোল্ডার ছাড়াই সবসময় কাজ করে।
    //
    // সার্ভারে আসল ফাইল হিসেবে সেভ করতে চাইলে: ckeditor_upload.php
    // ফাইলটা এই ফাইলের একই ফোল্ডারে রাখুন। তখন অটোমেটিক চালু হবে:
    //   1) Image dialog-এর "Upload" ট্যাব (Browse → Send it to the Server)
    //   2) drag & drop / paste করা ছবি সার্ভারের uploads/ ফোল্ডারে সেভ হবে
    // ============================================================
    var CK_SERVER_UPLOAD_URL = <?php echo $ck_server_upload ? "'ckeditor_upload.php'" : "''"; ?>;
    // কম্পিউটার থেকে বসানো ছবির সর্বোচ্চ সাইজ (MB) — এর বড় ছবি base64 হিসেবে
    // নিষেধ (আর্টিকেলের HTML/DB অনেক বড় হয়ে যায়)। বাড়াতে চাইলে সংখ্যাটা বদলান।
    var CK_LOCAL_IMG_MAX_MB = 8;

    // টুলবার বাটন — CKEDITOR.replace-এর আগেই রেজিস্টার করতে হয়
    CKEDITOR.plugins.add('computerupload', {
        init: function (editor) {
            editor.addCommand('uploadFromComputer', {
                exec: function (ed) { window.__ckPickFromComputer(ed); }
            });
            editor.ui.addButton('ComputerUpload', {
                label: 'কম্পিউটার থেকে ছবি আপলোড — আপনার ডিভাইস থেকে ছবি বেছে নিয়ে কার্সরের জায়গায় বসান',
                command: 'uploadFromComputer',
                // "image" = CKEditor-এর বিল্ট-ইন ছবি আইকন পুনর্ব্যবহার (আলাদা আইকন ফাইল লাগে না)
                icon: 'image'
            });
        }
    });

    // লুকানো ফাইল পিকার — একবার বানিয়ে বারবার ব্যবহার
    window.__ckPickFromComputer = function (editor) {
        if (!window.__ckFilePicker) {
            var inp = document.createElement('input');
            inp.type = 'file';
            inp.accept = 'image/png,image/jpeg,image/gif,image/webp';
            inp.multiple = true;
            inp.style.display = 'none';
            document.body.appendChild(inp);
            window.__ckFilePicker = inp;
            inp.addEventListener('change', function () {
                window.__ckInsertLocalFiles(window.__ckFilePickerEditor, inp.files);
                inp.value = ''; // পরের বার একই ফাইল বেছে নিলেও change ফায়ার হয়
            });
        }
        window.__ckFilePickerEditor = editor;
        window.__ckFilePicker.click();
    };

    // বেছে নেওয়া ছবিগুলো base64 করে কার্সরের জায়গায় বসায় (একাধিক হলে ক্রম ঠিক রাখে)
    window.__ckInsertLocalFiles = function (editor, files) {
        if (!editor || !files || !files.length) return;
        var pending = [], i, f;
        for (i = 0; i < files.length; i++) {
            f = files[i];
            if (!/\.(png|jpe?g|gif|webp)$/i.test(f.name || '')) {
                alert('"' + (f.name || 'file') + '" টা ছবি নয় — শুধু PNG / JPG / GIF / WebP ছবি বসানো যাবে।');
                continue;
            }
            if (f.size > CK_LOCAL_IMG_MAX_MB * 1024 * 1024) {
                alert('"' + f.name + '" খুব বড় (' + (f.size / 1048576).toFixed(1) + ' MB)। ' + CK_LOCAL_IMG_MAX_MB + ' MB-এর ছোট ছবি দিন — বড় ছবি আগে কমপ্রেস করে নিন।');
                continue;
            }
            pending.push(f);
        }
        if (!pending.length) return;
        var results = new Array(pending.length), done = 0;
        for (i = 0; i < pending.length; i++) {
            (function (file, idx) {
                var rd = new FileReader();
                rd.onload = function () {
                    // max-width:100% = বড় ছবি এডিটর/আর্টিকেলের বাইরে overflow করবে না;
                    // Picture Tools দিয়ে পরে যেকোনো width set করলে সেটাই কাজ করবে।
                    results[idx] = '<img alt="" src="' + rd.result + '" style="max-width:100%;">';
                    __ckFlushLocalFiles(editor, results, ++done, pending.length);
                };
                rd.onerror = function () {
                    alert('"' + file.name + '" পড়া যায়নি — আবার চেষ্টা করুন।');
                    results[idx] = '';
                    __ckFlushLocalFiles(editor, results, ++done, pending.length);
                };
                rd.readAsDataURL(file);
            })(pending[i], i);
        }
    };

    function __ckFlushLocalFiles(editor, results, done, total) {
        if (done !== total) return;
        var html = results.join('');
        if (!html) return;
        try { editor.focus(); } catch (e) {} // focus না দিলে কার্সরের জায়গায় বসত না
        editor.insertHtml(html);
    }

    // ============================================================
    // ★ PDF UPLOAD (নতুন) — কম্পিউটার থেকে PDF বেছে আর্টিকেলে ডাউনলোড লিংক
    // টুলবারে ComputerUpload বাটনের পাশে "PDF Upload" বাটন। ক্লিক করলে PDF
    // পিকার খুলবে; বেছে নিলে ফাইলটা সার্ভারের uploads/ ফোল্ডারে সেভ হয়ে
    // কার্সরের জায়গায় "📄 filename.pdf" লিংক বসে যাবে (নতুন ট্যাবে খুলবে)।
    //
    // ★ ছবির মতো base64 করা যায় না — ব্রাউজার সিকিউরিটি কারণে data: URI দিয়ে
    // PDF খুলতে দেয় না, তাই PDF সার্ভারে আপলোড করা বাধ্যতামূলক। তাই বাটনটা
    // সবসময় দেখা যায়, কিন্তু ckeditor_upload.php একই ফোল্ডারে না থাকলে ক্লিকে
    // alert দেখায় (আর এডিটরের উপরে হলুদ নোটিশও আসে)।
    // ============================================================
    var CK_PDF_MAX_MB = 20; // এর বড় PDF নিষেধ (ckeditor_upload.php-এর $CK_MAX_PDF_MB-এর সাথে মিলিয়ে রাখুন)

    CKEDITOR.plugins.add('pdfupload', {
        init: function (editor) {
            editor.addCommand('uploadPdf', {
                exec: function (ed) { window.__ckPickPdf(ed); }
            });
            editor.ui.addButton('PdfUpload', {
                label: 'PDF ফাইল আপলোড — কম্পিউটার থেকে PDF বেছে নিয়ে আর্টিকেলে ডাউনলোড লিংক বসান',
                command: 'uploadPdf',
                // "link" = CKEditor-এর বিল্ট-ইন লিংক আইকন পুনর্ব্যবহার (আলাদা আইকন ফাইল লাগে না)
                icon: 'link'
            });
        }
    });

    // লুকানো PDF পিকার — একবার বানিয়ে বারবার ব্যবহার
    window.__ckPickPdf = function (editor) {
        if (!CK_SERVER_UPLOAD_URL) {
            alert('PDF আপলোড চালু হতে "ckeditor_upload.php" ফাইলটা ckeditor_init.php-এর একই ফোল্ডারে (এডিটর যেখান থেকে চলে, সেখানে) রাখুন, তারপর পেজ রিলোড দিন — রিলোডের পরেই এই বাটন কাজ করা শুরু করবে।');
            return;
        }
        if (!window.__ckPdfPicker) {
            var inp = document.createElement('input');
            inp.type = 'file';
            inp.accept = 'application/pdf,.pdf';
            inp.multiple = true;
            inp.style.display = 'none';
            document.body.appendChild(inp);
            window.__ckPdfPicker = inp;
            inp.addEventListener('change', function () {
                window.__ckUploadPdfFiles(window.__ckPdfPickerEditor, inp.files);
                inp.value = ''; // পরের বার একই ফাইল বেছে নিলেও change ফায়ার হয়
            });
        }
        window.__ckPdfPickerEditor = editor;
        window.__ckPdfPicker.click();
    };

    // PDF ফাইলগুলো সার্ভারে পাঠায়; সফল হলে কার্সরের জায়গায় ডাউনলোড লিংক বসায়
    window.__ckUploadPdfFiles = function (editor, files) {
        if (!editor || !files || !files.length) return;
        var pending = [], i, f;
        for (i = 0; i < files.length; i++) {
            f = files[i];
            if (!/\.pdf$/i.test(f.name || '')) {
                alert('"' + (f.name || 'file') + '" টা PDF ফাইল নয় — শুধু .pdf ফাইল দেওয়া যাবে।');
                continue;
            }
            if (f.size > CK_PDF_MAX_MB * 1024 * 1024) {
                alert('"' + f.name + '" খুব বড় (' + (f.size / 1048576).toFixed(1) + ' MB)। সর্বোচ্চ ' + CK_PDF_MAX_MB + ' MB-এর PDF দেওয়া যাবে।');
                continue;
            }
            pending.push(f);
        }
        if (!pending.length) return;
        var done = 0, links = new Array(pending.length);
        for (i = 0; i < pending.length; i++) {
            (function (file, idx) {
                var fd = new FormData();
                fd.append('upload', file, file.name);
                var xhr = new XMLHttpRequest();
                xhr.open('POST', CK_SERVER_UPLOAD_URL, true);
                xhr.onload = function () {
                    var res = {};
                    try { res = JSON.parse(xhr.responseText) || {}; } catch (e) {}
                    if (xhr.status >= 200 && xhr.status < 300 && res.uploaded === 1 && res.url) {
                        // \uD83D\uDCC4 = 📄 — ডাউনলোড লিংকের ভেতরে ফাইলের নাম দেখাই;
                        // লিংকটা নতুন ট্যাবে খুলবে (target="_blank")
                        links[idx] = '<a href="' + res.url + '" target="_blank">\uD83D\uDCC4 ' + __ckEscapeHtml(file.name) + '</a>';
                    } else {
                        var msg = (res.error && res.error.message) ? res.error.message : ('Upload failed (HTTP ' + xhr.status + ')');
                        alert('"' + file.name + '" আপলোড হয়নি: ' + msg);
                        links[idx] = '';
                    }
                    __ckFlushPdfLinks(editor, links, ++done, pending.length);
                };
                xhr.onerror = function () {
                    alert('"' + file.name + '" আপলোড হয়নি — ইন্টারনেট বা সার্ভার সমস্যা, আবার চেষ্টা করুন।');
                    links[idx] = '';
                    __ckFlushPdfLinks(editor, links, ++done, pending.length);
                };
                xhr.send(fd);
            })(pending[i], i);
        }
    };

    // filename-এ < > & " থাকলে HTML ভেঙে যেত — escape করে বসাই
    function __ckEscapeHtml(s) {
        return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function __ckFlushPdfLinks(editor, links, done, total) {
        if (done !== total) return;
        var html = links.join(' ');
        if (!html) return;
        try { editor.focus(); } catch (e) {} // focus না দিলে কার্সরের জায়গায় বসত না
        editor.insertHtml(html);
    }

    // ============================================================
    // ★ YOUTUBE VIDEO EMBED (নতুন) — টুলবারে "Insert YouTube Video" বাটন
    // Image / ComputerUpload / PdfUpload-এর ঠিক পাশে লাল প্লে-বাটন। ক্লিক
    // করলেই ছোট্ট ভাসমান প্যানেল খুলবে — সেখানে YouTube লিংক পেস্ট করে
    // সাইজ বেছে "Embed Video" চাপলেই কার্সরের জায়গায় ভিডিও বসে যাবে।
    //
    // কোন কোন লিংক কাজ করবে:
    //   https://www.youtube.com/watch?v=VIDEO_ID   (সাধারণ শেয়ার লিংক)
    //   https://youtu.be/VIDEO_ID                  (Share বাটনের ছোট লিংক)
    //   https://www.youtube.com/shorts/VIDEO_ID    (Shorts ভিডিও)
    //   https://www.youtube.com/embed/VIDEO_ID     (আগে থেকে embed করা লিংক)
    //   শুধু ১১-অক্ষরের VIDEO ID লিখলেও চলবে; iframe-এর embed code পেস্ট
    //   করলেও সেটা থেকে ID ধরা পড়বে।
    // লিংকে t=90 / t=1m30s থাকলে ভিডিও ওই সময় থেকে শুরু হবে।
    //
    // বসানো ভিডিওর HTML উপরের পুরনো বারের (ytUrlInput) মতোই responsive 16:9
    // wrapper — তাই editor-এর ভেতরের ভিডিও ঠিক করার স্ক্রিপ্ট (sandbox
    // সরানো ইত্যাদি) আর সাইটের frontend — সব জায়গায় একইভাবে কাজ করবে।
    // ============================================================
    CKEDITOR.plugins.add('ytvideo', {
        init: function (editor) {
            editor.addCommand('insertYoutubeVideo', {
                exec: function (ed) { if (window.__ytPopup) window.__ytPopup.show(ed); }
            });
            editor.ui.addButton('YtVideo', {
                label: 'YouTube ভিডিও এমবেড — YouTube লিংক দিয়ে আর্টিকেলে ভিডিও বসান',
                command: 'insertYoutubeVideo',
                // "flash" = CKEditor-এর বিল্ট-ইন আইকন (fallback); নিচের CSS সেটাকে
                // ঢেকে লাল YouTube-স্টাইল প্লে-বাটন এঁকে দেয় — আলাদা আইকন ফাইল লাগে না
                icon: 'flash'
            });
        }
    });

    // টুলবার বাটনের আইকন — কোনো ছবি ফাইল ছাড়াই CSS দিয়ে আঁকা লাল গোলাকার
    // চৌকোর ভেতরে সাদা প্লে-ত্রিভুজ (YouTube-এর মতো দেখতে)
    (function () {
        if (document.getElementById('__ckYtIconStyle')) return;
        var st = document.createElement('style');
        st.id = '__ckYtIconStyle';
        st.textContent =
            '.cke_button__ytvideo .cke_button_icon{background-image:none !important;background-color:#d01f1f !important;border-radius:4px;position:relative;}' +
            '.cke_button__ytvideo .cke_button_icon::after{content:"";position:absolute;left:50%;top:50%;pointer-events:none;-webkit-transform:translate(-20%,-50%);transform:translate(-20%,-50%);width:0;height:0;border-left:6px solid #fff;border-top:4px solid transparent;border-bottom:4px solid transparent;}';
        (document.head || document.getElementsByTagName('head')[0]).appendChild(st);
    })();

    // ============================================================
    // ★ "Insert YouTube Video" ভাসমান প্যানেল — লিংক ইনপুট + সাইজ ড্রপডাউন +
    // Embed Video বাটন + লাইভ থাম্বনেইল প্রিভিউ। Picture Tools প্যানেলের মতোই:
    // হেডার ধরে টেনে সরানো যায়, বাইরে ক্লিক বা Esc চাপলে বন্ধ হয়।
    // ============================================================
    window.__ytPopup = (function () {
        var panel = null, headEl = null, closeBtn = null, urlIn = null, sizeSel = null,
            embedBtn = null, hintEl = null, prevBox = null, prevImg = null;
        var curEditor = null, moved = false;

        function setHint(msg) { if (hintEl) hintEl.textContent = msg; }

        function defaultHint() {
            return 'watch?v=, youtu.be, shorts — সব ধরনের YouTube লিংক চলবে (t=1m30s থাকলে ভিডিও ওই সময় থেকে শুরু হবে)। ভিডিও 16:9 অনুপাতে বসবে এবং মোবাইলে স্ক্রিনের ভেতরে থাকবে। বসানোর পর ভিডিওটিতে ক্লিক করলেই Video Tools প্যানেল খুলবে — সেখান থেকে ছোট/বড় করা যাবে।';
        }

        // ---- YouTube লিংক (বা embed code) থেকে ১১-অক্ষরের ভিডিও ID বের করে ----
        function parseId(url) {
            url = String(url || '').trim();
            if (!url) return null;
            if (/^[a-zA-Z0-9_-]{11}$/.test(url)) return url; // শুধু ID-ই দিলে
            var m;
            if ((m = url.match(/youtu\.be\/([a-zA-Z0-9_-]{11})/i))) return m[1];
            if ((m = url.match(/youtube(?:-nocookie)?\.com\/(?:shorts|embed|live|v)\/([a-zA-Z0-9_-]{11})/i))) return m[1];
            if ((m = url.match(/[?&#]v=([a-zA-Z0-9_-]{11})/i))) return m[1];
            return null;
        }

        // ---- t=90 / t=1m30s / start=90 → সেকেন্ডে বদলায় ----
        function parseStart(url) {
            var m = String(url || '').match(/[?&#](?:t|start)=([0-9hms]+)/i);
            if (!m) return 0;
            var s = m[1].toLowerCase(), total = 0, num = '';
            for (var i = 0; i <= s.length; i++) {
                var ch = s.charAt(i);
                if (ch >= '0' && ch <= '9') { num += ch; }
                else {
                    if (num) total += parseInt(num, 10) * (ch === 'h' ? 3600 : (ch === 'm' ? 60 : 1));
                    num = '';
                }
            }
            return total;
        }

        // ---- বেছে নেওয়া সাইজ অনুযায়ী ভিডিওর HTML বানায় ----
        // "ফুল-প্রস্থ" = পুরনো বারের (ytUrlInput) এক্ষ্যাকলি একই markup।
        // নির্দিষ্ট প্রস্থে দুই স্তরের wrapper: padding-এর % আসলে প্যারেন্টের width
        // অনুযায়ী হিসাব হয়, তাই এক div-এ max-width + padding-bottom দিলে 16:9
        // অনুপাত ভেঙে যেত — ভেতরের div-এ padding দিলে ঠিক থাকে।
        function buildHtml(id, startSec, size) {
            var src = 'https://www.youtube.com/embed/' + id + (startSec ? ('?start=' + startSec) : '');
            var frame = '<iframe src="' + src + '" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; border: 0;" allowfullscreen></iframe>';
            if (size === 'full') {
                // ★ ফাঁকা জায়গা ফিক্স: আগে ভিডিওর পরে '<p>&nbsp;</p>' বসত — এম্বেডের
                //   margin:15px-এর সাথে মিলে নিচে অনেক বড় ফাঁকা জায়গা জমাত। এখন আর যোগ হয় না।
                return '<div data-yt-video="1" data-yt-size="full" style="position: relative; padding-bottom: 56.25%; height: 0; overflow: hidden; max-width: 100%; margin: 15px 0;">' + frame + '</div>';
            }
            var w = (size === '480' || size === '640' || size === '800') ? parseInt(size, 10) : 560; // অটো = 560px
            return '<div style="max-width: ' + w + 'px; margin: 15px auto;">' +
                   '<div data-yt-video="1" data-yt-size="' + (size === 'full' ? 'full' : size) + '" style="position: relative; padding-bottom: 56.25%; height: 0; overflow: hidden;">' + frame + '</div>' +
                   '</div>';
        }

        // ---- লিংক লেখার সাথে সাথেই চেক: ID পেলে থাম্বনেইল দেখায় ----
        function liveCheck() {
            if (!urlIn || !hintEl) return;
            var id = parseId(urlIn.value);
            if (id) {
                if (prevBox && prevImg) {
                    prevImg.src = 'https://i.ytimg.com/vi/' + id + '/hqdefault.jpg';
                    prevBox.style.display = 'block';
                }
                setHint('ভিডিও পাওয়া গেছে (ID: ' + id + ') — সাইজ বেছে "Embed Video" চাপুন।');
            } else {
                if (prevBox) prevBox.style.display = 'none';
                setHint(urlIn.value.trim() ? 'লিংকটা এখনো পুরো হয়নি — পুরো YouTube লিংকটা পেস্ট করুন।' : defaultHint());
            }
        }

        function doEmbed() {
            if (!curEditor) { hide(); return; }
            var id = parseId(urlIn.value);
            if (!id) {
                setHint('লিংকটা বোঝা যায়নি — পুরো YouTube লিংকটা দিন, যেমন: https://www.youtube.com/watch?v=xxxxxxxxxxx');
                try { urlIn.focus(); } catch (e) {}
                return;
            }
            var html = buildHtml(id, parseStart(urlIn.value), sizeSel.value);
            try { curEditor.focus(); } catch (e) {} // focus না দিলে কার্সরের জায়গায় বসত না
            curEditor.insertHtml(html);
            urlIn.value = '';
            hide();
        }

        function buildPanel() {
            panel = document.createElement('div');
            panel.id = 'ytEmbedPopup';
            panel.style.cssText = 'position:fixed;z-index:99999;display:none;flex-direction:column;background:#fff;border:2px solid #d01f1f;border-radius:10px;box-shadow:0 10px 32px rgba(0,0,0,.30);width:min(94vw,520px);overflow:hidden;';

            // হেডার (YouTube-লাল) — ধরে টেনে সরানো যায়
            headEl = document.createElement('div');
            headEl.style.cssText = 'display:flex;align-items:center;gap:8px;padding:7px 10px;background:#d01f1f;color:#fff;cursor:move;user-select:none;touch-action:none;';
            headEl.innerHTML = '<span style="display:inline-block;width:20px;height:14px;background:#fff;border-radius:4px;position:relative;flex:none;"><span style="position:absolute;left:7px;top:3px;width:0;height:0;border-left:5px solid #d01f1f;border-top:4px solid transparent;border-bottom:4px solid transparent;"></span></span>' +
                '<span style="font-size:13px;font-weight:700;flex:1;white-space:nowrap">Insert YouTube Video</span>' +
                '<i class="fas fa-grip" style="opacity:.65"></i>';
            closeBtn = document.createElement('button');
            closeBtn.type = 'button';
            closeBtn.title = 'বন্ধ করুন';
            closeBtn.innerHTML = '<i class="fas fa-xmark"></i>';
            closeBtn.style.cssText = 'border:0;background:rgba(255,255,255,.20);color:#fff;width:24px;height:24px;border-radius:6px;cursor:pointer;font-size:13px;line-height:1;';
            closeBtn.addEventListener('click', function (e) { e.stopPropagation(); hide(); });
            headEl.appendChild(closeBtn);
            panel.appendChild(headEl);

            var body = document.createElement('div');
            body.style.cssText = 'padding:10px 12px;';

            // লিংক ইনপুট + সাইজ ড্রপডাউন + Embed Video বাটন
            var row = document.createElement('div');
            row.style.cssText = 'display:flex;flex-wrap:wrap;gap:6px;align-items:center;';

            urlIn = document.createElement('input');
            urlIn.type = 'text';
            urlIn.placeholder = 'YouTube ভিডিওর লিংক দিন (উদাহরণ: https://youtu.be/...)';
            urlIn.style.cssText = 'flex:1;min-width:180px;padding:7px 10px;border:1px solid #ccc;background:#fff;color:#222;border-radius:6px;font-size:13px;outline:none;';
            urlIn.addEventListener('input', liveCheck);
            urlIn.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); doEmbed(); } });
            row.appendChild(urlIn);

            sizeSel = document.createElement('select');
            sizeSel.title = 'ভিডিওর সাইজ (প্রস্থ)';
            sizeSel.style.cssText = 'padding:7px 6px;border:1px solid #ccc;background:#fff;color:#222;border-radius:6px;font-size:12px;cursor:pointer;';
            [['auto','অটো (560px)'],['full','ফুল-প্রস্থ (100%)'],['480','ছোট (480px)'],['640','মাঝারি (640px)'],['800','বড় (800px)']].forEach(function (o) {
                var op = document.createElement('option');
                op.value = o[0];
                op.textContent = o[1];
                sizeSel.appendChild(op);
            });
            row.appendChild(sizeSel);

            embedBtn = document.createElement('button');
            embedBtn.type = 'button';
            embedBtn.textContent = 'Embed Video';
            embedBtn.style.cssText = 'background:#d01f1f;color:#fff;border:0;border-radius:6px;padding:7px 14px;font-weight:700;font-size:13px;cursor:pointer;white-space:nowrap;';
            embedBtn.addEventListener('click', doEmbed);
            row.appendChild(embedBtn);

            body.appendChild(row);

            // লাইভ প্রিভিউ — ঠিক লিংক দিলেই ভিডিওর থাম্বনেইল দেখায়
            prevBox = document.createElement('div');
            prevBox.style.cssText = 'display:none;margin-top:8px;';
            prevImg = document.createElement('img');
            prevImg.alt = '';
            prevImg.onerror = function () { prevBox.style.display = 'none'; };
            prevImg.style.cssText = 'width:100%;max-width:260px;aspect-ratio:16/9;object-fit:cover;border-radius:6px;border:1px solid #eee;display:block;margin:0 auto;';
            prevBox.appendChild(prevImg);
            body.appendChild(prevBox);

            panel.appendChild(body);

            hintEl = document.createElement('div');
            hintEl.style.cssText = 'padding:0 12px 9px;font-size:11px;color:#666;line-height:1.5;';
            panel.appendChild(hintEl);

            document.body.appendChild(panel);
            makeDraggable();
            setHint(defaultHint());
        }

        function position() {
            if (!panel || panel.style.display === 'none') return;
            var pw = panel.offsetWidth, ph = panel.offsetHeight;
            if (moved) { // টেনে সরানো হয়ে থাকলে জায়গাটাই রাখি, শুধু স্ক্রিনের ভেতরে রাখি
                var L = parseInt(panel.style.left, 10) || 0, T = parseInt(panel.style.top, 10) || 0;
                panel.style.left = Math.max(6, Math.min(L, window.innerWidth - pw - 6)) + 'px';
                panel.style.top = Math.max(6, Math.min(T, window.innerHeight - ph - 6)) + 'px';
                return;
            }
            // প্যানেল এডিটরের উপরেই বসে (টুলবারের নিচে, মাঝ বরাবর) — এডিটরের
            // বাইরের টুলবার/বাটনগুলো ঢেকে দেয় না, লেখার জায়গার কাছেই থাকে।
            var er = null;
            try { if (curEditor && curEditor.container && curEditor.container.$) er = curEditor.container.$.getBoundingClientRect(); } catch (e) {}
            var left, top;
            if (er && er.height > 0) {
                left = er.left + Math.max(10, (er.width - pw) / 2);
                top = er.top + 84; // টুলবার (২ সারি) পেরিয়ে এডিটিং এরিয়ার উপরে
            } else {
                left = (window.innerWidth - pw) / 2;
                top = Math.max(10, window.innerHeight * 0.15);
            }
            left = Math.max(6, Math.min(left, window.innerWidth - pw - 6));
            top = Math.max(6, Math.min(top, window.innerHeight - ph - 6));
            panel.style.left = Math.round(left) + 'px';
            panel.style.top = Math.round(top) + 'px';
        }

        // এডিটরের iframe-এর ভেতরে ফোকাস থাকলেও Esc কাজ করবে — iframe-এর key event
        // মূল document-এ পৌঁছায় না, তাই ভেতরের document-এও আলাদা listener দরকার
        // (Picture Tools-এর bindDoc-এর মতোই)। প্রতিবার show()-তে বাঁধা হয় —
        // পুরনো doc-এ ফ্ল্যাগ থাকায় ডুপ্লিকেট হয় না, নতুন doc-এ নতুন করে বাঁধে।
        function bindDoc(doc) {
            if (!doc || !doc.addEventListener || doc.__ytEscBound) return;
            doc.__ytEscBound = 1;
            doc.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') hide();
            }, true);
        }

        function show(editor) {
            if (!panel) buildPanel();
            curEditor = editor || (typeof CKEDITOR !== 'undefined' && CKEDITOR.instances && CKEDITOR.instances.editor1) || null;
            try { if (curEditor && curEditor.document && curEditor.document.$) bindDoc(curEditor.document.$); } catch (e) {}
            panel.style.display = 'flex';
            position();
            liveCheck(); // ইনপুটে আগের লিংক থাকলে তার প্রিভিউ/হিন্ট ফিরিয়ে আনে
            try { urlIn.focus(); urlIn.select(); } catch (e) {}
        }

        function hide() {
            if (panel) panel.style.display = 'none';
        }

        // হেডার ধরে টেনে সরানো যায় (মাউস + টাচ)
        function makeDraggable() {
            var dragging = false, sx = 0, sy = 0, ox = 0, oy = 0;
            function start(x, y) {
                dragging = true; sx = x; sy = y;
                var pr = panel.getBoundingClientRect();
                ox = pr.left; oy = pr.top;
            }
            function move(x, y) {
                if (!dragging) return;
                moved = true;
                panel.style.left = (ox + x - sx) + 'px';
                panel.style.top = (oy + y - sy) + 'px';
            }
            headEl.addEventListener('mousedown', function (e) {
                if (closeBtn.contains(e.target)) return;
                start(e.clientX, e.clientY);
                e.preventDefault();
            });
            document.addEventListener('mousemove', function (e) { move(e.clientX, e.clientY); });
            document.addEventListener('mouseup', function () { dragging = false; });
            headEl.addEventListener('touchstart', function (e) {
                var t = e.touches[0];
                start(t.clientX, t.clientY);
            }, { passive: true });
            document.addEventListener('touchmove', function (e) {
                if (!dragging) return;
                var t = e.touches[0];
                move(t.clientX, t.clientY);
            }, { passive: true });
            document.addEventListener('touchend', function () { dragging = false; });
        }

        // প্যানেলের বাইরে ক্লিক বা Esc চাপলে বন্ধ হবে
        document.addEventListener('mousedown', function (e) {
            if (!panel || panel.style.display === 'none') return;
            if (panel.contains(e.target)) return;
            hide();
        }, true);
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && panel && panel.style.display !== 'none') hide();
        }, true);
        window.addEventListener('resize', position);

        return { show: show, hide: hide };
    })();


    // ============================================================
    // ★ FACEBOOK PHOTO EMBED (v3 — gap-free auto-height) — টুলবারে
    // "Insert Facebook Photo" বাটন। YtVideo বাটনের ঠিক পাশে Facebook-নীল
    // বাটন। ক্লিক করলেই ছোট্ট ভাসমান প্যানেল খুলবে — সেখানে Facebook ছবির
    // লিংক বা এমবেড কোড পেস্ট করে সাইজ বেছে "Embed Photo" চাপলেই কার্সরের
    // জায়গায় ছবিটা বসে যাবে।
    //
    // কোন কোন ইনপুট কাজ করবে:
    //   • Facebook-এর ছবি থেকে নেওয়া এমবেড কোড (plugins/photo.php বা
    //     plugins/post.php iframe) বা XFBML (class="fb-post")
    //   • ছবির সরাসরি লিংক: facebook.com/photo/?fbid=...&set=... বা
    //     photo.php?fbid=...&set=... (m.facebook.com লিংকও চলবে)
    //   • প্রোফাইল-পাথ লিংক: facebook.com/USERNAME/photos/a.SET/FBID/
    //   • share/p/..., /posts/... — এগুলো ছবিসহ পুরো পোস্ট-কার্ড হিসেবে বসে
    //
    // ★ v2 ফিক্স — "refused to connect": পুরনো photo.php?fbid=... endpoint
    //   Facebook বন্ধ করে দিয়েছে (404 + X-Frame-Options: DENY)। তাই এখন সব
    //   এমবেড বসে অফিসিয়াল post.php?href=<ছবির পাবলিক লিংক> দিয়ে —
    //   show_text=false দিলে শুধু ছবি, true দিলে ক্যাপশনসহ পুরো পোস্ট-কার্ড।
    //
    // ★ v3 ফিক্স — "ছবির নিচে অনেক ফাঁকা জায়গা": iframe-এর উচ্চতা আগে আন্দাজে
    //   দেওয়া হত, ছবি ছোট/চওড়া হলে নিচে বিশাল ফাঁকা জায়গা থেকে যেত। এখন
    //   প্যানেল Facebook-এর SDK দিয়ে একটা লুকানো fb-post রেন্ডার করে দেখে —
    //   প্লাগইন নিজেই resize মেসেজে সঠিক উচ্চতা জানিয়ে দেয় (যেমন
    //   width=480 → height=315; ফাঁকা জায়গা ~0) — embed iframe-টা ঠিক ততটুকুই
    //   লম্বা হয়। মাপা না হলে ফল্যাক ফর্মুলা, আর ম্যানুয়াল উচ্চতা-ইনপুটও
    //   আগের মতোই আছে। মাপার কাজ শুধু অ্যাডমিন প্যানেলে হয় — এমবেড করা
    //   HTML-এ কোনো স্ক্রিপ্ট থাকে না, তাই সাইটের frontend-এ কিছু লাগে না।
    //
    // ★ v4 ফিক্স — "ছবি আর লেখার মাঝে গ্যাপ": এমবেড wrapper-এর 15px margin
    //   আর পরের ফাঁকা লাইন (<p>&nbsp;</p>) এখন আর যোগ হয় না — ছবি ওপরে-নিচের
    //   লেখার ঠিক পাশে বসে। পুরনো আর্টিকেলে আগে থেকে বসে থাকা গ্যাপগুলোও
    //   এডিটরে খুললেই __igRepairDoc অটোমেটিক মুছে দেয় (wrapper-এর margin → 0,
    //   ছবির ঠিক আগের/পরের ফাঁকা <p> মুছে যায়) — একবার সেভ করলেই সাইটেও
    //   গ্যাপ চলে যাবে।
    // ============================================================
    CKEDITOR.plugins.add('fbphoto', {
        init: function (editor) {
            editor.addCommand('insertFbPhoto', {
                exec: function (ed) { if (window.__fbPhotoPopup) window.__fbPhotoPopup.show(ed); }
            });
            editor.ui.addButton('FbPhoto', {
                label: 'Facebook ছবি এমবেড — Facebook ছবির লিংক/এমবেড কোড দিয়ে আর্টিকেলে ছবি বসান',
                command: 'insertFbPhoto',
                // "image" = CKEditor-এর বিল্ট-ইন ছবি আইকন পুনর্ব্যবহার; নিচের CSS সেটাকে
                // ঢেকে Facebook-নীল বাটন এঁকে দেয় — আলাদা আইকন ফাইল লাগে না
                icon: 'image'
            });
        }
    });

    // বাটনের আইকন — কোনো ছবি ফাইল ছাড়াই CSS দিয়ে আঁকা Facebook-নীল চৌকোর
    // ভেতরে সাদা হাতের-লেখা "f" (Facebook-এর মতো দেখতে)
    (function () {
        if (document.getElementById('__ckFbIconStyle')) return;
        var st = document.createElement('style');
        st.id = '__ckFbIconStyle';
        st.textContent =
            '.cke_button__fbphoto .cke_button_icon{background-image:none !important;background-color:#1877f2 !important;border-radius:4px;position:relative;}' +
            '.cke_button__fbphoto .cke_button_icon::after{content:"f";position:absolute;left:50%;top:50%;-webkit-transform:translate(-50%,-54%);transform:translate(-50%,-54%);color:#fff;font-family:Georgia,\'Times New Roman\',serif;font-size:12px;font-weight:700;font-style:italic;line-height:1;}';
        (document.head || document.getElementsByTagName('head')[0]).appendChild(st);
    })();

    // ============================================================
    // ★ "Insert Facebook Photo" ভাসমান প্যানেল — লিংক ইনপুট + সাইজ ড্রপডাউন +
    // উচ্চতা + "ক্যাপশনসহ পোস্ট" টিক-বক্স + Embed Photo বাটন + লাইভ প্রিভিউ।
    // YouTube প্যানেলের মতোই: হেডার ধরে টেনে সরানো যায়, বাইরে ক্লিক বা Esc
    // চাপলে বন্ধ হয়। ছবি শনাক্ত হলে Facebook SDK দিয়ে সঠিক উচ্চতাও মেপে নেয়
    // (নিচে measuredHeight) — তাই এমবেডের নিচে বাড়তি ফাঁকা জায়গা থাকে না।
    // ============================================================
    window.__fbPhotoPopup = (function () {
        var panel = null, headEl = null, closeBtn = null, urlIn = null, sizeSel = null,
            heightIn = null, showChk = null, embedBtn = null, hintEl = null, prevBox = null, prevFrame = null;
        var curEditor = null, moved = false, heightTouched = false, showTouched = false, prevTimer = 0;

        function setHint(msg) { if (hintEl) hintEl.textContent = msg; }

        function defaultHint() {
            return 'Facebook ছবির লিংক বা এমবেড কোড পেস্ট করুন — ছবি শনাক্ত হলে Facebook-এর নিজস্ব রেন্ডার থেকে সঠিক উচ্চতা অটো-মাপা হবে (নিচে ফাঁকা জায়গা থাকবে না) এবং লাইভ প্রিভিউ দেখাবে।';
        }

        // এমবেড কোড থেকে iframe-এর উচ্চতা বের করে (পেলে সেটাই শুরুর উচ্চতা হয়)
        function pickHeight(text) {
            var m = String(text || '').match(/height=["']?([0-9]{2,4})/i);
            return m ? parseInt(m[1], 10) : 0;
        }

        // m./web./mbasic. মোবাইল লিংক → www. (permalink সব জায়গায় একইভাবে খোলে)
        function canon(u) {
            return String(u).replace(/^(https?:\/\/)(?:m|web|mbasic)\./i, '$1www.');
        }

        // ---- ইনপুট (লিংক বা এমবেড কোড) থেকে ছবির তথ্য বের করে ----
        // ফলাফল: {mode:'photo', href, fbid, height} = শুধু-ছবি ভিউ,
        //        {mode:'post',  href,       height} = পুরো পোস্ট-কার্ড ভিউ।
        // href = ছবি/পোস্টের পাবলিক permalink — এমবেড সবসময় এই permalink-টা
        // Facebook-এর বর্তমান অফিসিয়াল post.php প্লাগইন দিয়ে বসে (নিচে buildSrc)।
        function parsePhoto(text) {
            text = String(text || '').trim();
            if (!text) return null;
            var m;
            // ১) photo.php-এর পুরনো এমবেড কোড (HTML) → fbid+set থেকে ছবির
            //    canonical permalink বানিয়ে নিই (photo.php plugin endpoint এখন
            //    iframe-এ "refused to connect" দেখায়, তাই সেটা আর ব্যবহার হয় না)
            if (text.indexOf('<') !== -1) {
                m = text.match(/(?:facebook\.com|fb\.me)\/[^"'\s<>]*?photo\.php\?([^"'\s<>]+)/i);
                if (m) {
                    var fbid = (m[1].match(/(?:^|[?&])fbid=([0-9]+)/i) || [])[1];
                    var set = (m[1].match(/(?:^|[?&])set=([a-zA-Z0-9_.-]+)/i) || [])[1];
                    if (fbid) {
                        return { mode: 'photo', fbid: fbid, height: pickHeight(text),
                                 href: 'https://www.facebook.com/photo.php?fbid=' + fbid + (set ? '&set=' + set : '') };
                    }
                }
            }
            // ২) পুরো-পোস্ট এমবেড কোড: post.php?href=... → ভেতরের আসল লিংকটাই href
            m = text.match(/post\.php\?[^"'\s<>]*?href=((?:https?%3[aA]%2[fF]%2[fF]|https?:\/\/)[^"'\s&<>]+)/i);
            if (m) {
                var href = m[1];
                try { href = decodeURIComponent(m[1]); } catch (e) {}
                return { mode: 'post', href: canon(href), height: pickHeight(text) };
            }
            // ৩) XFBML এমবেড: <div class="fb-post" data-href="..."> → পোস্ট-কার্ড
            m = text.match(/data-href=["']([^"']+)["']/i);
            if (m) return { mode: 'post', href: canon(m[1].replace(/&amp;/g, '&')), height: pickHeight(text) };
            // ৪) অন্য কোনো এমবেড কোড হলে তার href/src-এর Facebook-লিংকটা ধরি
            if (text.indexOf('<') !== -1) {
                m = text.match(/(?:href|src)=["']([^"']*(?:facebook\.com|fb\.me|fb\.watch)[^"']*)["']/i);
                if (!m) return null;
                text = m[1].replace(/&amp;/g, '&');
            }
            // এখন হাতে Facebook-এর লিংক — ছবির লিংক কি না দেখি
            var url = canon(text);
            if (url.indexOf('//') === 0) url = 'https:' + url;
            if (!/(?:facebook\.com|fb\.me|fb\.watch)\//i.test(url)) return null;
            var fbid2 = (url.match(/[?&]fbid=([0-9]+)/i) || [])[1];
            var set2 = (url.match(/[?&]set=([a-zA-Z0-9_.-]+)/i) || [])[1];
            if (!fbid2) { // প্রোফাইল-পাথ লিংক: .../photos/a.SET/FBID/ বা .../photos/pcb.N/FBID/
                var pm = url.match(/\/photos\/((?:pcb|gm|t|a)\.[0-9.]+)\/([0-9]+)/i);
                if (pm) { fbid2 = pm[2]; set2 = set2 || pm[1]; }
            }
            // ছবির লিংক পেলে permalink হিসেবে ইউজারের দেওয়া লিংকটাই ব্যবহার করি
            if (fbid2) return { mode: 'photo', fbid: fbid2, href: url, height: 0 };
            // fbid নেই এমন পাবলিক লিংক (share/p/, /posts/, story.php, permalink)
            if (/\/share\/p?\/|\/posts\/|story\.php|permalink\.php|fb\.me\/|\/photo\//i.test(url)) {
                return { mode: 'post', href: url, height: 0 };
            }
            return null;
        }

        // ---- এমবেড iframe-এর src বানায় ----
        // সবসময় Facebook-এর বর্তমান অফিসিয়াল "Embedded Posts" প্লাগইন
        // (post.php?href=...) দিয়ে — এটাই Facebook এখন ছবির এমবেড কোডে দেয়।
        // পুরনো photo.php?fbid=... endpoint-টা বন্ধ (404 + X-Frame-Options:
        // DENY) — iframe-এ "www.facebook.com refused to connect" দেখাত, তাই
        // বাদ। show_text=false দিলে একই প্লাগইন শুধু ছবিও দেখায় (Facebook-এর
        // ডক: "Applied to photo post")।
        function buildSrc(info, w, showText) {
            return 'https://www.facebook.com/plugins/post.php?href=' + encodeURIComponent(info.href) +
                '&show_text=' + (showText ? 'true' : 'false') + '&width=' + Math.min(w, 750);
        }

        // ড্রপডাউনের সাইজ → iframe-এর প্রস্থ (post প্লাগইনের সর্বোচ্চ 750)
        function targetWidth(size) {
            if (size === '480' || size === '640' || size === '750') return parseInt(size, 10);
            return size === 'full' ? 750 : 560;
        }

        // ---- বেছে নেওয়া সাইজ/উচ্চতা অনুযায়ী এমবেডের HTML বানায় ----
        // iframe-এর style-এ সবসময় max-width থাকে — নইলে নিচের পুরনো FB-রিপেয়ার
        // কোড (__igRepairDoc) max-width না পেলে এমবেডটাকে 560px-এ ঠেলে দিত।
        function buildHtml(info, size, h, showText) {
            h = parseInt(h, 10); if (!h || h < 100) h = 620; if (h > 4000) h = 4000;
            var w = targetWidth(size);
            var frame = '<iframe src="' + buildSrc(info, w, showText) + '" style="border:none;overflow:hidden;width:100%;max-width:' +
                (size === 'full' ? '100%' : w + 'px') + ';height:' + h + 'px;display:block;margin:auto;" scrolling="no" frameborder="0" allowfullscreen></iframe>';
            // ★ v4 gap-fix: wrapper-এ কোনো margin থাকে না আর পরে ফাঁকা লাইন
            // (<p>&nbsp;</p>) বসে না — ছবি ওপরে-নিচের লেখার ঠিক পাশে বসে।
            if (size === 'full') {
                return '<div data-fb-photo="1" style="position: relative; max-width: 100%; margin: 0;">' + frame + '</div>';
            }
            return '<div data-fb-photo="1" style="max-width: ' + w + 'px; margin: 0 auto;">' + frame + '</div>';
        }

        // ================= সঠিক উচ্চতা মাপা (v3 gap-fix) =================
        // প্লাগইনের ভেতরের কনটেন্টের উচ্চতা = ছবির আসল aspect + ~105px
        // হেডার/ফুটার — ছবি বদলালে উচ্চতাও বদলায়, তাই আন্দাজে দিলে নিচে
        // ফাঁকা জায়গা বা কাটা পড়া লাগত। Facebook SDK একটা লুকানো fb-post
        // রেন্ডার করলে প্লাগইন নিজেই "type=resize&width=W&height=H" মেসেজ
        // পাঠিয়ে সঠিক উচ্চতা জানিয়ে দেয় — সেটাই ব্যবহার করি। মাপা কাজ
        // শুধু এই অ্যাডমিন প্যানেলে হয়; এমবেড করা HTML-এ কোনো স্ক্রিপ্ট যায় না।

        // Facebook SDK একবার লোড হয় (fbAsyncInit ধরি না — পেজের সেটআপের সাথে
        // কোনো সংঘর্ষ না করে শুধু poll করি, ৮ সেকেন্ডে ব্যর্থ হলে ছেড়ে দিই)
        var sdkState = 0, sdkCbs = []; // 0=শুরু হয়নি, 1=লোড হচ্ছে, 2=রেডি, 9=ব্যর্থ
        function ensureSdk(cb) {
            if (sdkState === 2) return cb(true);
            if (sdkState === 9) return cb(false);
            sdkCbs.push(cb);
            if (sdkState !== 0) return;
            sdkState = 1;
            var done = function (ok) {
                sdkState = ok ? 2 : 9;
                var list = sdkCbs.slice(); sdkCbs.length = 0;
                list.forEach(function (f) { f(ok); });
            };
            if (!document.getElementById('fb-root')) {
                var r = document.createElement('div');
                r.id = 'fb-root';
                document.body.appendChild(r);
            }
            var s = document.createElement('script');
            s.src = 'https://connect.facebook.net/en_US/sdk.js#xfbml=1&version=v21.0';
            s.async = true;
            document.body.appendChild(s);
            var t0 = Date.now();
            (function poll() {
                if (window.FB && window.FB.XFBML && typeof window.FB.XFBML.parse === 'function') return done(true);
                if (Date.now() - t0 > 8000) return done(false);
                setTimeout(poll, 150);
            })();
        }

        // মাপা উচ্চতার ক্যাশ (লিংক+প্রস্থ+show_text অনুযায়ী) + চলমান probe-এর তালিকা
        var heightCache = {}, pendingProbes = {};
        function measureKey(href, w, showText) { return href + '|' + w + '|' + (showText ? 1 : 0); }

        function measuredHeight(href, w, showText, cb) {
            var k = measureKey(href, w, showText);
            if (heightCache[k] !== undefined) return cb(heightCache[k]);
            if (pendingProbes[k]) { pendingProbes[k].push(cb); return; }
            pendingProbes[k] = [cb];
            ensureSdk(function (ok) {
                if (!ok) return finishProbe(k, null);
                // অফ-স্ক্রিন probe: fb-post রেন্ডার → plugin-এর resize মেসেজ শুনি
                var host = document.createElement('div');
                host.style.cssText = 'position:fixed;left:-9999px;top:0;width:' + w + 'px;pointer-events:none;';
                var d = document.createElement('div');
                d.className = 'fb-post';
                d.setAttribute('data-href', href);
                d.setAttribute('data-width', w);
                d.setAttribute('data-show-text', showText ? 'true' : 'false');
                host.appendChild(d);
                document.body.appendChild(host);
                var done = false;
                function finish(h) {
                    if (done) return;
                    done = true;
                    window.removeEventListener('message', onMsg);
                    clearTimeout(timer);
                    if (host.parentNode) host.parentNode.removeChild(host);
                    if (h) heightCache[k] = h;
                    finishProbe(k, h);
                }
                function onMsg(e) {
                    if (e.origin !== 'https://www.facebook.com' || typeof e.data !== 'string') return;
                    if (e.data.indexOf('type=resize') !== 0) return;
                    var mw = (e.data.match(/(?:^|&)width=([0-9]+)/) || [])[1];
                    var mh = (e.data.match(/(?:^|&)height=([0-9]+)/) || [])[1];
                    if (mh && (!mw || parseInt(mw, 10) === w)) finish(parseInt(mh, 10));
                }
                var timer = setTimeout(function () { finish(null); }, 9000);
                window.addEventListener('message', onMsg);
                try { window.FB.XFBML.parse(host); } catch (e) { finish(null); }
            });
        }
        function finishProbe(k, h) {
            var list = pendingProbes[k] || [];
            delete pendingProbes[k];
            list.forEach(function (f) { try { f(h); } catch (e) {} });
        }

        // মাপা উচ্চতা পেলে: ইউজার নিজে উচ্চতা বদলাননি তো হালনাগাদ করে দিই
        function applyMeasuredHeight(h, info, w, showText) {
            if (heightTouched || !heightIn) return;
            heightIn.value = h;
            if (prevFrame) { // প্রিভিউ-ও মোটামুটি সেই অনুপাতে লম্বা করি
                var ph = showText ? Math.round(h * 350 / w) : Math.round((h - 105) * 350 / w + 105);
                prevFrame.style.height = Math.max(150, ph) + 'px';
            }
            setHint((info.mode === 'photo' ? 'Facebook ছবি পাওয়া গেছে (fbid: ' + info.fbid + ')' : 'Facebook পোস্ট-লিংক পাওয়া গেছে') +
                ' — সঠিক উচ্চতা মেপে নেওয়া হয়েছে: ' + h + 'px ✓ ফাঁকা জায়গা ছাড়াই বসবে। "Embed Photo" চাপুন।');
        }

        var measureTimer = 0;
        function scheduleMeasure(info, w, showText) {
            clearTimeout(measureTimer);
            measureTimer = setTimeout(function () {
                measuredHeight(info.href, w, showText, function (h) {
                    if (!h) return;
                    var cur = parsePhoto(urlIn.value);
                    if (cur && cur.href === info.href) applyMeasuredHeight(h, info, w, showText);
                });
            }, 450);
        }

        // ---- লিংক লেখার সাথে সাথেই চেক: ছবি পেলে আসল এমবেডটাই ছোট করে দেখায় ----
        // (400ms debounce — টাইপ করার সময় প্রতিটা অক্ষরে আবার লোড হয় না)
        function liveCheck() {
            if (!urlIn || !hintEl) return;
            clearTimeout(prevTimer);
            var info = parsePhoto(urlIn.value);
            if (info) {
                // পোস্ট-কার্ড লিংকে টিক-বক্স অটো-টিক হয় (ইউজার হাত দিলে আর ছুঁই না)
                if (!showTouched && showChk) showChk.checked = (info.mode === 'post');
                var showText = !!(showChk && showChk.checked);
                var w = targetWidth(sizeSel.value);
                if (prevBox && prevFrame) {
                    prevTimer = setTimeout(function () {
                        prevFrame.src = buildSrc(info, 350, showText);
                        prevFrame.style.height = '300px';
                        prevBox.style.display = 'block';
                    }, 400);
                }
                // SDK ব্লক থাকলে ফল্যাক: ~3:2 ছবির আন্দাজ + 105px হেডার/ফুটার
                if (!heightTouched && heightIn) heightIn.value = info.height || (showText ? 700 : Math.round(0.62 * w + 105));
                setHint(info.mode === 'photo'
                    ? 'Facebook ছবি পাওয়া গেছে (fbid: ' + info.fbid + ') — সঠিক উচ্চতা মাপা হচ্ছে…'
                    : 'Facebook পোস্ট-লিংক পাওয়া গেছে — সঠিক উচ্চতা মাপা হচ্ছে…');
                scheduleMeasure(info, w, showText);
            } else {
                if (prevBox) prevBox.style.display = 'none';
                setHint(urlIn.value.trim() ? 'লিংকটা বোঝা যায়নি — Facebook ছবির পুরো লিংক বা এমবেড কোড দিন (ভিডিও হলে ভিডিও বাটন ব্যবহার করুন)।' : defaultHint());
            }
        }

        function doEmbed() {
            if (!curEditor) { hide(); return; }
            var info = parsePhoto(urlIn.value);
            if (!info) {
                setHint('লিংকটা বোঝা যায়নি — Facebook ছবির পুরো লিংক অথবা এমবেড কোড দিন।');
                try { urlIn.focus(); } catch (e) {}
                return;
            }
            var showText = !!(showChk && showChk.checked);
            var w = targetWidth(sizeSel.value);
            var k = measureKey(info.href, w, showText);
            var hUse = heightTouched ? heightIn.value : (heightCache[k] !== undefined ? heightCache[k] : heightIn.value);
            var html = buildHtml(info, sizeSel.value, hUse, showText);
            try { curEditor.focus(); } catch (e) {} // focus না দিলে কার্সরের জায়গায় বসত না
            curEditor.insertHtml(html);
            urlIn.value = '';
            hide();
            // এখনো মাপা হয়নি? মেপে নিয়ে বসানো এমবেডটার iframe-এই ঠিক করে দিই —
            // তার মানে দ্রুত ক্লিক করলেও ফাঁকা জায়গা থাকবে না
            if (!heightTouched && heightCache[k] === undefined) {
                var placed = null;
                try {
                    var nodes = curEditor.document.$.querySelectorAll('[data-fb-photo]');
                    placed = nodes[nodes.length - 1] || null;
                } catch (e) {}
                if (placed) {
                    measuredHeight(info.href, w, showText, function (mh) {
                        if (!mh) return;
                        try {
                            var fr = placed.querySelector('iframe');
                            if (fr) { fr.setAttribute('height', mh); fr.style.height = mh + 'px'; }
                        } catch (e) {}
                    });
                }
            }
        }

        function buildPanel() {
            panel = document.createElement('div');
            panel.id = 'fbPhotoPopup';
            panel.style.cssText = 'position:fixed;z-index:99999;display:none;flex-direction:column;background:#fff;border:2px solid #1877f2;border-radius:10px;box-shadow:0 10px 32px rgba(0,0,0,.30);width:min(94vw,520px);overflow:hidden;';

            // হেডার (Facebook-নীল) — ধরে টেনে সরানো যায়
            headEl = document.createElement('div');
            headEl.style.cssText = 'display:flex;align-items:center;gap:8px;padding:7px 10px;background:#1877f2;color:#fff;cursor:move;user-select:none;touch-action:none;';
            headEl.innerHTML = '<span style="display:inline-block;width:16px;height:16px;background:#fff;color:#1877f2;border-radius:50%;font-family:Georgia,serif;font-style:italic;font-weight:700;font-size:12px;text-align:center;line-height:16px;flex:none;">f</span>' +
                '<span style="font-size:13px;font-weight:700;flex:1;white-space:nowrap">Insert Facebook Photo</span>' +
                '<i class="fas fa-grip" style="opacity:.65"></i>';
            closeBtn = document.createElement('button');
            closeBtn.type = 'button';
            closeBtn.title = 'বন্ধ করুন';
            closeBtn.innerHTML = '<i class="fas fa-xmark"></i>';
            closeBtn.style.cssText = 'border:0;background:rgba(255,255,255,.20);color:#fff;width:24px;height:24px;border-radius:6px;cursor:pointer;font-size:13px;line-height:1;';
            closeBtn.addEventListener('click', function (e) { e.stopPropagation(); hide(); });
            headEl.appendChild(closeBtn);
            panel.appendChild(headEl);

            var body = document.createElement('div');
            body.style.cssText = 'padding:10px 12px;';

            // লিংক ইনপুট + সাইজ ড্রপডাউন + উচ্চতা + Embed Photo বাটন
            var row = document.createElement('div');
            row.style.cssText = 'display:flex;flex-wrap:wrap;gap:6px;align-items:center;';

            urlIn = document.createElement('input');
            urlIn.type = 'text';
            urlIn.placeholder = 'Facebook ছবির লিংক বা embed code দিন';
            urlIn.style.cssText = 'flex:1;min-width:180px;padding:7px 10px;border:1px solid #ccc;background:#fff;color:#222;border-radius:6px;font-size:13px;outline:none;';
            urlIn.addEventListener('input', liveCheck);
            urlIn.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); doEmbed(); } });
            row.appendChild(urlIn);

            sizeSel = document.createElement('select');
            sizeSel.title = 'ছবির সাইজ (প্রস্থ)';
            sizeSel.style.cssText = 'padding:7px 6px;border:1px solid #ccc;background:#fff;color:#222;border-radius:6px;font-size:12px;cursor:pointer;';
            [['auto','অটো (560px)'],['full','ফুল-প্রস্থ (100%)'],['480','ছোট (480px)'],['640','মাঝারি (640px)'],['750','বড় (750px)']].forEach(function (o) {
                var op = document.createElement('option');
                op.value = o[0];
                op.textContent = o[1];
                sizeSel.appendChild(op);
            });
            sizeSel.addEventListener('change', liveCheck); // সাইজ বদলালে নতুন প্রস্থে মাপি
            row.appendChild(sizeSel);

            heightIn = document.createElement('input');
            heightIn.type = 'number';
            heightIn.min = '100';
            heightIn.max = '4000';
            heightIn.value = '620';
            heightIn.title = 'এমবেডের উচ্চতা (px) — সাধারণত অটো-মাপা হয়; নিজে বদলালে সেটাই চলবে';
            heightIn.style.cssText = 'width:64px;padding:7px 6px;border:1px solid #ccc;background:#fff;color:#222;border-radius:6px;font-size:12px;';
            heightIn.addEventListener('input', function () { heightTouched = true; });
            row.appendChild(heightIn);

            embedBtn = document.createElement('button');
            embedBtn.type = 'button';
            embedBtn.textContent = 'Embed Photo';
            embedBtn.style.cssText = 'background:#1877f2;color:#fff;border:0;border-radius:6px;padding:7px 14px;font-weight:700;font-size:13px;cursor:pointer;white-space:nowrap;';
            embedBtn.addEventListener('click', doEmbed);
            row.appendChild(embedBtn);

            body.appendChild(row);

            // "ক্যাপশনসহ পুরো পোস্ট" টিক-বক্স (post.php-র show_text)
            var showRow = document.createElement('div');
            showRow.style.cssText = 'margin-top:6px;display:flex;align-items:center;gap:6px;';
            showChk = document.createElement('input');
            showChk.type = 'checkbox';
            showChk.id = 'fbPhotoShowText';
            showChk.style.cssText = 'accent-color:#1877f2;cursor:pointer;width:auto;margin:0;';
            var showLbl = document.createElement('label');
            showLbl.htmlFor = 'fbPhotoShowText';
            showLbl.textContent = 'ক্যাপশনসহ পুরো পোস্ট-কার্ড (না দিলে শুধু ছবি)';
            showLbl.style.cssText = 'font-size:12px;color:#333;cursor:pointer;user-select:none;';
            showChk.addEventListener('change', function () { showTouched = true; liveCheck(); });
            showRow.appendChild(showChk);
            showRow.appendChild(showLbl);
            body.appendChild(showRow);

            // লাইভ প্রিভিউ — আসল এমবেডটাই ছোট করে দেখায় (যেমনটা সাইটে বসবে)
            prevBox = document.createElement('div');
            prevBox.style.cssText = 'display:none;margin-top:8px;';
            prevFrame = document.createElement('iframe');
            prevFrame.setAttribute('style', 'width:100%;max-width:350px;height:300px;border:1px solid #eee;border-radius:6px;display:block;margin:0 auto;background:#fff;');
            prevFrame.setAttribute('scrolling', 'no');
            prevFrame.setAttribute('frameborder', '0');
            prevFrame.setAttribute('allowfullscreen', '');
            prevBox.appendChild(prevFrame);
            body.appendChild(prevBox);

            panel.appendChild(body);

            hintEl = document.createElement('div');
            hintEl.style.cssText = 'padding:0 12px 9px;font-size:11px;color:#666;line-height:1.5;';
            panel.appendChild(hintEl);

            document.body.appendChild(panel);
            makeDraggable();
            setHint(defaultHint());
        }

        function position() {
            if (!panel || panel.style.display === 'none') return;
            var pw = panel.offsetWidth, ph = panel.offsetHeight;
            if (moved) { // টেনে সরানো হয়ে থাকলে জায়গাটাই রাখি, শুধু স্ক্রিনের ভেতরে রাখি
                var L = parseInt(panel.style.left, 10) || 0, T = parseInt(panel.style.top, 10) || 0;
                panel.style.left = Math.max(6, Math.min(L, window.innerWidth - pw - 6)) + 'px';
                panel.style.top = Math.max(6, Math.min(T, window.innerHeight - ph - 6)) + 'px';
                return;
            }
            // প্যানেল এডিটরের উপরেই বসে (টুলবারের নিচে, মাঝ বরাবর)
            var er = null;
            try { if (curEditor && curEditor.container && curEditor.container.$) er = curEditor.container.$.getBoundingClientRect(); } catch (e) {}
            var left, top;
            if (er && er.height > 0) {
                left = er.left + Math.max(10, (er.width - pw) / 2);
                top = er.top + 84; // টুলবার (২ সারি) পেরিয়ে এডিটিং এরিয়ার উপরে
            } else {
                left = (window.innerWidth - pw) / 2;
                top = Math.max(10, window.innerHeight * 0.15);
            }
            left = Math.max(6, Math.min(left, window.innerWidth - pw - 6));
            top = Math.max(6, Math.min(top, window.innerHeight - ph - 6));
            panel.style.left = Math.round(left) + 'px';
            panel.style.top = Math.round(top) + 'px';
        }

        // এডিটরের iframe-এর ভেতরে ফোকাস থাকলেও Esc কাজ করবে — iframe-এর key event
        // মূল document-এ পৌঁছায় না, তাই ভেতরের document-এও আলাদা listener দরকার
        function bindDoc(doc) {
            if (!doc || !doc.addEventListener || doc.__fbEscBound) return;
            doc.__fbEscBound = 1;
            doc.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') hide();
            }, true);
        }

        function show(editor) {
            if (!panel) buildPanel();
            curEditor = editor || (typeof CKEDITOR !== 'undefined' && CKEDITOR.instances && CKEDITOR.instances.editor1) || null;
            try { if (curEditor && curEditor.document && curEditor.document.$) bindDoc(curEditor.document.$); } catch (e) {}
            heightTouched = false;
            showTouched = false;
            if (showChk) showChk.checked = false;
            if (heightIn) heightIn.value = '620';
            panel.style.display = 'flex';
            position();
            liveCheck(); // ইনপুটে আগের লিংক থাকলে তার প্রিভিউ/হিন্ট ফিরিয়ে আনে
            try { urlIn.focus(); urlIn.select(); } catch (e) {}
        }

        function hide() {
            if (panel) panel.style.display = 'none';
        }

        // হেডার ধরে টেনে সরানো যায় (মাউস + টাচ)
        function makeDraggable() {
            var dragging = false, sx = 0, sy = 0, ox = 0, oy = 0;
            function start(x, y) {
                dragging = true; sx = x; sy = y;
                var pr = panel.getBoundingClientRect();
                ox = pr.left; oy = pr.top;
            }
            function move(x, y) {
                if (!dragging) return;
                moved = true;
                panel.style.left = (ox + x - sx) + 'px';
                panel.style.top = (oy + y - sy) + 'px';
            }
            headEl.addEventListener('mousedown', function (e) {
                if (closeBtn.contains(e.target)) return;
                start(e.clientX, e.clientY);
                e.preventDefault();
            });
            document.addEventListener('mousemove', function (e) { move(e.clientX, e.clientY); });
            document.addEventListener('mouseup', function () { dragging = false; });
            headEl.addEventListener('touchstart', function (e) {
                var t = e.touches[0];
                start(t.clientX, t.clientY);
            }, { passive: true });
            document.addEventListener('touchmove', function (e) {
                if (!dragging) return;
                var t = e.touches[0];
                move(t.clientX, t.clientY);
            }, { passive: true });
            document.addEventListener('touchend', function () { dragging = false; });
        }

        // প্যানেলের বাইরে ক্লিক বা Esc চাপলে বন্ধ হবে
        document.addEventListener('mousedown', function (e) {
            if (!panel || panel.style.display === 'none') return;
            if (panel.contains(e.target)) return;
            hide();
        }, true);
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && panel && panel.style.display !== 'none') hide();
        }, true);
        window.addEventListener('resize', position);

        return { show: show, hide: hide };
    })();


    // ============================================================
    // ★ QUICK CONVERT PLUGIN (v14) — "এক ক্লিকে ভাষা বদল" বাটন (সবুজ)।
    // লেখা সিলেক্ট করে চাপলেই প্যানেল ছাড়া এডিটরে সরাসরি বদলে যায় —
    // কোন দিকে বদলাবে লেখাটা দেখে নিজেই ঠিক করে (বিস্তারিত নিচের
    // __langQuick মডিউলের কমেন্টে)।
    // ============================================================
    CKEDITOR.plugins.add('langquick', {
        init: function (editor) {
            editor.addCommand('langQuickConvert', {
                exec: function (ed) { if (window.__langQuick) window.__langQuick(ed); }
            });
            editor.ui.addButton('LangQuick', {
                label: 'এক ক্লিকে ভাষা বদল — সিলেক্ট করা লেখা সরাসরি এডিটরে বদলে যায় (বাংলিশ→বাংলা / ইংরেজি↔বাংলা অনুবাদ)',
                command: 'langQuickConvert'
            });
        }
    });

    // বাটনের আইকন — কোনো ছবি ফাইল ছাড়াই CSS দিয়ে আঁকা সবুজ চৌকো, ভেতরে সাদা
    // "A↔অ" (ভাষা বোঝাতে — বাটনের আইকন)
    (function () {
        if (document.getElementById('__ckLangQuickIconStyle')) return;
        var st = document.createElement('style');
        st.id = '__ckLangQuickIconStyle';
        st.textContent =
            '.cke_button__langquick .cke_button_icon{background-image:none !important;background-color:#0d9488 !important;border-radius:4px;position:relative;}' +
            '.cke_button__langquick .cke_button_icon::after{content:"A↔অ";position:absolute;left:50%;top:50%;-webkit-transform:translate(-50%,-50%);transform:translate(-50%,-50%);color:#fff;font-size:7px;font-weight:700;line-height:1;white-space:nowrap;}';
        (document.head || document.getElementsByTagName('head')[0]).appendChild(st);
    })();

    // ★ ভাষা-ইঞ্জিন এখন আলাদা ফাইলে (নতুন): বাংলিশ→বাংলা অভিধান + হরফ-নিয়ম,
    // বাংলা→বাংলিশ, অনুবাদ আর কুইক-কনভার্টের পুরো কোড lang_convert.js ফাইলে
    // গেছে — ওপরে <script src="lang_convert.js"> লাইনটা ওটা লোড করে।
    // নতুন শব্দ/নাম যোগ করতে হলে lang_convert.js ফাইলটা বদলান, এই ফাইল নয়।

    // ============================================================
    // ★ VIDEO TOOLS — এমবেড করা ভিডিও সিলেক্ট করে ছোট/বড় করুন (নতুন)
    // এডিটরে বসানো YouTube ভিডিওতে ক্লিক করলেই ভিডিওর পাশে এই ভাসমান
    // প্যানেলটি খোলে — Picture Tools-এর মতোই। এখানে আছে:
    //   • ভিডিওর তালিকা (dropdown) — কোন ভিডিওটা সাইজ করবেন বেছে নেওয়া যায়
    //   • ছোট (480px) / মাঝারি (640px) / বড় (800px) / পূর্ণ প্রস্থ (100%) বাটন
    //   • Zoom Out / Zoom In (এক ক্লিকে ১০% করে ছোট/বড়)
    //   • রিসেট — ভিডিওটা যে সাইজে বসানো হয়েছিল সেই আসল সাইজে ফেরায়
    //
    // কীভাবে সিলেকশন ধরা হয়: iframe-এর ওপর ক্লিক করলে এডিটরের document-এ
    // mousedown + focusin ইভেন্ট iframe-টার ওপরই আসে (cross-origin হলেও),
    // সেখান থেকে উপরে উঠে padding-bottom:56.25% ওয়ালা wrapper div-টা খুঁজে
    // নেওয়া হয়। পুরনো সব ভিডিও (পুরনো বার/আগের আর্টিকেলের) — সবই চলবে।
    //
    // সাইজ বদলানোর নিয়ম: ভিডিও সবসময় 16:9 অনুপাতে থাকে। নির্দিষ্ট px সাইজে
    // ভিডিওটা দুই স্তরের wrapper-এ থাকে (বাইরের div-এ max-width, ভেতরের
    // div-এ padding-bottom:56.25% — এটাই "Insert YouTube Video" প্যানেলের
    // এক্স্যাকলি একই markup), ফুল-প্রস্থে এক স্তরে। বাটন চাপলে এই দুইয়ের
    // মধ্যে রূপান্তর হয় — তাই frontend-এ কিছুই বদলাতে হয় না।
    // ============================================================
    window.__vtPopup = (function () {
        var panel = null, headEl = null, closeBtn = null, hintEl = null, vidSel = null;
        var curVideo = null, curDoc = null, lastListSig = null;

        function setHint(msg) { if (hintEl) hintEl.textContent = msg; }

        function defaultHint() {
            return 'ভিডিওতে ক্লিক করুন, অথবা উপরের তালিকা থেকে ভিডিও সিলেক্ট করে সাইজ বাটনে ক্লিক করুন। ভিডিও সবসময় 16:9 অনুপাতে থাকবে।';
        }

        // ---- চেনার হেল্পার: YouTube iframe / ভিডিও wrapper / সাইজ-বাহক ----
        function isYtFrame(f) {
            if (!f || f.tagName !== 'IFRAME') return false;
            return /youtube(-nocookie)?\.com\/embed|youtu\.be/.test(String(f.getAttribute('src') || ''));
        }

        function isVideoWrapper(el) {
            if (!el || el.tagName !== 'DIV') return false;
            if (String(el.getAttribute('style') || '').indexOf('padding-bottom') === -1) return false;
            var f = el.querySelector('iframe');
            return f ? isYtFrame(f) : false;
        }

        // এডিটরের সব এমবেড করা ভিডিওর wrapper-div তালিকা
        function listVideos(doc) {
            var out = [];
            if (!doc || !doc.querySelectorAll) return out;
            var fs = doc.querySelectorAll('iframe');
            for (var i = 0; i < fs.length; i++) {
                if (!isYtFrame(fs[i])) continue;
                var w = fs[i].parentNode;
                while (w && w !== doc.body && w !== doc.documentElement) {
                    if (isVideoWrapper(w)) break;
                    w = w.parentNode;
                }
                if (w && isVideoWrapper(w) && out.indexOf(w) === -1) out.push(w);
            }
            return out;
        }

        // বাইরের সাইজ-বাহক div (max-width যেটার ওপর থাকে) — ফুল-প্রস্থ ভিডিওতে নেই।
        // ব্যবহারকারীর নিজের কোনো div (যেটায় ভিডিও ছাড়াও আরো কিছু থাকতে পারে) ভুল
        // করে বাহক ভেবে সাইজ বদলাতে না হয়, তাই শুধু সেই div-কেই বাহক ধরা হয় যেটার
        // একমাত্র child এই ভিডিওটাই।
        function carrierOf(inner, doc) {
            var p = inner.parentNode;
            if (p && p.tagName === 'DIV' && p !== doc.body) {
                var st = String(p.getAttribute('style') || '');
                if (st.indexOf('max-width') !== -1) {
                    var kids = p.children;
                    if (kids.length === 1 && kids[0] === inner) return p;
                }
            }
            return null;
        }

        // বাহক না থাকলে (ফুল-প্রস্থ ভিডিও) বানিয়ে দেয় — ভেতরের ভিডিওটা ঢুকিয়ে
        function ensureCarrier(inner, doc) {
            var c = carrierOf(inner, doc);
            if (c) return c;
            c = doc.createElement('div');
            c.setAttribute('style', 'max-width: 560px; margin: 15px auto;');
            inner.parentNode.insertBefore(c, inner);
            c.appendChild(inner);
            return c;
        }

        // ---- ক্লিক-ক্যাচার ওভারলে ----
        // ভিডিওর iframe-এর ওপর স্বচ্ছ div — এডিটরে ভিডিওতে ক্লিক করলে সেটা এই
        // div-এ লাগে (ক্লিক iframe-এর ভেতরে ঢুকে যায় না), ফলে doc-level mousedown
        // listener-ই ভিডিওটা ধরে প্যানেল খুলে দিতে পারে। CKEditor widget-এর
        // mask-এর এক্স্যাকলি একই কৌশল। এই div শুধুই এডিটরের ভেতরে — সেভ/সোর্স
        // ভিউতে কখনো যায় না (getData wrapper আর submit-এর আগে খুলে ফেলা হয়)।
        function ensureOverlays(doc) {
            if (!doc || !doc.querySelectorAll || !doc.createElement) return;
            listVideos(doc).forEach(function (w) {
                if (w.querySelector('.__vt-catch')) return;
                var ov = doc.createElement('div');
                ov.className = '__vt-catch';
                ov.setAttribute('style', 'position: absolute; top: 0; left: 0; width: 100%; height: 100%; z-index: 10; cursor: pointer; background: transparent;');
                w.appendChild(ov);
            });
        }
        function stripOverlays(doc) {
            if (!doc || !doc.querySelectorAll) return;
            var ovs = doc.querySelectorAll('.__vt-catch');
            for (var i = 0; i < ovs.length; i++) {
                if (ovs[i].parentNode) ovs[i].parentNode.removeChild(ovs[i]);
            }
        }

        // ---- আসল কাজ: সাইজ প্রয়োগ ----
        // size: '480' | '640' | '800' = px প্রস্থ; 'full' = পূর্ণ প্রস্থ (বাহক খুলে দেয়)
        function applySize(inner, size) {
            var doc = inner.ownerDocument;
            if (size === 'full') {
                var c = carrierOf(inner, doc);
                if (c) { // বাহক সরিয়ে ভিডিওটা সরাসরি বসিয়ে দিই
                    c.parentNode.insertBefore(inner, c);
                    c.parentNode.removeChild(c);
                }
                inner.setAttribute('style', 'position: relative; padding-bottom: 56.25%; height: 0; overflow: hidden; max-width: 100%; margin: 15px 0;');
            } else {
                var c2 = ensureCarrier(inner, doc);
                c2.setAttribute('style', 'max-width: ' + size + 'px; margin: 15px auto;');
                inner.setAttribute('style', 'position: relative; padding-bottom: 56.25%; height: 0; overflow: hidden;');
            }
        }

        // Zoom — এখনকার প্রস্থের ১০% করে বাড়ায়/কমায় (২০০px-এর নিচে নামে না)
        function zoomVideo(inner, dir) {
            var doc = inner.ownerDocument;
            var r = inner.getBoundingClientRect();
            var cur = Math.round(r.width) || 560;
            var step = Math.max(40, Math.round(cur * 0.1));
            var nw = Math.max(200, Math.min(1600, cur + dir * step));
            var c = ensureCarrier(inner, doc);
            c.setAttribute('style', 'max-width: ' + nw + 'px; margin: 15px auto;');
            inner.setAttribute('style', 'position: relative; padding-bottom: 56.25%; height: 0; overflow: hidden;');
        }

        // ভিডিওটা প্রথমবার সিলেক্ট হলে তার "আসল সাইজ" মনে রাখে (data-yt-size) —
        // রিসেটে কাজে লাগে। নতুন বসানো ভিডিওতে "Insert YouTube Video" প্যানেলই
        // এই attribute দিয়ে দেয়; পুরনো ভিডিওতে এখানে সেটা হয়।
        function stampDefault(inner, doc) {
            if (inner.getAttribute('data-yt-size')) return;
            var c = carrierOf(inner, doc);
            if (!c) { inner.setAttribute('data-yt-size', 'full'); return; }
            var m = String(c.getAttribute('style') || '').match(/max-width:\s*([0-9]+)px/);
            var w = m ? parseInt(m[1], 10) : 560;
            inner.setAttribute('data-yt-size', (w === 480 || w === 640 || w === 800) ? String(w) : 'auto');
        }

        // রিসেট — বসানোর সময়ের আসল সাইজে ফেরায়
        function resetVideo(inner) {
            var def = String(inner.getAttribute('data-yt-size') || '');
            if (def === 'full' || def === '480' || def === '640' || def === '800') { applySize(inner, def); return def; }
            if (def === 'auto' || def === '560') { applySize(inner, '560'); return '560'; }
            var doc = inner.ownerDocument;
            if (carrierOf(inner, doc)) { applySize(inner, '560'); return '560'; }
            applySize(inner, 'full');
            return 'full';
        }

        function sizeName(k) {
            if (k === 'full') return 'পূর্ণ প্রস্থ (100%)';
            if (k === '480') return 'ছোট (480px)';
            if (k === '640') return 'মাঝারি (640px)';
            if (k === '800') return 'বড় (800px)';
            return 'অটো (560px)';
        }

        // ---- লাল সিলেকশন আউটলাইন ----
        function clearOutlines(doc) {
            listVideos(doc).forEach(function (w) {
                if (w.style.outline) { w.style.outline = ''; w.style.outlineOffset = ''; }
            });
        }

        // ---- প্যানেল ----
        function buildPanel() {
            (function () { // বাটনের hover-ইফেক্টের জন্য ছোট CSS (আলাদা ফাইল লাগে না)
                if (document.getElementById('__ckVtStyle')) return;
                var st = document.createElement('style');
                st.id = '__ckVtStyle';
                st.textContent =
                    '#videoToolsPopup button{transition:background .12s,color .12s,border-color .12s;}' +
                    '#videoToolsPopup button:hover{background:#f3f4f6;border-color:#9ca3af;}' +
                    '#videoToolsPopup button:active{transform:translateY(1px);}' +
                    '#videoToolsPopup select{cursor:pointer;}';
                (document.head || document.getElementsByTagName('head')[0]).appendChild(st);
            })();

            panel = document.createElement('div');
            panel.id = 'videoToolsPopup';
            panel.style.cssText = 'position:fixed;z-index:99999;display:none;flex-direction:column;background:#fff;border:2px solid #d01f1f;border-radius:10px;box-shadow:0 10px 32px rgba(0,0,0,.30);max-width:min(94vw,560px);overflow:hidden;';

            // হেডার (YouTube-লাল) — ধরে টেনে সরানো যায়
            headEl = document.createElement('div');
            headEl.style.cssText = 'display:flex;align-items:center;gap:8px;padding:7px 10px;background:#d01f1f;color:#fff;cursor:move;user-select:none;touch-action:none;';
            headEl.innerHTML = '<i class="fas fa-up-down-left-right" style="font-size:12px;"></i>' +
                '<span style="font-size:13px;font-weight:700;flex:1;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">এমবেড করা ভিডিও সিলেক্ট করে ছোট/বড় করুন</span>' +
                '<i class="fas fa-grip" style="opacity:.65;"></i>';
            closeBtn = document.createElement('button');
            closeBtn.type = 'button';
            closeBtn.title = 'বন্ধ করুন';
            closeBtn.innerHTML = '<i class="fas fa-xmark"></i>';
            closeBtn.style.cssText = 'border:0;background:rgba(255,255,255,.20);color:#fff;width:24px;height:24px;border-radius:6px;cursor:pointer;font-size:13px;line-height:1;flex:none;';
            closeBtn.addEventListener('click', function (e) { e.stopPropagation(); hide(); });
            headEl.appendChild(closeBtn);
            panel.appendChild(headEl);

            var body = document.createElement('div');
            body.style.cssText = 'padding:10px 12px;';

            // ভিডিওর তালিকা (dropdown) — ক্লিক ছাড়াই ভিডিও বেছে নেওয়ার নিশ্চিত পথ
            vidSel = document.createElement('select');
            vidSel.title = 'এডিটরে বসানো ভিডিওর তালিকা';
            vidSel.style.cssText = 'flex:1 1 150px;min-width:140px;max-width:100%;padding:6px 6px;border:1px solid #ccc;background:#fff;color:#222;border-radius:6px;font-size:12px;';
            vidSel.innerHTML = '<option value="">— এডিটরে কোনো ভিডিও নেই —</option>';
            vidSel.addEventListener('change', function () {
                if (!vidSel.value || !curDoc) return;
                var vids = listVideos(curDoc);
                var v = vids[parseInt(vidSel.value, 10)];
                if (v) showFor(v);
            });
            body.appendChild(vidSel);

            // সাইজ বাটন
            var row2 = document.createElement('div');
            row2.style.cssText = 'display:flex;flex-wrap:wrap;gap:6px;align-items:center;margin-top:8px;';
            var btnCss = 'background:#fff;color:#222;border:1px solid #ccc;border-radius:6px;padding:6px 10px;font-size:12px;font-weight:600;cursor:pointer;white-space:nowrap;';
            [['480', 'ছোট (480px)', 'ছোট সাইজ — 480px প্রস্থ'],
             ['640', 'মাঝারি (640px)', 'মাঝারি সাইজ — 640px প্রস্থ'],
             ['800', 'বড় (800px)', 'বড় সাইজ — 800px প্রস্থ'],
             ['full', 'পূর্ণ প্রস্থ (100%)', 'পূর্ণ প্রস্থ — 100% (ফুল-স্ক্রিন প্রশস্ত)']].forEach(function (o) {
                var b = document.createElement('button');
                b.type = 'button';
                b.textContent = o[1];
                b.title = o[2];
                b.style.cssText = btnCss;
                b.addEventListener('click', function () { doApply(function (v) { applySize(v, o[0]); return o[0]; }); });
                row2.appendChild(b);
            });

            var sep1 = document.createElement('div');
            sep1.style.cssText = 'width:1px;height:22px;background:#e5e7eb;margin:0 2px;';
            row2.appendChild(sep1);

            // Zoom বাটন (ছোট করুন / বড় করুন)
            [['-1', 'fa-magnifying-glass-minus', 'Zoom Out — ছোট করুন (১০% করে কমে)'],
             ['1', 'fa-magnifying-glass-plus', 'Zoom In — বড় করুন (১০% করে বাড়ে)']].forEach(function (o) {
                var b = document.createElement('button');
                b.type = 'button';
                b.innerHTML = '<i class="fas ' + o[1] + '"></i>';
                b.title = o[2];
                b.style.cssText = btnCss + 'padding:6px 9px;';
                b.addEventListener('click', function () { doApply(function (v) { zoomVideo(v, parseInt(o[0], 10)); return 'zoom'; }); });
                row2.appendChild(b);
            });

            var sep2 = document.createElement('div');
            sep2.style.cssText = 'width:1px;height:22px;background:#e5e7eb;margin:0 2px;';
            row2.appendChild(sep2);

            // রিসেট বাটন
            var rst = document.createElement('button');
            rst.type = 'button';
            rst.title = 'ভিডিওটা যে সাইজে বসানো হয়েছিল সেই আসল সাইজে ফেরান';
            rst.innerHTML = '<i class="fas fa-xmark"></i> রিসেট';
            rst.style.cssText = btnCss + 'background:#d01f1f;color:#fff;border-color:#d01f1f;';
            rst.addEventListener('click', function () { doApply(resetVideo); });
            row2.appendChild(rst);

            body.appendChild(row2);
            panel.appendChild(body);

            hintEl = document.createElement('div');
            hintEl.style.cssText = 'padding:0 12px 9px;font-size:11px;color:#666;line-height:1.5;';
            panel.appendChild(hintEl);

            document.body.appendChild(panel);
            makeDraggable();
            setHint(defaultHint());
        }

        // সাইজ-বাটনের কমন অংশ: সিলেকশন আছে কি না দেখে কাজটা করে, হিন্ট আপডেট করে
        function doApply(fn) {
            if (!curVideo || !curVideo.isConnected) {
                setHint('আগে ভিডিওটায় ক্লিক করুন, অথবা উপরের তালিকা থেকে ভিডিওটা বেছে নিন।');
                return;
            }
            var key = fn(curVideo);
            setTimeout(function () {
                var w = 0;
                try { w = Math.round(curVideo.getBoundingClientRect().width); } catch (e) {}
                setHint((key === 'zoom' ? 'জুম করা হয়েছে' : (key === 'full' ? 'পূর্ণ প্রস্থ করা হয়েছে' : sizeName(key) + ' করা হয়েছে')) +
                    ' — এখনকার প্রস্থ: ' + w + 'px। আরও ছোট/বড় করতে বাটনে ক্লিক করুন।');
                position();
            }, 60);
            setTimeout(position, 320);
        }

        // ---- তালিকা (dropdown) ভরাট ----
        function listSig(vids) {
            var parts = [];
            for (var i = 0; i < vids.length; i++) {
                var m = String(vids[i].querySelector('iframe').getAttribute('src') || '').match(/embed\/([a-zA-Z0-9_-]{11})/);
                parts.push(m ? m[1] : '?');
            }
            return vids.length + ':' + parts.join(',');
        }

        function refreshList(doc) {
            if (doc && doc.querySelectorAll) curDoc = doc;
            if (!vidSel || !curDoc || !curDoc.querySelectorAll) return;
            var vids = listVideos(curDoc);
            var sig = listSig(vids);
            if (sig === lastListSig && vidSel.options.length) { syncSel(vids); return; }
            lastListSig = sig;
            var opts = '';
            if (!vids.length) {
                opts = '<option value="">— এডিটরে কোনো ভিডিও নেই —</option>';
            } else {
                opts = '<option value="">— ভিডিও সিলেক্ট করুন —</option>';
                for (var i = 0; i < vids.length; i++) {
                    opts += '<option value="' + i + '">ভিডিও ' + (i + 1) + '</option>';
                }
            }
            vidSel.innerHTML = opts;
            syncSel(vids);
        }

        function syncSel(vids) {
            if (!vidSel || !curVideo) return;
            for (var i = 0; i < vids.length; i++) {
                if (vids[i] === curVideo) { vidSel.value = String(i); return; }
            }
            vidSel.value = '';
        }

        // ---- অবস্থান: ভিডিওর ঠিক উপরে/নিচে ----
        function elRect(el) { // এডিটর iframe-এর ভেতরের ভিডিওর অবস্থান বাইরের পেজে আনে
            var r = el.getBoundingClientRect();
            var left = r.left, top = r.top, right = r.right, bottom = r.bottom;
            try {
                var win = el.ownerDocument && el.ownerDocument.defaultView;
                var fr = win && win.frameElement;
                if (fr) {
                    var frr = fr.getBoundingClientRect();
                    var ox = frr.left + (fr.clientLeft || 0), oy = frr.top + (fr.clientTop || 0);
                    left = ox + r.left; top = oy + r.top; right = ox + r.right; bottom = oy + r.bottom;
                }
            } catch (e) {}
            return { left: left, top: top, width: r.width, height: r.height, right: right, bottom: bottom };
        }

        function position() {
            if (!panel || panel.style.display === 'none') return;
            if (!curVideo || !curVideo.isConnected) { hide(); return; }
            var r = elRect(curVideo);
            if (!r || (r.width === 0 && r.height === 0)) { hide(); return; }
            var pw = panel.offsetWidth, ph = panel.offsetHeight;
            var top = r.top - ph - 8;
            if (top < 6) top = r.bottom + 8;
            if (top + ph > window.innerHeight - 6) top = Math.max(6, window.innerHeight - ph - 6);
            var left = r.left + r.width / 2 - pw / 2;
            if (left < 6) left = 6;
            if (left + pw > window.innerWidth - 6) left = window.innerWidth - pw - 6;
            panel.style.left = Math.round(left) + 'px';
            panel.style.top = Math.round(top) + 'px';
        }

        // এডিটরের document-এর সাথে যুক্ত হওয়া। flag-এর বদলে ছোট প্রোব-ইভেন্ট
        // দিয়ে যাচাই করা হয় listener আসলেই বেঁচে আছে কি না — source↔wysiwyg
        // মোড বদলে CKEditor iframe/document বদলে দিলে flag থেকে গিয়েও listener
        // মরে যেতে পারে; তখন আবার বেঁধে দেওয়া হয়। (কার্যক্রম idempotent,
        // তাই দুবার বাঁধলেও কিছু নষ্ট হয় না — প্রোব বলে দিবার প্রয়োজনও হয় না।)
        function docCanary(doc, key) {
            var on = doc['__vt' + key + 'On'], hit = '__vt' + key + 'Hit', evn = '__vt' + key + 'Ev';
            if (on) {
                doc[hit] = 0;
                try { doc.dispatchEvent(new Event(evn)); } catch (e) {}
                if (doc[hit] === 1) return true; // listener এখনো বেঁচে আছে
            }
            doc['__vt' + key + 'On'] = 1;
            doc[hit] = 0;
            doc.addEventListener(evn, function () { doc[hit] = 1; }, true);
            try { doc.dispatchEvent(new Event(evn)); } catch (e) {}
            return false;
        }

        function bindDoc(doc) {
            if (!doc || !doc.addEventListener) return;
            if (docCanary(doc, 'DocProbe')) return;
            doc.addEventListener('scroll', position, true);
            doc.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && panel && panel.style.display !== 'none') hide();
            }, true);
            // ভিডিওর বাইরে (এডিটরের লেখায়) ক্লিক করলে প্যানেল বন্ধ; ভিডিওতে
            // ক্লিক হলে বন্ধ হবে না — সেটা সিলেকশন হ্যান্ডলারই দেখবে
            doc.addEventListener('mousedown', function (e) {
                if (!panel || panel.style.display === 'none') return;
                var n = e.target;
                while (n && n !== doc.body) {
                    if (isVideoWrapper(n)) return;
                    n = n.parentNode;
                }
                hide();
            }, true);
        }

        // ভিডিও সিলেক্ট করার মূল হ্যান্ডলার — iframe/ভিডিওর যেকোনো জায়গায় ক্লিক ধরে
        function bindVideoEvents(doc) {
            if (!doc || !doc.addEventListener) return;
            if (docCanary(doc, 'SelProbe')) return;
            function trySelect(t) {
                var n = t;
                while (n && n.tagName) {
                    if (isVideoWrapper(n)) { showFor(n); return; }
                    n = n.parentNode;
                }
            }
            doc.addEventListener('mousedown', function (ev) { trySelect(ev.target); }, true);
            doc.addEventListener('dblclick', function (ev) { trySelect(ev.target); }, true);
            // cross-origin iframe-এ ক্লিক করলে editor-doc-এ focusin আসে target=iframe নিয়ে
            doc.addEventListener('focusin', function (ev) {
                var t = ev.target;
                if (t && t.tagName === 'IFRAME') {
                    var n = t;
                    while (n && n !== doc.body) {
                        if (isVideoWrapper(n)) { showFor(n); return; }
                        n = n.parentNode;
                    }
                }
            }, true);
        }

        function showFor(inner) {
            if (!panel) buildPanel();
            if (!inner || !inner.parentNode) return;
            curVideo = inner;
            var doc = inner.ownerDocument;
            curDoc = doc;
            clearOutlines(doc);
            inner.style.outline = '3px solid #e11d48';
            inner.style.outlineOffset = '2px';
            stampDefault(inner, doc);
            bindDoc(doc);
            bindVideoEvents(doc);
            refreshList(doc);
            var w = 0;
            try { w = Math.round(inner.getBoundingClientRect().width); } catch (e) {}
            setHint('ভিডিও সিলেক্ট হয়েছে — এখনকার প্রস্থ: ' + w + 'px। সাইজ বাটনে ক্লিক করুন; ভিডিওর বাইরে ক্লিক বা Esc চাপলে প্যানেল বন্ধ হবে।');
            panel.style.display = 'flex';
            position();
        }

        function hide() {
            if (panel) panel.style.display = 'none';
            if (curVideo && curVideo.style && curVideo.style.outline) {
                curVideo.style.outline = '';
                curVideo.style.outlineOffset = '';
            }
            curVideo = null;
            if (vidSel) vidSel.value = '';
        }

        // হেডার ধরে টেনে সরানো যায় (মাউস + টাচ)
        function makeDraggable() {
            var dragging = false, sx = 0, sy = 0, ox = 0, oy = 0;
            function start(x, y) {
                dragging = true; sx = x; sy = y;
                var pr = panel.getBoundingClientRect();
                ox = pr.left; oy = pr.top;
            }
            function move(x, y) {
                if (!dragging) return;
                panel.style.left = (ox + x - sx) + 'px';
                panel.style.top = (oy + y - sy) + 'px';
            }
            headEl.addEventListener('mousedown', function (e) {
                if (closeBtn.contains(e.target)) return;
                start(e.clientX, e.clientY);
                e.preventDefault();
            });
            document.addEventListener('mousemove', function (e) { move(e.clientX, e.clientY); });
            document.addEventListener('mouseup', function () { dragging = false; });
            headEl.addEventListener('touchstart', function (e) {
                var t = e.touches[0];
                start(t.clientX, t.clientY);
            }, { passive: true });
            document.addEventListener('touchmove', function (e) {
                if (!dragging) return;
                var t = e.touches[0];
                move(t.clientX, t.clientY);
            }, { passive: true });
            document.addEventListener('touchend', function () { dragging = false; });
        }

        // প্যানেলের বাইরে (এডিটরের iframe-এর বাইরের পেজে) ক্লিক বা Esc চাপলে বন্ধ।
        // অন্য ভিডিওতে ক্লিক করলে বন্ধ হবে না — সেটাই নতুন সিলেকশন হবে।
        function isEditableVideo(t) {
            var n = t;
            while (n && n.tagName) {
                if (isVideoWrapper(n)) return true;
                n = n.parentNode;
            }
            return false;
        }
        document.addEventListener('mousedown', function (e) {
            if (!panel || panel.style.display === 'none') return;
            if (panel.contains(e.target)) return;
            if (isEditableVideo(e.target)) return;
            hide();
        }, true);
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && panel && panel.style.display !== 'none') hide();
        }, true);
        window.addEventListener('scroll', position, true);
        window.addEventListener('resize', position);
        // সেভের আগে লাল আউটলাইন আর ক্লিক-ক্যাচার ওভারলে মুছে ফেলা হয় (নইলে
        // আর্টিকেলের সাথে সেভ হয়ে যেত)
        document.addEventListener('submit', function () {
            if (curDoc) { clearOutlines(curDoc); stripOverlays(curDoc); }
        }, true);

        return {
            show: showFor,
            hide: hide,
            position: position,
            refresh: refreshList,
            bind: function (doc) { bindVideoEvents(doc); bindDoc(doc); ensureOverlays(doc); refreshList(doc); },
            ensureOverlays: ensureOverlays,
            stripOverlays: stripOverlays
        };
    })();

    // getData() নিয়ে ভয় নেই — ক্লিক-ক্যাচার div সোর্স-ভিউ/সেভ হওয়া HTML-এ কখনো
    // যাবে না। CKEditor-এর সব serialization (updateElement, source view, AJAX
    // save) এই getData দিয়েই চলে, তাই এখানে ওভারলে খুলে দিয়ে তারপর আবার
    // বসিয়ে দেওয়া হয় (watcher নিজেও ১.৫ সেকেন্ড পরপর ঠিক করে দেয়)।
    try {
        if (typeof CKEDITOR !== 'undefined' && CKEDITOR.editor && CKEDITOR.editor.prototype && !CKEDITOR.editor.prototype.__vtGdWrapped) {
            CKEDITOR.editor.prototype.__vtGdWrapped = 1;
            (function () {
                var origGet = CKEDITOR.editor.prototype.getData;
                CKEDITOR.editor.prototype.getData = function () {
                    var d = null;
                    try { d = this.document && this.document.$; } catch (e) {}
                    if (d && window.__vtPopup) { try { window.__vtPopup.stripOverlays(d); } catch (e) {} }
                    var out = origGet.apply(this, arguments);
                    if (d && window.__vtPopup) { try { window.__vtPopup.ensureOverlays(d); } catch (e) {} }
                    return out;
                };
            })();
        }
    } catch (e) {}

    // এডিটর খোলা/content বদলালে Video Tools চালু — instanceReady / contentDom /
    // afterInsertHtml / ১.৫-সেকেন্ড self-heal watch সব জায়গা থেকে কল হয়
    // (window.__vtToolsDoc)। সব ধাপ idempotent — বারবার কলে কিছু নষ্ট হয় না।

    var ckConfig = {
        height: 400,
        // ===== Added 18 new plugins for a much richer toolbar =====
        //   emoji            -> emoji panel picker (type :smile)
        //   uploadimage      -> drag & drop / paste image upload (server-e save:
        //                         ckeditor_upload.php ek-i folder-e thakle)
        //   copyformatting   -> paint-format brush (copy styles between elements)
        //   codesnippet      -> syntax-highlighted code blocks (JS/PHP/Python/etc.)
        //   mathjax          -> LaTeX math formulas (inline + display)
        //   magicline        -> magic red line for cursor placement in tricky spots
        //   autogrow         -> editor grows automatically with content (400-900px)
        //   tableresize      -> drag table column borders to resize
        //   tableselection   -> multi-cell selection in tables
        //   tabletools       -> row/column/cell operations toolbar
        //   sourcedialog     -> Source editor as a popup dialog (alternative)
        //   colordialog      -> full color picker dialog (any RGB/HEX)
        //   a11yhelp         -> accessibility help dialog (Alt+0)
        //   liststyle        -> list properties (Roman, Alpha, custom start number)
        //   placeholder      -> insert named placeholder token
        //   templates        -> pre-defined content templates
        //   preview,print    -> preview & print current content
        //   langquick       -> "one-click language convert" toolbar button (no popup panel)
        //   fbphoto         -> "Insert Facebook Photo" toolbar button (FB photo embed panel)
        //   pastefromword    -> cleaned paste from Microsoft Word
        //   NOTE: the 'iframe' plugin is deliberately NOT loaded — its dialog round-trip rewrites every
        //   inserted <iframe>: it strips the style attribute (embeds lose their width/height -> tiny
        //   players) and adds sandbox="" (blocks the player JS, so embedded videos cannot play).
        //   Without the plugin, iframes inserted via the URL inputs stay exactly as generated.
        extraPlugins: 'justify,colorbutton,font,emoji,uploadimage,copyformatting,codesnippet,mathjax,magicline,autogrow,tableresize,tableselection,tabletools,sourcedialog,colordialog,a11yhelp,liststyle,placeholder,templates,preview,print,pastefromword,computerupload,pdfupload,ytvideo,fbphoto,langquick',
        // ACF fully disabled: admin-trusted content must be saved exactly as inserted.
        // (CKEditor's default content filter was silently stripping style properties — width:100%,
        //  max-width, margin, border, position... — from embedded <iframe>/<div> markup, shrinking
        //  Instagram/YouTube/Facebook embeds even after the iframe plugin was removed.)
        allowedContent: true,
        // Only remove Save (handled by form submit button) and NewPage (would wipe content)
        removeButtons: 'Save,NewPage',
        toolbar: [
            { name: 'document', items: ['Source','-','Sourcedialog','-','Templates','DocProps','Preview','Print'] },
            { name: 'clipboard', items: ['Cut','Copy','Paste','PasteText','PasteFromWord','-','Undo','Redo','-','CopyFormatting'] },
            { name: 'editing', items: ['Find','Replace','-','SelectAll','-','SpellChecker','Scayt','-','A11yHelp'] },
            { name: 'forms', items: ['Form','Checkbox','Radio','TextField','Textarea','Select','Button','ImageButton','HiddenField'] },
            '/',
            { name: 'basicstyles', items: ['Bold','Italic','Underline','Strike','Subscript','Superscript','-','CopyFormatting','-','RemoveFormat'] },
            { name: 'paragraph', items: ['NumberedList','BulletedList','-','Outdent','Indent','-','Blockquote','CreateDiv','-','JustifyLeft','JustifyCenter','JustifyRight','JustifyBlock','-','BidiLtr','BidiRtl','Language'] },
            { name: 'links', items: ['Link','Unlink','Anchor'] },
            // ★ PDF Upload বাটন সবসময় দেখা যাবে। PDF base64 করা যায় না (ব্রাউজার
            //   data: URI PDF খুলতে দেয় না), তাই ckeditor_upload.php NA thakle
            //   ক্লিক করলে alert-এ বলা হবে ফাইলটা কোথায় রাখতে হবে।
            // ★ YtVideo — "Insert YouTube Video" প্যানেল খোলে (লিংক + সাইজ দিয়ে ভিডিও বসানো যায়)।
            // ★ FbPhoto — "Insert Facebook Photo" প্যানেল খোলে (Facebook ছবির লিংক/এমবেড কোড দিয়ে ছবি বসানো যায়)।
            // ★ LangQuick — "এক ক্লিকে ভাষা বদল": সিলেক্ট করা লেখা প্যানেল ছাড়াই সরাসরি বদলে যায় (বাংলিশ→বাংলা / ইংরেজি→বাংলা / বাংলা→ইংরেজি — দিক লেখা দেখে নিজে ঠিক হয়)।
            { name: 'insert', items: ['Image','ComputerUpload','PdfUpload','YtVideo','FbPhoto','LangQuick','Flash','Table','HorizontalRule','Smiley','EmojiPanel','SpecialChar','PageBreak','CodeSnippet','Mathjax','Placeholder'] },
            '/',
            { name: 'styles', items: ['Styles','Format','Font','FontSize'] },
            { name: 'colors', items: ['TextColor','BGColor','Colordialog'] },
            { name: 'tools', items: ['Maximize','ShowBlocks','-','About'] }
        ],
        // ★ Default font/size: toolbar-এর Font/FontSize box-এও এটাই label হিসেবে দেখাবে
        // (যে text-এ আলাদা font/size সেট করা নেই, সেখানে এই label দেখা যাবে)
        font_defaultLabel: CK_DEFAULT_FONT_LABEL,
        fontSize_defaultLabel: CK_DEFAULT_FONT_LABEL_SIZE,
        // ===== Plugin-specific configuration =====
        // Emoji: trigger picker after 2+ chars following a colon (e.g. :smi)
        emoji_minChars: 2,
        // MathJax: load MathJax 2.7 from CDN for LaTeX rendering in editor & on page
        mathJaxLib: 'https://cdnjs.cloudflare.com/ajax/libs/mathjax/2.7.9/MathJax.js?config=TeX-AMS_HTML',
        mathJaxClass: 'math-tex',
        // Code Snippet: dark syntax highlighting theme (matches VS Code Monokai)
        codeSnippet_theme: 'monokai_sublime',
        // Auto-grow: editor expands from 400px up to 900px as content grows
        autoGrow_onStartup: true,
        autoGrow_minHeight: 400,
        autoGrow_maxHeight: 900,
        // Drag & drop / paste upload: accepted image MIME types.
        // ★ আগে key-টা ছিল uploadimage_supportedTypes (কেস ভুল — CKEditor চিনত না,
        // তাই webp কাজ করত না); সঠিক key uploadImage_supportedTypes
        uploadImage_supportedTypes: /image\/(png|jpe?g|gif|webp)/i,
        // Copy Formatting: Ctrl+Shift+C copy / Ctrl+Shift+V paste styles
        copyFormatting_allowRules: true,
        copyFormatting_disallowRules: 'script;style;*[id,onclick,onmouseover]',
        // Source dialog indentation
        sourceAreaTabSize: 4,
        // Allow toolbar collapse on small screens
        toolbarCanCollapse: true,
        toolbarStartupExpanded: true,
        // Hide rarely-used advanced tabs to keep dialogs simple.
        // ★ ckeditor_upload.php NA thakle Image dialog-er "Upload" tab-o hide kori —
        //   handler chara oi tab-er "Send it to the Server" button click korle kichu-i
        //   hoy na (CKEditor er stock behavior), jeta dekhe mone hoy upload option nai.
        removeDialogTabs: 'image:advanced;link:target;link:advanced' + (CK_SERVER_UPLOAD_URL ? '' : ';image:Upload;link:upload')
    };

    // ★ SERVER UPLOAD — server handler (ckeditor_upload.php) একই ফোল্ডারে থাকলে:
    //   1) Image dialog-এ "Upload" ট্যাব দেখা যাবে (Browse → Send it to the Server)
    //   2) drag & drop / paste করা ছবি সার্ভারের uploads/ ফোল্ডারে সেভ হয়ে URL হিসেবে ঢোকবে
    //   3) Link dialog-এ "Upload" ট্যাবও চালু হবে — যেকোনো ফাইল (PDF-সহ) লিংক করার জন্য
    // handler না থাকলে কিছুই বদলাবে না — টুলবার বাটন তখন ছবি base64 ঢোকায়।
    if (CK_SERVER_UPLOAD_URL) {
        ckConfig.filebrowserImageUploadUrl = CK_SERVER_UPLOAD_URL; // Image dialog-এর Upload ট্যাব
        ckConfig.imageUploadUrl = CK_SERVER_UPLOAD_URL;            // drag & drop / paste upload
        ckConfig.filebrowserUploadUrl = CK_SERVER_UPLOAD_URL;      // Link dialog-এর Upload ট্যাব (PDF/ফাইল লিংক)
        // CKEditor 4.22 upload response সবসময় JSON আকারে নেয় ({"uploaded":1,"url":"..."}) —
        // পুরনো form-মোড না চালু হয়ে যায় তাই স্পষ্ট করে pin করা
        ckConfig.filebrowserUploadMethod = 'xhr';
    }

    CKEDITOR.replace('editor1', ckConfig);

    // ========================================== ★ FIXED Picture Toolbar v11 (PARENT BLOCK APPROACH) ==========================================
    // v11: Center alignment — image এর parent paragraph খুঁজে সেটার উপর text-align:center set করি
    // কোনো wrap/unwrap নয়, কোনো insertHtml নয় — সবচেয়ে নির্ভরযোগ্য পদ্ধতি
    // ==================================================================================================================

    window.__selectedImg = null;

    // ========================================== ★ Picture Tools Floating Popup ==========================================
    // আলাদা Picture Tools বার নেই — এডিটরের ছবিতে ক্লিক/সিলেক্ট করলেই ছবির ঠিক পাশে এই
    // ভাসমান প্যানেল খুলে সব Picture Tools অপশন দেখায় (নিচের v11 selectionChange /
    // click listener থেকে চালু-বন্ধ হয়)। বাটনগুলো একই alignImg() কল করে, তাই আচরণ আগের মতোই।
    // ======================================================================================================================
    window.__picPopup = (function () {
        var panel = null, headEl = null, closeBtn = null, hintEl = null, widthIn = null;
        var curImg = null, curBox = null;
        // ★ v12: বহু-ছবি সিলেক্ট স্টেট + প্যানেল টেনে সরানোর "moved" ফ্ল্যাগ
        var multiBox = null, multiBtn = null, multiList = null, multiCountEl = null;
        var multiOn = false, multiImgs = [], multiTouched = false, moved = false;

        function editRoots() { // CKEditor 4 (iframe document) এবং CKEditor 5 (div editable) — দুটোতেই কাজ করে
            var out = [];
            document.querySelectorAll('.cke_wysiwyg_frame').forEach(function (fr) {
                try { if (fr.contentDocument) out.push(fr.contentDocument); } catch (e) {}
            });
            document.querySelectorAll('.ck-editor__editable').forEach(function (el) { out.push(el); });
            return out;
        }

        function setHint(msg) { if (hintEl) hintEl.textContent = msg; }

        function clearOutlines() { // লাল সিলেকশন আউটলাইন মুছে ফেলে (drag mode-এর dashed outline অক্ষত রাখে)
            editRoots().forEach(function (root) {
                root.querySelectorAll('img, figure').forEach(function (el) {
                    if (el.tagName === 'IMG' && el.className && String(el.className).indexOf('cke_draggable_img') !== -1) return;
                    if (el.style && el.style.outline) { el.style.outline = ''; el.style.outlineOffset = ''; }
                });
            });
        }

        // iframe-এর ভেতরের এলিমেন্টের rect বাইরের পেজের coordinate-এ রূপান্তর করে
        // (প্যানেল বাইরের document-এ position:fixed, ছবি এডিটরের iframe-এর ভেতরে — তাই অফসেট দরকার)
        function elRect(el) {
            var r = el.getBoundingClientRect();
            var left = r.left, top = r.top, right = r.right, bottom = r.bottom;
            try {
                var win = el.ownerDocument && el.ownerDocument.defaultView;
                var fr = win && win.frameElement;
                if (fr) {
                    var frr = fr.getBoundingClientRect();
                    var ox = frr.left + (fr.clientLeft || 0), oy = frr.top + (fr.clientTop || 0);
                    left = ox + r.left; top = oy + r.top; right = ox + r.right; bottom = oy + r.bottom;
                }
            } catch (e) {}
            return { left: left, top: top, width: r.width, height: r.height, right: right, bottom: bottom };
        }

        function isEditableImg(t) {
            var img = (t && t.closest) ? t.closest('img, figure.image') : null;
            if (!img) return false;
            var roots = editRoots();
            for (var i = 0; i < roots.length; i++) { if (roots[i].contains(img)) return true; }
            return false;
        }

        function bindDoc(doc) { // iframe-এর ভেতরের স্ক্রল ও Esc keydown-ও ধরা হয় (ক্লিকের পর ফোকস iframe-এ থাকে)
            if (!doc || doc.__picScrollBound) return;
            doc.__picScrollBound = 1;
            doc.addEventListener('scroll', position, true);
            doc.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && panel && panel.style.display !== 'none') hide();
            }, true);
        }

        // ---- ভাসমান প্যানেল: পুরনো Picture Tools বারের সব বাটন + প্রস্থ কন্ট্রল ----
        function buildPanel() {
            panel = document.createElement('div');
            panel.id = 'picToolsPopup';
            panel.style.cssText = 'position:fixed;z-index:99999;display:none;flex-direction:column;background:var(--bg);border:2px solid var(--accent);border-radius:10px;box-shadow:0 10px 32px rgba(0,0,0,.30);max-width:min(94vw,440px);overflow:hidden;';

            headEl = document.createElement('div');
            headEl.style.cssText = 'display:flex;align-items:center;gap:8px;padding:7px 10px;background:var(--accent);color:#fff;cursor:move;user-select:none;touch-action:none;';
            headEl.innerHTML = '<i class="fas fa-image"></i><span style="font-size:13px;font-weight:700;flex:1;white-space:nowrap">Picture Tools</span><i class="fas fa-grip" style="opacity:.65"></i>';
            closeBtn = document.createElement('button');
            closeBtn.type = 'button';
            closeBtn.title = 'বন্ধ করুন';
            closeBtn.innerHTML = '<i class="fas fa-xmark"></i>';
            closeBtn.style.cssText = 'border:0;background:rgba(255,255,255,.20);color:#fff;width:24px;height:24px;border-radius:6px;cursor:pointer;font-size:13px;line-height:1;';
            closeBtn.addEventListener('click', function (e) { e.stopPropagation(); hide(); });
            headEl.appendChild(closeBtn);
            panel.appendChild(headEl);

            var body = document.createElement('div');
            body.style.cssText = 'display:flex;flex-wrap:wrap;align-items:center;gap:6px;padding:10px 12px;';

            var groups = [ // পুরনো বারের সব অপশন, একই onclick আচরণ
                [['left', 'fa-align-left', 'Align Left — বামে সারান'], ['center', 'fa-align-center', 'Align Center — মাঝে সারান'], ['right', 'fa-align-right', 'Align Right — ডানে সারান']],
                [['top', 'fa-arrow-up', 'Align Top — উপরে সারান'], ['middle', 'fa-arrows-up-down', 'Align Middle — মাঝ বরাবর'], ['bottom', 'fa-arrow-down', 'Align Bottom — নিচে সারান']],
                [['zoomin', 'fa-magnifying-glass-plus', 'Zoom In — বড় করুন'], ['zoomout', 'fa-magnifying-glass-minus', 'Zoom Out — ছোট করুন']],
                [['drag', 'fa-up-down-left-right', 'Drag Mode — ড্র্যাগ মোড চালু/বন্ধ'], ['none', 'fa-xmark', 'ফরম্যাটিং মুছে ফেলুন']]
            ];
            groups.forEach(function (g, gi) {
                if (gi) {
                    var sep = document.createElement('div');
                    sep.style.cssText = 'width:1px;height:22px;background:var(--border);margin:0 2px;';
                    body.appendChild(sep);
                }
                g.forEach(function (it) {
                    var b = document.createElement('button');
                    b.type = 'button';
                    b.className = 'btn btn-sm btn-outline';
                    b.innerHTML = '<i class="fas ' + it[1] + '"></i>';
                    b.title = it[2];
                    b.addEventListener('click', function () { act(it[0]); });
                    body.appendChild(b);
                });
            });

            // প্রস্থ (Size) কন্ট্রল
            var wSep = document.createElement('div');
            wSep.style.cssText = 'width:1px;height:22px;background:var(--border);margin:0 2px;';
            body.appendChild(wSep);
            var wLabel = document.createElement('span');
            wLabel.textContent = 'প্রস্থ:';
            wLabel.style.cssText = 'font-size:12px;font-weight:600;color:var(--muted);white-space:nowrap;';
            body.appendChild(wLabel);
            widthIn = document.createElement('input');
            widthIn.type = 'number';
            widthIn.min = '20';
            widthIn.placeholder = 'px';
            widthIn.style.cssText = 'width:64px;padding:3px 6px;border:1px solid var(--border);background:#fff;color:#222;border-radius:6px;font-size:12px;';
            widthIn.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); applyWidth(); } });
            body.appendChild(widthIn);
            var wBtn = document.createElement('button');
            wBtn.type = 'button';
            wBtn.className = 'btn btn-sm btn-outline';
            wBtn.innerHTML = '<i class="fas fa-check"></i>';
            wBtn.title = 'প্রস্থ প্রয়োগ করুন (px)';
            wBtn.addEventListener('click', applyWidth);
            body.appendChild(wBtn);
            var fullBtn = document.createElement('button');
            fullBtn.type = 'button';
            fullBtn.className = 'btn btn-sm btn-outline';
            fullBtn.textContent = '100%';
            fullBtn.title = 'পূর্ণ প্রস্থ (100%)';
            fullBtn.addEventListener('click', function () { setWidth('full'); });
            body.appendChild(fullBtn);

            // ★ v12: বহু-ছবি সিলেক্ট টগল বাটন — তালিকা থেকে একাধিক ছবি বেছে সব টুল একসাথে চালানো যায়
            var mSep = document.createElement('div');
            mSep.style.cssText = 'width:1px;height:22px;background:var(--border);margin:0 2px;';
            body.appendChild(mSep);
            multiBtn = document.createElement('button');
            multiBtn.type = 'button';
            multiBtn.className = 'btn btn-sm btn-outline';
            multiBtn.innerHTML = '<i class="fas fa-images"></i>';
            multiBtn.title = 'বহু ছবি সিলেক্ট — তালিকা থেকে একাধিক ছবি বেছে নিলে উপরের সব টুল (align/zoom/প্রস্থ/drag) একসাথে সব বাছানো ছবিতে প্রয়োগ হবে';
            multiBtn.addEventListener('click', toggleMulti);
            body.appendChild(multiBtn);

            panel.appendChild(body);

            // ★ v12: বহু-ছবি তালিকা (ছোট থাম্বনেইল + চেকবক্স) — টগল বাটনে খুলে/বন্ধ হয়
            multiBox = document.createElement('div');
            multiBox.style.cssText = 'display:none;border-top:1px dashed var(--border);margin:2px 4px 0;padding:8px 10px 6px;max-height:175px;overflow:auto;';
            var mHead = document.createElement('div');
            mHead.style.cssText = 'display:flex;align-items:center;gap:6px;margin-bottom:5px;flex-wrap:wrap;';
            var mTitle = document.createElement('span');
            mTitle.textContent = 'একসাথে যে ছবিগুলোতে টুল চলবে:';
            mTitle.style.cssText = 'font-size:11px;font-weight:700;color:var(--muted);flex:1;';
            mHead.appendChild(mTitle);
            multiCountEl = document.createElement('span');
            multiCountEl.style.cssText = 'font-size:11px;font-weight:700;color:var(--accent);';
            mHead.appendChild(multiCountEl);
            var miniBtnCss = 'background:#fff;color:var(--muted);border:1px solid var(--border);border-radius:5px;padding:2px 9px;font-size:11px;font-weight:600;cursor:pointer;';
            var mAll = document.createElement('button');
            mAll.type = 'button';
            mAll.textContent = 'সব';
            mAll.title = 'সব ছবি বাছাই';
            mAll.style.cssText = miniBtnCss;
            mAll.addEventListener('click', function () { setAllMulti(true); });
            mHead.appendChild(mAll);
            var mNone = document.createElement('button');
            mNone.type = 'button';
            mNone.textContent = 'বাছাই মুছুন';
            mNone.title = 'সব বাছাই মুছে ফেলুন';
            mNone.style.cssText = miniBtnCss;
            mNone.addEventListener('click', function () { setAllMulti(false); });
            mHead.appendChild(mNone);
            multiBox.appendChild(mHead);
            multiList = document.createElement('div');
            multiList.style.cssText = 'display:flex;flex-direction:column;gap:2px;';
            multiBox.appendChild(multiList);
            panel.appendChild(multiBox);

            hintEl = document.createElement('div');
            hintEl.style.cssText = 'padding:0 12px 8px;font-size:11px;color:var(--muted);line-height:1.5;';
            panel.appendChild(hintEl);

            document.body.appendChild(panel);
            makeDraggable();
        }

        function act(key) { // পুরনো বারের মতোই একই alignImg() অ্যাকশন + ★ v12 বহু-ছবি মোড
            if (!(multiOn && multiImgs.length)) { // একটাই ছবি সিলেক্ট করা: আগের মতোই
                if (typeof window.alignImg !== 'function') { setHint('সতর্কতা: alignImg() ফাংশন পাওয়া যায়নি।'); return; }
                try { window.alignImg(key); } catch (e) {}
                setTimeout(position, 60);
                setTimeout(position, 320);
                return;
            }
            // ★ বহু-ছবি: বাছানো প্রতিটা ছবিতে একসাথে প্রয়োগ (alert ছাড়া)
            if (typeof CKEDITOR === 'undefined' || !CKEDITOR.instances.editor1 || typeof window.__applyImgTool !== 'function') {
                setHint('Editor লোড হয়নি — একটু পরে আবার চেষ্টা করুন।');
                return;
            }
            var editor = CKEDITOR.instances.editor1;
            var names = { left: 'বামে সারানো', center: 'মাঝে সারানো', right: 'ডানে সারানো', top: 'উপরে সারানো', middle: 'মাঝ বরাবর সারানো', bottom: 'নিচে সারানো', zoomin: 'জুম ইন', zoomout: 'জুম আউট', drag: 'ড্র্যাগ মোড', none: 'ফরম্যাটিং মুছে ফেলা' };
            var ok = 0, total = 0;
            multiImgs.slice().forEach(function (el) {
                if (!el || !el.isConnected) return;
                total++;
                try { if (window.__applyImgTool(new CKEDITOR.dom.element(el), key, editor, true)) ok++; } catch (e) {}
            });
            refreshMultiList(); // সারির লেবেলে নতুন px মান দেখায়
            outlineMulti();
            setHint((names[key] || 'টুল') + ' — ' + ok + '/' + total + ' টি ছবিতে প্রয়োগ হয়েছে।');
            setTimeout(position, 60);
            setTimeout(position, 320);
        }

        function widthTargetOf(el) { // CKEditor 5-এ রিসাইজ করা ছবির প্রস্থ figure.image বহন করে
            if (!el) return null;
            var fig = (el.closest) ? el.closest('figure.image') : null;
            if (fig) return fig;
            return (el === curImg && curBox && curBox.tagName === 'FIGURE') ? curBox : el;
        }

        function setWidth(v) { // ★ v12: বহু-ছবি মোডে বাছানো সব ছবির প্রস্থ একসাথে সেট হয়
            var multi = !!(multiOn && multiImgs.length);
            var list = multi ? multiImgs.slice() : (curImg && curImg.isConnected ? [curImg] : []);
            if (!list.length) { setHint('আগে এডিটরের ছবিতে ক্লিক করুন, বা বহু-সিলেক্টে ছবি বাছাই করুন।'); return; }
            var w = 0;
            if (v !== 'full') {
                w = parseInt(v, 10);
                if (!w || w < 20) { setHint('সঠিক প্রস্থ লিখুন (কমপক্ষে 20px)।'); return; }
            }
            var n = 0;
            list.forEach(function (el) {
                if (!el || !el.isConnected) return;
                var t = widthTargetOf(el);
                if (!t) return;
                if (v === 'full') { t.style.width = '100%'; t.style.height = 'auto'; }
                else { t.style.width = w + 'px'; t.style.height = 'auto'; }
                n++;
            });
            setHint('প্রস্থ পরিবর্তিত হয়েছে' + (n > 1 ? ' — ' + n + ' টি ছবিতে' : '') + '।');
            if (multi) refreshMultiList(); // সারির লেবেলে নতুন px মান দেখায়
            setTimeout(position, 60);
            setTimeout(position, 320);
        }

        function applyWidth() { if (widthIn) setWidth(widthIn.value); }

        // ============================================================
        // ★ v12: বহু-ছবি সিলেক্ট (নতুন) — একাধিক ছবি বেছে সব টুল একসাথে
        // ============================================================
        function collectEditorImgs() { // এডিটরের ভেতরের সব ছবি (CKEditor 4 iframe + CKEditor 5 editable)
            var out = [];
            editRoots().forEach(function (root) {
                if (!root.querySelectorAll) return;
                var els = root.querySelectorAll('img');
                for (var i = 0; i < els.length; i++) {
                    if (els[i].getAttribute('data-cke-realelement')) continue; // ফিক্টিশনাল placeholder ছবি বাদ
                    out.push(els[i]);
                }
            });
            return out;
        }

        function toggleMulti() { // বহু-সিলেক্ট মোড চালু/বন্ধ
            multiOn = !multiOn;
            multiBox.style.display = multiOn ? 'block' : 'none';
            multiBtn.style.background = multiOn ? 'var(--accent)' : '';
            multiBtn.style.color = multiOn ? '#fff' : '';
            multiBtn.style.borderColor = multiOn ? 'var(--accent)' : '';
            multiTouched = false;
            if (multiOn) refreshMultiList();
            else multiImgs = [];
            outlineMulti();
            updateMultiCount();
            setHint(multiOn
                ? 'বহু-ছবি মোড চালু — তালিকা থেকে ছবি বাছাই করুন; উপরের যেকোনো টুল/প্রস্থ তখন সব বাছানো ছবিতে একসাথে প্রয়োগ হবে।'
                : 'বহু-ছবি মোড বন্ধ — টুল এখন শুধু সিলেক্ট করা ছবিটিতে চলবে।');
            position(); // তালিকা খুললে/বন্ধ হলে প্যানেলের উচ্চতা বদলায়
        }

        function refreshMultiList() { // তালিকা ভরাট — আগের বাছাই যতটা সম্ভব ধরে রাখে
            if (!multiList) return;
            var imgs = collectEditorImgs();
            multiImgs = multiImgs.filter(function (el) { return imgs.indexOf(el) !== -1; });
            if (!multiTouched && !multiImgs.length && curImg && imgs.indexOf(curImg) !== -1) {
                multiImgs = [curImg]; // প্রথমবার খুললে বর্তমান ছবিটা ডিফল্ট বাছাই থাকে
            }
            multiList.innerHTML = '';
            imgs.forEach(function (el, i) {
                var row = document.createElement('label');
                row.style.cssText = 'display:flex;align-items:center;gap:8px;padding:2px 3px;cursor:pointer;font-size:11px;color:var(--muted);border-radius:5px;';
                row.addEventListener('mouseenter', function () { row.style.background = 'rgba(0,0,0,.045)'; });
                row.addEventListener('mouseleave', function () { row.style.background = ''; });
                var cb = document.createElement('input');
                cb.type = 'checkbox';
                cb.checked = multiImgs.indexOf(el) !== -1;
                cb.style.cssText = 'margin:0;cursor:pointer;flex:none;accent-color:var(--accent);';
                cb.addEventListener('change', function () {
                    multiTouched = true;
                    var idx = multiImgs.indexOf(el);
                    if (cb.checked && idx === -1) multiImgs.push(el);
                    if (!cb.checked && idx !== -1) multiImgs.splice(idx, 1);
                    outlineMulti();
                    updateMultiCount();
                    updateHintMulti();
                });
                row.appendChild(cb);
                var th = document.createElement('img');
                th.src = el.getAttribute('src') || '';
                th.alt = '';
                th.style.cssText = 'width:34px;height:24px;object-fit:cover;border:1px solid var(--border);border-radius:4px;background:#fff;flex:none;';
                row.appendChild(th);
                var tx = document.createElement('span');
                tx.textContent = 'ছবি ' + (i + 1) + ' (' + Math.round(el.getBoundingClientRect().width) + 'px)';
                tx.style.cssText = 'flex:1;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;';
                row.appendChild(tx);
                multiList.appendChild(row);
            });
            updateMultiCount();
        }

        function setAllMulti(on) { // "সব" / "বাছাই মুছুন" বাটন
            multiTouched = true;
            multiImgs = on ? collectEditorImgs() : [];
            refreshMultiList();
            outlineMulti();
            updateHintMulti();
        }

        function updateMultiCount() {
            if (multiCountEl) multiCountEl.textContent = multiOn ? (multiImgs.length + ' টি ছবি') : '';
        }

        function updateHintMulti() {
            if (!multiOn) return false;
            setHint(multiImgs.length
                ? 'বহু-সিলেক্ট: ' + multiImgs.length + ' টি ছবি বাছানো — উপরের যেকোনো টুল বা প্রস্থ দিলে সবগুলোতে একসাথে প্রয়োগ হবে।'
                : 'তালিকা থেকে যে ছবিগুলোতে টুল চালাতে চান সেগুলোর টিক দিন (বা "সব" চাপুন)।');
            return true;
        }

        function outlineMulti() { // লাল আউটলাইন: এক ছবি হলে curBox-এ, বহু-মোডে সব বাছানো ছবিতে
            clearOutlines();
            if (multiOn && multiImgs.length) {
                multiImgs.forEach(function (el) {
                    if (el.__ckMoveDrag) return; // ড্র্যাগ-মোডের dashed আউটলাইন বহাল রাখি
                    el.style.outline = '3px solid #e11d48';
                    el.style.outlineOffset = '2px';
                });
                return;
            }
            if (curBox && curBox.isConnected && !curBox.__ckMoveDrag) {
                curBox.style.outline = '3px solid #e11d48';
                curBox.style.outlineOffset = '2px';
            }
        }

        function position() { // প্যানেলটি সিলেক্ট করা ছবির ঠিক পাশে রাখে (টেনে সরানো হলে সেই জায়গাতেই থাকে)
            if (!panel || panel.style.display === 'none') return;
            if (!curBox || !curBox.isConnected) { hide(); return; }
            var pw0 = panel.offsetWidth, ph0 = panel.offsetHeight;
            if (moved) { // ★ v12: ইউজার নিজে টেনে সরিয়েছে — ওই জায়গাই রাখি, শুধু স্ক্রিনের ভেতরে আটকে রাখি
                var L0 = parseInt(panel.style.left, 10) || 0, T0 = parseInt(panel.style.top, 10) || 0;
                panel.style.left = Math.max(6, Math.min(L0, window.innerWidth - pw0 - 6)) + 'px';
                panel.style.top = Math.max(6, Math.min(T0, window.innerHeight - ph0 - 6)) + 'px';
                return;
            }
            var r = elRect(curBox);
            if (!r || (r.width === 0 && r.height === 0)) { hide(); return; }
            var pw = panel.offsetWidth, ph = panel.offsetHeight;
            var top = r.top - ph - 8;
            if (top < 6) top = r.bottom + 8;
            if (top + ph > window.innerHeight - 6) top = Math.max(6, window.innerHeight - ph - 6);
            var left = r.left + r.width / 2 - pw / 2;
            if (left < 6) left = 6;
            if (left + pw > window.innerWidth - 6) left = window.innerWidth - pw - 6;
            panel.style.left = Math.round(left) + 'px';
            panel.style.top = Math.round(top) + 'px';
        }

        function showFor(img, box) {
            if (!panel) buildPanel(); // প্রথমবারেও হিন্ট দেখাতে প্যানেল আগে তৈরি হবে
            curImg = img;
            curBox = box || img;
            if (multiOn) refreshMultiList(); // নতুন ছবি ঢুকলে/সরলে তালিকা আপডেট
            outlineMulti(); // লাল সিলেকশন আউটলাইন (বহু-মোডে বাছানো ছবিগুলোতে)
            if (curImg.ownerDocument) bindDoc(curImg.ownerDocument);
            if (!updateHintMulti()) {
                var w = Math.round(curImg.getBoundingClientRect().width);
                var nat = img.naturalWidth ? ('আসল সাইজ: ' + img.naturalWidth + '×' + img.naturalHeight + 'px') : '';
                setHint('ছবি সিলেক্ট হয়েছে — প্রদর্শনের প্রস্থ: ' + w + 'px' + (nat ? ' • ' + nat : '') + '। টুলে ক্লিক করুন; ছবির বাইরে ক্লিক বা Esc চাপলে প্যানেল বন্ধ হবে।');
            }
            panel.style.display = 'flex';
            position();
        }

        function hide() {
            if (panel) panel.style.display = 'none';
            clearOutlines();
            curImg = null;
            curBox = null;
        }

        // হেডার ধরে প্যানেল টেনে সরানো যায় (মাউস + টাচ)
        function makeDraggable() {
            var dragging = false, sx = 0, sy = 0, ox = 0, oy = 0;
            function start(x, y) {
                dragging = true; sx = x; sy = y;
                var pr = panel.getBoundingClientRect();
                ox = pr.left; oy = pr.top;
            }
            function move(x, y) {
                if (!dragging) return;
                moved = true; // ★ v12: টেনে সরানোর পরে position() প্যানেলকে আর ছবির পাশে টেনে নেবে না — ইউজার যেখানে রেখেছে সেখানেই থাকবে
                panel.style.left = (ox + x - sx) + 'px';
                panel.style.top = (oy + y - sy) + 'px';
            }
            headEl.addEventListener('mousedown', function (e) {
                if (closeBtn.contains(e.target)) return;
                start(e.clientX, e.clientY);
                e.preventDefault();
            });
            document.addEventListener('mousemove', function (e) { move(e.clientX, e.clientY); });
            document.addEventListener('mouseup', function () { dragging = false; });
            headEl.addEventListener('touchstart', function (e) {
                var t = e.touches[0];
                start(t.clientX, t.clientY);
            }, { passive: true });
            document.addEventListener('touchmove', function (e) {
                if (!dragging) return;
                var t = e.touches[0];
                move(t.clientX, t.clientY);
            }, { passive: true });
            document.addEventListener('touchend', function () { dragging = false; });
        }

        // বাইরে ক্লিক / Esc চাপলে বন্ধ; স্ক্রল-রিসাইজে ছবির সাথে অবস্থান আপডেট; সেভের আগে লাল আউটলাইন মুছে ফেলা
        document.addEventListener('mousedown', function (e) {
            if (!panel || panel.style.display === 'none') return;
            if (panel.contains(e.target)) return;
            if (isEditableImg(e.target)) return; // অন্য ছবিতে ক্লিক করলে সেটিই নতুন সিলেকশন হবে
            hide();
        }, true);
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && panel && panel.style.display !== 'none') hide();
        }, true);
        window.addEventListener('scroll', position, true);
        window.addEventListener('resize', position);
        document.addEventListener('submit', function () {
            clearOutlines();
            // ★ v12: ড্র্যাগ-মোডের চিহ্ন (cursor/outline/class) সেভ করা HTML-এ ঢুকতে দিই না
            editRoots().forEach(function (root) {
                if (!root.querySelectorAll) return;
                var els = root.querySelectorAll('img.cke_draggable_img');
                for (var i = 0; i < els.length; i++) window.__ckDisableMoveDrag(els[i]);
            });
        }, true);

        return { show: showFor, hide: hide, act: act, position: position };
    })();

    function __bindImgSelectionListener(editor) {
        if (!editor || editor.__imgListenerBound) return;
        editor.__imgListenerBound = true;

        editor.on('selectionChange', function(e) {
            var ed = e.editor;
            var sel = ed.getSelection();
            var selectedElement = sel ? sel.getSelectedElement() : null;
            var img = null;
            if (selectedElement && selectedElement.is && selectedElement.is('img')) {
                img = selectedElement;
            } else if (selectedElement && selectedElement.findOne) {
                try { img = selectedElement.findOne('img'); } catch (e) {}
            }
            if (!img) {
                try {
                    var ranges = sel.getRanges();
                    if (ranges && ranges.length > 0) {
                        var editableEl = ed.editable ? ed.editable() : null;
                        var node = ranges[0].startContainer;
                        if (node && node.type == CKEDITOR.NODE_TEXT && node.getParent()) {
                            node = node.getParent();
                        }
                        for (var i = 0; i < 6 && node; i++) {
                            if (node.type == CKEDITOR.NODE_ELEMENT) {
                                // এডিটরের রুট (body) পর্যন্ত উঠে পুরো এডিটর স্ক্যান করা হয় না —
                                // নইলে টেক্সটে ক্লিক করলেও অন্য কোথাও থাকা ছবি "সিলেক্টেড" হয়ে যেত
                                if (editableEl && node.equals(editableEl)) break;
                                if (node.is && node.is('img')) { img = node; break; }
                                try {
                                    var found = node.findOne ? node.findOne('img') : null;
                                    if (found) { img = found; break; }
                                } catch (e) {}
                            }
                            node = node.getParent ? node.getParent() : null;
                        }
                    }
                } catch (err) {}
            }
            if (img) {
                window.__selectedImg = img;
                if (window.__picPopup) window.__picPopup.show(img.$, img.$);
            } else {
                window.__selectedImg = null;
                if (window.__picPopup) window.__picPopup.hide();
            }
        });

        var editable = editor.editable();
        if (editable) {
            editable.on('click', function(ev) {
                setTimeout(function() {
                    var sel = editor.getSelection();
                    var selectedElement = sel ? sel.getSelectedElement() : null;
                    var img = null;
                    if (selectedElement && selectedElement.is && selectedElement.is('img')) {
                        img = selectedElement;
                    } else if (selectedElement && selectedElement.findOne) {
                        try { img = selectedElement.findOne('img'); } catch (e) {}
                    }
                    if (img) {
                        window.__selectedImg = img;
                        if (window.__picPopup) window.__picPopup.show(img.$, img.$);
                    } else {
                        window.__selectedImg = null;
                        if (window.__picPopup) window.__picPopup.hide();
                    }
                }, 50);
            });
        }
    }

    // ========================================== ★ DEFAULT FONT (নতুন) ==========================================
    // Editor-এর ভেতরের document-এ default font/size apply করে — ফলে লেখা, paste করা,
    // বা আগে থেকে থাকা সব text এই font/size-এ দেখায় (saved HTML পরিষ্কার থাকে)।
    // Style tag-টা id দিয়ে চেনা যায়, তাই বারবার কল করলেও duplicate হয় না।
    window.__applyDefaultFont = function(editor) {
        try {
            var doc = editor.document && editor.document.$;
            if (!doc || !doc.body || !doc.head || doc.getElementById('__ckDefaultFontStyle')) return;
            var st = doc.createElement('style');
            st.id = '__ckDefaultFontStyle';
            // ★ body.cke_editable + !important লাগবেই: CKEditor-এর নিজের contents.css-এ
            // body{font-size:12px} আর .cke_editable{font-size:13px} আছে — শুধু body
            // সিলেক্টর দিলে .cke_editable-এর কাছে হেরে যায় আর text 13px-ই দেখাত।
            // Toolbar দিয়ে পরে আলাদা font/size সেট করলে সেটা inline style হয় — তা-ও কাজ করবে।
            st.textContent =
                'body{font-family:' + CK_DEFAULT_FONT_FAMILY + ';font-size:' + CK_DEFAULT_FONT_SIZE + ';}' +
                'body.cke_editable{font-family:' + CK_DEFAULT_FONT_FAMILY + ' !important;font-size:' + CK_DEFAULT_FONT_SIZE + ' !important;}';
            doc.head.appendChild(st);
        } catch (e) {}
    };

    // ★ DEFAULT FONT — paste cleaner (নতুন): paste করা HTML থেকে font-family /
    // font-size এবং পুরনো <font face=... size=...> tag মুছে ফেলে, ফলে paste করা
    // text-ও editor-এর default font/size-এ দেখায়। instanceReady-তে bind করা হয়
    // যাতে pastefromword প্লাগইনের handler-এর পরে চলে (Word paste-ও ধরা পড়ে)।
    window.__bindDefaultFontPaste = function(editor) {
        if (!editor || editor.__fontPasteBound) return;
        editor.__fontPasteBound = true;
        editor.on('paste', function(e) {
            if (!CK_PASTE_FORCE_DEFAULT_FONT) return;
            var d = e.data || {};
            if (d.type === 'text/plain') return; // plain text paste-এ কিছু করার নেই
            var html = d.dataValue;
            if (!html || String(html).indexOf('<') === -1) return;
            try {
                html = String(html)
                    // inline style থেকে font-family / font-size বাদ
                    .replace(/style\s*=\s*"([^"]*)"/gi, function(m, styles) {
                        var cleaned = styles
                            .replace(/font-family\s*:[^;]*/gi, '')
                            .replace(/font-size\s*:[^;]*/gi, '')
                            .replace(/;\s*;/g, ';')
                            .replace(/^\s*;\s*/g, '')
                            .replace(/\s*;\s*$/g, '');
                        return cleaned.trim() ? ('style="' + cleaned + '"') : '';
                    })
                    .replace(/style\s*=\s*'([^']*)'/gi, function(m, styles) {
                        var cleaned = styles
                            .replace(/font-family\s*:[^;]*/gi, '')
                            .replace(/font-size\s*:[^;]*/gi, '')
                            .replace(/;\s*;/g, ';')
                            .replace(/^\s*;\s*/g, '')
                            .replace(/\s*;\s*$/g, '');
                        return cleaned.trim() ? ("style='" + cleaned + "'") : '';
                    })
                    // পুরনো Word-এর <font face="..." size="..."> tag খুলে content রেখে দেয়
                    .replace(/<\/?font(\s[^>]*)?>/gi, '');
                d.dataValue = html;
            } catch (err) {}
        });
    };

    // ★ DEFAULT FONT — toolbar box label (নতুন): editor খোলার সাথে সাথেই যেন Font box-এ
    // "Arial" আর FontSize box-এ "18" দেখা যায়। CKEditor-এর নিজের handler selection
    // change-এ এটা করে (font_defaultLabel/fontSize_defaultLabel থেকে), কিন্তু প্রথম
    // লোডে box খালি থাকতে পারে — এই force সেটা সামলায়। Text-এ আলাদা font/size
    // থাকলে ছোঁয় না (value non-empty হলে বাদ দেয়)।
    window.__forceDefaultFontCombo = function(editor) {
        if (!editor || !editor.ui || !editor.ui.get) return;
        try {
            var f = editor.ui.get('Font');
            var s = editor.ui.get('FontSize');
            if (f && typeof f.getValue === 'function' && !f.getValue()) f.setValue('', CK_DEFAULT_FONT_LABEL);
            if (s && typeof s.getValue === 'function' && !s.getValue()) s.setValue('', CK_DEFAULT_FONT_LABEL_SIZE);
        } catch (e) {}
    };
    window.__bindDefaultFontCombo = function(editor) {
        if (!editor || editor.__fontComboBound) return;
        editor.__fontComboBound = true;
        editor.on('selectionChange', function() {
            setTimeout(function() { window.__forceDefaultFontCombo(editor); }, 0);
        });
    };
    // ============================================================================================================

    __bindImgSelectionListener(CKEDITOR.instances.editor1);
    CKEDITOR.instances.editor1.on('instanceReady', function() {
        __bindImgSelectionListener(CKEDITOR.instances.editor1);
        window.__bindDefaultFontPaste(CKEDITOR.instances.editor1);
        window.__bindDefaultFontCombo(CKEDITOR.instances.editor1);
        window.__applyDefaultFont(CKEDITOR.instances.editor1);
        setTimeout(function() { window.__forceDefaultFontCombo(CKEDITOR.instances.editor1); }, 200);
    });
}

function __findImgFromCurrentSelection(editor) {
    var sel = editor.getSelection();
    if (!sel) return null;
    var selectedElement = sel.getSelectedElement();
    if (selectedElement && selectedElement.is && selectedElement.is('img')) {
        return selectedElement;
    }
    if (selectedElement && selectedElement.findOne) {
        try {
            var inner = selectedElement.findOne('img');
            if (inner) return inner;
        } catch (e) {}
    }
    try {
        var ranges = sel.getRanges();
        if (ranges && ranges.length > 0) {
            var node = ranges[0].startContainer;
            if (node && node.type == CKEDITOR.NODE_TEXT && node.getParent()) {
                node = node.getParent();
            }
            for (var i = 0; i < 6 && node; i++) {
                if (node.type == CKEDITOR.NODE_ELEMENT) {
                    if (node.is && node.is('img')) return node;
                    try {
                        var found = node.findOne ? node.findOne('img') : null;
                        if (found) return found;
                    } catch (e) {}
                }
                node = node.getParent ? node.getParent() : null;
            }
        }
    } catch (err) {}
    return null;
}

// ★ v11: image এর parent block (p/div/h1-h6) খুঁজে দেয়
function __findParentBlock(img) {
    try {
        var node = img.getParent();
        for (var i = 0; i < 8 && node; i++) {
            if (node.type == CKEDITOR.NODE_ELEMENT) {
                var name = node.getName ? node.getName() : '';
                if (name === 'p' || name === 'div' || name === 'h1' || name === 'h2' ||
                    name === 'h3' || name === 'h4' || name === 'h5' || name === 'h6' ||
                    name === 'blockquote' || name === 'li' || name === 'td' || name === 'figure') {
                    return node;
                }
            }
            node = node.getParent ? node.getParent() : null;
        }
    } catch (e) {}
    return null;
}

// ========================================== ★ v12: আসল DRAG & DROP (নতুন) ==========================================
// Picture Tools-এর "Drag Mode" এখন সত্যিই ছবি সরায়। আগে native HTML5 drag&drop-এর ওপর ভরসা ছিল —
// CKEditor নিজেই ড্রপ-ইভেন্ট আটকে নেওয়ায় / ছবি widget হয়ে যাওয়ায় / টাচস্ক্রিনে সেটা প্রায়ই কাজ করত না।
// এখন নিজের pointer-follow ড্র্যাগ: ছবিতে মাউস (বা আঙুল) চেপে ধরে টানলে ছোট একটা ghost ছবি কার্সরের
// সাথে চলে, ছেড়ে দিলে caretRangeFromPoint দিয়ে ড্রপ-পয়েন্ট বের করে ছবিটা (figure হলে পুরো figure)
// ওই জায়গায় বসে যায়, পুরনো খালি জায়গাটা পরিষ্কার হয়। mouse + touch দুটোতেই চলে; editor document
// বদলে গেলে ১.৫-সেকেন্ডের self-heal টাইমার আবার বেঁধে দেয়।
// ====================================================================================================================
window.__ckDragSeq = 0;
window.__ckDragCur = 0;
window.__ckEnableMoveDrag = function (imgEl) {
    if (!imgEl || imgEl.__ckMoveDrag) return;
    imgEl.__ckMoveDrag = true;
    imgEl.classList.add('cke_draggable_img');
    imgEl.style.cursor = 'move';
    imgEl.style.outline = '2px dashed #C41E3A';
    imgEl.style.outlineOffset = '1px';
    if (imgEl.ownerDocument) window.__ckBindMoveDrag(imgEl.ownerDocument);
};
window.__ckDisableMoveDrag = function (imgEl) {
    if (!imgEl) return;
    imgEl.__ckMoveDrag = false;
    imgEl.classList.remove('cke_draggable_img');
    imgEl.style.cursor = '';
    imgEl.style.outline = '';
    imgEl.style.outlineOffset = '';
};
// editor document-এ ড্র্যাগের mousedown/touchstart ধরে (একটা doc-এ একবারই বাঁধে)
window.__ckBindMoveDrag = function (doc) {
    if (!doc || !doc.addEventListener || doc.__ckMoveDragBound) return;
    doc.__ckMoveDragBound = 1;
    function trySelectImg(t) { // মাউসডাউন আটকানোয় CKEditor-এর সিলেকশন স্কিপ হতে পারে — নিজেই ছবিটা সিলেক্ট করে দিই, যাতে Picture Tools প্যানেল এই ছবিতেই থাকে
        try {
            var ed = CKEDITOR.instances.editor1;
            if (ed && ed.getSelection) {
                var ck = new CKEDITOR.dom.element(t);
                ed.getSelection().selectElement(ck);
                window.__selectedImg = ck;
                ed.fire('selectionChange');
            }
        } catch (e) {}
    }
    doc.addEventListener('mousedown', function (e) {
        var t = e.target;
        if (!(t && t.tagName === 'IMG' && t.__ckMoveDrag)) return;
        e.preventDefault();
        e.stopPropagation(); // CKEditor-এর নিজের mousedown মেশিনারি বাদ — ড্র্যাগ নিজের হাতে নিই
        trySelectImg(t);
        window.__ckStartPointerDrag(doc, t, e);
    }, true);
    doc.addEventListener('touchstart', function (e) {
        var t = e.target;
        if (!(t && t.tagName === 'IMG' && t.__ckMoveDrag)) return;
        if (!e.touches || !e.touches.length) return;
        e.preventDefault();
        e.stopPropagation();
        window.__ckStartPointerDrag(doc, t, e.touches[0]);
    }, { capture: true, passive: false });
};
// কোনটা সরবে: image2 widget হলে পুরো figure (caption সহ), নাহলে ছবিটা নিজে
function __ckMoverOf(img) {
    try {
        var fig = img.closest ? img.closest('figure.image') : null;
        if (fig) return fig;
    } catch (e) {}
    return img;
}
// (x, y) পয়েন্টের caret range — Chrome/Edge: caretRangeFromPoint, Firefox: caretPositionFromPoint
function __ckCaretRangeAt(doc, x, y) {
    try {
        if (doc.caretRangeFromPoint) return doc.caretRangeFromPoint(x, y);
        if (doc.caretPositionFromPoint) {
            var pos = doc.caretPositionFromPoint(x, y);
            if (pos) {
                var r = doc.createRange();
                r.setStart(pos.offsetNode, pos.offset);
                return r;
            }
        }
    } catch (e) {}
    return null;
}
// ড্র্যাগ শুরু: টানলে ghost ছবি কার্সরের সাথে চলে; ছেড়ে দিলে __ckDropAt ছবি বসায়
window.__ckStartPointerDrag = function (doc, img, pt) {
    var topDoc = window.document;
    var mover = __ckMoverOf(img);
    var sx = pt.clientX, sy = pt.clientY;
    var active = true, movedPx = false, ghost = null;
    var oldParent = mover.parentNode;
    var myId = ++window.__ckDragSeq;
    window.__ckDragCur = myId;

    function unbind() {
        doc.removeEventListener('mousemove', onMove, true);
        doc.removeEventListener('mouseup', onUp, true);
        doc.removeEventListener('touchmove', onMove, true);
        doc.removeEventListener('touchend', onUp, true);
        doc.removeEventListener('touchcancel', onCancel, true);
        topDoc.removeEventListener('mouseup', onCancel, true);
        doc.removeEventListener('mousedown', forceCancel, true);
    }
    function finish() {
        unbind();
        window.__ckDragCur = 0;
        img.style.opacity = '';
        if (ghost && ghost.parentNode) ghost.parentNode.removeChild(ghost);
    }
    function onMove(e) {
        if (!active) return;
        var p = (e.touches && e.touches[0]) ? e.touches[0] : e;
        var dx = p.clientX - sx, dy = p.clientY - sy;
        if (!movedPx) {
            if (dx * dx + dy * dy < 25) return; // ৫px-এর কম নড়াচড়া = ক্লিক, ড্র্যাগ নয়
            movedPx = true;
            img.style.opacity = '0.55';
            ghost = doc.createElement('img');
            ghost.src = img.getAttribute('src') || '';
            ghost.alt = '';
            ghost.style.cssText = 'position:fixed;z-index:2147483647;pointer-events:none;width:96px;height:auto;max-height:72px;opacity:.9;border:2px dashed #C41E3A;border-radius:5px;background:#fff;box-shadow:0 8px 20px rgba(0,0,0,.35);left:-9999px;top:-9999px;';
            doc.body.appendChild(ghost);
        }
        e.preventDefault(); // টানার সময় টেক্সট-সিলেকশন / পেজ-স্ক্রল বন্ধ
        if (ghost) {
            ghost.style.left = Math.max(2, p.clientX + 10) + 'px';
            ghost.style.top = Math.max(2, p.clientY + 12) + 'px';
        }
    }
    function onUp(e) {
        if (!active) return;
        active = false;
        var p = (e.changedTouches && e.changedTouches[0]) ? e.changedTouches[0] : e;
        var didMove = movedPx;
        finish();
        if (!didMove) return; // শুধু ক্লিক ছিল — কিছু বদলায় না (ড্র্যাগ-মোড চালুই থাকে)
        try { window.__ckDropAt(doc, img, mover, p.clientX, p.clientY, oldParent); } catch (err) {}
    }
    function onCancel() { // এডিটরের/স্ক্রিনের বাইরে ছেড়ে দিলে — কিছুই বদলায় না, শুধু পরিষ্কার
        if (!active) return;
        active = false;
        finish();
    }
    function forceCancel() { // mouseup মিস হয়ে ড্র্যাগ আটকে থাকলে পরের mousedown-এ ছেড়ে দিই
        if (window.__ckDragCur === myId) { active = false; finish(); }
    }

    doc.addEventListener('mousemove', onMove, true);
    doc.addEventListener('mouseup', onUp, true);
    doc.addEventListener('touchmove', onMove, { capture: true, passive: false });
    doc.addEventListener('touchend', onUp, { capture: true, passive: false });
    doc.addEventListener('touchcancel', onCancel, { capture: true, passive: false });
    topDoc.addEventListener('mouseup', onCancel, true);
    doc.addEventListener('mousedown', forceCancel, true);
};
// ড্রপ: caret বের করে ওই জায়গায় ছবি/figure বসায়, খালি হয়ে যাওয়া পুরনো parent মুছে ফেলে,
// CKEditor সিলেকশন + Picture Tools প্যানেল নতুন জায়গায় টানটান করে দেয়
window.__ckDropAt = function (doc, img, mover, x, y, oldParent) {
    var win = doc.defaultView;
    if (x < 0 || y < 0 || x > win.innerWidth || y > win.innerHeight) return; // এডিটরের ভিউপোর্টের বাইরে — বাতিল
    var range = __ckCaretRangeAt(doc, x, y);
    if (!range) return;
    // ড্র্যাগ করা জিনিসের ভেতরে/গায়ে ড্রপ হলে বাতিল
    var cont = range.startContainer;
    var node = (cont && cont.nodeType === 1) ? cont : (cont ? cont.parentNode : null);
    while (node) {
        if (node === mover || node === img) return;
        node = node.parentNode;
    }
    var sc = range.startContainer;
    var scEl = (sc && sc.nodeType === 1) ? sc : (sc ? sc.parentNode : null);
    if (!scEl || !doc.body.contains(scEl)) return; // body-র বাইরে — বাতিল
    // ভিডিও/ইনস্টাগ্রাম এমবেডের ওপর (ওভারলে ঢাকা থাকে) ড্রপ হলে — এমবেডের আগে বসাই
    var badHost = null, anc = scEl;
    while (anc && anc !== doc.body) {
        var acls = ' ' + String(anc.className || '') + ' ';
        if (acls.indexOf(' __vt-catch ') !== -1 || anc.getAttribute('data-yt-video') || anc.getAttribute('data-ig-wrap')) { badHost = anc; break; }
        anc = anc.parentNode;
    }
    try {
        if (badHost) {
            var top = badHost;
            while (top.parentNode && top.parentNode !== doc.body) top = top.parentNode;
            top.parentNode.insertBefore(mover, top);
        } else {
            range.insertNode(mover);
        }
        // ছবি সরে গিয়ে খালি হয়ে যাওয়া block/লিংক জমে যায় না — খালি হলে মুছে দিই
        if (oldParent && oldParent.nodeType === 1 && oldParent !== doc.body && !oldParent.childNodes.length &&
            /^(p|div|figure|blockquote|a|h[1-6]|li)$/i.test(oldParent.nodeName) && oldParent.parentNode) {
            oldParent.parentNode.removeChild(oldParent);
        }
    } catch (e) { return; }
    // CKEditor-কে জানাই + Picture Tools প্যানেল নতুন জায়গায় বসাই
    try {
        var editor = CKEDITOR.instances.editor1;
        if (editor && editor.getSelection) {
            var ckImg = new CKEDITOR.dom.element(img);
            editor.getSelection().selectElement(ckImg);
            window.__selectedImg = ckImg;
            editor.fire('selectionChange');
        }
    } catch (e) {}
    if (window.__picPopup && img.isConnected) {
        try { window.__picPopup.show(img, __ckMoverOf(img)); } catch (e) {}
    }
};

// ★ Function to manipulate selected image inside CKEditor (FIXED v11)
function alignImg(type) {
    if (typeof CKEDITOR === 'undefined' || !CKEDITOR.instances.editor1) {
        alert('Editor is not loaded yet. Please wait and try again.');
        return;
    }
    var editor = CKEDITOR.instances.editor1;

    var img = window.__selectedImg;
    if (img) {
        try {
            var p = img.getParent ? img.getParent() : null;
            if (!p || !img.is || !img.is('img')) {
                img = null;
                window.__selectedImg = null;
            }
        } catch (e) {
            img = null;
            window.__selectedImg = null;
        }
    }
    if (!img) {
        img = __findImgFromCurrentSelection(editor);
    }

    if (!img) {
        alert('Please click on an image inside the editor first.');
        return;
    }

    editor.focus();

    // ★ v12: আসল কাজ __applyImgTool()-এ চলে গেছে — Picture Tools-এর বহু-ছবি মোডও সেটাই ব্যবহার করে।
    __applyImgTool(img, type, editor, false);
}

// ★ v12: একটা নির্দিষ্ট ছবিতে টুল প্রয়োগ করে (alignImg-এর আসল কাজ এখানে)।
// quiet = true হলে alert/সিলেকশন-আপডেট বাদ দেয় — Picture Tools-এর বহু-ছবি মোড এভাবে ডাকে।
function __applyImgTool(img, type, editor, quiet) {
    try {
        // ★ v11 CENTER: parent block এ text-align:center set করি
        if (type === 'center') {
            // Image এর alignment styles পরিষ্কার করি
            img.removeStyle('float');
            img.removeStyle('margin-left');
            img.removeStyle('margin-right');
            img.removeStyle('margin-top');
            img.removeStyle('margin-bottom');
            img.removeStyle('vertical-align');
            img.removeStyle('clear');
            img.removeAttribute('align');
            // Image কে inline-block করি যাতে parent এর text-align কাজ করে
            img.setStyle('display', 'inline-block');
            // Parent block খুঁজি
            var parentBlock = __findParentBlock(img);
            if (parentBlock) {
                // ★ parent block এ text-align:center set করি
                parentBlock.setStyle('text-align', 'center');
            } else {
                // Parent না পেলে image কে centered paragraph এ wrap করার চেষ্টা করি
                try {
                    var imgHtml = img.getOuterHtml();
                    editor.getSelection().selectElement(img);
                    editor.insertHtml('<p style="text-align:center;">' + imgHtml + '</p>');
                } catch (e) {}
            }
        }
        // ★ LEFT: parent text-align clear করি, image এ float:left
        else if (type === 'left') {
            img.removeStyle('float');
            img.removeStyle('display');
            img.removeStyle('margin-left');
            img.removeStyle('margin-right');
            img.removeStyle('margin-top');
            img.removeStyle('margin-bottom');
            img.removeStyle('vertical-align');
            img.removeStyle('clear');
            img.removeAttribute('align');
            // Parent এর text-align clear করি (যাতে center থেকে left হয়)
            var pb1 = __findParentBlock(img);
            if (pb1) pb1.removeStyle('text-align');
            // float left set করি
            img.setStyle('float', 'left');
            img.setAttribute('align', 'left');
            img.setStyle('margin-right', '15px');
            img.setStyle('margin-bottom', '10px');
        }
        // ★ RIGHT: parent text-align clear, image এ float:right
        else if (type === 'right') {
            img.removeStyle('float');
            img.removeStyle('display');
            img.removeStyle('margin-left');
            img.removeStyle('margin-right');
            img.removeStyle('margin-top');
            img.removeStyle('margin-bottom');
            img.removeStyle('vertical-align');
            img.removeStyle('clear');
            img.removeAttribute('align');
            var pb2 = __findParentBlock(img);
            if (pb2) pb2.removeStyle('text-align');
            img.setStyle('float', 'right');
            img.setAttribute('align', 'right');
            img.setStyle('margin-left', '15px');
            img.setStyle('margin-bottom', '10px');
        }
        // ★ VERTICAL ALIGNMENT: top/middle/bottom/none
        else if (type === 'top' || type === 'middle' || type === 'bottom' || type === 'none') {
            img.removeStyle('float');
            img.removeStyle('display');
            img.removeStyle('margin-left');
            img.removeStyle('margin-right');
            img.removeStyle('margin-top');
            img.removeStyle('margin-bottom');
            img.removeStyle('vertical-align');
            img.removeStyle('clear');
            img.removeAttribute('align');
            img.removeAttribute('valign');
            // Parent এর text-align clear করি
            var pb3 = __findParentBlock(img);
            if (pb3) pb3.removeStyle('text-align');
            // ★ inline-block required for vertical-align to work
            img.setStyle('display', 'inline-block');
            if (type === 'top') {
                img.setStyle('vertical-align', 'top');
                img.setAttribute('valign', 'top');
            } else if (type === 'middle') {
                img.setStyle('vertical-align', 'middle');
                img.setAttribute('valign', 'middle');
            } else if (type === 'bottom') {
                img.setStyle('vertical-align', 'bottom');
                img.setAttribute('valign', 'bottom');
            }
        }
        // ★ ZOOM: in/out
        else if (type === 'zoomin' || type === 'zoomout') {
            var currentWidth = img.getStyle('width') || img.getAttribute('width');
            if (!currentWidth) {
                currentWidth = (img.$ && img.$.width) ? img.$.width :
                               (img.$ && img.$.naturalWidth) ? img.$.naturalWidth : 300;
            }
            var numWidth = parseInt(currentWidth, 10);
            if (!isNaN(numWidth)) {
                if (type === 'zoomin') {
                    numWidth = Math.round(numWidth * 1.1);
                } else {
                    numWidth = Math.max(50, Math.round(numWidth * 0.9));
                }
                img.setStyle('width', numWidth + 'px');
                img.setStyle('height', 'auto');
                img.removeAttribute('width');
                img.removeAttribute('height');
            }
        }
        // ★ v12 DRAG MODE: এখন সত্যিই ছবি সরায় — নিজের pointer-drag মেশিনারি (নেটিভ HTML5 DnD-র ওপর ভরসা নেই, যেটা CKEditor আটকে দিত)
        else if (type === 'drag') {
            var nativeEl = img.$;
            if (!nativeEl || !nativeEl.isConnected) return false;
            if (nativeEl.__ckMoveDrag) {
                window.__ckDisableMoveDrag(nativeEl);
                if (!quiet) {
                    try { editor.getSelection().selectElement(img); } catch (e) {}
                    alert('✓ Drag mode DISABLED');
                }
            } else {
                if (!quiet) { try { editor.getSelection().selectElement(img); } catch (e) {} }
                window.__ckEnableMoveDrag(nativeEl);
                if (!quiet) {
                    alert('✓ Drag mode ENABLED!\n\nছবির ওপর মাউসের বাম বোতাম (বা আঙুল) চেপে ধরে টেনে যেকোনো জায়গায় ছেড়ে দিন — ছবিটা ওই জায়গায় সরে যাবে।\nআবার Drag বাটনে চাপলে disable হবে।');
                }
            }
            return true;
        }
        else {
            return false;
        }

        if (!quiet) {
            try {
                editor.getSelection().selectElement(img);
            } catch (e) {}
            window.__selectedImg = img;
            try { editor.fire('selectionChange'); } catch (e) {}
        }
        return true;
    } catch (err) {
        if (!quiet) alert('Picture tool failed: ' + (err && err.message ? err.message : 'unknown error'));
        return false;
    }
}

// Function to insert YouTube video into CKEditor at cursor position
function insertYoutubeToEditor() {
    var url = document.getElementById('ytUrlInput').value;
    if (!url) { alert('Please enter a YouTube URL.'); return; }
    var match = url.match(/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/);
    if (match && match[1]) {
        var videoId = match[1];
        var html = '<div style="position: relative; padding-bottom: 56.25%; height: 0; overflow: hidden; max-width: 100%; margin: 15px 0;">' +
                   '<iframe src="https://www.youtube.com/embed/' + videoId + '" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; border: 0;" allowfullscreen></iframe>' +
                   '</div>'; // ★ ফাঁকা-জায়গা ফিক্স: পিছনের '<p>&nbsp;</p>' আর যোগ হয় না
        if (typeof CKEDITOR !== 'undefined' && CKEDITOR.instances.editor1) {
            CKEDITOR.instances.editor1.insertHtml(html);
            document.getElementById('ytUrlInput').value = '';
        } else { alert('Editor is not loaded yet!'); }
    } else { alert('Invalid YouTube URL. Please enter a valid link.'); }
}

// Function to insert Facebook/Twitter/Instagram video into CKEditor at cursor position
// Accepts BOTH a plain video URL and a full embed code (Instagram blockquote, FB plugin iframe, Twitter blockquote).
// The frontend script that ships INSIDE every Instagram embed (auto-fit + zoom support).
// Kept as a shared constant: the payload uses it on insert, and the editor-side repair
// rewrites the script of embeds saved by OLDER builds (their sc() predates data-zoom /
// data-align support) so old articles pick up the new behaviour just by opening and
// re-saving them here.
var IG_EMBED_SCRIPT = '<script>(function(){if(window.__igFit)return;window.__igFit=1;function ok(o){try{var h=String(o||"").split("/")[2];return /(^|\\.)instagram\\.com$/.test(h)}catch(e){return false}}function sc(f){var wrap=f.parentNode;if(!wrap||!wrap.getAttribute||wrap.getAttribute("data-ig-wrap")!=="1")return;var p=wrap.parentNode,pw=p?(p.clientWidth||p.offsetWidth||538):538;if(!pw)pw=538;var z=parseFloat(wrap.getAttribute("data-zoom"));var s=(z>=0.5&&z<=2)?Math.min(z,pw/538):Math.max(0.5,Math.min(1.4,pw/538));var al=wrap.getAttribute("data-align");wrap.style.marginLeft=(al==="left")?"0":"auto";wrap.style.marginRight=(al==="right")?"0":"auto";wrap.style.maxWidth=(z>=0.5&&z<=2)?"none":"";var h=parseFloat(f.style.height)||672;if(s>1.001||s<0.999){f.style.transform="scale("+s+")";f.style.maxWidth="none";wrap.style.width=Math.round(538*s)+"px";wrap.style.height=Math.round(h*s)+"px"}else{f.style.transform="";f.style.maxWidth="";wrap.style.width="";wrap.style.height=""}}window.addEventListener("message",function(ev){if(!ok(ev.origin))return;var d=ev.data;if(typeof d==="string"){try{d=JSON.parse(d)}catch(e){return}}if(!d||typeof d!=="object"||!d.details||typeof d.details!=="object")return;var fs=document.querySelectorAll("iframe[data-ig-auto]");for(var i=0;i<fs.length;i++){var f=fs[i],w=null;try{w=f.contentWindow}catch(e){}if(w!==ev.source)continue;var h=(typeof d.details.height==="number"&&d.details.height>0)?d.details.height:null;if(!h&&d.details.styles&&d.details.styles.length){for(var j=0;j<d.details.styles.length;j++){if(d.details.styles[j][0]==="height"){h=parseFloat(d.details.styles[j][1])||null;break}}}if(h&&h>200&&h<2500){f.style.height=Math.round(h)+"px";sc(f)}break}});var fi=document.querySelectorAll("iframe[data-ig-auto]");for(var k=0;k<fi.length;k++){sc(fi[k])}})();<\/script>';

function insertSocialVideoToEditor() {
    var raw = document.getElementById('socialVideoUrlInput').value.trim();
    if (!raw) { alert('Please enter a Facebook, Twitter or Instagram video URL or embed code.'); return; }

    // ★ Embed-code support: if the pasted input is an HTML snippet (embed code) instead of a plain URL,
    //   extract the real video permalink from it, then continue through the normal URL flow below.
    var url = raw;
    if (raw.indexOf('<') !== -1) {
        var ex = raw.match(/data-instgrm-permalink=["']([^"']+)["']/i)
              || raw.match(/href=["']([^"']*(?:instagram\.com|instagr\.am|facebook\.com|fb\.watch|twitter\.com|x\.com)\/[^"']*)["']/i)
              || raw.match(/plugins\/video\.php\?[^"'\s]*?href=((?:https?%3[aA]%2[fF]%2[fF]|https?:\/\/)[^"'\s&]+)/i)
              || raw.match(/src=["']([^"']*(?:instagram\.com|instagr\.am|facebook\.com|fb\.watch|twitter\.com|x\.com)\/[^"']*)["']/i);
        if (ex && ex[1] && ex[1].indexOf('embed.js') === -1) {
            url = ex[1].replace(/&amp;/g, '&');
            try { if (/^https?%3[aA]%2[fF]%2[fF]/.test(url)) url = decodeURIComponent(url); } catch (e) { /* keep as-is */ }
            if (url.indexOf('//') === 0) url = 'https:' + url;
        } else {
            alert('Embed code থেকে ভিডিও লিংক পাওয়া যায়নি। আসল ভিডিও লিংক অথবা সঠিক embed code দিন।');
            return;
        }
    }

    var html = '';
    var isFB = url.indexOf('facebook.com') !== -1 || url.indexOf('fb.watch') !== -1;
    var isTwitter = url.indexOf('twitter.com') !== -1 || url.indexOf('x.com') !== -1;
    var isInstagram = url.indexOf('instagram.com') !== -1 || url.indexOf('instagr.am') !== -1;
    
    if (isFB) {
        var encodedUrl = encodeURIComponent(url);
        html = '<div style="position: relative; max-width: 100%; margin: 15px 0;">' +
               '<iframe src="https://www.facebook.com/plugins/video.php?height=400&href=' + encodedUrl + '&show_text=false&width=560" style="border:none;overflow:hidden;width:100%;height:400px;max-width:560px;display:block;margin:auto;" scrolling="no" frameborder="0" allowfullscreen></iframe>' +
               '</div>'; // ★ ফাঁকা-জায়গা ফিক্স: পিছনের '<p>&nbsp;</p>' আর যোগ হয় না
    } else if (isTwitter) {
        var match = url.match(/\/status\/(\d+)/);
        if (match && match[1]) {
            var tweetId = match[1];
            html = '<div style="position: relative; max-width: 100%; margin: 15px auto; text-align: center;">' +
                   '<iframe src="https://platform.twitter.com/embed/Tweet.html?id=' + tweetId + '" style="border:none;overflow:hidden;width:100%;max-width:550px;height:400px;display:block;margin:auto;" scrolling="no" frameborder="0" allowfullscreen></iframe>' +
                   '</div>'; // ★ ফাঁকা-জায়গা ফিক্স: পিছনের '<p>&nbsp;</p>' আর যোগ হয় না
        } else {
            alert('Invalid Twitter URL. Make sure it includes /status/ID');
            return;
        }
    } else if (isInstagram) {
        var igMatch = url.match(/(?:instagram\.com|instagr\.am)\/(?:[A-Za-z0-9_.]+\/)?(p|reels?|tv)\/([A-Za-z0-9_-]+)/);
        if (igMatch && igMatch[2]) {
            var igType = igMatch[1] === 'reels' ? 'reel' : igMatch[1];
            // ★ Auto-fit + auto-ZOOM embed: a tiny script ships inside the embed and listens to the IG embed
            //   page's own postMessage ({"type":"MEASURE","details":{"height":N}}) and resizes the iframe to
            //   Instagram's natural height. Instagram's /embed page only renders at <=538px CSS width (wider
            //   iframes go blank), and at 538px it letterboxes the video to ~380px — so the wrapper scales
            //   the whole card up to the article column width (max 1.4x) via CSS transform: the video plays
            //   big, and on narrow/mobile columns it scales down responsively. 672px is only the initial
            //   height until the embed reports its real size.
            html = '<div data-ig-wrap="1" style="position: relative; max-width: 760px; margin: 15px auto;">' +
                   '<iframe src="https://www.instagram.com/' + igType + '/' + igMatch[2] + '/embed" data-ig-auto="1" style="border:none;overflow:hidden;width:538px;max-width:100%;height:672px;display:block;margin:0 auto;transform-origin:top left;" scrolling="no" frameborder="0" allowfullscreen></iframe>' +
                   IG_EMBED_SCRIPT +
                   '</div>'; // ★ ফাঁকা-জায়গা ফিক্স: পিছনের '<p>&nbsp;</p>' আর যোগ হয় না
        } else {
            alert('Invalid Instagram URL. Make sure it includes /p/CODE, /reel/CODE or /tv/CODE');
            return;
        }
    } else {
        alert('Please provide a valid Facebook, Twitter or Instagram video link.');
        return;
    }
    
    if (typeof CKEDITOR !== 'undefined' && CKEDITOR.instances.editor1) {
        CKEDITOR.instances.editor1.insertHtml(html);
        document.getElementById('socialVideoUrlInput').value = '';
    } else { alert('Editor is not loaded yet!'); }
}

// ★ Instagram embed auto-fit (editor side): mirror of the listener that ships inside each
//   Instagram embed. The IG embed page posts its real size via postMessage —
//   {"type":"MEASURE","details":{"height":N}} and {"type":"MOUNTED","details":{"styles":[["height","Npx"]]}} —
//   so the iframe is resized to the true content height while editing (video always big, no black bars).
window.__igOkOrigin = function(o) { try { var h = String(o || '').split('/')[2]; return /(^|\.)instagram\.com$/.test(h); } catch (e) { return false; } };
// Scale the embed card to the article column width (Instagram's /embed page only renders
// at <=538px CSS width and letterboxes the video to ~380px there — transform zoom makes
// the video play big on wide columns and shrinks responsively on mobile). A manual zoom
// (wrapper data-zoom, 0.5-2.0) overrides the auto fit; data-align sets left/center/right.
window.__igScaleFrame = function(f) {
    var wrap = f.parentNode;
    if (!wrap || !wrap.getAttribute || wrap.getAttribute('data-ig-wrap') !== '1') return;
    var p = wrap.parentNode, pw = p ? (p.clientWidth || p.offsetWidth || 538) : 538;
    if (!pw) pw = 538;
    var z = parseFloat(wrap.getAttribute('data-zoom'));
    var manual = (z >= 0.5 && z <= 2);
    var s = manual ? Math.min(z, pw / 538) : Math.max(0.5, Math.min(1.4, pw / 538));
    var al = wrap.getAttribute('data-align');
    wrap.style.marginLeft = (al === 'left') ? '0' : 'auto';
    wrap.style.marginRight = (al === 'right') ? '0' : 'auto';
    wrap.style.maxWidth = manual ? 'none' : '';
    var h = parseFloat(f.style.height) || 672;
    if (s > 1.001 || s < 0.999) {
        f.style.transform = 'scale(' + s + ')';
        f.style.maxWidth = 'none';
        wrap.style.width = Math.round(538 * s) + 'px';
        wrap.style.height = Math.round(h * s) + 'px';
    } else {
        f.style.transform = '';
        f.style.maxWidth = '';
        wrap.style.width = '';
        wrap.style.height = '';
    }
};
window.__igFitFrame = function(f, d) {
    var h = (typeof d.details.height === 'number' && d.details.height > 0) ? d.details.height : null;
    if (h === null && d.details.styles && d.details.styles.length) {
        for (var j = 0; j < d.details.styles.length; j++) { if (d.details.styles[j][0] === 'height') { h = parseFloat(d.details.styles[j][1]) || null; break; } }
    }
    if (h && h > 200 && h < 2500) { f.style.height = Math.round(h) + 'px'; }
    window.__igScaleFrame(f);
};
// Self-repair for embeds saved by the OLD buggy editor build: the iframe widget used to add
// sandbox="" (blocks the player JS -> no play button, no playback) and strip the style
// attribute (embed collapses to a ~300x150 default box). Opening an old article in this
// editor now restores the frames automatically; just saving the article keeps the fix.
// Editor-only CSS: let mouse events pass through the (cross-origin) video iframe so clicks /
// double-clicks on the video reach the editor document and open the settings panel. Applied
// via a stylesheet (never inline) so it is NOT serialized into the saved article HTML — on
// the frontend the video stays fully playable.
window.__igEditorCss = function(doc) {
    if (!doc || !doc.head || doc.getElementById('igEditorCss')) return;
    var st = doc.createElement('style');
    st.id = 'igEditorCss';
    st.textContent = 'iframe[data-ig-auto]{pointer-events:none !important}div[data-ig-wrap]{cursor:pointer}';
    doc.head.appendChild(st);
};
// Upgrade the script block that ships inside embeds saved by OLDER builds so its sc()
// honours data-zoom/data-align. CKEditor keeps <script> content as protected source (no
// real script element exists in the editing DOM), so the rewrite is done at the DATA level:
// getData -> replace the old embed script with the current IG_EMBED_SCRIPT -> setData,
// then re-run repair/scale on the rebuilt DOM.
window.__igUpgradeScripts = function(editor) {
    try {
        var can = String(window.IG_EMBED_SCRIPT || '');
        if (!can || !editor || !editor.getData) return;
        var data = editor.getData();
        if (data.indexOf('window.__igFit') === -1) return;
        var re = /<script[^>]*>\s*\(function\(\)\{if\(window\.__igFit\)[\s\S]*?<\/script>/;
        var m = data.match(re);
        if (!m || m[0].indexOf('data-zoom') !== -1) return;
        editor.setData(data.replace(re, function() { return can; }));
        setTimeout(function() {
            try {
                var d = editor.document.$;
                window.__igRepairDoc(d); window.__igFitDoc(d); window.__igScaleAll(d); window.__igPanelRefreshList(d);
            } catch (e) {}
        }, 300);
    } catch (e) {}
};
window.__igRepairDoc = function(doc) {
    if (!doc || !doc.querySelectorAll) return;
    window.__igEditorCss(doc);
    var fs = doc.querySelectorAll('iframe');
    for (var i = 0; i < fs.length; i++) {
        var f = fs[i];
        var src = String(f.getAttribute('src') || '');
        var host = ''; try { host = src.split('/')[2] || ''; } catch (e) {}
        var needReload = false;
        if (f.hasAttribute('sandbox')) { f.removeAttribute('sandbox'); needReload = true; }
        var st = String(f.getAttribute('style') || '');
        var isIg = /(^|\.)instagram\.com$/.test(host) && src.indexOf('/embed') !== -1;
        var isYt = /youtube(-nocookie)?\.com\/embed|youtu\.be/.test(src);
        var isFb = /facebook\.com\/plugins|fb\.watch/.test(src);
        if (isIg) {
            var wrap = f.parentNode;
            if (wrap && wrap.nodeName === 'DIV' && wrap.getAttribute('data-ig-wrap') !== '1') {
                wrap.setAttribute('data-ig-wrap', '1');
                wrap.setAttribute('style', 'position: relative; max-width: 760px; margin: 15px auto;');
            }
            // canonical embed style; keep the currently fitted height so a re-open does not reload-loop
            var curH = parseFloat(f.style.height) || 672;
            var sigSq = String(f.getAttribute('style') || '').replace(/\s+/g, '');
            if (sigSq.indexOf('width:538px') === -1 || sigSq.indexOf('transform-origin') === -1) {
                f.setAttribute('style', 'border:none;overflow:hidden;width:538px;max-width:100%;height:' + Math.round(curH) + 'px;display:block;margin:0 auto;transform-origin:top left;');
                needReload = true;
            }
            if (!f.getAttribute('data-ig-auto')) { f.setAttribute('data-ig-auto', '1'); needReload = true; }
        } else if (isYt) {
            var w = f.parentNode;
            if (w && w.nodeName === 'DIV' && String(w.getAttribute('style') || '').indexOf('padding-bottom') === -1) { w.setAttribute('style', 'position: relative; padding-bottom: 56.25%; height: 0; overflow: hidden; max-width: 100%; margin: 15px 0;'); }
            if (st.indexOf('width') === -1) { f.setAttribute('style', 'position: absolute; top: 0; left: 0; width: 100%; height: 100%; border: 0;' + st); }
        } else if (isFb) {
            if (st.indexOf('max-width') === -1) { f.setAttribute('style', 'border:none;overflow:hidden;width:100%;height:400px;max-width:560px;display:block;margin:auto;' + st); needReload = true; }
        }
        if (needReload) { try { f.src = f.src; } catch (e) {} }
    }
    // ★ v4 gap-fix — Facebook ছবির এমবেডের চারপাশের বাড়তি ফাঁকা জায়গা মুছে দেয়:
    //   পুরনো wrapper-এর margin:15px → 0 করা হয় আর ছবির ঠিক আগের/পরের ফাঁকা
    //   লাইন (<p>&nbsp;</p> / <p><br></p>) মুছে যায় — পুরনো আর্টিকেল এডিটরে
    //   খুললেই গ্যাপ চলে যায়, একবার সেভ করলে সাইটেও ঠিক থাকে।
    function __igBlankPara(el) {
        if (!el || el.nodeType !== 1 || !/^p$/i.test(el.nodeName)) return false;
        try { if (el.querySelector('img,iframe,table,ul,ol,video,object')) return false; } catch (e) {}
        return !String(el.textContent || '').replace(/\s|\u00a0/g, '');
    }
    function __igTrimBlanks(anchor, dirNext) {
        var n = dirNext ? anchor.nextSibling : anchor.previousSibling;
        while (n) {
            if (n.nodeType === 3 && !String(n.nodeValue || '').replace(/\s|\u00a0/g, '')) { n = dirNext ? n.nextSibling : n.previousSibling; continue; }
            if (__igBlankPara(n)) { var keep = dirNext ? n.nextSibling : n.previousSibling; if (n.parentNode) n.parentNode.removeChild(n); n = keep; continue; }
            break;
        }
    }
    var fbw = doc.querySelectorAll('[data-fb-photo]');
    for (var gi = 0; gi < fbw.length; gi++) {
        var gwrap = fbw[gi];
        var gst = String(gwrap.getAttribute('style') || '');
        if (gst.indexOf('15px') !== -1) {
            gst = gst.replace(/margin\s*:\s*15px\s+auto/i, 'margin: 0 auto').replace(/margin\s*:\s*15px\s*0/i, 'margin: 0');
            gwrap.setAttribute('style', gst);
        }
        __igTrimBlanks(gwrap, true);
        __igTrimBlanks(gwrap, false);
    }
    // ★ ফিক্স-১ (left-align): এম্বেডের কেন্দ্রীভূত wrapper-div-এর ভেতরে আটকে থাকা
    //   লেখা (যেমন "সূত্র: site.com") বের করে এনে wrapper-এর ঠিক পরে স্বাভাবিক
    //   বাম-অ্যালাইনড অনুচ্ছেদে বসায়। লেখা wrapper-এর ভিতরে থাকলে সে সবসময়
    //   কেন্দ্রের দিকে ঠেসে থাকে — JustifyLeft-ও তাকে বায়ে নিতে পারে না।
    window.__ckUntrapTextFromEmbeds(doc);
    window.__ckTrimDocBlanks(doc);
};

// ★ এম্বেড wrapper চেনার helper: wrapper-এর ভেতরে এম্বেড (iframe/ছবি) আছে কিনা।
window.__ckNodeHasMedia = function(n) {
    if (!n) return false;
    if (n.nodeType === 1) {
        if (/^(iframe|img|video|table)$/i.test(n.nodeName)) return true;
        try { return !!n.querySelector('iframe,img,video,table'); } catch (e) { return false; }
    }
    return false;
};
window.__ckNodeHasText = function(n) {
    if (!n) return false;
    if (n.nodeType === 3) return !!String(n.nodeValue || '').replace(/\s|\u00a0/g, '');
    if (n.nodeType === 1) return !!String(n.textContent || '').replace(/\s|\u00a0/g, '');
    return false;
};

// ★ ফিক্স-১: এম্বেড wrapper-এর ভেতরে আটকে থাকা লেখা বের করে wrapper-এর ঠিক পরে
//   একটাই স্বাভাবিক বাম-অ্যালাইনড <p> বানায়। লেখা wrapper-এর ভেতরে থাকলে
//   কেন্দ্রীভূত বক্সের ঠেসে মাঝ-বরাবর দেখায় — JustifyLeft-ও বায়ে আনতে
//   পারে না (লেখা আসলে বক্সের ভেতরেই বামে বসে আছে)। লেখা বক্সের বাইরে
//   স্বাভাবিক অনুচ্ছেদে গেলে JustifyLeft/Right সবই আবার কাজ করে।
window.__ckUntrapTextFromEmbeds = function(doc) {
    if (!doc || !doc.querySelectorAll || !doc.body) return;
    var wraps = doc.querySelectorAll('div');
    for (var i = 0; i < wraps.length; i++) {
        var w = wraps[i];
        if (!w || w.nodeType !== 1) continue;
        // ভেতরে এম্বেড/মিডিয়া আছে এমন wrapper দরকার — না থাকলে এখানে কিছু বোঝার নেই
        var hasMedia = window.__ckNodeHasMedia(w);
        if (!hasMedia) continue;
        // wrapper-এর চারপাশের div-ও আসল এম্বেড-বাহক কিনা (data-* চিহ্ন বা ভেতরে iframe)
        var isEmbedWrap = false;
        try {
            isEmbedWrap = w.hasAttribute('data-ig-wrap') || w.hasAttribute('data-yt-video') ||
                          w.hasAttribute('data-fb-photo') || !!w.querySelector('iframe');
        } catch (e) { isEmbedWrap = false; }
        if (!isEmbedWrap) continue;
        // ভেতরের যে child-রা আসল এম্বেড-বক্স/মিডিয়া নয় কিন্তু লেখা আছে — সেগুলো বের করি
        try {
            var move = [];
            var kids = w.childNodes;
            for (var k = 0; k < kids.length; k++) {
                var n = kids[k];
                if (window.__ckNodeHasMedia(n)) continue;     // এম্বেড-বক্স — থাকবে
                if (!window.__ckNodeHasText(n)) continue;     // শুধু-শূন্য নোড — থাকবে না, ছুঁয়েও না
                move.push(n);
            }
            if (!move.length) continue;
            var p = doc.createElement('p');
            p.setAttribute('style', 'text-align:left;');
            for (var m = 0; m < move.length; m++) {
                // childNodes-এর নোডগুলো appendChild করলে জায়গা থেকে সরে নিজেই p-তে ঢোকে যায়
                if (move[m].nodeType === 3) { p.appendChild(doc.createTextNode(String(move[m].nodeValue || ''))); w.removeChild(move[m]); }
                else { p.appendChild(move[m]); }
            }
            w.parentNode.insertBefore(p, w.nextSibling);
        } catch (e) {}
    }
};

// ★ ফিক্স-২ (নিচের ফাঁকা জায়গা): এম্বেড বসানোর পর যেসব ফাঁকা জিনিস জমে — সব মুছে দেয়।
//   ১) প্রতিটি এম্বেড wrapper-এর ঠিক আগে/পরের ফাঁকা লাইন (<p>&nbsp;</p> / <p><br></p>)
//   ২) ভেতরে কিছুই নেই এমন মৃত wrapper-div (শুধু ফাঁকা লেখা/&nbsp; ছিল — এমবেড সরে
//      গেলে ফাঁকা বক্স রয়ে গিয়েছিল, বক্সটাই স্ক্রিনে সাদা ফাঁকা জায়গা দেখাত)
//   ৩) লেখার শেষে জমা সব ফাঁকা লাইন — এমনকি body-র একদম শেষ লাইনও
//   এটা পুরনো আর্টিকেল খুললেই চলে — একবার সেভ করলে সাইটেও ফাঁকা জায়গা যায়।
window.__ckBlankPara = function(el) {
    if (!el || el.nodeType !== 1) return false;
    if (!/^(p|div|h[1-6])$/i.test(el.nodeName)) return false;
    try { if (el.querySelector('img,iframe,table,ul,ol,video,object,embed,a')) return false; } catch (e) {}
    return !String(el.textContent || '').replace(/\s|\u00a0/g, '');
};
window.__ckTrimDocBlanks = function(doc) {
    if (!doc || !doc.body) return;
    // ১) এম্বেড wrapper-গুলোর দুপাশের ফাঁকা লাইন
    try {
        var wraps = doc.querySelectorAll('[data-ig-wrap],[data-yt-video],[data-fb-photo],div');
        for (var i = 0; i < wraps.length; i++) {
            var w = wraps[i];
            if (w.nodeType !== 1) continue;
            if (String(w.nodeName).toLowerCase() !== 'div') continue;
            var isEmbedWrap = false;
            try { isEmbedWrap = w.hasAttribute('data-ig-wrap') || w.hasAttribute('data-yt-video') || w.hasAttribute('data-fb-photo') || !!w.querySelector('iframe'); } catch (e2) {}
            if (!isEmbedWrap) continue;
            __ckTrimSiblings(w, true);
            __ckTrimSiblings(w, false);
        }
    } catch (e) {}
    // ২) মৃত wrapper-div: ভেতরে এম্বেড/ছবি/টেবিল নেই, আসল লেখাও নেই — শুধু &nbsp;/ফাঁকা
    try {
        var divs = doc.querySelectorAll('div');
        for (var d2 = 0; d2 < divs.length; d2++) {
            var dv = divs[d2];
            if (dv.nodeType !== 1) continue;
            try { if (dv.querySelector('iframe,img,table,ul,ol,video,object,embed,a')) continue; } catch (e3) {}
            if (String(dv.textContent || '').replace(/\s|\u00a0/g, '')) continue; // আসল লেখা আছে — থাক
            // খালি শুধু-ফাঁকা div — বার বার &nbsp; দিয়ে ভরা হলে সেটাও মৃত বক্স
            if (dv.parentNode) dv.parentNode.removeChild(dv);
        }
    } catch (e) {}
    // ৩) লেখার একদম শেষে জমা সব ফাঁকা লাইন — শেষ সত্যিকারের লেখা/এম্বেড পাওয়া পর্যন্ত পেছন থেকে মুছি
    try {
        var last = doc.body.lastChild;
        while (last) {
            if (last.nodeType === 3) {
                if (!String(last.nodeValue || '').replace(/\s|\u00a0/g, '')) {
                    var prev1 = last.previousSibling;
                    doc.body.removeChild(last);
                    last = prev1;
                    continue;
                }
                break;
            }
            if (window.__ckBlankPara(last)) {
                var prev2 = last.previousSibling;
                if (last.parentNode) last.parentNode.removeChild(last);
                last = prev2;
                continue;
            }
            break;
        }
    } catch (e) {}
};
function __ckTrimSiblings(anchor, dirNext) {
    var n = dirNext ? anchor.nextSibling : anchor.previousSibling;
    while (n) {
        if (n.nodeType === 3 && !String(n.nodeValue || '').replace(/\s|\u00a0/g, '')) { n = dirNext ? n.nextSibling : n.previousSibling; continue; }
        if (window.__ckBlankPara(n)) {
            var keep = dirNext ? n.nextSibling : n.previousSibling;
            if (n.parentNode) n.parentNode.removeChild(n);
            n = keep;
            continue;
        }
        break;
    }
}
window.__igFitDoc = function(doc) {
    if (!doc || !doc.defaultView || doc.defaultView.__igFit) return;
    doc.defaultView.__igFit = 1;
    doc.defaultView.addEventListener('message', function(ev) {
        if (!window.__igOkOrigin(ev.origin)) return;
        var d = ev.data;
        if (typeof d === 'string') { try { d = JSON.parse(d); } catch (e) { return; } }
        if (!d || typeof d !== 'object' || !d.details || typeof d.details !== 'object') return;
        var fs = doc.querySelectorAll('iframe[data-ig-auto]');
        for (var i = 0; i < fs.length; i++) { var w = null; try { w = fs[i].contentWindow; } catch (e) {} if (w === ev.source) { window.__igFitFrame(fs[i], d); break; } }
    });
};
// ---- Video embed settings panel (zoom + alignment) ----
// The panel lives in the admin form under the content editor. Clicking an embed inside the
// editor selects it (cross-origin iframes report focusin with the iframe as target), then
// the buttons write data-zoom (0.5-2.0) / data-align (left|center|right) on the wrapper —
// both saved with the article and honoured by the frontend scale script.
window.__igPanelState = { iframe: null, wrap: null };
window.__igIsEmbed = function(f) {
    if (!f || f.tagName !== 'IFRAME') return false;
    var src = String(f.getAttribute('src') || '');
    return /instagram\.com/.test(src) && src.indexOf('/embed') !== -1 && f.hasAttribute('data-ig-auto');
};
window.__igPanelCurScale = function() {
    var m = String((window.__igPanelState.iframe || {}).style ? window.__igPanelState.iframe.style.transform || '' : '').match(/scale\(([0-9.]+)\)/);
    return m ? parseFloat(m[1]) : 1;
};
window.__igPanelRefresh = function() {
    var st = window.__igPanelState, v = document.getElementById('igZoomVal');
    if (!st.iframe || !v) return;
    var z = parseFloat(st.wrap.getAttribute('data-zoom'));
    v.textContent = (z >= 0.5 && z <= 2) ? Math.round(z * 100) + '%' : 'Auto (' + Math.round(window.__igPanelCurScale() * 100) + '%)';
    var al = st.wrap.getAttribute('data-align') || 'center';
    ['left', 'center', 'right'].forEach(function(a) {
        var b = document.getElementById('igAl_' + a);
        if (b) { b.style.background = (a === al) ? 'var(--accent)' : '#fff'; b.style.color = (a === al) ? '#fff' : '#333'; }
    });
};
window.__igPanelSelect = function(f) {
    if (!window.__igIsEmbed(f)) return;
    window.__igPanelState = { iframe: f, wrap: f.parentNode };
    window.__igPanelDoc = f.ownerDocument;
    var w = document.getElementById('igEmbedPanelWrap');
    if (w) w.style.display = '';
    window.__igPanelRefresh();
    try {
        var d = window.__igPanelDoc, sel = document.getElementById('igEmbedSelect');
        if (d && sel) {
            var fs = d.querySelectorAll('iframe[data-ig-auto]');
            for (var j = 0; j < fs.length; j++) { if (fs[j] === f) { sel.value = String(j); break; } }
        }
    } catch (e) {}
};
window.__igPanelZoom = function(dir) {
    var st = window.__igPanelState; if (!st.iframe) return;
    var z = parseFloat(st.wrap.getAttribute('data-zoom'));
    if (!(z >= 0.5 && z <= 2)) z = window.__igPanelCurScale() || 1;
    z = Math.round((z + dir * 0.1) * 10) / 10;
    if (z < 0.5) z = 0.5; if (z > 2) z = 2;
    st.wrap.setAttribute('data-zoom', String(z));
    window.__igScaleFrame(st.iframe);
    window.__igPanelRefresh();
};
window.__igPanelAlign = function(al) {
    var st = window.__igPanelState; if (!st.iframe) return;
    st.wrap.setAttribute('data-align', al);
    window.__igScaleFrame(st.iframe);
    window.__igPanelRefresh();
};
window.__igPanelReset = function() {
    var st = window.__igPanelState; if (!st.iframe) return;
    st.wrap.removeAttribute('data-zoom');
    st.wrap.removeAttribute('data-align');
    window.__igScaleFrame(st.iframe);
    window.__igPanelRefresh();
};
window.__igPanelFromNode = function(doc, node) {
    var n = node;
    while (n && n !== doc.body) {
        if (n.getAttribute && n.getAttribute('data-ig-wrap') === '1') {
            var f = n.querySelector('iframe[data-ig-auto]');
            if (f) window.__igPanelSelect(f);
            return;
        }
        n = n.parentNode;
    }
};
// Element-level hooking: attach mousedown/dblclick DIRECTLY on each embed wrapper. Doc-level
// listeners can be silently wiped when CKEditor re-opens the editing document (setData
// round-trips), so the watch re-hooks unhooked wrappers — idempotent via an element flag.
window.__igPanelSelectFrom = function(w) {
    if (!w || !w.getAttribute || w.getAttribute('data-ig-wrap') !== '1') return;
    var f = w.querySelector('iframe[data-ig-auto]');
    if (f) window.__igPanelSelect(f);
};
window.__igPanelHookElements = function(doc) {
    if (!doc || !doc.querySelectorAll) return;
    var ws = doc.querySelectorAll('[data-ig-wrap]');
    for (var i = 0; i < ws.length; i++) {
        var w = ws[i];
        if (w.__igPanelHooked) continue;
        w.__igPanelHooked = 1;
        w.addEventListener('mousedown', function(ev) { window.__igPanelSelectFrom(ev.currentTarget); });
        w.addEventListener('dblclick', function(ev) { window.__igPanelSelectFrom(ev.currentTarget); });
    }
};
window.__igPanelBind = function(doc) {
    if (!doc || doc.__igPanelBound) return;
    doc.__igPanelBound = 1;
    doc.addEventListener('focusin', function(ev) { var t = ev.target; if (t && t.tagName === 'IFRAME') window.__igPanelSelect(t); });
    doc.addEventListener('mousedown', function(ev) { window.__igPanelFromNode(doc, ev.target); });
    doc.addEventListener('dblclick', function(ev) { window.__igPanelFromNode(doc, ev.target); });
    window.__igPanelHookElements(doc);
};
window.__igPanelMaybeShow = function(doc) {
    if (doc && doc.querySelector && doc.querySelector('iframe[data-ig-auto]')) {
        var w = document.getElementById('igEmbedPanelWrap');
        if (w) w.style.display = '';
    }
};
// Populate the panel's video dropdown (the always-working selection path — it needs no
// click detection inside the cross-origin embed, so it works in every environment).
window.__igPanelRefreshList = function(doc) {
    var sel = document.getElementById('igEmbedSelect');
    if (!sel || !doc || !doc.querySelectorAll) return;
    window.__igPanelDoc = doc;
    var fs = doc.querySelectorAll('iframe[data-ig-auto]');
    var cur = window.__igPanelState.iframe;
    var opts = '<option value="">— Select video —</option>';
    for (var i = 0; i < fs.length; i++) {
        var m = String(fs[i].getAttribute('src') || '').match(/\/(p|reel|tv)\/([A-Za-z0-9_-]+)/);
        opts += '<option value="' + i + '">Video ' + (i + 1) + (m ? ' (' + m[2] + ')' : '') + '</option>';
    }
    sel.innerHTML = opts;
    if (cur) { for (var j = 0; j < fs.length; j++) { if (fs[j] === cur) { sel.value = String(j); break; } } }
};
(function() {
    function on(id, fn) { var b = document.getElementById(id); if (b) b.addEventListener('click', function(e) { e.preventDefault(); fn(); }); }
    on('igZoomIn', function() { window.__igPanelZoom(1); });
    on('igZoomOut', function() { window.__igPanelZoom(-1); });
    on('igAl_left', function() { window.__igPanelAlign('left'); });
    on('igAl_center', function() { window.__igPanelAlign('center'); });
    on('igAl_right', function() { window.__igPanelAlign('right'); });
    on('igEmbedReset', function() { window.__igPanelReset(); });
    var sel = document.getElementById('igEmbedSelect');
    if (sel) sel.addEventListener('change', function() {
        var d = window.__igPanelDoc;
        if (!sel.value || !d || !d.querySelectorAll) return;
        var fs = d.querySelectorAll('iframe[data-ig-auto]');
        var f = fs[parseInt(sel.value, 10)];
        if (f) window.__igPanelSelect(f);
    });
})();
if (typeof CKEDITOR !== 'undefined') {
    window.__igScaleAll = function(doc) { var fs = doc.querySelectorAll('iframe[data-ig-auto]'); for (var i = 0; i < fs.length; i++) { window.__igScaleFrame(fs[i]); } };
    CKEDITOR.on('instanceReady', function(ev) {
        try {
            var __igDoc = ev.editor.document.$;
            if (window.__applyDefaultFont) window.__applyDefaultFont(ev.editor); // ★ default font apply
            if (window.__forceDefaultFontCombo) window.__forceDefaultFontCombo(ev.editor); // ★ toolbar label apply
            window.__igUpgradeScripts(ev.editor);
            window.__igRepairDoc(__igDoc); window.__igFitDoc(__igDoc); window.__igScaleAll(__igDoc);
            window.__igPanelBind(__igDoc); window.__igPanelMaybeShow(__igDoc); window.__igPanelRefreshList(__igDoc);
            if (window.__vtPopup) { try { window.__vtPopup.bind(__igDoc); } catch (x) {} } // ★ Video Tools (ভিডিও ছোট/বড়)
            if (window.__ckBindMoveDrag) { try { window.__ckBindMoveDrag(__igDoc); } catch (x) {} } // ★ v12 ড্র্যাগ-মোড সেলফ-হিল
            ev.editor.on('doubleclick', function(e) { try { window.__igPanelFromNode(ev.editor.document.$, e.data.getTarget().$); } catch (x) {} });
            ev.editor.on('afterInsertHtml', function() { try { var d2 = ev.editor.document.$; window.__igRepairDoc(d2); window.__igScaleAll(d2); window.__igPanelMaybeShow(d2); window.__igPanelRefreshList(d2); if (window.__vtPopup) { try { window.__vtPopup.bind(d2); } catch (x) {} } } catch (x) {} });
        } catch (e) {}
    });
    try { var __igEd = CKEDITOR.instances.editor1; if (__igEd) { __igEd.on('contentDom', function() { try { var __igDoc = __igEd.document.$; if (window.__applyDefaultFont) window.__applyDefaultFont(__igEd); if (window.__forceDefaultFontCombo) window.__forceDefaultFontCombo(__igEd); window.__igRepairDoc(__igDoc); window.__igFitDoc(__igDoc); window.__igScaleAll(__igDoc); window.__igPanelBind(__igDoc); window.__igPanelMaybeShow(__igDoc); window.__igPanelRefreshList(__igDoc); if (window.__vtPopup) { try { window.__vtPopup.bind(__igDoc); } catch (x) {} } if (window.__ckBindMoveDrag) { try { window.__ckBindMoveDrag(__igDoc); } catch (x) {} } } catch (e) {} }); } } catch (e) {}
    // Self-healing watch: CKEditor may swap the editing document object (setData round-trips,
    // source-mode toggles) WITHOUT firing contentDom — the panel listeners bound at startup
    // would then be dead. Every 1.5s, if the current doc is not bound yet, re-run repair +
    // scale + panel binding on it. All steps are idempotent, so this is cheap and safe.
    window.__igWatchTimer = setInterval(function() {
        try {
            var ed = CKEDITOR.instances.editor1;
            if (!ed || !ed.document || !ed.document.$) return;
            var d = ed.document.$;
            if (window.__applyDefaultFont) window.__applyDefaultFont(ed); // ★ default font self-heal
            if (window.__forceDefaultFontCombo) window.__forceDefaultFontCombo(ed); // ★ toolbar label self-heal
            window.__igPanelHookElements(d);
            if (window.__vtPopup) { try { window.__vtPopup.bind(d); } catch (x) {} } // ★ Video Tools self-heal
            if (window.__ckBindMoveDrag) { try { window.__ckBindMoveDrag(d); } catch (x) {} } // ★ v12 ড্র্যাগ-মোড সেলফ-হিল
            if (d.__igPanelBound) return;
            window.__igRepairDoc(d); window.__igFitDoc(d); window.__igScaleAll(d);
            window.__igPanelBind(d); window.__igPanelMaybeShow(d); window.__igPanelRefreshList(d);
        } catch (e) {}
    }, 1500);
}
</script>
<?php } ?>
