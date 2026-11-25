
<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

require_once '../config/auth.php';
require_once '../config/csrf.php';
include '../config/koneksi.php';

cek_csrf();

$id = (int) ($_POST['id'] ?? 0);

if ($id <= 0) {
    exit("ID transaksi tidak valid!");
}

mysqli_begin_transaction($conn);

try {

    $query = mysqli_query($conn,
        "SELECT * FROM transaksi
         WHERE id_transaksi = $id FOR UPDATE"
    );

    $data = mysqli_fetch_assoc($query);

    if (!$data) {
        throw new Exception("Transaksi tidak ditemukan.");
    }

    if ($data['status'] !== 'Disewa') {
        throw new Exception(
            "Mobil sudah dikembalikan atau status tidak sesuai."
        );
    }

    $detail = mysqli_query($conn,
        "SELECT * FROM detail_transaksi
         WHERE id_transaksi = $id"
    );

    if (mysqli_num_rows($detail) == 0) {
        throw new Exception("Detail transaksi tidak ditemukan.");
    }

    while ($row = mysqli_fetch_assoc($detail)) {

        $id_mobil = (int) $row['id_mobil'];

        mysqli_query($conn,
            "UPDATE mobil
             SET stok = stok + 1
             WHERE id_mobil = $id_mobil"
        );

        if (mysqli_affected_rows($conn) !== 1) {
            throw new Exception("Data mobil tidak ditemukan.");
        }
    }

    mysqli_query($conn,
        "UPDATE transaksi
         SET status = 'Dikembalikan'
         WHERE id_transaksi = $id"
    );

    mysqli_commit($conn);

    header("Location: index.php");
    exit;

} catch (Throwable $e) {

    mysqli_rollback($conn);

    error_log($e->getMessage());

    $pesan = get_class($e) === Exception::class
        ? $e->getMessage()
        : "Terjadi kesalahan saat pengembalian mobil.";

    echo "<script>
        alert(" . json_encode($pesan, JSON_HEX_TAG) . ");
        window.location.href = 'index.php';
    </script>";
}
?>
