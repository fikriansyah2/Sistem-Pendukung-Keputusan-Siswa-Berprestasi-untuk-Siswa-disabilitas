<?php
session_start();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Login</title>
    <link rel="icon" type="image/jpeg" href="asset/img/icon.jpg">
    <link rel="stylesheet" href="asset/css/style.css">
    <style>
        body {
            background: linear-gradient(135deg,rgb(183, 166, 201) 0%,rgb(208, 225, 255) 100%);
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            font-family: 'Segoe UI', Arial, sans-serif;
        }
        .login-container {
            background: #fff;
            padding: 40px 36px 32px 36px;
            border-radius: 16px;
            box-shadow: 0 16px 4px rgba(44,62,80,0.15);
            width: 370px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .login-logo {
            width: 90px;
            height: 90px;
            object-fit: contain;
            border-radius: 50%;
            background: #fff;
            margin-bottom: 18px;
            box-shadow: 0 2px 8px rgba(44,62,80,0.08);
        }
        .login-container h2 {
            margin-bottom: 18px;
            text-align: center;
            color: #2c3e50;
            font-size: 1.5rem;
            font-weight: 600;
            letter-spacing: 1px;
        }
        .form-group {
            margin-bottom: 18px;
            width: 100%;
        }
        .form-group label {
            display: block;
            margin-bottom: 6px;
            color: #34495e;
            font-size: 15px;
        }
        .form-group input {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 15px;
            background: #f8fafc;
            transition: border 0.2s;
        }
        .form-group input:focus {
            border: 1.5px solid #2575fc;
            outline: none;
            background: #fff;
        }
        .btn {
            width: 100%;
            padding: 12px;
            background: linear-gradient(90deg, #6a11cb 0%, #2575fc 100%);
            color: #fff;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            letter-spacing: 1px;
            box-shadow: 0 2px 8px rgba(44,62,80,0.08);
            transition: background 0.2s;
        }
        .btn:hover {
            background: linear-gradient(90deg, #2575fc 0%, #6a11cb 100%);
        }
        .error {
            color: #e74c3c;
            margin-bottom: 15px;
            text-align: center;
            background: #fdecea;
            border: 1px solid #f5c6cb;
            border-radius: 5px;
            padding: 8px 0;
            width: 100%;
        }
        .password-flex {
            display: flex;
            align-items: center;
            width: 100%;
        }
        .password-flex input[type="password"],
        .password-flex input[type="text"] {
            flex: 1;
            margin-right: 8px;
            padding-right: 0;
        }
        .toggle-password {
            cursor: pointer;
            color: #888;
            font-size: 18px;
            height: 38px;
            display: flex;
            align-items: center;
            background: none;
            border: none;
            padding: 0 6px;
        }
        @media (max-width: 480px) {
            .login-container {
                width: 95vw;
                padding: 24px 8vw;
            }
            .password-flex {
                flex-direction: row;
            }
        }
        .input-flex {
            display: flex;
            align-items: center;
            width: 100%;
        }
        .input-flex input[type="text"],
        .input-flex input[type="password"],
        .input-flex input[type="email"] {
            flex: 1;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <img src="asset/img/image.png" alt="Logo SLB C Terate" class="login-logo" />
        <h2>Sistem Pendukung Keputusan Siswa</h2>
        <?php if (isset($_SESSION['error'])): ?>
            <div class="error"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
        <?php endif; ?>
        <form action="config/auth.php" method="POST" autocomplete="off">
            <div class="form-group">
                <label for="username">Username</label>
                <div class="input-flex">
                    <input type="text" id="username" name="username" required autofocus autocomplete="username">
                </div>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <div class="password-flex">
                    <input type="password" id="password" name="password" required autocomplete="current-password">
                    <button type="button" id="togglePassword" class="toggle-password" tabindex="-1">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
            </div>
            <button type="submit" class="btn">Login</button>
        </form>
    </div>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/js/all.min.js"></script>
    <script>
    const togglePassword = document.getElementById('togglePassword');
    const passwordInput = document.getElementById('password');
    togglePassword.addEventListener('click', function() {
        const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
        passwordInput.setAttribute('type', type);
        this.innerHTML = type === 'password' ? '<i class="fas fa-eye"></i>' : '<i class="fas fa-eye-slash"></i>';
    });
    </script>
</body>
</html>
