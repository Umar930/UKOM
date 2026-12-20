/**
 * Pengaturan regional global WarungGo.
 *
 * Bahasa, mata uang, dan zona waktu disimpan di localStorage dan diterapkan
 * ke seluruh halaman panel, termasuk konten yang dimuat dinamis (notifikasi,
 * modal transaksi, dsb).
 */

const MONEY_SKIP_TAGS = new Set(['SCRIPT', 'STYLE', 'TEXTAREA', 'INPUT', 'SELECT', 'OPTION', 'CODE', 'PRE']);
const TEXT_SKIP_TAGS = new Set(['SCRIPT', 'STYLE', 'TEXTAREA', 'INPUT', 'CODE', 'PRE']);

const EN = new Map(Object.entries({
    // Navigasi
    'Menu Utama': 'Main Menu',
    'Dashboard': 'Dashboard',
    'Produk & Stok': 'Products & Stock',
    'Transaksi': 'Transactions',
    'Laporan Keuangan': 'Financial Reports',
    'Pengeluaran': 'Expenses',
    'User Management': 'User Management',
    'Profil': 'Profile',
    'Notifikasi': 'Notifications',
    'Pengaturan': 'Settings',
    'Keluar': 'Logout',
    'Cari': 'Search',

    // Umum
    'Simpan': 'Save',
    'Batal': 'Cancel',
    'Hapus': 'Delete',
    'Edit': 'Edit',
    'Tambah': 'Add',
    'Filter': 'Filter',
    'Reset': 'Reset',
    'Total': 'Total',
    'Tanggal': 'Date',
    'Aksi': 'Action',
    'Nama': 'Name',
    'Email': 'Email',
    'Role': 'Role',
    'Status': 'Status',
    'Aktif': 'Active',
    'Tidak Aktif': 'Inactive',
    'Semua': 'All',
    'Semua Data': 'All Data',
    'Pilih': 'Select',
    'Kembali': 'Back',
    'Lanjut': 'Next',
    'Ya': 'Yes',
    'Tidak': 'No',
    'Baru': 'New',
    'Detail': 'Details',
    'Riwayat': 'History',
    'Halaman': 'Page',
    'Dari': 'From',
    'Sampai': 'To',
    'Stok': 'Stock',
    'Harga': 'Price',
    'Harga Modal': 'Cost Price',
    'Kategori': 'Category',
    'Satuan': 'Unit',
    'Jumlah': 'Quantity',
    'Catatan': 'Notes',
    'Keterangan': 'Description',
    'Metode': 'Method',
    'Metode Pembayaran': 'Payment Method',
    'Pelanggan': 'Customer',
    'Produk': 'Product',
    'Pengaturan Toko': 'Store Settings',
    'Keamanan': 'Security',
    'Tampilan': 'Appearance',
    'Bahasa & Regional': 'Language & Regional',
    'Bahasa Aplikasi': 'App Language',
    'Format Mata Uang': 'Currency Format',
    'Zona Waktu': 'Time Zone',
    'Preview Format': 'Format Preview',
    'Bahasa Aktif': 'Active Language',
    'Contoh Mata Uang': 'Currency Example',
    'Contoh Tanggal': 'Date Example',
    'Mode Gelap': 'Dark Mode',
    'Warna Tema': 'Theme Color',
    'Notifikasi Toko': 'Store Notifications',
    'Notifikasi Sistem': 'System Notifications',
    'Pesanan Baru': 'New Order',
    'Peringatan Produk': 'Product Alerts',
    'Status Pembayaran': 'Payment Status',
    'Perubahan Data User': 'User Data Changes',
    'History Notifikasi': 'Notification History',
    'Tandai Semua Dibaca': 'Mark All as Read',
    'Semua Tipe': 'All Types',
    'Semua Status': 'All Statuses',
    'Semua Aksi': 'All Actions',
    'Tipe': 'Type',
    'Dari Tanggal & Jam': 'From Date & Time',
    'Sampai Tanggal & Jam': 'Until Date & Time',
    'Belum ada notifikasi': 'No notifications yet',
    'Belum ada data': 'No data yet',
    'Tidak ada data': 'No data',
    'Peringatan Stok & Habis': 'Stock & Out of Stock Alerts',
    'Status Pesanan': 'Order Status',
    'Lunas': 'Paid',
    'Belum Lunas': 'Unpaid',
    'Menipis': 'Low Stock',
    'Habis': 'Out of Stock',
    'Berhasil': 'Success',
    'Gagal': 'Failed',
    'Dibatalkan': 'Cancelled',
    'Ditambahkan': 'Added',
    'Dihapus': 'Deleted',
    'Tunai': 'Cash',
    'Piutang': 'Receivable',
    'Pendapatan': 'Revenue',
    'Laba Kotor': 'Gross Profit',
    'Laba Bersih': 'Net Profit',
    'Total Penjualan': 'Total Sales',
    'Total Transaksi': 'Total Transactions',
    'Total Pengeluaran': 'Total Expenses',
    'Export PDF': 'Export PDF',
    'Export Excel': 'Export Excel',
    'Tambah Produk': 'Add Product',
    'Tambah Transaksi': 'Add Transaction',
    'Tambah Pengeluaran': 'Add Expense',
    'Tambah Metode': 'Add Method',
    'Cari produk': 'Search product',
    'Cari transaksi': 'Search transaction',
    'Cari pengeluaran': 'Search expense',
    'Cari user': 'Search user',
    'Semua Kategori': 'All Categories',
    'Semua Metode': 'All Methods',
    'Stok Menipis': 'Low Stock',
    'Stok Habis': 'Out of Stock',
    'Riwayat Transaksi': 'Transaction History',
    'Riwayat Pengeluaran': 'Expense History',
    'Daftar Produk': 'Product List',
    'Daftar Transaksi': 'Transaction List',
    'Daftar Pengeluaran': 'Expense List',
    'Manajemen User': 'User Management',
    'Informasi Toko': 'Store Information',
    'Informasi Akun': 'Account Information',
    'Ubah Password': 'Change Password',
    'Password Saat Ini': 'Current Password',
    'Password Baru': 'New Password',
    'Konfirmasi Password': 'Confirm Password'
}));

const originalTexts = new Map();
let observer = null;
let passScheduled = false;

const LANGUAGES = new Set(['id', 'en']);
const CURRENCIES = new Set(['IDR', 'USD']);
const DEFAULT_TIMEZONE = 'Asia/Jakarta';

// Nilai tersimpan divalidasi: preferensi yang rusak/tidak dikenal tidak boleh
// membuat halaman gagal render (mis. timezone tak valid -> RangeError).
function getLanguage() {
    const value = localStorage.getItem('language');
    return LANGUAGES.has(value) ? value : 'id';
}

function getCurrency() {
    const value = localStorage.getItem('currency');
    return CURRENCIES.has(value) ? value : 'IDR';
}

function getTimezone() {
    const value = localStorage.getItem('timezone');
    if (!value) return DEFAULT_TIMEZONE;

    try {
        new Intl.DateTimeFormat('id-ID', { timeZone: value });
        return value;
    } catch {
        return DEFAULT_TIMEZONE;
    }
}

function getLocale() {
    return getLanguage() === 'en' ? 'en-US' : 'id-ID';
}

function formatMoney(amount) {
    if (window.WarungGo?.formatCurrency) {
        return window.WarungGo.formatCurrency(amount);
    }

    const value = Number(amount) || 0;
    if (getCurrency() === 'USD') {
        return new Intl.NumberFormat('en-US', {
            style: 'currency',
            currency: 'USD',
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }).format(value / 16000);
    }

    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
        maximumFractionDigits: 0
    }).format(value);
}

function parseRupiah(text) {
    const cleaned = String(text).replace(/[^\d.,]/g, '');
    if (!cleaned) return null;

    // Format Indonesia: titik ribuan, koma desimal.
    const normalized = cleaned.replace(/\./g, '').replace(',', '.');
    const value = Number.parseFloat(normalized);
    return Number.isFinite(value) ? value : null;
}

function isSkipped(node, skipTags) {
    let el = node.parentElement;

    while (el) {
        if (skipTags.has(el.tagName)) return true;
        if (el.hasAttribute('data-no-regional') || el.hasAttribute('data-idr')) return true;
        el = el.parentElement;
    }

    return false;
}

function wrapMoneyNode(node) {
    if (!node?.nodeValue || !/Rp\s*\d/.test(node.nodeValue)) return;
    if (isSkipped(node, MONEY_SKIP_TAGS)) return;

    const text = node.nodeValue;
    const regex = /Rp\s*([0-9][0-9.,]*)/g;
    const fragment = document.createDocumentFragment();
    let lastIndex = 0;
    let found = false;
    let match;

    while ((match = regex.exec(text)) !== null) {
        const amount = parseRupiah(match[1]);
        if (amount === null) continue;

        found = true;
        fragment.append(document.createTextNode(text.slice(lastIndex, match.index)));

        const span = document.createElement('span');
        span.dataset.idr = String(amount);
        span.textContent = match[0];
        fragment.append(span);

        lastIndex = match.index + match[0].length;
    }

    if (!found) return;

    fragment.append(document.createTextNode(text.slice(lastIndex)));
    node.parentNode?.replaceChild(fragment, node);
}

function scanMoney(root = document.body) {
    if (!root) return;

    if (root.nodeType === Node.TEXT_NODE) {
        wrapMoneyNode(root);
        return;
    }

    const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT);
    const nodes = [];
    let current;

    while ((current = walker.nextNode())) {
        nodes.push(current);
    }

    nodes.forEach(wrapMoneyNode);
}

function applyMoney() {
    document.querySelectorAll('[data-idr]').forEach(el => {
        const amount = Number.parseFloat(el.dataset.idr || '0');
        const formatted = formatMoney(amount);
        if (el.textContent !== formatted) {
            el.textContent = formatted;
        }
    });
}

function translateTextNode(node) {
    if (!node?.nodeValue) return;
    if (isSkipped(node, TEXT_SKIP_TAGS)) return;

    const raw = node.nodeValue;
    const key = raw.trim();
    if (!key) return;

    const translated = EN.get(key);

    // Tidak ada padanan, atau padanan sama persis dengan kunci (mis. "Dashboard").
    // WAJIB berhenti di sini: menulis nilai yang sama tetap memicu mutasi
    // characterData, dan MutationObserver akan memanggil fungsi ini lagi tanpa
    // henti -> main thread beku dan halaman tampak blank.
    if (!translated || translated === key) return;

    const leading = raw.match(/^\s*/)?.[0] ?? '';
    const trailing = raw.match(/\s*$/)?.[0] ?? '';
    const next = leading + translated + trailing;

    if (next === raw) return;

    if (!originalTexts.has(node)) {
        originalTexts.set(node, raw);
    }

    node.nodeValue = next;
}

function translateAttributes(root) {
    const selector = 'input[placeholder], textarea[placeholder], [title], [aria-label]';
    const elements = root.matches?.(selector) ? [root] : root.querySelectorAll?.(selector) ?? [];

    elements.forEach(el => {
        ['placeholder', 'title', 'aria-label'].forEach(attr => {
            const value = el.getAttribute(attr);
            if (!value) return;
            const key = value.trim();
            if (!EN.has(key)) return;
            const datasetKey = attr === 'placeholder'
                ? 'i18nPlaceholder'
                : attr === 'title'
                    ? 'i18nTitle'
                    : 'i18nAriaLabel';

            if (!el.dataset[datasetKey]) {
                el.dataset[datasetKey] = value;
            }
            el.setAttribute(attr, EN.get(key));
        });
    });
}

function scanTranslations(root = document.body) {
    if (!root || getLanguage() !== 'en') return;

    if (root.nodeType === Node.TEXT_NODE) {
        translateTextNode(root);
        return;
    }

    const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT);
    const nodes = [];
    let current;

    while ((current = walker.nextNode())) {
        nodes.push(current);
    }

    nodes.forEach(translateTextNode);

    if (root.nodeType === Node.ELEMENT_NODE) {
        translateAttributes(root);
    }
}

function restoreTranslations() {
    originalTexts.forEach((original, node) => {
        if (node.isConnected) {
            node.nodeValue = original;
        }
    });
    originalTexts.clear();

    document.querySelectorAll('[data-i18n-placeholder]').forEach(el => {
        el.setAttribute('placeholder', el.dataset.i18nPlaceholder);
    });
    document.querySelectorAll('[data-i18n-title]').forEach(el => {
        el.setAttribute('title', el.dataset.i18nTitle);
    });
    document.querySelectorAll('[data-i18n-aria-label]').forEach(el => {
        el.setAttribute('aria-label', el.dataset.i18nAriaLabel);
    });
}

function applyLanguage() {
    document.documentElement.lang = getLanguage();
    restoreTranslations();
    scanTranslations(document.body);
}

function applyDates() {
    const locale = getLocale();
    const timeZone = getTimezone();

    document.querySelectorAll('[data-regional-date]').forEach(el => {
        const date = new Date(el.dataset.regionalDate);
        if (Number.isNaN(date.getTime())) return;

        const mode = el.dataset.regionalDateFormat || 'date';
        const options = mode === 'datetime'
            ? { year: 'numeric', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' }
            : mode === 'time'
                ? { hour: '2-digit', minute: '2-digit' }
                : { year: 'numeric', month: 'short', day: 'numeric' };

        try {
            const formatted = new Intl.DateTimeFormat(locale, { timeZone, ...options }).format(date);
            if (el.textContent !== formatted) {
                el.textContent = formatted;
            }
        } catch {
            // Format/zona waktu bermasalah: biarkan teks asli agar halaman tetap hidup.
        }
    });
}

/**
 * Kumpulkan kerja observer ke satu pass per frame.
 * Tanpa ini, satu batch mutasi besar (mis. polling notifikasi) memicu
 * applyMoney + applyDates berulang-ulang untuk setiap record.
 */
function schedulePass() {
    if (passScheduled) return;
    passScheduled = true;

    const run = () => {
        passScheduled = false;
        applyMoney();
        applyDates();
    };

    if (typeof requestAnimationFrame === 'function') {
        requestAnimationFrame(run);
    } else {
        setTimeout(run, 16);
    }
}

function applyAll() {
    applyLanguage();
    scanMoney(document.body);
    applyMoney();
    applyDates();
}

function startObserver() {
    if (observer || !document.body) return;

    observer = new MutationObserver(mutations => {
        for (const mutation of mutations) {
            if (mutation.type === 'characterData') {
                const target = mutation.target;
                if (target.parentElement?.closest('[data-idr]')) continue;
                wrapMoneyNode(target);
                if (getLanguage() === 'en') translateTextNode(target);
                continue;
            }

            mutation.addedNodes.forEach(node => {
                if (node.nodeType === Node.TEXT_NODE) {
                    wrapMoneyNode(node);
                    if (getLanguage() === 'en') translateTextNode(node);
                    return;
                }

                if (node.nodeType === Node.ELEMENT_NODE) {
                    scanMoney(node);
                    if (getLanguage() === 'en') {
                        scanTranslations(node);
                    }
                }
            });

            if (mutation.type === 'attributes' && mutation.target.nodeType === Node.ELEMENT_NODE) {
                if (getLanguage() === 'en') translateAttributes(mutation.target);
            }
        }

        schedulePass();
    });

    observer.observe(document.body, {
        childList: true,
        subtree: true,
        characterData: true
    });
}

function init() {
    document.documentElement.lang = getLanguage();
    applyAll();
    startObserver();

    window.addEventListener('language-changed', () => {
        applyLanguage();
        applyDates();
    });
    window.addEventListener('currency-changed', applyMoney);
    window.addEventListener('timezone-changed', applyDates);

    window.addEventListener('storage', event => {
        if (['language', 'currency', 'timezone'].includes(event.key)) {
            applyAll();
        }
    });
}

window.WarungGoRegional = { applyAll };

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}
