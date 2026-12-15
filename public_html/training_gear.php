<?php
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(0);

require_once "session_middleware.php";
require_once "db_config.php";
if (is_readable(__DIR__ . '/includes/member_lang_helpers.php')) {
    require_once "includes/member_lang_helpers.php";
} else {
    function normalize_member_lang($lang) { return in_array($lang, ['en', 'zh', 'ja'], true) ? $lang : 'en'; }
    function member_lang_html_attr($lang) { return $lang === 'zh' ? 'zh-Hant' : ($lang === 'ja' ? 'ja' : 'en'); }
    function fetch_member_default_language($link, $user_id) { return 'en'; }
    function member_lang_script_tags() { return ''; }
}

ensureSessionStarted();
requireLogin();

$is_view_as = isset($_SESSION['view_as_user_id']) && ($_SESSION['role'] ?? '') === 'admin';
$user_id = $is_view_as ? (int) $_SESSION['view_as_user_id'] : (int) ($_SESSION['id'] ?? 0);
$view_as_name = $is_view_as ? (string) ($_SESSION['view_as_user_name'] ?? '') : '';

if (isset($_SESSION['lang']) && $_SESSION['lang'] !== '') {
    $member_default_lang = normalize_member_lang($_SESSION['lang']);
} elseif (function_exists('fetch_member_default_language') && $user_id > 0) {
    $member_default_lang = fetch_member_default_language($link, $user_id);
} else {
    $member_default_lang = 'en';
}

$gear_api = app_path('/api/gear-shop.php');
if (isset($link) && $link instanceof mysqli) {
    mysqli_close($link);
}
?>
<!DOCTYPE html>
<html lang="<?php echo htmlspecialchars(member_lang_html_attr($member_default_lang), ENT_QUOTES, 'UTF-8'); ?>">
<head>
    <meta charset="UTF-8">
    <title>Training gear — Catch Jiu Jitsu</title>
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
        #sheet-overlay.hidden { display: none !important; }
    </style>
</head>
<body>
<header class="topbar sticky top-0 z-30">
    <div class="max-w-5xl mx-auto px-4 h-14 flex items-center justify-between gap-3">
        <a href="dashboard.php" class="inline-flex items-center gap-1.5 text-sm text-slate-400 hover:text-white">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            <span class="lang" data-lang-en="Dashboard" data-lang-zh="會員中心" data-lang-ja="ダッシュボード">Dashboard</span>
        </a>
        <div class="text-sm font-semibold tracking-wide text-slate-200 lang" data-lang-en="Training gear" data-lang-zh="訓練裝備" data-lang-ja="トレーニング用品">Training gear</div>
        <div class="flex items-center gap-1 text-xs">
            <button id="lang-en-desktop" type="button" class="font-bold text-gold-soft px-1">EN</button>
            <span class="text-slate-700">|</span>
            <button id="lang-zh-desktop" type="button" class="text-slate-500 px-1">中文</button>
        </div>
    </div>
</header>

<main class="max-w-5xl mx-auto px-4 py-6 sm:py-8">
    <?php if ($is_view_as && $view_as_name !== ''): ?>
    <p class="mb-4 text-xs text-amber-200/90">Viewing as <?php echo htmlspecialchars($view_as_name, ENT_QUOTES, 'UTF-8'); ?></p>
    <?php endif; ?>

    <div class="mb-6">
        <p class="text-[11px] font-bold uppercase tracking-[0.28em] text-gold-soft/70 mb-2 lang" data-lang-en="Academy shop" data-lang-zh="學院商店" data-lang-ja="アカデミーショップ">Academy shop</p>
        <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight text-white lang" data-lang-en="Training gear" data-lang-zh="訓練裝備" data-lang-ja="トレーニング用品">Training gear</h1>
        <p class="text-sm text-slate-400 mt-2 max-w-xl lang" data-lang-en="Pick your size, then pay by cash at the desk or by bank transfer." data-lang-zh="選擇尺寸，然後以現金或銀行轉帳付款。" data-lang-ja="サイズを選んで、現金または銀行振込で支払います。">Pick your size, then pay by cash at the desk or by bank transfer.</p>
    </div>

    <section id="orders-wrap" class="hidden mb-8"></section>
    <section id="shop-wrap">
        <div class="flex items-center justify-center py-20 text-slate-500">
            <p class="text-sm lang" data-lang-en="Loading the shop…" data-lang-zh="載入商店中…" data-lang-ja="読み込み中…">Loading the shop…</p>
        </div>
    </section>
</main>

<div id="sheet-overlay" class="hidden fixed inset-0 z-50 bg-black/70 backdrop-blur-sm flex items-end sm:items-center justify-center p-0 sm:p-6">
    <div id="sheet" class="sheet w-full sm:max-w-lg max-h-[94vh] overflow-y-auto rounded-t-3xl sm:rounded-3xl"></div>
</div>

<?php echo member_lang_script_tags(); ?>
<script>window.__memberDefaultLang = <?php echo json_encode($member_default_lang); ?>;</script>
<script>
const GEAR_API = <?php echo json_encode($gear_api); ?>;
const COPY = {
    en: {
        empty: 'Nothing is in the shop yet. Check back soon.',
        yourOrders: 'Your orders',
        see: 'See details & order',
        compLegal: 'Comp Legal',
        soldOut: 'Sold out',
        onlyLeft: 'Only {n} left',
        inStock: 'In stock',
        size: 'Size',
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
        place: 'Place order',
        placing: 'Placing order…',
        needSize: 'Choose a size first.',
        needPay: 'Choose cash or bank transfer.',
        placed: 'Order placed',
        orderNo: 'Order',
        cashDone: 'Bring cash to the front desk. We are holding this for you.',
        bankDone: 'We will confirm the transfer with those last 5 digits, then you can pick it up at the desk.',
        close: 'Back to the shop',
        cancel: 'Cancel order',
        cancelAsk: 'Cancel this order?',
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
        empty: '商店還沒有商品，請稍後再來。',
        yourOrders: '我的訂單',
        see: '查看並訂購',
        compLegal: '比賽合法',
        soldOut: '售完',
        onlyLeft: '只剩 {n} 件',
        inStock: '有庫存',
        size: '尺寸',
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
        place: '送出訂單',
        placing: '送出中…',
        needSize: '請先選擇尺寸。',
        needPay: '請選擇現金或銀行轉帳。',
        placed: '訂單已送出',
        orderNo: '訂單',
        cashDone: '請到櫃檯付現金。我們已為你保留這個尺寸。',
        bankDone: '我們會用末五碼確認轉帳，確認後可到櫃檯取貨。',
        close: '回到商店',
        cancel: '取消訂單',
        cancelAsk: '要取消這筆訂單嗎？',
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
const pick = { productId: null, variantId: null, qty: 1, method: '', lastFive: '', placing: false, doneOrder: null, error: '' };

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
                    <p class="text-sm font-semibold text-white mt-0.5 truncate">${esc(name)} <span class="text-slate-400 font-medium">· ${esc(item.size_label || '')} × ${item.qty || 1}</span></p>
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
    wrap.innerHTML = `<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">${shop.products.map(product => {
        const sizes = product.sizes || [];
        const any = sizes.some(s => s.stock > 0);
        const blurb = localized(product, 'blurb') || localized(product, 'description');
        const img = product.image_src
            ? `<img src="${esc(product.image_src)}" alt="" class="w-full h-52 object-cover bg-black/30">`
            : `<div class="w-full h-52 flex items-center justify-center bg-white/[0.03]"><span class="tracking-[0.22em] uppercase text-[11px] text-slate-600">Catch</span></div>`;
        const sizeLine = sizes.map(s => `<span class="${s.stock > 0 ? 'text-slate-300' : 'text-slate-600 line-through'}">${esc(s.label)}</span>`).join('<span class="text-slate-700"> · </span>');
        const sold = any ? '' : `<p class="text-[11px] font-bold uppercase tracking-wider text-red-300 mb-1">${esc(t('soldOut'))}</p>`;
        return `<article class="card card-hit overflow-hidden flex flex-col cursor-pointer" data-open="${product.id}">
            ${img}
            <div class="p-4 flex flex-col flex-1">
                <h2 class="text-lg font-bold text-white leading-tight">${esc(localized(product, 'name'))}</h2>
                ${product.comp_legal ? `<p class="mt-2"><span class="inline-flex text-[10px] font-extrabold uppercase tracking-[0.16em] text-emerald-100 bg-emerald-400/15 border border-emerald-300/40 px-2 py-0.5 rounded-full">${esc(t('compLegal'))}</span></p>` : ''}
                ${sold}
                <p class="text-sm text-slate-400 mt-1 clamp-2">${esc(blurb)}</p>
                <p class="text-xs text-slate-500 mt-3">${sizeLine || esc(t('soldOut'))}</p>
                <div class="mt-4 flex items-end justify-between gap-3">
                    <p class="text-xl font-extrabold text-gold-soft">${esc(money(product.price))}</p>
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
            <p class="text-slate-300 mt-3">${esc(name)} · ${esc(item.size_label || '')} × ${item.qty || 1}</p>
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
    const sizes = product.sizes || [];
    const selected = sizes.find(s => s.id === pick.variantId);
    const maxQty = selected ? Math.min(10, Number(selected.stock || 0)) : 1;
    if (pick.qty > maxQty) pick.qty = Math.max(1, maxQty);
    const desc = localized(product, 'description') || localized(product, 'blurb');
    overlay.classList.remove('hidden');
    sheet.innerHTML = `<div class="p-5 sm:p-6">
        <div class="flex items-start justify-between gap-3">
            <div>
                <h2 class="text-2xl font-extrabold text-white leading-tight">${esc(localized(product, 'name'))}</h2>
                ${product.comp_legal ? `<p class="mt-2"><span class="inline-flex text-[10px] font-extrabold uppercase tracking-[0.16em] text-emerald-100 bg-emerald-400/15 border border-emerald-300/40 px-2 py-0.5 rounded-full">${esc(t('compLegal'))}</span></p>` : ''}
                <p class="text-xl font-extrabold text-gold-soft mt-1">${esc(money(product.price))}</p>
            </div>
            <button type="button" id="sheet-close" class="w-9 h-9 rounded-full bg-white/10 text-slate-200" aria-label="${esc(t('close'))}">×</button>
        </div>
        ${product.image_src ? `<img src="${esc(product.image_src)}" alt="" class="mt-4 w-full h-56 object-cover rounded-2xl bg-black/30">` : ''}
        ${desc ? `<p class="mt-4 text-sm text-slate-300 leading-relaxed whitespace-pre-wrap">${esc(desc)}</p>` : ''}
        <p class="mt-5 text-[11px] font-bold uppercase tracking-[0.18em] text-slate-500">${esc(t('size'))}</p>
        <div class="mt-2 flex flex-wrap gap-2">${sizes.map(size => {
            const on = size.id === pick.variantId;
            return `<button type="button" class="size-chip ${on ? 'on' : ''}" data-size="${size.id}" ${size.stock > 0 ? '' : 'disabled'}><span>${esc(size.label)}</span><span class="size-stock">${esc(stockNote(size))}</span></button>`;
        }).join('')}</div>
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
        <button type="button" id="place-order" class="mt-5 w-full py-3.5 rounded-2xl font-extrabold text-black bg-gradient-to-br from-amber-600 to-yellow-400 disabled:opacity-50" ${pick.placing ? 'disabled' : ''}>${esc(pick.placing ? t('placing') : t('place'))} · ${esc(money(Number(product.price) * pick.qty))}</button>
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
        const res = await fetch(GEAR_API, { credentials: 'same-origin', cache: 'no-store' });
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
    pick.variantId = null;
    pick.qty = 1;
    pick.method = '';
    pick.lastFive = '';
    pick.error = '';
    pick.placing = false;
    const product = shop.products.find(p => p.id === id);
    const available = (product?.sizes || []).filter(s => s.stock > 0);
    if (available.length === 1) pick.variantId = available[0].id;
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
    if (!pick.variantId) { pick.error = t('needSize'); renderSheet(); return; }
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
                product_id: pick.productId,
                variant_id: pick.variantId,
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
        body: JSON.stringify({ action: 'cancel_order', order_id: id })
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
    const btn = event.target.closest('[data-open]');
    if (btn) openProduct(Number(btn.dataset.open));
});
document.getElementById('sheet').addEventListener('click', event => {
    if (event.target.closest('#sheet-close')) { closeSheet(); return; }
    const sizeBtn = event.target.closest('[data-size]');
    if (sizeBtn) { pick.variantId = Number(sizeBtn.dataset.size); pick.qty = 1; pick.error = ''; renderSheet(); return; }
    if (event.target.closest('#qty-minus')) { pick.qty = Math.max(1, pick.qty - 1); renderSheet(); return; }
    if (event.target.closest('#qty-plus')) {
        const product = shop.products.find(p => p.id === pick.productId);
        const size = (product?.sizes || []).find(s => s.id === pick.variantId);
        const max = size ? Math.min(10, Number(size.stock || 0)) : 1;
        pick.qty = Math.min(max, pick.qty + 1);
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

currentLang = MemberLang.resolveCurrentLang();
MemberLang.init({
    dashboardToggle: true,
    enSelectors: ['#lang-en-desktop'],
    zhSelectors: ['#lang-zh-desktop'],
    onUpdate(lang) {
        currentLang = lang === 'zh' ? 'zh' : 'en';
        render();
    }
});
loadShop();
</script>
</body>
</html>
