<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

if (isset($_GET['id']) && ctype_digit((string)$_GET['id'])) {
    $id = (int)$_GET['id'];

    $stmt = $pdo->prepare('SELECT foto FROM menu WHERE id = ?');
    $stmt->execute([$id]);
    $menu = $stmt->fetch();

    if ($menu) {
        if (!empty($menu['foto']) && file_exists('../uploads/' . $menu['foto'])) {
            unlink('../uploads/' . $menu['foto']);
        }

        $del = $pdo->prepare('DELETE FROM menu WHERE id = ?');
        $del->execute([$id]);
    }
}

header('Location: dashboard.php?pesan=dihapus');
exit;