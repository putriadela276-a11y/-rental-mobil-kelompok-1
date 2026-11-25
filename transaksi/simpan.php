
<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

require_once '../config/auth.php';
require_once '../config/csrf.php';
include '../config/koneksi.php';

cek_csrf();

if (isset($_POST['simpan'])) {

    $id_pelanggan = (int) ($_POST['id_pelanggan'] ?? 0);
    $id_mobil = (int) ($_POST['id_mobil'] ?? 0);
    $tanggal = $_POST['tanggal'] ?? '';
    $tgl_sewa = $_POST['tgl_sewa'] ?? '';
    $tgl_kembali = $_POST['tgl_kembali'] ?? '';

    mysqli_begin_transaction($conn);

    try {

        foreach ([$tanggal, $tgl_sewa, $tgl_kembali] as $tgl) {

            $cek = DateTime::createFromFormat('!Y-m-d', $tgl);

            if (!$cek || $cek->format('Y-m-d') !== $tgl) {
                throw new Exception("Tanggal tidak valid.");
            }
        }

        $awal = new DateTime($tgl_sewa);
        $akhir = new DateTime($tgl_kembali);

        $lama_sewa = (int) $awal->diff($akhir)->format('%r%a');

        if ($lama_sewa <= 0) {
            throw new Exception(
                "Tanggal kembali harus setelah tanggal sewa."
            );
        }

        $pelanggan = mysqli_query($conn,
            "SELECT id_pelanggan FROM pelanggan
             WHERE id_pelanggan = $id_pelanggan"
        );

        if (mysqli_num_rows($pelanggan) == 0) {
            throw new Exception("Pelanggan tidak ditemukan.");
        }

        $query = mysqli_query($conn,
            "SELECT harga, stok FROM mobil
             WHERE id_mobil = $id_mobil FOR UPDATE"
        );

        $mobil = mysqli_fetch_assoc($query);

        if (!$mobil) {
            throw new Exception("Mobil tidak ditemukan.");
        }

        if ($mobil['stok'] <= 0) {
            throw new Exception("Stok mobil habis.");
        }

        $harga = (int) $mobil['harga'];
        $subtotal = $harga * $lama_sewa;
        $total = $subtotal;
        $status = "Disewa";

        if ($total < 0 || $total > 2147483647) {
            throw new Exception("Total biaya tidak valid.");
        }

        $stmt = mysqli_prepare($conn,
            "INSERT INTO transaksi
            (id_pelanggan, tanggal, tgl_sewa,
             tgl_kembali, total, status)
             VALUES (?, ?, ?, ?, ?, ?)"
        );

        mysqli_stmt_bind_param(
            $stmt,
            "isssis",
            $id_pelanggan,
            $tanggal,
            $tgl_sewa,
            $tgl_kembali,
            $total,
            $status
        );

        mysqli_stmt_execute($stmt);

        $id_transaksi = mysqli_insert_id($conn);

        $stmt_detail = mysqli_prepare($conn,
            "INSERT INTO detail_transaksi
            (id_transaksi, id_mobil, lama_sewa, subtotal)
            VALUES (?, ?, ?, ?)"
        );

        mysqli_stmt_bind_param(
            $stmt_detail,
            "iiii",
            $id_transaksi,
            $id_mobil,
            $lama_sewa,
            $subtotal
        );

        mysqli_stmt_execute($stmt_detail);

        mysqli_query($conn,
            "UPDATE mobil
             SET stok = stok - 1
             WHERE id_mobil = $id_mobil"
        );

        mysqli_commit($conn);

        header("Location: index.php");
        exit;

    } catch (Throwable $e) {

        mysqli_rollback($conn);

        error_log($e->getMessage());

        $pesan = get_class($e) === Exception::class
            ? $e->getMessage()
            : "Terjadi kesalahan saat menyimpan transaksi.";

        echo "<script>
            alert(" . json_encode($pesan, JSON_HEX_TAG) . ");
            window.location.href = 'tambah.php';
        </script>";
    }

} else {

    header("Location: tambah.php");
    exit;
}
?>
