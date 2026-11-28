import './bootstrap';

// Dark mode initialization & toggle handler
function applyTheme() {
    const saved = localStorage.getItem('adzra-theme');
    const systemDark = window.matchMedia('(prefers-color-scheme: dark)').matches;

    if (saved === 'dark') {
        document.documentElement.setAttribute('data-theme', 'dark');
        document.documentElement.removeAttribute('data-system-dark');
    } else if (saved === 'light') {
        document.documentElement.setAttribute('data-theme', 'light');
        document.documentElement.removeAttribute('data-system-dark');
    } else {
        document.documentElement.removeAttribute('data-theme');
        if (systemDark) {
            document.documentElement.setAttribute('data-system-dark', 'true');
        } else {
            document.documentElement.removeAttribute('data-system-dark');
        }
    }
}

// Initial check
applyTheme();

window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
    if (!localStorage.getItem('adzra-theme')) {
        applyTheme();
    }
});

window.setAdzraTheme = function(mode) {
    if (mode === 'system') {
        localStorage.removeItem('adzra-theme');
    } else {
        localStorage.setItem('adzra-theme', mode);
    }
    applyTheme();
};

// Anti-Spam Debounce Tracking per Form
const pendingRequests = new WeakSet();

// AJAX Add to Cart with Anti-Spam Guard & Flying Badge Animation
window.submitAddToCart = async function(formElement) {
    if (pendingRequests.has(formElement)) {
        return;
    }
    pendingRequests.add(formElement);

    const formData = new FormData(formElement);
    const submitBtn = formElement.querySelector('button[type="submit"]');
    const originalText = submitBtn ? submitBtn.innerHTML : '';

    if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.classList.add('opacity-60', 'cursor-not-allowed');
    }

    try {
        const response = await fetch(formElement.action, {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
            }
        });

        if (response.status === 401) {
            // Pengguna belum login -> Arahkan ke halaman login
            showToast('Silakan masuk terlebih dahulu untuk menyewa atau membeli perlengkapan.', 'error');
            setTimeout(() => {
                window.location.href = '/login';
            }, 800);
            return;
        }

        const data = await response.json();

        if (response.ok && data.success) {
            const badge = document.getElementById('navbar-cart-badge');
            if (badge) {
                badge.textContent = data.totalCart;
                badge.classList.remove('hidden');
                badge.classList.add('animate-ping');
                setTimeout(() => badge.classList.remove('animate-ping'), 600);
            }

            const cartBtn = document.getElementById('navbar-cart-btn');
            if (cartBtn) {
                cartBtn.classList.add('scale-125', 'bg-[#3E8A5E]', 'text-white');
                setTimeout(() => {
                    cartBtn.classList.remove('scale-125', 'bg-[#3E8A5E]', 'text-white');
                }, 400);
            }

            showToast(data.message, 'success');
        } else {
            showToast(data.message || 'Gagal menambahkan ke keranjang', 'error');
        }
    } catch (err) {
        showToast('Koneksi sibuk, coba beberapa saat lagi.', 'error');
    } finally {
        setTimeout(() => {
            pendingRequests.delete(formElement);
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.classList.remove('opacity-60', 'cursor-not-allowed');
                submitBtn.innerHTML = originalText;
            }
        }, 400);
    }
};

// Anti-Spam Toast Notification Queue
let lastToastMessage = '';
let lastToastTime = 0;

function showToast(message, type = 'success') {
    const now = Date.now();
    if (message === lastToastMessage && now - lastToastTime < 2000) {
        return;
    }
    lastToastMessage = message;
    lastToastTime = now;

    let container = document.getElementById('toast-container');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toast-container';
        container.className = 'fixed top-8 sm:top-10 right-4 sm:right-8 z-50 flex flex-col gap-3 max-w-sm sm:max-w-md w-full pointer-events-none';
        document.body.appendChild(container);
    }

    const existingToasts = container.querySelectorAll('.toast-card');
    if (existingToasts.length >= 3) {
        existingToasts[0].remove();
    }

    const toast = document.createElement('div');
    toast.className = `toast-card pointer-events-auto bg-white dark:bg-[#12261A] p-4 rounded-2xl border-2 shadow-2xl flex items-start gap-3.5 text-xs sm:text-sm font-bold text-gray-900 dark:text-gray-100 transition-all duration-300 transform -translate-y-4 opacity-0 ${
        type === 'success' ? 'border-emerald-500' : 'border-red-500'
    }`;

    const icon = type === 'success'
        ? `<div class="p-2 rounded-xl bg-emerald-100 dark:bg-emerald-950 text-emerald-600 dark:text-emerald-300 shrink-0 mt-0.5">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
           </div>`
        : `<div class="p-2 rounded-xl bg-red-100 dark:bg-red-950 text-red-600 dark:text-red-300 shrink-0 mt-0.5">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
           </div>`;

    const title = type === 'success' ? 'Pemberitahuan Sukses' : 'Peringatan';

    // Template hanya berisi markup tetap. Pesan bisa memuat nama barang yang diisi
    // admin, jadi selalu lewat textContent, tidak pernah innerHTML (OWASP A03, XSS).
    toast.innerHTML = `
        ${icon}
        <div class="flex-1 space-y-0.5">
            <h5 class="text-xs uppercase tracking-wider font-extrabold ${type === 'success' ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400'}">${title}</h5>
            <p class="font-semibold text-xs leading-relaxed text-[var(--text)]" data-toast-message></p>
            <div class="pt-1">
                <a href="/cart" class="text-[11px] font-bold underline text-[var(--primary)] hover:opacity-80">Buka Keranjang &rarr;</a>
            </div>
        </div>
        <button type="button" aria-label="Tutup" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 p-1" data-toast-close>
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
        </button>
    `;
    toast.querySelector('[data-toast-message]').textContent = String(message ?? '');
    // Bukan onclick inline, supaya lolos CSP tanpa 'unsafe-inline' nanti (S7).
    toast.querySelector('[data-toast-close]').addEventListener('click', () => toast.remove());
    toast.setAttribute('role', type === 'success' ? 'status' : 'alert');

    container.appendChild(toast);

    requestAnimationFrame(() => {
        toast.classList.remove('-translate-y-4', 'opacity-0');
        toast.classList.add('translate-y-0', 'opacity-100');
    });

    setTimeout(() => {
        toast.classList.remove('opacity-100');
        toast.classList.add('opacity-0', '-translate-y-4');
        setTimeout(() => toast.remove(), 300);
    }, 4500);
}

// Expose showToast globally
window.showToast = showToast;

window.acceptCookies = function() {
    localStorage.setItem('adzra_cookie_consent', 'accepted');
    document.cookie = "adzra_cookie_consent=accepted; path=/; max-age=" + (60 * 60 * 24 * 365) + "; SameSite=Lax";
    const banner = document.getElementById('cookie-consent-banner');
    if (banner) banner.remove();
};

window.declineCookies = function() {
    localStorage.setItem('adzra_cookie_consent', 'declined');
    document.cookie = "adzra_cookie_consent=declined; path=/; max-age=" + (60 * 60 * 24 * 30) + "; SameSite=Lax";
    const banner = document.getElementById('cookie-consent-banner');
    if (banner) banner.remove();
};

// Scroll Reveal Effect (IntersectionObserver)
document.addEventListener('DOMContentLoaded', () => {
    const revealElements = document.querySelectorAll('.reveal-on-scroll');
    if (!revealElements.length) return;

    const observer = new IntersectionObserver((entries, obs) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-revealed');
                obs.unobserve(entry.target);
            }
        });
    }, {
        threshold: 0.12,
        rootMargin: '0px 0px -40px 0px'
    });

    revealElements.forEach(el => observer.observe(el));
});

// Layar muat untuk semua halaman (markup: resources/views/partials/loading_skeleton.blade.php)
const LOADER_FAILSAFE_MS = 8000;
let loaderFailsafe = null;

function getLoader() {
    return document.getElementById('page-loading-skeleton');
}

function showPageLoader() {
    const loader = getLoader();
    if (!loader) return;

    loader.classList.remove('is-booting', 'opacity-0', 'pointer-events-none');
    loader.classList.add('opacity-100');

    // Unduhan file atau navigasi yang dibatalkan tidak memicu halaman baru: jangan sampai macet.
    clearTimeout(loaderFailsafe);
    loaderFailsafe = setTimeout(hidePageLoader, LOADER_FAILSAFE_MS);
}

function hidePageLoader() {
    const loader = getLoader();
    if (!loader) return;

    clearTimeout(loaderFailsafe);

    // Mulai memudar dari opacity yang sedang tampil (animasi boot bisa masih berjalan).
    loader.style.opacity = getComputedStyle(loader).opacity;
    loader.classList.remove('is-booting', 'opacity-100');
    loader.classList.add('opacity-0', 'pointer-events-none');
    void loader.offsetWidth;
    loader.style.opacity = '';
}

window.showPageLoader = showPageLoader;
window.hidePageLoader = hidePageLoader;

function isPlainLeftClick(e) {
    return e.button === 0 && !e.metaKey && !e.ctrlKey && !e.shiftKey && !e.altKey;
}

// Pindah halaman lewat link internal
document.addEventListener('click', (e) => {
    if (e.defaultPrevented || !isPlainLeftClick(e)) return;

    const anchor = e.target.closest('a[href]');
    if (!anchor || anchor.hasAttribute('download') || anchor.dataset.noLoader !== undefined) return;
    if (anchor.target && anchor.target !== '_self') return;

    const href = anchor.getAttribute('href');
    if (!href || href.startsWith('#') || href.startsWith('javascript:')) return;

    let url;
    try {
        url = new URL(anchor.href, window.location.href);
    } catch (err) {
        return;
    }
    if (url.origin !== window.location.origin) return;
    // Link ke bagian lain di halaman yang sama
    if (url.pathname === window.location.pathname && url.search === window.location.search) return;

    showPageLoader();
});

// Kirim form biasa (bukan form Livewire/Alpine yang mencegah submit bawaan)
document.addEventListener('submit', (e) => {
    const form = e.target;
    if (e.defaultPrevented || !(form instanceof HTMLFormElement)) return;
    if (form.method === 'dialog' || (form.target && form.target !== '_self') || form.dataset.noLoader !== undefined) return;

    showPageLoader();
});

// Halaman siap: tunggu gambar (event load), tapi paling lama 4 detik setelah HTML siap.
let pageReady = false;
function markPageReady() {
    if (pageReady) return;
    pageReady = true;
    hidePageLoader();
}

window.addEventListener('load', markPageReady);
document.addEventListener('DOMContentLoaded', () => setTimeout(markPageReady, 4000));

// Kembali lewat tombol Back (halaman dipulihkan dari BFCache): sembunyikan lagi.
window.addEventListener('pageshow', (e) => {
    if (e.persisted) hidePageLoader();
});
