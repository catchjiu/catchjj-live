/* Training gear desk — orders and stock for the member-update app. */
(function () {
    const API = '../../api/gear-shop.php';
    const Gear = {
        loading: false,
        loaded: false,
        mode: 'orders',
        products: [],
        orders: [],
        openCount: 0,
        newCount: 0,
        paidCount: 0,
        error: '',
        showDone: false,
        busy: false,
        draft: null,
        shop: 'gear'
    };

    const $ = id => document.getElementById(id);
    const g = (en, zh) => (window.StaffI18n && StaffI18n.current() === 'zh' ? zh : en);
    const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    function money(n) {
        const v = Number(n || 0);
        const digits = Math.abs(v - Math.round(v)) < 0.001 ? 0 : 2;
        return 'NT$' + v.toLocaleString(undefined, { minimumFractionDigits: digits, maximumFractionDigits: digits });
    }

    function whenText(iso) {
        const d = new Date(String(iso || '').replace(' ', 'T'));
        if (Number.isNaN(d.getTime())) return '';
        const mins = Math.round((Date.now() - d.getTime()) / 60000);
        if (mins < 1) return g('Just now', '剛剛');
        if (mins < 60) return g(mins + 'm ago', mins + ' 分鐘前');
        if (mins < 60 * 24) return g(Math.round(mins / 60) + 'h ago', Math.round(mins / 60) + ' 小時前');
        return d.toLocaleString(g('en-US', 'zh-TW'), { month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit' });
    }

    function itemName(item) {
        if (window.StaffI18n && StaffI18n.current() === 'zh' && item.product_name_zh) return item.product_name_zh;
        return item.product_name || '';
    }

    function productName(product) {
        if (window.StaffI18n && StaffI18n.current() === 'zh' && product.name_zh) return product.name_zh;
        return product.name || '';
    }

    function updateGearBadge() {
        const badge = $('gear-open-badge');
        const navBtn = document.querySelector('[data-main-tab="gear"]');
        const count = Gear.openCount || 0;
        if (!badge) return;
        if (count > 0) {
            badge.textContent = count > 99 ? '99+' : String(count);
            badge.classList.remove('hidden');
            badge.classList.add('flex');
            navBtn?.classList.add('nav-has-alert');
        } else {
            badge.classList.add('hidden');
            badge.classList.remove('flex');
            navBtn?.classList.remove('nav-has-alert');
        }
    }

    function ordersForShop() {
        return Gear.orders.filter(order => (order.catalog || 'gear') === Gear.shop);
    }

    function setSubtitle() {
        const el = $('gear-subtitle');
        if (!el) return;
        const title = $('gear-title');
        if (title) {
            const en = Gear.shop === 'preorder' ? 'Pre-order' : 'Training gear';
            const zh = Gear.shop === 'preorder' ? '預購' : '訓練裝備';
            title.dataset.en = en;
            title.dataset.zh = zh;
            title.textContent = g(en, zh);
        }
        if (Gear.mode === 'stock') {
            el.textContent = Gear.shop === 'preorder'
                ? g('Items on catchjj.com/pre-order. Tap + or − to change stock.', 'catchjj.com/pre-order 上的商品。用 ＋ 或 − 調整庫存。')
                : g('Tap + or − to change what is on the shelf.', '用 ＋ 或 − 調整架上的數量。');
            return;
        }
        const open = ordersForShop();
        const newCount = open.filter(order => order.status === 'new').length;
        const paidCount = open.filter(order => order.status === 'paid').length;
        if (newCount && paidCount) {
            el.textContent = g(
                newCount + ' waiting for payment · ' + paidCount + ' ready to hand over',
                newCount + ' 筆待付款 · ' + paidCount + ' 筆可取貨'
            );
        } else if (newCount) {
            el.textContent = g(newCount + ' waiting for payment', newCount + ' 筆待付款');
        } else if (paidCount) {
            el.textContent = g(paidCount + ' ready to hand over', paidCount + ' 筆可取貨');
        } else {
            el.textContent = g('No open orders', '沒有未完成的訂單');
        }
    }

    function orderCard(order) {
        const waiting = order.status === 'new';
        const cash = order.payment_method === 'cash';
        const payLabel = cash
            ? g('Cash at the desk', '櫃檯現金')
            : g('Bank transfer', '銀行轉帳') + (order.last_five ? ' · ' + order.last_five : '');
        const guest = !!order.is_guest;
        const phone = order.phone
            ? `<a href="tel:${esc(order.phone)}" class="block text-xs text-sky-300 font-semibold mt-1">${esc(order.phone)}</a>`
            : '';
        const nick = order.nickname && order.nickname !== order.member_name
            ? `<p class="text-xs text-gold-soft/80">${esc(order.nickname)}</p>`
            : '';
        const line = guest && order.line_id
            ? `<p class="text-xs text-slate-300 mt-1">LINE ${esc(order.line_id)}</p>`
            : '';
        const mail = guest && order.email
            ? `<a href="mailto:${esc(order.email)}" class="block text-xs text-sky-300 mt-1 break-all">${esc(order.email)}</a>`
            : '';
        const guestMark = guest
            ? `<span class="ml-2 align-middle inline-block text-[10px] font-bold uppercase tracking-wider text-amber-200 bg-amber-400/15 px-1.5 py-0.5 rounded">${esc(g('Guest', '非會員'))}</span>`
            : '';
        const preorderMark = order.catalog === 'preorder'
            ? `<span class="ml-2 align-middle inline-block text-[10px] font-bold uppercase tracking-wider text-sky-200 bg-sky-400/15 px-1.5 py-0.5 rounded">${esc(g('Pre-order', '預購'))}</span>`
            : '';
        let actions = '';
        if (waiting && cash) {
            actions = `
                <button type="button" data-gear-status="done" data-order="${order.id}" class="w-full min-h-[52px] rounded-2xl font-extrabold text-black bg-gradient-to-br from-emerald-400 to-emerald-600">${esc(g('Paid and handed over', '已收款並交貨'))}</button>
                <button type="button" data-gear-status="paid" data-order="${order.id}" class="w-full py-2 text-sm font-bold text-gold-soft">${esc(g('Payment received — hold it', '已收款，先留著'))}</button>`;
        } else if (waiting) {
            actions = `
                <button type="button" data-gear-status="paid" data-order="${order.id}" class="w-full min-h-[52px] rounded-2xl font-extrabold text-black bg-gradient-to-br from-amber-500 to-yellow-400">${esc(g('Payment received', '已收到款項'))}</button>
                <button type="button" data-gear-status="done" data-order="${order.id}" class="w-full py-2 text-sm font-bold text-slate-300">${esc(g('Paid and handed over', '已收款並交貨'))}</button>`;
        } else if (order.status === 'paid') {
            actions = `<button type="button" data-gear-status="done" data-order="${order.id}" class="w-full min-h-[52px] rounded-2xl font-extrabold text-black bg-gradient-to-br from-emerald-400 to-emerald-600">${esc(g('Handed over', '已交貨'))}</button>`;
        }
        const cancel = (waiting || order.status === 'paid')
            ? `<button type="button" data-gear-status="cancelled" data-order="${order.id}" class="w-full py-1 text-xs text-red-300/80">${esc(g('Cancel order', '取消訂單'))}</button>`
            : '';
        const badge = waiting
            ? g('Waiting for payment', '待付款')
            : (order.status === 'paid' ? g('Ready to hand over', '可取貨') : g('Done', '已完成'));
        const badgeTone = waiting ? 'text-amber-300' : (order.status === 'paid' ? 'text-emerald-300' : 'text-slate-500');
        return `<article class="lux-card p-4 space-y-3">
            <div class="flex items-start justify-between gap-3">
                <p class="text-[11px] font-bold uppercase tracking-[0.16em] ${badgeTone}">${esc(badge)}</p>
                <p class="text-[11px] text-slate-500">${esc(whenText(order.created_at))}</p>
            </div>
            <div>
                <p class="text-xl font-extrabold text-white leading-tight">${esc(order.member_name || '')}${guestMark}${preorderMark}</p>
                ${nick}
                ${phone}
                ${line}
                ${mail}
            </div>
            <div class="rounded-xl bg-white/[0.04] px-3 py-2.5 divide-y divide-white/5">${(order.items || []).map(item => `
                <div class="py-2 first:pt-0 last:pb-0">
                    <p class="text-base font-bold text-slate-100">${esc(itemName(item))}</p>
                    <p class="text-sm text-slate-300 mt-0.5">${esc(g('Size', '尺寸'))} ${esc(item.size_label || '—')} · × ${item.qty || 1}</p>
                </div>`).join('') || `<p class="text-sm text-slate-400">—</p>`}
            </div>
            <div class="flex items-center justify-between">
                <p class="text-sm font-semibold ${cash ? 'text-slate-200' : 'text-sky-200'}">${esc(payLabel)}</p>
                <p class="text-lg font-extrabold text-gold-soft">${esc(money(order.total))}</p>
            </div>
            <div class="space-y-1">${actions}${cancel}</div>
        </article>`;
    }

    function stockCard(product) {
        const hidden = !product.is_active;
        const sizes = product.sizes || [];
        const sizeRows = sizes.map(size => {
            const tone = size.stock <= 0 ? 'text-red-300' : (size.stock <= 2 ? 'text-amber-200' : 'text-white');
            return `<div class="flex items-center justify-between gap-2 py-1.5">
                <span class="text-sm font-bold text-slate-200 w-16 truncate">${esc(size.label)}</span>
                <span class="text-2xl font-extrabold tabular-nums ${tone} flex-1 text-center">${size.stock}</span>
                <div class="flex items-center gap-1.5">
                    <button type="button" data-stock="-1" data-variant="${size.id}" data-product="${product.id}" class="w-11 h-11 rounded-xl bg-white/10 text-xl font-bold" aria-label="-">−</button>
                    <button type="button" data-stock="1" data-variant="${size.id}" data-product="${product.id}" class="w-11 h-11 rounded-xl bg-white text-black text-xl font-bold" aria-label="+">+</button>
                </div>
            </div>`;
        }).join('');
        return `<article class="lux-card p-4 ${hidden ? 'opacity-60' : ''}">
            <div class="flex items-start gap-3">
                ${product.image_src ? `<img src="${esc(product.image_src)}" alt="" class="w-14 h-14 rounded-xl object-cover bg-black/30">` : `<div class="w-14 h-14 rounded-xl bg-white/5"></div>`}
                <div class="min-w-0 flex-1">
                    <p class="font-bold text-white leading-tight">${esc(productName(product))}</p>
                    ${product.comp_legal ? `<p class="mt-1"><span class="inline-flex text-[10px] font-extrabold uppercase tracking-[0.14em] text-emerald-100 bg-emerald-400/15 border border-emerald-300/40 px-2 py-0.5 rounded-full">${esc(g('Comp Legal', '比賽合法'))}</span></p>` : ''}
                    <p class="text-sm text-gold-soft mt-0.5">${esc(dualPriceText(product))}</p>
                    ${(product.tags || []).length ? `<p class="text-[11px] text-slate-400 mt-1">${esc((product.tags || []).map(tagLabel).join(' · '))}</p>` : ''}
                    <p class="text-[11px] uppercase tracking-wider ${hidden ? 'text-slate-500' : 'text-emerald-300/80'} mt-1">${hidden ? esc(g('Hidden', '已下架')) : esc(g('In the shop', '上架中'))}</p>
                </div>
                <button type="button" data-edit="${product.id}" class="text-xs font-bold text-gold-soft px-2 py-1">${esc(g('Edit', '編輯'))}</button>
            </div>
            <div class="mt-3 divide-y divide-white/5">${sizeRows || `<p class="text-sm text-slate-500">${esc(g('No sizes yet', '還沒有尺寸'))}</p>`}</div>
            <button type="button" data-active="${product.id}" data-next="${hidden ? '1' : '0'}" class="mt-3 text-xs font-bold ${hidden ? 'text-emerald-300' : 'text-slate-400'}">${hidden ? esc(g('Show in shop', '重新上架')) : esc(g('Hide from shop', '從商店下架'))}</button>
        </article>`;
    }

    function renderGear() {
        const list = $('gear-list');
        if (!list) return;
        setSubtitle();
        $('gear-add-btn')?.classList.toggle('hidden', Gear.mode !== 'stock');
        $('gear-mode-orders')?.classList.toggle('tab-btn-active', Gear.mode === 'orders');
        $('gear-mode-stock')?.classList.toggle('tab-btn-active', Gear.mode === 'stock');
        $('gear-mode-orders')?.classList.toggle('text-gold-soft', Gear.mode === 'orders');
        $('gear-mode-stock')?.classList.toggle('text-gold-soft', Gear.mode === 'stock');
        $('gear-shop-gear')?.classList.toggle('tab-btn-active', Gear.shop !== 'preorder');
        $('gear-shop-preorder')?.classList.toggle('tab-btn-active', Gear.shop === 'preorder');
        $('gear-shop-gear')?.classList.toggle('text-slate-400', Gear.shop === 'preorder');
        $('gear-shop-preorder')?.classList.toggle('text-slate-400', Gear.shop !== 'preorder');
        updateGearBadge();

        if (Gear.loading && !Gear.loaded) {
            list.innerHTML = `<div class="py-16 text-center text-sm text-slate-500">${esc(g('Loading…', '載入中…'))}</div>`;
            return;
        }
        if (Gear.error) {
            list.innerHTML = `<div class="lux-card p-6 text-center"><p class="text-sm text-slate-300">${esc(Gear.error)}</p><button type="button" id="gear-retry" class="mt-3 text-sm font-bold text-gold-soft">${esc(g('Try again', '再試一次'))}</button></div>`;
            return;
        }

        if (Gear.mode === 'stock') {
            const products = Gear.products.filter(p => (p.catalog || 'gear') === Gear.shop);
            if (!products.length) {
                list.innerHTML = `<div class="lux-card p-8 text-center space-y-3">
                    <p class="text-slate-300">${esc(Gear.shop === 'preorder' ? g('No pre-order items yet.', '還沒有預購商品。') : g('No gear yet. Add the first item.', '還沒有裝備。先新增一件。'))}</p>
                    <button type="button" id="gear-empty-add" class="btn-lux btn-crimson px-4 py-3 rounded-xl text-sm font-bold">${esc(g('Add item', '新增商品'))}</button>
                </div>`;
                return;
            }
            const active = products.filter(p => p.is_active);
            const hidden = products.filter(p => !p.is_active);
            list.innerHTML = `<div class="space-y-3">${active.map(stockCard).join('')}${hidden.length ? `<p class="text-[11px] uppercase tracking-[0.18em] text-slate-500 pt-2">${esc(g('Hidden', '已下架'))}</p>` + hidden.map(stockCard).join('') : ''}</div>`;
            return;
        }

        const shopOrders = ordersForShop();
        const waiting = shopOrders.filter(o => o.status === 'new');
        const ready = shopOrders.filter(o => o.status === 'paid');
        const done = shopOrders.filter(o => o.status === 'done');
        if (!waiting.length && !ready.length) {
            list.innerHTML = `<div class="lux-card p-8 text-center">
                <p class="text-lg font-bold text-white">${esc(g('All caught up', '都處理完了'))}</p>
                <p class="text-sm text-slate-400 mt-1">${esc(g('New orders will show up here.', '新訂單會出現在這裡。'))}</p>
            </div>` + doneToggle(done);
            return;
        }
        let html = '';
        if (waiting.length) {
            html += `<p class="text-[11px] font-bold uppercase tracking-[0.18em] text-amber-300/80 mb-2">${esc(g('Waiting for payment', '待付款'))}</p><div class="space-y-3">${waiting.map(orderCard).join('')}</div>`;
        }
        if (ready.length) {
            html += `<p class="text-[11px] font-bold uppercase tracking-[0.18em] text-emerald-300/80 mt-5 mb-2">${esc(g('Ready to hand over', '可取貨'))}</p><div class="space-y-3">${ready.map(orderCard).join('')}</div>`;
        }
        html += doneToggle(done);
        list.innerHTML = html;
    }

    function doneToggle(done) {
        if (!done.length) return '';
        const body = Gear.showDone ? `<div class="space-y-3 mt-2">${done.slice(0, 20).map(orderCard).join('')}</div>` : '';
        return `<button type="button" id="gear-toggle-done" class="mt-5 text-xs font-bold text-slate-400">${esc(Gear.showDone ? g('Hide completed', '隱藏已完成') : g('Show completed', '查看已完成') + ' (' + done.length + ')')}</button>${body}`;
    }

    async function loadGearPanel(silent) {
        if (Gear.loading) return;
        Gear.loading = true;
        Gear.error = '';
        if (!silent) renderGear();
        try {
            const res = await fetch(API + '?view=staff', { credentials: 'same-origin', cache: 'no-store' });
            const data = await res.json();
            if (!data.success) throw new Error(data.message || 'Failed');
            Gear.products = data.products || [];
            Gear.orders = data.orders || [];
            Gear.openCount = data.open_count || 0;
            Gear.newCount = data.new_count || 0;
            Gear.paidCount = data.paid_count || 0;
            Gear.loaded = true;
        } catch (error) {
            Gear.error = g('Could not load the shop.', '無法載入商店。');
        } finally {
            Gear.loading = false;
            renderGear();
        }
    }

    async function refreshGearBadge() {
        try {
            const res = await fetch(API + '?view=staff&summary=1', { credentials: 'same-origin', cache: 'no-store' });
            const data = await res.json();
            if (!data.success) return;
            Gear.openCount = data.open_count || 0;
            Gear.newCount = data.new_count || 0;
            Gear.paidCount = data.paid_count || 0;
            updateGearBadge();
            if (typeof S !== 'undefined' && S.activeMainTab === 'gear') setSubtitle();
        } catch (_) {}
    }

    async function post(body) {
        const res = await fetch(API, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(body)
        });
        const data = await res.json().catch(() => ({}));
        if (!data.success) {
            const err = new Error(data.message || g('Could not save that.', '無法儲存。'));
            err.payload = data;
            throw err;
        }
        return data;
    }

    function applyPayload(data) {
        if (data.products) Gear.products = data.products;
        if (data.orders) Gear.orders = data.orders;
        if (typeof data.open_count === 'number') {
            Gear.openCount = data.open_count;
            Gear.newCount = data.new_count || 0;
            Gear.paidCount = data.paid_count || 0;
        }
    }

    async function setOrderStatus(orderId, status) {
        if (Gear.busy) return;
        if (status === 'cancelled' && !window.confirm(g('Cancel this order and put the size back in stock?', '取消訂單並把尺寸加回庫存？'))) return;
        Gear.busy = true;
        try {
            const data = await post({ action: 'set_status', order_id: orderId, status });
            applyPayload(data);
            if (window.toast) toast(status === 'cancelled' ? g('Order cancelled', '已取消訂單') : g('Updated', '已更新'), 'success');
        } catch (error) {
            if (window.toast) toast(error.message, 'error');
        } finally {
            Gear.busy = false;
            renderGear();
        }
    }

    const stockGen = {};
    async function bumpStock(variantId, productId, delta) {
        const gen = (stockGen[variantId] = (stockGen[variantId] || 0) + 1);
        try {
            const data = await post({ action: 'adjust_stock', variant_id: variantId, delta });
            if (stockGen[variantId] !== gen) return;
            const product = Gear.products.find(p => p.id === productId);
            const size = product?.sizes?.find(s => s.id === variantId);
            if (size) {
                size.stock = data.stock;
                size.in_stock = data.stock > 0;
            }
        } catch (error) {
            if (stockGen[variantId] === gen && window.toast) toast(error.message, 'error');
        }
        if (stockGen[variantId] === gen) renderGear();
    }

    const GEAR_TAGS = [
        { id: 'peanut', en: 'Peanut', zh: 'Peanut' },
        { id: 'rashguard', en: 'Rash guard', zh: '防磨衣' },
        { id: 'shorts', en: 'Shorts', zh: '短褲' },
        { id: 'white', en: 'White', zh: '白色' },
        { id: 'grey', en: 'Grey', zh: '灰色' },
        { id: 'blue', en: 'Blue', zh: '藍色' },
        { id: 'purple', en: 'Purple', zh: '紫色' },
        { id: 'brown', en: 'Brown', zh: '棕色' },
        { id: 'black', en: 'Black', zh: '黑色' }
    ];

    function bothPieces(tags) {
        return (tags || []).indexOf('rashguard') !== -1 && (tags || []).indexOf('shorts') !== -1;
    }

    function dualPriceText(product) {
        if (bothPieces(product.tags) && Number(product.price_shorts) > 0) {
            return g('Rash guard', '防磨衣') + ' ' + money(product.price) + ' · ' + g('Shorts', '短褲') + ' ' + money(product.price_shorts);
        }
        return money(product.price);
    }

    function priceFields(draft) {
        if (!bothPieces(draft.tags)) {
            return `<label class="block"><span class="lux-label">${esc(g('Price (NT$)', '價格（NT$）'))}</span><input id="gear-price" inputmode="decimal" class="lux-input" value="${esc(draft.price)}"></label>`;
        }
        return `<label class="block"><span class="lux-label">${esc(g('Rash guard price (NT$)', '防磨衣價格（NT$）'))}</span><input id="gear-price" inputmode="decimal" class="lux-input" value="${esc(draft.price)}"></label>
            <label class="block"><span class="lux-label">${esc(g('Shorts price (NT$)', '短褲價格（NT$）'))}</span><input id="gear-price-shorts" inputmode="decimal" class="lux-input" value="${esc(draft.price_shorts || '')}"></label>`;
    }

    function tagLabel(id) {
        const tag = GEAR_TAGS.find(item => item.id === id);
        return tag ? g(tag.en, tag.zh) : id;
    }

    function tagsFromNames(name, nameZh) {
        const hay = String(name || '') + '\n' + String(nameZh || '');
        const tags = [];
        const add = id => { if (tags.indexOf(id) === -1) tags.push(id); };
        if (/peanut/i.test(hay)) add('peanut');
        if (/rash\s*-?\s*guard|防磨/i.test(hay)) add('rashguard');
        if (/shorts|短褲/i.test(hay)) add('shorts');
        if (/white|白色|白帶/i.test(hay)) add('white');
        if (/grey|gray|灰色|灰帶|岩灰/i.test(hay)) add('grey');
        if (/blue|藍色|藍帶/i.test(hay)) add('blue');
        if (/purple|紫色|紫帶/i.test(hay)) add('purple');
        if (/brown|棕色|棕帶|咖啡色/i.test(hay)) add('brown');
        if (/black|黑色|黑帶/i.test(hay)) add('black');
        return tags;
    }

    function blankDraft() {
        return {
            id: 0,
            name: '',
            name_zh: '',
            blurb: '',
            blurb_zh: '',
            description: '',
            description_zh: '',
            price: '',
            price_shorts: '',
            image_url: '',
            image_src: '',
            catalog: Gear.shop === 'preorder' ? 'preorder' : 'gear',
            comp_legal: false,
            tags: [],
            is_active: true,
            sizes: [{ id: 0, label: 'M', stock: 0 }]
        };
    }

    function ensureEditor() {
        if ($('gear-editor-overlay')) return;
        const wrap = document.createElement('div');
        wrap.innerHTML = `
        <div id="gear-editor-overlay" class="hidden fixed inset-0 z-[75] flex items-end justify-center bg-black/75 backdrop-blur-sm">
            <div class="modal-panel rounded-t-3xl w-full max-w-md max-h-[94vh] flex flex-col">
                <div class="sheet-handle-wrap"><div class="sheet-handle"></div></div>
                <div class="px-5 pb-2 flex items-center justify-between">
                    <h3 id="gear-editor-title" class="font-display text-lg text-slate-50 normal-case"></h3>
                    <button type="button" id="gear-editor-close" class="w-8 h-8 rounded-full bg-white/10 text-slate-200">×</button>
                </div>
                <div id="gear-editor-body" class="flex-1 overflow-y-auto px-5 pb-6 space-y-3"></div>
            </div>
        </div>`;
        document.body.appendChild(wrap.firstElementChild);
        $('gear-editor-overlay').addEventListener('click', onEditorClick);
        $('gear-editor-body').addEventListener('input', onEditorInput);
        $('gear-editor-body').addEventListener('change', onEditorChange);
        $('gear-editor-body').addEventListener('paste', onEditorPaste);
    }

    function renderEditor() {
        ensureEditor();
        const draft = Gear.draft;
        const overlay = $('gear-editor-overlay');
        if (!draft) {
            overlay.classList.add('hidden');
            return;
        }
        overlay.classList.remove('hidden');
        $('gear-editor-title').textContent = draft.id ? g('Edit item', '編輯商品') : g('New item', '新增商品');
        const presets = ['YXS', 'YS', 'YM', 'YL', 'YXL', 'XS', 'S', 'M', 'L', 'XL', 'XXL', 'A0', 'A1', 'A2', 'A3', 'A4'];
        const sizes = draft.sizes.map((size, index) => `
            <div class="flex items-center gap-2">
                <input data-size-label="${index}" class="lux-input flex-1" value="${esc(size.label)}" placeholder="${esc(g('Size', '尺寸'))}">
                ${size.id ? `<span class="text-xs text-slate-400 w-16 text-center">${esc(g('Stock', '庫存'))} ${size.stock}</span>` : `<input data-size-stock="${index}" type="number" min="0" class="lux-input w-20" value="${size.stock}">`}
                <button type="button" data-size-remove="${index}" class="text-slate-400 text-lg px-1">×</button>
            </div>`).join('');
        $('gear-editor-body').innerHTML = `
            <label class="block">
                <span class="lux-label">${esc(g('Paste item', '貼上商品'))}</span>
                <textarea id="gear-paste" rows="4" class="lux-input" placeholder="${esc(g('Paste the item text, then it fills the boxes.', '貼上商品文字，會自動填入欄位。'))}"></textarea>
                <button type="button" id="gear-paste-fill" class="mt-2 w-full py-2.5 rounded-xl text-xs font-bold bg-white/10 text-gold-soft">${esc(g('Fill the form', '填入欄位'))}</button>
            </label>
            <label class="block">
                <span class="lux-label">${esc(g('Photo', '照片'))}</span>
                ${draft.image_src ? `<img src="${esc(draft.image_src)}" alt="" class="mb-2 w-full h-36 object-cover rounded-xl">` : ''}
                <input id="gear-photo" type="file" accept="image/*" class="text-xs text-slate-400">
                ${draft.image_src ? `<button type="button" id="gear-photo-clear" class="mt-1 text-xs text-slate-500">${esc(g('Remove photo', '移除照片'))}</button>` : ''}
            </label>
            <label class="block"><span class="lux-label">${esc(g('Name', '名稱'))}</span><input id="gear-name" class="lux-input" value="${esc(draft.name)}"></label>
            <label class="block"><span class="lux-label">${esc(g('Chinese name', '中文名稱'))}</span><input id="gear-name-zh" class="lux-input" value="${esc(draft.name_zh)}"></label>
            <label class="block">
                <span class="lux-label">${esc(g('Shows on', '顯示在'))}</span>
                <select id="gear-catalog" class="lux-input">
                    <option value="gear" ${draft.catalog === 'preorder' ? '' : 'selected'}>${esc(g('Training gear', '訓練裝備'))}</option>
                    <option value="preorder" ${draft.catalog === 'preorder' ? 'selected' : ''}>${esc(g('Pre-order page', '預購頁'))}</option>
                </select>
            </label>
            <label class="block"><span class="lux-label">${esc(g('Short description', '簡短說明'))}</span><textarea id="gear-blurb" rows="2" class="lux-input">${esc(draft.blurb)}</textarea></label>
            <label class="block"><span class="lux-label">${esc(g('Short description (Chinese)', '簡短說明（中文）'))}</span><textarea id="gear-blurb-zh" rows="2" class="lux-input">${esc(draft.blurb_zh)}</textarea></label>
            <label class="block"><span class="lux-label">${esc(g('More details', '詳細說明'))}</span><textarea id="gear-desc" rows="4" class="lux-input">${esc(draft.description)}</textarea></label>
            <label class="block"><span class="lux-label">${esc(g('More details (Chinese)', '詳細說明（中文）'))}</span><textarea id="gear-desc-zh" rows="4" class="lux-input">${esc(draft.description_zh)}</textarea></label>
            <div>
                <p class="lux-label">${esc(g('Sizes', '尺寸'))}</p>
                <div class="space-y-2">${sizes}</div>
                <div class="flex flex-wrap gap-1.5 mt-2">${presets.map(label => `<button type="button" data-preset="${esc(label)}" class="chip">${esc(label)}</button>`).join('')}</div>
                <p class="text-[11px] text-slate-500 mt-2">${esc(g('Use + and − on the list to change stock. New sizes start with the number you set here.', '已有的尺寸請用列表上的 ＋ − 改庫存。新尺寸用這裡的數字當起始庫存。'))}</p>
            </div>
            <div>
                <p class="lux-label">${esc(g('Filters', '篩選'))}</p>
                <div class="flex flex-wrap gap-2 mt-1">${GEAR_TAGS.map(tag => `<label class="inline-flex items-center gap-1.5 rounded-full border border-white/10 px-2.5 py-1.5 text-xs text-slate-200"><input type="checkbox" data-tag="${tag.id}" ${(draft.tags || []).indexOf(tag.id) !== -1 ? 'checked' : ''}>${esc(g(tag.en, tag.zh))}</label>`).join('')}</div>
                <div class="mt-3 space-y-3">${priceFields(draft)}</div>
            </div>
            <div>
                <p class="lux-label">${esc(g('Badge', '標籤'))}</p>
                <button type="button" id="gear-comp-legal" class="mt-1 inline-flex rounded-full px-3 py-1.5 text-[11px] font-extrabold uppercase tracking-[0.14em] border ${draft.comp_legal ? 'bg-emerald-400/20 text-emerald-100 border-emerald-300/50' : 'bg-white/5 text-slate-500 border-white/10'}">${esc(g('Comp Legal', '比賽合法'))}</button>
            </div>
            <label class="flex items-center gap-2 text-sm text-slate-200">
                <input id="gear-active" type="checkbox" ${draft.is_active ? 'checked' : ''}>
                ${esc(g('Show in the shop', '在商店顯示'))}
            </label>
            <p id="gear-editor-error" class="hidden text-sm text-red-300"></p>
            <button type="button" id="gear-save" class="btn-lux btn-crimson w-full py-3 rounded-xl font-bold">${esc(g('Save', '儲存'))}</button>
            ${draft.id ? `<button type="button" id="gear-delete" class="w-full py-2 text-xs text-red-300">${esc(g('Remove item', '移除商品'))}</button>` : ''}
        `;
    }

    function readDraftFromForm() {
        const draft = Gear.draft;
        if (!draft) return;
        const name = $('gear-name');
        if (!name) return;
        draft.name = name.value;
        draft.name_zh = $('gear-name-zh').value;
        draft.price = $('gear-price') ? $('gear-price').value : draft.price;
        draft.price_shorts = $('gear-price-shorts') ? $('gear-price-shorts').value : '';
        draft.blurb = $('gear-blurb').value;
        draft.blurb_zh = $('gear-blurb-zh').value;
        draft.description = $('gear-desc').value;
        draft.description_zh = $('gear-desc-zh').value;
        draft.catalog = $('gear-catalog') && $('gear-catalog').value === 'preorder' ? 'preorder' : 'gear';
        draft.is_active = $('gear-active').checked;
        draft.tags = Array.from(document.querySelectorAll('#gear-editor-overlay [data-tag]:checked')).map(el => el.dataset.tag);
        draft.sizes.forEach((size, index) => {
            const label = document.querySelector(`[data-size-label="${index}"]`);
            const stock = document.querySelector(`[data-size-stock="${index}"]`);
            if (label) size.label = label.value;
            if (stock) size.stock = Number(stock.value || 0);
        });
    }

    function onEditorInput(event) {
        if (!Gear.draft) return;
        const label = event.target.dataset.sizeLabel;
        if (label !== undefined) Gear.draft.sizes[Number(label)].label = event.target.value;
        const stock = event.target.dataset.sizeStock;
        if (stock !== undefined) Gear.draft.sizes[Number(stock)].stock = Number(event.target.value || 0);
    }

    function prepareGearPhoto(file) {
        const maxEdge = 2000;
        const maxBytes = 1400 * 1024;
        return new Promise((resolve, reject) => {
            const url = URL.createObjectURL(file);
            const img = new Image();
            img.onload = () => {
                URL.revokeObjectURL(url);
                let width = img.naturalWidth || img.width;
                let height = img.naturalHeight || img.height;
                if (!width || !height) {
                    reject(new Error(g('Could not read that photo. Use a JPG or PNG.', '讀不到這張照片。請用 JPG 或 PNG。')));
                    return;
                }
                const scale = Math.min(1, maxEdge / Math.max(width, height));
                width = Math.max(1, Math.round(width * scale));
                height = Math.max(1, Math.round(height * scale));
                const canvas = document.createElement('canvas');
                canvas.width = width;
                canvas.height = height;
                const ctx = canvas.getContext('2d');
                if (!ctx) {
                    reject(new Error(g('Could not read that photo. Use a JPG or PNG.', '讀不到這張照片。請用 JPG 或 PNG。')));
                    return;
                }
                ctx.fillStyle = '#ffffff';
                ctx.fillRect(0, 0, width, height);
                ctx.drawImage(img, 0, 0, width, height);
                const qualities = [0.86, 0.72, 0.58, 0.42];
                const write = index => {
                    canvas.toBlob(blob => {
                        if (!blob) {
                            reject(new Error(g('Could not read that photo. Use a JPG or PNG.', '讀不到這張照片。請用 JPG 或 PNG。')));
                            return;
                        }
                        if (blob.size > maxBytes && index < qualities.length - 1) {
                            write(index + 1);
                            return;
                        }
                        const name = String(file.name || 'photo').replace(/\.[^.]+$/, '') + '.jpg';
                        resolve(new File([blob], name, { type: 'image/jpeg' }));
                    }, 'image/jpeg', qualities[index]);
                };
                write(0);
            };
            img.onerror = () => {
                URL.revokeObjectURL(url);
                reject(new Error(g('Could not read that photo. Use a JPG or PNG.', '讀不到這張照片。請用 JPG 或 PNG。')));
            };
            img.src = url;
        });
    }

    async function onEditorChange(event) {
        if (event.target.matches('[data-tag]') && Gear.draft) {
            readDraftFromForm();
            if (bothPieces(Gear.draft.tags)) {
                if (!String(Gear.draft.price || '').trim()) Gear.draft.price = '1500';
                if (!String(Gear.draft.price_shorts || '').trim()) Gear.draft.price_shorts = '1600';
            }
            renderEditor();
            return;
        }
        if (event.target.id !== 'gear-photo' || !event.target.files?.[0] || !Gear.draft) return;
        const input = event.target;
        const file = input.files[0];
        input.value = '';
        try {
            const ready = await prepareGearPhoto(file);
            const fd = new FormData();
            fd.append('image', ready, ready.name);
            const res = await fetch(API, { method: 'POST', credentials: 'same-origin', body: fd });
            const text = await res.text();
            let data;
            try {
                data = JSON.parse(text);
            } catch (parseError) {
                throw new Error(g('That photo could not be uploaded. Try a smaller JPG.', '這張照片上傳失敗。請改用較小的 JPG。'));
            }
            if (!data.success) throw new Error(data.message || 'Upload failed');
            Gear.draft.image_url = data.image_url;
            Gear.draft.image_src = data.image_src;
            readDraftFromForm();
            renderEditor();
        } catch (error) {
            if (window.toast) toast(error.message, 'error');
        }
    }

    const PASTE_HEADERS = [
        ['SHORT DESCRIPTION (CHINESE)', 'blurb_zh'],
        ['SHORT DESCRIPTION', 'blurb'],
        ['MORE DETAILS (CHINESE)', 'description_zh'],
        ['MORE DETAILS', 'description'],
        ['CHINESE NAME', 'name_zh'],
        ['SHOWS ON', 'shows'],
        ['PRICE (NT$)', 'price'],
        ['SHOW IN THE SHOP', 'active'],
        ['NAME', 'name'],
        ['SIZES', 'sizes']
    ];

    function parseGearPaste(raw) {
        const lines = String(raw || '').replace(/\r\n/g, '\n').split('\n');
        const marks = [];
        lines.forEach((line, index) => {
            const key = line.trim().toUpperCase();
            const hit = PASTE_HEADERS.find(entry => entry[0] === key);
            if (hit) marks.push({ index, field: hit[1] });
        });
        const out = {};
        marks.forEach((mark, index) => {
            const end = marks[index + 1] ? marks[index + 1].index : lines.length;
            out[mark.field] = lines.slice(mark.index + 1, end).join('\n').trim();
        });
        return out;
    }

    function autoGearPrice(name, priceText) {
        const cleaned = String(priceText || '').replace(/,/g, '').trim();
        const placeholder = !cleaned || cleaned.charAt(0) === '[' || /enter your price/i.test(cleaned);
        if (!placeholder) {
            const num = cleaned.match(/\d+(?:\.\d+)?/);
            if (num) return num[0];
        }
        const hay = String(name || '');
        if (/rash\s*-?\s*guard|防磨/i.test(hay)) return '1500';
        if (/shorts|短褲/i.test(hay)) return '1600';
        return '';
    }

    function sizesFromPaste(block) {
        const sizes = [];
        const seen = {};
        String(block || '').split('\n').forEach(line => {
            const trimmed = line.trim();
            if (!trimmed || trimmed.charAt(0) === '(') return;
            trimmed.split('|').forEach(part => {
                let bit = part.trim();
                if (!bit) return;
                let stock = 0;
                const withStock = bit.match(/^([A-Za-z0-9][A-Za-z0-9 .+-]{0,24}?)\s+(\d+)$/);
                if (withStock) {
                    bit = withStock[1].trim();
                    stock = Number(withStock[2]);
                }
                const key = bit.toLowerCase();
                if (seen[key]) return;
                seen[key] = true;
                sizes.push({ id: 0, label: bit, stock });
            });
        });
        return sizes;
    }

    function applyGearPaste(raw) {
        if (!Gear.draft) return;
        readDraftFromForm();
        const parsed = parseGearPaste(raw);
        if (!parsed.name && !parsed.name_zh && !parsed.blurb) {
            if (window.toast) toast(g('Could not read that paste. Start it with NAME.', '讀不到這段文字。請從 NAME 開始。'), 'error');
            return;
        }
        const draft = Gear.draft;
        if (parsed.name) draft.name = parsed.name;
        if (parsed.name_zh) draft.name_zh = parsed.name_zh;
        if (parsed.blurb) draft.blurb = parsed.blurb;
        if (parsed.blurb_zh) draft.blurb_zh = parsed.blurb_zh;
        if (parsed.description) draft.description = parsed.description;
        if (parsed.description_zh) draft.description_zh = parsed.description_zh;
        if (parsed.shows) {
            const shows = parsed.shows.toLowerCase();
            draft.catalog = (shows.indexOf('pre-order') !== -1 || shows.indexOf('preorder') !== -1 || parsed.shows.indexOf('預購') !== -1) ? 'preorder' : 'gear';
        }
        const price = autoGearPrice(parsed.name || draft.name, parsed.price);
        if (price) draft.price = price;
        if (parsed.sizes) {
            const sizes = sizesFromPaste(parsed.sizes);
            if (sizes.length) draft.sizes = sizes;
        }
        if (parsed.active) {
            const active = parsed.active.toLowerCase();
            draft.is_active = !(/\[\s*\]/.test(parsed.active) || active.indexOf('unchecked') !== -1 || parsed.active.indexOf('未') !== -1);
        }
        const blob = [parsed.blurb, parsed.blurb_zh, parsed.description, parsed.description_zh].join('\n');
        if (/comp(?:etition)?\s*legal|比賽合法|賽事規範/i.test(blob)) draft.comp_legal = true;
        const guessed = tagsFromNames(draft.name, draft.name_zh);
        if (guessed.length) draft.tags = guessed;
        if (bothPieces(draft.tags)) {
            if (!draft.price) draft.price = '1500';
            if (!draft.price_shorts) draft.price_shorts = '1600';
        } else {
            draft.price_shorts = '';
        }
        renderEditor();
        if (window.toast) toast(g('Filled from paste', '已填入'), 'success');
    }

    function onEditorPaste(event) {
        if (!event.target || event.target.id !== 'gear-paste') return;
        const text = event.clipboardData && event.clipboardData.getData('text');
        if (!text || !/^\s*NAME\s*$/im.test(text)) return;
        event.preventDefault();
        applyGearPaste(text);
    }

    async function onEditorClick(event) {
        if (event.target.id === 'gear-editor-overlay' || event.target.id === 'gear-editor-close') {
            Gear.draft = null;
            renderEditor();
            return;
        }
        if (!Gear.draft) return;
        const preset = event.target.closest('[data-preset]');
        if (preset) {
            readDraftFromForm();
            const label = preset.dataset.preset;
            if (!Gear.draft.sizes.some(s => s.label.trim().toLowerCase() === label.toLowerCase())) {
                Gear.draft.sizes.push({ id: 0, label, stock: 0 });
            }
            renderEditor();
            return;
        }
        const remove = event.target.closest('[data-size-remove]');
        if (remove) {
            readDraftFromForm();
            Gear.draft.sizes.splice(Number(remove.dataset.sizeRemove), 1);
            if (!Gear.draft.sizes.length) Gear.draft.sizes.push({ id: 0, label: '', stock: 0 });
            renderEditor();
            return;
        }
        if (event.target.id === 'gear-comp-legal') {
            readDraftFromForm();
            Gear.draft.comp_legal = !Gear.draft.comp_legal;
            renderEditor();
            return;
        }
        if (event.target.id === 'gear-photo-clear') {
            readDraftFromForm();
            Gear.draft.image_url = '';
            Gear.draft.image_src = '';
            renderEditor();
            return;
        }
        if (event.target.id === 'gear-paste-fill') {
            applyGearPaste($('gear-paste') ? $('gear-paste').value : '');
            return;
        }
        if (event.target.id === 'gear-save') saveDraft();
        if (event.target.id === 'gear-delete') deleteDraft();
    }

    function openEditor(product) {
        if (!product) {
            Gear.draft = blankDraft();
        } else {
            Gear.draft = {
                id: product.id,
                name: product.name || '',
                name_zh: product.name_zh || '',
                blurb: product.blurb || '',
                blurb_zh: product.blurb_zh || '',
                description: product.description || '',
                description_zh: product.description_zh || '',
                price: String(product.price ?? ''),
                price_shorts: Number(product.price_shorts) > 0 ? String(product.price_shorts) : '',
                image_url: product.image_url || '',
                image_src: product.image_src || '',
                catalog: product.catalog === 'preorder' ? 'preorder' : 'gear',
                comp_legal: !!product.comp_legal,
                tags: Array.isArray(product.tags) ? product.tags.slice() : [],
                is_active: !!product.is_active,
                sizes: (product.sizes || []).map(size => ({ id: size.id, label: size.label, stock: size.stock }))
            };
            if (!Gear.draft.sizes.length) Gear.draft.sizes.push({ id: 0, label: 'M', stock: 0 });
        }
        renderEditor();
    }

    async function saveDraft() {
        readDraftFromForm();
        const draft = Gear.draft;
        const err = $('gear-editor-error');
        const price = Number(String(draft.price).replace(/,/g, ''));
        const priceShorts = Number(String(draft.price_shorts || '').replace(/,/g, ''));
        const dual = bothPieces(draft.tags);
        if (!draft.name.trim()) {
            err.textContent = g('Add a name.', '請填名稱。');
            err.classList.remove('hidden');
            return;
        }
        if (!Number.isFinite(price) || price < 0 || (dual && (!Number.isFinite(priceShorts) || priceShorts <= 0 || price <= 0))) {
            err.textContent = dual ? g('Enter a rash guard price and a shorts price.', '請填防磨衣和短褲的價格。') : g('Enter a price.', '請填價格。');
            err.classList.remove('hidden');
            return;
        }
        const sizes = draft.sizes.filter(size => size.label.trim());
        if (!sizes.length) {
            err.textContent = g('Add at least one size.', '請至少加一個尺寸。');
            err.classList.remove('hidden');
            return;
        }
        $('gear-save').disabled = true;
        try {
            const data = await post({
                action: 'save_product',
                id: draft.id,
                name: draft.name.trim(),
                name_zh: draft.name_zh.trim(),
                blurb: draft.blurb.trim(),
                blurb_zh: draft.blurb_zh.trim(),
                description: draft.description.trim(),
                description_zh: draft.description_zh.trim(),
                price,
                price_shorts: dual ? priceShorts : 0,
                image_url: draft.image_url,
                catalog: draft.catalog === 'preorder' ? 'preorder' : 'gear',
                comp_legal: draft.comp_legal ? 1 : 0,
                tags: draft.tags || [],
                is_active: draft.is_active ? 1 : 0,
                sizes: sizes.map(size => ({ id: size.id || 0, label: size.label.trim(), stock: Math.max(0, Number(size.stock) || 0) }))
            });
            applyPayload(data);
            Gear.shop = draft.catalog === 'preorder' ? 'preorder' : 'gear';
            Gear.draft = null;
            renderEditor();
            Gear.mode = 'stock';
            renderGear();
            if (window.toast) toast(g('Saved', '已儲存'), 'success');
        } catch (error) {
            err.textContent = error.message;
            err.classList.remove('hidden');
            $('gear-save').disabled = false;
        }
    }

    async function deleteDraft() {
        if (!Gear.draft?.id) return;
        if (!window.confirm(g('Remove this item from the shop?', '要把這件商品從商店移除嗎？'))) return;
        try {
            const data = await post({ action: 'delete_product', product_id: Gear.draft.id });
            applyPayload(data);
            Gear.draft = null;
            renderEditor();
            renderGear();
            if (window.toast) {
                toast(data.hidden ? g('Hidden — it already has orders.', '已下架，因為已有訂單。') : g('Removed', '已移除'), 'success');
            }
        } catch (error) {
            if (window.toast) toast(error.message, 'error');
        }
    }

    document.getElementById('gear-list')?.addEventListener('click', event => {
        if (event.target.id === 'gear-retry') { loadGearPanel(); return; }
        if (event.target.id === 'gear-empty-add') { openEditor(null); return; }
        if (event.target.id === 'gear-toggle-done') { Gear.showDone = !Gear.showDone; renderGear(); return; }
        const statusBtn = event.target.closest('[data-gear-status]');
        if (statusBtn) { setOrderStatus(Number(statusBtn.dataset.order), statusBtn.dataset.gearStatus); return; }
        const stockBtn = event.target.closest('[data-stock]');
        if (stockBtn) { bumpStock(Number(stockBtn.dataset.variant), Number(stockBtn.dataset.product), Number(stockBtn.dataset.stock)); return; }
        const editBtn = event.target.closest('[data-edit]');
        if (editBtn) { openEditor(Gear.products.find(p => p.id === Number(editBtn.dataset.edit))); return; }
        const activeBtn = event.target.closest('[data-active]');
        if (activeBtn) {
            post({ action: 'set_active', product_id: Number(activeBtn.dataset.active), is_active: activeBtn.dataset.next === '1' ? 1 : 0 })
                .then(data => { applyPayload(data); renderGear(); })
                .catch(error => { if (window.toast) toast(error.message, 'error'); });
        }
    });

    $('gear-mode-orders')?.addEventListener('click', () => { Gear.mode = 'orders'; renderGear(); });
    $('gear-mode-stock')?.addEventListener('click', () => { Gear.mode = 'stock'; renderGear(); });
    $('gear-shop-gear')?.addEventListener('click', () => { Gear.shop = 'gear'; renderGear(); });
    $('gear-shop-preorder')?.addEventListener('click', () => { Gear.shop = 'preorder'; renderGear(); });
    $('gear-add-btn')?.addEventListener('click', () => openEditor(null));
    // ── Export to Google Sheets ──
    const ExportState = { busy: false, result: null };

    function exportLabel(state) {
        if (state === 'busy') return g('Exporting...', '匯出中...');
        return g('Export to Sheets', '匯出至試算表');
    }

    function setExportButton(state) {
        const btn = $('gear-export-btn');
        if (!btn) return;
        btn.disabled = state === 'busy';
        const label = $('gear-export-label');
        if (label) label.textContent = exportLabel(state);
        const text = exportLabel(state);
        btn.title = text;
        btn.setAttribute('aria-label', text);
        const icon = $('gear-export-icon');
        if (icon) icon.classList.toggle('spin', state === 'busy');
    }

    function renderExportStatus() {
        const box = $('gear-export-status');
        if (!box) return;
        const r = ExportState.result;
        if (!r) {
            box.classList.add('hidden');
            box.innerHTML = '';
            return;
        }
        box.classList.remove('hidden');
        if (!r.ok) {
            box.innerHTML = `<div class="lux-card p-3 flex items-start gap-2 border border-red-400/30">
                <span class="material-symbols-outlined text-red-300 text-lg">error</span>
                <p class="text-sm text-red-200 flex-1">${esc(r.message)}</p>
                <button type="button" id="gear-export-dismiss" class="text-slate-400 text-lg leading-none px-1" aria-label="${esc(g('Dismiss', '關閉'))}">&times;</button>
            </div>`;
            return;
        }
        const c = r.counts || {};
        const summary = g(
            `Synced ${c.orders || 0} orders (${c.preorder_orders || 0} pre-order, ${c.gear_orders || 0} training gear) at ${r.exported_at || ''}.`,
            `已同步 ${c.orders || 0} 筆訂單（預購 ${c.preorder_orders || 0}、訓練裝備 ${c.gear_orders || 0}），時間 ${r.exported_at || ''}。`
        );
        const link = r.sheet_url
            ? `<a href="${esc(r.sheet_url)}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 mt-1 text-sm font-bold text-gold-soft underline">${esc(g('Open Sheet', '開啟試算表'))}<span class="material-symbols-outlined text-base">open_in_new</span></a>`
            : '';
        box.innerHTML = `<div class="lux-card p-3 flex items-start gap-2 border border-emerald-400/30">
            <span class="material-symbols-outlined text-emerald-300 text-lg">check_circle</span>
            <div class="flex-1 min-w-0">
                <p class="text-sm text-slate-100">${esc(summary)}</p>
                ${link}
            </div>
            <button type="button" id="gear-export-dismiss" class="text-slate-400 text-lg leading-none px-1" aria-label="${esc(g('Dismiss', '關閉'))}">&times;</button>
        </div>`;
    }

    async function exportGearToSheets() {
        if (ExportState.busy) return;
        ExportState.busy = true;
        setExportButton('busy');
        // Open the tab now (inside the click) so popup blockers allow it; fill it in when the export finishes.
        let sheetWindow = null;
        try { sheetWindow = window.open('', '_blank'); } catch (_) { sheetWindow = null; }
        if (sheetWindow) {
            try { sheetWindow.opener = null; } catch (_) {}
        }
        try {
            const data = await post({ action: 'export_sheets' });
            ExportState.result = { ok: true, sheet_url: data.sheet_url || '', counts: data.counts || {}, exported_at: data.exported_at || '' };
            if (sheetWindow && data.sheet_url) {
                sheetWindow.location.href = data.sheet_url;
            } else if (sheetWindow) {
                sheetWindow.close();
            }
        } catch (error) {
            if (sheetWindow) { try { sheetWindow.close(); } catch (_) {} }
            ExportState.result = { ok: false, message: error.message || g('Could not export to Sheets.', '無法匯出至試算表。') };
        } finally {
            ExportState.busy = false;
            setExportButton('idle');
            renderExportStatus();
        }
    }

    $('gear-export-btn')?.addEventListener('click', exportGearToSheets);
    $('gear-export-status')?.addEventListener('click', event => {
        if (event.target.closest('#gear-export-dismiss')) {
            ExportState.result = null;
            renderExportStatus();
        }
    });

    $('gear-refresh-btn')?.addEventListener('click', async () => {
        $('gear-refresh-icon')?.classList.add('spin');
        try { await loadGearPanel(true); }
        finally { $('gear-refresh-icon')?.classList.remove('spin'); }
    });

    window.loadGearPanel = loadGearPanel;
    window.renderGear = renderGear;
    window.refreshGearBadge = refreshGearBadge;

    if (window.StaffI18n && StaffI18n.onChange) {
        StaffI18n.onChange(() => {
            if (typeof S !== 'undefined' && S.activeMainTab === 'gear') renderGear();
            if (Gear.draft) renderEditor();
            setExportButton(ExportState.busy ? 'busy' : 'idle');
            renderExportStatus();
        });
    }

    if (typeof S !== 'undefined' && S.adminAuthenticated && typeof isPaymentAdmin === 'function' && isPaymentAdmin()) {
        refreshGearBadge();
    }
    setInterval(() => {
        if (typeof S === 'undefined' || !S.adminAuthenticated || typeof isPaymentAdmin !== 'function' || !isPaymentAdmin()) return;
        if (document.visibilityState !== 'visible') return;
        if (S.activeMainTab === 'gear') loadGearPanel(true);
        else refreshGearBadge();
    }, 40000);
})();
