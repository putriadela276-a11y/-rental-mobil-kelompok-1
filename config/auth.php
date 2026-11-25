<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header("Cache-Control: no-store");

if (!isset($_SESSION['id_admin'])) {

    $folder = basename(dirname($_SERVER['SCRIPT_NAME']));

    if (in_array($folder, [
        'mobil',
        'pelanggan',
        'transaksi',
        'pemesanan'
    ])) {

        header("Location: ../login.php");

    } else {

        header("Location: login.php");

    }

    exit;
}
?>