<?php
/**
 * =============================================
 *   My Diary — index.php
 *   Peran: Struktur HTML & Logika Server-Side
 *   - Mengatur layout halaman
 *   - Menampilkan tanggal & waktu secara dinamis
 *   - Mensimulasikan penyimpanan/pembacaan entry
 *     (menggunakan file JSON sebagai "database")
 * =============================================
 */

// --- Logika PHP: Baca / Simpan Entry ---
$dataFile = __DIR__ . '/entries.json';

// Fungsi baca entries dari file JSON
function readEntries(string $file): array {
    if (file_exists($file) && filesize($file) > 0) {
        return json_decode(file_get_contents($file), true) ?? [];
    }
    return [];
}

// Fungsi simpan entries ke file JSON
function saveEntries(string $file, array $entries): void {
    file_put_contents($file, json_encode($entries, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

// Handle POST — tambah entry baru
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $entries = readEntries($dataFile);

    if ($_POST['action'] === 'add') {
        $newEntry = [
            'id'        => time(),
            'title'     => htmlspecialchars($_POST['title'] ?? 'Tanpa Judul', ENT_QUOTES),
            'content'   => htmlspecialchars($_POST['content'] ?? '', ENT_QUOTES),
            'mood'      => htmlspecialchars($_POST['mood'] ?? '😊', ENT_QUOTES),
            'date'      => date('Y-m-d'),
            'time'      => date('H:i'),
            'created'   => date('l, F j, Y'),
        ];
        array_unshift($entries, $newEntry); // tambah di awal (terbaru)
        saveEntries($dataFile, $entries);
    }

    if ($_POST['action'] === 'delete' && isset($_POST['id'])) {
        $idToDelete = (int)$_POST['id'];
        $entries = array_filter($entries, fn($e) => $e['id'] !== $idToDelete);
        $entries = array_values($entries);
        saveEntries($dataFile, $entries);
    }

    // Redirect untuk mencegah duplikasi POST
    header('Location: index.php');
    exit;
}

// Baca semua entries untuk ditampilkan
$entries = readEntries($dataFile);

// --- Tanggal & Salam Dinamis ---
$currentHour   = (int)date('H');
$currentDate   = date('l, F j, Y');
$currentTime   = date('H:i');

if ($currentHour < 12) {
    $greeting = "Selamat Pagi";
    $greetEmoji = "🌅";
} elseif ($currentHour < 17) {
    $greeting = "Selamat Siang";
    $greetEmoji = "☀️";
} else {
    $greeting = "Selamat Malam";
    $greetEmoji = "🌙";
}

// Mood options untuk form
$moodOptions = [
    ['value' => '😊', 'label' => 'Bahagia'],
    ['value' => '😢', 'label' => 'Sedih'],
    ['value' => '😤', 'label' => 'Marah'],
    ['value' => '😌', 'label' => 'Tenang'],
    ['value' => '🤩', 'label' => 'Excited'],
    ['value' => '😶', 'label' => 'Biasa'],
    ['value' => '🥰', 'label' => 'Cinta'],
    ['value' => '😰', 'label' => 'Khawatir'],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>📖 Ghasany Diary</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com"/>
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin/>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,600;0,700;1,400;1,600&family=Nunito:wght@300;400;600;700&display=swap" rel="stylesheet"/>

    <!-- CSS (file terpisah) -->
    <link rel="stylesheet" href="styles.css"/>
</head>
<body>

<!-- ========== HALAMAN UTAMA ========== -->
<div class="page-wrapper">

    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="sidebar-logo">
            <span class="logo-icon">📖</span>
            <h1 class="logo-text">Ghasany Diary</h1>
        </div>
        <nav class="sidebar-nav">
            <a href="#" class="nav-item active" data-section="home">
                <span class="nav-icon">🏠</span> Beranda
            </a>
            <a href="#" class="nav-item" data-section="add">
                <span class="nav-icon">✏️</span> Tulis Baru
            </a>
            <a href="#" class="nav-item" data-section="entries">
                <span class="nav-icon">📝</span> Semua Catatan
            </a>
        </nav>
        <div class="sidebar-footer">
            <p class="total-entries">
                Total Catatan: <strong><?= count($entries) ?></strong>
            </p>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="main-content">

        <!-- SECTION: HOME -->
        <section id="section-home" class="section active">
            <!-- Header Greeting (PHP mengisi data dinamis) -->
            <div class="greeting-card">
                <div class="greeting-top">
                    <span class="greeting-emoji"><?= $greetEmoji ?></span>
                    <div class="greeting-text">
                        <h2><?= $greeting ?></h2>
                        <p class="greeting-date"><?= $currentDate ?> — <?= $currentTime ?></p>
                    </div>
                </div>
                <p class="greeting-sub">Bagaimana perasaan Anda hari ini?</p>

                <!-- Quick Mood Selector -->
                <div class="quick-mood">
                    <?php foreach ($moodOptions as $mood): ?>
                        <button class="mood-btn" data-mood="<?= $mood['value'] ?>" title="<?= $mood['label'] ?>">
                            <?= $mood['value'] ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Recent Entries (max 3) -->
            <div class="recent-section">
                <h3 class="section-title">📌 Catatan Terbaru</h3>
                <div class="recent-cards" id="recent-cards">
                    <?php
                        $recentEntries = array_slice($entries, 0, 3);
                        if (empty($recentEntries)):
                    ?>
                        <div class="empty-state">
                            <span class="empty-icon">🌸</span>
                            <p>Belum ada catatan. Mulailah menulis hari ini!</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($recentEntries as $entry): ?>
                            <div class="diary-card" data-id="<?= $entry['id'] ?>">
                                <div class="card-header">
                                    <span class="card-mood"><?= $entry['mood'] ?></span>
                                    <span class="card-date"><?= $entry['created'] ?></span>
                                </div>
                                <h4 class="card-title"><?= $entry['title'] ?></h4>
                                <p class="card-preview"><?= substr($entry['content'], 0, 100) ?><?= strlen($entry['content']) > 100 ? '...' : '' ?></p>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <!-- SECTION: ADD NEW ENTRY -->
        <section id="section-add" class="section">
            <h3 class="section-title">✨ Tulis Catatan Baru</h3>
            <form method="POST" action="index.php" class="diary-form" id="diaryForm">
                <input type="hidden" name="action" value="add"/>

                <!-- Mood Selector -->
                <div class="form-group">
                    <label>Mood Hari Ini</label>
                    <div class="mood-selector" id="moodSelector">
                        <?php foreach ($moodOptions as $mood): ?>
                            <button type="button" class="mood-option" data-mood="<?= $mood['value'] ?>">
                                <span class="mood-emoji"><?= $mood['value'] ?></span>
                                <span class="mood-label"><?= $mood['label'] ?></span>
                            </button>
                        <?php endforeach; ?>
                    </div>
                    <input type="hidden" name="mood" id="selectedMood" value="😊"/>
                </div>

                <!-- Title -->
                <div class="form-group">
                    <label for="entryTitle">Judul</label>
                    <input type="text" id="entryTitle" name="title" placeholder="Apa yang ingin Anda ceritakan?" required/>
                </div>

                <!-- Content -->
                <div class="form-group">
                    <label for="entryContent">Cerita Anda</label>
                    <textarea id="entryContent" name="content" placeholder="Tulis pikiran, perasaan, atau pengalaman Anda hari ini..." rows="6" required></textarea>
                    <span class="char-count" id="charCount">0 / 1000 karakter</span>
                </div>

                <!-- Submit -->
                <button type="submit" class="btn-submit">
                    <span>💾</span> Simpan Catatan
                </button>
            </form>
        </section>

        <!-- SECTION: ALL ENTRIES -->
        <section id="section-entries" class="section">
            <div class="entries-header">
                <h3 class="section-title">📚 Semua Catatan</h3>
                <input type="text" class="search-input" id="searchInput" placeholder="🔍 Cari catatan..."/>
            </div>

            <div class="entries-list" id="entriesList">
                <?php if (empty($entries)): ?>
                    <div class="empty-state">
                        <span class="empty-icon">📭</span>
                        <p>Tidak ada catatan yang ditemukan.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($entries as $entry): ?>
                        <div class="entry-item" data-id="<?= $entry['id'] ?>" data-title="<?= strtolower($entry['title']) ?>" data-content="<?= strtolower($entry['content']) ?>">
                            <div class="entry-left">
                                <span class="entry-mood"><?= $entry['mood'] ?></span>
                            </div>
                            <div class="entry-body">
                                <div class="entry-meta">
                                    <span class="entry-date"><?= $entry['created'] ?></span>
                                    <span class="entry-time"><?= $entry['time'] ?></span>
                                </div>
                                <h4 class="entry-title"><?= $entry['title'] ?></h4>
                                <p class="entry-content-preview"><?= $entry['content'] ?></p>
                            </div>
                            <div class="entry-actions">
                                <form method="POST" action="index.php" class="delete-form">
                                    <input type="hidden" name="action" value="delete"/>
                                    <input type="hidden" name="id" value="<?= $entry['id'] ?>"/>
                                    <button type="submit" class="btn-delete" onclick="return confirmDelete()">🗑️</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>

    </main>
</div>

<!-- ========== MODAL: Konfirmasi Mood Dipilih ========== -->
<div class="modal-overlay" id="moodModal">
    <div class="modal-box">
        <span class="modal-emoji" id="modalEmoji">😊</span>
        <p class="modal-text">Mood Anda hari ini diset!</p>
        <button class="btn-modal-close" id="modalClose">Oke!</button>
    </div>
</div>

<!-- JavaScript (file terpisah) -->
<script src="script.js"></script>
</body>
</html>
