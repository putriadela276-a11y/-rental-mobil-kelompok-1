
<?php
require_once '../config/auth.php';
require_once '../config/csrf.php';
include '../config/koneksi.php';

cek_csrf();

$id = (int) ($_POST['id'] ?? 0);

if ($id <= 0) {
    exit("ID tidak valid!");
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {

    $cek = mysqli_prepare($conn,
        "SELECT id_pelanggan FROM transaksi
         WHERE id_pelanggan = ?"
    );

    mysqli_stmt_bind_param($cek, "i", $id);
    mysqli_stmt_execute($cek);
    mysqli_stmt_store_result($cek);

    if (mysqli_stmt_num_rows($cek) > 0) {

        echo "<script>
            alert('Pelanggan tidak bisa dihapus karena sudah memiliki riwayat transaksi!');
            window.location.href = 'index.php';
        </script>";

        exit;
    }

    $stmt = mysqli_prepare($conn,
        "DELETE FROM pelanggan WHERE id_pelanggan = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    header("Location: index.php");
    exit;

} catch (mysqli_sql_exception $e) {

    echo "<script>
        alert('Pelanggan gagal dihapus!');
        window.location.href = 'index.php';
    </script>";
}
?>
