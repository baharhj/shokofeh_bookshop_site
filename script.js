/*==================================================
SHOKOFEH BOOKSTORE
Author : Bahar
--------------------------------------------------
Revised version: same features as before, with
runtime errors fixed, cart persistence repaired,
and every page-specific block guarded so a missing
element on one page never breaks the others.
==================================================*/

"use strict";

/*==================================================
HELPERS
==================================================*/

function $(id) {
    return document.getElementById(id);
}

function escapeHtml(value) {
    return String(value === undefined || value === null ? "" : value)
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#39;");
}

function readStorage(key, fallback) {
    try {
        const raw = localStorage.getItem(key);
        return raw === null ? fallback : JSON.parse(raw);
    } catch (error) {
        return fallback;
    }
}

function writeStorage(key, value) {
    try {
        localStorage.setItem(key, JSON.stringify(value));
    } catch (error) {
        console.warn("localStorage is not available:", error);
    }
}

function parsePrice(price) {
    const number = parseFloat(String(price).replace(/[^0-9.]/g, ""));
    return isNaN(number) ? 0 : number;
}

function hasBootstrap() {
    return typeof bootstrap !== "undefined";
}

function showOffcanvas(id) {
    const element = $(id);
    if (element && hasBootstrap()) {
        bootstrap.Offcanvas.getOrCreateInstance(element).show();
    }
}

/* Small message toast that works on every page */
function showMessage(message, type) {
    let holder = $("messageToastHolder");

    if (!holder) {
        holder = document.createElement("div");
        holder.id = "messageToastHolder";
        holder.className = "toast-container position-fixed top-0 end-0 p-3";
        holder.style.zIndex = "2000";
        document.body.appendChild(holder);
    }

    const toast = document.createElement("div");
    toast.className = "toast align-items-center border-0 text-bg-" + (type || "success");
    toast.setAttribute("role", "alert");
    toast.innerHTML =
        '<div class="d-flex">' +
        '<div class="toast-body"></div>' +
        '<button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>' +
        "</div>";
    toast.querySelector(".toast-body").textContent = message;
    holder.appendChild(toast);

    if (hasBootstrap()) {
        toast.addEventListener("hidden.bs.toast", function () {
            toast.remove();
        });
        new bootstrap.Toast(toast, { delay: 3500 }).show();
    } else {
        toast.classList.add("show");
        setTimeout(function () {
            toast.remove();
        }, 3500);
    }
}

/*==================================================
GLOBAL STATE
==================================================*/

let cart = readStorage("cart", []);

if (!Array.isArray(cart)) {
    cart = [];
}

let currentBook = null;

let wishlist = [];

/*==================================================
CART
==================================================*/

function getCartCount() {
    return cart.reduce(function (total, item) {
        return total + (parseInt(item.quantity, 10) || 0);
    }, 0);
}

function saveCart() {
    writeStorage("cart", cart);
}

function updateCartBadge() {
    const badge = $("cartCount");
    if (badge) {
        badge.textContent = getCartCount();
    }
}

function renderCart() {
    const cartItems = $("cartItems");
    const cartTotal = $("cartTotal");

    if (!cartItems) return;

    let total = 0;
    let html = "";

    cart.forEach(function (item, index) {
        total += parsePrice(item.price) * item.quantity;

        html += `
    <div class="cart-item d-flex align-items-center mb-3">

        <img src="${escapeHtml(item.image)}"
             alt="${escapeHtml(item.title)}"
             width="70"
             class="rounded me-3">

        <div class="flex-grow-1">

            <h6 class="mb-1">${escapeHtml(item.title)}</h6>

            <div class="d-flex align-items-center mt-2">

                <button class="btn btn-sm btn-outline-secondary decrease-item"
                        data-index="${index}" aria-label="Decrease quantity">
                    -
                </button>

                <span class="mx-3 fw-bold">
                    ${item.quantity}
                </span>

                <button class="btn btn-sm btn-outline-secondary increase-item"
                        data-index="${index}" aria-label="Increase quantity">
                    +
                </button>

            </div>

            <p class="mt-2 mb-0">
                ${escapeHtml(item.price)}
            </p>

        </div>

        <button class="btn btn-sm btn-danger remove-cart"
                data-index="${index}" aria-label="Remove from cart">
            <i class="bi bi-trash"></i>
        </button>

    </div>

    <hr>
    `;
    });

    if (cart.length === 0) {
        html = `
        <div class="text-center py-5">
            <i class="bi bi-cart-x fs-1 text-secondary"></i>
            <h5 class="mt-3">Your cart is empty</h5>
        </div>
    `;
    }

    cartItems.innerHTML = html;

    if (cartTotal) {
        cartTotal.textContent = "$" + total.toFixed(2);
    }
}

function refreshCart() {
    saveCart();
    updateCartBadge();
    renderCart();
}

/* Add to cart (from the product modal) */
document.addEventListener("click", function (e) {
    if (!e.target.closest("#modalAddCart")) return;

    if (!currentBook) return;

    const qtyInput = $("qty");
    let qty = qtyInput ? parseInt(qtyInput.value, 10) : 1;

    if (isNaN(qty) || qty < 1) {
        qty = 1;
    }

    const title = currentBook.dataset.title;

    const existing = cart.find(function (item) {
        return item.title === title;
    });

    if (existing) {
        existing.quantity += qty;
    } else {
        cart.push({
            title: title,
            price: currentBook.dataset.price,
            image: currentBook.dataset.image,
            quantity: qty
        });
    }

    refreshCart();

    /* close the product modal, then open the cart */
    const productModal = $("productModal");

    if (productModal && hasBootstrap()) {
        const modalInstance = bootstrap.Modal.getInstance(productModal);
        if (modalInstance) modalInstance.hide();
    }

    showOffcanvas("cartOffcanvas");
});

/* Remove item */
document.addEventListener("click", function (e) {
    const removeBtn = e.target.closest(".remove-cart");

    if (!removeBtn) return;

    const index = parseInt(removeBtn.dataset.index, 10);

    if (isNaN(index) || !cart[index]) return;

    cart.splice(index, 1);

    refreshCart();
});

/* Change quantity inside the cart */
document.addEventListener("click", function (e) {
    const plus = e.target.closest(".increase-item");

    if (plus) {
        const index = parseInt(plus.dataset.index, 10);

        if (cart[index]) {
            cart[index].quantity++;
            refreshCart();
        }

        return;
    }

    const minus = e.target.closest(".decrease-item");

    if (minus) {
        const index = parseInt(minus.dataset.index, 10);

        if (!cart[index]) return;

        if (cart[index].quantity > 1) {
            cart[index].quantity--;
        } else {
            cart.splice(index, 1);
        }

        refreshCart();
    }
});

/*==================================================
PRODUCT MODAL (quick view + search result)
==================================================*/

function setText(id, value) {
    const element = $(id);
    if (element) {
        element.textContent = value === undefined ? "" : value;
    }
}

function fillProductModal(card) {
    currentBook = card;

    setText("modalTitle", card.dataset.title);
    setText("modalCategory", card.dataset.category);
    setText("modalAuthor", card.dataset.author);
    setText("modalPublisher", card.dataset.publisher);
    setText("modalPages", card.dataset.pages);
    setText("modalLanguage", card.dataset.language);
    setText("modalPrice", card.dataset.price);
    setText("modalDescription", card.dataset.description);
    setText("modalStock", card.dataset.stock);

    const image = $("modalImage");

    if (image) {
        image.src = card.dataset.image;
        image.alt = card.dataset.title;
    }

    /* stock badge colour */
    const stock = $("modalStock");

    if (stock) {
        stock.className = "badge";

        if (card.dataset.stock === "In Stock") {
            stock.classList.add("bg-success");
        } else if (card.dataset.stock === "Coming Soon") {
            stock.classList.add("bg-warning", "text-dark");
        } else {
            stock.classList.add("bg-danger");
        }
    }

    /* rating */
    const ratingBox = $("modalRating");

    if (ratingBox) {
        const rating = parseFloat(card.dataset.rating) || 0;

        let stars = "";

        for (let i = 1; i <= 5; i++) {
            if (i <= Math.floor(rating)) {
                stars += '<i class="bi bi-star-fill text-warning"></i>';
            } else if (i - rating <= 0.5) {
                stars += '<i class="bi bi-star-half text-warning"></i>';
            } else {
                stars += '<i class="bi bi-star text-warning"></i>';
            }
        }

        ratingBox.innerHTML = rating + " " + stars;
    }

    const qty = $("qty");

    if (qty) {
        qty.value = 1;
    }
}

document.addEventListener("click", function (e) {
    const button = e.target.closest(".quick-view-btn");

    if (!button) return;

    const card = button.closest(".book-card");

    if (!card) return;

    fillProductModal(card);
});

/* Quantity buttons in the product modal */
document.addEventListener("click", function (e) {
    const qty = $("qty");

    if (!qty) return;

    const current = parseInt(qty.value, 10) || 1;

    if (e.target.closest("#plusQty")) {
        qty.value = current + 1;
    }

    if (e.target.closest("#minusQty") && current > 1) {
        qty.value = current - 1;
    }
});

/*==================================================
WISHLIST
==================================================*/

function renderWishlist() {
    const container = $("wishlistItems");
    const counter = $("wishlistCount");

    if (counter) {
        counter.textContent = wishlist.length;
    }

    if (!container) return;

    if (wishlist.length === 0) {
        container.innerHTML = `
            <div class="text-center py-5">
                <i class="bi bi-heart fs-1 text-secondary"></i>
                <h5 class="mt-3">Your wishlist is empty</h5>
            </div>
        `;

        return;
    }

    let html = "";

    wishlist.forEach(function (item, index) {
        html += `
        <div class="d-flex align-items-center mb-3">

            <img src="${escapeHtml(item.image)}"
                 alt="${escapeHtml(item.title)}"
                 width="70"
                 class="rounded me-3">

            <div class="flex-grow-1">
                <h6 class="mb-1">${escapeHtml(item.title)}</h6>
                <small>${escapeHtml(item.price)}</small>
            </div>

            <button class="btn btn-sm btn-danger remove-wishlist"
                    data-index="${index}" aria-label="Remove from wishlist">
                <i class="bi bi-trash"></i>
            </button>

        </div>

        <hr>
        `;
    });

    container.innerHTML = html;
}

/* keep the heart icons on the cards in sync with the wishlist */
function syncWishlistHearts() {
    document.querySelectorAll(".book-card").forEach(function (card) {
        const heart = card.querySelector(".wishlist-btn");

        if (!heart) return;

        const inList = wishlist.some(function (item) {
            return item.title === card.dataset.title;
        });

        heart.classList.toggle("active", inList);
    });
}

document.addEventListener("click", function (e) {
    const heart = e.target.closest(".wishlist-btn");

    if (!heart) return;

    const card = heart.closest(".book-card");

    if (!card) return;

    const book = {
        title: card.dataset.title,
        price: card.dataset.price,
        image: card.dataset.image
    };

    const index = wishlist.findIndex(function (item) {
        return item.title === book.title;
    });

    if (index !== -1) {
        wishlist.splice(index, 1);
    } else {
        wishlist.push(book);
    }

    renderWishlist();
    syncWishlistHearts();
    showOffcanvas("wishlistSidebar");
});

document.addEventListener("click", function (e) {
    const removeBtn = e.target.closest(".remove-wishlist");

    if (!removeBtn) return;

    const index = parseInt(removeBtn.dataset.index, 10);

    if (isNaN(index) || !wishlist[index]) return;

    wishlist.splice(index, 1);

    renderWishlist();
    syncWishlistHearts();
});

/*==================================================
CHECKOUT PAGE
==================================================*/

function renderCheckout() {
    const container = $("checkoutItems");

    if (!container) return;

    cart = readStorage("cart", []);

    let subtotal = 0;
    let html = "";

    cart.forEach(function (item) {
        subtotal += parsePrice(item.price) * item.quantity;

        html += `
        <div class="d-flex align-items-center mb-3">

            <img src="${escapeHtml(item.image)}"
                 alt="${escapeHtml(item.title)}"
                 width="55"
                 class="rounded me-3">

            <div class="flex-grow-1">
                <h6 class="mb-1">${escapeHtml(item.title)}</h6>
                <small>${item.quantity} × ${escapeHtml(item.price)}</small>
            </div>

        </div>
        `;
    });

    if (cart.length === 0) {
        html = '<p class="text-muted mb-0">Your cart is empty.</p>';
    }

    container.innerHTML = html;

    const tax = subtotal * 0.09;
    const total = subtotal + tax;

    setText("checkoutSubtotal", "$" + subtotal.toFixed(2));
    setText("taxPrice", "$" + tax.toFixed(2));
    setText("checkoutTotal", "$" + total.toFixed(2));
}

/* Place order (front-end demo: there is no server) */
document.addEventListener("click", function (e) {
    const button = e.target.closest("#placeOrderBtn");

    if (!button) return;

    if (cart.length === 0) {
        showMessage("Your cart is empty. Add a book before placing an order.", "warning");
        return;
    }

    const fields = document.querySelectorAll(
        "#checkoutForm input, #checkoutForm textarea"
    );

    let valid = true;

    fields.forEach(function (field) {
        const empty = field.value.trim() === "";
        const badEmail = field.type === "email" && field.value.trim() !== "" && !field.checkValidity();

        if (empty || badEmail) {
            valid = false;
            field.classList.add("is-invalid");
        } else {
            field.classList.remove("is-invalid");
        }
    });

    if (!valid) {
        showMessage("Please fill in all the customer information fields.", "danger");
        return;
    }

    cart = [];
    refreshCart();
    renderCheckout();

    fields.forEach(function (field) {
        field.value = "";
    });

    showMessage("Thank you! Your order has been placed (demo – no payment was made).", "success");
});

/*==================================================
USER LOGIN STATE
==================================================*/

function checkUserLogin() {
    const user = localStorage.getItem("user");

    const userProfile = $("userProfile");
    const loginBtn = $("loginBtn");
    const registerBtn = $("openRegister") || $("registerBtn");
    const userName = $("userName");

    if (user) {
        if (userProfile) userProfile.classList.remove("d-none");
        if (loginBtn) loginBtn.classList.add("d-none");
        if (registerBtn) registerBtn.classList.add("d-none");
        if (userName) userName.textContent = user;
    } else {
        if (userProfile) userProfile.classList.add("d-none");
        if (loginBtn) loginBtn.classList.remove("d-none");
        if (registerBtn) registerBtn.classList.remove("d-none");
    }
}

/*==================================================
USER PANEL TABS
==================================================*/

function openPanel(name) {
    const buttons = document.querySelectorAll(".panel-btn");
    const selected = $(name + "Panel");

    if (!selected || buttons.length === 0) return;

    document.querySelectorAll(".user-panel-section").forEach(function (section) {
        section.classList.add("d-none");
    });

    selected.classList.remove("d-none");

    buttons.forEach(function (btn) {
        btn.classList.toggle("active", btn.dataset.panel === name);
    });
}

document.addEventListener("click", function (e) {
    const button = e.target.closest(".panel-btn");

    if (!button) return;

    e.preventDefault();

    openPanel(button.dataset.panel);
});

/*==================================================
LOGIN (demo credentials – no real authentication)
==================================================*/

const loginForm = $("loginForm");

if (loginForm) {
    loginForm.addEventListener("submit", function (e) {
        e.preventDefault();

        const username = $("loginUsername").value.trim();
        const password = $("loginPassword").value;
        const loginError = $("loginError");

        if (username === "bahar" && password === "1234") {
            localStorage.setItem("user", username);

            if (loginError) loginError.classList.add("d-none");

            checkUserLogin();

            const loginModalElement = $("loginModal");

            if (loginModalElement && hasBootstrap()) {
                const loginModal = bootstrap.Modal.getInstance(loginModalElement);
                if (loginModal) loginModal.hide();
            }

            const toastElement = $("loginToast");

            if (toastElement && hasBootstrap()) {
                bootstrap.Toast.getOrCreateInstance(toastElement).show();
            }

            setTimeout(function () {
                window.location.href = "user-panel.html";
            }, 2000);
        } else if (loginError) {
            loginError.classList.remove("d-none");
        }
    });
}

/*==================================================
LOGOUT
==================================================*/

document.addEventListener("click", function (e) {
    if (!e.target.closest("#logoutBtn")) return;

    e.preventDefault();

    localStorage.removeItem("user");

    checkUserLogin();

    /* the user panel needs a logged-in user, so go home from there */
    if (document.querySelector(".panel-btn")) {
        window.location.href = "index.html";
    } else {
        location.reload();
    }
});

/*==================================================
LOGIN / REGISTER MODAL TABS
==================================================*/

function switchAuthTab(targetSelector) {
    setTimeout(function () {
        const tab = document.querySelector('[data-bs-target="' + targetSelector + '"]');

        if (tab && hasBootstrap()) {
            bootstrap.Tab.getOrCreateInstance(tab).show();
        }
    }, 100);
}

const registerButton = $("openRegister");

if (registerButton) {
    registerButton.addEventListener("click", function () {
        switchAuthTab("#registerTab");
    });
}

const loginButton = $("loginBtn");

if (loginButton) {
    loginButton.addEventListener("click", function () {
        switchAuthTab("#loginTab");
    });
}

/*==================================================
DEMO FORMS (newsletter, contact, register)
==================================================*/

document.addEventListener("submit", function (e) {
    const form = e.target;

    if (form.id === "loginForm") return;

    e.preventDefault();

    if (!form.checkValidity()) {
        form.classList.add("was-validated");
        return;
    }

    form.classList.remove("was-validated");

    showMessage(
        form.dataset.demoMessage || "Thank you! Your request was received (demo – no server).",
        "success"
    );

    form.reset();
});

/*==================================================
SMART SEARCH
==================================================*/

const searchInput = $("searchInput");
const searchResults = $("searchResults");

if (searchInput && searchResults) {
    searchInput.addEventListener("input", function () {
        const value = this.value.toLowerCase().trim();

        searchResults.innerHTML = "";

        if (value === "") {
            searchResults.style.display = "none";
            return;
        }

        const books = document.querySelectorAll(".book-card");

        const seen = {};
        let html = "";

        books.forEach(function (book) {
            const title = (book.dataset.title || "").toLowerCase();
            const author = (book.dataset.author || "").toLowerCase();

            if (!(title.includes(value) || author.includes(value))) return;

            if (seen[book.dataset.title]) return;

            seen[book.dataset.title] = true;

            html += `
            <div class="search-item" data-book="${escapeHtml(book.dataset.title)}">

                <img src="${escapeHtml(book.dataset.image)}" alt="${escapeHtml(book.dataset.title)}">

                <div>
                    <h6 class="mb-1">${escapeHtml(book.dataset.title)}</h6>
                    <small>${escapeHtml(book.dataset.author)}</small>
                    <br>
                    <small>${escapeHtml(book.dataset.price)}</small>
                </div>

            </div>
            `;
        });

        if (html === "") {
            html = '<p class="text-center p-3 mb-0">No book found</p>';
        }

        searchResults.innerHTML = html;
        searchResults.style.display = "block";
    });
}

document.addEventListener("click", function (e) {
    const item = e.target.closest(".search-item");

    if (item) {
        const title = item.dataset.book;

        const card = Array.from(document.querySelectorAll(".book-card")).find(function (c) {
            return c.dataset.title === title;
        });

        if (card) {
            fillProductModal(card);

            const modalElement = $("productModal");

            if (modalElement && hasBootstrap()) {
                bootstrap.Modal.getOrCreateInstance(modalElement).show();
            }
        }

        if (searchResults) searchResults.style.display = "none";
        if (searchInput) searchInput.value = "";

        return;
    }

    /* click outside the search box closes the results */
    if (searchResults && !e.target.closest(".search-box")) {
        searchResults.style.display = "none";
    }
});

/*==================================================
COUNTDOWN TIMER
==================================================*/

document.querySelectorAll(".countdown").forEach(function (countdown) {
    let time = 24 * 60 * 60; // 24 hours

    function pad(number) {
        return number < 10 ? "0" + number : String(number);
    }

    function updateCountdown() {
        const hours = Math.floor(time / 3600);
        const minutes = Math.floor((time % 3600) / 60);
        const seconds = time % 60;

        countdown.textContent = pad(hours) + " : " + pad(minutes) + " : " + pad(seconds);

        if (time > 0) {
            time--;
        } else {
            countdown.textContent = "Offer Expired";
            clearInterval(timer);
        }
    }

    const timer = setInterval(updateCountdown, 1000);

    updateCountdown();
});

/*==================================================
BACK TO TOP
==================================================*/

const backToTop = $("backToTop");

if (backToTop) {
    window.addEventListener("scroll", function () {
        backToTop.style.display = window.scrollY > 300 ? "flex" : "none";
    });

    backToTop.addEventListener("click", function () {
        window.scrollTo({ top: 0, behavior: "smooth" });
    });
}

/*==================================================
CUSTOMER REVIEWS PAGINATION
==================================================*/

const reviews = [

    {
        name: "Sarah Johnson",
        username: "@sarah_reads",
        image: "images/books/powerful.jpg",
        likes: "1,254",
        text: "Its changed my daily routine. Highly recommended!",
        time: "2 days ago"
    },

    {
        name: "David Miller",
        username: "@codewithdavid",
        image: "images/books/restore me.jpg",
        likes: "980",
        text: "This is a must-read for every teenager.",
        time: "4 days ago"
    },

    {
        name: "Emma Brown",
        username: "@booklover",
        image: "images/books/shatter me.jpg",
        likes: "1,420",
        text: "This book helped me pass my hard time.",
        time: "1 week ago"
    },

    {
        name: "John Smith",
        username: "@johnbooks",
        image: "images/books/scythe.jpg",
        likes: "760",
        text: "Amazing story and great writing.",
        time: "2 weeks ago"
    },

    {
        name: "Anna Lee",
        username: "@anna_reads",
        image: "images/books/thunderhead.jpg",
        likes: "890",
        text: "I couldn't stop reading this book.",
        time: "3 weeks ago"
    },

    {
        name: "Michael",
        username: "@michaelbooks",
        image: "images/books/escape me.jpg",
        likes: "650",
        text: "Perfect book collection.",
        time: "1 month ago"
    }

];

const reviewsContainer = $("reviewsContainer");
const pagination = $("reviewsPagination");
const reviewsPerPage = 3;

let currentPage = 1;

function showReviews(page) {
    if (!reviewsContainer) return;

    const start = (page - 1) * reviewsPerPage;
    const pageReviews = reviews.slice(start, start + reviewsPerPage);

    let html = '<div class="row g-4">';

    pageReviews.forEach(function (review) {
        html += `

        <div class="col-lg-4 col-md-6">

            <div class="instagram-card">

                <div class="post-header">

                    <img src="images/user.png"
                         alt="${escapeHtml(review.name)}"
                         class="rounded-circle"
                         width="45"
                         height="45">

                    <div>
                        <h6 class="mb-0">${escapeHtml(review.name)}</h6>
                        <small>${escapeHtml(review.username)}</small>
                    </div>

                </div>

                <img src="${escapeHtml(review.image)}"
                     alt="Book recommended by ${escapeHtml(review.name)}"
                     class="img-fluid post-image">

                <div class="post-actions">
                    <i class="bi bi-heart wishlist-btn"></i>
                    <i class="bi bi-chat"></i>
                    <i class="bi bi-send"></i>
                    <i class="bi bi-bookmark float-end"></i>
                </div>

                <div class="post-content">

                    <strong>${escapeHtml(review.likes)} Likes</strong>

                    <p>${escapeHtml(review.text)}</p>

                    <div class="text-warning">★★★★★</div>

                    <small class="text-muted">${escapeHtml(review.time)}</small>

                </div>

            </div>

        </div>

        `;
    });

    html += "</div>";

    reviewsContainer.innerHTML = html;
}

function createPagination() {
    if (!pagination) return;

    const pages = Math.ceil(reviews.length / reviewsPerPage);

    let html = "";

    for (let i = 1; i <= pages; i++) {
        html += `
        <li class="page-item${i === currentPage ? " active" : ""}">
            <button type="button" class="page-link review-page" data-page="${i}">${i}</button>
        </li>
        `;
    }

    pagination.innerHTML = html;
}

document.addEventListener("click", function (e) {
    const button = e.target.closest(".review-page");

    if (!button) return;

    currentPage = parseInt(button.dataset.page, 10) || 1;

    showReviews(currentPage);
    createPagination();
});

showReviews(currentPage);
createPagination();

/*==================================================
DOM LOADED
==================================================*/

document.addEventListener("DOMContentLoaded", function () {
    console.log("Shokofeh Loaded");

    /* Loader */
    const loader = $("loader");

    if (loader) {
        loader.style.display = "none";
    }

    /* Bootstrap tooltips */
    if (hasBootstrap()) {
        document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (item) {
            new bootstrap.Tooltip(item);
        });
    }

    /* restore saved state on every page */
    checkUserLogin();
    updateCartBadge();
    renderCart();
    renderWishlist();
    renderCheckout();

    /* open the panel named in the URL (e.g. user-panel.html#orders) */
    if (window.location.hash) {
        openPanel(window.location.hash.replace("#", ""));
    }
});
