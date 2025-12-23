<?php
session_start();
require_once '../config/database.php';

if ($_SESSION['role'] != 'admin') {
    header('Location: ../dashboard/');
    exit;
}

$title = 'Detail Pengumuman';
$db = new Database();
$conn = $db->getConnection();

$id = $_GET['id'] ?? 0;

// Get pengumuman data with creator info
$stmt = $conn->prepare("
    SELECT p.*, u.nama_lengkap as pembuat 
    FROM pengumuman p 
    JOIN users u ON p.created_by = u.id 
    WHERE p.id = ?
");
$stmt->execute([$id]);
$pengumuman = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$pengumuman) {
    header('Location: index.php?error=not_found');
    exit;
}

// Get notification count
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM notifikasi WHERE pengumuman_id = ?");
$stmt->execute([$id]);
$notif_count = $stmt->fetch()['total'];

include '../includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Detail Pengumuman</h2>
            <div>
                <a href="edit.php?id=<?= $id ?>" class="btn btn-primary me-2">
                    <i class="fas fa-edit me-2"></i>Edit
                </a>
                <a href="index.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-2"></i>Kembali
                </a>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><?= htmlspecialchars($pengumuman['judul']) ?></h5>
                    <div>
                        <span class="badge bg-<?= $pengumuman['prioritas'] == 'tinggi' ? 'danger' : ($pengumuman['prioritas'] == 'sedang' ? 'warning' : 'info') ?> me-2">
                            <?= ucfirst($pengumuman['prioritas']) ?>
                        </span>
                        <span class="badge bg-<?= $pengumuman['status'] == 'aktif' ? 'success' : 'secondary' ?>">
                            <?= ucfirst($pengumuman['status']) ?>
                        </span>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div class="mb-4">
                    <?= nl2br(htmlspecialchars($pengumuman['isi'])) ?>
                </div>
                
                <hr>
                
                <div class="row text-muted">
                    <div class="col-md-6">
                        <small>
                            <i class="fas fa-user me-1"></i>
                            Dibuat oleh: <strong><?= htmlspecialchars($pengumuman['pembuat']) ?></strong>
                        </small>
                    </div>
                    <div class="col-md-6 text-end">
                        <small>
                            <i class="fas fa-calendar me-1"></i>
                            <?= date('d F Y, H:i', strtotime($pengumuman['created_at'])) ?> WIB
                        </small>
                    </div>
                </div>
                
                <?php if ($pengumuman['updated_at'] != $pengumuman['created_at']): ?>
                <div class="row text-muted mt-2">
                    <div class="col-12 text-end">
                        <small>
                            <i class="fas fa-edit me-1"></i>
                            Terakhir diupdate: <?= date('d F Y, H:i', strtotime($pengumuman['updated_at'])) ?> WIB
                        </small>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white">
                <h6 class="mb-0">
                    <i class="fas fa-info-circle me-2"></i>Informasi Pengumuman
                </h6>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <small class="text-muted">ID Pengumuman:</small>
                    <p class="mb-0 fw-bold">#<?= $pengumuman['id'] ?></p>
                </div>
                
                <div class="mb-3">
                    <small class="text-muted">Status:</small>
                    <p class="mb-0">
                        <span class="badge bg-<?= $pengumuman['status'] == 'aktif' ? 'success' : 'secondary' ?>">
                            <i class="fas fa-<?= $pengumuman['status'] == 'aktif' ? 'check-circle' : 'times-circle' ?> me-1"></i>
                            <?= ucfirst($pengumuman['status']) ?>
                        </span>
                    </p>
                </div>
                
                <div class="mb-3">
                    <small class="text-muted">Prioritas:</small>
                    <p class="mb-0">
                        <span class="badge bg-<?= $pengumuman['prioritas'] == 'tinggi' ? 'danger' : ($pengumuman['prioritas'] == 'sedang' ? 'warning' : 'info') ?>">
                            <i class="fas fa-<?= $pengumuman['prioritas'] == 'tinggi' ? 'exclamation-triangle' : ($pengumuman['prioritas'] == 'sedang' ? 'exclamation-circle' : 'info-circle') ?> me-1"></i>
                            <?= ucfirst($pengumuman['prioritas']) ?>
                        </span>
                    </p>
                </div>
                
                <div class="mb-3">
                    <small class="text-muted">Jumlah Karakter:</small>
                    <p class="mb-0"><?= strlen($pengumuman['isi']) ?> karakter</p>
                </div>
                
                <div class="mb-3">
                    <small class="text-muted">Notifikasi Terkirim:</small>
                    <p class="mb-0">
                        <span class="badge bg-info">
                            <i class="fas fa-bell me-1"></i>
                            <?= $notif_count ?> notifikasi
                        </span>
                    </p>
                </div>
                
                <hr>
                
                <div class="d-grid gap-2">
                    <a href="edit.php?id=<?= $id ?>" class="btn btn-primary btn-sm">
                        <i class="fas fa-edit me-2"></i>Edit Pengumuman
                    </a>
                    <a href="?delete=<?= $id ?>" 
                       class="btn btn-outline-danger btn-sm"
                       onclick="return confirm('Apakah Anda yakin ingin menghapus pengumuman ini?')">
                        <i class="fas fa-trash me-2"></i>Hapus Pengumuman
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
