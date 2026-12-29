<?php
session_start();
require_once 'koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$defaultFotoByKode = [
    'WL-001' => 'nasigoreng.jpg',
    'WL-002' => 'mieayam.jpg',
    'WL-003' => 'esteh.jpg',
    'WL-004' => 'tahugoreng.jpg',
];

$pesan = $_GET['pesan'] ?? '';
$pesanTeks = '';
if ($pesan === 'ditambah') {
    $pesanTeks = 'Menu baru berhasil ditambahkan.';
} elseif ($pesan === 'diubah') {
    $pesanTeks = 'Perubahan menu berhasil disimpan.';
} elseif ($pesan === 'dihapus') {
    $pesanTeks = 'Menu berhasil dihapus.';
}

$stmt = $pdo->query(
    'SELECT m.*, k.nama_kategori
     FROM menu m
     JOIN kategori_menu k ON m.kategori_id = k.id
     ORDER BY m.kode_menu ASC'
);
$menus = $stmt->fetchAll();

$totalMenu = count($menus);
$totalTersedia = 0;
$totalHabis = 0;
foreach ($menus as $m) {
    if ($m['status_ketersediaan'] === 'Tersedia') {
        $totalTersedia++;
    } else {
        $totalHabis++;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Warung Lisa</title>
    <link rel="stylesheet" href="style.css?v=2">
</head>
<body>
    <header class="navbar">
        <div class="container nav-wrap">
            <a href="index.php" class="brand">Warung Lisa</a>
            <nav class="nav-links">
                <a href="index.php">Daftar Menu</a>
                <a href="dashboard.php" class="active">Dashboard Admin</a>
                <a href="logout.php" class="btn-nav-outline">Logout</a>
            </nav>
        </div>
    </header>

    <main class="container">
        <section class="hero" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem;">
            <div>
                <h1>Dashboard Admin Warung Lisa</h1>
                <p>Halo, <?= htmlspecialchars($_SESSION['nama_lengkap'] ?? $_SESSION['username'] ?? 'Admin', ENT_QUOTES, 'UTF-8') ?>. Kelola menu, harga, stok, dan foto di sini.</p>
            </div>
            <a href="tambah.php" class="btn btn-secondary">+ Tambah Menu Baru</a>
        </section>

        <?php if ($pesanTeks !== ''): ?>
            <div class="alert alert-success" style="margin-bottom:1.25rem;">
                <?= htmlspecialchars($pesanTeks, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <section class="stats-grid" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)); gap:1rem; margin-bottom:1.5rem;">
            <div class="card" style="padding:1rem 1.25rem;">
                <div style="font-size:0.85rem; color:#64748b;">Total Menu</div>
                <strong style="font-size:1.75rem; color:#0f766e;"><?= $totalMenu ?></strong>
            </div>
            <div class="card" style="padding:1rem 1.25rem;">
                <div style="font-size:0.85rem; color:#64748b;">Tersedia</div>
                <strong style="font-size:1.75rem; color:#059669;"><?= $totalTersedia ?></strong>
            </div>
            <div class="card" style="padding:1rem 1.25rem;">
                <div style="font-size:0.85rem; color:#64748b;">Habis</div>
                <strong style="font-size:1.75rem; color:#dc2626;"><?= $totalHabis ?></strong>
            </div>
        </section>

        <section class="card" style="overflow-x:auto;">
            <table style="width:100%; border-collapse:collapse; text-align:left;">
                <thead>
                    <tr style="border-bottom:2px solid #e2e8f0; color:#475569;">
                        <th style="padding:0.75rem;">Foto</th>
                        <th style="padding:0.75rem;">Kode</th>
                        <th style="padding:0.75rem;">Nama Menu</th>
                        <th style="padding:0.75rem;">Kategori</th>
                        <th style="padding:0.75rem;">Harga</th>
                        <th style="padding:0.75rem;">Stok</th>
                        <th style="padding:0.75rem;">Status</th>
                        <th style="padding:0.75rem; text-align:right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($menus)): ?>
                        <tr>
                            <td colspan="8" style="padding:1.5rem; text-align:center; color:#64748b;">
                                Belum ada data menu. Klik <strong>+ Tambah Menu Baru</strong> untuk menambahkan.
                            </td>
                        </tr>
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
                            <tr style="border-bottom:1px solid #f1f5f9;">
                                <td style="padding:0.75rem;">
                                    <?php if ($fotoPath !== ''): ?>
                                        <img src="<?= htmlspecialchars($fotoPath, ENT_QUOTES, 'UTF-8') ?>"
                                             alt="<?= htmlspecialchars($item['nama_menu'], ENT_QUOTES, 'UTF-8') ?>"
                                             style="width:56px; height:42px; object-fit:cover; border-radius:6px; display:block;">
                                    <?php else: ?>
                                        <span style="font-size:0.75rem; color:#94a3b8;">-</span>
                                    <?php endif; ?>
                                </td>
                                <td style="padding:0.75rem; font-weight:600;"><?= htmlspecialchars($item['kode_menu'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td style="padding:0.75rem;"><?= htmlspecialchars($item['nama_menu'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td style="padding:0.75rem;"><?= htmlspecialchars($item['nama_kategori'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td style="padding:0.75rem;">Rp <?= number_format((int)$item['harga'], 0, ',', '.') ?></td>
                                <td style="padding:0.75rem;"><?= (int)$item['stok'] ?></td>
                                <td style="padding:0.75rem;">
                                    <span class="badge <?= $item['status_ketersediaan'] === 'Tersedia' ? 'badge-success' : 'badge-danger' ?>" style="position:static;">
                                        <?= htmlspecialchars($item['status_ketersediaan'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </td>
                                <td style="padding:0.75rem; text-align:right; white-space:nowrap;">
                                    <a href="edit.php?id=<?= (int)$item['id'] ?>" class="btn btn-secondary" style="padding:0.35rem 0.7rem; font-size:0.85rem;">Edit</a>
                                    <a href="hapus.php?id=<?= (int)$item['id'] ?>"
                                       class="btn btn-danger"
                                       style="padding:0.35rem 0.7rem; font-size:0.85rem; background:#dc2626; color:#fff;"
                                       onclick="return confirm('Yakin ingin menghapus menu <?= htmlspecialchars($item['nama_menu'], ENT_QUOTES, 'UTF-8') ?>?');">Hapus</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </section>
    </main>

    <footer class="footer">
        <div class="container">&copy; 2026 Warung Lisa - Sistem Daftar Menu &amp; Stok</div>
    </footer>
</body>
</html>