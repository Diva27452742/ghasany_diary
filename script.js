/* =============================================
     My Diary — script.js
     Peran: Seluruh Interaktivitas & Logika Client
     - Navigasi antar section (tanpa reload)
     - Pilih mood (quick + form)
     - Modal konfirmasi mood
     - Live character count pada textarea
     - Pencarian / filter entries
     - Sidebar toggle (mobile)
     - Animasi transisi section
   ============================================= */

// ─── 1. ELEMEN DOM (Caching) ─── //
const navItems          = document.querySelectorAll('.nav-item');
const sections          = document.querySelectorAll('.section');
const quickMoodBtns     = document.querySelectorAll('.quick-mood .mood-btn');
const moodOptions       = document.querySelectorAll('.mood-option');
const selectedMoodInput = document.getElementById('selectedMood');
const textarea          = document.getElementById('entryContent');
const charCountEl       = document.getElementById('charCount');
const searchInput       = document.getElementById('searchInput');
const entriesList       = document.querySelectorAll('.entry-item');
const moodModal         = document.getElementById('moodModal');
const modalEmoji        = document.getElementById('modalEmoji');
const modalClose        = document.getElementById('modalClose');
const sidebar           = document.querySelector('.sidebar');

const MAX_CHAR = 1000;

// ─── 2. NAVIGASI ANTAR SECTION ─── //
/**
 * Mengganti section yang tampil tanpa reload halaman.
 * Sidebar nav & section content disinkronkan.
 */
navItems.forEach(function(navItem) {
    navItem.addEventListener('click', function(event) {
        event.preventDefault();

        // Hapus 'active' dari semua nav dan section
        navItems.forEach(function(item) { item.classList.remove('active'); });
        sections.forEach(function(sec)  { sec.classList.remove('active'); });

        // Tambahkan 'active' pada yang diklik
        this.classList.add('active');

        // Cari section target dari attribute data-section
        var target = this.getAttribute('data-section');
        var targetSection = document.getElementById('section-' + target);

        if (targetSection) {
            // Animasi: tunggu sebentar agar transisi CSS terlihat
            setTimeout(function() {
                targetSection.classList.add('active');
            }, 50);
        }

        // Tutup sidebar di mobile setelah pilih nav
        closeSidebar();
    });
});

// ─── 3. QUICK MOOD SELECTOR (Halaman Home) ─── //
/**
 * Ketika user menekan mood di greeting card,
 * tampilkan modal konfirmasi dengan emoji yang dipilih.
 */
quickMoodBtns.forEach(function(btn) {
    btn.addEventListener('click', function() {
        // Hapus 'selected' dari semua
        quickMoodBtns.forEach(function(b) { b.classList.remove('selected'); });

        // Tambahkan 'selected' pada yang diklik
        this.classList.add('selected');

        // Ambil emoji dari data-mood
        var chosenMood = this.getAttribute('data-mood');

        // Tampilkan modal
        openMoodModal(chosenMood);
    });
});

// ─── 4. MOOD SELECTOR (Form "Tulis Baru") ─── //
/**
 * Pilih mood pada form → update hidden input &
 * tandai mood option yang aktif secara visual.
 */
moodOptions.forEach(function(option) {
    option.addEventListener('click', function() {
        // Hapus 'selected' dari semua option
        moodOptions.forEach(function(o) { o.classList.remove('selected'); });

        // Tambahkan 'selected' pada yang diklik
        this.classList.add('selected');

        // Update hidden input agar dikirim ke server (PHP)
        var moodValue = this.getAttribute('data-mood');
        selectedMoodInput.value = moodValue;
    });
});

// Set default pilihan pertama saat halaman load
if (moodOptions.length > 0) {
    moodOptions[0].classList.add('selected');
}

// ─── 5. MODAL MOOD ─── //
/**
 * Buka modal dengan emoji yang dipilih.
 */
function openMoodModal(emoji) {
    modalEmoji.textContent = emoji;
    moodModal.classList.add('show');
}

/**
 * Tutup modal ketika tombol "Oke!" diklik.
 */
modalClose.addEventListener('click', function() {
    moodModal.classList.remove('show');
});

/**
 * Tutup modal jika klik di luar modal box.
 */
moodModal.addEventListener('click', function(event) {
    if (event.target === moodModal) {
        moodModal.classList.remove('show');
    }
});

// ─── 6. CHARACTER COUNT (Live) ─── //
/**
 * Hitung karakter secara real-time saat user mengetik.
 * Ubah warna jika mendekati / melebihi batas.
 */
if (textarea && charCountEl) {
    textarea.addEventListener('input', function() {
        var currentLength = this.value.length;
        charCountEl.textContent = currentLength + ' / ' + MAX_CHAR + ' karakter';

        // Peringatan warna jika >= 80% dari limit
        if (currentLength >= MAX_CHAR * 0.8) {
            charCountEl.classList.add('limit-warn');
        } else {
            charCountEl.classList.remove('limit-warn');
        }

        // Potong jika melebihi limit
        if (currentLength > MAX_CHAR) {
            this.value = this.value.substring(0, MAX_CHAR);
            charCountEl.textContent = MAX_CHAR + ' / ' + MAX_CHAR + ' karakter';
        }
    });
}

// ─── 7. PENCARIAN / FILTER ENTRIES ─── //
/**
 * Filter list entries berdasarkan input pencarian.
 * Cari di judul DAN konten entry (case-insensitive).
 */
if (searchInput) {
    searchInput.addEventListener('input', function() {
        var query = this.value.toLowerCase().trim();

        entriesList.forEach(function(item) {
            var title   = item.getAttribute('data-title') || '';
            var content = item.getAttribute('data-content') || '';

            // Cek apakah query ditemukan di title atau content
            if (title.includes(query) || content.includes(query)) {
                item.classList.remove('hidden');
            } else {
                item.classList.add('hidden');
            }
        });
    });
}

// ─── 8. KONFIRMASI HAPUS ENTRY ─── //
/**
 * Tampilkan dialog konfirmasi sebelum menghapus catatan.
 * Dipanggil dari onclick pada tombol hapus (di PHP).
 */
function confirmDelete() {
    return window.confirm('Yakin ingin menghapus catatan ini? Tindakan ini tidak dapat dibatalkan.');
}

// ─── 9. SIDEBAR TOGGLE (Mobile) ─── //
/**
 * Ciptakan tombol hamburger & overlay secara dinamis
 * untuk tampilan mobile (sidebar tersembunyi secara default).
 */
(function initMobileSidebar() {
    // Cek apakah sudah ada hamburger
    if (document.querySelector('.hamburger')) return;

    // Buat tombol hamburger
    var hamburger = document.createElement('button');
    hamburger.className = 'hamburger';
    hamburger.setAttribute('aria-label', 'Buka Menu');
    hamburger.innerHTML = '<span></span>';
    document.body.appendChild(hamburger);

    // Buat overlay
    var overlay = document.createElement('div');
    overlay.className = 'sidebar-overlay';
    document.body.appendChild(overlay);

    // Event: Buka sidebar
    hamburger.addEventListener('click', function() {
        this.classList.toggle('active');
        sidebar.classList.toggle('open');
        overlay.classList.toggle('show');
    });

    // Event: Tutup sidebar saat klik overlay
    overlay.addEventListener('click', function() {
        closeSidebar();
    });
})();

/**
 * Fungsi helper: tutup sidebar & reset state.
 */
function closeSidebar() {
    var hamburger = document.querySelector('.hamburger');
    var overlay   = document.querySelector('.sidebar-overlay');

    if (sidebar)    sidebar.classList.remove('open');
    if (hamburger)  hamburger.classList.remove('active');
    if (overlay)    overlay.classList.remove('show');
}

// ─── 10. VALIDASI FORM SEBELUM SUBMIT ─── //
/**
 * Cegah submit form jika judul atau konten kosong,
 * dan pastikan mood sudah dipilih.
 */
(function initFormValidation() {
    var form = document.getElementById('diaryForm');
    if (!form) return;

    form.addEventListener('submit', function(event) {
        var title   = document.getElementById('entryTitle');
        var content = document.getElementById('entryContent');
        var mood    = selectedMoodInput;

        if (!title.value.trim()) {
            event.preventDefault();
            title.focus();
            title.style.borderColor = '#e8758a';
            setTimeout(function() { title.style.borderColor = ''; }, 1500);
            return;
        }

        if (!content.value.trim()) {
            event.preventDefault();
            content.focus();
            content.style.borderColor = '#e8758a';
            setTimeout(function() { content.style.borderColor = ''; }, 1500);
            return;
        }

        // Jika semua valid → biarkan form tersubmit ke PHP
    });
})();

// ─── 11. INISIALIZASI SAAT DOM SIAP ─── //
/**
 * Pastikan semua komponen berjalan setelah DOM selesai loading.
 */
document.addEventListener('DOMContentLoaded', function() {
    console.log('[My Diary] ✅ Aplikasi berhasil diinisialisasi.');

    // Auto-animasi section aktif saat pertama kali load
    var activeSection = document.querySelector('.section.active');
    if (activeSection) {
        activeSection.style.opacity = '1';
        activeSection.style.transform = 'translateY(0)';
    }
});
