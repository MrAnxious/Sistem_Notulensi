<?php
session_start();
require_once '../config/database.php';

$title = 'Notifikasi';
$db = new Database();
$conn = $db->getConnection();

// Mark as read
if (isset($_GET['read'])) {
    $id = $_GET['read'];
    $stmt = $conn->prepare("UPDATE notifikasi SET status = 'sudah_dibaca' WHERE id = ? AND user_id = ?");
    $stmt->execute([$id, $_SESSION['user_id']]);
}

// Mark all as read
if (isset($_GET['read_all'])) {
    $stmt = $conn->prepare("UPDATE notifikasi SET status = 'sudah_dibaca' WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    header('Location: index.php');
    exit;
}

// Get notifications
$stmt = $conn->prepare("
    SELECT n.*, p.judul as pengumuman_judul, jr.judul as jadwal_judul 
    FROM notifikasi n 
    LEFT JOIN pengumuman p ON n.pengumuman_id = p.id 
    LEFT JOIN jadwal_rapat jr ON n.jadwal_id = jr.id 
    WHERE n.user_id = ? 
    ORDER BY n.created_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$notifikasi_list = $stmt->fetchAll(PDO::FETCH_ASSOC);

include '../includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Notifikasi</h2>
            <a href="?read_all=1" class="btn btn-outline-primary">
                <i class="fas fa-check-double me-2"></i>Tandai Semua Dibaca
            </a>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <?php if (empty($notifikasi_list)): ?>
            <div class="text-center py-5">
                <i class="fas fa-bell-slash fa-3x text-muted mb-3"></i>
                <p class="text-muted">Tidak ada notifikasi</p>
            </div>
        <?php else: ?>
            <?php foreach ($notifikasi_list as $notif): ?>
            <div class="d-flex align-items-start mb-3 p-3 border rounded <?= $notif['status'] == 'belum_dibaca' ? 'bg-light' : '' ?>">
                <div class="me-3">
                    <i class="fas fa-<?= $notif['jadwal_id'] ? 'calendar' : 'bullhorn' ?> fa-lg text-primary"></i>
                </div>
                <div class="flex-grow-1">
                    <h6 class="mb-1"><?= htmlspecialchars($notif['judul']) ?></h6>
                    <p class="mb-1"><?= htmlspecialchars($notif['pesan']) ?></p>
                    <small class="text-muted">
                        <i class="fas fa-clock me-1"></i>
                        <?= date('d/m/Y H:i', strtotime($notif['created_at'])) ?>
                    </small>
                </div>
                <div>
                    <?php if ($notif['status'] == 'belum_dibaca'): ?>
                        <a href="?read=<?= $notif['id'] ?>" class="btn btn-sm btn-outline-primary">
                            <i class="fas fa-check"></i>
                        </a>
                    <?php else: ?>
                        <span class="badge bg-success">Dibaca</span>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
