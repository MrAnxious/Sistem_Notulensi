<?php
session_start();
require_once '../config/database.php';

$title = 'Dashboard';
$db = new Database();
$conn = $db->getConnection();

// Statistik untuk admin
if ($_SESSION['role'] == 'admin') {
    $stats = [];
    
    // Total users (hapus kondisi status karena kolom sudah dihapus)
    $stmt = $conn->query("SELECT COUNT(*) as total FROM users");
    $stats['total_users'] = $stmt->fetch()['total'];
    
    // Total jadwal bulan ini
    $stmt = $conn->query("SELECT COUNT(*) as total FROM jadwal_rapat WHERE MONTH(tanggal) = MONTH(CURRENT_DATE()) AND YEAR(tanggal) = YEAR(CURRENT_DATE())");
    $stats['jadwal_bulan_ini'] = $stmt->fetch()['total'];
    
    // Pengumuman aktif
    $stmt = $conn->query("SELECT COUNT(*) as total FROM pengumuman WHERE status = 'aktif'");
    $stats['pengumuman_aktif'] = $stmt->fetch()['total'];
    
    // Notifikasi belum dibaca
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM notifikasi WHERE user_id = ? AND status = 'belum_dibaca'");
    $stmt->execute([$_SESSION['user_id']]);
    $stats['notifikasi_belum_dibaca'] = $stmt->fetch()['total'];
}

// Jadwal rapat terbaru dengan filter berdasarkan target peserta
$user_role = $_SESSION['role'];
$where_clause = "";

if ($user_role == 'karyawan') {
    $where_clause = "AND (jr.target_peserta = 'karyawan' OR jr.target_peserta = 'semua')";
} elseif ($user_role == 'kepala_kantor') {
    $where_clause = "AND (jr.target_peserta = 'kepala_kantor' OR jr.target_peserta = 'semua')";
}

$stmt = $conn->prepare("
    SELECT jr.*, u.nama_lengkap as pembuat 
    FROM jadwal_rapat jr 
    JOIN users u ON jr.created_by = u.id 
    WHERE jr.tanggal >= CURRENT_DATE() $where_clause
    ORDER BY jr.tanggal ASC, jr.waktu_mulai ASC 
    LIMIT 5
");
$stmt->execute();
$jadwal_terbaru = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Pengumuman terbaru
$stmt = $conn->prepare("
    SELECT p.*, u.nama_lengkap as pembuat 
    FROM pengumuman p 
    JOIN users u ON p.created_by = u.id 
    WHERE p.status = 'aktif' 
    ORDER BY p.created_at DESC 
    LIMIT 3
");
$stmt->execute();
$pengumuman_terbaru = $stmt->fetchAll(PDO::FETCH_ASSOC);

include '../includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Dashboard</h2>
            <div class="text-muted">
                <i class="fas fa-user me-2"></i>
                Selamat datang, <strong><?= $_SESSION['nama_lengkap'] ?></strong>
                <span class="badge bg-<?= $_SESSION['role'] == 'admin' ? 'danger' : ($_SESSION['role'] == 'kepala_kantor' ? 'warning' : 'primary') ?> ms-2">
                    <?= ucfirst(str_replace('_', ' ', $_SESSION['role'])) ?>
                </span>
            </div>
        </div>
    </div>
</div>

<?php if ($_SESSION['role'] == 'admin'): ?>
<!-- Statistik untuk Admin -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card text-center border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-center align-items-center mb-3">
                    <div class="bg-primary bg-opacity-10 rounded-circle p-3">
                        <i class="fas fa-users fa-2x text-primary"></i>
                    </div>
                </div>
                <h4 class="fw-bold"><?= $stats['total_users'] ?></h4>
                <p class="text-muted mb-0">Total User</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-center border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-center align-items-center mb-3">
                    <div class="bg-success bg-opacity-10 rounded-circle p-3">
                        <i class="fas fa-calendar fa-2x text-success"></i>
                    </div>
                </div>
                <h4 class="fw-bold"><?= $stats['jadwal_bulan_ini'] ?></h4>
                <p class="text-muted mb-0">Rapat Bulan Ini</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-center border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-center align-items-center mb-3">
                    <div class="bg-warning bg-opacity-10 rounded-circle p-3">
                        <i class="fas fa-bullhorn fa-2x text-warning"></i>
                    </div>
                </div>
                <h4 class="fw-bold"><?= $stats['pengumuman_aktif'] ?></h4>
                <p class="text-muted mb-0">Pengumuman Aktif</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-center border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-center align-items-center mb-3">
                    <div class="bg-danger bg-opacity-10 rounded-circle p-3">
                        <i class="fas fa-bell fa-2x text-danger"></i>
                    </div>
                </div>
                <h4 class="fw-bold"><?= $stats['notifikasi_belum_dibaca'] ?></h4>
                <p class="text-muted mb-0">Notifikasi Baru</p>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="row">
    <!-- Jadwal Rapat Terbaru -->
    <div class="col-md-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0">
                    <i class="fas fa-calendar-alt me-2 text-primary"></i>
                    Jadwal Rapat Mendatang
                </h5>
                <a href="../jadwal/<?= $_SESSION['role'] == 'admin' ? 'index.php' : 'view.php' ?>" class="btn btn-sm btn-outline-primary">
                    <i class="fas fa-eye me-1"></i>Lihat Semua
                </a>
            </div>
            <div class="card-body">
                <?php if (empty($jadwal_terbaru)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                        <p class="text-muted">Tidak ada jadwal rapat mendatang</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>Judul</th>
                                    <th>Tanggal</th>
                                    <th>Waktu</th>
                                    <th>Tempat</th>
                                    <th>Target</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($jadwal_terbaru as $jadwal): ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars($jadwal['judul']) ?></strong>
                                        <?php if ($jadwal['deskripsi']): ?>
                                            <br><small class="text-muted"><?= substr(htmlspecialchars($jadwal['deskripsi']), 0, 50) ?>...</small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="fw-bold"><?= date('d/m/Y', strtotime($jadwal['tanggal'])) ?></span>
                                        <br><small class="text-muted"><?= date('l', strtotime($jadwal['tanggal'])) ?></small>
                                    </td>
                                    <td>
                                        <i class="fas fa-clock me-1 text-muted"></i>
                                        <?= date('H:i', strtotime($jadwal['waktu_mulai'])) ?> - <?= date('H:i', strtotime($jadwal['waktu_selesai'])) ?>
                                    </td>
                                    <td>
                                        <i class="fas fa-map-marker-alt me-1 text-muted"></i>
                                        <?= htmlspecialchars($jadwal['tempat']) ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-info">
                                            <?= $jadwal['target_peserta'] == 'semua' ? 'Semua' : ucfirst(str_replace('_', ' ', $jadwal['target_peserta'])) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?= $jadwal['status'] == 'dijadwalkan' ? 'primary' : ($jadwal['status'] == 'berlangsung' ? 'warning' : ($jadwal['status'] == 'selesai' ? 'success' : 'danger')) ?>">
                                            <?= ucfirst($jadwal['status']) ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
<!-- Pengumuman Terbaru -->
<div class="col-md-4">
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0">
                <i class="fas fa-bullhorn me-2 text-warning"></i>
                Pengumuman Terbaru
                <?php if ($_SESSION['role'] != 'admin' && $unread_pengumuman_count > 0): ?>
                    <span class="badge bg-danger ms-1"><?= $unread_pengumuman_count ?> baru</span>
                <?php endif; ?>
            </h5>
            <?php if ($_SESSION['role'] == 'admin'): ?>
                <a href="../pengumuman/" class="btn btn-sm btn-outline-primary">
                    <i class="fas fa-cog me-1"></i>Kelola
                </a>
            <?php else: ?>
                <a href="../pengumuman/view_user.php" class="btn btn-sm btn-outline-primary">
                    <i class="fas fa-eye me-1"></i>Lihat Semua
                </a>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <?php if (empty($pengumuman_terbaru)): ?>
                <div class="text-center py-4">
                    <i class="fas fa-bullhorn fa-3x text-muted mb-3"></i>
                    <p class="text-muted">Tidak ada pengumuman</p>
                </div>
            <?php else: ?>
                <?php foreach ($pengumuman_terbaru as $index => $pengumuman): ?>
                <?php
                // Check if unread for non-admin users
                $is_unread = false;
                if ($_SESSION['role'] != 'admin') {
                    $stmt_check = $conn->prepare("SELECT COUNT(*) as unread FROM notifikasi WHERE user_id = ? AND pengumuman_id = ? AND status = 'belum_dibaca'");
                    $stmt_check->execute([$_SESSION['user_id'], $pengumuman['id']]);
                    $is_unread = $stmt_check->fetch()['unread'] > 0;
                }
                ?>
                <div class="<?= $index < count($pengumuman_terbaru) - 1 ? 'border-bottom' : '' ?> pb-3 mb-3 <?= $is_unread ? 'bg-light rounded p-2' : '' ?>">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <h6 class="mb-0 flex-grow-1">
                            <?php if ($is_unread): ?>
                                <span class="badge bg-danger me-1">BARU</span>
                            <?php endif; ?>
                            <?= htmlspecialchars($pengumuman['judul']) ?>
                        </h6>
                        <span class="badge bg-<?= $pengumuman['prioritas'] == 'tinggi' ? 'danger' : ($pengumuman['prioritas'] == 'sedang' ? 'warning' : 'secondary') ?> ms-2">
                            <?= ucfirst($pengumuman['prioritas']) ?>
                        </span>
                    </div>
                    <p class="text-muted small mb-2">
                        <?= substr(htmlspecialchars($pengumuman['isi']), 0, 80) ?>...
                    </p>
                    <div class="d-flex justify-content-between align-items-center">
                        <small class="text-secondary">
                            <i class="fas fa-user me-1"></i><?= htmlspecialchars($pengumuman['pembuat']) ?>
                        </small>
                        <div>
                            <small class="text-secondary me-2">
                                <i class="fas fa-clock me-1"></i><?= date('d/m/Y', strtotime($pengumuman['created_at'])) ?>
                            </small>
                            <?php if ($_SESSION['role'] != 'admin'): ?>
                                <a href="../pengumuman/detail.php?id=<?= $pengumuman['id'] ?><?= $is_unread ? '&read=1' : '' ?>" class="btn btn-xs btn-outline-primary">
                                    <i class="fas fa-eye"></i>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>


<!-- Quick Actions untuk Admin -->
<?php if ($_SESSION['role'] == 'admin'): ?>
<div class="row mt-4">
    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white">
                <h5 class="mb-0">
                    <i class="fas fa-bolt me-2 text-primary"></i>
                    Aksi Cepat
                </h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3">
                        <a href="../jadwal/add.php" class="btn btn-outline-primary w-100 mb-2">
                            <i class="fas fa-plus me-2"></i>Tambah Jadwal Rapat
                        </a>
                    </div>
                    <div class="col-md-3">
                        <a href="../pengumuman/add.php" class="btn btn-outline-warning w-100 mb-2">
                            <i class="fas fa-bullhorn me-2"></i>Buat Pengumuman
                        </a>
                    </div>
                    <div class="col-md-3">
                        <a href="../users/add.php" class="btn btn-outline-success w-100 mb-2">
                            <i class="fas fa-user-plus me-2"></i>Tambah User
                        </a>
                    </div>
                    <div class="col-md-3">
                        <a href="../notifikasi/" class="btn btn-outline-info w-100 mb-2">
                            <i class="fas fa-bell me-2"></i>Lihat Notifikasi
                            <?php if ($stats['notifikasi_belum_dibaca'] > 0): ?>
                                <span class="badge bg-danger ms-1"><?= $stats['notifikasi_belum_dibaca'] ?></span>
                            <?php endif; ?>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<style>
.card {
    transition: transform 0.2s ease-in-out;
}

.card:hover {
    transform: translateY(-2px);
}

.table th {
    border-top: none;
    font-weight: 600;
    color: #495057;
}

.badge {
    font-size: 0.75em;
}

.btn-outline-primary:hover,
.btn-outline-warning:hover,
.btn-outline-success:hover,
.btn-outline-info:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}
</style>

<?php include '../includes/footer.php'; ?>
