<?php
$host = "sql308.infinityfree.com";
$user = "if0_43529125";
$pass = "k9PZsVXBd2Xbg";
$db   = "if0_43529125_db_rental_mobil";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = mysqli_connect($host, $user, $pass, $db);
    mysqli_set_charset($conn, "utf8mb4");
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit("Koneksi database gagal.");
}
?>