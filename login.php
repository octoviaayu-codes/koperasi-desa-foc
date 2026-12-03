<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Koperasi F.O.C</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', sans-serif;
        }

        body {
            /* Warna latar belakang abu-abu kebiruan yang sangat elegan */
            background-color: #F3F4F6;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }

        .login-card {
            background-color: #FFFFFF;
            width: 100%;
            max-width: 420px;
            padding: 45px 40px;
            border-radius: 16px;
            /* Bayangan yang lebih lebar, halus, dan elegan */
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.04);
            /* Garis atas dibuat lebih proporsional */
            border-top: 6px solid #DC2626; 
        }

        .login-header {
            text-align: center;
            margin-bottom: 35px;
        }

        .logo {
            font-size: 28px;
            font-weight: 800;
            color: #DC2626;
            letter-spacing: -0.5px;
            margin-bottom: 8px;
        }

        .login-header p {
            color: #6B7280;
            font-size: 15px;
            font-weight: 400;
        }

        .form-group {
            margin-bottom: 22px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #374151;
            font-weight: 600;
            font-size: 14px;
        }

        .form-group input {
            width: 100%;
            padding: 14px 16px;
            /* Latar input abu-abu muda ala aplikasi modern */
            background-color: #F9FAFB;
            border: 1px solid #E5E7EB;
            border-radius: 10px;
            font-size: 15px;
            color: #111827;
            transition: all 0.3s ease;
        }

        /* Efek saat kolom input diklik (fokus) */
        .form-group input:focus {
            background-color: #FFFFFF;
            border-color: #DC2626;
            outline: none;
            /* Efek glow merah tipis */
            box-shadow: 0 0 0 4px rgba(220, 38, 38, 0.1);
        }

        .form-group input::placeholder {
            color: #9CA3AF;
        }

        .btn-login {
            width: 100%;
            /* Efek gradasi tipis pada tombol */
            background: linear-gradient(135deg, #DC2626 0%, #B91C1C 100%);
            color: #FFFFFF;
            padding: 14px;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 10px;
            /* Bayangan tombol agar terlihat 3D */
            box-shadow: 0 4px 6px rgba(220, 38, 38, 0.2);
        }

        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(220, 38, 38, 0.3);
        }

        .btn-login:active {
            transform: translateY(0);
        }

        .divider {
            margin: 25px 0;
            text-align: center;
            border-bottom: 1px solid #E5E7EB;
            line-height: 0.1em;
        }

        .divider span {
            background: #fff;
            padding: 0 10px;
            color: #9CA3AF;
            font-size: 13px;
        }

        .links-container {
            display: flex;
            flex-direction: column;
            gap: 12px;
            text-align: center;
            font-size: 14px;
        }

        .links-container a {
            color: #6B7280;
            text-decoration: none;
            font-weight: 500;
            transition: color 0.2s ease;
        }

        .links-container a:hover {
            color: #DC2626;
        }

        .links-container .daftar-link {
            color: #111827;
        }

        .links-container .daftar-link span {
            color: #DC2626;
            font-weight: 700;
        }
    </style>
</head>
<body>

    <div class="login-card">
        <div class="login-header">
            <div class="logo">Koperasi F.O.C</div>
            <p>Silakan masuk ke akun Anda</p>
        </div>

        <form action="proses_login.php" method="POST">
            
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" placeholder="Masukkan username" required autocomplete="off">
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="Masukkan password" required>
            </div>

            <button type="submit" class="btn-login">Masuk</button>
            
        </form>

        <div class="divider">
            <span>atau</span>
        </div>

        <div class="links-container">
            <a href="index.php">&larr; Kembali ke Beranda</a>
            <a href="register.php" class="daftar-link">Belum punya akun? <span>Daftar Anggota</span></a>
        </div>
    </div>

</body>
</html>