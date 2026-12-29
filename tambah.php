<?php
session_start();
require_once 'koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$kategoriList = $pdo->query('SELECT id, nama_kategori FROM kategori_menu ORDER BY nama_kategori ASC')->fetchAll();

$defaultFotoByKode = [
    'WL-001' => 'pexels-rakhmatsuwandi-28041446.jpg',
    'WL-002' => 'pexels-suryq-58494758-7926171.jpg',
    'WL-004' => 'fairuz-zaki-Yvj6nZfk564-unsplash.jpg',
];

$errors = [];
$kode_menu = '';
$nama_menu = '';
$kategori_id = '';
$harga = '';
$stok = '0';
$status_ketersediaan = 'Tersedia';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kode_menu = strtoupper(trim($_POST['kode_menu'] ?? ''));
    $nama_menu = trim($_POST['nama_menu'] ?? '');
    $kategori_id = $_POST['kategori_id'] ?? '';
    $harga = trim($_POST['harga'] ?? '');
    $stok = trim($_POST['stok'] ?? '0');
    $status_ketersediaan = $_POST['status_ketersediaan'] ?? 'Tersedia';

    if ($kode_menu === '') {
        $errors[] = 'Kode menu wajib diisi.';
    }
    if ($nama_menu === '') {
        $errors[] = 'Nama menu wajib diisi.';
    }
    if ($kategori_id === '' || !ctype_digit((string)$kategori_id)) {
        $errors[] = 'Kategori menu wajib dipilih.';
    }
    if ($harga === '' || !is_numeric($harga) || (int)$harga < 0) {
        $errors[] = 'Harga harus berupa angka valid (0 atau lebih).';
    }
    if ($stok === '' || !ctype_digit((string)$stok) || (int)$stok < 0) {
        $errors[] = 'Stok harus berupa angka bulat (0 atau lebih).';
    }
    if (!in_array($status_ketersediaan, ['Tersedia', 'Habis'], true)) {
        $status_ketersediaan = 'Tersedia';
    }

    if ($kode_menu !== '' && empty($errors)) {
        $cekKode = $pdo->prepare('SELECT id FROM menu WHERE kode_menu = ?');
        $cekKode->execute([$kode_menu]);
        if ($cekKode->fetch()) {
            $errors[] = 'Kode menu sudah digunakan. Gunakan kode lain.';
        }
    }

    $namaFileFoto = $defaultFotoByKode[$kode_menu] ?? null;

    if (!empty($_FILES['foto']['name'])) {
        $errorUpload = $_FILES['foto']['error'];
        $ukuranFile  = $_FILES['foto']['size'];
        $tmpName     = $_FILES['foto']['tmp_name'];
        $ext         = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
        $bolehExt    = ['jpg', 'jpeg', 'png', 'webp'];

        if ($errorUpload !== UPLOAD_ERR_OK) {
            $errors[] = 'Gagal mengunggah file foto.';
        } elseif (!in_array($ext, $bolehExt, true)) {
            $errors[] = 'Format foto harus JPG, JPEG, PNG, atau WEBP.';
        } elseif ($ukuranFile > 2 * 1024 * 1024) {
            $errors[] = 'Ukuran foto maksimal 2 MB.';
        } else {
            $folderUpload = __DIR__ . '/uploads';
            if (!is_dir($folderUpload)) {
                mkdir($folderUpload, 0777, true);
            }

            $namaBaru = uniqid('menu_', true) . '.' . $ext;
            $tujuan   = $folderUpload . '/' . $namaBaru;

            if (move_uploaded_file($tmpName, $tujuan)) {
                $namaFileFoto = $namaBaru;
            } else {
                $errors[] = 'Foto gagal dipindahkan ke folder uploads.';
            }
        }
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare(
            'INSERT INTO menu (kode_menu, nama_menu, kategori_id, harga, stok, status_ketersediaan, foto)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $kode_menu,
            $nama_menu,
            (int)$kategori_id,
            (int)$harga,
            (int)$stok,
            $status_ketersediaan,
            $namaFileFoto
        ]);

        header('Location: dashboard.php?pesan=ditambah');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Menu - Warung Lisa</title>
    <link rel="stylesheet" href="style.css?v=2">
</head>
<body>
    <header class="navbar">
        <div class="container nav-wrap">
            <a href="index.php" class="brand">Warung Lisa</a>
            <nav class="nav-links">
                <a href="index.php">Daftar Menu</a>
                <a href="dashboard.php">Dashboard Admin</a>
                <a href="logout.php" class="btn-nav-outline">Logout</a>
            </nav>
        </div>
    </header>

    <main class="container form-container">
        <div class="card form-card">
            <h1>Tambah Menu Baru</h1>
            <p class="subtitle">Isi data menu, harga, stok awal, dan foto menu.</p>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <?php foreach ($errors as $err): ?>
                        <div><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" enctype="multipart/form-data">
                <div class="form-row">
                    <div class="form-group">
                        <label for="kode_menu">Kode Menu</label>
                        <input type="text" id="kode_menu" name="kode_menu" required placeholder="Contoh: WL-005"
                               value="<?= htmlspecialchars($kode_menu, ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="form-group">
                        <label for="kategori_id">Kategori</label>
                        <select id="kategori_id" name="kategori_id" required>
                            <option value="">-- Pilih Kategori --</option>
                            <?php foreach ($kategoriList as $kat): ?>
                                <option value="<?= (int)$kat['id'] ?>" <?= ($kategori_id == $kat['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($kat['nama_kategori'], ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="nama_menu">Nama Menu</label>
                    <input type="text" id="nama_menu" name="nama_menu" required placeholder="Contoh: Es Jeruk Segar"
                           value="<?= htmlspecialchars($nama_menu, ENT_QUOTES, 'UTF-8') ?>">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="harga">Harga (Rp)</label>
                        <input type="number" id="harga" name="harga" min="0" required
                               value="<?= htmlspecialchars($harga, ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="form-group">
                        <label for="stok">Stok (porsi)</label>
                        <input type="number" id="stok" name="stok" min="0" required
                               value="<?= htmlspecialchars($stok, ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label for="status_ketersediaan">Status Ketersediaan</label>
                    <select id="status_ketersediaan" name="status_ketersediaan">
                        <option value="Tersedia" <?= ($status_ketersediaan === 'Tersedia') ? 'selected' : '' ?>>Tersedia</option>
                        <option value="Habis" <?= ($status_ketersediaan === 'Habis') ? 'selected' : '' ?>>Habis</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="foto">Foto Menu (JPG, JPEG, PNG, WEBP - maks. 2 MB)</label>
                    <input type="file" id="foto" name="foto" accept=".jpg,.jpeg,.png,.webp">
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Simpan Menu</button>
                    <a href="dashboard.php" class="btn btn-secondary">Batal</a>
                </div>
            </form>
        </div>
    </main>

    <footer class="footer">
        <div class="container">&copy; 2026 Warung Lisa - Sistem Daftar Menu &amp; Stok</div>
    </footer>
</body>
</html>