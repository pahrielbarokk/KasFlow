// Ikon kategori dan pemformat mata uang dipakai ulang di seluruh tampilan kasir.
const categoryIcons = {
    Minuman: "☕",
    Makanan: "🥪",
    Pastry: "🥐",
    Dessert: "🍰",
};
const currency = new Intl.NumberFormat("id-ID", {
    style: "currency",
    currency: "IDR",
    maximumFractionDigits: 0,
});
// Menyimpan data server, halaman aktif, filter, profil, dan isi keranjang di sisi klien.
const state = {
    role: window.KASFLOW_ROLE || "kasir",
    isAdmin: (window.KASFLOW_ROLE || "kasir") === "admin",
    profile: { name: window.KASFLOW_USER_NAME || "" },
    products: [],
    categories: ["Semua"],
    categoryRecords: [],
    categoryDetail: null,
    orders: [],
    cart: [],
    page: (window.KASFLOW_ROLE || "kasir") === "admin" ? "reports" : "dashboard",
    category: "Semua",
    productSearch: "",
    tableSearch: "",
    tableCategory: "Semua",
    reportDays: 7,
    profile: null,
};

const content = document.querySelector("#page-content");
const modalRoot = document.querySelector("#modal-root");
const toastRoot = document.querySelector("#toast-root");
// Escape nilai dinamis sebelum dimasukkan ke template HTML.
const escapeHtml = (value) =>
    String(value).replace(
        /[&<>"']/g,
        (character) =>
            ({
                "&": "&amp;",
                "<": "&lt;",
                ">": "&gt;",
                '"': "&quot;",
                "'": "&#039;",
            })[character],
    );
// Menampilkan angka sebagai rupiah tanpa angka desimal.
const money = (value) => currency.format(Number(value) || 0);
// Membuat permintaan JSON dengan token CSRF dan meneruskan pesan kesalahan API.
const request = async (path, options = {}) => {
    const response = await fetch(`/api/${path}`, {
        headers: {
            Accept: "application/json",
            "Content-Type": "application/json",
            "X-CSRF-TOKEN": document
                .querySelector('meta[name="csrf-token"]')
                .getAttribute("content"),
        },
        ...options,
    });
    const data = await response.json().catch(() => null);

    if (
        response.redirected &&
        new URL(response.url).pathname.replace(/\/+$/, "") === "/login"
    ) {
        window.location.assign(response.url);
        throw new Error("Sesi login berakhir. Silakan masuk kembali.");
    }

    if (!response.ok) {
        const validationMessage = Object.values(data?.errors || {}).flat()[0];
        throw new Error(
            validationMessage || data?.message || "Permintaan gagal diproses.",
        );
    }

    if (data === null) {
        throw new Error("Server mengirim balasan yang tidak valid.");
    }

    return data;
};
async function loadData() {
    // Ambil katalog dan transaksi bersamaan, lalu sinkronkan filter dengan kategori terbaru.
    const load = (resource) =>
        request(resource).catch((error) => {
            throw new Error(`Gagal memuat ${resource}: ${error.message}`);
        });
    const [categories, products, orders] = await Promise.all(
        ["kategori", "produk", "transaksi"].map(load),
    );

    state.categoryRecords = categories;
    state.categories = ["Semua", ...categories.map(({ name }) => name)];
    state.products = products;
    state.orders = orders;

    if (!state.categories.includes(state.category)) {
        state.category = "Semua";
    }
    if (!state.categories.includes(state.tableCategory)) {
        state.tableCategory = "Semua";
    }

    render();
}

function showLoadError(error) {
    content.innerHTML = `<div class="empty-state">Data gagal dimuat: ${escapeHtml(error.message)}<br><button class="button button-small" data-action="retry-load">Coba lagi</button></div>`;
}
// Memuat dan memformat tanggal hari ini sesuai lokal Indonesia.
const today = () =>
    new Date().toLocaleDateString("id-ID", {
        day: "numeric",
        month: "long",
        year: "numeric",
    });
// Mengubah tanggal menjadi kunci YYYY-MM-DD untuk pencocokan transaksi harian.
const dateKey = (date) => {
    const value = new Date(date);
    return `${value.getFullYear()}-${String(value.getMonth() + 1).padStart(2, "0")}-${String(value.getDate()).padStart(2, "0")}`;
};
// Menampilkan notifikasi sementara untuk hasil tindakan atau kesalahan.
const toast = (message, error = false) => {
    const element = document.createElement("div");
    element.className = `toast${error ? " error" : ""}`;
    element.textContent = message;
    toastRoot.append(element);
    window.setTimeout(() => element.remove(), 2800);
};
// Menghitung total transaksi dari harga dan jumlah setiap item.
const orderTotal = (order) =>
    order.items.reduce((total, item) => total + item.price * item.quantity, 0);
// Memilih transaksi yang tanggal lokalnya sama dengan hari ini.
const todayOrders = () =>
    state.orders.filter(
        (order) => dateKey(order.createdAt) === dateKey(new Date()),
    );
const pageNames = {
    dashboard: "Dashboard",
    cashier: "Kasir",
    products: "Produk",
    categories: "Kategori",
    reports: "Laporan",
    "category-detail": "Detail Kategori",
};
// Membuat judul halaman yang dipakai ulang oleh seluruh tampilan utama.
const pageHeading = (title, description, actions = "") => `
    <div class="page-heading"><div><div class="eyebrow">Workspace <span>›</span> ${escapeHtml(title)}</div><h1>${escapeHtml(title)}</h1><p>${description}</p></div><div class="heading-actions">${actions}</div></div>`;

// Memilih fungsi render sesuai halaman aktif dan memperbarui navigasi.
function render() {
    if (state.isAdmin && ["dashboard", "cashier"].includes(state.page)) {
        state.page = "reports";
    } else if (
        !state.isAdmin &&
        ["products", "categories", "reports", "category-detail"].includes(state.page)
    ) {
        state.page = "cashier";
    }
    document
        .querySelectorAll(".nav-link")
        .forEach((link) =>
            link.classList.toggle("active", link.dataset.page === state.page),
        );
    document.querySelector("#breadcrumb-current").textContent =
        pageNames[state.page];
    const views = {
        dashboard: renderDashboard,
        cashier: renderCashier,
        products: renderProducts,
        categories: renderCategories,
        reports: renderReports,
        "category-detail": renderCategoryDetail,
    };
    content.innerHTML = views[state.page]();
}

/** Merender ringkasan penjualan khusus admin. */
function renderDashboard() {
    if (!state.isAdmin) {
        return renderUserDashboard();
    }

    const soldToday = todayOrders();
    const revenue = soldToday.reduce(
        (sum, order) => sum + orderTotal(order),
        0,
    );
    const soldCount = soldToday.reduce(
        (sum, order) =>
            sum + order.items.reduce((qty, item) => qty + item.quantity, 0),
        0,
    );
    const lowStock = state.products.filter(
        (product) => product.stock <= 5,
    ).length;
    const week = Array.from({ length: 7 }, (_, index) => {
        const date = new Date();
        date.setDate(date.getDate() - (6 - index));
        const orders = state.orders.filter(
            (order) => dateKey(order.createdAt) === dateKey(date),
        );
        return {
            day: date.toLocaleDateString("id-ID", { weekday: "short" }),
            amount: orders.reduce((sum, order) => sum + orderTotal(order), 0),
        };
    });
    const max = Math.max(...week.map((day) => day.amount), 0);
    const chartMax = max || 1;
    const recent = [...state.orders]
        .sort((a, b) => new Date(b.createdAt) - new Date(a.createdAt))
        .slice(0, 5);
    const categorySales = state.categories
        .filter((name) => name !== "Semua")
        .map((category) => ({
            category,
            count: state.products.filter(
                (product) => product.category === category,
            ).length,
        }))
        .sort((a, b) => b.count - a.count)
        .slice(0, 4);
    const bars = week
        .map(
            (day) =>
                `<div class="chart-column"><span class="bar primary" title="${money(day.amount)}" style="height:${Math.max(4, (day.amount / chartMax) * 100)}%"></span></div>`,
        )
        .join("");
    const transactions = recent.length
        ? recent
              .map(
                  (order) => `
        <tr><td class="order-id">${escapeHtml(order.id)}</td><td>${escapeHtml(order.customer || "Pelanggan umum")}</td><td>${new Date(order.createdAt).toLocaleTimeString("id-ID", { hour: "2-digit", minute: "2-digit" })}</td><td>${money(orderTotal(order))}</td><td><span class="status status-paid">Selesai</span></td></tr>`,
              )
              .join("")
        : '<tr><td colspan="5"><div class="empty-state">Belum ada transaksi hari ini. Mulai transaksi pertamamu di halaman Kasir.</div></td></tr>';
    return `${pageHeading("Dashboard", `Ringkasan tokomu hari ini, ${today()}.`, `<span class="date-pill"><span>▦</span> ${today()}</span><button class="button" data-action="export-sales">⤓ Export Penjualan Hari Ini</button><button class="button" data-action="export-products">⤓ Export Stok Excel</button><button class="button button-primary" data-page="cashier">＋ Transaksi baru</button>`)}
        <div class="stats-grid">
            <article class="stat-card"><div class="stat-top"><span class="stat-label">Penjualan hari ini</span><span class="stat-icon blue">↗</span></div><div class="stat-value">${money(revenue)}</div><div class="stat-foot"><span class="trend">●</span> ${soldToday.length} transaksi hari ini</div></article>
            <article class="stat-card"><div class="stat-top"><span class="stat-label">Transaksi hari ini</span><span class="stat-icon green">▣</span></div><div class="stat-value">${soldToday.length}</div><div class="stat-foot">${soldCount} produk terjual hari ini</div></article>
            <article class="stat-card"><div class="stat-top"><span class="stat-label">Produk tersedia</span><span class="stat-icon orange">▤</span></div><div class="stat-value">${state.products.length}</div><div class="stat-foot">${state.categories.length - 1} kategori produk</div></article>
            <article class="stat-card"><div class="stat-top"><span class="stat-label">Stok menipis</span><span class="stat-icon purple">♧</span></div><div class="stat-value">${lowStock}</div><div class="stat-foot">${lowStock ? "Perlu segera restock" : "Semua stok dalam kondisi aman"}</div></article>
        </div>
        <div class="dashboard-grid">
            <section class="panel"><div class="panel-heading"><div><div class="panel-title">Ringkasan penjualan</div><div class="panel-subtitle">Performa penjualan 7 hari terakhir</div></div><span class="select-small" style="display:grid;place-items:center">7 hari terakhir</span></div><div class="chart-wrap"><div class="chart-y"><span>${money(max)}</span><span>${money(max / 2)}</span><span>${money(0)}</span></div><div class="chart">${bars}</div></div><div class="chart-labels">${week.map((day) => `<span>${escapeHtml(day.day)}</span>`).join("")}</div></section>
            <section class="panel"><div class="panel-heading"><div><div class="panel-title">Produk per kategori</div><div class="panel-subtitle">Jumlah produk yang tersedia</div></div><button class="button button-small" data-page="products">Lihat produk</button></div><div class="quick-list">${categorySales.map((item) => `<div class="quick-row"><span class="quick-emoji">${categoryIcons[item.category] || "📦"}</span><div class="quick-info"><strong>${escapeHtml(item.category)}</strong><small>${item.count} produk</small></div><span class="quick-value">${item.count}<small>produk</small></span></div>`).join("") || '<div class="empty-state">Tambahkan kategori produk untuk melihat ringkasan.</div>'}</div></section>
        </div>
        <section class="panel table-panel"><div class="table-header"><div><div class="panel-title">Transaksi terbaru</div><div class="panel-subtitle">Aktivitas penjualan terkini</div></div><button class="button button-small" data-page="reports">Lihat semua transaksi <span>→</span></button></div><div class="table-wrap"><table><thead><tr><th>ID transaksi</th><th>Pelanggan</th><th>Waktu</th><th>Total</th><th>Status</th></tr></thead><tbody>${transactions}</tbody></table></div></section>`;
}

/** Merender beranda kasir dengan metrik dan transaksi terbaru tanpa fitur admin. */
function renderUserDashboard() {
    const soldToday = todayOrders();
    const revenue = soldToday.reduce(
        (sum, order) => sum + orderTotal(order),
        0,
    );
    const soldCount = soldToday.reduce(
        (sum, order) =>
            sum + order.items.reduce((qty, item) => qty + item.quantity, 0),
        0,
    );
    const availableProducts = state.products.filter((product) => product.stock > 0).length;
    const recent = [...state.orders]
        .sort((a, b) => new Date(b.createdAt) - new Date(a.createdAt))
        .slice(0, 5);
    const transactions = recent.length
        ? recent
              .map(
                  (order) => `
        <tr><td class="order-id">${escapeHtml(order.id)}</td><td>${new Date(order.createdAt).toLocaleTimeString("id-ID", { hour: "2-digit", minute: "2-digit" })}</td><td>${order.items.reduce((sum, item) => sum + item.quantity, 0)} item</td><td><strong>${money(orderTotal(order))}</strong></td></tr>`,
              )
              .join("")
        : '<tr><td colspan="4"><div class="empty-state">Belum ada transaksi yang bisa ditampilkan.</div></td></tr>';

    return `${pageHeading("Dashboard Kasir", `Halo, ${escapeHtml(state.profile?.name || "")}. Siap melayani pelanggan?`, `<span class="date-pill"><span>▦</span> ${today()}</span><button class="button button-primary" data-page="cashier">＋ Buka kasir</button>`)}
        <div class="user-dashboard-hero">
            <div>
                <span class="eyebrow">Sesi kasir</span>
                <h2>Mulai transaksi dengan cepat</h2>
                <p>Pilih produk, kelola keranjang, dan selesaikan pembayaran dari satu halaman.</p>
            </div>
            <button class="button button-primary" data-page="cashier">Mulai transaksi <span>→</span></button>
        </div>
        <div class="stats-grid user-stats">
            <article class="stat-card"><div class="stat-top"><span class="stat-label">Penjualan hari ini</span><span class="stat-icon blue">↗</span></div><div class="stat-value">${money(revenue)}</div><div class="stat-foot">${soldToday.length} transaksi toko</div></article>
            <article class="stat-card"><div class="stat-top"><span class="stat-label">Produk terjual</span><span class="stat-icon green">▣</span></div><div class="stat-value">${soldCount}</div><div class="stat-foot">Hari ini</div></article>
            <article class="stat-card"><div class="stat-top"><span class="stat-label">Produk tersedia</span><span class="stat-icon orange">▤</span></div><div class="stat-value">${availableProducts}</div><div class="stat-foot">Siap dijual</div></article>
        </div>
        <div class="user-dashboard-grid">
            <section class="panel table-panel"><div class="table-header"><div><div class="panel-title">Transaksi terakhir</div><div class="panel-subtitle">Aktivitas terbaru toko</div></div><button class="button button-small" data-page="cashier">Kasir <span>→</span></button></div><div class="table-wrap"><table><thead><tr><th>ID transaksi</th><th>Waktu</th><th>Item</th><th>Total</th></tr></thead><tbody>${transactions}</tbody></table></div></section>
            <section class="panel user-tips"><div class="panel-title">Panduan kasir</div><div class="panel-subtitle">Langkah cepat saat melayani pelanggan</div><ol><li>Pilih produk dari katalog.</li><li>Atur jumlah pada keranjang.</li><li>Selesaikan pembayaran.</li></ol></section>
        </div>`;
}

/** Merender katalog yang dapat difilter dan keranjang untuk proses penjualan. */
function renderCashier() {
    const categories = state.categories
        .map(
            (category) =>
                `<button class="category-tab${state.category === category ? " active" : ""}" data-category="${escapeHtml(category)}">${escapeHtml(category)}</button>`,
        )
        .join("");
    const products = state.products.filter(
        (product) =>
            (state.category === "Semua" ||
                product.category === state.category) &&
            `${product.name} ${product.category}`
                .toLowerCase()
                .includes(state.productSearch.toLowerCase()),
    );
    const productCards = products
        .map(
            (
                product,
                index,
            ) => `<button class="product-card" data-action="add-cart" data-id="${product.id}" ${product.stock < 1 ? "disabled" : ""}>
        <span class="product-art tone-${index % 6}"><span class="stock-tag">${product.stock ? `Stok ${product.stock}` : "Habis"}</span>${escapeHtml(product.emoji)}</span><span class="product-name">${escapeHtml(product.name)}</span><span class="product-meta"><span class="product-price">${money(product.price)}</span><span class="product-category">${escapeHtml(product.category)}</span></span></button>`,
        )
        .join("");
    const cartQty = state.cart.reduce((sum, item) => sum + item.quantity, 0);
    const subtotal = state.cart.reduce(
        (sum, item) => sum + item.price * item.quantity,
        0,
    );
    const cartItems = state.cart.length
        ? state.cart
              .map(
                  (item) =>
                      `<div class="cart-item"><span class="cart-item-emoji">${escapeHtml(item.emoji)}</span><div class="cart-item-info"><strong>${escapeHtml(item.name)}</strong><small>${money(item.price)} / item</small></div><div class="quantity-control"><button data-action="decrease-cart" data-id="${item.id}" aria-label="Kurangi">−</button><span>${item.quantity}</span><button data-action="increase-cart" data-id="${item.id}" aria-label="Tambah">+</button></div></div>`,
              )
              .join("")
        : '<div class="cart-empty">Keranjang masih kosong.<br>Pilih produk untuk memulai.</div>';
    return `${pageHeading("Kasir", "Pilih produk untuk ditambahkan ke keranjang.", `<button class="button" data-action="clear-cart">Kosongkan keranjang</button>`)}
        <div class="cashier-layout"><div class="cashier-main"><div class="cashier-toolbar"><label class="cashier-search"><span>⌕</span><input id="product-search" type="search" value="${escapeHtml(state.productSearch)}" placeholder="Cari nama produk..."></label>${state.isAdmin ? '<button class="button" data-page="products">＋ Produk</button>' : ""}</div><div class="category-tabs">${categories}</div><div class="product-grid">${productCards || '<div class="empty-state">Produk tidak ditemukan.</div>'}</div></div>
        <aside class="panel cart-panel"><div class="cart-head"><strong>Pesanan saat ini</strong><span class="cart-count">${cartQty} item</span></div><div class="cart-items">${cartItems}</div><div class="cart-summary"><div class="summary-row"><span>Subtotal</span><span>${money(subtotal)}</span></div><div class="summary-row"><span>Pajak</span><span>Termasuk</span></div><div class="summary-row total"><span>Total pembayaran</span><span>${money(subtotal)}</span></div><button class="button button-primary checkout-button" data-action="checkout" ${state.cart.length ? "" : "disabled"}>Lanjut ke pembayaran <span>→</span></button></div></aside></div>`;
}

/** Merender tabel produk dan filter manajemen yang hanya tersedia bagi admin. */
function renderProducts() {
    if (!state.isAdmin) {
        state.page = "cashier";
        return renderCashier();
    }
    const search = state.tableSearch.toLowerCase();
    const products = state.products.filter(
        (product) =>
            (state.tableCategory === "Semua" ||
                product.category === state.tableCategory) &&
            `${product.name} ${product.category}`
                .toLowerCase()
                .includes(search),
    );
    const categoryOptions = state.categories
        .map(
            (category) =>
                `<option value="${escapeHtml(category)}" ${state.tableCategory === category ? "selected" : ""}>${category === "Semua" ? "Semua kategori" : escapeHtml(category)}</option>`,
        )
        .join("");
    const rows = products
        .map(
            (product) =>
                `<tr><td><div class="quick-row"><span class="quick-emoji">${escapeHtml(product.emoji)}</span><span><strong>${escapeHtml(product.name)}</strong></span></div></td><td>${escapeHtml(product.category)}</td><td>${money(product.price)}</td><td>${product.stock <= 5 ? `<span class="status status-pending">${product.stock} tersisa</span>` : product.stock}</td><td><button class="button button-small" data-action="edit-product" data-id="${product.id}">Edit</button> <button class="button button-small button-danger" data-action="delete-product" data-id="${product.id}">Hapus</button></td></tr>`,
        )
        .join("");
    return `${pageHeading("Produk", "Kelola katalog, harga, dan stok produk tokomu.", `<button class="button" data-action="export-products">⤓ Export Excel</button><button class="button button-primary" data-action="new-product">＋ Tambah produk</button>`)}
        <section class="panel table-panel"><div class="table-header"><div><div class="panel-title">Semua produk <span class="cart-count">${products.length}</span></div><div class="panel-subtitle">Daftar produk yang tersedia di tokomu</div></div><div class="table-tools"><select id="table-category" class="select-small" aria-label="Filter kategori produk">${categoryOptions}</select><label class="toolbar-search"><span>⌕</span><input id="table-search" type="search" value="${escapeHtml(state.tableSearch)}" placeholder="Cari produk..."></label></div></div><div class="table-wrap"><table><thead><tr><th>Nama produk</th><th>Kategori</th><th>Harga</th><th>Stok</th><th>Aksi</th></tr></thead><tbody>${rows || '<tr><td colspan="5"><div class="empty-state">Produk tidak ditemukan.</div></td></tr>'}</tbody></table></div></section>`;
}

/** Merender daftar kategori beserta jumlah produk dan tindakan admin. */
function renderCategories() {
    if (!state.isAdmin) {
        state.page = "cashier";
        return renderCashier();
    }
    const categories = state.categoryRecords;
    return `${pageHeading("Kategori", "Atur kategori agar produk lebih mudah ditemukan.", `<button class="button button-primary" data-action="new-category">＋ Tambah kategori</button>`)}
        <div class="category-grid">${
            categories
                .map((category, index) => {
                    return `<article class="category-card">
                        <span class="category-symbol">${["☕", "🥪", "🥐", "🍰", "✨"][index % 5]}</span>
                        <div class="category-card-info"><strong>${escapeHtml(category.name)}</strong><small>${category.product_count} produk</small></div>
                        <div class="category-actions">
                            <button class="button button-small" data-action="view-category" data-id="${category.id}">Detail</button>
                            <button class="button button-small" data-action="edit-category" data-id="${category.id}">Edit</button>
                            <button class="button button-small button-danger" data-action="delete-category" data-id="${category.id}" ${category.product_count ? 'disabled title="Kategori ini masih memiliki produk"' : ""}>Hapus</button>
                        </div>
                    </article>`;
                })
                .join("") ||
            '<div class="empty-state">Belum ada kategori.</div>'
        }</div>`;
}

/** Merender detail kategori dan seluruh produk yang terhubung dengannya. */
function renderCategoryDetail() {
    const category = state.categoryDetail;
    if (!category) {
        state.page = "categories";
        return renderCategories();
    }
    const rows = category.products
        .map(
            (product) =>
                `<tr><td><div class="quick-row"><span class="quick-emoji">${escapeHtml(product.emoji)}</span><strong>${escapeHtml(product.name)}</strong></div></td><td>${money(product.price)}</td><td>${product.stock <= 5 ? `<span class="status status-pending">${product.stock} tersisa</span>` : product.stock}</td></tr>`,
        )
        .join("");
    return `${pageHeading(category.name, `${category.product_count} produk dalam kategori ini.`, `<button class="button" data-page="categories">← Kembali ke kategori</button>`)}
        <section class="panel table-panel"><div class="table-header"><div><div class="panel-title">Daftar produk <span class="cart-count">${category.product_count}</span></div><div class="panel-subtitle">Produk yang termasuk kategori ${escapeHtml(category.name)}</div></div></div><div class="table-wrap"><table><thead><tr><th>Nama produk</th><th>Harga</th><th>Stok</th></tr></thead><tbody>${rows || '<tr><td colspan="3"><div class="empty-state">Belum ada produk di kategori ini.</div></td></tr>'}</tbody></table></div></section>`;
}

/** Menghitung metrik, produk terlaris, grafik, dan riwayat pada rentang laporan. */
function renderReports() {
    if (!state.isAdmin) {
        state.page = "cashier";
        return renderCashier();
    }
    const days = Number(state.reportDays);
    const period = Array.from({ length: days }, (_, index) => {
        const date = new Date();
        date.setDate(date.getDate() - (days - 1 - index));
        const orders = state.orders.filter(
            (order) => dateKey(order.createdAt) === dateKey(date),
        );
        return {
            date,
            amount: orders.reduce((sum, order) => sum + orderTotal(order), 0),
        };
    });
    const datesInPeriod = new Set(period.map(({ date }) => dateKey(date)));
    const max = Math.max(...period.map((day) => day.amount), 0);
    const chartMax = max || 1;
    const total = period.reduce((sum, day) => sum + day.amount, 0);
    const periodOrders = state.orders.filter((order) =>
        datesInPeriod.has(dateKey(order.createdAt)),
    );
    const soldItems = periodOrders.flatMap((order) => order.items);
    const bestSellers = Object.values(
        soldItems.reduce((totals, item) => {
            totals[item.name] = totals[item.name] || {
                name: item.name,
                quantity: 0,
                amount: 0,
            };
            totals[item.name].quantity += item.quantity;
            totals[item.name].amount += item.quantity * item.price;
            return totals;
        }, {}),
    )
        .sort((a, b) => b.quantity - a.quantity)
        .slice(0, 5);
    const bars = period
        .map(
            (day, index) =>
                `<div class="report-bar-group"><span class="report-bar${index === period.length - 1 ? " current" : ""}" style="height:${Math.max(3, (day.amount / chartMax) * 100)}%"></span></div>`,
        )
        .join("");
    const transactions = [...periodOrders]
        .sort((a, b) => new Date(b.createdAt) - new Date(a.createdAt))
        .map(
            (order) =>
                `<tr><td class="order-id">${escapeHtml(order.id)}</td><td>${escapeHtml(order.customer || "Pelanggan umum")}</td><td>${new Date(order.createdAt).toLocaleString("id-ID", { dateStyle: "medium", timeStyle: "short" })}</td><td>${order.items.reduce((sum, item) => sum + item.quantity, 0)} item</td><td><strong>${money(orderTotal(order))}</strong></td></tr>`,
        )
        .join("");
    return `${pageHeading("Laporan", "Pantau performa penjualan dan transaksi tokomu.", `<button class="button" data-action="export-sales-pdf">⤓ Export PDF Hari Ini</button><select class="date-pill" id="report-days"><option value="7" ${days === 7 ? "selected" : ""}>7 hari terakhir</option><option value="30" ${days === 30 ? "selected" : ""}>30 hari terakhir</option><option value="90" ${days === 90 ? "selected" : ""}>90 hari terakhir</option></select>`)}
        <div class="stats-grid"><article class="stat-card"><div class="stat-top"><span class="stat-label">Total penjualan</span><span class="stat-icon blue">↗</span></div><div class="stat-value">${money(total)}</div><div class="stat-foot">Dalam ${days} hari terakhir</div></article><article class="stat-card"><div class="stat-top"><span class="stat-label">Total transaksi</span><span class="stat-icon green">▣</span></div><div class="stat-value">${periodOrders.length}</div><div class="stat-foot">Transaksi selesai</div></article><article class="stat-card"><div class="stat-top"><span class="stat-label">Rata-rata transaksi</span><span class="stat-icon orange">◉</span></div><div class="stat-value">${money(periodOrders.length ? total / periodOrders.length : 0)}</div><div class="stat-foot">Nilai rata-rata per transaksi</div></article><article class="stat-card"><div class="stat-top"><span class="stat-label">Produk terjual</span><span class="stat-icon purple">▤</span></div><div class="stat-value">${soldItems.reduce((sum, item) => sum + item.quantity, 0)}</div><div class="stat-foot">Item dalam periode ini</div></article></div>
        <div class="report-grid"><section class="panel"><div class="panel-heading"><div><div class="panel-title">Grafik penjualan</div><div class="panel-subtitle">Penjualan harian selama ${days} hari terakhir</div></div></div><div class="report-bars">${bars}</div><div class="report-days">${period.map((day, index) => `<span>${days > 7 && index % Math.ceil(days / 7) !== 0 && index !== days - 1 ? "" : day.date.toLocaleDateString("id-ID", { day: "numeric", month: "short" })}</span>`).join("")}</div></section><section class="panel"><div class="panel-title">Produk terlaris</div><div class="panel-subtitle">Berdasarkan jumlah item terjual</div><div class="ranking-list">${bestSellers.map((item, index) => `<div class="ranking-item"><span class="ranking-num">0${index + 1}</span><span class="ranking-name">${escapeHtml(item.name)} <span style="color:#9ba4b3">(${item.quantity})</span></span><span class="ranking-line"><i style="width:${Math.max(8, (item.quantity / bestSellers[0].quantity) * 100)}%"></i></span><span class="ranking-total">${money(item.amount)}</span></div>`).join("") || '<div class="empty-state">Belum ada penjualan pada periode ini.</div>'}</div></section></div>
        <section class="panel table-panel"><div class="table-header"><div><div class="panel-title">Riwayat transaksi</div><div class="panel-subtitle">Semua transaksi dalam periode terpilih</div></div></div><div class="table-wrap"><table><thead><tr><th>ID transaksi</th><th>Pelanggan</th><th>Tanggal</th><th>Item</th><th>Total</th></tr></thead><tbody>${transactions || '<tr><td colspan="5"><div class="empty-state">Belum ada transaksi pada periode ini.</div></td></tr>'}</tbody></table></div></section>`;
}

/** Menampilkan dialog bersama dengan judul, isi, dan tindakan opsional. */
function showModal(title, body, actions) {
    modalRoot.innerHTML = `<div class="modal-backdrop" data-action="close-modal"><section class="modal" role="dialog" aria-modal="true" aria-label="${escapeHtml(title)}"><div class="modal-head"><h2>${escapeHtml(title)}</h2><button class="modal-close" data-action="close-modal" aria-label="Tutup">×</button></div>${body}${actions ? `<div class="modal-actions">${actions}</div>` : ""}</section></div>`;
}

/** Membuat formulir tambah atau ubah produk dengan kategori yang tersedia. */
function productModal(product = null) {
    const editing = Boolean(product);
    const options = state.categoryRecords
        .map(
            (category) =>
                `<option value="${category.id}" ${product?.categoryId === category.id ? "selected" : ""}>${escapeHtml(category.name)}</option>`,
        )
        .join("");
    showModal(
        editing ? "Edit produk" : "Tambah produk",
        `<form id="product-form" data-id="${product?.id || ""}"><div class="modal-body"><div class="form-grid"><div class="form-field full"><label for="product-name">Nama produk</label><input id="product-name" name="name" required maxlength="70" value="${escapeHtml(product?.name || "")}" placeholder="Contoh: Kopi susu gula aren"></div><div class="form-field"><label for="product-category">Kategori</label><select id="product-category" name="category" required>${options}</select></div><div class="form-field"><label for="product-emoji">Ikon produk</label><input id="product-emoji" name="emoji" maxlength="8" value="${escapeHtml(product?.emoji || "📦")}" required></div><div class="form-field"><label for="product-price">Harga (Rp)</label><input id="product-price" name="price" type="number" min="1" step="500" required value="${product?.price || ""}" placeholder="18000"></div><div class="form-field"><label for="product-stock">Stok</label><input id="product-stock" name="stock" type="number" min="0" step="1" required value="${product?.stock ?? ""}" placeholder="20"></div></div></div><div class="modal-actions"><button type="button" class="button" data-action="close-modal">Batal</button><button type="submit" class="button button-primary">${editing ? "Simpan perubahan" : "Simpan produk"}</button></div></form>`,
    );
}

/** Menambahkan produk ke keranjang setelah memastikan stok masih mencukupi. */
function addToCart(id, amount = 1) {
    const product = state.products.find((item) => item.id === Number(id));
    if (!product || product.stock < 1)
        return toast("Produk tidak tersedia atau stok sudah habis.", true);
    const item = state.cart.find((line) => line.id === product.id);
    const nextQuantity = (item?.quantity || 0) + amount;
    if (nextQuantity > product.stock)
        return toast(`Stok ${product.name} hanya ${product.stock}.`, true);
    if (item) item.quantity = nextQuantity;
    else
        state.cart.push({
            id: product.id,
            name: product.name,
            price: product.price,
            emoji: product.emoji,
            quantity: amount,
        });
    render();
}

/** Mengubah jumlah item keranjang dan menghapus baris saat jumlah menjadi nol. */
function updateCart(id, amount) {
    const item = state.cart.find((line) => line.id === Number(id));
    if (!item) return;
    if (amount > 0) {
        const product = state.products.find((entry) => entry.id === item.id);
        if (item.quantity + amount > product.stock)
            return toast(`Stok ${item.name} hanya ${product.stock}.`, true);
    }
    item.quantity += amount;
    if (item.quantity < 1)
        state.cart = state.cart.filter((line) => line.id !== item.id);
    render();
}

/** Menampilkan total belanja dan memperbarui nilai kembalian saat pembayaran diketik. */
function paymentModal() {
    const subtotal = state.cart.reduce(
        (sum, item) => sum + item.price * item.quantity,
        0,
    );
    if (!subtotal) return toast("Keranjang masih kosong.", true);
    showModal(
        "Pembayaran",
        `<div class="modal-body"><div class="payment-total"><small>Total yang harus dibayar</small>${money(subtotal)}</div><div class="form-field"><label for="payment-amount">Jumlah pembayaran (Rp)</label><input id="payment-amount" type="number" min="${subtotal}" step="500" value="${subtotal}" required></div><div class="change-box"><span>Kembalian</span><strong id="payment-change">${money(0)}</strong></div></div><div class="modal-actions"><button class="button" data-action="close-modal">Batal</button><button class="button button-primary" data-action="complete-payment">Selesaikan transaksi</button></div>`,
    );
    modalRoot
        .querySelector("#payment-amount")
        .addEventListener("input", (event) => {
            modalRoot.querySelector("#payment-change").textContent = money(
                Math.max(0, Number(event.target.value) - subtotal),
            );
        });
}

/** Memvalidasi pembayaran, mengirim checkout, menyegarkan data, lalu menampilkan struk. */
async function finishPayment() {
    const amountPaid = Number(
        modalRoot.querySelector("#payment-amount")?.value || 0,
    );
    const total = state.cart.reduce(
        (sum, item) => sum + item.price * item.quantity,
        0,
    );
    if (amountPaid < total)
        return toast("Jumlah pembayaran kurang dari total transaksi.", true);
    for (const item of state.cart) {
        const product = state.products.find((entry) => entry.id === item.id);
        if (!product || product.stock < item.quantity)
            return toast(
                `Stok ${item.name} berubah. Periksa kembali keranjang.`,
                true,
            );
    }
    let order;
    try {
        order = await request("transaksi", {
            method: "POST",
            body: JSON.stringify({
                dibayar: amountPaid,
                items: state.cart.map((item) => ({
                    produk_id: item.id,
                    jumlah: item.quantity,
                })),
            }),
        });
    } catch (error) {
        toast(error.message, true);
        return;
    }

    state.cart = [];
    modalRoot.innerHTML = "";
    try {
        await loadData();
    } catch (error) {
        render();
        toast(
            `Transaksi tersimpan, tetapi data gagal diperbarui: ${error.message}`,
            true,
        );
    }
    showReceipt(order);
}

/** Menyusun rincian pembayaran sebagai struk yang dapat dicetak. */
function showReceipt(order) {
    const rows = order.items
        .map(
            (item) =>
                `<div class="receipt-row"><span>${escapeHtml(item.name)} × ${item.quantity}</span><span>${money(item.price * item.quantity)}</span></div>`,
        )
        .join("");
    showModal(
        "Transaksi berhasil",
        `<div class="modal-body"><div class="receipt"><h3>KasFlow</h3><p>${new Date(order.createdAt).toLocaleString("id-ID")}<br>${escapeHtml(order.id)}<br>Kasir: ${escapeHtml(order.cashierName || state.profile?.name || "")}</p>${rows}<div class="receipt-row"><strong>Total</strong><strong>${money(orderTotal(order))}</strong></div><div class="receipt-row"><span>Dibayar</span><span>${money(order.paid)}</span></div><div class="receipt-row"><span>Kembalian</span><span>${money(order.change)}</span></div></div></div>`,
        '<button class="button" data-action="close-modal">Tutup</button><button class="button button-primary" data-action="print-receipt">Cetak struk</button>',
    );
    toast("Transaksi berhasil disimpan.");
}

// Delegasi klik menangani navigasi, keranjang, modal, ekspor, dan tindakan admin.
document.addEventListener("click", async (event) => {
    const nav = event.target.closest("[data-page]");
    if (nav) {
        event.preventDefault();
        const destination = nav.dataset.page;
        if (
            (state.isAdmin && ["dashboard", "cashier"].includes(destination)) ||
            (!state.isAdmin && ["products", "categories", "reports", "category-detail"].includes(destination))
        ) {
            return;
        }
        state.page = destination;
        state.tableSearch = "";
        render();
        document.querySelector("#sidebar").classList.remove("open");
        return;
    }
    const category = event.target.closest("[data-category]");
    if (category) {
        state.category = category.dataset.category;
        render();
        return;
    }
    const action = event.target.closest("[data-action]");
    if (!action) return;
    const id = Number(action.dataset.id);
    switch (action.dataset.action) {
        case "add-cart":
            addToCart(id);
            break;
        case "increase-cart":
            updateCart(id, 1);
            break;
        case "decrease-cart":
            updateCart(id, -1);
            break;
        case "clear-cart":
            state.cart = [];
            render();
            toast("Keranjang dikosongkan.");
            break;
        case "checkout":
            paymentModal();
            break;
        case "complete-payment":
            await finishPayment();
            break;
        case "close-modal":
            if (
                event.target === action ||
                action.classList.contains("modal-close")
            )
                modalRoot.innerHTML = "";
            break;
        case "new-product":
            productModal();
            break;
        case "export-products":
            await exportProductsExcel(action);
            break;
        case "view-category": {
            try {
                state.categoryDetail = await request(`kategori/${id}`);
                state.page = "category-detail";
                render();
            } catch (error) {
                toast(error.message, true);
            }
            break;
        }
        case "export-sales":
            await exportSalesExcel(action);
            break;
        case "export-sales-pdf":
            await exportSalesPdf(action);
            break;
        case "edit-product":
            productModal(state.products.find((product) => product.id === id));
            break;
        case "delete-product": {
            const product = state.products.find((item) => item.id === id);
            if (!product || !window.confirm(`Hapus produk "${product.name}"?`))
                break;
            try {
                await request(`produk/${id}`, { method: "DELETE" });
                state.cart = state.cart.filter((item) => item.id !== id);
                await loadData();
                toast("Produk berhasil dihapus.");
            } catch (error) {
                toast(error.message, true);
            }
            break;
        }
        case "new-category":
            categoryModal();
            break;
        case "edit-category":
            categoryModal(
                state.categoryRecords.find((category) => category.id === id),
            );
            break;
        case "delete-category": {
            const category = state.categoryRecords.find((item) => item.id === id);
            if (!category) break;
            try {
                await request(`kategori/${category.id}`, { method: "DELETE" });
                await loadData();
                toast("Kategori berhasil dihapus.");
            } catch (error) {
                toast(error.message, true);
            }
            break;
        }
        case "open-profile":
            try {
                state.profile = await request("profile");
                profileModal();
            } catch (error) {
                toast(error.message, true);
            }
            break;
        case "print-receipt":
            window.print();
            break;
        case "retry-load":
            content.innerHTML =
                '<div class="empty-state">Memuat ulang data...</div>';
            try {
                await loadData();
            } catch (error) {
                showLoadError(error);
                toast(error.message, true);
            }
            break;
    }
});

// Pertahankan posisi kursor ketika tampilan dirender ulang setelah pencarian.
document.addEventListener("input", (event) => {
    if (event.target.id === "global-search" && !state.isAdmin) {
        state.productSearch = event.target.value.trim();
        state.category = "Semua";
        state.page = "cashier";
        render();
    }
    if (event.target.id === "product-search") {
        const cursor = event.target.selectionStart;
        state.productSearch = event.target.value;
        render();
        const input = document.querySelector("#product-search");
        input.focus();
        input.setSelectionRange(cursor, cursor);
    }
    if (event.target.id === "table-search") {
        const cursor = event.target.selectionStart;
        state.tableSearch = event.target.value;
        render();
        const input = document.querySelector("#table-search");
        input.focus();
        input.setSelectionRange(cursor, cursor);
    }
});

// Perbarui data yang ditampilkan ketika pilihan rentang laporan atau kategori berubah.
document.addEventListener("change", (event) => {
    if (event.target.id === "report-days") {
        state.reportDays = Number(event.target.value);
        render();
    }
    if (event.target.id === "table-category") {
        state.tableCategory = event.target.value;
        render();
    }
});

async function downloadFile(
    url,
    button,
    fallbackFilename,
    successMessage,
    errorMessage,
    contentType,
) {
    // Unduh berkas dengan nama dari server, lalu pulihkan tombol apa pun hasilnya.
    button.disabled = true;
    try {
        const response = await fetch(url, {
            headers: {
                Accept: `${contentType}, application/json`,
                "X-Requested-With": "XMLHttpRequest",
            },
        });
        if (!response.ok) {
            const payload = await response.json().catch(() => null);
            const validationMessage = Object.values(
                payload?.errors || {},
            ).flat()[0];
            throw new Error(
                validationMessage || payload?.message || errorMessage,
            );
        }
        const blob = await response.blob();
        const disposition = response.headers.get("Content-Disposition") || "";
        const match = disposition.match(/filename="?([^"]+)"?/i);
        const filename = match?.[1] || fallbackFilename;

        const downloadUrl = URL.createObjectURL(blob);
        const link = document.createElement("a");
        link.href = downloadUrl;
        link.download = filename;
        document.body.append(link);
        link.click();
        link.remove();
        URL.revokeObjectURL(downloadUrl);
        toast(successMessage);
    } catch (error) {
        toast(error.message, true);
    } finally {
        button.disabled = false;
    }
}

async function exportProductsExcel(button) {
    const params = new URLSearchParams();
    if (state.tableCategory !== "Semua") {
        params.set("kategori", state.tableCategory);
    }
    if (state.tableSearch) {
        params.set("search", state.tableSearch);
    }
    await downloadFile(
        `/api/produk/export${params.size ? `?${params.toString()}` : ""}`,
        button,
        "stok-produk.xlsx",
        "Data stok berhasil diekspor ke Excel.",
        "Gagal mengekspor data stok ke Excel.",
        "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet",
    );
}

async function exportSalesExcel(button) {
    // Kirim tanggal dan zona waktu lokal agar laporan harian sesuai waktu kasir.
    const params = new URLSearchParams({
        tanggal: dateKey(new Date()),
    });
    const timeZone = Intl.DateTimeFormat().resolvedOptions().timeZone;
    if (timeZone) {
        params.set("tz", timeZone);
    }

    await downloadFile(
        `/api/transaksi/export?${params.toString()}`,
        button,
        `penjualan-harian-${dateKey(new Date())}.xlsx`,
        "Penjualan hari ini berhasil diekspor ke Excel.",
        "Gagal mengekspor penjualan hari ini ke Excel.",
        "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet",
    );
}

async function exportSalesPdf(button) {
    // Gunakan parameter tanggal/zona waktu yang sama untuk laporan versi PDF.
    const params = new URLSearchParams({
        tanggal: dateKey(new Date()),
    });
    const timeZone = Intl.DateTimeFormat().resolvedOptions().timeZone;
    if (timeZone) {
        params.set("tz", timeZone);
    }

    await downloadFile(
        `/api/transaksi/export/pdf?${params.toString()}`,
        button,
        `penjualan-harian-${dateKey(new Date())}.pdf`,
        "Penjualan hari ini berhasil diekspor ke PDF.",
        "Gagal mengekspor penjualan hari ini ke PDF.",
        "application/pdf",
    );
}

// Validasi formulir dan kirim perubahan produk, profil, atau kategori ke API.
document.addEventListener("submit", async (event) => {
    if (event.target.id === "product-form") {
        event.preventDefault();
        const formData = new FormData(event.target);
        const product = {
            kategori_id: Number(formData.get("category")),
            nama: String(formData.get("name")).trim(),
            emoji: String(formData.get("emoji")).trim(),
            harga: Number(formData.get("price")),
            stok: Number(formData.get("stock")),
        };
        if (
            !product.nama ||
            !Number.isInteger(product.kategori_id) ||
            !Number.isSafeInteger(product.harga) ||
            product.harga < 1 ||
            !Number.isInteger(product.stok) ||
            product.stok < 0 ||
            !product.emoji
        )
            return toast(
                "Periksa kembali nama, harga, kategori, dan stok produk.",
                true,
            );
        const id = event.target.dataset.id;
        try {
            await request(id ? `produk/${id}` : "produk", {
                method: id ? "PUT" : "POST",
                body: JSON.stringify(product),
            });
            modalRoot.innerHTML = "";
            await loadData();
            toast(
                id
                    ? "Produk berhasil diperbarui."
                    : "Produk berhasil ditambahkan.",
            );
        } catch (error) {
            toast(error.message, true);
        }
    }
    if (event.target.id === "profile-form") {
        event.preventDefault();
        const formData = new FormData(event.target);
        try {
            state.profile = await request("profile", {
                method: "PUT",
                body: JSON.stringify({
                    name: String(formData.get("name")).trim(),
                    email: String(formData.get("email")).trim(),
                    phone: String(formData.get("phone")).trim(),
                    address: String(formData.get("address")).trim(),
                }),
            });
            // Buka/tutup navigasi seluler dan arahkan pencarian global ke halaman yang sesuai peran.
            document
                .querySelectorAll("[data-profile-name]")
                .forEach((element) => (element.textContent = state.profile.name));
            document
                .querySelectorAll("[data-profile-avatar]")
                .forEach(
                    (element) =>
                        (element.textContent = state.profile.name
                            .trim()
                            .charAt(0)
                            .toUpperCase()),
                );
            modalRoot.innerHTML = "";
            toast("Profil berhasil diperbarui.");
        } catch (error) {
            toast(error.message, true);
        }
    }
    if (event.target.id === "category-form") {
        event.preventDefault();
        const name = String(new FormData(event.target).get("name")).trim();
        if (!name) return toast("Nama kategori wajib diisi.", true);
        if (
            state.categoryRecords.some(
                (category) =>
                    category.id !== Number(event.target.dataset.id) &&
                    category.name.toLowerCase() === name.toLowerCase(),
            )
        )
            return toast("Kategori tersebut sudah ada.", true);
        const id = event.target.dataset.id;
        try {
            await request(id ? `kategori/${id}` : "kategori", {
                method: id ? "PUT" : "POST",
                body: JSON.stringify({ nama: name }),
            });
            modalRoot.innerHTML = "";
            await loadData();
            toast(
                id
                    ? "Kategori berhasil diperbarui."
                    : "Kategori berhasil ditambahkan.",
            );
        } catch (error) {
            toast(error.message, true);
        }
    }
});

document
    .querySelector("#mobile-menu")
    .addEventListener("click", () =>
        document.querySelector("#sidebar").classList.toggle("open"),
    );
document
    .querySelector("#global-search")
    .addEventListener("keydown", (event) => {
        if (event.key === "Enter") {
            event.preventDefault();
            if (!state.isAdmin) return;

            state.page = "products";
            state.tableCategory = "Semua";
            state.tableSearch = event.target.value;
            event.target.value = "";
            render();
        }
    });

function categoryModal(category = null) {
    // Formulir yang sama menangani pembuatan kategori dan pengubahan kategori lama.
    const editing = Boolean(category);
    showModal(
        editing ? "Edit kategori" : "Tambah kategori",
        `<form id="category-form" data-id="${category?.id || ""}"><div class="modal-body"><div class="form-field"><label for="category-name">Nama kategori</label><input id="category-name" name="name" required maxlength="40" value="${escapeHtml(category?.name || "")}" placeholder="Contoh: Minuman"></div></div><div class="modal-actions"><button type="button" class="button" data-action="close-modal">Batal</button><button type="submit" class="button button-primary">${editing ? "Simpan perubahan" : "Simpan kategori"}</button></div></form>`,
    );
}

function profileModal() {
    // Profil baru dapat dibuka setelah data akun berhasil diambil dari API.
    if (!state.profile) return;
    showModal(
        "Profil akun",
        `<form id="profile-form"><div class="modal-body"><div class="form-grid"><div class="form-field full"><label for="profile-name">Nama</label><input id="profile-name" name="name" value="${escapeHtml(state.profile.name)}" required maxlength="255" autocomplete="name"></div><div class="form-field full"><label for="profile-email">Email</label><input id="profile-email" name="email" type="email" value="${escapeHtml(state.profile.email)}" required maxlength="255" autocomplete="email"></div><div class="form-field full"><label for="profile-phone">Nomor telepon</label><input id="profile-phone" name="phone" type="tel" value="${escapeHtml(state.profile.phone || "")}" maxlength="30" autocomplete="tel"></div><div class="form-field full"><label for="profile-address">Alamat</label><textarea id="profile-address" name="address" maxlength="1000" autocomplete="street-address">${escapeHtml(state.profile.address || "")}</textarea></div></div></div><div class="modal-actions"><button type="button" class="button" data-action="close-modal">Tutup</button><button type="submit" class="button button-primary">Simpan profil</button></div></form>`,
        '<form method="POST" action="/logout" style="margin-left:auto"><input type="hidden" name="_token" value="' +
            escapeHtml(
                document
                    .querySelector('meta[name="csrf-token"]')
                    .getAttribute("content"),
            ) +
            '"><button class="button button-danger" type="submit">Keluar</button></form>',
    );
}

// Pintasan keyboard menutup dialog, membuka kasir, atau memfokuskan pencarian.
document.addEventListener("keydown", (event) => {
    if (event.key === "Escape") modalRoot.innerHTML = "";
    if (event.key === "F2") {
        if (state.isAdmin) return;
        event.preventDefault();
        state.page = "cashier";
        render();
    }
    if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === "k") {
        event.preventDefault();
        document.querySelector("#global-search").focus();
    }
});

content.innerHTML = '<div class="empty-state">Memuat data kasir...</div>';
// Tampilkan data awal; kegagalan API diberi pesan agar pengguna dapat memeriksa koneksi.
loadData()
    .then(() => {
        const message = document.querySelector("#flash-message").dataset.message;
        if (message) toast(message);
    })
    .catch((error) => {
        showLoadError(error);
        toast(error.message, true);
    });
