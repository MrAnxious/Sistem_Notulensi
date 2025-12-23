<?php
// Pastikan session dimulai hanya jika belum ada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Cek login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

// Inisialisasi Database untuk Notifikasi
$db_notif = new Database();
$conn_notif = $db_notif->getConnection();

// Ambil jumlah notifikasi belum dibaca (Total)
$stmt_notif = $conn_notif->prepare("SELECT COUNT(*) as total FROM notifikasi WHERE user_id = ? AND status = 'belum_dibaca'");
$stmt_notif->execute([$_SESSION['user_id']]);
$unread_count = $stmt_notif->fetch()['total'];

// Ambil jumlah pengumuman baru (Khusus badge menu Pengumuman)
$stmt_pengumuman = $conn_notif->prepare("SELECT COUNT(*) as total FROM notifikasi WHERE user_id = ? AND status = 'belum_dibaca' AND pengumuman_id IS NOT NULL");
$stmt_pengumuman->execute([$_SESSION['user_id']]);
$unread_pengumuman_count = $stmt_pengumuman->fetch()['total'];

// Fungsi untuk cek menu aktif
function is_active($page_name) {
    $current_uri = $_SERVER['REQUEST_URI'];
    if (strpos($current_uri, $page_name) !== false) {
        return 'active';
    }
    return '';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?? 'Sistem Jadwal ATR/BPN' ?></title>
    
    <!-- CSS Dependencies -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary-color: #2c3e50;
            --secondary-color: #34495e;
            --accent-color: #3498db;
            --bg-color: #f4f6f9;
            --text-color: #333;
            --sidebar-width: 260px;
        }
        
        body {
            background-color: var(--bg-color);
            font-family: 'Inter', sans-serif;
            color: var(--text-color);
            overflow-x: hidden;
        }

        /* Navbar Styling */
        .navbar {
            background: white !important;
            box-shadow: 0 2px 15px rgba(0,0,0,0.04);
            height: 70px;
            z-index: 1030;
        }

        .navbar-brand {
            font-weight: 700;
            color: var(--primary-color) !important;
            font-size: 1.1rem;
        }

        /* Sidebar Styling */
        .sidebar-container {
            width: var(--sidebar-width);
            position: fixed;
            top: 70px;
            left: 0;
            height: calc(100vh - 70px);
            background: var(--primary-color);
            transition: all 0.3s;
            z-index: 1020;
            overflow-y: auto;
        }

        .main-content-wrapper {
            margin-left: var(--sidebar-width);
            margin-top: 70px;
            padding: 30px;
            transition: all 0.3s;
            min-height: calc(100vh - 70px);
        }

        .nav-link {
            color: rgba(255,255,255,0.7);
            padding: 12px 20px;
            margin: 4px 15px;
            border-radius: 8px;
            font-weight: 500;
            display: flex;
            align-items: center;
            transition: all 0.2s ease;
        }

        .nav-link:hover {
            color: white;
            background-color: rgba(255,255,255,0.1);
            transform: translateX(5px);
        }

        .nav-link.active {
            background-color: var(--accent-color);
            color: white;
            box-shadow: 0 4px 10px rgba(0,0,0,0.2);
        }

        .nav-link i {
            width: 25px;
            text-align: center;
            margin-right: 10px;
        }

        /* Badge Styling */
        .badge-notification {
            background-color: #e74c3c;
            color: white;
            font-size: 0.7rem;
            padding: 3px 8px;
            border-radius: 12px;
            margin-left: auto;
            font-weight: 700;
            box-shadow: 0 2px 5px rgba(231, 76, 60, 0.4);
        }

        /* Card Styling Global */
        .card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.05);
            background: white;
        }

        .card-header {
            background: white;
            border-bottom: 1px solid rgba(0,0,0,0.05);
            padding: 1.25rem;
            font-weight: 600;
        }

        /* Responsive Design */
        @media (max-width: 991.98px) {
            .sidebar-container {
                left: -100%;
            }
            .sidebar-open .sidebar-container {
                left: 0;
            }
            .main-content-wrapper {
                margin-left: 0;
            }
            .sidebar-overlay {
                display: none;
                position: fixed;
                top: 0; left: 0; right: 0; bottom: 0;
                background: rgba(0,0,0,0.5);
                z-index: 1015;
            }
            .sidebar-open .sidebar-overlay {
                display: block;
            }
        }
    </style>
</head>
<body>

    <!-- Overlay untuk Mobile -->
    <div class="sidebar-overlay" onclick="toggleSidebar()"></div>

    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg fixed-top">
        <div class="container-fluid px-4">
            <!-- Tombol Toggle Sidebar Mobile -->
            <button class="btn btn-link text-dark d-lg-none me-2" onclick="toggleSidebar()">
                <i class="fas fa-bars fa-lg"></i>
            </button>

            <a class="navbar-brand d-flex align-items-center" href="../dashboard/">
                <img src="../img/logo.jpeg" alt="Logo" width="35" height="35" class="me-2 rounded-circle object-fit-cover" onerror="this.style.display='none'">
                <span class="d-none d-sm-inline">Sistem Jadwal ATR/BPN</span>
                <span class="d-inline d-sm-none">Sistem Jadwal</span>
            </a>

            <div class="d-flex align-items-center ms-auto">
                <div class="dropdown">
                    <a class="nav-link text-dark dropdown-toggle d-flex align-items-center p-0" href="#" role="button" data-bs-toggle="dropdown">
                        <div class="d-none d-md-block text-end me-2" style="line-height: 1.2;">
                            <small class="d-block fw-bold"><?= htmlspecialchars($_SESSION['nama_lengkap']) ?></small>
                            <small class="text-muted" style="font-size: 0.75rem;"><?= ucfirst(str_replace('_', ' ', $_SESSION['role'])) ?></small>
                        </div>
                        <div class="position-relative">
                            <img src="https://ui-avatars.com/api/?name=<?= urlencode($_SESSION['nama_lengkap']) ?>&background=random" class="rounded-circle" width="40" height="40">
                            <?php if ($unread_count > 0): ?>
                                <span class="position-absolute top-0 start-100 translate-middle p-1 bg-danger border border-light rounded-circle">
                                    <span class="visually-hidden">New alerts</span>
                                </span>
                            <?php endif; ?>
                        </div>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end border-0 shadow-lg mt-2">
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="../auth/logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>

    <!-- Sidebar -->
    <div class="sidebar-container" id="sidebar">
        <div class="py-4">
            <p class="text-uppercase text-white-50 px-4 mb-2 small fw-bold" style="font-size: 0.7rem; letter-spacing: 1px;">Menu Utama</p>
            <ul class="nav flex-column">
                <li class="nav-item">
                    <a class="nav-link <?= is_active('dashboard') ?>" href="../dashboard/">
                        <i class="fas fa-home"></i> Dashboard
                    </a>
                </li>
                
                <?php if ($_SESSION['role'] == 'admin'): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= is_active('jadwal') ?>" href="../jadwal/">
                            <i class="fas fa-calendar-alt"></i> Kelola Jadwal
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= is_active('users') ?>" href="../users/">
                            <i class="fas fa-users-cog"></i> Kelola User
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= is_active('pengumuman') ?>" href="../pengumuman/">
                            <i class="fas fa-bullhorn"></i> Kelola Pengumuman
                        </a>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link <?= is_active('jadwal') ?>" href="../jadwal/view.php">
                            <i class="fas fa-calendar-day"></i> Lihat Jadwal
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= is_active('pengumuman') ?>" href="../pengumuman/view_user.php">
                            <i class="fas fa-newspaper"></i> 
                            Pengumuman
                            <?php if ($unread_pengumuman_count > 0): ?>
                                <span class="badge-notification"><?= $unread_pengumuman_count ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                <?php endif; ?>

                <li class="nav-item">
                    <a class="nav-link <?= is_active('notifikasi') ?>" href="../notifikasi/">
                        <i class="fas fa-bell"></i> 
                        Notifikasi
                        <?php if ($unread_count > 0): ?>
                            <span class="badge-notification"><?= $unread_count ?></span>
                        <?php endif; ?>
                    </a>
                </li>
            </ul>

            <div class="mt-4 px-4">
                <hr class="border-secondary opacity-50">
            </div>
            
            <p class="text-uppercase text-white-50 px-4 mb-2 small fw-bold" style="font-size: 0.7rem; letter-spacing: 1px;">Sistem</p>
            <ul class="nav flex-column">
                <li class="nav-item">
                    <a class="nav-link text-danger" href="../auth/logout.php">
                        <i class="fas fa-power-off"></i> Logout
                    </a>
                </li>
            </ul>
        </div>
    </div>

    <!-- Main Content Wrapper -->
    <div class="main-content-wrapper">
        <div class="container-fluid p-0">
            <!-- Javascript for Mobile Sidebar -->
            <script>
                function toggleSidebar() {
                    document.body.classList.toggle('sidebar-open');
                }
            </script>
