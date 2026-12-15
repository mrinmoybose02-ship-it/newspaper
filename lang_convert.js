// lang_convert.js — ভাষা-রূপান্তর ইঞ্জিন (ckeditor_init.php থেকে আলাদা করা ফাইল)
// -------------------------------------------------------------
// English → Bengali তালিকা সহ সব ভাষা-কোড এখন এই এক ফাইলে:
//   ১) বাংলিশ → বাংলা (অফলাইন) — প্রচলিত শব্দের অভিধান (__LC_DICT),
//      নাম/দেশ/ব্র্যান্ডের অভিধান (__LC_NAMES) + উচ্চারণ-নিয়ম → window.__lat2bn
//   ২) বাংলা → বাংলিশ (অফলাইন) → window.__bn2lat
//   ৩) ইংরেজি ↔ বাংলা অনুবাদ-সেবা (গুগল অনুবাদ, ইন্টারনেট লাগে) → window.__langTranslate
//      (MyMemory বাদ — ফ্রি এন্ডপয়েন্টই চলে; __LC_TR.googleKey বসালে অফিশিয়াল API)
//   ৪) বাংলিশ → বাংলা গুগল-টাইপিং (গুগল ইনপুট টুলস, ইন্টারনেট লাগে) → window.__googleTyping
//   ৫) এক ক্লিকে ভাষা বদল — সবুজ "A↔অ" বাটনের কাজ → window.__langQuick
//
// লিংক: ckeditor_init.php এই ফাইলটা <script src="lang_convert.js"> দিয়ে লোড
// করে — তাই এই ফাইলটা admin_dashboard.php-র একই ফোল্ডারে রাখতে হবে
// (ckeditor_init.php যেখানে, এটাও সেখানে)।
//
// নতুন শব্দ/নাম যোগ করতে হলে শুধু নিচের __LC_DICT বা __LC_NAMES তালিকায়
// লাইন যোগ করুন — ckeditor_init.php ছোঁয়ার দরকার নেই।
// অনুবাদ/টাইপিং-সেবার সেটিং (গুগল API কী, বাংলিশ ইঞ্জিন বাছাই) — নিচের __LC_TR অংশে।
// -------------------------------------------------------------
// ---------- ইঞ্জিন ১: বাংলিশ → বাংলা (অফলাইন) ----------
// প্রচলিত শব্দের নির্ভুল বানান আগে অভিধান থেকেই মেলানো হয়; বাকি শব্দ
// উচ্চারণ-ভিত্তিক হরফ-নিয়মে সাজানো হয় (১০০% নিখুঁত নয় — তাই ফলাফল
// তাই ফলাফল Ctrl+Z দিয়ে ফেরানোর সুযোগ রাখা হয়েছে)।
var __LC_DICT = {
    'e': 'এই', 'ei': 'এই', 'eta': 'একটা', 'ota': 'ওটা', 'oida': 'ওইটা', 'oita': 'ওইটা',
    'edera': 'এদের', 'eder': 'এদের', 'odera': 'ওদের', 'oder': 'ওদের', 'oi': 'ওই', 'ora': 'ওরা',
    'oidera': 'ওইদের', 'okhane': 'ওখানে', 'oikhane': 'ওইখানে', 'oivabe': 'ওইভাবে',
    'ami': 'আমি', 'amake': 'আমাকে', 'amader': 'আমাদের', 'amra': 'আমরা',
    'apni': 'আপনি', 'apnar': 'আপনার', 'apnake': 'আপনাকে', 'apnara': 'আপনারা', 'apnadere': 'আপনাদের', 'apnader': 'আপনাদের',
    'tumi': 'তুমি', 'tumake': 'তোমাকে', 'tomake': 'তোমাকে', 'tomar': 'তোমার', 'tumar': 'তুমার', 'tomra': 'তোমরা', 'tomader': 'তোমাদের',
    'tui': 'তুই', 'tor': 'তোর', 'toke': 'তোকে', 'toder': 'তোদের',
    'se': 'সে', 'tar': 'তার', 'take': 'তাকে', 'tara': 'তারা', 'tader': 'তাদের', 'tahole': 'তাহলে',
    'ke': 'কে', 'keno': 'কেন', 'ki': 'কি', 'kon': 'কোন', 'kono': 'কোনো', 'kokhon': 'কখন', 'kothay': 'কোথায়',
    'kibhabe': 'কিভাবে', 'kemon': 'কেমন', 'koto': 'কত', 'koyta': 'কয়টা', 'kotobar': 'কতবার', 'kotokhon': 'কতক্ষণ',
    'ekhon': 'এখন', 'ekhane': 'এখানে', 'ekta': 'একটা', 'ekti': 'একটি', 'ekbar': 'একবার', 'ek': 'এক',
    'dui': 'দুই', 'duita': 'দুইটা', 'duti': 'দুইটি', 'tin': 'তিন', 'tinta': 'তিনটা', 'char': 'চার', 'charta': 'চারটা',
    'panch': 'পাঁচ', 'sat': 'সাত', 'aath': 'আট', 'choy': 'ছয়', 'choi': 'ছয়', 'noy': 'নয়', 'dosh': 'দশ', 'egaro': 'এগারো',
    'khub': 'খুব', 'onek': 'অনেক', 'beshi': 'বেশি', 'kom': 'কম', 'bhalo': 'ভালো', 'valo': 'ভালো',
    'bhalobashi': 'ভালোবাসি', 'bhalobasa': 'ভালোবাসা', 'kharap': 'খারাপ', 'boro': 'বড়', 'choto': 'ছোট',
    'notun': 'নতুন', 'purano': 'পুরনো', 'sotti': 'সত্যি', 'sotyi': 'সত্যি', 'asol': 'আসল',
    'o': 'ও', 'oo': 'ও', 'u': 'উ', 'ar': 'আর', 'aro': 'আরো', 'ebong': 'এবং', 'kintu': 'কিন্তু', 'tobe': 'তবে',
    'jodi': 'যদি', 'tokhon': 'তখন', 'tarpor': 'তারপর', 'erpor': 'এরপর', 'pore': 'পরে', 'porer': 'পরের', 'abar': 'আবার',
    'sathe': 'সাথে', 'shathe': 'সাথে', 'shonge': 'সঙ্গে', 'songe': 'সঙ্গে', 'ektu': 'একটু',
    'nije': 'নিজে', 'nijer': 'নিজের', 'onno': 'অন্য', 'hoyto': 'হয়তো', 'hoito': 'হয়তো',
    'obossoi': 'অবশ্যই', 'obosshoi': 'অবশ্যই', 'matro': 'মাত্র', 'shudhu': 'শুধু', 'shudhumatro': 'শুধুমাত্র',
    'obdhi': 'পর্যন্ত', 'porjonto': 'পর্যন্ত', 'prothom': 'প্রথম', 'prothome': 'প্রথমে',
    'na': 'না', 'nah': 'না', 'ba': 'বা', 'to': 'তো', 'ebar': 'এবার', 'gulo': 'গুলো', 'tuku': 'টুকু',
    'ache': 'আছে', 'achi': 'আছি', 'acho': 'আছ', 'achho': 'আছ', 'achen': 'আছেন', 'achhen': 'আছেন',
    'nai': 'নেই', 'nei': 'নেই', 'hobe': 'হবে', 'hole': 'হলে', 'holo': 'হলো', 'hoye': 'হয়ে',
    'hoyeche': 'হয়েছে', 'hoyechhe': 'হয়েছে', 'chilo': 'ছিল', 'chhilo': 'ছিল',
    'thake': 'থাকে', 'thakbe': 'থাকবে', 'thakle': 'থাকলে', 'thaken': 'থাকেন',
    'dilam': 'দিলাম', 'diye': 'দিয়ে', 'diyeche': 'দিয়েছে', 'diyechhe': 'দিয়েছে', 'disen': 'দিয়েছেন', 'dite': 'দিতে', 'den': 'দেন',
    'kore': 'করে', 'koren': 'করেন', 'korbo': 'করবো', 'korlam': 'করলাম', 'korte': 'করতে',
    'koreche': 'করেছে', 'korechhe': 'করেছে', 'korchi': 'করছি', 'korchhi': 'করছি', 'kora': 'করা',
    'dekha': 'দেখা', 'dekhe': 'দেখে', 'dekhte': 'দেখতে', 'dekhechi': 'দেখেছি', 'dekhechhi': 'দেখেছি',
    'dekhlam': 'দেখলাম', 'dekhabo': 'দেখাবো', 'dekho': 'দেখো', 'dekhoon': 'দেখুন', 'dekhen': 'দেখেন',
    'bole': 'বলে', 'bolen': 'বলেন', 'bolo': 'বলো', 'bola': 'বলা', 'bolchhe': 'বলছে', 'bolchhi': 'বলছি',
    'jai': 'যাই', 'jabo': 'যাবো', 'gelam': 'গেলাম', 'gele': 'গেলে', 'giye': 'গিয়ে', 'giyeche': 'গিয়েছে',
    'asha': 'আসা', 'ashe': 'আসে', 'ashbo': 'আসবো', 'ashbe': 'আসবে', 'ashlam': 'আসলাম', 'ashen': 'আসেন',
    'ashche': 'আসছে', 'ashchhe': 'আসছে', 'ashte': 'আসতে',
    'dewa': 'দেওয়া', 'deya': 'দেওয়া', 'deowa': 'দেওয়া', 'newa': 'নেওয়া', 'neya': 'নেওয়া', 'neowa': 'নেওয়া',
    'niye': 'নিয়ে', 'niyeche': 'নিয়েছে', 'niyechhe': 'নিয়েছে',
    'khaowa': 'খাওয়া', 'khawa': 'খাওয়া', 'khai': 'খাই', 'khete': 'খেতে', 'kheye': 'খেয়ে', 'khaye': 'খায়',
    'khabo': 'খাবো', 'khabar': 'খাবার', 'kheyeche': 'খেয়েছে',
    'jan': 'জান', 'jane': 'জানে', 'jano': 'জানো', 'janina': 'জানি না', 'janchhe': 'জানছে',
    'aj': 'আজ', 'ajke': 'আজকে', 'ajker': 'আজকের', 'kal': 'কাল', 'kalke': 'কালকে', 'age': 'আগে', 'ager': 'আগের',
    'shomoy': 'সময়', 'somoy': 'সময়', 'din': 'দিন', 'dine': 'দিনে', 'rat': 'রাত', 'rate': 'রাতে',
    'shokal': 'সকাল', 'bikal': 'বিকাল', 'mash': 'মাস', 'masher': 'মাসের', 'mashe': 'মাসে',
    'bachor': 'বছর', 'bochor': 'বছর', 'bochore': 'বছরে', 'bachore': 'বছরে', 'sal': 'সাল', 'bar': 'বার', 'bare': 'বারে',
    'taka': 'টাকা', 'dam': 'দাম', 'damer': 'দামের', 'bazar': 'বাজার', 'bajar': 'বাজার', 'bazare': 'বাজারে',
    'dokan': 'দোকান', 'dokane': 'দোকানে', 'shohor': 'শহর', 'shohore': 'শহরে', 'shohorer': 'শহরের',
    'gram': 'গ্রাম', 'grame': 'গ্রামে', 'gramer': 'গ্রামের',
    'manush': 'মানুষ', 'manusher': 'মানুষের', 'chele': 'ছেলে', 'chhele': 'ছেলে',
    'meye': 'মেয়ে', 'meyer': 'মেয়ের', 'meyera': 'মেয়েরা', 'baba': 'বাবা', 'ma': 'মা', 'maa': 'মা',
    'didi': 'দিদি', 'dada': 'দাদা', 'bhai': 'ভাই',
    'kotha': 'কথা', 'kothao': 'কোথাও', 'khobor': 'খবর', 'khabor': 'খবর', 'khoborer': 'খবরের', 'khobore': 'খবরে',
    'sambad': 'সংবাদ', 'shangbad': 'সংবাদ', 'sangbad': 'সংবাদ', 'boi': 'বই',
    'bari': 'বাড়ি', 'barite': 'বাড়িতে', 'barir': 'বাড়ির', 'ghor': 'ঘর', 'ghore': 'ঘরে',
    'kaj': 'কাজ', 'kaje': 'কাজে', 'kajer': 'কাজের', 'chakri': 'চাকরি', 'chakrir': 'চাকরির',
    'porikkha': 'পরীক্ষা', 'shikkha': 'শিক্ষা', 'shikkhito': 'শিক্ষিত', 'shikkhok': 'শিক্ষক',
    'lekha': 'লেখা', 'likhe': 'লিখে', 'lekhok': 'লেখক', 'lekhika': 'লেখিকা',
    'jibon': 'জীবন', 'jibone': 'জীবনে', 'desh': 'দেশ', 'deshe': 'দেশে', 'desher': 'দেশের',
    'shonar': 'সোনার', 'bangladesh': 'বাংলাদেশ', 'shongshod': 'সংসদ', 'songshod': 'সংসদ',
    'shongskriti': 'সংস্কৃতি', 'songskriti': 'সংস্কৃতি', 'shorkar': 'সরকার', 'sorkar': 'সরকার',
    'sorkari': 'সরকারি', 'shorkari': 'সরকারি', 'neto': 'নেতা', 'dol': 'দল', 'vote': 'ভোট',
    'mon': 'মন', 'mone': 'মনে', 'moner': 'মনের', 'hridoy': 'হৃদয়', 'buk': 'বুক',
    'chokh': 'চোখ', 'chokhe': 'চোখে', 'haat': 'হাত', 'haate': 'হাতে', 'matha': 'মাথা', 'mukh': 'মুখ', 'mukhe': 'মুখে', 'kan': 'কান',
    'pani': 'পানি', 'bhat': 'ভাত', 'mach': 'মাছ', 'mache': 'মাছে', 'machher': 'মাছের',
    'dudh': 'দুধ', 'dudher': 'দুধের', 'dim': 'ডিম', 'dimer': 'ডিমের', 'chini': 'চিনি', 'lobon': 'লবণ',
    'torkari': 'তরকারি', 'shak': 'শাক', 'roti': 'রুটি', 'luchi': 'লুচি', 'porota': 'পরোটা', 'parota': 'পরোটা',
    'mangsho': 'মাংস', 'goru': 'গরু', 'murgi': 'মুরগি', 'bagh': 'বাঘ',
    'shorir': 'শরীর', 'sorir': 'শরীর', 'betha': 'ব্যথা', 'byatha': 'ব্যথা',
    'rog': 'রোগ', 'roge': 'রোগে', 'roger': 'রোগের', 'daktar': 'ডাক্তার', 'osukh': 'অসুখ',
    'shastho': 'স্বাস্থ্য', 'shasto': 'স্বাস্থ্য', 'hospital': 'হাসপাতাল',
    'dhonnobad': 'ধন্যবাদ', 'dhanyabad': 'ধন্যবাদ',
    'hawa': 'হাওয়া', 'haowa': 'হাওয়া', 'brishti': 'বৃষ্টি', 'bristi': 'বৃষ্টি',
    'surjo': 'সূর্য', 'chad': 'চাঁদ', 'chand': 'চাঁদ', 'nil': 'নীল', 'lal': 'লাল', 'shada': 'সাদা', 'kalo': 'কালো',
    'shohid': 'শহীদ', 'shohider': 'শহীদের', 'shongram': 'সংগ্রাম', 'juddho': 'যুদ্ধ', 'juddher': 'যুদ্ধের',
    'shadhinota': 'স্বাধীনতা', 'shadhin': 'স্বাধীন', 'bir': 'বীর', 'ekush': 'একুশ', 'prithibi': 'পৃথিবী',
    'karon': 'কারণ', 'karone': 'কারণে', 'jonne': 'জন্য', 'jonno': 'জন্য',
    'obostha': 'অবস্থা', 'obosthay': 'অবস্থায়',
    'kache': 'কাছে', 'kachhe': 'কাছে', 'dure': 'দূরে', 'dur': 'দূর', 'baire': 'বাইরে',
    'bhitore': 'ভিতরে', 'vitore': 'ভিতরে', 'upore': 'উপরে', 'upor': 'উপর', 'niche': 'নিচে',
    'pashe': 'পাশে', 'pashapashi': 'পাশাপাশি', 'shamne': 'সামনে', 'samne': 'সামনে', 'pichone': 'পিছনে', 'pichhone': 'পিছনে',
    'shuru': 'শুরু', 'shurute': 'শুরুতে', 'shesh': 'শেষ', 'sheshe': 'শেষে', 'shesher': 'শেষের',
    'bandho': 'বন্ধ', 'kormo': 'কর্ম', 'dhormo': 'ধর্ম', 'jontro': 'যন্ত্র', 'school': 'স্কুল',
    'chhatro': 'ছাত্র', 'chhatra': 'ছাত্র', 'iccha': 'ইচ্ছা',
    'chaowa': 'চাওয়া', 'chawa': 'চাওয়া', 'chao': 'চাও', 'chay': 'চায়', 'chahi': 'চাই', 'chaite': 'চাইতে',
    'pora': 'পড়া', 'shuno': 'শুনো', 'shunbo': 'শুনবো',
    'theke': 'থেকে', 'shundor': 'সুন্দর', 'sundor': 'সুন্দর', 'keu': 'কেউ', 'chara': 'ছাড়া',
    'ebhabe': 'এভাবে', 'evabe': 'এভাবে', 'hbe': 'হবে', 'kinbo': 'কিনবো', 'kinte': 'কিনতে', 'kini': 'কিনি',
    'bangla': 'বাংলা'
};

// ---------- নাম-অভিধান (v17): ইংরেজি নাম/দেশ/শহর/ব্র্যান্ডের প্রচলিত বাংলা
// বানান — উচ্চারণ-নিয়মে নাম ভুল হয়ে যায় (John → *জোহ্ন*, Dhaka → *ধাকা*),
// তাই শব্দের হরফ-নিয়মে যাওয়ার আগেই এই অভিধান দেখা হয় ----------
var __LC_NAMES = {
    'john': 'জন', 'smith': 'স্মিথ', 'michael': 'মাইকেল', 'david': 'ডেভিড',
    'james': 'জেমস', 'robert': 'রবার্ট', 'william': 'উইলিয়াম', 'richard': 'রিচার্ড',
    'thomas': 'টমাস', 'charles': 'চার্লস', 'christopher': 'ক্রিস্টোফার', 'daniel': 'ড্যানিয়েল',
    'matthew': 'ম্যাথু', 'anthony': 'অ্যান্থনি', 'mark': 'মার্ক', 'donald': 'ডোনাল্ড',
    'steven': 'স্টিভেন', 'stephen': 'স্টিফেন', 'paul': 'পল', 'andrew': 'অ্যান্ড্রু',
    'joshua': 'জোশুয়া', 'kevin': 'কেভিন', 'brian': 'ব্রায়ান', 'george': 'জর্জ',
    'edward': 'এডওয়ার্ড', 'ronald': 'রোনাল্ড', 'timothy': 'টিমোথি', 'jason': 'জেসন',
    'jeffrey': 'জেফ্রি', 'ryan': 'রায়ান', 'jacob': 'জ্যাকব', 'gary': 'গ্যারি',
    'nicholas': 'নিকোলাস', 'eric': 'এরিক', 'jonathan': 'জোনাথন', 'larry': 'ল্যারি',
    'justin': 'জাস্টিন', 'scott': 'স্কট', 'brandon': 'ব্র্যান্ডন', 'benjamin': 'বেঞ্জামিন',
    'samuel': 'স্যামুয়েল', 'gregory': 'গ্রেগরি', 'frank': 'ফ্র্যাংক', 'alexander': 'আলেকজান্ডার',
    'raymond': 'রেমন্ড', 'patrick': 'প্যাট্রিক', 'jack': 'জ্যাক', 'dennis': 'ডেনিস',
    'jerry': 'জেরি', 'tyler': 'টাইলার', 'aaron': 'অ্যারন', 'adam': 'অ্যাডাম',
    'nathan': 'নাথান', 'henry': 'হেনরি', 'douglas': 'ডগলাস', 'peter': 'পিটার',
    'kyle': 'কাইল', 'walter': 'ওয়াল্টার', 'ethan': 'ইথান', 'jeremy': 'জেরেমি',
    'harold': 'হ্যারোল্ড', 'keith': 'কিথ', 'christian': 'ক্রিস্টিয়ান', 'noah': 'নোয়া',
    'gerald': 'জেরাল্ড', 'carl': 'কার্ল', 'terry': 'টেরি', 'sean': 'শন',
    'arthur': 'আর্থার', 'austin': 'অস্টিন', 'lawrence': 'লরেন্স', 'jesse': 'জেসি',
    'dylan': 'ডিলান', 'joe': 'জো', 'jordan': 'জর্ডান', 'billy': 'বিলি',
    'bruce': 'ব্রুস', 'albert': 'আলবার্ট', 'willie': 'উইলি', 'gabriel': 'গ্যাব্রিয়েল',
    'logan': 'লোগান', 'alan': 'অ্যালান', 'wayne': 'ওয়েন', 'ralph': 'রাল্ফ',
    'randy': 'র্যান্ডি', 'vincent': 'ভিনসেন্ট', 'russell': 'রাসেল', 'louis': 'লুইস',
    'bobby': 'ববি', 'philip': 'ফিলিপ', 'johnny': 'জনি', 'liam': 'লিয়াম',
    'oliver': 'অলিভার', 'lucas': 'লুকাস', 'mason': 'মেইসন', 'alex': 'অ্যালেক্স',
    'ahmed': 'আহমেদ', 'ahmad': 'আহমদ', 'omar': 'ওমার', 'ali': 'আলি',
    'hassan': 'হাসান', 'hasan': 'হাসান', 'hussain': 'হুসাইন', 'ibrahim': 'ইব্রাহিম',
    'yusuf': 'ইউসুফ', 'ismail': 'ইসমাইল', 'muhammad': 'মুহাম্মদ', 'mohammed': 'মোহাম্মদ',
    'mohammad': 'মোহাম্মদ', 'karim': 'করিম', 'rahim': 'রহিম', 'rafiq': 'রফিক',
    'kabir': 'কবির', 'jamal': 'জামাল', 'salman': 'সালমান', 'arif': 'আরিফ',
    'asif': 'আসিফ', 'mahmud': 'মাহমুদ', 'mamun': 'মামুন', 'ashraful': 'আশরাফুল',
    'mustafa': 'মুস্তফা', 'mostafa': 'মোস্তফা', 'riyad': 'রিয়াদ', 'sajib': 'সজিব',
    'rakib': 'রাকিব', 'rony': 'রনি', 'sohel': 'সোহেল', 'sumon': 'সুমন',
    'ripon': 'রিপন', 'tanvir': 'তানভীর', 'mahin': 'মাহিন', 'saif': 'সাইফ',
    'habib': 'হাবিব', 'rahman': 'রহমান', 'mary': 'মেরি', 'patricia': 'প্যাট্রিসিয়া',
    'jennifer': 'জেনিফার', 'elizabeth': 'এলিজাবেথ', 'linda': 'লিন্ডা', 'barbara': 'বারবারা',
    'susan': 'সুসান', 'jessica': 'জেসিকা', 'sarah': 'সারা', 'karen': 'কারেন',
    'nancy': 'ন্যান্সি', 'lisa': 'লিসা', 'betty': 'বেটি', 'margaret': 'মার্গারেট',
    'sandra': 'সান্ড্রা', 'ashley': 'অ্যাশলি', 'emily': 'এমিলি', 'donna': 'ডোনা',
    'michelle': 'মিশেল', 'amanda': 'আমান্ডা', 'melissa': 'মেলিসা', 'deborah': 'ডেবোরা',
    'stephanie': 'স্টেফানি', 'rebecca': 'রেবেকা', 'sharon': 'শ্যারন', 'laura': 'লরা',
    'cynthia': 'সিন্থিয়া', 'amy': 'এমি', 'angela': 'অ্যাঞ্জেলা', 'anna': 'আনা',
    'pamela': 'পামেলা', 'emma': 'এমা', 'nicole': 'নিকোল', 'helen': 'হেলেন',
    'samantha': 'সামান্থা', 'katherine': 'ক্যাথরিন', 'christine': 'ক্রিস্টিন', 'rachel': 'রেচেল',
    'janet': 'জ্যানেট', 'maria': 'মারিয়া', 'heather': 'হেদার', 'julie': 'জুলি',
    'joyce': 'জয়েস', 'victoria': 'ভিক্টোরিয়া', 'olivia': 'অলিভিয়া', 'kelly': 'কেলি',
    'lauren': 'লরেন', 'joan': 'জোয়ান', 'evelyn': 'এভলিন', 'judith': 'জুডিথ',
    'megan': 'মেগান', 'andrea': 'অ্যান্ড্রিয়া', 'cheryl': 'শেরিল', 'hannah': 'হানা',
    'sophia': 'সোফিয়া', 'isabella': 'ইসাবেলা', 'charlotte': 'শার্লট', 'mia': 'মিয়া',
    'lily': 'লিলি', 'alice': 'অ্যালিস', 'diana': 'ডায়ানা', 'fatima': 'ফাতিমা',
    'ayesha': 'আয়েশা', 'aisha': 'আয়েশা', 'khadija': 'খাদিজা', 'nusrat': 'নুসরাত',
    'priya': 'প্রিয়া', 'priyanka': 'প্রিয়ঙ্কা', 'urmi': 'উর্মি', 'rina': 'রিনা',
    'america': 'আমেরিকা', 'england': 'ইংল্যান্ড', 'britain': 'ব্রিটেন', 'france': 'ফ্রান্স',
    'germany': 'জার্মানি', 'italy': 'ইতালি', 'spain': 'স্পেন', 'portugal': 'পর্তুগাল',
    'netherlands': 'নেদারল্যান্ডস', 'holland': 'হল্যান্ড', 'belgium': 'বেলজিয়াম', 'switzerland': 'সুইজারল্যান্ড',
    'sweden': 'সুইডেন', 'norway': 'নরওয়ে', 'denmark': 'ডেনমার্ক', 'finland': 'ফিনল্যান্ড',
    'iceland': 'আইসল্যান্ড', 'ireland': 'আয়ারল্যান্ড', 'poland': 'পোল্যান্ড', 'austria': 'অস্ট্রিয়া',
    'hungary': 'হাঙ্গেরি', 'greece': 'গ্রিস', 'turkey': 'তুরস্ক', 'russia': 'রাশিয়া',
    'ukraine': 'ইউক্রেন', 'belarus': 'বেলারুশ', 'kazakhstan': 'কাজাখস্তান', 'afghanistan': 'আফগানিস্তান',
    'uzbekistan': 'উজবেকিস্তান', 'iran': 'ইরান', 'iraq': 'ইরাক', 'syria': 'সিরিয়া',
    'lebanon': 'লেবানন', 'israel': 'ইসরায়েল', 'palestine': 'ফিলিস্তিন', 'yemen': 'ইয়েমেন',
    'oman': 'ওমান', 'kuwait': 'কুয়েত', 'bahrain': 'বাহরাইন', 'qatar': 'কাতার',
    'saudi': 'সৌদি', 'egypt': 'মিসর', 'sudan': 'সুদান', 'libya': 'লিবিয়া',
    'tunisia': 'তিউনিসিয়া', 'algeria': 'আলজেরিয়া', 'morocco': 'মরোক্কো', 'ethiopia': 'ইথিওপিয়া',
    'somalia': 'সোমালিয়া', 'china': 'চীন', 'japan': 'জাপান', 'korea': 'কোরিয়া',
    'mongolia': 'মঙ্গোলিয়া', 'vietnam': 'ভিয়েতনাম', 'thailand': 'থাইল্যান্ড', 'malaysia': 'মালয়েশিয়া',
    'indonesia': 'ইন্দোনেশিয়া', 'philippines': 'ফিলিপাইন', 'brunei': 'ব্রুনাই', 'myanmar': 'মিয়ানমার',
    'bhutan': 'ভুটান', 'nepal': 'নেপাল', 'srilanka': 'শ্রীলঙ্কা', 'maldives': 'মালদ্বীপ',
    'india': 'ভারত', 'australia': 'অস্ট্রেলিয়া', 'newzealand': 'নিউজিল্যান্ড', 'canada': 'কানাডা',
    'mexico': 'মেক্সিকো', 'brazil': 'ব্রাজিল', 'argentina': 'আর্জেন্টিনা', 'colombia': 'কলম্বিয়া',
    'chile': 'চিলি', 'peru': 'পেরু', 'africa': 'আফ্রিকা', 'europe': 'ইউরোপ',
    'asia': 'এশিয়া', 'dhaka': 'ঢাকা', 'sylhet': 'সিলেট', 'khulna': 'খুলনা',
    'rajshahi': 'রাজশাহী', 'barisal': 'বরিশাল', 'barishal': 'বরিশাল', 'rangpur': 'রংপুর',
    'mymensingh': 'ময়মনসিংহ', 'chittagong': 'চট্টগ্রাম', 'chattogram': 'চট্টগ্রাম', 'comilla': 'কুমিল্লা',
    'cumilla': 'কুমিল্লা', 'bogura': 'বগুড়া', 'tangail': 'টাঙ্গাইল', 'kolkata': 'কলকাতা',
    'delhi': 'দিল্লি', 'mumbai': 'মুম্বাই', 'chennai': 'চেন্নাই', 'karachi': 'করাচি',
    'lahore': 'লাহোর', 'islamabad': 'ইসলামাবাদ', 'kabul': 'কাবুল', 'kathmandu': 'কাঠমান্ডু',
    'colombo': 'কলম্বো', 'london': 'লন্ডন', 'paris': 'প্যারিস', 'berlin': 'বার্লিন',
    'munich': 'মিউনিখ', 'rome': 'রোম', 'madrid': 'মাদ্রিদ', 'moscow': 'মস্কো',
    'vienna': 'ভিয়েনা', 'amsterdam': 'অ্যামস্টারডাম', 'zurich': 'জুরিখ', 'stockholm': 'স্টকহোম',
    'oslo': 'অসলো', 'copenhagen': 'কোপেনহেগেন', 'dublin': 'ডাবলিন', 'lisbon': 'লিসবন',
    'athens': 'এথেন্স', 'warsaw': 'ওয়ারশ', 'prague': 'প্রাগ', 'budapest': 'বুদাপেস্ট',
    'york': 'ইয়র্ক', 'washington': 'ওয়াশিংটন', 'boston': 'বস্টন', 'chicago': 'শিকাগো',
    'houston': 'হিউস্টন', 'dallas': 'ডালাস', 'atlanta': 'আটলান্টা', 'detroit': 'ডেট্রয়েট',
    'seattle': 'সিয়াটল', 'denver': 'ডেনভার', 'miami': 'মায়ামি', 'orlando': 'অরল্যান্ডো',
    'vegas': 'ভেগাস', 'hollywood': 'হলিউড', 'california': 'ক্যালিফোর্নিয়া', 'texas': 'টেক্সাস',
    'florida': 'ফ্লোরিডা', 'toronto': 'টরন্টো', 'vancouver': 'ভ্যাঙ্কুভার', 'sydney': 'সিডনি',
    'melbourne': 'মেলবোর্ন', 'tokyo': 'টোকিও', 'beijing': 'বেইজিং', 'shanghai': 'সাংহাই',
    'hongkong': 'হংকং', 'hong': 'হং', 'kong': 'কং', 'seoul': 'সিউল',
    'taipei': 'তাইপেই', 'bangkok': 'ব্যাংকক', 'singapore': 'সিঙ্গাপুর', 'kualalumpur': 'কুয়ালালামপুর',
    'jakarta': 'জাকার্তা', 'manila': 'ম্যানিলা', 'hanoi': 'হ্যানয়', 'dubai': 'দুবাই',
    'doha': 'দোহা', 'riyadh': 'রিয়াদ', 'jeddah': 'জেদ্দা', 'mecca': 'মক্কা',
    'madina': 'মদিনা', 'medina': 'মদিনা', 'abudhabi': 'আবুধাবি', 'tehran': 'তেহরান',
    'baghdad': 'বাগদাদ', 'damascus': 'দামেস্ক', 'amman': 'আম্মান', 'beirut': 'বৈরুত',
    'jerusalem': 'জেরুজালেম', 'istanbul': 'ইস্তাম্বুল', 'ankara': 'আঙ্কারা', 'cairo': 'কায়রো',
    'nairobi': 'নাইরোবি', 'lagos': 'লাগোস', 'johannesburg': 'জোহানেসবার্গ', 'newyork': 'নিউইয়র্ক',
    'new': 'নিউ', 'zealand': 'জিল্যান্ড', 'trump': 'ট্রাম্প', 'biden': 'বাইডেন',
    'obama': 'ওবামা', 'putin': 'পুতিন', 'modi': 'মোদি', 'hasina': 'হাসিনা',
    'khaleda': 'খালেদা', 'gandhi': 'গান্ধী', 'mandela': 'ম্যান্ডেলা', 'hitler': 'হিটলার',
    'napoleon': 'নেপোলিয়ন', 'shakespeare': 'শেক্সপিয়র', 'newton': 'নিউটন', 'einstein': 'আইনস্টাইন',
    'darwin': 'ডারউইন', 'tesla': 'টেসলা', 'edison': 'এডিসন', 'marx': 'মার্কস',
    'lenin': 'লেনিন', 'stalin': 'স্তালিন', 'mao': 'মাও', 'jinnah': 'জিন্নাহ',
    'churchill': 'চার্চিল', 'kennedy': 'কেনেডি', 'lincoln': 'লিংকন', 'clinton': 'ক্লিনটন',
    'bush': 'বুশ', 'blair': 'ব্লেয়ার', 'erdogan': 'এরদোয়ান', 'macron': 'মাক্রো',
    'merkel': 'মের্কেল', 'messi': 'মেসি', 'ronaldo': 'রোনালদো', 'neymar': 'নেইমার',
    'pele': 'পেলে', 'maradona': 'মারাদোনা', 'beckham': 'বেকহ্যাম', 'kohli': 'কোহলি',
    'tendulkar': 'টেন্ডুলকার', 'federer': 'ফেডারের', 'nadal': 'নাদাল', 'facebook': 'ফেসবুক',
    'google': 'গুগল', 'youtube': 'ইউটিউব', 'twitter': 'টুইটার', 'whatsapp': 'হোয়াটসঅ্যাপ',
    'instagram': 'ইনস্টাগ্রাম', 'linkedin': 'লিংকডইন', 'tiktok': 'টিকটক', 'snapchat': 'স্ন্যাপচ্যাট',
    'telegram': 'টেলিগ্রাম', 'messenger': 'মেসেঞ্জার', 'viber': 'ভাইবার', 'imo': 'ইমো',
    'zoom': 'জুম', 'skype': 'স্কাইপ', 'gmail': 'জিমেইল', 'email': 'ইমেইল',
    'website': 'ওয়েবসাইট', 'iphone': 'আইফোন', 'ipad': 'আইপ্যাড', 'android': 'অ্যান্ড্রয়েড',
    'windows': 'উইন্ডোজ', 'microsoft': 'মাইক্রোসফট', 'apple': 'অ্যাপল', 'samsung': 'স্যামসাং',
    'nokia': 'নোকিয়া', 'sony': 'সনি', 'huawei': 'হুয়াওয়ে', 'xiaomi': 'শাওমি',
    'oppo': 'অপ্পো', 'vivo': 'ভিভো', 'oneplus': 'ওয়ানপ্লাস', 'lenovo': 'লেনোভো',
    'dell': 'ডেল', 'asus': 'আসুস', 'acer': 'এসার', 'intel': 'ইনটেল',
    'nvidia': 'এনভিডিয়া', 'playstation': 'প্লেস্টেশন', 'xbox': 'এক্সবক্স', 'nintendo': 'নিন্টেন্ডো',
    'netflix': 'নেটফ্লিক্স', 'amazon': 'আমাজন', 'ebay': 'ইবে', 'paypal': 'পেপাল',
    'photoshop': 'ফটোশপ', 'illustrator': 'ইলাস্ট্রেটর', 'chrome': 'ক্রোম', 'firefox': 'ফায়ারফক্স',
    'safari': 'সাফারি', 'opera': 'অপেরা', 'edge': 'এজ', 'wifi': 'ওয়াইফাই',
    'bluetooth': 'ব্লুটুথ', 'laptop': 'ল্যাপটপ', 'computer': 'কম্পিউটার', 'keyboard': 'কীবোর্ড',
    'monitor': 'মনিটর', 'printer': 'প্রিন্টার', 'scanner': 'স্ক্যানার', 'software': 'সফটওয়্যার',
    'hardware': 'হার্ডওয়্যার', 'java': 'জাভা', 'python': 'পাইথন', 'php': 'পিএইচপি',
    'html': 'এইচটিএমএল', 'css': 'সিএসএস', 'excel': 'এক্সেল', 'powerpoint': 'পাওয়ারপয়েন্ট',
    'office': 'অফিস', 'internet': 'ইন্টারনেট',
    // -- বাংলা নাম (v17): মৃ/শ্য/শেষের-য় হরফ-নিয়মে ভুল হয় বলে অভিধানে --
    'mrinmoy': 'মৃন্ময়', 'mrinal': 'মৃনাল', 'mrityunjay': 'মৃত্যুঞ্জয়', 'hriday': 'হৃদয়',
    'shyam': 'শ্যাম', 'shyamol': 'শ্যামল', 'shyamal': 'শ্যামল', 'krishna': 'কৃষ্ণ',
    'bose': 'বোস', 'bosu': 'বসু', 'basu': 'বসু',
    // -- বাংলা বংশ-নাম ও বিখ্যাত নাম (v19): উচ্চারণ-নিয়ম/গুগলেও সঠিক বানান হোয় না
    'chakraborty': 'চক্রবর্তী', 'chakrabarty': 'চক্রবর্তী', 'chakrabarti': 'চক্রবর্তী', 'chakraborti': 'চক্রবর্তী',
    'chakraborthy': 'চক্রবর্তী', 'chakraborthi': 'চক্রবর্তী', 'chakravarty': 'চক্রবর্তী', 'chakravarti': 'চক্রবর্তী',
    'chokroborti': 'চক্রবর্তী', 'chokroborty': 'চক্রবর্তী',
    'banerjee': 'বন্দ্যোপাধ্যায়', 'bannerjee': 'বন্দ্যোপাধ্যায়', 'banerji': 'বন্দ্যোপাধ্যায়', 'bandyopadhyay': 'বন্দ্যোপাধ্যায়', 'bandopadhyay': 'বন্দ্যোপাধ্যায়',
    'mukherjee': 'মুখোপাধ্যায়', 'mukerjee': 'মুখোপাধ্যায়', 'mukherji': 'মুখোপাধ্যায়', 'mukhopadhyay': 'মুখোপাধ্যায়',
    'chatterjee': 'চ্যাটার্জি', 'chatterji': 'চ্যাটার্জি', 'chattopadhyay': 'চ্যাটার্জি', 'chatarjee': 'চ্যাটার্জি',
    'ganguly': 'গঙ্গোপাধ্যায়', 'gangopadhyay': 'গঙ্গোপাধ্যায়', 'gongopadhyay': 'গঙ্গোপাধ্যায়',
    'bhattacharya': 'ভট্টাচার্য', 'bhattacharjee': 'ভট্টাচার্য', 'bhattacherjee': 'ভট্টাচার্য',
    'choudhury': 'চৌধুরী', 'chaudhury': 'চৌধুরী', 'choudhuri': 'চৌধুরী', 'chowdhury': 'চৌধুরী', 'chowdhuri': 'চৌধুরী',
    'dutta': 'দত্ত', 'datta': 'দত্ত', 'dutt': 'দত্ত',
    'lahiri': 'লাহিড়ী', 'saha': 'সাহা', 'roy': 'রায়', 'mitra': 'মিত্র', 'ghosh': 'ঘোষ',
    'sen': 'সেন', 'das': 'দাস', 'dash': 'দাশ', 'dasgupta': 'দাশগুপ্ত', 'guha': 'গুহ', 'pal': 'পাল',
    'majumdar': 'মজুমদার', 'mazumdar': 'মজুমদার', 'biswas': 'বিশ্বাস', 'mondol': 'মন্ডল', 'mandol': 'মন্ডল', 'mandal': 'মন্ডল',
    'barman': 'বর্মন',
    'raj': 'রাজ', 'mithun': 'মিঠুন', 'sourav': 'সৌরভ', 'saurav': 'সৌরভ',
    'rabindranath': 'রবীন্দ্রনাথ', 'tagore': 'ঠাকুর', 'nazrul': 'নজরুল',
    'humayun': 'হুমায়ুন', 'subhash': 'সুভাষ', 'subhas': 'সুভাষ', 'kazi': 'কাজী'
};

var __LC_VOW = { 'aa': 'আ', 'a': 'আ', 'i': 'ই', 'ee': 'ঈ', 'u': 'উ', 'oo': 'ঊ',
                 'e': 'এ', 'ei': 'ঐ', 'ai': 'ঐ', 'oi': 'ঐ', 'o': 'অ', 'au': 'ঔ', 'ou': 'ঔ' };
// মাঝের সারিতে ব্যঞ্জন-কারের পরে এলে স্বরটা পূর্ণ রূপ নেয় (ভাই-এর "ই", দুই-এর "ই")
var __LC_FULL = { 'aa': 'আ', 'a': 'আ', 'i': 'ই', 'ee': 'ঈ', 'u': 'উ', 'oo': 'ঊ',
                  'e': 'এ', 'ei': 'ঐ', 'ai': 'ঐ', 'oi': 'ঐ', 'o': 'ও', 'au': 'ঔ', 'ou': 'ঔ' };
// ব্যঞ্জন — দুই/তিন-অক্ষরের জোড়গুলো আগে মেলানো হয় (longest match)
var __LC_CONS = { 'kkh': 'ক্ষ', 'chh': 'ছ', 'kh': 'খ', 'gh': 'ঘ', 'ch': 'চ', 'jh': 'ঝ',
                  'th': 'থ', 'dh': 'ধ', 'ph': 'ফ', 'bh': 'ভ', 'sh': 'শ', 'ng': 'ঙ',
                  'k': 'ক', 'g': 'গ', 'c': 'চ', 'j': 'জ', 't': 'ত', 'd': 'দ', 'n': 'ন',
                  'p': 'প', 'f': 'ফ', 'b': 'ব', 'm': 'ম', 'y': 'য', 'r': 'র', 'l': 'ল',
                  'v': 'ভ', 'w': 'ও', 'z': 'জ', 's': 'স', 'h': 'হ', 'x': 'ক্স', 'q': 'ক' };
// কার (ব্যঞ্জনের পরে বসা স্বর-চিহ্ন) — টাইপ করা 'a'/'aa' = া (bhat → ভাত);
// স্বাভাবিক অ (inherent) হলো ব্যঞ্জনের পরে কিছুই না লেখা — তাই 'a' লিখলেই া বসে
var __LC_KAR = { 'aa': 'া', 'a': 'া', 'i': 'ি', 'ee': 'ী', 'u': 'ু', 'oo': 'ূ',
                 'e': 'ে', 'ei': 'ৈ', 'ai': 'ৈ', 'oi': 'ৈ', 'o': 'ো', 'au': 'ৌ', 'ou': 'ৌ' };
// মেলানোর ক্রম — কোন অক্ষরগুলো আগে দেখা হবে
var __LC_VOW_KEYS = ['aa', 'ee', 'oo', 'au', 'ou', 'a', 'e', 'i', 'o', 'u', 'ei', 'ai', 'oi'];
var __LC_KAR_KEYS = ['aa', 'ee', 'oo', 'a', 'i', 'u', 'e', 'o', 'ai', 'au', 'oi', 'ou', 'ei'];
var __LC_CONS_KEYS = ['kkh', 'chh', 'kh', 'gh', 'ch', 'jh', 'th', 'dh', 'ph', 'bh', 'sh', 'ng',
                      'k', 'g', 'c', 'j', 't', 'd', 'n', 'p', 'f', 'b', 'm', 'y', 'r', 'l',
                      'v', 'w', 'z', 's', 'h', 'x', 'q'];
var __LC_IS_DIGRAPH = ['kh', 'gh', 'ch', 'chh', 'jh', 'th', 'dh', 'ph', 'bh', 'sh'];
// ঋ-কার হয় যেসব ব্যঞ্জন+রি-তে (mrityu → মৃত্যু, hriday → হৃদয়); ক্রি/প্রি/ত্রি/গ্রি
// শ্রেণিতে দ্বিধা আছে (ক্রিয়া বনাম কৃপা) বলে সেগুলো এখানে নেই
var __LC_RRI = ['m', 'h', 'd', 's', 'n', 'dh'];

function __lcVowAt(w, i, keys) {
    for (var j = 0; j < keys.length; j++) {
        if (w.indexOf(keys[j], i) === i) return keys[j];
    }
    return null;
}
function __lcConsAt(w, i) {
    for (var j = 0; j < __LC_CONS_KEYS.length; j++) {
        if (w.indexOf(__LC_CONS_KEYS[j], i) === i) return __LC_CONS_KEYS[j];
    }
    return null;
}

// একটা বাংলিশ শব্দকে বাংলায় সাজায় — অভিধান → শুরুর স্বর → ব্যঞ্জন-ক্লাস্টার + কার
function __lcWord(word) {
    var w = String(word).toLowerCase();
    if (__LC_NAMES.hasOwnProperty(w)) return __LC_NAMES[w];
    if (__LC_DICT.hasOwnProperty(w)) return __LC_DICT[w];
    var out = '', i = 0, n = w.length, prevVowel = false;
    var v, c, cl, k, body, karv;
    // ১) শব্দের শুরুর স্বর (থাকলে) — শুরুর 'o'-র পরে আরেকটা স্বর থাকলে সেটা "ও" (oikhane → ওইখানে)
    v = __lcVowAt(w, i, __LC_VOW_KEYS);
    if (v) {
        if (v === 'o' && i + v.length < n && 'aeiou'.indexOf(w.charAt(i + v.length)) !== -1) out += 'ও';
        else out += __LC_VOW[v];
        i += v.length;
        prevVowel = true;
    }
    while (i < n) {
        // ২) ব্যঞ্জন-ক্লাস্টার পড়ি
        cl = [];
        while ((c = __lcConsAt(w, i)) !== null) { cl.push(c); i += c.length; }
        if (cl.length) {
            // ২ক) ng — বাংলা/ছোট-ন ("bangla" → বাংলা, "king" → কিং, "anga" → আঙ্গা)
            if (cl[0] === 'ng') {
                if (cl.length > 1) { out += 'ং'; cl.shift(); }
                else {
                    karv = __lcVowAt(w, i, __LC_KAR_KEYS);
                    if (karv) { out += 'ঙ্গ' + __LC_KAR[karv]; i += karv.length; prevVowel = true; }
                    else { out += 'ং'; prevVowel = false; }
                    continue;
                }
            }
            // ২ক-১) শেষ ব্যঞ্জন r + পরের স্বর i = ঋ-কার (mrinmoy → মৃন্ময়,
            //      mrityu → মৃত্যু, hriday → হৃদয়) — নিরাপদ ব্যঞ্জনেই সীমাবদ্ধ
            if (cl.length === 2 && cl[1] === 'r' && __LC_RRI.indexOf(cl[0]) !== -1 &&
                __lcVowAt(w, i, __LC_KAR_KEYS) === 'i') {
                out += __LC_CONS[cl[0]] + '\u09C3';
                i += 1;
                prevVowel = true;
                continue;
            }
            // ২খ) জোড়া-হরফ (kh/bh/chh…) + আরও ব্যঞ্জন = বাংলায় ওই জোড় নেই — জোড়া-হরফটা
            //     একা হরফ হিসেবে বসে, বাকিগুলো পরের সিলেবলে (dekho → দেখো, dekhbo → দেখবো)।
            //     তবে sh+r (শ্র), bh+r (ভ্র), dh+r (ধ্র) সত্যিকারের জোড় — রেখে দিই।
            //     আর sh/kh/ch/dh+y = শ্য/খ্য/চ্য/ধ্য — সে-যোগও রাখতে হয় (shyam → শ্যাম)।
            while (cl.length > 1 && __LC_IS_DIGRAPH.indexOf(cl[0]) !== -1 &&
                   !((cl[0] === 'sh' || cl[0] === 'bh' || cl[0] === 'dh') && cl[1] === 'r' && cl.length === 2) &&
                   !(cl[1] === 'y' && (cl[0] === 'sh' || cl[0] === 'kh' || cl[0] === 'ch' || cl[0] === 'dh'))) {
                out += __LC_CONS[cl.shift()];
            }
            // ২গ) একা y/w — আগে স্বর থাকলে য় ("khay" → খায়, "haowa" → হাওয়া); শুরুর w = ওয় ("wazir" → ওয়াজির)
            if (cl.length === 1 && (cl[0] === 'y' || cl[0] === 'w')) {
                if (prevVowel) {
                    out += 'য়';
                    karv = __lcVowAt(w, i, __LC_KAR_KEYS);
                    if (karv) {
                        // য়-এর পরে টাইপ-করা শেষ o নীরব (priyo → প্রিয়, shroddheyo → শ্রদ্ধেয়)
                        if (!(karv === 'o' && i + karv.length === n)) out += __LC_KAR[karv];
                        i += karv.length;
                    }
                    continue;
                }
                if (cl[0] === 'w') {
                    out += 'ও';
                    karv = __lcVowAt(w, i, __LC_KAR_KEYS);
                    if (karv) { out += 'য়' + __LC_KAR[karv]; i += karv.length; }
                    else { out += 'য়'; }
                    prevVowel = true;
                    continue;
                }
                // শুরুর y → সাধারণ য (নিচের ক্লাস্টার-নিয়মে যাবে)
            }
            // ২ঘ) ক্লাস্টার: T(c1) ্ T(c2) ্ … T(cn) + কার
            body = '';
            for (k = 0; k < cl.length; k++) {
                body += (cl[k] === 'w') ? 'ব' : __LC_CONS[cl[k]]; // ক্লাস্টারে w = ব (swargo-র স্ব)
                if (k < cl.length - 1) body += '্';
            }
            if (cl.length === 2 && cl[0] === 's' && cl[1] === 'ch') body = 'স্ক'; // school → স্কুল
            if (cl.length === 2 && cl[0] === 'k' && cl[1] === 'kh') body = 'ক্ষ'; // shikkha → শিক্ষা
            out += body;
            karv = __lcVowAt(w, i, __LC_KAR_KEYS);
            // শব্দ-শেষের "oy" = খোলা য়-ফলা, ো-কার বসে না (koy → কয়, joy → জয়,
            // bhoy → ভয়, mrinmoy → মৃন্ময়); ভেতরে থাকলে (dhoya → ধোয়া) ো-কারই বসে
            if (karv === 'o' && w.charAt(i + 1) === 'y' && i + 2 === n) {
                out += '\u09DF'; i += 2; prevVowel = true; continue;
            }
            if (karv) { out += __LC_KAR[karv]; i += karv.length; prevVowel = true; }
            else { prevVowel = false; }
            continue;
        }
        // ৩) ব্যঞ্জন নেই — স্বরটা পূর্ণ রূপে বসে (ভাই-এর ই, দুই-এর ই, হাওয়া-র ও)
        v = __lcVowAt(w, i, __LC_KAR_KEYS);
        if (v) { out += __LC_FULL[v]; i += v.length; prevVowel = true; continue; }
        i++; // চেনা যায়নি — ডিঙিয়ে যাই
    }
    return out;
}

// পুরো লেখায়: ইংরেজি হরফের শব্দগুলো বদলে বাংলা হয়, বাকি সব অটুট থাকে
window.__lat2bn = function (text) {
    return String(text).replace(/[A-Za-z]+/g, function (w) { return __lcWord(w); });
};

// নাম-অভিধান আগে ফেলা (v19): গুগল টাইপিং/হরফ-নিয়মের আগেই চেনা নামগুলো
// নিজেদের নিশ্চিত বানানে বদলে যায় — গুগলের Ganguly → গাঙ্গুলী ভুল,
// অভিধানের গঙ্গোপাধ্যায় ঠিক।
function __lcNamePass(text) {
    return String(text).replace(/[A-Za-z]+/g, function (w) {
        var k = w.toLowerCase();
        return __LC_NAMES.hasOwnProperty(k) ? __LC_NAMES[k] : w;
    });
}

// ---------- ইঞ্জিন ২: বাংলা → বাংলিশ (অফলাইন, হরফ-থেকে-হরফ মিলানো) ----------
var __BN2LAT = {
    'ক': 'k', 'খ': 'kh', 'গ': 'g', 'ঘ': 'gh', 'ঙ': 'ng',
    'চ': 'ch', 'ছ': 'chh', 'জ': 'j', 'ঝ': 'jh', 'ঞ': 'n',
    'ট': 't', 'ঠ': 'th', 'ড': 'd', 'ঢ': 'dh', 'ণ': 'n',
    'ত': 't', 'থ': 'th', 'দ': 'd', 'ধ': 'dh', 'ন': 'n',
    'প': 'p', 'ফ': 'ph', 'ব': 'b', 'ভ': 'bh', 'ম': 'm',
    'য': 'j', 'র': 'r', 'ল': 'l', 'শ': 'sh', 'ষ': 'sh', 'স': 's', 'হ': 'h',
    'য়': 'y', 'ড়': 'r', 'ঢ়': 'rh', 'ৎ': 't', '়': '',
    'া': 'a', 'ি': 'i', 'ী': 'i', 'ু': 'u', 'ূ': 'u', 'ৃ': 'ri',
    'ে': 'e', 'ৈ': 'oi', 'ো': 'o', 'ৌ': 'ou', '্': '',
    'আ': 'a', 'অ': 'o', 'ই': 'i', 'ঈ': 'i', 'উ': 'u', 'ঊ': 'u', 'ঋ': 'ri',
    'এ': 'e', 'ঐ': 'oi', 'ও': 'o', 'ঔ': 'ou',
    'ং': 'ng', 'ঃ': 'h', 'ঁ': 'n',
    '।': '.', '॥': '.',
    '০': '0', '১': '1', '২': '2', '৩': '3', '৪': '4', '৫': '5', '৬': '6', '৭': '7', '৮': '8', '৯': '9'
};
window.__bn2lat = function (text) {
    var s = String(text);
    if (typeof s.normalize === 'function') { try { s = s.normalize('NFC'); } catch (e) {} }
    // ভাঙা (decomposed) য়/ড়/ঢ় যোগ করে দিই — এক কোডপয়েন্টের রূপ না নিলে ম্যাপে ধরা পড়ে না
    s = s.replace(/\u09af\u09bc/g, '\u09df').replace(/\u09a1\u09bc/g, '\u09dc').replace(/\u09a2\u09bc/g, '\u09dd');
    // যোগের (হসন্ত-পরের) য উচ্চারণ y — ম্যাপের আগে য় বানিয়ে নিই (শ্যাম → shyam, ব্যাপার → byapar)
    s = s.replace(/\u09cd\u09af/g, '\u09cd\u09df');
    s = s.replace(/[\u200c\u200d]/g, '');
    // ।/॥ (U+0964/U+0965) দেবনাগরী ব্লকে পড়ে — তাই এগুলোও ম্যাপের ভিতরে আনতে রেঞ্জে যোগ করতে হয়
    return s.replace(/[\u0964\u0965\u0980-\u09FF]/g, function (ch) { return __BN2LAT[ch] || ''; });
};

// ============================================================
// ★ GOOGLE SERVICES SETUP (v18) — গুগল-সেবার সেটিং
// অনুবাদ আর বাংলিশ-টাইপিং দুটোই এখন গুগল দিয়ে হয় (MyMemory বাদ)।
// ============================================================
var __LC_TR = {
    googleKey: '',      // Google Cloud Translation API-র কী — খালি রাখলে ফ্রি এন্ডপয়েন্ট চলে (কোনো কী লাগে না)
    banglish: 'google'  // বাংলিশ→বাংলা: 'google' = আগে গুগল ইনপুট-টাইপিং, ব্যর্থ হলে অফলাইন | 'offline' = শুধু অফলাইন (আগের মতো)
};

// লেখা ছোট ছোট অংশে ভাঙা — গুগল অনুবাদ ও গুগল টাইপিং দুটোতেই ব্যবহৃত
function __lcSplit(text) {
    var parts = [], buf = '', i, ch;
    for (i = 0; i < text.length; i++) {
        ch = text.charAt(i);
        buf += ch;
        if ((ch === '।' || ch === '.' || ch === '!' || ch === '?' || ch === '\n') && buf.length >= 100) { parts.push(buf); buf = ''; }
        else if (buf.length >= 250 && (ch === ' ' || ch === '\n')) { parts.push(buf); buf = ''; }
    }
    if (buf.trim() !== '') parts.push(buf);
    return parts;
}

// ============================================================
// ★ GOOGLE TYPING (v18) — গুগল ইনপুট টুলস: বাংলিশ → বাংলা (অনলাইন)
// গুগলের নিজের বাংলা টাইপিং-ইঞ্জিন (Gboard/Google Input Tools) — অফলাইন
// হরফ-নিয়মের চেয়ে অনেক নিখুঁত, নাম/দেশ/ব্র্যান্ডও নিজেই চেনে। ইন্টারনেট
// লাগে; ব্যর্থ হলে নিচের QUICK CONVERT নিজেই অফলাইন __lat2bn দিয়ে কাজ
// চালিয়ে নেয় — তাই লেখা কখনো আটকে থাকে না।
// ============================================================
window.__googleTyping = function (text, cb) {
    text = __lcNamePass(String(text));   // (v19) নাম-অভিধান আগেই — নামের বানান নিশ্চিত
    var parts = __lcSplit(text), out = [], idx = 0;
    function next() {
        if (idx >= parts.length) { cb(true, out.join(' '), ''); return; }
        var q = parts[idx++];
        var xhr = new XMLHttpRequest();
        xhr.open('GET', 'https://inputtools.google.com/request?text=' + encodeURIComponent(q) +
                        '&itc=bn-t-i0-und&num=1&cp=0&cs=1&ie=utf-8&oe=utf-8&app=demopage', true);
        xhr.onload = function () {
            var r = null, g, i, t = '';
            try { r = JSON.parse(xhr.responseText); } catch (e) {}
            // উত্তরের গঠন: ["SUCCESS", [["বাংলিশ লেখা", ["বাংলা"], …], …]] — প্রথম পছন্দটাই নিই
            g = r && r[1];
            if (g) {
                for (i = 0; i < g.length; i++) {
                    if (g[i] && g[i][1] && g[i][1][0]) t += g[i][1][0];
                }
            }
            if (!t || xhr.status !== 200) { cb(false, '', 'গুগল টাইপিং-সেবা থেকে উত্তর আসেনি (HTTP ' + xhr.status + ')।'); return; }
            out.push(t);
            next();
        };
        xhr.onerror = function () { cb(false, '', 'গুগল টাইপিং-সেবায় পৌঁছানো যায়নি — ইন্টারনেট সংযোগ দেখে আবার চেষ্টা করুন।'); };
        xhr.send(null);
    }
    next();
};

// ============================================================
// ★ TRANSLATE SERVICE (v18) — গুগল অনুবাদ
// ইংরেজি ↔ বাংলা অনুবাদ-সেবা (ইন্টারনেট লাগে); ব্যর্থ হলে কারণটা বাংলায়
// বার্তা হিসেবে ফেরত আসে। দুই ভাবে চলে — কোনটা হবে নিচের কী-ই ঠিক করে:
//   ১) ফ্রি এন্ডপয়েন্ট (ডিফল্ট) — কোনো API কী লাগে না
//   ২) অফিশিয়াল Google Cloud Translation API — __LC_TR.googleKey-তে কী বসালেই
//      অটোমেটিক সেটা চালু (বেশি নির্ভরযোগ্য; মাসে ৫ লাখ অক্ষর ফ্রি)
// ============================================================
window.__langTranslate = (function () {
    function gErr(status, det) {
        if (status === 0) return 'গুগল অনুবাদ-সেবায় পৌঁছানো যায়নি — ইন্টারনেট সংযোগ দেখে আবার চেষ্টা করুন।';
        if (status === 400 || status === 403) return 'গুগল অনুবাদ-সেবা বল দিচ্ছে না (HTTP ' + status + (det ? ' — ' + det : '') + ') — __LC_TR.googleKey ঠিক কিনা দেখে নিন।';
        return 'গুগল অনুবাদ-সেবা থেকে উত্তর আসেনি (HTTP ' + status + ') — আবার চেষ্টা করুন।';
    }

    // গুগল অনুবাদ: একটা অংশ
    function gOne(q, src, tgt, cb) {
        var xhr = new XMLHttpRequest();
        if (__LC_TR.googleKey) {
            // ---- অফিশিয়াল API (কী দিয়ে) — POST, উত্তর: data.translations[0].translatedText ----
            xhr.open('POST', 'https://translation.googleapis.com/language/translate/v2?key=' + encodeURIComponent(__LC_TR.googleKey), true);
            xhr.setRequestHeader('Content-Type', 'application/json; charset=utf-8');
            xhr.onload = function () {
                var t = '', det = '';
                try {
                    var r = JSON.parse(xhr.responseText);
                    if (r && r.data && r.data.translations && r.data.translations[0]) t = r.data.translations[0].translatedText || '';
                    if (r && r.error && r.error.message) det = r.error.message;
                } catch (e) {}
                if (!t) { cb(false, '', gErr(xhr.status, det)); return; }
                cb(true, t, '');
            };
            xhr.onerror = function () { cb(false, '', gErr(0)); };
            xhr.send(JSON.stringify({ q: q, source: src, target: tgt, format: 'text' }));
        } else {
            // ---- ফ্রি এন্ডপয়েন্ট (কী ছাড়া) — উত্তর: [[["অনুবাদ","মূল",…],…],…] ----
            xhr.open('GET', 'https://translate.googleapis.com/translate_a/single?client=gtx&dt=t' +
                            '&sl=' + encodeURIComponent(src) + '&tl=' + encodeURIComponent(tgt) +
                            '&q=' + encodeURIComponent(q), true);
            xhr.onload = function () {
                var r = null, k, out = '';
                try { r = JSON.parse(xhr.responseText); }
                catch (e) {
                    // মাঝে মাঝে উত্তরে কন্ট্রোল-অক্ষর থাকে — সাফ করে আবার চেষ্টা
                    try { r = JSON.parse(xhr.responseText.replace(/[\u0000-\u001f]/g, ' ')); } catch (e2) {}
                }
                if (r && r.sentences) {   // ভিন্ন গঠনে আসলে (dj=1 ধাঁচের উত্তর)
                    for (k = 0; k < r.sentences.length; k++) if (r.sentences[k] && r.sentences[k].trans) out += r.sentences[k].trans;
                } else if (r && r[0]) {   // সাধারণ গঠন — সব টুকরার অনুবাদ জোড়া হয়
                    for (k = 0; k < r[0].length; k++) if (r[0][k] && r[0][k][0]) out += r[0][k][0];
                }
                if (!out) { cb(false, '', gErr(xhr.status, '')); return; }
                cb(true, out, '');
            };
            xhr.onerror = function () { cb(false, '', gErr(0)); };
            xhr.send(null);
        }
    }

    function __lcTranslate(text, pair, cb) {
        var bits = String(pair).split('|');   // 'bn|en' → গুগলের sl/tl-তে ভাগ হয়
        var src = bits[0] || 'auto', tgt = bits[1] || 'bn';
        var parts = __lcSplit(text), out = [], idx = 0;
        function next() {
            if (idx >= parts.length) { cb(true, out.join(' '), ''); return; }
            gOne(parts[idx++], src, tgt, function (ok, t, why) {
                if (!ok) { cb(false, '', why); return; }
                out.push(t);
                next();
            });
        }
        next();
    }
    return __lcTranslate;
})();

// ============================================================
// ★ QUICK CONVERT (v18) — এক ক্লিকে ভাষা বদল।
// লেখা মাউস দিয়ে সিলেক্ট করে সবুজ "A↔অ" বাটন চাপলেই প্যানেল ছাড়া
// সরাসরি এডিটরে বদলে যায় — কোন দিকে বদলানো হবে লেখাটা দেখে ঠিক হয়:
//   • বাংলিশ → বাংলা  (আগে নাম-অভিধান, তারপর গুগল ইনপুট-টাইপিং, নেট না থাকলে অফলাইন — যেমন ami bhalo achi, Raj Chakraborty)
//   • ইংরেজি → বাংলা  (গুগল অনুবাদ — যেমন What is your name)
//   • বাংলা → ইংরেজি  (গুগল অনুবাদ — যেমন আমি ভালো আছি)
// ইংরেজি বাক্য চেনা হয় সাধারণ ইংরেজি শব্দ (the, and, is…) খুঁজে —
// সেগুলো না থাকলে ল্যাটিন লেখা বাংলিশ ধরা হয়। ভুল ধরলে Ctrl+Z দিয়ে
// ফেরিয়ে আবার চেষ্টা করুন।
// ============================================================
window.__langQuick = (function () {

    // ---- ছোট নোটিশ — স্ক্রিনের নিচে ডানে কোণে কয়েক সেকেন্ড দেখায় ----
    var toastEl = null, toastTimer = null;
    function toast(msg, keep) {
        if (!toastEl) {
            toastEl = document.createElement('div');
            toastEl.style.cssText = 'position:fixed;right:16px;bottom:16px;z-index:999999;background:#111827;color:#fff;padding:10px 14px;border-radius:8px;font-size:13px;line-height:1.45;box-shadow:0 8px 24px rgba(0,0,0,.35);max-width:min(90vw,360px);opacity:0;transition:opacity .18s;pointer-events:none;';
            document.body.appendChild(toastEl);
        }
        toastEl.textContent = msg;
        toastEl.style.opacity = '1';
        if (toastTimer) { clearTimeout(toastTimer); toastTimer = null; }
        if (!keep) toastTimer = setTimeout(function () { toastEl.style.opacity = '0'; }, 2800);
    }

    // ---- লেখা দেখে দিক ঠিক করা ----
    var EN_WORDS = [' the ', ' and ', ' of ', ' is ', ' are ', ' was ', ' were ', ' have ', ' has ', ' had ', ' will ', ' would ', ' can ', ' with ', ' from ', ' this ', ' that ', ' these ', ' those ', ' they ', ' which ', ' been ', ' you ', ' your ', ' their ', ' our ', ' what ', ' when ', ' where ', ' why ', ' how ', ' because ', ' about ', ' into ', ' also '];
    function detectMode(text) {
        var lat = (text.match(/[A-Za-z]/g) || []).length;
        var bn = (text.match(/[\u0980-\u09FF]/g) || []).length;
        if (bn > lat) return 'bn2en';   // বাংলা লেখা → ইংরেজি অনুবাদ
        var low = ' ' + text.toLowerCase() + ' ';
        for (var i = 0; i < EN_WORDS.length; i++) {
            if (low.indexOf(EN_WORDS[i]) !== -1) return 'en2bn'; // ইংরেজি বাক্য → বাংলা অনুবাদ
        }
        return 'lat2bn';                // বাকি ল্যাটিন লেখা → বাংলিশ→বাংলা
    }

    // ---- সিলেক্ট করা অংশটাই নতুন লেখায় বদলানো (Undo-সহ) ----
    function replaceSelection(ed, bm, text) {
        try {
            ed.focus();
            var sel = ed.getSelection();
            if (bm) { try { sel.selectBookmarks(bm); } catch (e) { return false; } }
            var ranges = sel.getRanges();
            if (ranges && ranges.length && !ranges[0].collapsed) {
                ed.fire('saveSnapshot');
                var range = ranges[0];
                range.deleteContents();
                range.insertNode(new CKEDITOR.dom.text(text));
                ed.fire('saveSnapshot');
                return true;
            }
        } catch (e) {}
        return false;
    }

    function run(ed) {
        var editor = ed || (typeof CKEDITOR !== 'undefined' && CKEDITOR.instances && CKEDITOR.instances.editor1) || null;
        if (!editor) return;

        // এখনই সিলেক্ট করা লেখা + বুকমার্ক ধরে রাখি (অনুবাদ দেরিতে ফিরলে দরকার)
        var selText = '', bookmarks = null;
        try {
            var sel = editor.getSelection();
            if (sel && sel.isCollapsed && !sel.isCollapsed()) {
                selText = sel.getSelectedText() || '';
                if (selText) bookmarks = sel.createBookmarks();
            }
        } catch (e) {}

        if (!selText || !selText.trim()) {
            // কিছু সিলেক্ট করা নেই — কী করতে হবে বোঝাতে ছোট নোটিশ দিই
            toast('আগে এডিটরে যে লেখা বদলাবেন সেটা মাউস দিয়ে সিলেক্ট করুন, তারপর এই বাটন চাপুন।');
            return;
        }

        var m = detectMode(selText);

        if (m === 'lat2bn') {
            // (v19) আগে নাম-অভিধান — চেনা নাম/দেশ/ব্র্যান্ড নিশ্চিত বানানে বসে যায়;
            // বাকি শব্দ গুগল ইনপুট-টাইপিংয়ে (নিখুঁত, ইন্টারনেট লাগে), নেট না
            // থাকলে অফলাইন হরফ-নিয়মে। সব শব্দই নাম-অভিধানের হলে নেট ছাড়াই সঙ্গে সঙ্গে হোয়।
            var pre = __lcNamePass(selText);
            if (!/[A-Za-z]/.test(pre)) {
                if (pre !== selText) {
                    if (replaceSelection(editor, bookmarks, pre)) {
                        toast('নাম-অভিধানের বানানে হয়ে গেছে — দরকার হলে Ctrl+Z দিয়ে ফেরান।');
                    } else {
                        toast('বসাতে সমস্যা হলো — আবার একবার চেষ্টা করুন।');
                    }
                } else {
                    toast('বদলানোর মতো বাংলিশ লেখা পাওয়া যায়নি।');
                }
                return;
            }
            if (__LC_TR.banglish === 'google' && window.__googleTyping) {
                toast('গুগল টাইপিং চলছে… (ইন্টারনেট দিয়ে)', true);
                window.__googleTyping(pre, function (gok, gout) {
                    if (gok && gout && replaceSelection(editor, bookmarks, gout)) {
                        toast('বাংলিশ → বাংলা হয়ে গেছে (গুগল ইনপুট) — দরকার হলে Ctrl+Z দিয়ে ফেরান।');
                        return;
                    }
                    var out = window.__lat2bn(pre);   // নেট না থাকলে অফলাইন ইঞ্জিন
                    if (out === pre) { toast('বদলানোর মতো বাংলিশ লেখা পাওয়া যায়নি।'); return; }
                    if (replaceSelection(editor, bookmarks, out)) {
                        toast('গুগল না চলায় অফলাইন ইঞ্জিনে হয়ে গেছে — Ctrl+Z দিয়ে ফেরানো যায়।');
                    } else {
                        toast('বসাতে সমস্যা হলো — আবার একবার চেষ্টা করুন।');
                    }
                });
                return;
            }
            var out = window.__lat2bn(pre);
            if (out === pre) { toast('বদলানোর মতো বাংলিশ লেখা পাওয়া যায়নি।'); return; }
            if (replaceSelection(editor, bookmarks, out)) {
                toast('বাংলিশ → বাংলা হয়ে গেছে — দরকার হলে Ctrl+Z দিয়ে ফেরান।');
            } else {
                toast('বসাতে সমস্যা হলো — আবার একবার চেষ্টা করুন।');
            }
            return;
        }

        // ---- অনুবাদ (ইন্টারনেট, ব্যাকগ্রাউন্ডে চলে) ----
        if (!window.__langTranslate) { toast('অনুবাদ-সেবা লোড হয়নি — পেজটা একবার রিলোড করে আবার চেষ্টা করুন।'); return; }
        var pair = (m === 'bn2en') ? 'bn|en' : 'en|bn';
        toast('গুগল অনুবাদ চলছে… (ইন্টারনেট দিয়ে)', true);
        window.__langTranslate(selText, pair, function (ok, outp, why) {
            if (ok && outp) {
                if (replaceSelection(editor, bookmarks, outp)) {
                    toast((m === 'bn2en' ? 'বাংলা → ইংরেজি' : 'ইংরেজি → বাংলা') + ' অনুবাদ হয়ে গেছে (গুগল) — Ctrl+Z দিয়ে ফেরানো যায়।');
                } else {
                    toast('অনুবাদ হয়েছে কিন্তু এডিটরে বসাতে সমস্যা হলো — আবার একবার চেষ্টা করুন।');
                }
            } else {
                toast(why || 'অনুবাদ হয়নি — ইন্টারনেট সংযোগ দেখে আবার চেষ্টা করুন।');
            }
        });
    }

    run.detect = detectMode;
    return run;
})();
