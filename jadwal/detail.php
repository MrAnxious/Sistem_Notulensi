<?php
session_start();
require_once '../config/database.php';

if ($_SESSION['role'] == 'admin') {
    header('Location: index.php');
    exit;
}

$title = 'Detail Rapat';
$db = new Database();
$conn = $db->getConnection();

$id = $_GET['id'] ?? 0;

// Get jadwal detail
$stmt = $conn->prepare("
    SELECT jr.*, u.nama_lengkap as pembuat 
    FROM jadwal_rapat jr 
    JOIN users u ON jr.created_by = u.id 
    WHERE jr.id = ?
");
$stmt->execute([$id]);
$jadwal = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$jadwal) {
    header('Location: view.php');
    exit;
}

// Check if user is allowed to see this meeting
$user_role = $_SESSION['role'];
if ($jadwal['target_peserta'] == 'karyawan' && $user_role != 'karyawan') {
    header('Location: view.php?error=not_allowed');
    exit;
}
if ($jadwal['target_peserta'] == 'kepala_kantor' && $user_role != 'kepala_kantor') {
    header('Location: view.php?error=not_allowed');
    exit;
}

// Get peserta rapat
$stmt = $conn->prepare("
    SELECT pr.*, u.nama_lengkap, u.role 
    FROM peserta_rapat pr 
    JOIN users u ON pr.user_id = u.id 
    WHERE pr.jadwal_id = ?
    ORDER BY u.nama_lengkap
");
$stmt->execute([$id]);
$peserta = $stmt->fetchAll(PDO::FETCH_ASSOC);

include '../includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Detail Rapat</h2>
            <a href="view.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left me-2"></i>Kembali
            </a>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Informasi Rapat</h5>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-sm-3"><strong>Judul:</strong></div>
                    <div class="col-sm-9"><?= htmlspecialchars($jadwal['judul']) ?></div>
                </div>
                
                <?php if ($jadwal['deskripsi']): ?>
                <div class="row mb-3">
                    <div class="col-sm-3"><strong>Deskripsi:</strong></div>
                    <div class="col-sm-9"><?= nl2br(htmlspecialchars($jadwal['deskripsi'])) ?></div>
                </div>
                <?php endif; ?>
                
                <div class="row mb-3">
                    <div class="col-sm-3"><strong>Tanggal:</strong></div>
                    <div class="col-sm-9"><?= date('d F Y', strtotime($jadwal['tanggal'])) ?></div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-sm-3"><strong>Waktu:</strong></div>
                    <div class="col-sm-9"><?= date('H:i', strtotime($jadwal['waktu_mulai'])) ?> - <?= date('H:i', strtotime($jadwal['waktu_selesai'])) ?> WIB</div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-sm-3"><strong>Tempat:</strong></div>
                    <div class="col-sm-9"><?= htmlspecialchars($jadwal['tempat']) ?></div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-sm-3"><strong>Status:</strong></div>
                    <div class="col-sm-9">
                        <span class="badge bg-<?= $jadwal['status'] == 'dijadwalkan' ? 'primary' : ($jadwal['status'] == 'berlangsung' ? 'warning' : ($jadwal['status'] == 'selesai' ? 'success' : 'danger')) ?> fs-6">
                            <?= ucfirst($jadwal['status']) ?>
                        </span>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-sm-3"><strong>Target Peserta:</strong></div>
                    <div class="col-sm-9">
                        <span class="badge bg-info fs-6">
                            <?= $jadwal['target_peserta'] == 'semua' ? 'Semua' : ucfirst(str_replace('_', ' ', $jadwal['target_peserta'])) ?>
                        </span>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-sm-3"><strong>Dibuat oleh:</strong></div>
                    <div class="col-sm-9"><?= htmlspecialchars($jadwal['pembuat']) ?></div>
                </div>
                
                <div class="row">
                    <div class="col-sm-3"><strong>Dibuat pada:</strong></div>
                    <div class="col-sm-9"><?= date('d F Y H:i', strtotime($jadwal['created_at'])) ?> WIB</div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Daftar Peserta</h5>
            </div>
            <div class="card-body">
                <?php if (empty($peserta)): ?>
                    <p class="text-muted text-center">Belum ada peserta terdaftar</p>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($peserta as $p): ?>
                        <div class="list-group-item px-0">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-1"><?= htmlspecialchars($p['nama_lengkap']) ?></h6>
                                    <small class="text-muted"><?= ucfirst(str_replace('_', ' ', $p['role'])) ?></small>
                                </div>
                                <span class="badge bg-<?= $p['status_kehadiran'] == 'hadir' ? 'success' : ($p['status_kehadiran'] == 'tidak_hadir' ? 'danger' : 'secondary') ?>">
                                    <?= ucfirst(str_replace('_', ' ', $p['status_kehadiran'])) ?>
                                </span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
