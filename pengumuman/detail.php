<?php
session_start();
require_once '../config/database.php';

if ($_SESSION['role'] == 'admin') {
    header('Location: view.php?id=' . ($_GET['id'] ?? 0));
    exit;
}

$title = 'Detail Pengumuman';
$db = new Database();
$conn = $db->getConnection();

$id = $_GET['id'] ?? 0;

// Get pengumuman data
$stmt = $conn->prepare("
    SELECT p.*, u.nama_lengkap as pembuat 
    FROM pengumuman p 
    JOIN users u ON p.created_by = u.id 
    WHERE p.id = ? AND p.status = 'aktif'
");
$stmt->execute([$id]);
$pengumuman = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$pengumuman) {
    header('Location: view_user.php?error=not_found');
    exit;
}

// Mark as read if requested
if (isset($_GET['read'])) {
    $stmt = $conn->prepare("UPDATE notifikasi SET status = 'sudah_dibaca' WHERE user_id = ? AND pengumuman_id = ?");
    $stmt->execute([$_SESSION['user_id'], $id]);
}

// Check if user has unread notification for this pengumuman
$stmt = $conn->prepare("SELECT COUNT(*) as unread FROM notifikasi WHERE user_id = ? AND pengumuman_id = ? AND status = 'belum_dibaca'");
$stmt->execute([$_SESSION['user_id'], $id]);
$is_unread = $stmt->fetch()['unread'] > 0;

include '../includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Detail Pengumuman</h2>
            <a href="view_user.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left me-2"></i>Kembali
            </a>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="card border-0 shadow-sm <?= $is_unread ? 'border-start border-danger border-3' : '' ?>">
            <div class="card-header bg-white">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center">
                        <?php if ($is_unread): ?>
                            <span class="badge bg-danger me-2">BARU</span>
                        <?php endif; ?>
                        <h5 class="mb-0"><?= htmlspecialchars($pengumuman['judul']) ?></h5>
                    </div>
                    <span class="badge bg-<?= $pengumuman['prioritas'] == 'tinggi' ? 'danger' : ($pengumuman['prioritas'] == 'sedang' ? 'warning' : 'info') ?>">
                        <i class="fas fa-<?= $pengumuman['prioritas'] == 'tinggi' ? 'exclamation-triangle' : ($pengumuman['prioritas'] == 'sedang' ? 'exclamation-circle' : 'info-circle') ?> me-1"></i>
                        Prioritas <?= ucfirst($pengumuman['prioritas']) ?>
                    </span>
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
                            Dipublikasikan oleh: <strong><?= htmlspecialchars($pengumuman['pembuat']) ?></strong>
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
                            Terakhir diperbarui: <?= date('d F Y, H:i', strtotime($pengumuman['updated_at'])) ?> WIB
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
                    <small class="text-muted">Prioritas:</small>
                    <p class="mb-0">
                        <span class="badge bg-<?= $pengumuman['prioritas'] == 'tinggi' ? 'danger' : ($pengumuman['prioritas'] == 'sedang' ? 'warning' : 'info') ?>">
                            <i class="fas fa-<?= $pengumuman['prioritas'] == 'tinggi' ? 'exclamation-triangle' : ($pengumuman['prioritas'] == 'sedang' ? 'exclamation-circle' : 'info-circle') ?> me-1"></i>
                            <?= ucfirst($pengumuman['prioritas']) ?>
                        </span>
                    </p>
                </div>
                
                <div class="mb-3">
                    <small class="text-muted">Dipublikasikan:</small>
                    <p class="mb-0"><?= date('d F Y', strtotime($pengumuman['created_at'])) ?></p>
                    <small class="text-muted"><?= date('H:i', strtotime($pengumuman['created_at'])) ?> WIB</small>
                </div>
                
                <div class="mb-3">
                    <small class="text-muted">Oleh:</small>
                    <p class="mb-0">
                        <div class="d-flex align-items-center">
                            <div class="avatar-circle bg-primary me-2">
                                <?= strtoupper(substr($pengumuman['pembuat'], 0, 1)) ?>
                            </div>
                            <strong><?= htmlspecialchars($pengumuman['pembuat']) ?></strong>
                        </div>
                    </p>
                </div>
                
                <div class="mb-3">
                    <small class="text-muted">Jumlah Karakter:</small>
                    <p class="mb-0"><?= strlen($pengumuman['isi']) ?> karakter</p>
                </div>
                
                <?php if ($is_unread): ?>
                <div class="alert alert-info">
                    <i class="fas fa-bell me-2"></i>
                    <small>Pengumuman ini baru untuk Anda. Status akan otomatis berubah menjadi "dibaca".</small>
                </div>
                
                <script>
                // Auto mark as read after 3 seconds
                setTimeout(function() {
                    window.location.href = '?id=<?= $id ?>&read=1';
                }, 3000);
                </script>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<style>
.avatar-circle {
    width: 30px;
    height: 30px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: bold;
    font-size: 12px;
}

.border-start {
    border-left-width: 4px !important;
}
</style>

<?php include '../includes/footer.php'; ?>
