
<?php
require_once 'config/csrf.php';

if (isset($_SESSION['id_admin'])) {
    header("Location: index.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login Admin Rental Mobil</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            min-height: 100dvh;
            font-family: Arial, sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 25px;
            background: #222;
            color: white;
            isolation: isolate;
        }

        /* Background mobil tetap sama */
        body::before {
            content: "";
            position: fixed;
            inset: 0;
            background: url("bg-mobil.jpg") center / cover no-repeat;
            filter: blur(6px);
            transform: scale(1.1);
            z-index: -2;
        }

        body::after {
            content: "";
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.45);
            z-index: -1;
        }

        /* Kotak login */
        .card {
            width: 100%;
            max-width: 440px;
            padding: 40px;
            background: rgba(20,20,20,0.80);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255,255,255,0.3);
            border-top: 4px solid #e63946;
            border-radius: 22px;
            box-shadow: 0 15px 45px rgba(0,0,0,0.4);
        }

        /* Logo */
        .logo {
            width: 75px;
            height: 75px;
            margin: 0 auto 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(230,57,70,0.18);
            border: 1px solid rgba(230,57,70,0.5);
            border-radius: 20px;
            font-size: 38px;
        }

        .admin-label {
            text-align: center;
            color: #ffb3b9;
            font-size: 12px;
            font-weight: bold;
            letter-spacing: 3px;
            margin-bottom: 12px;
        }

        h1 {
            text-align: center;
            font-size: 30px;
            margin: 0 0 12px;
            color: white;
        }

        .judul {
            text-align: center;
            color: #e5e5e5;
            font-size: 14px;
            line-height: 1.7;
            margin-bottom: 30px;
        }

        /* Form login */
        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 10px;
            font-size: 14px;
            font-weight: bold;
            color: white;
        }

        input[type="text"],
        input[type="password"] {
            width: 100%;
            min-height: 50px;
            padding: 14px 15px;
            border: 1px solid rgba(255,255,255,0.3);
            border-radius: 10px;
            background: rgba(255,255,255,0.95);
            color: #222;
            font-size: 16px;
            outline: none;
            transition: 0.2s;
        }

        input::placeholder {
            color: #666;
            font-size: 14px;
        }

        input:focus {
            border-color: #e63946;
            box-shadow: 0 0 0 3px rgba(230,57,70,0.25);
        }

        /* Kolom password */
        .password-box {
            position: relative;
        }

        .password-box input {
            padding-right: 55px;
        }

        .toggle-password {
            position: absolute;
            right: 4px;
            top: 50%;
            transform: translateY(-50%);
            width: 44px;
            height: 44px;
            background: transparent;
            border: none;
            border-radius: 8px;
            color: #444;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .toggle-password:hover {
            background: #e5e5e5;
        }

        /* Tombol login */
        .btn-login {
            width: 100%;
            min-height: 50px;
            padding: 14px;
            margin-top: 5px;
            border: none;
            border-radius: 10px;
            background: #c1121f;
            color: white;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: 0.2s;
        }

        .btn-login:hover {
            background: #a50f1b;
        }

        button:focus-visible {
            outline: 3px solid #ffb3b9;
            outline-offset: 3px;
        }

        /* Pesan login gagal */
        .pesan {
            padding: 14px;
            margin-bottom: 22px;
            background: rgba(193,18,31,0.25);
            border: 1px solid #e63946;
            border-radius: 10px;
            text-align: center;
            color: #ffd5d8;
            font-size: 14px;
            line-height: 1.6;
        }

        /* Footer */
        .footer {
            text-align: center;
            font-size: 12px;
            margin-top: 30px;
            padding-top: 22px;
            border-top: 1px solid rgba(255,255,255,0.2);
            color: #ddd;
            line-height: 1.8;
        }

        /* Tampilan HP */
        @media screen and (max-width: 600px) {

            body {
                padding: 18px;
            }

            .card {
                padding: 28px 22px;
                border-radius: 18px;
            }

            .logo {
                width: 65px;
                height: 65px;
                font-size: 32px;
                margin-bottom: 18px;
            }

            h1 {
                font-size: 26px;
            }

            .judul {
                font-size: 14px;
                margin-bottom: 25px;
            }

            .form-group {
                margin-bottom: 18px;
            }

            .footer {
                font-size: 11px;
                margin-top: 25px;
            }
        }

        /* HP dengan layar kecil */
        @media screen and (max-width: 340px) {

            body {
                padding: 12px;
            }

            .card {
                padding: 22px 16px;
            }

            h1 {
                font-size: 23px;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            * {
                transition: none !important;
            }
        }
    </style>
</head>

<body>

<main class="card">

    <div class="logo" aria-hidden="true">
        🚘
    </div>

    <div class="admin-label">
        ADMIN LOGIN
    </div>

    <h1>Rental Mobil</h1>

    <p class="judul">
        Selamat datang kembali!<br>
        Silakan login untuk mengakses sistem Rental Mobil.
    </p>

    <?php if (isset($_GET['gagal'])): ?>

        <div class="pesan" role="alert">
            Username atau password salah!<br>
            Silakan coba kembali.
        </div>

    <?php endif; ?>

    <form action="ceklogin.php" method="POST">

        <input type="hidden"
               name="csrf_token"
               value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

        <div class="form-group">

            <label for="username">
                Username
            </label>

            <input type="text"
                   id="username"
                   name="username"
                   placeholder="Masukkan username"
                   autocomplete="username"
                   required>

        </div>

        <div class="form-group">

            <label for="password">
                Password
            </label>

            <div class="password-box">

                <input type="password"
                       id="password"
                       name="password"
                       placeholder="Masukkan password"
                       autocomplete="current-password"
                       required>

                <button type="button"
                        class="toggle-password"
                        id="togglePassword"
                        aria-label="Tampilkan password"
                        aria-pressed="false">

                    <svg width="21" height="21"
                         viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="2"
                         stroke-linecap="round"
                         stroke-linejoin="round"
                         aria-hidden="true">

                        <path d="M2 12s3.5-7 10-7
                                 10 7 10 7-3.5 7-10 7
                                 S2 12 2 12z"/>

                        <circle cx="12" cy="12" r="3"/>

                        <line id="garisMata"
                              x1="3" y1="3"
                              x2="21" y2="21"
                              style="display:none"/>

                    </svg>

                </button>

            </div>

        </div>

        <button type="submit"
                name="login"
                class="btn-login">

            Masuk ke Dashboard →

        </button>

    </form>

    <div class="footer">

        Sistem Informasi Rental Mobil<br>

        &copy; <?= date('Y') ?> Rental Mobil | Kelompok 1

    </div>

</main>

<script>
    const password = document.getElementById("password");
    const toggle = document.getElementById("togglePassword");
    const garisMata = document.getElementById("garisMata");

    toggle.addEventListener("click", function () {

        const terlihat = password.type === "password";

        password.type = terlihat ? "text" : "password";

        garisMata.style.display = terlihat ? "block" : "none";

        toggle.setAttribute("aria-pressed", terlihat);

        toggle.setAttribute(
            "aria-label",
            terlihat ? "Sembunyikan password" : "Tampilkan password"
        );

    });
</script>

</body>
</html>
