<?php
session_start();
require_once '../config/database.php';

if ($_SESSION['role'] == 'admin') {
    header('Location: index.php');
    exit;
}

$title = 'Pengumuman';
$db = new Database();
$conn = $db->getConnection();

// Mark pengumuman as read when viewed
if (isset($_GET['read'])) {
    $pengumuman_id = $_GET['read'];
    $stmt = $conn->prepare("UPDATE notifikasi SET status = 'sudah_dibaca' WHERE user_id = ? AND pengumuman_id = ?");
    $stmt->execute([$_SESSION['user_id'], $pengumuman_id]);
}

// Filter and search
$search = $_GET['search'] ?? '';
$prioritas_filter = $_GET['prioritas'] ?? '';

$where_conditions = ["p.status = 'aktif'"];  // Diperbaiki: Tambahkan alias 'p' untuk menghindari ambiguitas
$params = [];

if (!empty($search)) {
    $where_conditions[] = "(p.judul LIKE ? OR p.isi LIKE ?)";  // Diperbaiki: Tambahkan alias 'p' untuk kolom judul dan isi
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($prioritas_filter)) {
    $where_conditions[] = "p.prioritas = ?";  // Diperbaiki: Tambahkan alias 'p' untuk prioritas
    $params[] = $prioritas_filter;
}

$where_clause = "WHERE " . implode(" AND ", $where_conditions);

// Get all active pengumuman
try {
    $stmt = $conn->prepare("
        SELECT p.*, u.nama_lengkap as pembuat 
        FROM pengumuman p 
        JOIN users u ON p.created_by = u.id 
        $where_clause
        ORDER BY p.prioritas = 'tinggi' DESC, p.created_at DESC
    ");
    $stmt->execute($params);
    $pengumuman_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Error handling: Log error dan tampilkan pesan ramah
    error_log("Query pengumuman gagal: " . $e->getMessage());
    $pengumuman_list = [];  // Set kosong jika query gagal
    $error_message = "Terjadi kesalahan saat memuat pengumuman. Silakan coba lagi.";
}

// Get unread notifications count
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM notifikasi WHERE user_id = ? AND status = 'belum_dibaca' AND pengumuman_id IS NOT NULL");
$stmt->execute([$_SESSION['user_id']]);
$unread_pengumuman = $stmt->fetch()['total'];

include '../includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>
                <i class="fas fa-bullhorn me-2 text-warning"></i>
                Pengumuman
                <?php if ($unread_pengumuman > 0): ?>
                    <span class="badge bg-danger ms-2"><?= $unread_pengumuman ?> baru</span>
                <?php endif; ?>
            </h2>
            <div class="text-muted">
                <i class="fas fa-info-circle me-1"></i>
                <?= count($pengumuman_list) ?> pengumuman aktif
            </div>
        </div>
    </div>
</div>

<?php if (isset($error_message)): ?>
    <div class="alert alert-warning"><?= $error_message ?></div>
<?php endif; ?>

<!-- Filter and Search -->
<div class="card mb-4 border-0 shadow-sm">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Cari Pengumuman</label>
                <input type="text" class="form-control" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Cari berdasarkan judul atau isi...">
            </div>
            <div class="col-md-4">
                <label class="form-label">Filter Prioritas</label>
                <select class="form-control" name="prioritas">
                    <option value="">Semua Prioritas</option>
                    <option value="tinggi" <?= $prioritas_filter == 'tinggi' ? 'selected' : '' ?>>Tinggi</option>
                    <option value="sedang" <?= $prioritas_filter == 'sedang' ? 'selected' : '' ?>>Sedang</option>
                    <option value="rendah" <?= $prioritas_filter == 'rendah' ? 'selected' : '' ?>>Rendah</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">&nbsp;</label>
                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search me-1"></i>Cari
                    </button>
                    <a href="view_user.php" class="btn btn-outline-secondary">
                        <i class="fas fa-undo me-1"></i>Reset
                    </a>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Pengumuman List -->
<div class="row">
    <?php if (empty($pengumuman_list)): ?>
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center py-5">
                    <i class="fas fa-bullhorn fa-4x text-muted mb-4"></i>
                    <h5 class="text-muted">Tidak ada pengumuman</h5>
                    <p class="text-muted">Belum ada pengumuman yang tersedia saat ini.</p>
                </div>
            </div>
        </div>
    <?php else: ?>
        <?php foreach ($pengumuman_list as $pengumuman): ?>
            <?php
            // Check if this pengumuman is unread
            $stmt = $conn->prepare("SELECT COUNT(*) as unread FROM notifikasi WHERE user_id = ? AND pengumuman_id = ? AND status = 'belum_dibaca'");
            $stmt->execute([$_SESSION['user_id'], $pengumuman['id']]);
            $is_unread = $stmt->fetch()['unread'] > 0;
            ?>
            <div class="col-md-6 mb-4">
                <div class="card border-0 shadow-sm h-100 <?= $is_unread ? 'border-start border-danger border-3' : '' ?>">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <div class="d-flex align-items-center">
                            <?php if ($is_unread): ?>
                                <span class="badge bg-danger me-2">BARU</span>
                            <?php endif; ?>
                            <span class="badge bg-<?= $pengumuman['prioritas'] == 'tinggi' ? 'danger' : ($pengumuman['prioritas'] == 'sedang' ? 'warning' : 'info') ?>">
                                <i class="fas fa-<?= $pengumuman['prioritas'] == 'tinggi' ? 'exclamation-triangle' : ($pengumuman['prioritas'] == 'sedang' ? 'exclamation-circle' : 'info-circle') ?> me-1"></i>
                                <?= ucfirst($pengumuman['prioritas']) ?>
                            </span>
                        </div>
                        <small class="text-muted">
                            <i class="fas fa-calendar me-1"></i>
                            <?= date('d/m/Y H:i', strtotime($pengumuman['created_at'])) ?>
                        </small>
                    </div>
                    <div class="card-body">
                        <h5 class="card-title"><?= htmlspecialchars($pengumuman['judul']) ?></h5>
                        <p class="card-text">
                            <?= strlen($pengumuman['isi']) > 150 ? substr(htmlspecialchars($pengumuman['isi']), 0, 150) . '...' : htmlspecialchars($pengumuman['isi']) ?>
                        </p>
                        <div class="d-flex justify-content-between align-items-center">
                            <small class="text-muted">
                                <i class="fas fa-user me-1"></i>
                                <?= htmlspecialchars($pengumuman['pembuat']) ?>
                            </small>
                            <a href="detail.php?id=<?= $pengumuman['id'] ?><?= $is_unread ? '&read=1' : '' ?>" class="btn btn-primary btn-sm">
                                <i class="fas fa-eye me-1"></i>Baca Selengkapnya
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<style>
.card:hover {
    transform: translateY(-2px);
    transition: transform 0.2s ease-in-out;
}

.border-start {
    border-left-width: 4px !important;
}
</style>

<?php include '../includes/footer.php'; ?>