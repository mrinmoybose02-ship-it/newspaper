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
        //   pastefromword    -> cleaned paste from Microsoft Word
        //   NOTE: the 'iframe' plugin is deliberately NOT loaded — its dialog round-trip rewrites every
        //   inserted <iframe>: it strips the style attribute (embeds lose their width/height -> tiny
        //   players) and adds sandbox="" (blocks the player JS, so embedded videos cannot play).
        //   Without the plugin, iframes inserted via the URL inputs stay exactly as generated.
        extraPlugins: 'justify,colorbutton,font,emoji,uploadimage,copyformatting,codesnippet,mathjax,magicline,autogrow,tableresize,tableselection,tabletools,sourcedialog,colordialog,a11yhelp,liststyle,placeholder,templates,preview,print,pastefromword,computerupload,pdfupload',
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
            { name: 'insert', items: ['Image','ComputerUpload','PdfUpload','Flash','Table','HorizontalRule','Smiley','EmojiPanel','SpecialChar','PageBreak','CodeSnippet','Mathjax','Placeholder'] },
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

            panel.appendChild(body);

            hintEl = document.createElement('div');
            hintEl.style.cssText = 'padding:0 12px 8px;font-size:11px;color:var(--muted);line-height:1.5;';
            panel.appendChild(hintEl);

            document.body.appendChild(panel);
            makeDraggable();
        }

        function act(key) { // পুরনো বারের মতোই একই alignImg() অ্যাকশন
            if (typeof window.alignImg !== 'function') { setHint('সতর্কতা: alignImg() ফাংশন পাওয়া যায়নি।'); return; }
            try { window.alignImg(key); } catch (e) {}
            setTimeout(position, 60);
            setTimeout(position, 320);
        }

        function widthTarget() { // CKEditor 5-এ রিসাইজ করা ছবির প্রস্থ figure.image বহন করে
            if (!curImg) return null;
            var fig = (curImg.closest) ? curImg.closest('figure.image') : null;
            if (fig) return fig;
            return (curBox && curBox.tagName === 'FIGURE') ? curBox : curImg;
        }

        function setWidth(v) {
            if (!curImg || !curImg.isConnected) { setHint('আগে এডিটরের ছবিতে ক্লিক করুন।'); return; }
            var t = widthTarget();
            if (v === 'full') { t.style.width = '100%'; t.style.height = 'auto'; }
            else {
                var w = parseInt(v, 10);
                if (!w || w < 20) { setHint('সঠিক প্রস্থ লিখুন (কমপক্ষে 20px)।'); return; }
                t.style.width = w + 'px';
                t.style.height = 'auto';
            }
            setHint('প্রস্থ পরিবর্তিত হয়েছে।');
            setTimeout(position, 60);
            setTimeout(position, 320);
        }

        function applyWidth() { if (widthIn) setWidth(widthIn.value); }

        function position() { // প্যানেলটি সিলেক্ট করা ছবির ঠিক পাশে রাখে
            if (!panel || panel.style.display === 'none') return;
            if (!curBox || !curBox.isConnected) { hide(); return; }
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
            clearOutlines();
            curBox.style.outline = '3px solid #e11d48';
            curBox.style.outlineOffset = '2px';
            if (curImg.ownerDocument) bindDoc(curImg.ownerDocument);
            var w = Math.round(curImg.getBoundingClientRect().width);
            var nat = img.naturalWidth ? ('আসল সাইজ: ' + img.naturalWidth + '×' + img.naturalHeight + 'px') : '';
            setHint('ছবি সিলেক্ট হয়েছে — প্রদর্শনের প্রস্থ: ' + w + 'px' + (nat ? ' • ' + nat : '') + '। টুলে ক্লিক করুন; ছবির বাইরে ক্লিক বা Esc চাপলে প্যানেল বন্ধ হবে।');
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
        document.addEventListener('submit', function () { clearOutlines(); }, true);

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
        // ★ DRAG MODE: True toggle
        else if (type === 'drag') {
            var isCurrentlyDraggable = img.getAttribute('draggable') === 'true';
            if (isCurrentlyDraggable) {
                img.removeAttribute('draggable');
                img.removeStyle('outline');
                img.removeStyle('cursor');
                img.removeClass('cke_draggable_img');
                try { editor.getSelection().selectElement(img); } catch (e) {}
                alert('✓ Drag mode DISABLED');
            } else {
                editor.getSelection().selectElement(img);
                img.setAttribute('draggable', 'true');
                img.setStyle('outline', '2px dashed #C41E3A');
                img.setStyle('cursor', 'move');
                img.addClass('cke_draggable_img');
                img.on('dragstart', function(ev) {
                    try {
                        if (ev.data && ev.data.$ && ev.data.$.dataTransfer) {
                            ev.data.$.dataTransfer.setData('text/html', img.getOuterHtml());
                            ev.data.$.dataTransfer.effectAllowed = 'move';
                        }
                    } catch (e) {}
                });
                alert('✓ Drag mode ENABLED!\n\nছবির উপর মাউসের বাম বোতাম চেপে ধরে রেখে যেকোনো জায়গায় নিয়ে যান।\nআবার Drag বাটনে চাপলে disable হবে।');
            }
        }
        else {
            return;
        }

        try {
            editor.getSelection().selectElement(img);
        } catch (e) {}
        window.__selectedImg = img;
        try { editor.fire('selectionChange'); } catch (e) {}
    } catch (err) {
        alert('Picture tool failed: ' + (err && err.message ? err.message : 'unknown error'));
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
                   '</div><p>&nbsp;</p>';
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
               '</div><p>&nbsp;</p>';
    } else if (isTwitter) {
        var match = url.match(/\/status\/(\d+)/);
        if (match && match[1]) {
            var tweetId = match[1];
            html = '<div style="position: relative; max-width: 100%; margin: 15px auto; text-align: center;">' +
                   '<iframe src="https://platform.twitter.com/embed/Tweet.html?id=' + tweetId + '" style="border:none;overflow:hidden;width:100%;max-width:550px;height:400px;display:block;margin:auto;" scrolling="no" frameborder="0" allowfullscreen></iframe>' +
                   '</div><p>&nbsp;</p>';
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
                   '</div><p>&nbsp;</p>';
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
};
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
            ev.editor.on('doubleclick', function(e) { try { window.__igPanelFromNode(ev.editor.document.$, e.data.getTarget().$); } catch (x) {} });
            ev.editor.on('afterInsertHtml', function() { try { var d2 = ev.editor.document.$; window.__igRepairDoc(d2); window.__igScaleAll(d2); window.__igPanelMaybeShow(d2); window.__igPanelRefreshList(d2); } catch (x) {} });
        } catch (e) {}
    });
    try { var __igEd = CKEDITOR.instances.editor1; if (__igEd) { __igEd.on('contentDom', function() { try { var __igDoc = __igEd.document.$; if (window.__applyDefaultFont) window.__applyDefaultFont(__igEd); if (window.__forceDefaultFontCombo) window.__forceDefaultFontCombo(__igEd); window.__igRepairDoc(__igDoc); window.__igFitDoc(__igDoc); window.__igScaleAll(__igDoc); window.__igPanelBind(__igDoc); window.__igPanelMaybeShow(__igDoc); window.__igPanelRefreshList(__igDoc); } catch (e) {} }); } } catch (e) {}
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
            if (d.__igPanelBound) return;
            window.__igRepairDoc(d); window.__igFitDoc(d); window.__igScaleAll(d);
            window.__igPanelBind(d); window.__igPanelMaybeShow(d); window.__igPanelRefreshList(d);
        } catch (e) {}
    }, 1500);
}
</script>
<?php } ?>
