<?php
session_start();
require_once 'koneksi.php';

$cari = trim($_GET['cari'] ?? '');
$kategori_id = $_GET['kategori'] ?? '';

$defaultFotoByKode = [
    'WL-001' => 'nasigoreng.jpg',
    'WL-002' => 'mieayam.jpg',
    'WL-003' => 'esteh.jpg',
    'WL-004' => 'tahugoreng.jpg',
];

$kategoriList = $pdo->query('SELECT id, nama_kategori FROM kategori_menu ORDER BY nama_kategori ASC')->fetchAll();

$sql = 'SELECT m.*, k.nama_kategori
        FROM menu m
        JOIN kategori_menu k ON m.kategori_id = k.id
        WHERE 1=1';
$params = [];

if ($cari !== '') {
    $sql .= ' AND (m.nama_menu LIKE ? OR m.kode_menu LIKE ?)';
    $keyword = '%' . $cari . '%';
    $params[] = $keyword;
    $params[] = $keyword;
}

if ($kategori_id !== '' && ctype_digit((string)$kategori_id)) {
    $sql .= ' AND m.kategori_id = ?';
    $params[] = (int)$kategori_id;
}

$sql .= ' ORDER BY m.status_ketersediaan ASC, m.nama_menu ASC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$menus = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Warung Lisa - Daftar Menu &amp; Stok</title>
    <link rel="stylesheet" href="style.css?v=2">
</head>
<body>
    <header class="navbar">
        <div class="container nav-wrap">
            <a href="index.php" class="brand">Warung Lisa</a>
            <nav class="nav-links">
                <a href="index.php" class="active">Daftar Menu</a>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="dashboard.php">Dashboard Admin</a>
                    <a href="logout.php" class="btn-nav-outline">Logout</a>
                <?php else: ?>
                    <a href="login.php" class="btn-nav-outline">Login Admin</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <main class="container">
        <section class="hero">
            <h1>Daftar Menu &amp; Ketersediaan Stok Warung Lisa</h1>
            <p>Cek pilihan makanan, minuman, dan camilan yang tersedia hari ini.</p>
        </section>

        <section class="filter-bar card">
            <form method="GET" action="index.php" class="filter-form">
                <input type="text" name="cari" placeholder="Cari nama atau kode menu..."
                       value="<?= htmlspecialchars($cari, ENT_QUOTES, 'UTF-8') ?>">

                <select name="kategori">
                    <option value="">Semua Kategori</option>
                    <?php foreach ($kategoriList as $kat): ?>
                        <option value="<?= (int)$kat['id'] ?>" <?= ($kategori_id == $kat['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($kat['nama_kategori'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <button type="submit" class="btn btn-primary">Cari</button>
                <?php if ($cari !== '' || $kategori_id !== ''): ?>
                    <a href="index.php" class="btn btn-secondary">Reset</a>
                <?php endif; ?>
            </form>
        </section>

        <section class="menu-grid">
            <?php if (empty($menus)): ?>
                <div class="card empty-state">
                    <p>Menu tidak ditemukan. Coba kata kunci atau kategori lain.</p>
                </div>
            <?php else: ?>
                <?php foreach ($menus as $item): ?>
                    <?php
                    $namaFoto = !empty($item['foto']) ? $item['foto'] : ($defaultFotoByKode[$item['kode_menu']] ?? '');
                    $fotoPath = '';
                    if ($namaFoto !== '') {
                        if (file_exists(__DIR__ . '/' . $namaFoto)) {
                            $fotoPath = $namaFoto;
                        } elseif (file_exists(__DIR__ . '/uploads/' . $namaFoto)) {
                            $fotoPath = 'uploads/' . $namaFoto;
                        }
                    }
                    ?>
                    <article class="card menu-card">
                        <div class="menu-thumb">
                            <?php if ($fotoPath !== ''): ?>
                                <img src="<?= htmlspecialchars($fotoPath, ENT_QUOTES, 'UTF-8') ?>"
                                     alt="<?= htmlspecialchars($item['nama_menu'], ENT_QUOTES, 'UTF-8') ?>">
                            <?php else: ?>
                                <div class="no-image">Foto Menu</div>
                            <?php endif; ?>
                            <span class="badge <?= $item['status_ketersediaan'] === 'Tersedia' ? 'badge-success' : 'badge-danger' ?>">
                                <?= htmlspecialchars($item['status_ketersediaan'], ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </div>
                        <div class="menu-body">
                            <span class="menu-cat">
                                <?= htmlspecialchars($item['nama_kategori'], ENT_QUOTES, 'UTF-8') ?> &bull;
                                <?= htmlspecialchars($item['kode_menu'], ENT_QUOTES, 'UTF-8') ?>
                            </span>
                            <h2><?= htmlspecialchars($item['nama_menu'], ENT_QUOTES, 'UTF-8') ?></h2>
                            <div class="menu-meta">
                                <strong class="price">Rp <?= number_format((int)$item['harga'], 0, ',', '.') ?></strong>
                                <span class="stok-info">Sisa stok: <?= (int)$item['stok'] ?> porsi</span>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>
    </main>

    <footer class="footer">
        <div class="container">&copy; 2026 Warung Lisa - Sistem Daftar Menu &amp; Stok</div>
    </footer>
</body>
</html>