<?php
// Trang đăng nhập

include '../config/connect.php';

// Khởi động session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Nếu đã đăng nhập thì chuyển hướng về trang chủ
if (isset($_SESSION['user_id'])) {
    header("Location: /Case_Study/index.php");
    exit();
}

$error = '';
$success = '';
$show_recaptcha = false;

// Khởi tạo lần đăng nhập sai nếu chưa có
if (!isset($_SESSION['login_attempts'])) {
    $_SESSION['login_attempts'] = 0;
}

// Xử lý form đăng nhập
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    // ================== THÊM CAPTCHA ==================
    if ($_SESSION['login_attempts'] >= 3) {

        if (empty($_POST['g-recaptcha-response'])) {
            $error = 'Vui lòng xác nhận CAPTCHA!';
        } else {

            $secret_key = "6LedB_ksAAAAAC0DDSq2eUhj37cpuJWTC3vGZ1Zw";

            $verify = file_get_contents(
                "https://www.google.com/recaptcha/api/siteverify?secret="
                . $secret_key .
                "&response=" . $_POST['g-recaptcha-response']
            );

            $captcha_success = json_decode($verify);

            if (!$captcha_success->success) {
                $error = 'Xác thực CAPTCHA thất bại!';
            }
        }
    }
    // ==================================================

    // Kiểm tra dữ liệu rỗng
    if (empty($username) || empty($password)) {
        $error = 'Vui lòng điền đầy đủ thông tin!';
    }

    // ======== CHỈ SỬA else thành else if =========
    else if (empty($error)) {
        try {
            // Tìm user theo username
            $sql = "SELECT * FROM users WHERE username = ?";
            $stmt = $conn->prepare($sql);
            $stmt->execute([$username]);

            if ($stmt->rowCount() > 0) {
                $user = $stmt->fetch();

                // Kiểm tra mật khẩu
                if (password_verify($password, $user['Password'])) {
                    // Đăng nhập thành công
                    $_SESSION['user_id'] = $user['ID'];
                    $_SESSION['username'] = $user['Username'];
                    $_SESSION['role'] = $user['Role'];
                    $_SESSION['name'] = $user['Name'];
                    $_SESSION['login_attempts'] = 0;

                    if ($user['Role'] === 1) {
                        header("Location: /Case_Study/admin/dashboard.php");
                    } else {
                        header("Location: /Case_Study/index.php");
                    }
                    exit();
                }
                else {
                    // Mật khẩu sai
                    $_SESSION['login_attempts']++;
                    $error = 'Tên đăng nhập hoặc mật khẩu sai!';
                }
            }
            else {
                // Username không tồn tại
                $_SESSION['login_attempts']++;
                $error = 'Tên đăng nhập hoặc mật khẩu sai!';
            }

            // Nếu sai 3 lần thì bật reCAPTCHA
            if ($_SESSION['login_attempts'] >= 3) {
                $show_recaptcha = true;
            }

        } catch (PDOException $e) {
            $error = 'Lỗi: ' . $e->getMessage();
        }
    }
}

// Sai quá 3 lần thì bật Capcha lên
if ($_SESSION['login_attempts'] >= 3) {
    $show_recaptcha = true;
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng nhập - GTPT</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">

    <?php if ($show_recaptcha): ?>
        <script src="https://www.google.com/recaptcha/api.js" async defer></script>
    <?php endif; ?>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: linear-gradient(135deg, #0066cc 0%, #3b82f6 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
        }

        .login-wrapper {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0;
            max-width: 900px;
            width: 100%;
            background: #fff;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.15);
        }

        .login-brand {
            background: linear-gradient(135deg, #0066cc 0%, #3b82f6 100%);
            color: #fff;
            padding: 3rem 2rem;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
        }

        .login-brand i {
            font-size: 4rem;
            margin-bottom: 1rem;
            opacity: 0.9;
        }

        .login-brand h2 {
            font-size: 1.75rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            color: #fff;
        }

        .login-brand p {
            font-size: 0.95rem;
            opacity: 0.9;
            color: rgba(255, 255, 255, 0.9);
        }

        .login-form {
            padding: 3rem 2.5rem;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .login-form h1 {
            font-size: 1.75rem;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 0.5rem;
        }

        .login-form .subtitle {
            color: #6b7280;
            font-size: 0.95rem;
            margin-bottom: 2rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            font-weight: 500;
            color: #374151;
            margin-bottom: 0.5rem;
            font-size: 0.95rem;
        }

        .form-control {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            font-size: 0.95rem;
            font-family: 'Inter', sans-serif;
            transition: all 0.3s ease;
            background-color: #f9fafb;
        }

        .form-control::placeholder {
            color: #9ca3af;
        }

        .form-control:focus {
            outline: none;
            background-color: #fff;
            border-color: #0066cc;
            box-shadow: 0 0 0 3px rgba(0, 102, 204, 0.1);
        }

        .form-control:hover {
            border-color: #9ca3af;
        }

        .btn-login {
            background: linear-gradient(135deg, #0066cc 0%, #0052a3 100%);
            color: #fff;
            border: none;
            padding: 0.85rem 1.5rem;
            border-radius: 8px;
            font-weight: 600;
            width: 100%;
            font-size: 0.95rem;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 1.5rem;
        }

        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0, 102, 204, 0.3);
        }

        .btn-login:active {
            transform: translateY(0);
        }

        .alert {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            border-left: 4px solid;
            display: flex;
            gap: 0.75rem;
            align-items: flex-start;
        }

        .alert-danger {
            background-color: #fee2e2;
            border-color: #ef4444;
            color: #7f1d1d;
        }

        .alert-success {
            background-color: #d1fae5;
            border-color: #10b981;
            color: #065f46;
        }

        .alert i {
            flex-shrink: 0;
            margin-top: 0.2rem;
            font-size: 1.1rem;
        }

        .btn-close {
            margin-left: auto;
        }

        .g-recaptcha {
            margin: 1.5rem 0;
            display: flex;
            justify-content: center;
        }

        .recaptcha-note {
            background-color: #fef3c7;
            border: 1px solid #fcd34d;
            border-radius: 8px;
            padding: 0.75rem 1rem;
            font-size: 0.85rem;
            color: #78350f;
            margin-bottom: 1rem;
            display: flex;
            gap: 0.5rem;
            align-items: flex-start;
        }

        .recaptcha-note i {
            flex-shrink: 0;
            margin-top: 0.2rem;
        }

        .register-link {
            text-align: center;
            margin-top: 2rem;
            padding-top: 1.5rem;
            border-top: 1px solid #e5e7eb;
        }

        .register-link p {
            color: #6b7280;
            font-size: 0.95rem;
        }

        .register-link a {
            color: #0066cc;
            text-decoration: none;
            font-weight: 600;
            transition: color 0.3s ease;
        }

        .register-link a:hover {
            color: #0052a3;
        }

        @media (max-width: 768px) {
            .login-wrapper {
                grid-template-columns: 1fr;
                max-width: 100%;
                margin: 1rem;
            }

            .login-brand {
                padding: 2rem 1.5rem;
                display: none;
            }

            .login-form {
                padding: 2rem 1.5rem;
            }

            .login-form h1 {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>

<div class="login-wrapper">
    <!-- Brand Section -->
    <div class="login-brand">
        <i class="bi bi-building"></i>
        <h2>GTPT</h2>
        <p>Nền tảng tìm phòng trọ hàng đầu</p>
    </div>

    <!-- Login Form -->
    <div class="login-form">
        <h1>Đăng nhập</h1>
        <p class="subtitle">Nhập thông tin của bạn để tiếp tục</p>

        <?php if ($error): ?>
            <div class="alert alert-danger" role="alert">
                <i class="bi bi-exclamation-circle-fill"></i>
                <div>
                    <strong>Lỗi:</strong> <?php echo $error; ?>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" style="width: auto; height: auto; margin-left: auto;"></button>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success" role="alert">
                <i class="bi bi-check-circle-fill"></i>
                <div><?php echo $success; ?></div>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label for="username">
                    <i class="bi bi-person"></i> Tên đăng nhập
                </label>
                <input
                    type="text"
                    class="form-control"
                    id="username"
                    name="username"
                    placeholder="Nhập tên đăng nhập"
                    value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>"
                    required
                    autofocus
                >
            </div>

            <div class="form-group">
                <label for="password">
                    <i class="bi bi-lock"></i> Mật khẩu
                </label>
                <input
                    type="password"
                    class="form-control"
                    id="password"
                    name="password"
                    placeholder="Nhập mật khẩu"
                    required
                >
            </div>

            <?php if ($show_recaptcha): ?>
                <div class="recaptcha-note">
                    <i class="bi bi-info-circle"></i>
                    <span>Bạn đã nhập sai mật khẩu 3 lần. Vui lòng xác nhận reCAPTCHA.</span>
                </div>
                <div class="g-recaptcha" data-sitekey="6LedB_ksAAAAAPXAIL7slvUXttiqLXvovVoQLAlr"></div>
            <?php endif; ?>

            <button type="submit" class="btn btn-login">
                <i class="bi bi-box-arrow-in-right"></i> Đăng nhập
            </button>
        </form>

        <div class="register-link">
            <p>Chưa có tài khoản? <a href="register.php">Đăng ký tại đây</a></p>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>