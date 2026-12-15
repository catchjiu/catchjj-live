<?php
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(0);

require_once __DIR__ . '/includes/app_paths.php';
require_once __DIR__ . '/session_middleware.php';
require_once __DIR__ . '/db_config.php';
if (is_readable(__DIR__ . '/includes/member_lang_helpers.php')) {
    require_once __DIR__ . '/includes/member_lang_helpers.php';
} else {
    function normalize_member_lang($lang) { return in_array($lang, ['en', 'zh', 'ja'], true) ? $lang : 'en'; }
    function member_lang_html_attr($lang) { return $lang === 'zh' ? 'zh-Hant' : ($lang === 'ja' ? 'ja' : 'en'); }
    function fetch_member_default_language($link, $user_id) { return 'en'; }
    function member_lang_script_tags() { return ''; }
}

ensureSessionStarted();

$is_view_as = isset($_SESSION['view_as_user_id']) && ($_SESSION['role'] ?? '') === 'admin';
$logged_in = !empty($_SESSION['loggedin']) && $_SESSION['loggedin'] === true;
$member_id = 0;
if ($logged_in) {
    $member_id = $is_view_as ? (int) $_SESSION['view_as_user_id'] : (int) ($_SESSION['id'] ?? 0);
}
$is_member = $member_id > 0;
$view_as_name = $is_view_as ? (string) ($_SESSION['view_as_user_name'] ?? '') : '';

if ($is_member && isset($_SESSION['lang']) && $_SESSION['lang'] !== '') {
    $member_default_lang = normalize_member_lang($_SESSION['lang']);
} elseif ($is_member && function_exists('fetch_member_default_language')) {
    $member_default_lang = fetch_member_default_language($link, $member_id);
} else {
    $member_default_lang = 'en';
}

$gear_api = app_path('/api/gear-shop.php');
$login_href = app_path('/login.php') . '?return=' . rawurlencode('pre-order.php');
$dashboard_href = app_path('/dashboard.php');

if (isset($link) && $link instanceof mysqli) {
    mysqli_close($link);
}
?>
<!DOCTYPE html>
<html lang="<?php echo htmlspecialchars(member_lang_html_attr($member_default_lang), ENT_QUOTES, 'UTF-8'); ?>">
<head>
    <meta charset="UTF-8">
    <title>Pre-order — Catch Jiu Jitsu</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Noto+Sans+TC:wght@400;500;700&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        gold: { DEFAULT: '#d4af37', soft: '#e8c97e' },
                        crimson: '#e11d48'
                    },
                    fontFamily: { sans: ['Inter', 'Noto Sans TC', 'system-ui', 'sans-serif'] }
                }
            }
        };
    </script>
    <style>
        :root { --gold: #d4af37; --line: rgba(255,255,255,0.08); }
        body { font-family: Inter, "Noto Sans TC", system-ui, sans-serif; background: #07070f; color: #e8e8f4; min-height: 100vh; }
        .topbar { background: rgba(7,7,15,0.9); backdrop-filter: blur(16px); border-bottom: 1px solid var(--line); }
        .card {
            border-radius: 1.15rem;
            border: 1px solid var(--line);
            background: linear-gradient(165deg, rgba(22,22,40,0.72), rgba(8,8,17,0.94));
            box-shadow: 0 1px 0 rgba(255,255,255,0.04) inset, 0 24px 50px -28px rgba(0,0,0,0.85);
        }
        .card-hit { transition: border-color .2s, transform .2s; }
        .card-hit:hover { border-color: rgba(212,175,55,0.35); transform: translateY(-2px); }
        .clamp-2 { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
        .size-chip, .pay-chip {
            border: 1px solid rgba(255,255,255,0.1);
            background: rgba(255,255,255,0.04);
            border-radius: 999px;
            padding: 0.55rem 0.9rem;
            font-size: 0.85rem;
            font-weight: 700;
        }
        .size-chip { display: inline-flex; align-items: baseline; gap: 0.35rem; }
        .size-chip.on, .pay-chip.on { border-color: rgba(212,175,55,0.7); background: rgba(212,175,55,0.16); color: #f6e7b2; }
        .size-chip .size-stock { font-size: 0.68rem; font-weight: 600; color: #94a3b8; }
        .size-chip.on .size-stock { color: rgba(246,231,178,0.62); }
        .size-chip:disabled { opacity: 0.38; cursor: not-allowed; }
        .sheet {
            border: 1px solid rgba(212,175,55,0.2);
            background: linear-gradient(165deg, rgba(18,18,34,0.98), rgba(8,8,16,0.99));
            box-shadow: 0 -20px 80px rgba(0,0,0,0.55);
        }
        .field {
            width: 100%; background: #fff; color: #111; border-radius: 0.8rem;
            border: 1px solid rgba(0,0,0,0.12); padding: 0.7rem 0.85rem; font-size: 1rem;
        }
        .hp { position: absolute; left: -10000px; width: 1px; height: 1px; overflow: hidden; }
        #sheet-overlay.hidden { display: none !important; }
    </style>
</head>
<body>
<header class="topbar sticky top-0 z-30">
    <div class="max-w-5xl mx-auto px-4 h-14 flex items-center justify-between gap-3">
        <?php if ($is_member): ?>
        <a href="<?php echo htmlspecialchars($dashboard_href, ENT_QUOTES, 'UTF-8'); ?>" class="inline-flex items-center gap-1.5 text-sm text-slate-400 hover:text-white">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            <span class="lang" data-lang-en="Dashboard" data-lang-zh="會員中心">Dashboard</span>
        </a>
        <?php else: ?>
        <a href="<?php echo htmlspecialchars($login_href, ENT_QUOTES, 'UTF-8'); ?>" class="text-xs font-bold text-gold-soft hover:text-white">
            <span class="lang" data-lang-en="Member login" data-lang-zh="會員登入">Member login</span>
        </a>
        <?php endif; ?>
        <div class="text-sm font-semibold tracking-wide text-slate-200 lang" data-lang-en="Pre-order" data-lang-zh="預購">Pre-order</div>
        <div class="flex items-center gap-1 text-xs">
            <button id="lang-en-desktop" type="button" class="font-bold text-gold-soft px-1">EN</button>
            <span class="text-slate-700">|</span>
            <button id="lang-zh-desktop" type="button" class="text-slate-500 px-1">中文</button>
        </div>
    </div>
</header>

<main id="page-main" class="max-w-5xl mx-auto px-4 py-6 sm:py-8">
    <?php if ($is_member && $is_view_as && $view_as_name !== ''): ?>
    <p class="mb-4 text-xs text-amber-200/90">Viewing as <?php echo htmlspecialchars($view_as_name, ENT_QUOTES, 'UTF-8'); ?></p>
    <?php endif; ?>

    <div class="mb-6">
        <p class="text-[11px] font-bold uppercase tracking-[0.28em] text-gold-soft/70 mb-2 lang" data-lang-en="Academy shop" data-lang-zh="學院商店">Academy shop</p>
        <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight text-white lang" data-lang-en="Pre-order" data-lang-zh="預購">Pre-order</h1>
        <?php if ($is_member): ?>
        <p class="text-sm text-slate-400 mt-2 max-w-xl lang" data-lang-en="Reserve an item before it arrives. Pay by cash at the desk or by bank transfer." data-lang-zh="先預訂尚未到貨的商品。可以到櫃檯付現金，或用銀行轉帳。">Reserve an item before it arrives. Pay by cash at the desk or by bank transfer.</p>
        <?php else: ?>
        <p class="text-sm text-slate-400 mt-2 max-w-xl lang" data-lang-en="Members can sign in and order on their account. Everyone else can order here with a name and phone number." data-lang-zh="會員請先登入，訂單會記在帳號上。非會員用姓名和電話即可訂購。">Members can sign in and order on their account. Everyone else can order here with a name and phone number.</p>
        <?php endif; ?>
    </div>

    <?php if ($is_member): ?>
    <section id="orders-wrap" class="hidden mb-8"></section>
    <?php else: ?>
    <section id="lookup-wrap" class="card p-4 sm:p-5 mb-8">
        <h2 class="text-sm font-bold uppercase tracking-[0.18em] text-slate-300 lang" data-lang-en="Find my order" data-lang-zh="查詢訂單">Find my order</h2>
        <p class="text-sm text-slate-400 mt-1 lang" data-lang-en="Use the phone number and the last 5 digits from your transfer." data-lang-zh="輸入電話，以及轉帳帳號的末五碼。">Use the phone number and the last 5 digits from your transfer.</p>
        <div class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-3">
            <label class="block text-[11px] font-bold uppercase tracking-[0.16em] text-slate-500">
                <span class="lang" data-lang-en="Phone" data-lang-zh="電話">Phone</span>
                <input id="lookup-phone" type="tel" inputmode="tel" autocomplete="tel" class="field mt-1">
            </label>
            <label class="block text-[11px] font-bold uppercase tracking-[0.16em] text-slate-500">
                <span class="lang" data-lang-en="Last 5 digits" data-lang-zh="末五碼">Last 5 digits</span>
                <input id="lookup-last" inputmode="numeric" maxlength="5" autocomplete="off" class="field mt-1">
            </label>
        </div>
        <button id="lookup-btn" type="button" class="mt-3 px-4 py-2.5 rounded-xl text-sm font-bold bg-white text-black">Look up</button>
        <div id="lookup-results"></div>
    </section>
    <?php endif; ?>

    <section id="shop-wrap">
        <div class="flex items-center justify-center py-20 text-slate-500">
            <p class="text-sm lang" data-lang-en="Loading the shop…" data-lang-zh="載入商店中…">Loading the shop…</p>
        </div>
    </section>
</main>

<?php if (!$is_member): ?>
<div id="cart-bar" class="hidden fixed bottom-0 inset-x-0 z-40 border-t border-white/10 bg-[#0c0c16]/95 backdrop-blur px-4 py-3">
    <div class="max-w-5xl mx-auto flex items-center justify-between gap-3">
        <div>
            <p id="cart-count" class="text-sm font-bold text-white"></p>
            <p id="cart-total" class="text-lg font-extrabold text-gold-soft"></p>
        </div>
        <button id="cart-checkout" type="button" class="px-5 py-3 rounded-2xl font-extrabold text-black bg-gradient-to-br from-amber-600 to-yellow-400">Checkout</button>
    </div>
</div>
<?php endif; ?>

<div id="sheet-overlay" class="hidden fixed inset-0 z-50 bg-black/70 backdrop-blur-sm flex items-end sm:items-center justify-center p-0 sm:p-6">
    <div id="sheet" class="sheet w-full sm:max-w-lg max-h-[94vh] overflow-y-auto rounded-t-3xl sm:rounded-3xl"></div>
</div>

<?php echo member_lang_script_tags(); ?>
<script>window.__memberDefaultLang = <?php echo json_encode($member_default_lang); ?>;</script>
<?php if ($is_member): ?>
<script>
const GEAR_API = <?php echo json_encode($gear_api); ?>;
const CATALOG = 'preorder';
const COPY = {
    en: {
        empty: 'Nothing is open for pre-order yet. Check back soon.',
        yourOrders: 'Your pre-orders',
        see: 'See details & order',
        compLegal: 'Comp Legal',
        soldOut: 'Sold out',
        onlyLeft: 'Only {n} left',
        inStock: 'In stock',
        size: 'Size',
        sizeRange: 'Men XS–XXL · Women XS–XL · Kids XS–XL',
        filter: 'Filter',
        filterNone: 'Nothing matches those filters.',
        rashguard: 'Rash guard',
        shorts: 'Shorts',
        piece: 'Which piece?',
        needPiece: 'Choose the rash guard or the shorts.',
        qty: 'Quantity',
        pay: 'How will you pay?',
        cash: 'Cash',
        bank: 'Bank transfer',
        cashHint: 'Pay at the front desk when you pick it up. We will hold this size for you.',
        bankHint: 'Transfer the total, then enter the last 5 digits so we can match it.',
        bankName: 'Bank',
        account: 'Account',
        copy: 'Copy account',
        copied: 'Copied',
        lastFive: 'Last 5 digits',
        place: 'Place pre-order',
        placing: 'Placing order…',
        needSize: 'Choose a size first.',
        needPay: 'Choose cash or bank transfer.',
        placed: 'Pre-order placed',
        orderNo: 'Order',
        cashDone: 'Bring cash to the front desk. We are holding this for you.',
        bankDone: 'We will confirm the transfer with those last 5 digits, then you can pick it up at the desk.',
        close: 'Back to pre-order',
        cancel: 'Cancel order',
        cancelAsk: 'Cancel this pre-order?',
        statusNew: 'Waiting for payment',
        statusPaid: 'Paid — pick up at the desk',
        statusDone: 'Collected',
        network: 'Something went wrong. Please try again.',
        retry: 'Try again',
        out: 'That size just sold out.',
        qtyBad: 'Choose a quantity between 1 and 10.',
        digits: 'Enter the last 5 digits of the transfer.'
    },
    zh: {
        empty: '目前沒有預購商品，請稍後再來。',
        yourOrders: '我的預購',
        see: '查看並訂購',
        compLegal: '比賽合法',
        soldOut: '售完',
        onlyLeft: '只剩 {n} 件',
        inStock: '有庫存',
        size: '尺寸',
        sizeRange: '成人男 XS–XXL · 成人女 XS–XL · 兒童 XS–XL',
        filter: '篩選',
        filterNone: '沒有符合這些篩選的商品。',
        rashguard: '防磨衣',
        shorts: '短褲',
        piece: '要哪一件？',
        needPiece: '請選擇防磨衣或短褲。',
        qty: '數量',
        pay: '付款方式',
        cash: '現金',
        bank: '銀行轉帳',
        cashHint: '到櫃檯取貨時付現金。我們會先為你保留這個尺寸。',
        bankHint: '請先轉帳，再填入帳號末五碼，方便我們對帳。',
        bankName: '銀行',
        account: '帳號',
        copy: '複製帳號',
        copied: '已複製',
        lastFive: '末五碼',
        place: '送出預購',
        placing: '送出中…',
        needSize: '請先選擇尺寸。',
        needPay: '請選擇現金或銀行轉帳。',
        placed: '預購已送出',
        orderNo: '訂單',
        cashDone: '請到櫃檯付現金。我們已為你保留這個尺寸。',
        bankDone: '我們會用末五碼確認轉帳，確認後可到櫃檯取貨。',
        close: '回到預購',
        cancel: '取消訂單',
        cancelAsk: '要取消這筆預購嗎？',
        statusNew: '等待付款',
        statusPaid: '已付款 — 請到櫃檯取貨',
        statusDone: '已領取',
        network: '發生錯誤，請再試一次。',
        retry: '再試一次',
        out: '這個尺寸剛剛售完。',
        qtyBad: '數量請選 1 到 10。',
        digits: '請輸入轉帳末五碼。'
    }
};

let currentLang = 'en';
let shop = { loading: true, products: [], orders: [], bank: {}, error: '' };
const SIZE_GROUPS = [
    { id: 'male', en: 'Male adult', zh: '成人男', sizes: ['XS', 'S', 'M', 'L', 'XL', 'XXL'] },
    { id: 'female', en: 'Female adult', zh: '成人女', sizes: ['XS', 'S', 'M', 'L', 'XL'] },
    { id: 'kids', en: 'Kids', zh: '兒童', sizes: ['XS', 'S', 'M', 'L', 'XL'] }
];
const FILTERS = [
    { id: 'peanut', group: 'line', en: 'Peanut', zh: 'Peanut' },
    { id: 'rashguard', group: 'type', en: 'Rash guard', zh: '防磨衣' },
    { id: 'shorts', group: 'type', en: 'Shorts', zh: '短褲' },
    { id: 'white', group: 'color', en: 'White', zh: '白色' },
    { id: 'grey', group: 'color', en: 'Grey', zh: '灰色' },
    { id: 'blue', group: 'color', en: 'Blue', zh: '藍色' },
    { id: 'purple', group: 'color', en: 'Purple', zh: '紫色' },
    { id: 'brown', group: 'color', en: 'Brown', zh: '棕色' },
    { id: 'black', group: 'color', en: 'Black', zh: '黑色' }
];
const activeFilters = {};
function productMatchesFilters(product) {
    const tags = Array.isArray(product.tags) ? product.tags : [];
    const lines = FILTERS.filter(item => item.group === 'line' && activeFilters[item.id]).map(item => item.id);
    const types = FILTERS.filter(item => item.group === 'type' && activeFilters[item.id]).map(item => item.id);
    const colors = FILTERS.filter(item => item.group === 'color' && activeFilters[item.id]).map(item => item.id);
    if (lines.length && !lines.some(id => tags.indexOf(id) !== -1)) return false;
    if (types.length && !types.some(id => tags.indexOf(id) !== -1)) return false;
    if (colors.length && !colors.some(id => tags.indexOf(id) !== -1)) return false;
    return true;
}
function shopOrder(a, b) {
    const rank = product => {
        const tags = Array.isArray(product.tags) ? product.tags : [];
        const colors = ['white', 'grey', 'blue', 'purple', 'brown', 'black'];
        let color = colors.length;
        colors.forEach((id, index) => {
            if (tags.indexOf(id) !== -1 && index < color) color = index;
        });
        const piece = tags.indexOf('rashguard') !== -1 ? 0 : 1;
        return [tags.indexOf('peanut') === -1 ? 1 : 0, color, piece, Number(product.sort_order) || 0, Number(product.id) || 0];
    };
    const left = rank(a);
    const right = rank(b);
    for (let i = 0; i < left.length; i++) {
        if (left[i] !== right[i]) return left[i] - right[i];
    }
    return 0;
}
function filtersHtml() {
    const chips = FILTERS.map(item => {
        const label = currentLang === 'zh' ? item.zh : item.en;
        return `<button type="button" class="size-chip ${activeFilters[item.id] ? 'on' : ''}" data-filter="${item.id}">${esc(label)}</button>`;
    }).join('');
    return `<div class="mb-5"><p class="text-[11px] font-bold uppercase tracking-[0.18em] text-slate-500 mb-2">${esc(t('filter'))}</p><div class="flex flex-wrap gap-2">${chips}</div></div>`;
}
function isDualProduct(product) {
    const tags = Array.isArray(product.tags) ? product.tags : [];
    return tags.indexOf('rashguard') !== -1 && tags.indexOf('shorts') !== -1 && Number(product.price_shorts) > 0;
}
function piecePrice(product, piece) {
    if (isDualProduct(product) && piece === 'shorts') return Number(product.price_shorts);
    return Number(product.price);
}
function priceLine(product) {
    if (!isDualProduct(product)) return `<p class="text-xl font-extrabold text-gold-soft">${esc(money(product.price))}</p>`;
    return `<p class="text-sm font-extrabold text-gold-soft leading-snug">${esc(t('rashguard'))} ${esc(money(product.price))}<br>${esc(t('shorts'))} ${esc(money(product.price_shorts))}</p>`;
}
function piecePicker(product) {
    if (!isDualProduct(product)) return '';
    const chip = (id, label, amount) => `<button type="button" class="pay-chip ${pick.piece === id ? 'on' : ''}" data-piece="${id}">${esc(label)} · ${esc(money(amount))}</button>`;
    return `<p class="mt-5 text-[11px] font-bold uppercase tracking-[0.18em] text-slate-500">${esc(t('piece'))}</p><div class="mt-2 grid grid-cols-2 gap-2">${chip('rashguard', t('rashguard'), product.price)}${chip('shorts', t('shorts'), product.price_shorts)}</div>`;
}
const pick = { productId: null, piece: '', sizeGroup: '', sizeLabel: '', qty: 1, method: '', lastFive: '', placing: false, doneOrder: null, error: '' };

function prettySize(label) {
    const text = String(label || '');
    if (currentLang !== 'zh') return text;
    return text.replace('Male adult', '成人男').replace('Female adult', '成人女').replace('Kids', '兒童');
}
function sizeGroupsHtml() {
    return SIZE_GROUPS.map(group => {
        const title = currentLang === 'zh' ? group.zh : group.en;
        const chips = group.sizes.map(label => {
            const on = pick.sizeGroup === group.id && pick.sizeLabel === label;
            return `<button type="button" class="size-chip ${on ? 'on' : ''}" data-group="${group.id}" data-size-label="${label}"><span>${label}</span></button>`;
        }).join('');
        return `<p class="mt-4 text-[11px] font-bold uppercase tracking-[0.18em] text-slate-500">${esc(title)}</p><div class="mt-2 flex flex-wrap gap-2">${chips}</div>`;
    }).join('');
}

function t(key) {
    const pack = COPY[currentLang] || COPY.en;
    return pack[key] || COPY.en[key] || key;
}
function esc(s) {
    return String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
}
function money(n) {
    const v = Number(n || 0);
    const digits = Math.abs(v - Math.round(v)) < 0.001 ? 0 : 2;
    return 'NT$' + v.toLocaleString(undefined, { minimumFractionDigits: digits, maximumFractionDigits: digits });
}
function localized(row, field) {
    if (currentLang === 'zh' && row && row[field + '_zh']) return row[field + '_zh'];
    return (row && row[field]) || '';
}
function errText(data) {
    const code = data && data.error;
    if (code === 'out_of_stock') return t('out');
    if (code === 'qty') return t('qtyBad');
    if (code === 'last_five') return t('digits');
    if (code === 'payment_method') return t('needPay');
    return (data && data.message) || t('network');
}
function stockNote(size) {
    const n = Number(size.stock || 0);
    if (n <= 0) return t('soldOut');
    if (n <= 5) return t('onlyLeft').replace('{n}', String(n));
    return t('inStock');
}
function statusText(order) {
    if (order.status === 'paid') return t('statusPaid');
    if (order.status === 'done') return t('statusDone');
    return t('statusNew');
}
function whenText(iso) {
    const d = new Date(String(iso || '').replace(' ', 'T'));
    if (Number.isNaN(d.getTime())) return '';
    return d.toLocaleString(currentLang === 'zh' ? 'zh-TW' : 'en-US', { month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit' });
}

function renderOrders() {
    const wrap = document.getElementById('orders-wrap');
    const open = (shop.orders || []).filter(o => o.status !== 'cancelled');
    if (!open.length) {
        wrap.classList.add('hidden');
        wrap.innerHTML = '';
        return;
    }
    wrap.classList.remove('hidden');
    wrap.innerHTML = `
        <h2 class="text-sm font-bold uppercase tracking-[0.18em] text-slate-400 mb-3">${esc(t('yourOrders'))}</h2>
        <div class="space-y-2">${open.map(order => {
            const item = (order.items || [])[0] || {};
            const name = currentLang === 'zh' && item.product_name_zh ? item.product_name_zh : (item.product_name || '');
            const tone = order.status === 'done' ? 'text-emerald-300' : (order.status === 'paid' ? 'text-sky-300' : 'text-amber-300');
            const cancel = order.status === 'new'
                ? `<button type="button" data-cancel="${order.id}" class="text-xs text-slate-500 underline underline-offset-2">${esc(t('cancel'))}</button>`
                : '';
            return `<article class="card px-4 py-3 flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs ${tone} font-bold">${esc(statusText(order))}</p>
                    <p class="text-sm font-semibold text-white mt-0.5 truncate">${esc(name)} <span class="text-slate-400 font-medium">· ${esc(prettySize(item.size_label))} × ${item.qty || 1}</span></p>
                    <p class="text-[11px] text-slate-500 mt-1">${esc(t('orderNo'))} #${order.id} · ${esc(whenText(order.created_at))}</p>
                </div>
                <div class="text-right shrink-0">
                    <p class="text-sm font-bold text-gold-soft">${esc(money(order.total))}</p>
                    <div class="mt-2">${cancel}</div>
                </div>
            </article>`;
        }).join('')}</div>`;
}

function renderShop() {
    const wrap = document.getElementById('shop-wrap');
    if (shop.loading) {
        wrap.innerHTML = `<div class="py-20 text-center text-sm text-slate-500">${currentLang === 'zh' ? '載入商店中…' : 'Loading the shop…'}</div>`;
        return;
    }
    if (shop.error) {
        wrap.innerHTML = `<div class="card p-8 text-center"><p class="text-slate-300">${esc(shop.error)}</p><button type="button" id="shop-retry" class="mt-4 px-4 py-2 rounded-xl bg-white/10 text-sm font-bold">${esc(t('retry'))}</button></div>`;
        return;
    }
    if (!shop.products.length) {
        wrap.innerHTML = `<div class="card p-10 text-center text-slate-400">${esc(t('empty'))}</div>`;
        return;
    }
    const visible = shop.products.filter(productMatchesFilters).slice().sort(shopOrder);
    const bar = filtersHtml();
    if (!visible.length) {
        wrap.innerHTML = bar + `<div class="card p-10 text-center text-slate-400">${esc(t('filterNone'))}</div>`;
        return;
    }
    wrap.innerHTML = bar + `<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">${visible.map(product => {
        const blurb = localized(product, 'blurb') || localized(product, 'description');
        const img = product.image_src
            ? `<img src="${esc(product.image_src)}" alt="" class="w-full h-52 object-cover bg-black/30">`
            : `<div class="w-full h-52 flex items-center justify-center bg-white/[0.03]"><span class="tracking-[0.22em] uppercase text-[11px] text-slate-600">Catch</span></div>`;
        return `<article class="card card-hit overflow-hidden flex flex-col cursor-pointer" data-open="${product.id}">
            ${img}
            <div class="p-4 flex flex-col flex-1">
                <h2 class="text-lg font-bold text-white leading-tight">${esc(localized(product, 'name'))}</h2>
                ${product.comp_legal ? `<p class="mt-2"><span class="inline-flex text-[10px] font-extrabold uppercase tracking-[0.16em] text-emerald-100 bg-emerald-400/15 border border-emerald-300/40 px-2 py-0.5 rounded-full">${esc(t('compLegal'))}</span></p>` : ''}
                <p class="text-sm text-slate-400 mt-1 clamp-2">${esc(blurb)}</p>
                <p class="text-xs text-slate-500 mt-3">${esc(t('sizeRange'))}</p>
                <div class="mt-4 flex items-end justify-between gap-3">
                    ${priceLine(product)}
                    <span class="px-3 py-2 rounded-xl text-sm font-bold bg-gradient-to-br from-amber-700 to-yellow-500 text-black">${esc(t('see'))}</span>
                </div>
            </div>
        </article>`;
    }).join('')}</div>`;
}

function bankBlock() {
    const bank = shop.bank || {};
    return `<div class="rounded-2xl border border-sky-400/20 bg-sky-400/10 p-3 text-sm space-y-1.5">
        <p><span class="text-slate-400">${esc(t('bankName'))}</span> <span class="text-white font-semibold">${esc(bank.bank_code || '')} ${esc(bank.bank_name || '')}</span></p>
        <p><span class="text-slate-400">${esc(t('account'))}</span> <span class="text-white font-mono font-semibold">${esc(bank.account_number || '')}</span></p>
        <button type="button" id="copy-account" class="text-xs font-bold text-sky-200 underline underline-offset-2">${esc(t('copy'))}</button>
    </div>`;
}

function renderSheet() {
    const overlay = document.getElementById('sheet-overlay');
    const sheet = document.getElementById('sheet');
    if (pick.doneOrder) {
        const order = pick.doneOrder;
        const item = (order.items || [])[0] || {};
        const name = currentLang === 'zh' && item.product_name_zh ? item.product_name_zh : (item.product_name || '');
        overlay.classList.remove('hidden');
        sheet.innerHTML = `<div class="p-5 sm:p-6">
            <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-gold-soft/80">${esc(t('placed'))}</p>
            <h2 class="text-2xl font-extrabold text-white mt-2">${esc(t('orderNo'))} #${order.id}</h2>
            <p class="text-slate-300 mt-3">${esc(name)} · ${esc(prettySize(item.size_label))} × ${item.qty || 1}</p>
            <p class="text-2xl font-extrabold text-gold-soft mt-2">${esc(money(order.total))}</p>
            <p class="text-sm text-slate-300 mt-4 leading-relaxed">${esc(order.payment_method === 'bank_transfer' ? t('bankDone') : t('cashDone'))}</p>
            ${order.payment_method === 'bank_transfer' ? `<div class="mt-4">${bankBlock()}</div>` : ''}
            <button type="button" id="sheet-close" class="mt-6 w-full py-3.5 rounded-2xl font-bold bg-white text-black">${esc(t('close'))}</button>
        </div>`;
        return;
    }
    const product = shop.products.find(p => p.id === pick.productId);
    if (!product) {
        overlay.classList.add('hidden');
        sheet.innerHTML = '';
        return;
    }
    if (pick.qty > 10) pick.qty = 10;
    if (pick.qty < 1) pick.qty = 1;
    const desc = localized(product, 'description') || localized(product, 'blurb');
    overlay.classList.remove('hidden');
    sheet.innerHTML = `<div class="p-5 sm:p-6">
        <div class="flex items-start justify-between gap-3">
            <div>
                <h2 class="text-2xl font-extrabold text-white leading-tight">${esc(localized(product, 'name'))}</h2>
                ${product.comp_legal ? `<p class="mt-2"><span class="inline-flex text-[10px] font-extrabold uppercase tracking-[0.16em] text-emerald-100 bg-emerald-400/15 border border-emerald-300/40 px-2 py-0.5 rounded-full">${esc(t('compLegal'))}</span></p>` : ''}
                <div class="mt-1">${priceLine(product)}</div>
            </div>
            <button type="button" id="sheet-close" class="w-9 h-9 rounded-full bg-white/10 text-slate-200" aria-label="${esc(t('close'))}">×</button>
        </div>
        ${product.image_src ? `<img src="${esc(product.image_src)}" alt="" class="mt-4 w-full h-56 object-cover rounded-2xl bg-black/30">` : ''}
        ${desc ? `<p class="mt-4 text-sm text-slate-300 leading-relaxed whitespace-pre-wrap">${esc(desc)}</p>` : ''}
        ${piecePicker(product)}
        ${sizeGroupsHtml()}
        <div class="mt-5 flex items-center justify-between">
            <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-slate-500">${esc(t('qty'))}</p>
            <div class="flex items-center gap-3">
                <button type="button" id="qty-minus" class="w-10 h-10 rounded-full bg-white/10 font-bold">−</button>
                <span class="w-6 text-center font-bold">${pick.qty}</span>
                <button type="button" id="qty-plus" class="w-10 h-10 rounded-full bg-white/10 font-bold">+</button>
            </div>
        </div>
        <p class="mt-5 text-[11px] font-bold uppercase tracking-[0.18em] text-slate-500">${esc(t('pay'))}</p>
        <div class="mt-2 grid grid-cols-2 gap-2">
            <button type="button" data-pay="cash" class="pay-chip ${pick.method === 'cash' ? 'on' : ''}">${esc(t('cash'))}</button>
            <button type="button" data-pay="bank_transfer" class="pay-chip ${pick.method === 'bank_transfer' ? 'on' : ''}">${esc(t('bank'))}</button>
        </div>
        ${pick.method === 'cash' ? `<p class="mt-3 text-sm text-slate-300 leading-relaxed">${esc(t('cashHint'))}</p>` : ''}
        ${pick.method === 'bank_transfer' ? `<div class="mt-3 space-y-3">${bankBlock()}<p class="text-sm text-slate-300">${esc(t('bankHint'))}</p><label class="block text-[11px] font-bold uppercase tracking-[0.16em] text-slate-500">${esc(t('lastFive'))}<input id="last-five" inputmode="numeric" maxlength="5" autocomplete="off" class="field mt-1" value="${esc(pick.lastFive)}"></label></div>` : ''}
        ${pick.error ? `<p class="mt-3 text-sm text-red-300">${esc(pick.error)}</p>` : ''}
        <button type="button" id="place-order" class="mt-5 w-full py-3.5 rounded-2xl font-extrabold text-black bg-gradient-to-br from-amber-600 to-yellow-400 disabled:opacity-50" ${pick.placing ? 'disabled' : ''}>${esc(pick.placing ? t('placing') : t('place'))} · ${esc(money(piecePrice(product, pick.piece) * pick.qty))}</button>
    </div>`;
}

function render() {
    renderOrders();
    renderShop();
    if (pick.productId || pick.doneOrder) renderSheet();
}

async function loadShop() {
    shop.loading = true;
    shop.error = '';
    render();
    try {
        const res = await fetch(GEAR_API + '?catalog=' + CATALOG, { credentials: 'same-origin', cache: 'no-store' });
        const data = await res.json();
        if (!data.success) throw new Error(errText(data));
        shop.products = data.products || [];
        shop.orders = data.orders || [];
        shop.bank = data.bank || {};
    } catch (error) {
        shop.error = error.message || t('network');
    } finally {
        shop.loading = false;
        render();
    }
}

function openProduct(id) {
    pick.productId = id;
    pick.doneOrder = null;
    pick.piece = '';
    pick.sizeGroup = '';
    pick.sizeLabel = '';
    pick.qty = 1;
    pick.method = '';
    pick.lastFive = '';
    pick.error = '';
    pick.placing = false;
    renderSheet();
}

function closeSheet() {
    pick.productId = null;
    pick.doneOrder = null;
    pick.error = '';
    document.getElementById('sheet-overlay').classList.add('hidden');
}

async function placeOrder() {
    const product = shop.products.find(p => p.id === pick.productId);
    if (!product || pick.placing) return;
    pick.error = '';
    if (isDualProduct(product) && pick.piece !== 'rashguard' && pick.piece !== 'shorts') { pick.error = t('needPiece'); renderSheet(); return; }
    if (!pick.sizeGroup || !pick.sizeLabel) { pick.error = t('needSize'); renderSheet(); return; }
    if (pick.method !== 'cash' && pick.method !== 'bank_transfer') { pick.error = t('needPay'); renderSheet(); return; }
    if (pick.method === 'bank_transfer' && !/^\d{5}$/.test(pick.lastFive)) { pick.error = t('digits'); renderSheet(); return; }
    pick.placing = true;
    renderSheet();
    try {
        const res = await fetch(GEAR_API, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: 'place_order',
                catalog: CATALOG,
                product_id: pick.productId,
                size_group: pick.sizeGroup,
                size: pick.sizeLabel,
                piece: pick.piece,
                qty: pick.qty,
                payment_method: pick.method,
                last_five: pick.lastFive
            })
        });
        const data = await res.json();
        if (!data.success) throw new Error(errText(data));
        shop.products = data.products || shop.products;
        shop.orders = data.orders || shop.orders;
        pick.productId = null;
        pick.doneOrder = data.order;
        pick.placing = false;
        render();
    } catch (error) {
        pick.placing = false;
        pick.error = error.message || t('network');
        renderSheet();
    }
}

async function cancelOrder(id) {
    if (!window.confirm(t('cancelAsk'))) return;
    const res = await fetch(GEAR_API, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'cancel_order', catalog: CATALOG, order_id: id })
    });
    const data = await res.json().catch(() => ({}));
    if (!data.success) {
        window.alert(errText(data));
        return;
    }
    shop.products = data.products || shop.products;
    shop.orders = data.orders || shop.orders;
    render();
}

document.getElementById('orders-wrap').addEventListener('click', event => {
    const btn = event.target.closest('[data-cancel]');
    if (btn) cancelOrder(Number(btn.dataset.cancel));
});
document.getElementById('shop-wrap').addEventListener('click', event => {
    if (event.target.closest('#shop-retry')) { loadShop(); return; }
    const filterBtn = event.target.closest('[data-filter]');
    if (filterBtn) {
        const id = filterBtn.dataset.filter || '';
        activeFilters[id] = !activeFilters[id];
        renderShop();
        return;
    }
    const btn = event.target.closest('[data-open]');
    if (btn) openProduct(Number(btn.dataset.open));
});
document.getElementById('sheet').addEventListener('click', event => {
    if (event.target.closest('#sheet-close')) { closeSheet(); return; }
    const pieceBtn = event.target.closest('[data-piece]');
    if (pieceBtn) { pick.piece = pieceBtn.dataset.piece || ''; pick.error = ''; renderSheet(); return; }
    const sizeBtn = event.target.closest('[data-size-label]');
    if (sizeBtn) { pick.sizeGroup = sizeBtn.dataset.group || ''; pick.sizeLabel = sizeBtn.dataset.sizeLabel || ''; pick.qty = 1; pick.error = ''; renderSheet(); return; }
    if (event.target.closest('#qty-minus')) { pick.qty = Math.max(1, pick.qty - 1); renderSheet(); return; }
    if (event.target.closest('#qty-plus')) {
        pick.qty = Math.min(10, pick.qty + 1);
        renderSheet();
        return;
    }
    const pay = event.target.closest('[data-pay]');
    if (pay) { pick.method = pay.dataset.pay; pick.error = ''; renderSheet(); return; }
    if (event.target.closest('#place-order')) { placeOrder(); return; }
    if (event.target.closest('#copy-account')) {
        const num = (shop.bank && shop.bank.account_number) || '';
        navigator.clipboard?.writeText(num).then(() => {
            event.target.textContent = t('copied');
        }).catch(() => {});
    }
});
document.getElementById('sheet').addEventListener('input', event => {
    if (event.target.id === 'last-five') {
        pick.lastFive = event.target.value.replace(/\D/g, '').slice(0, 5);
        event.target.value = pick.lastFive;
    }
});
document.getElementById('sheet-overlay').addEventListener('click', event => {
    if (event.target.id === 'sheet-overlay') closeSheet();
});

currentLang = (window.MemberLang && MemberLang.resolveCurrentLang() === 'zh') ? 'zh' : 'en';
if (window.MemberLang) {
    MemberLang.init({
        dashboardToggle: true,
        enSelectors: ['#lang-en-desktop'],
        zhSelectors: ['#lang-zh-desktop'],
        onUpdate(lang) {
            currentLang = lang === 'zh' ? 'zh' : 'en';
            render();
        }
    });
}
loadShop();
</script>
<?php else: ?>
<script>
const GEAR_API = <?php echo json_encode($gear_api); ?>;
const CATALOG = 'preorder';
const COPY = {
    en: {
        empty: 'Nothing is open for pre-order yet. Check back soon.',
        see: 'See details & order',
        compLegal: 'Comp Legal',
        soldOut: 'Sold out',
        onlyLeft: 'Only {n} left',
        inStock: 'In stock',
        size: 'Size',
        sizeRange: 'Men XS–XXL · Women XS–XL · Kids XS–XL',
        filter: 'Filter',
        filterNone: 'Nothing matches those filters.',
        rashguard: 'Rash guard',
        shorts: 'Shorts',
        piece: 'Which piece?',
        needPiece: 'Choose the rash guard or the shorts.',
        qty: 'Quantity',
        bankHint: 'Transfer the total, then enter the last 5 digits so we can match it.',
        bankName: 'Bank',
        account: 'Account',
        copy: 'Copy account',
        copied: 'Copied',
        details: 'Your details',
        detailsHint: 'English or Chinese name, phone, and the last 5 digits are required.',
        englishName: 'English name',
        chineseName: 'Chinese name',
        phone: 'Phone',
        lineId: 'LINE ID',
        email: 'Email',
        optional: 'optional',
        lastFive: 'Last 5 digits',
        place: 'Place pre-order',
        placing: 'Placing order…',
        orderBtn: 'Order',
        orderHint: 'Order this size, then add another size or color.',
        added: 'Added. Choose another size or color, or check out.',
        yourOrder: 'Your order',
        checkout: 'Checkout',
        remove: 'Remove',
        needItems: 'Add at least one size.',
        tooMany: 'That order has too many sizes.',
        inYourOrder: 'In your order',
        outSize: 'Size {size} does not have enough in stock.',
        needSize: 'Choose a size first.',
        needName: 'Add an English or Chinese name.',
        needPhone: 'Enter a phone number.',
        needEmail: 'Enter a valid email or leave it blank.',
        placed: 'Pre-order placed',
        orderNo: 'Order',
        bankDone: 'We will confirm the transfer with those last 5 digits, then you can pick it up at the desk.',
        saveLookup: 'Save your phone number and these last 5 digits. You can look this order up on this page.',
        close: 'Back to pre-order',
        lookUp: 'Look up',
        looking: 'Looking…',
        notFound: 'No order found with that phone and last 5 digits.',
        cancel: 'Cancel order',
        cancelAsk: 'Cancel this pre-order? We will release the size.',
        cancelled: 'Order cancelled. That size is back in the shop.',
        cantCancel: 'This order can no longer be cancelled.',
        statusNew: 'Waiting for payment',
        statusPaid: 'Paid — pick up at the desk',
        statusDone: 'Collected',
        network: 'Something went wrong. Please try again.',
        retry: 'Try again',
        out: 'That size just sold out.',
        qtyBad: 'Choose a quantity between 1 and 10.',
        digits: 'Enter the last 5 digits of the transfer.',
        rate: 'Too many orders from this phone. Please wait and try again.'
    },
    zh: {
        empty: '目前沒有預購商品，請稍後再來。',
        see: '查看並訂購',
        compLegal: '比賽合法',
        soldOut: '售完',
        onlyLeft: '只剩 {n} 件',
        inStock: '有庫存',
        size: '尺寸',
        sizeRange: '成人男 XS–XXL · 成人女 XS–XL · 兒童 XS–XL',
        filter: '篩選',
        filterNone: '沒有符合這些篩選的商品。',
        rashguard: '防磨衣',
        shorts: '短褲',
        piece: '要哪一件？',
        needPiece: '請選擇防磨衣或短褲。',
        qty: '數量',
        bankHint: '請先轉帳，再填入帳號末五碼，方便我們對帳。',
        bankName: '銀行',
        account: '帳號',
        copy: '複製帳號',
        copied: '已複製',
        details: '訂購資料',
        detailsHint: '英文名或中文名、電話，以及末五碼為必填。',
        englishName: '英文名',
        chineseName: '中文名',
        phone: '電話',
        lineId: 'LINE ID',
        email: 'Email',
        optional: '選填',
        lastFive: '末五碼',
        place: '送出預購',
        placing: '送出中…',
        orderBtn: '訂購',
        orderHint: '先訂這個尺寸，再加入其他尺寸或顏色。',
        added: '已加入。可以再選其他尺寸或顏色，或去結帳。',
        yourOrder: '你的訂單',
        checkout: '結帳',
        remove: '移除',
        needItems: '請至少加入一個尺寸。',
        tooMany: '尺寸太多了。',
        inYourOrder: '已在訂單中',
        outSize: '{size} 的庫存不夠。',
        needSize: '請先選擇尺寸。',
        needName: '請填英文名或中文名。',
        needPhone: '請輸入電話。',
        needEmail: '請輸入有效的 Email，或留空。',
        placed: '預購已送出',
        orderNo: '訂單',
        bankDone: '我們會用末五碼確認轉帳，確認後可到櫃檯取貨。',
        saveLookup: '請留下電話和末五碼，之後可在此頁查詢這筆訂單。',
        close: '回到預購',
        lookUp: '查詢',
        looking: '查詢中…',
        notFound: '找不到符合這個電話和末五碼的訂單。',
        cancel: '取消訂單',
        cancelAsk: '要取消這筆預購嗎？尺寸會釋出。',
        cancelled: '訂單已取消，尺寸已回到商店。',
        cantCancel: '這筆訂單不能再取消。',
        statusNew: '等待付款',
        statusPaid: '已付款 — 請到櫃檯取貨',
        statusDone: '已領取',
        network: '發生錯誤，請再試一次。',
        retry: '再試一次',
        out: '這個尺寸剛剛售完。',
        qtyBad: '數量請選 1 到 10。',
        digits: '請輸入轉帳末五碼。',
        rate: '這個電話短時間內下單太多次，請稍後再試。'
    }
};

let currentLang = 'en';
let shop = { loading: true, products: [], bank: {}, error: '' };
const SIZE_GROUPS = [
    { id: 'male', en: 'Male adult', zh: '成人男', sizes: ['XS', 'S', 'M', 'L', 'XL', 'XXL'] },
    { id: 'female', en: 'Female adult', zh: '成人女', sizes: ['XS', 'S', 'M', 'L', 'XL'] },
    { id: 'kids', en: 'Kids', zh: '兒童', sizes: ['XS', 'S', 'M', 'L', 'XL'] }
];
const FILTERS = [
    { id: 'peanut', group: 'line', en: 'Peanut', zh: 'Peanut' },
    { id: 'rashguard', group: 'type', en: 'Rash guard', zh: '防磨衣' },
    { id: 'shorts', group: 'type', en: 'Shorts', zh: '短褲' },
    { id: 'white', group: 'color', en: 'White', zh: '白色' },
    { id: 'grey', group: 'color', en: 'Grey', zh: '灰色' },
    { id: 'blue', group: 'color', en: 'Blue', zh: '藍色' },
    { id: 'purple', group: 'color', en: 'Purple', zh: '紫色' },
    { id: 'brown', group: 'color', en: 'Brown', zh: '棕色' },
    { id: 'black', group: 'color', en: 'Black', zh: '黑色' }
];
const activeFilters = {};
function productMatchesFilters(product) {
    const tags = Array.isArray(product.tags) ? product.tags : [];
    const lines = FILTERS.filter(item => item.group === 'line' && activeFilters[item.id]).map(item => item.id);
    const types = FILTERS.filter(item => item.group === 'type' && activeFilters[item.id]).map(item => item.id);
    const colors = FILTERS.filter(item => item.group === 'color' && activeFilters[item.id]).map(item => item.id);
    if (lines.length && !lines.some(id => tags.indexOf(id) !== -1)) return false;
    if (types.length && !types.some(id => tags.indexOf(id) !== -1)) return false;
    if (colors.length && !colors.some(id => tags.indexOf(id) !== -1)) return false;
    return true;
}
function shopOrder(a, b) {
    const rank = product => {
        const tags = Array.isArray(product.tags) ? product.tags : [];
        const colors = ['white', 'grey', 'blue', 'purple', 'brown', 'black'];
        let color = colors.length;
        colors.forEach((id, index) => {
            if (tags.indexOf(id) !== -1 && index < color) color = index;
        });
        const piece = tags.indexOf('rashguard') !== -1 ? 0 : 1;
        return [tags.indexOf('peanut') === -1 ? 1 : 0, color, piece, Number(product.sort_order) || 0, Number(product.id) || 0];
    };
    const left = rank(a);
    const right = rank(b);
    for (let i = 0; i < left.length; i++) {
        if (left[i] !== right[i]) return left[i] - right[i];
    }
    return 0;
}
function filtersHtml() {
    const chips = FILTERS.map(item => {
        const label = currentLang === 'zh' ? item.zh : item.en;
        return `<button type="button" class="size-chip ${activeFilters[item.id] ? 'on' : ''}" data-filter="${item.id}">${esc(label)}</button>`;
    }).join('');
    return `<div class="mb-5"><p class="text-[11px] font-bold uppercase tracking-[0.18em] text-slate-500 mb-2">${esc(t('filter'))}</p><div class="flex flex-wrap gap-2">${chips}</div></div>`;
}
function isDualProduct(product) {
    const tags = Array.isArray(product.tags) ? product.tags : [];
    return tags.indexOf('rashguard') !== -1 && tags.indexOf('shorts') !== -1 && Number(product.price_shorts) > 0;
}
function piecePrice(product, piece) {
    if (isDualProduct(product) && piece === 'shorts') return Number(product.price_shorts);
    return Number(product.price);
}
function priceLine(product) {
    if (!isDualProduct(product)) return `<p class="text-xl font-extrabold text-gold-soft">${esc(money(product.price))}</p>`;
    return `<p class="text-sm font-extrabold text-gold-soft leading-snug">${esc(t('rashguard'))} ${esc(money(product.price))}<br>${esc(t('shorts'))} ${esc(money(product.price_shorts))}</p>`;
}
function piecePicker(product) {
    if (!isDualProduct(product)) return '';
    const chip = (id, label, amount) => `<button type="button" class="pay-chip ${pick.piece === id ? 'on' : ''}" data-piece="${id}">${esc(label)} · ${esc(money(amount))}</button>`;
    return `<p class="mt-5 text-[11px] font-bold uppercase tracking-[0.18em] text-slate-500">${esc(t('piece'))}</p><div class="mt-2 grid grid-cols-2 gap-2">${chip('rashguard', t('rashguard'), product.price)}${chip('shorts', t('shorts'), product.price_shorts)}</div>`;
}
const pick = {
    productId: null, piece: '', sizeGroup: '', sizeLabel: '', qty: 1, placing: false, doneOrder: null, checkout: false, error: '', notice: '',
    englishName: '', chineseName: '', phone: '', lineId: '', email: '', lastFive: '', website: ''
};
let cart = [];
const lookup = { orders: null, error: '', loading: false, note: '' };

function t(key) {
    const pack = COPY[currentLang] || COPY.en;
    return pack[key] || COPY.en[key] || key;
}
function esc(s) {
    return String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
}
function money(n) {
    const v = Number(n || 0);
    const digits = Math.abs(v - Math.round(v)) < 0.001 ? 0 : 2;
    return 'NT$' + v.toLocaleString(undefined, { minimumFractionDigits: digits, maximumFractionDigits: digits });
}
function prettySize(label) {
    const text = String(label || '');
    if (currentLang !== 'zh') return text;
    return text.replace('Male adult', '成人男').replace('Female adult', '成人女').replace('Kids', '兒童');
}
function sizeGroupsHtml() {
    return SIZE_GROUPS.map(group => {
        const title = currentLang === 'zh' ? group.zh : group.en;
        const chips = group.sizes.map(label => {
            const on = pick.sizeGroup === group.id && pick.sizeLabel === label;
            return `<button type="button" class="size-chip ${on ? 'on' : ''}" data-group="${group.id}" data-size-label="${label}"><span>${label}</span></button>`;
        }).join('');
        return `<p class="mt-4 text-[11px] font-bold uppercase tracking-[0.18em] text-slate-500">${esc(title)}</p><div class="mt-2 flex flex-wrap gap-2">${chips}</div>`;
    }).join('');
}
function chosenSizeText() {
    const group = SIZE_GROUPS.find(entry => entry.id === pick.sizeGroup);
    if (!group || !pick.sizeLabel) return '';
    return (currentLang === 'zh' ? group.zh : group.en) + ' ' + pick.sizeLabel;
}
function localized(row, field) {
    if (currentLang === 'zh' && row && row[field + '_zh']) return row[field + '_zh'];
    return (row && row[field]) || '';
}
function digitsOnly(value) {
    return String(value || '').replace(/\D/g, '');
}
function errText(data) {
    const code = data && data.error;
    if (code === 'out_of_stock') return data && data.size ? t('outSize').replace('{size}', data.size) : t('out');
    if (code === 'items') return t('needItems');
    if (code === 'too_many') return t('tooMany');
    if (code === 'qty') return t('qtyBad');
    if (code === 'last_five') return t('digits');
    if (code === 'name') return t('needName');
    if (code === 'phone') return t('needPhone');
    if (code === 'email') return t('needEmail');
    if (code === 'rate') return t('rate');
    if (code === 'not_found') return t('notFound');
    if (code === 'status') return t('cantCancel');
    return (data && data.message) || t('network');
}
function stockNote(size) {
    const n = Number(size.stock || 0);
    if (n <= 0) return t('soldOut');
    if (n <= 5) return t('onlyLeft').replace('{n}', String(n));
    return t('inStock');
}
function statusText(order) {
    if (order.status === 'paid') return t('statusPaid');
    if (order.status === 'done') return t('statusDone');
    return t('statusNew');
}
function whenText(iso) {
    const d = new Date(String(iso || '').replace(' ', 'T'));
    if (Number.isNaN(d.getTime())) return '';
    return d.toLocaleString(currentLang === 'zh' ? 'zh-TW' : 'en-US', { month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit' });
}
function emailOk(value) {
    const email = String(value || '').trim();
    if (!email) return true;
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
}
function held(variantId) {
    const line = cart.find(entry => entry.variantId === variantId);
    return line ? line.qty : 0;
}
function left(size) {
    return Math.max(0, Number(size.stock || 0) - held(size.id));
}
function sizeNote(size) {
    const remain = left(size);
    if (remain <= 0 && held(size.id) > 0) return t('inYourOrder');
    return stockNote({ stock: remain });
}
function lineName(line) {
    let name = currentLang === 'zh' && line.nameZh ? line.nameZh : (line.name || '');
    if (line.piece === 'shorts') name += ' · ' + t('shorts');
    if (line.piece === 'rashguard') name += ' · ' + t('rashguard');
    return name;
}
function itemName(item) {
    if (currentLang === 'zh' && item.product_name_zh) return item.product_name_zh;
    return item.product_name || '';
}
function cartTotal() {
    return cart.reduce((sum, line) => sum + Number(line.price || 0) * line.qty, 0);
}
function cartCount() {
    return cart.reduce((sum, line) => sum + line.qty, 0);
}
function orderLinesHtml(items) {
    return (items || []).map(item => {
        return `<p class="text-sm font-semibold text-white mt-1">${esc(itemName(item))} <span class="text-slate-400 font-medium">· ${esc(prettySize(item.size_label))} × ${item.qty || 1}</span></p>`;
    }).join('');
}

function renderLookup() {
    const box = document.getElementById('lookup-results');
    const btn = document.getElementById('lookup-btn');
    if (btn) {
        btn.textContent = lookup.loading ? t('looking') : t('lookUp');
        btn.disabled = lookup.loading;
    }
    if (!box) return;
    if (lookup.error) {
        box.innerHTML = `<p class="mt-3 text-sm text-red-300">${esc(lookup.error)}</p>`;
        return;
    }
    if (lookup.note === 'cancelled' && (!lookup.orders || !lookup.orders.length)) {
        box.innerHTML = `<p class="mt-3 text-sm text-emerald-300">${esc(t('cancelled'))}</p>`;
        return;
    }
    if (!lookup.orders) {
        box.innerHTML = '';
        return;
    }
    if (!lookup.orders.length) {
        box.innerHTML = `<p class="mt-3 text-sm text-slate-400">${esc(t('notFound'))}</p>`;
        return;
    }
    box.innerHTML = `<div class="mt-4 space-y-2">${lookup.orders.map(order => {
        const tone = order.status === 'done' ? 'text-emerald-300' : (order.status === 'paid' ? 'text-sky-300' : 'text-amber-300');
        const cancel = order.status === 'new'
            ? `<button type="button" data-guest-cancel="${order.id}" class="text-xs text-slate-400 underline underline-offset-2">${esc(t('cancel'))}</button>`
            : '';
        return `<article class="rounded-2xl border border-white/10 px-4 py-3 flex items-start justify-between gap-3">
            <div class="min-w-0">
                <p class="text-xs ${tone} font-bold">${esc(statusText(order))}</p>
                ${orderLinesHtml(order.items)}
                <p class="text-[11px] text-slate-500 mt-1">${esc(t('orderNo'))} #${order.id} · ${esc(whenText(order.created_at))}</p>
                <div class="mt-2">${cancel}</div>
            </div>
            <p class="text-sm font-bold text-gold-soft shrink-0">${esc(money(order.total))}</p>
        </article>`;
    }).join('')}</div>`;
}

function renderShop() {
    const wrap = document.getElementById('shop-wrap');
    if (shop.loading) {
        wrap.innerHTML = `<div class="py-20 text-center text-sm text-slate-500">${esc(currentLang === 'zh' ? '載入商店中…' : 'Loading the shop…')}</div>`;
        return;
    }
    if (shop.error) {
        wrap.innerHTML = `<div class="card p-8 text-center"><p class="text-slate-300">${esc(shop.error)}</p><button type="button" id="shop-retry" class="mt-4 px-4 py-2 rounded-xl bg-white/10 text-sm font-bold">${esc(t('retry'))}</button></div>`;
        return;
    }
    if (!shop.products.length) {
        wrap.innerHTML = `<div class="card p-10 text-center text-slate-400">${esc(t('empty'))}</div>`;
        return;
    }
    const visible = shop.products.filter(productMatchesFilters).slice().sort(shopOrder);
    const bar = filtersHtml();
    if (!visible.length) {
        wrap.innerHTML = bar + `<div class="card p-10 text-center text-slate-400">${esc(t('filterNone'))}</div>`;
        return;
    }
    wrap.innerHTML = bar + `<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">${visible.map(product => {
        const blurb = localized(product, 'blurb') || localized(product, 'description');
        const img = product.image_src
            ? `<img src="${esc(product.image_src)}" alt="" class="w-full h-52 object-cover bg-black/30">`
            : `<div class="w-full h-52 flex items-center justify-center bg-white/[0.03]"><span class="tracking-[0.22em] uppercase text-[11px] text-slate-600">Catch</span></div>`;
        const inCart = cart.filter(line => line.productId === product.id);
        const cartNote = inCart.length
            ? `<p class="text-[11px] font-bold text-gold-soft mt-1">${esc(inCart.map(line => line.size + ' × ' + line.qty).join(' · '))}</p>`
            : '';
        return `<article class="card card-hit overflow-hidden flex flex-col cursor-pointer" data-open="${product.id}">
            ${img}
            <div class="p-4 flex flex-col flex-1">
                <h2 class="text-lg font-bold text-white leading-tight">${esc(localized(product, 'name'))}</h2>
                ${product.comp_legal ? `<p class="mt-2"><span class="inline-flex text-[10px] font-extrabold uppercase tracking-[0.16em] text-emerald-100 bg-emerald-400/15 border border-emerald-300/40 px-2 py-0.5 rounded-full">${esc(t('compLegal'))}</span></p>` : ''}
                ${cartNote}
                <p class="text-sm text-slate-400 mt-1 clamp-2">${esc(blurb)}</p>
                <p class="text-xs text-slate-500 mt-3">${esc(t('sizeRange'))}</p>
                <div class="mt-4 flex items-end justify-between gap-3">
                    ${priceLine(product)}
                    <span class="px-3 py-2 rounded-xl text-sm font-bold bg-gradient-to-br from-amber-700 to-yellow-500 text-black">${esc(t('see'))}</span>
                </div>
            </div>
        </article>`;
    }).join('')}</div>`;
}

function bankBlock() {
    const bank = shop.bank || {};
    return `<div class="rounded-2xl border border-sky-400/20 bg-sky-400/10 p-3 text-sm space-y-1.5">
        <p><span class="text-slate-400">${esc(t('bankName'))}</span> <span class="text-white font-semibold">${esc(bank.bank_code || '')} ${esc(bank.bank_name || '')}</span></p>
        <p><span class="text-slate-400">${esc(t('account'))}</span> <span class="text-white font-mono font-semibold">${esc(bank.account_number || '')}</span></p>
        <button type="button" id="copy-account" class="text-xs font-bold text-sky-200 underline underline-offset-2">${esc(t('copy'))}</button>
    </div>`;
}

function textField(id, label, value, extra) {
    return `<label class="block text-[11px] font-bold uppercase tracking-[0.16em] text-slate-500">${esc(label)}
        <input id="${id}" ${extra || ''} class="field mt-1" value="${esc(value)}">
    </label>`;
}

function cartLinesHtml(allowRemove) {
    if (!cart.length) return '';
    return `<div class="mt-5">
        <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-slate-500">${esc(t('yourOrder'))}</p>
        <div class="mt-2 space-y-2">${cart.map(line => `<div class="flex items-start justify-between gap-3 rounded-xl bg-white/[0.04] px-3 py-2.5">
            <div class="min-w-0">
                <p class="text-sm font-bold text-white leading-tight">${esc(lineName(line))}</p>
                <p class="text-xs text-slate-400 mt-0.5">${esc(t('size'))} ${esc(line.size)} · × ${line.qty}</p>
            </div>
            <div class="text-right shrink-0">
                <p class="text-sm font-bold text-gold-soft">${esc(money(Number(line.price) * line.qty))}</p>
                ${allowRemove ? `<button type="button" data-remove="${esc(lineKey(line))}" class="mt-1 text-xs text-slate-400 underline underline-offset-2">${esc(t('remove'))}</button>` : ''}
            </div>
        </div>`).join('')}</div>
        <div class="mt-3 flex items-center justify-between">
            <p class="text-sm font-bold text-slate-300">${esc(currentLang === 'zh' ? '合計' : 'Total')}</p>
            <p class="text-xl font-extrabold text-gold-soft">${esc(money(cartTotal()))}</p>
        </div>
    </div>`;
}

function contactFields() {
    return `<label class="hp" aria-hidden="true"><span>Website</span><input id="website" tabindex="-1" autocomplete="off" value="${esc(pick.website)}"></label>
        ${textField('english-name', t('englishName'), pick.englishName, 'autocomplete="name"')}
        ${textField('chinese-name', t('chineseName'), pick.chineseName, 'autocomplete="off"')}
        ${textField('guest-phone', t('phone'), pick.phone, 'type="tel" inputmode="tel" autocomplete="tel"')}
        ${textField('line-id', t('lineId') + ' · ' + t('optional'), pick.lineId, 'autocomplete="off"')}
        ${textField('guest-email', t('email') + ' · ' + t('optional'), pick.email, 'type="email" autocomplete="email"')}
        ${textField('last-five', t('lastFive'), pick.lastFive, 'inputmode="numeric" maxlength="5" autocomplete="off"')}`;
}

function renderSheet() {
    const overlay = document.getElementById('sheet-overlay');
    const sheet = document.getElementById('sheet');
    const productMode = !!(pick.productId && !pick.doneOrder && !pick.checkout);
    sheet.classList.toggle('overflow-y-auto', !productMode);
    sheet.classList.toggle('flex', productMode);
    sheet.classList.toggle('flex-col', productMode);
    if (pick.doneOrder) {
        const order = pick.doneOrder;
        overlay.classList.remove('hidden');
        sheet.innerHTML = `<div class="p-5 sm:p-6">
            <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-gold-soft/80">${esc(t('placed'))}</p>
            <h2 class="text-2xl font-extrabold text-white mt-2">${esc(t('orderNo'))} #${order.id}</h2>
            <div class="mt-3">${orderLinesHtml(order.items)}</div>
            <p class="text-2xl font-extrabold text-gold-soft mt-3">${esc(money(order.total))}</p>
            <p class="text-sm text-slate-300 mt-4 leading-relaxed">${esc(t('bankDone'))}</p>
            <p class="text-sm text-slate-400 mt-2 leading-relaxed">${esc(t('saveLookup'))}</p>
            ${order.last_five ? `<p class="mt-3 text-sm text-white font-semibold">${esc(t('lastFive'))} · ${esc(order.last_five)}</p>` : ''}
            <div class="mt-4">${bankBlock()}</div>
            <button type="button" id="sheet-close" class="mt-6 w-full py-3.5 rounded-2xl font-bold bg-white text-black">${esc(t('close'))}</button>
        </div>`;
        return;
    }
    if (pick.checkout) {
        overlay.classList.remove('hidden');
        sheet.innerHTML = `<div class="p-5 sm:p-6">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-gold-soft/80">${esc(t('checkout'))}</p>
                    <h2 class="text-2xl font-extrabold text-white mt-1">${esc(money(cartTotal()))}</h2>
                </div>
                <button type="button" id="sheet-close" class="w-9 h-9 rounded-full bg-white/10 text-slate-200" aria-label="${esc(t('close'))}">×</button>
            </div>
            ${cartLinesHtml(true)}
            <div class="mt-5 space-y-3">
                ${bankBlock()}
                <p class="text-sm text-slate-300 leading-relaxed">${esc(t('bankHint'))}</p>
            </div>
            <p class="mt-5 text-[11px] font-bold uppercase tracking-[0.18em] text-slate-500">${esc(t('details'))}</p>
            <p class="mt-1 text-sm text-slate-400">${esc(t('detailsHint'))}</p>
            <div class="mt-3 space-y-3">${contactFields()}</div>
            ${pick.error ? `<p class="mt-3 text-sm text-red-300">${esc(pick.error)}</p>` : ''}
            <button type="button" id="place-order" class="mt-5 w-full py-3.5 rounded-2xl font-extrabold text-black bg-gradient-to-br from-amber-600 to-yellow-400 disabled:opacity-50" ${pick.placing || !cart.length ? 'disabled' : ''}>${esc(pick.placing ? t('placing') : t('place'))} · ${esc(money(cartTotal()))}</button>
        </div>`;
        return;
    }
    const product = shop.products.find(p => p.id === pick.productId);
    if (!product) {
        overlay.classList.add('hidden');
        sheet.innerHTML = '';
        return;
    }
    if (pick.qty > 10) pick.qty = 10;
    if (pick.qty < 1) pick.qty = 1;
    const lineTotal = piecePrice(product, pick.piece) * pick.qty;
    const desc = localized(product, 'description') || localized(product, 'blurb');
    overlay.classList.remove('hidden');
    sheet.innerHTML = `<div class="overflow-y-auto flex-1 min-h-0 p-5 sm:p-6">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="text-2xl font-extrabold text-white leading-tight">${esc(localized(product, 'name'))}</h2>
                ${product.comp_legal ? `<p class="mt-2"><span class="inline-flex text-[10px] font-extrabold uppercase tracking-[0.16em] text-emerald-100 bg-emerald-400/15 border border-emerald-300/40 px-2 py-0.5 rounded-full">${esc(t('compLegal'))}</span></p>` : ''}
                    <div class="mt-1">${priceLine(product)}</div>
                </div>
                <button type="button" id="sheet-close" class="w-9 h-9 rounded-full bg-white/10 text-slate-200" aria-label="${esc(t('close'))}">×</button>
            </div>
            ${product.image_src ? `<img src="${esc(product.image_src)}" alt="" class="mt-4 w-full h-56 object-cover rounded-2xl bg-black/30">` : ''}
            ${desc ? `<p class="mt-4 text-sm text-slate-300 leading-relaxed whitespace-pre-wrap">${esc(desc)}</p>` : ''}
            ${piecePicker(product)}
        ${sizeGroupsHtml()}
            <div class="mt-5 flex items-center justify-between">
                <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-slate-500">${esc(t('qty'))}</p>
                <div class="flex items-center gap-3">
                    <button type="button" id="qty-minus" class="w-10 h-10 rounded-full bg-white/10 font-bold">−</button>
                    <span class="w-6 text-center font-bold">${pick.qty}</span>
                    <button type="button" id="qty-plus" class="w-10 h-10 rounded-full bg-white/10 font-bold">+</button>
                </div>
            </div>
            ${pick.notice ? `<p class="mt-4 text-sm text-emerald-300">${esc(pick.notice)}</p>` : ''}
            ${pick.error ? `<p class="mt-3 text-sm text-red-300">${esc(pick.error)}</p>` : ''}
            ${cartLinesHtml(true)}
</div>
<div class="shrink-0 border-t border-white/10 bg-[#10101c] px-5 py-4 space-y-2">
            <button type="button" id="add-order" class="w-full py-3.5 rounded-2xl font-extrabold text-black bg-gradient-to-br from-amber-600 to-yellow-400">${esc(t('orderBtn'))} · ${esc(money(lineTotal))}</button>
            ${cart.length ? `<button type="button" id="open-checkout" class="w-full py-2 text-sm font-bold text-gold-soft">${esc(t('checkout'))} · ${esc(money(cartTotal()))}</button>` : `<p class="text-center text-xs text-slate-500">${esc(t('orderHint'))}</p>`}
        </div>`;
}

function renderCartBar() {
    const bar = document.getElementById('cart-bar');
    const open = cart.length > 0 && !pick.productId && !pick.checkout && !pick.doneOrder;
    bar.classList.toggle('hidden', !open);
    document.getElementById('page-main').classList.toggle('pb-28', open);
    if (!open) return;
    document.getElementById('cart-count').textContent = cartCount() + (currentLang === 'zh' ? ' 件' : ' items');
    document.getElementById('cart-total').textContent = money(cartTotal());
    document.getElementById('cart-checkout').textContent = t('checkout');
}

function render() {
    renderLookup();
    renderShop();
    renderCartBar();
    if (pick.productId || pick.checkout || pick.doneOrder) renderSheet();
}

async function loadShop() {
    shop.loading = true;
    shop.error = '';
    render();
    try {
        const res = await fetch(GEAR_API + '?view=public&catalog=' + CATALOG, { cache: 'no-store' });
        const data = await res.json();
        if (!data.success) throw new Error(errText(data));
        shop.products = data.products || [];
        shop.bank = data.bank || {};
    } catch (error) {
        shop.error = error.message || t('network');
    } finally {
        shop.loading = false;
        render();
    }
}

function openProduct(id) {
    pick.productId = id;
    pick.checkout = false;
    pick.doneOrder = null;
    pick.piece = '';
    pick.sizeGroup = '';
    pick.sizeLabel = '';
    pick.qty = 1;
    pick.error = '';
    pick.notice = '';
    pick.placing = false;
    render();
}

function closeSheet() {
    pick.productId = null;
    pick.checkout = false;
    pick.doneOrder = null;
    pick.error = '';
    pick.notice = '';
    document.getElementById('sheet-overlay').classList.add('hidden');
    renderCartBar();
}

function addToOrder() {
    const product = shop.products.find(p => p.id === pick.productId);
    if (!product) return;
    pick.error = '';
    pick.notice = '';
    if (isDualProduct(product) && pick.piece !== 'rashguard' && pick.piece !== 'shorts') {
        pick.error = t('needPiece');
        renderSheet();
        return;
    }
    if (!pick.sizeGroup || !pick.sizeLabel) {
        pick.error = t('needSize');
        renderSheet();
        return;
    }
    const piece = isDualProduct(product) ? pick.piece : '';
    const existing = cart.find(line => line.sizeGroup === pick.sizeGroup && line.sizeLabel === pick.sizeLabel && line.productId === product.id && (line.piece || '') === piece);
    const next = (existing ? existing.qty : 0) + pick.qty;
    if (next > 10) {
        pick.error = t('qtyBad');
        renderSheet();
        return;
    }
    if (!existing && cart.length >= 12) {
        pick.error = t('tooMany');
        renderSheet();
        return;
    }
    if (existing) {
        existing.qty = next;
        existing.price = piecePrice(product, piece);
        existing.size = chosenSizeText();
    } else {
        cart.push({
            productId: product.id,
            piece,
            sizeGroup: pick.sizeGroup,
            sizeLabel: pick.sizeLabel,
            qty: pick.qty,
            name: product.name,
            nameZh: product.name_zh || '',
            size: chosenSizeText(),
            price: piecePrice(product, piece)
        });
    }
    pick.qty = 1;
    pick.notice = t('added');
    render();
}

function openCheckout() {
    if (!cart.length) {
        pick.error = t('needItems');
        renderSheet();
        return;
    }
    pick.productId = null;
    pick.doneOrder = null;
    pick.checkout = true;
    pick.error = '';
    pick.notice = '';
    pick.placing = false;
    render();
}

function lineKey(line) {
    return line.productId + '|' + (line.piece || '') + '|' + line.sizeGroup + '|' + line.sizeLabel;
}
function removeLine(key) {
    cart = cart.filter(line => lineKey(line) !== key);
    if (!cart.length && pick.checkout) {
        pick.checkout = false;
        document.getElementById('sheet-overlay').classList.add('hidden');
    }
    render();
}

function readSheetFields() {
    const read = id => {
        const el = document.getElementById(id);
        return el ? el.value : null;
    };
    const english = read('english-name');
    if (english !== null) pick.englishName = english.trim();
    const chinese = read('chinese-name');
    if (chinese !== null) pick.chineseName = chinese.trim();
    const phone = read('guest-phone');
    if (phone !== null) pick.phone = phone.trim();
    const line = read('line-id');
    if (line !== null) pick.lineId = line.trim();
    const email = read('guest-email');
    if (email !== null) pick.email = email.trim();
    const last = read('last-five');
    if (last !== null) pick.lastFive = digitsOnly(last).slice(0, 5);
    const website = read('website');
    if (website !== null) pick.website = website;
}

async function placeOrder() {
    if (pick.placing) return;
    readSheetFields();
    pick.error = '';
    if (!cart.length) { pick.error = t('needItems'); renderSheet(); return; }
    if (!pick.englishName && !pick.chineseName) { pick.error = t('needName'); renderSheet(); return; }
    if (digitsOnly(pick.phone).length < 8) { pick.error = t('needPhone'); renderSheet(); return; }
    if (!emailOk(pick.email)) { pick.error = t('needEmail'); renderSheet(); return; }
    if (!/^\d{5}$/.test(pick.lastFive)) { pick.error = t('digits'); renderSheet(); return; }
    pick.placing = true;
    renderSheet();
    try {
        const res = await fetch(GEAR_API, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: 'place_guest_order',
                catalog: CATALOG,
                items: cart.map(line => ({ product_id: line.productId, size_group: line.sizeGroup, size: line.sizeLabel, qty: line.qty, piece: line.piece || '' })),
                english_name: pick.englishName,
                chinese_name: pick.chineseName,
                phone: pick.phone,
                line_id: pick.lineId,
                email: pick.email,
                last_five: pick.lastFive,
                website: pick.website
            })
        });
        const data = await res.json().catch(() => ({}));
        if (!data.success) throw new Error(errText(data));
        shop.products = data.products || shop.products;
        const phoneInput = document.getElementById('lookup-phone');
        const lastInput = document.getElementById('lookup-last');
        if (phoneInput) phoneInput.value = pick.phone;
        if (lastInput) lastInput.value = pick.lastFive;
        cart = [];
        pick.productId = null;
        pick.checkout = false;
        pick.doneOrder = data.order;
        pick.placing = false;
        render();
    } catch (error) {
        pick.placing = false;
        pick.error = error.message || t('network');
        renderSheet();
    }
}

async function lookupOrder() {
    if (lookup.loading) return;
    const phone = document.getElementById('lookup-phone').value.trim();
    const lastFive = digitsOnly(document.getElementById('lookup-last').value).slice(0, 5);
    document.getElementById('lookup-last').value = lastFive;
    lookup.loading = true;
    lookup.error = '';
    lookup.note = '';
    lookup.orders = null;
    renderLookup();
    try {
        const res = await fetch(GEAR_API, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'lookup_guest_order', catalog: CATALOG, phone, last_five: lastFive })
        });
        const data = await res.json().catch(() => ({}));
        if (!data.success) throw new Error(errText(data));
        lookup.orders = data.orders || [];
    } catch (error) {
        lookup.error = error.message || t('network');
        lookup.orders = null;
    } finally {
        lookup.loading = false;
        renderLookup();
    }
}

async function cancelGuestOrder(id) {
    if (!window.confirm(t('cancelAsk'))) return;
    const phone = document.getElementById('lookup-phone').value.trim();
    const lastFive = digitsOnly(document.getElementById('lookup-last').value).slice(0, 5);
    const res = await fetch(GEAR_API, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'cancel_guest_order', catalog: CATALOG, order_id: id, phone, last_five: lastFive })
    });
    const data = await res.json().catch(() => ({}));
    if (!data.success) {
        lookup.error = errText(data);
        lookup.note = '';
        renderLookup();
        return;
    }
    if (data.products) shop.products = data.products;
    lookup.orders = data.orders || [];
    lookup.error = '';
    lookup.note = lookup.orders.length ? '' : 'cancelled';
    render();
}

document.getElementById('lookup-wrap').addEventListener('click', event => {
    if (event.target.closest('#lookup-btn')) { lookupOrder(); return; }
    const cancel = event.target.closest('[data-guest-cancel]');
    if (cancel) cancelGuestOrder(Number(cancel.dataset.guestCancel));
});
document.getElementById('lookup-last').addEventListener('input', event => {
    event.target.value = digitsOnly(event.target.value).slice(0, 5);
});
document.getElementById('shop-wrap').addEventListener('click', event => {
    if (event.target.closest('#shop-retry')) { loadShop(); return; }
    const filterBtn = event.target.closest('[data-filter]');
    if (filterBtn) {
        const id = filterBtn.dataset.filter || '';
        activeFilters[id] = !activeFilters[id];
        renderShop();
        return;
    }
    const btn = event.target.closest('[data-open]');
    if (btn) openProduct(Number(btn.dataset.open));
});
document.getElementById('cart-checkout').addEventListener('click', openCheckout);
document.getElementById('sheet').addEventListener('click', event => {
    readSheetFields();
    if (event.target.closest('#sheet-close')) { closeSheet(); return; }
    const removeBtn = event.target.closest('[data-remove]');
    if (removeBtn) { removeLine(removeBtn.dataset.remove || ''); return; }
    const pieceBtn = event.target.closest('[data-piece]');
    if (pieceBtn) {
        pick.piece = pieceBtn.dataset.piece || '';
        pick.error = '';
        pick.notice = '';
        renderSheet();
        return;
    }
    const sizeBtn = event.target.closest('[data-size-label]');
    if (sizeBtn) {
        pick.sizeGroup = sizeBtn.dataset.group || '';
        pick.sizeLabel = sizeBtn.dataset.sizeLabel || '';
        pick.qty = 1;
        pick.error = '';
        pick.notice = '';
        renderSheet();
        return;
    }
    if (event.target.closest('#qty-minus')) {
        pick.qty = Math.max(1, pick.qty - 1);
        pick.notice = '';
        renderSheet();
        return;
    }
    if (event.target.closest('#qty-plus')) {
        pick.qty = Math.min(10, pick.qty + 1);
        pick.notice = '';
        renderSheet();
        return;
    }
    if (event.target.closest('#add-order')) { addToOrder(); return; }
    if (event.target.closest('#open-checkout')) { openCheckout(); return; }
    if (event.target.closest('#place-order')) { placeOrder(); return; }
    if (event.target.closest('#copy-account')) {
        const num = (shop.bank && shop.bank.account_number) || '';
        const btn = event.target.closest('#copy-account');
        navigator.clipboard?.writeText(num).then(() => { btn.textContent = t('copied'); }).catch(() => {});
    }
});
document.getElementById('sheet').addEventListener('input', event => {
    if (event.target.id === 'last-five') {
        pick.lastFive = digitsOnly(event.target.value).slice(0, 5);
        event.target.value = pick.lastFive;
        return;
    }
    const map = {
        'english-name': 'englishName',
        'chinese-name': 'chineseName',
        'guest-phone': 'phone',
        'line-id': 'lineId',
        'guest-email': 'email',
        'website': 'website'
    };
    if (map[event.target.id]) pick[map[event.target.id]] = event.target.value;
});
document.getElementById('sheet-overlay').addEventListener('click', event => {
    if (event.target.id === 'sheet-overlay') closeSheet();
});

currentLang = (window.MemberLang && MemberLang.resolveCurrentLang() === 'zh') ? 'zh' : 'en';
if (window.MemberLang) {
    MemberLang.init({
        dashboardToggle: true,
        enSelectors: ['#lang-en-desktop'],
        zhSelectors: ['#lang-zh-desktop'],
        onUpdate(lang) {
            currentLang = lang === 'zh' ? 'zh' : 'en';
            render();
        }
    });
}
loadShop();
</script>
<?php endif; ?>
</body>
</html>
