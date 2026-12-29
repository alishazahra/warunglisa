<?php
session_start();
require_once 'koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$id = $_GET['id'] ?? '';
if ($id === '' || !ctype_digit((string)$id)) {
    header('Location: dashboard.php');
    exit;
}

$stmtMenu = $pdo->prepare('SELECT * FROM menu WHERE id = ?');
$stmtMenu->execute([(int)$id]);
$menu = $stmtMenu->fetch();

if (!$menu) {
    header('Location: dashboard.php');
    exit;
}

$kategoriList = $pdo->query('SELECT id, nama_kategori FROM kategori_menu ORDER BY nama_kategori ASC')->fetchAll();

$defaultFotoByKode = [
    'WL-001' => 'nasigoreng.jpg',
    'WL-002' => 'mieayam.jpg',
    'WL-003' => 'esteh.jpg',
    'WL-004' => 'tahugoreng.jpg',
];

$errors = [];
$kode_menu = $menu['kode_menu'];
$nama_menu = $menu['nama_menu'];
$kategori_id = $menu['kategori_id'];
$harga = $menu['harga'];
$stok = $menu['stok'];
$status_ketersediaan = $menu['status_ketersediaan'];
$fotoLama = $menu['foto'];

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
        $cekKode = $pdo->prepare('SELECT id FROM menu WHERE kode_menu = ? AND id != ?');
        $cekKode->execute([$kode_menu, (int)$id]);
        if ($cekKode->fetch()) {
            $errors[] = 'Kode menu sudah dipakai menu lain.';
        }
    }

    $namaFileFoto = !empty($fotoLama) ? $fotoLama : ($defaultFotoByKode[$kode_menu] ?? null);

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
        } elseif ($ukuranFile > 5 * 1024 * 1024) {
            $errors[] = 'Ukuran foto maksimal 5 MB.';
        } else {
            $namaBaru = uniqid('menu_', true) . '.' . $ext;
            $tujuan   = __DIR__ . '/' . $namaBaru;

            if (move_uploaded_file($tmpName, $tujuan)) {
                if (!empty($fotoLama) && !in_array($fotoLama, $defaultFotoByKode, true) && file_exists(__DIR__ . '/' . $fotoLama)) {
                    @unlink(__DIR__ . '/' . $fotoLama);
                }
                $namaFileFoto = $namaBaru;
            } else {
                $errors[] = 'Foto gagal dipindahkan ke folder proyek.';
            }
        }
    }

    if (empty($errors)) {
        $stmtUpdate = $pdo->prepare(
            'UPDATE menu
             SET kode_menu = ?, nama_menu = ?, kategori_id = ?, harga = ?, stok = ?, status_ketersediaan = ?, foto = ?
             WHERE id = ?'
        );
        $stmtUpdate->execute([
            $kode_menu,
            $nama_menu,
            (int)$kategori_id,
            (int)$harga,
            (int)$stok,
            $status_ketersediaan,
            $namaFileFoto,
            (int)$id
        ]);

        header('Location: dashboard.php?pesan=diubah');
        exit;
    }
}

$previewFoto = '';
$fotoTampil = !empty($fotoLama) ? $fotoLama : ($defaultFotoByKode[$kode_menu] ?? '');
if ($fotoTampil !== '') {
    if (file_exists(__DIR__ . '/' . $fotoTampil)) {
        $previewFoto = $fotoTampil;
    } elseif (file_exists(__DIR__ . '/uploads/' . $fotoTampil)) {
        $previewFoto = 'uploads/' . $fotoTampil;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Menu - Warung Lisa</title>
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
            <h1>Edit Menu</h1>
            <p class="subtitle">Perbarui informasi dan stok menu Warung Lisa.</p>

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
                        <input type="text" id="kode_menu" name="kode_menu" required
                               value="<?= htmlspecialchars($kode_menu, ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="form-group">
                        <label for="kategori_id">Kategori</label>
                        <select id="kategori_id" name="kategori_id" required>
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
                    <input type="text" id="nama_menu" name="nama_menu" required
                           value="<?= htmlspecialchars($nama_menu, ENT_QUOTES, 'UTF-8') ?>">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="harga">Harga (Rp)</label>
                        <input type="number" id="harga" name="harga" min="0" required
                               value="<?= htmlspecialchars((string)$harga, ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="form-group">
                        <label for="stok">Stok (porsi)</label>
                        <input type="number" id="stok" name="stok" min="0" required
                               value="<?= htmlspecialchars((string)$stok, ENT_QUOTES, 'UTF-8') ?>">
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
                    <label>Foto Saat Ini</label>
                    <?php if ($previewFoto !== ''): ?>
                        <div class="preview-box">
                            <img src="<?= htmlspecialchars($previewFoto, ENT_QUOTES, 'UTF-8') ?>"
                                 alt="<?= htmlspecialchars($nama_menu, ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                    <?php else: ?>
                        <p class="subtitle">Belum ada foto.</p>
                    <?php endif; ?>

                    <label for="foto">Ganti Foto Menu (opsional, maks. 5 MB)</label>
                    <input type="file" id="foto" name="foto" accept=".jpg,.jpeg,.png,.webp">
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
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