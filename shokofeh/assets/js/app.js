/* اسکریپت سمت کاربر شکوفه. همه‌ی داده‌ها از API به شکل {status, message, data} می‌آیند. */
"use strict";

// کمکی‌های کوچک: گرفتن عنصر، خواندن متا، ساخت آدرس و امن کردن HTML
const $ = (id) => document.getElementById(id);
const meta = (name) => (document.querySelector(`meta[name="${name}"]`) || {}).content || "";
const APP = { base: meta("app-base"), user: meta("app-user"), role: meta("app-role") };
const appUrl = (path) => `${APP.base}/${String(path).replace(/^\//, "")}`;
const esc = (v) => String(v ?? "").replace(/[&<>"']/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));

// نمایش یک پیام کوچک
function toast(message, type = "success") {
    let holder = $("toasts");
    if (!holder) {
        holder = document.createElement("div");
        holder.id = "toasts";
        holder.className = "toast-container position-fixed bottom-0 start-0 p-3";
        holder.setAttribute("aria-live", "polite");
        document.body.appendChild(holder);
    }
    const el = document.createElement("div");
    el.className = `toast is-${type}`;
    el.innerHTML = '<div class="d-flex align-items-center"><div class="toast-body"></div><button type="button" class="btn-close me-2 ms-auto" data-bs-dismiss="toast" aria-label="Close"></button></div>';
    el.querySelector(".toast-body").textContent = message;
    holder.appendChild(el);
    el.addEventListener("hidden.bs.toast", () => el.remove());
    new bootstrap.Toast(el, { delay: 4000 }).show();
}

/** پوشش تابع fetch: داده‌ی ساده به صورت JSON و فایل به صورت FormData (مرزبندی را مرورگر می‌سازد) */
// فرستادن درخواست به API و برگرداندن همیشگی {status, message, data}
async function api(path, body) {
    const opts = { headers: { "Accept": "application/json", "X-Requested-With": "XMLHttpRequest" }, credentials: "same-origin" };
    if (body) {
        opts.method = "POST";
        opts.headers["X-CSRF-Token"] = meta("csrf-token");
        if (body instanceof FormData) {
            opts.body = body;
        } else {
            opts.headers["Content-Type"] = "application/json";
            opts.body = JSON.stringify(body);
        }
    }
    try {
        const res = await fetch(appUrl(path), opts);
        const json = await res.json();
        json.code = res.status;
        json.data = json.data || {};
        // تازه کردن توکن CSRF منقضی‌شده
        if (res.status === 403 && json.data.csrf) {
            // توکن قدیمی (تب قدیمی): همه‌جا تازه شود تا تلاش بعدی موفق باشد
            document.querySelector('meta[name="csrf-token"]').content = json.data.csrf;
            document.querySelectorAll('input[name="csrf_token"]').forEach((i) => { i.value = json.data.csrf; });
        }
        return json;
    } catch (error) {
        return { status: "error", message: "Could not reach the server. Check your connection and try again.", data: {}, code: 0 };
    }
}

/* ---------- فرم‌هایی که با fetch ارسال می‌شوند (بدون جاوااسکریپت هم کار می‌کنند) ---------- */
// پاک کردن پیام‌های خطای قبلی فرم
function clearErrors(form) {
    form.querySelectorAll(".is-invalid").forEach((el) => { el.classList.remove("is-invalid"); el.removeAttribute("aria-invalid"); });
    form.querySelectorAll(".invalid-feedback").forEach((el) => el.remove());
    const status = form.querySelector(".form-status");
    if (status) status.innerHTML = "";
}

// نمایش خطا زیر یک فیلد
function fieldError(form, name, message) {
    const input = form.querySelector(`[name="${name}"]:not([type="hidden"])`);
    if (!input) return false;
    input.classList.add("is-invalid");
    input.setAttribute("aria-invalid", "true");
    const box = document.createElement("div");
    box.className = "invalid-feedback d-block";
    box.textContent = message;
    (input.closest(".form-check") || input).insertAdjacentElement(input.closest(".form-check") ? "beforeend" : "afterend", box);
    return true;
}

// نمایش پیام بالای فرم
function formStatus(form, message, type) {
    const box = form.querySelector(".form-status");
    if (!box) { toast(message, type); return; }
    box.innerHTML = `<div class="alert alert-${type}">${esc(message)}</div>`;
}

/** بازخورد سریع در مرورگر؛ سرور همه‌چیز را دوباره بررسی می‌کند. */
// بررسی فرم در مرورگر قبل از ارسال
function validate(form) {
    let ok = true;
    form.querySelectorAll("input, textarea, select").forEach((el) => {
        if (el.type === "hidden" || el.disabled || !el.willValidate || el.closest(".d-none")) return;
        let message = "";
        const value = el.value.trim();
        if (el.required && (el.type === "checkbox" ? !el.checked : value === "")) message = "This field is required.";
        else if (value && el.type === "email" && !/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(value)) message = "Enter a valid email address.";
        else if (value && el.minLength > 0 && value.length < el.minLength) message = `Use at least ${el.minLength} characters.`;
        else if (el.name === "password_confirm" && value !== (form.elements.password || {}).value) message = "Passwords do not match.";
        if (message) { fieldError(form, el.name, message); ok = false; }
    });
    if (!ok) { const first = form.querySelector(".is-invalid"); if (first) first.focus(); }
    return ok;
}

// نمایش چرخنده و غیرفعال کردن دکمه هنگام انتظار
function busy(button, on) {
    if (!button) return;
    if (on) {
        button.dataset.html = button.innerHTML;
        button.disabled = true;
        button.innerHTML = '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Please wait…';
    } else if (button.dataset.html) {
        button.disabled = false;
        button.innerHTML = button.dataset.html;
    }
}

// ارسال فرم با fetch و نمایش نتیجه
async function submitApiForm(form, button) {
    clearErrors(form);
    if (!validate(form)) return;
    const data = new FormData(form);
    if (button && button.name) data.append(button.name, button.value);
    const body = form.enctype === "multipart/form-data" ? data : Object.fromEntries(data.entries());
    busy(button, true);
    let leaving = false;
    try {
        const res = await api(form.dataset.api, body);
        if (res.status === "success") {
            if (res.data.redirect) { leaving = true; window.location.assign(res.data.redirect); return; }
            formStatus(form, res.message, "success");
            if (form.dataset.reset !== undefined) form.reset();
        } else {
            const errors = res.data.errors || {};
            let shown = 0;
            Object.entries(errors).forEach(([name, message]) => { if (fieldError(form, name, message)) shown++; });
            formStatus(form, shown ? "Please fix the highlighted fields." : (res.message || "Something went wrong."), "danger");
        }
    } catch (error) {
        console.error(error);
        formStatus(form, "Something went wrong. Please try again.", "danger");
    } finally {
        if (!leaving) busy(button, false);
    }
}

// گرفتن ارسال فرم‌ها و جلوگیری از ارسال دوباره
document.addEventListener("submit", (event) => {
    const form = event.target;
    if (event.defaultPrevented) return;
    const button = event.submitter || form.querySelector('[type="submit"]');
    if (form.dataset.api) {
        event.preventDefault();
        submitApiForm(form, button);
        return;
    }
    if ((form.method || "").toLowerCase() !== "post") return;
    if (form.dataset.sending) { event.preventDefault(); return; }     // جلوگیری از ارسال دوباره
    form.dataset.sending = "1";
    setTimeout(() => { if (button) button.disabled = true; }, 0);
});

/* ---------- سبد خرید ---------- */
// رسم پنل سبد خرید
function renderCart(cart) {
    if (!cart) return;
    if ($("cartCount")) $("cartCount").textContent = cart.count || 0;
    if ($("cartTotal")) $("cartTotal").textContent = cart.total;
    const box = $("cartItems");
    if (!box) return;
    if (!cart.lines || !cart.lines.length) {
        box.innerHTML = '<div class="empty-state"><i class="bi bi-bag"></i><p>Your cart is empty.</p></div>';
        return;
    }
    box.innerHTML = cart.lines.map((it) => `
        <div class="cart-item">
            <img src="${esc(it.image)}" alt="" loading="lazy">
            <div class="flex-grow-1 min-w-0">
                <h3 class="h6 mb-1">${esc(it.title)}</h3>
                <div class="small text-secondary">${esc(it.unit)} × ${it.qty} = <strong>${esc(it.line)}</strong></div>
                <div class="quantity-control mt-2">
                    <button type="button" data-cart="set" data-id="${it.id}" data-qty="${it.qty - 1}" aria-label="Decrease quantity">−</button>
                    <span class="px-2 fw-semibold">${it.qty}</span>
                    <button type="button" data-cart="set" data-id="${it.id}" data-qty="${it.qty + 1}" aria-label="Increase quantity">+</button>
                </div>
            </div>
            <button type="button" class="btn btn-glass btn-icon" data-cart="remove" data-id="${it.id}" aria-label="Remove ${esc(it.title)}"><i class="bi bi-trash"></i></button>
        </div>`).join("");
}

// افزودن، تغییر یا حذف کالای سبد
async function cartAction(action, id, qty, open) {
    const res = await api("api/cart.php", { action, product_id: Number(id), qty: Number(qty) });
    renderCart(res.data.cart);
    if (res.message) toast(res.message, res.status === "success" ? "success" : "danger");
    if (res.status === "success" && open && $("cartOffcanvas")) bootstrap.Offcanvas.getOrCreateInstance($("cartOffcanvas")).show();
}

/* ---------- علاقه‌مندی‌ها ---------- */
// رسم علاقه‌مندی‌ها و به‌روزرسانی آیکون قلب
function renderWishlist(w) {
    if (!w) return;
    if ($("wishlistCount")) $("wishlistCount").textContent = w.count;
    const ids = new Set(w.ids.map(String));
    document.querySelectorAll(".wishlist-btn[data-id]").forEach((btn) => {
        const on = ids.has(btn.dataset.id);
        btn.classList.toggle("active", on);
        btn.setAttribute("aria-pressed", on);
        const icon = btn.querySelector("i");
        if (icon) icon.className = `bi ${on ? "bi-heart-fill" : "bi-heart"}`;
    });
    const box = $("wishlistItems");
    if (!box) return;
    box.innerHTML = w.items.length ? w.items.map((b) => `
        <div class="cart-item">
            <a href="${esc(b.details)}"><img src="${esc(b.image)}" alt="${esc(b.title)}" loading="lazy"></a>
            <div class="flex-grow-1 min-w-0"><h3 class="h6 mb-1">${esc(b.title)}</h3><div class="small text-secondary">${esc(b.author)}</div><strong>${esc(b.price)}</strong></div>
            <div class="d-flex flex-column gap-1">
                <button type="button" class="btn btn-primary btn-icon add-to-cart-btn" data-id="${b.id}" ${b.in_stock ? "" : "disabled"} aria-label="Add to cart"><i class="bi bi-bag-plus"></i></button>
                <button type="button" class="btn btn-glass btn-icon" data-unwish="${b.id}" aria-label="Remove"><i class="bi bi-trash"></i></button>
            </div>
        </div>`).join("") : '<div class="empty-state"><i class="bi bi-heart"></i><p>Your wishlist is empty.</p></div>';
}

// باز کردن پنجره‌ی ورود و ثبت‌نام
function openAuth(tab) {
    const modal = $("loginModal");
    if (!modal) { window.location.assign(appUrl("login.php")); return; }
    bootstrap.Modal.getOrCreateInstance(modal).show();
    const trigger = modal.querySelector(`[data-bs-target="${tab}"]`);
    if (trigger) bootstrap.Tab.getOrCreateInstance(trigger).show();
}

// افزودن یا حذف کتاب از علاقه‌مندی
async function toggleWishlist(id) {
    if (!APP.role) { toast("Please log in to use your wishlist.", "warning"); openAuth("#loginTab"); return; }
    const res = await api("api/wishlist.php", { action: "toggle", product_id: Number(id) });
    renderWishlist(res.data.wishlist);
    toast(res.message, res.status === "success" ? "success" : "danger");
}

/* ---------- نمای سریع ---------- */
let currentBook = null;
// پر کردن پنجره‌ی نمای سریع از روی کارت کتاب
function fillQuickView(card) {
    currentBook = card;
    const d = card.dataset;
    const fields = { modalTitle: d.title, modalCategory: d.category, modalAuthor: d.author, modalPublisher: d.publisher,
        modalPages: d.pages, modalLanguage: d.language, modalPrice: d.price, modalDescription: d.description,
        modalStock: d.stock, modalRating: `${d.rating} / 5` };
    Object.entries(fields).forEach(([id, value]) => { if ($(id)) $(id).textContent = value || "—"; });
    $("modalImage").src = d.image;
    $("modalImage").alt = `Cover of ${d.title}`;
    $("modalStock").className = `badge ${d.stockClass}`;
    $("modalDetails").href = d.details;
    if ($("qty")) $("qty").value = 1;
    if ($("modalAddCart")) $("modalAddCart").disabled = d.inStock !== "1";
}

/* ---------- کلیک‌ها ---------- */
// یک مدیریت‌کننده‌ی کلیک برای همه‌ی دکمه‌ها
document.addEventListener("click", (e) => {
    const t = (sel) => e.target.closest(sel);
    let el;
    if ((el = t("[data-confirm]")) && !window.confirm(el.dataset.confirm)) { e.preventDefault(); return; }
    if ((el = t("[data-open-auth]")) && $("loginModal")) { e.preventDefault(); openAuth(el.dataset.openAuth); return; }
    if ((el = t(".add-to-cart-btn"))) { e.preventDefault(); cartAction("add", el.dataset.id, 1, true); return; }
    if ((el = t("[data-cart]"))) { cartAction(el.dataset.cart, el.dataset.id, el.dataset.qty || 0, false); return; }
    if ((el = t(".wishlist-btn[data-id]"))) { e.preventDefault(); toggleWishlist(el.dataset.id); return; }
    if ((el = t("[data-unwish]"))) { api("api/wishlist.php", { action: "remove", product_id: Number(el.dataset.unwish) }).then((r) => renderWishlist(r.data.wishlist)); return; }
    if ((el = t(".quick-view-btn"))) { fillQuickView(el.closest(".book-card")); return; }
    if ((el = t("[data-qty-step]"))) {
        const input = el.parentElement.querySelector("input");
        const next = (parseInt(input.value, 10) || 1) + Number(el.dataset.qtyStep);
        input.value = Math.min(Number(input.max) || 20, Math.max(1, next));
        return;
    }
    if (t("#modalAddCart") && currentBook) {
        bootstrap.Modal.getInstance($("productModal")).hide();
        cartAction("add", currentBook.dataset.id, parseInt($("qty").value, 10) || 1, true);
        return;
    }
    if (t("#modalWishlist") && currentBook) { toggleWishlist(currentBook.dataset.id); return; }
    if ((el = t("#detailAdd"))) { cartAction("add", el.dataset.id, parseInt($("detailQty").value, 10) || 1, true); }
});

/* ---------- تغییرها ---------- */
// مدیریت تغییرها: نوع حساب، ارسال خودکار، پیش‌نمایش عکس، آدرس ذخیره‌شده
document.addEventListener("change", (e) => {
    const el = e.target;
    if (el.classList.contains("account-type")) {
        el.closest("form").querySelectorAll(".seller-only").forEach((box) => box.classList.toggle("d-none", el.value !== "seller"));
    }
    if (el.matches("[data-autosubmit]")) el.form.requestSubmit();
    if (el.matches("input[type=file][data-preview]")) {
        const img = $(el.dataset.preview);
        const file = el.files && el.files[0];
        if (img && file) { img.src = URL.createObjectURL(file); img.classList.remove("d-none"); }
    }
    if (el.id === "savedAddress") {
        const o = el.options[el.selectedIndex];
        const map = { full_name: "name", phone: "phone", country: "country", city: "city", postal_code: "postal", address: "street" };
        Object.entries(map).forEach(([field, key]) => {
            const input = el.form.elements[field];
            if (input) input.value = o.dataset[key] || "";
        });
    }
});

/* ---------- جستجوی زنده ---------- */
// جستجوی زنده با مکث کوتاه هنگام تایپ
(() => {
    const input = $("searchInput");
    const box = $("searchResults");
    if (!input || !box) return;
    let timer = null;
    let seq = 0;
    input.addEventListener("input", () => {
        clearTimeout(timer);
        const q = input.value.trim();
        if (q.length < 2) { box.style.display = "none"; return; }
        timer = setTimeout(async () => {
            const mine = ++seq;
            box.innerHTML = '<div class="p-3"><div class="skeleton mb-2"></div><div class="skeleton"></div></div>';
            box.style.display = "block";
            const res = await api(`api/search.php?q=${encodeURIComponent(q)}`);
            if (mine !== seq) return;
            if (res.status !== "success") { box.innerHTML = `<p class="p-3 mb-0 text-danger">${esc(res.message)}</p>`; return; }
            box.innerHTML = res.data.results.map((b) => `
                <a class="search-item" href="${esc(b.url)}"><img src="${esc(b.image)}" alt="">
                <span class="min-w-0"><strong class="d-block">${esc(b.title)}</strong><small class="d-block text-secondary">${esc(b.author)}</small><small>${esc(b.price)}</small></span></a>`).join("")
                || '<p class="text-center p-3 mb-0">No book found</p>';
        }, 250);
    });
    document.addEventListener("click", (e) => { if (!e.target.closest(".search-box")) box.style.display = "none"; });
    input.addEventListener("keydown", (e) => { if (e.key === "Escape") box.style.display = "none"; });
})();

/* ---------- هماهنگی تب‌ها: ورود و خروج در یک تب به بقیه هم می‌رسد ---------- */
// هماهنگ نگه داشتن تب‌های مرورگر بعد از ورود یا خروج
(() => {
    const KEY = "shk-auth";
    const state = `${APP.user}`;
    try {
        if (localStorage.getItem(KEY) !== state) localStorage.setItem(KEY, state);
    } catch (e) { return; }
    let dirty = false;
    document.addEventListener("input", (e) => { if (e.target.closest('form[method="post"]')) dirty = true; });
    window.addEventListener("storage", (e) => {
        if (e.key !== KEY || e.newValue === null || e.newValue === state) return;
        if (!dirty) window.location.reload();
        else toast("Your sign-in changed in another tab. Reload this page before saving.", "warning");
    });
    window.addEventListener("pageshow", (e) => { if (e.persisted) window.location.reload(); });
})();

/* ---------- شروع ---------- */
// دکمه‌ی برگشت به بالا
const backToTop = $("backToTop");
if (backToTop) {
    window.addEventListener("scroll", () => { backToTop.style.display = window.scrollY > 500 ? "grid" : "none"; }, { passive: true });
    backToTop.addEventListener("click", () => window.scrollTo({ top: 0, behavior: "smooth" }));
}
// سبد و علاقه‌مندی فقط وقتی پنلشان باز شود خوانده می‌شوند
if (APP.role === "" || APP.role === "customer") {
    // پنل‌های کشویی بار اول که باز شوند پر می‌شوند: در هر بازدید درخواست اضافه زده نمی‌شود
    const load = (id, path, render, key) => {
        const el = $(id);
        if (el) el.addEventListener("show.bs.offcanvas", async () => render((await api(path)).data[key]));
    };
    load("cartOffcanvas", "api/cart.php", renderCart, "cart");
    load("wishlistSidebar", "api/wishlist.php", renderWishlist, "wishlist");
}
