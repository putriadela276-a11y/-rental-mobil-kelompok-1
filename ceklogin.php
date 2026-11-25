
<?php
require_once 'config/csrf.php';
require_once 'config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: login.php");
    exit;
}

cek_csrf();

$username = $_POST['username'] ?? '';
$password = $_POST['password'] ?? '';

if (!is_string($username) || !is_string($password)) {
    header("Location: login.php?gagal=1");
    exit;
}

$username = trim($username);

if ($username === '' || $password === '') {
    header("Location: login.php?gagal=1");
    exit;
}

$stmt = mysqli_prepare($conn,
    "SELECT * FROM admin WHERE username = ?"
);

mysqli_stmt_bind_param($stmt, "s", $username);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$admin = mysqli_fetch_assoc($result);

if ($admin && password_verify($password, $admin['password'])) {

    session_regenerate_id(true);

    $_SESSION['id_admin'] = $admin['id_admin'];
    $_SESSION['username'] = $admin['username'];
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    header("Location: index.php");
    exit;

} else {

    header("Location: login.php?gagal=1");
    exit;
}
?>
