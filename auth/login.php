<?php 
session_start();

// PERBAIKAN: Gunakan '../' karena file ini ada di dalam folder 'auth'
require_once '../config/database.php'; 

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];

    $db = new Database();
    $conn = $db->getConnection();

    $stmt = $conn->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    // Verifikasi password
    if ($user && $password === $user['password']) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
        $_SESSION['role'] = $user['role'];

        // PERBAIKAN: Redirect ke folder dashboard yang ada di root
        header('Location: ../dashboard/');
        exit;
    } else {
        $error = "Username atau password salah!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sistem Notulensi ATR/BPN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            /* Background pattern dengan overlay gelap */
            background-image: linear-gradient(rgba(33, 37, 41, 0.8), rgba(33, 37, 41, 0.9)), url('https://images.unsplash.com/photo-1497366216548-37526070297c?ixlib=rb-1.2.1&auto=format&fit=crop&w=1950&q=80');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            min-height: 100vh;
            font-family: 'Inter', sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .login-container {
            width: 100%;
            max-width: 420px;
            padding: 15px;
        }

        .card {
            border: none;
            border-radius: 16px;
            /* Glassmorphism Effect */
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            box-shadow: 0 15px 35px rgba(0,0,0,0.2);
            overflow: hidden;
        }

        .brand-header {
            text-align: center;
            padding: 2.5rem 2rem 1.5rem;
            background: white;
            border-bottom: 1px solid rgba(0,0,0,0.05);
        }

        .logo-img {
            width: 80px;
            height: 80px;
            object-fit: contain;
            margin-bottom: 1rem;
            filter: drop-shadow(0 4px 6px rgba(0,0,0,0.1));
        }

        .app-title {
            font-weight: 700;
            color: #2c3e50;
            font-size: 1.25rem;
            line-height: 1.4;
            margin-bottom: 0.5rem;
        }

        .app-subtitle {
            font-size: 0.875rem;
            color: #6c757d;
            font-weight: 400;
        }

        .card-body {
            padding: 2rem;
        }

        .form-label {
            font-size: 0.85rem;
            font-weight: 600;
            color: #495057;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 0.5rem;
        }

        .form-control {
            padding: 0.75rem 1rem;
            border-radius: 8px;
            border: 2px solid #e9ecef;
            font-size: 0.95rem;
            transition: all 0.2s;
        }

        .form-control:focus {
            border-color: #0d6efd;
            box-shadow: 0 0 0 4px rgba(13, 110, 253, 0.1);
        }

        .input-group-text {
            background: transparent;
            border: 2px solid #e9ecef;
            border-right: none;
            color: #adb5bd;
        }
        
        .form-control-icon {
            border-left: none;
        }

        .btn-primary {
            background-color: #2c3e50;
            border-color: #2c3e50;
            padding: 0.8rem;
            font-weight: 600;
            border-radius: 8px;
            letter-spacing: 0.5px;
            margin-top: 1rem;
        }

        .btn-primary:hover {
            background-color: #1a252f;
            border-color: #1a252f;
            transform: translateY(-1px);
        }

        .password-toggle {
            cursor: pointer;
            z-index: 10;
            background: transparent;
            border: 2px solid #e9ecef;
            border-left: none;
            color: #6c757d;
        }
        
        .password-toggle:hover {
            color: #2c3e50;
            background: #f8f9fa;
        }

        .footer-text {
            color: rgba(255,255,255,0.7);
            font-size: 0.8rem;
            text-align: center;
            margin-top: 1.5rem;
            text-shadow: 0 1px 2px rgba(0,0,0,0.5);
        }

        .alert-custom {
            border-radius: 8px;
            font-size: 0.9rem;
            border: none;
            background-color: #fee2e2;
            color: #991b1b;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="card">
            <div class="brand-header">
                <!-- PERBAIKAN: Path gambar menggunakan '../' -->
                <img src="../img/logo.jpeg" alt="Logo ATR/BPN" class="logo-img" onerror="this.src='https://upload.wikimedia.org/wikipedia/commons/5/51/Logo_BPN-Kementerian_ATR_%282017%29.png'">
                <h4 class="app-title">Sistem Notulensi</h4>
                <p class="app-subtitle">Kantor Pertanahan Kabupaten Kudus</p>
            </div>
            
            <div class="card-body">
                <?php if (isset($error)): ?>
                    <div class="alert alert-custom d-flex align-items-center mb-4" role="alert">
                        <i class="fas fa-exclamation-circle me-2"></i>
                        <div><?= htmlspecialchars($error) ?></div>
                    </div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="mb-3">
                        <label class="form-label">Username</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="far fa-user"></i></span>
                            <input type="text" class="form-control form-control-icon" name="username" placeholder="Masukkan NIP/Username" required autocomplete="username">
                        </div>
                    </div>

                    <div class="mb-4">
                        <div class="d-flex justify-content-between">
                            <label class="form-label">Password</label>
                        </div>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-lock-open"></i></span>
                            <input type="password" class="form-control form-control-icon" name="password" id="loginPassword" placeholder="Masukkan password" required autocomplete="current-password">
                            <button class="btn password-toggle" type="button" id="toggleLoginPassword">
                                <i class="far fa-eye" id="loginEyeIcon"></i>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 shadow-sm">
                        <i class="fas fa-sign-in-alt me-2"></i>MASUK APLIKASI
                    </button>
                </form>
            </div>
        </div>
        
        <div class="footer-text">
            <p class="mb-1">&copy; <?= date('Y') ?> Kantor Pertanahan Kabupaten Kudus</p>
            <small>Kementerian Agraria dan Tata Ruang/Badan Pertanahan Nasional</small>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Toggle password visibility
        document.getElementById('toggleLoginPassword').addEventListener('click', function() {
            const passwordField = document.getElementById('loginPassword');
            const eyeIcon = document.getElementById('loginEyeIcon');

            if (passwordField.type === 'password') {
                passwordField.type = 'text';
                eyeIcon.classList.remove('fa-eye');
                eyeIcon.classList.add('fa-eye-slash');
            } else {
                passwordField.type = 'password';
                eyeIcon.classList.remove('fa-eye-slash');
                eyeIcon.classList.add('fa-eye');
            }
        });

        // Loading state
        document.querySelector('form').addEventListener('submit', function() {
            const btn = document.querySelector('button[type="submit"]');
            const originalContent = btn.innerHTML;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Memproses...';
            btn.disabled = true;
            
            // Safety timeout
            setTimeout(() => {
                btn.disabled = false;
                btn.innerHTML = originalContent;
            }, 5000);
        });
    </script>
</body>
</html>
