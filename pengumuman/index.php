<?php
session_start();
require_once '../config/database.php';

if ($_SESSION['role'] != 'admin') {
    header('Location: ../dashboard/');
    exit;
}

$title = 'Kelola Pengumuman';
$db = new Database();
$conn = $db->getConnection();

// Handle delete
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    try {
        $conn->beginTransaction();
        
        // Delete related notifications first
        $stmt = $conn->prepare("DELETE FROM notifikasi WHERE pengumuman_id = ?");
        $stmt->execute([$id]);
        
        // Delete pengumuman
        $stmt = $conn->prepare("DELETE FROM pengumuman WHERE id = ?");
        $stmt->execute([$id]);
        
        $conn->commit();
        $success = "Pengumuman berhasil dihapus!";
    } catch (Exception $e) {
        $conn->rollback();
        $error = "Gagal menghapus pengumuman: " . $e->getMessage();
    }
}

// Filter and search
$search = $_GET['search'] ?? '';
$status_filter = $_GET['status'] ?? '';
$prioritas_filter = $_GET['prioritas'] ?? '';

$where_conditions = [];
$params = [];

if (!empty($search)) {
    $where_conditions[] = "(judul LIKE ? OR isi LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($status_filter)) {
    $where_conditions[] = "status = ?";
    $params[] = $status_filter;
}

if (!empty($prioritas_filter)) {
    $where_conditions[] = "prioritas = ?";
    $params[] = $prioritas_filter;
}

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

// Get all pengumuman with filters
$stmt = $conn->prepare("
    SELECT p.*, u.nama_lengkap as pembuat 
    FROM pengumuman p 
    JOIN users u ON p.created_by = u.id 
    $where_clause
    ORDER BY p.created_at DESC
");
$stmt->execute($params);
$pengumuman_list = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics
$stmt = $conn->query("SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 'aktif' THEN 1 ELSE 0 END) as aktif,
    SUM(CASE WHEN status = 'nonaktif' THEN 1 ELSE 0 END) as nonaktif,
    SUM(CASE WHEN prioritas = 'tinggi' THEN 1 ELSE 0 END) as tinggi,
    SUM(CASE WHEN prioritas = 'sedang' THEN 1 ELSE 0 END) as sedang,
    SUM(CASE WHEN prioritas = 'rendah' THEN 1 ELSE 0 END) as rendah
    FROM pengumuman");
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

include '../includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Kelola Pengumuman</h2>
            <a href="add.php" class="btn btn-primary">
                <i class="fas fa-plus me-2"></i>Buat Pengumuman
            </a>
        </div>
    </div>
</div>

<?php if (isset($success)): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="fas fa-check-circle me-2"></i><?= $success ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (isset($error)): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <i class="fas fa-exclamation-circle me-2"></i><?= $error ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Statistics Cards -->
<div class="row mb-4">
    <div class="col-md-2">
        <div class="card text-center border-0 shadow-sm">
            <div class="card-body">
                <i class="fas fa-bullhorn fa-2x text-primary mb-2"></i>
                <h4><?= $stats['total'] ?></h4>
                <small class="text-muted">Total</small>
            </div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card text-center border-0 shadow-sm">
            <div class="card-body">
                <i class="fas fa-check-circle fa-2x text-success mb-2"></i>
                <h4><?= $stats['aktif'] ?></h4>
                <small class="text-muted">Aktif</small>
            </div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card text-center border-0 shadow-sm">
            <div class="card-body">
                <i class="fas fa-times-circle fa-2x text-secondary mb-2"></i>
                <h4><?= $stats['nonaktif'] ?></h4>
                <small class="text-muted">Non-Aktif</small>
            </div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card text-center border-0 shadow-sm">
            <div class="card-body">
                <i class="fas fa-exclamation-triangle fa-2x text-danger mb-2"></i>
                <h4><?= $stats['tinggi'] ?></h4>
                <small class="text-muted">Prioritas Tinggi</small>
            </div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card text-center border-0 shadow-sm">
            <div class="card-body">
                <i class="fas fa-exclamation-circle fa-2x text-warning mb-2"></i>
                <h4><?= $stats['sedang'] ?></h4>
                <small class="text-muted">Prioritas Sedang</small>
            </div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card text-center border-0 shadow-sm">
            <div class="card-body">
                <i class="fas fa-info-circle fa-2x text-info mb-2"></i>
                <h4><?= $stats['rendah'] ?></h4>
                <small class="text-muted">Prioritas Rendah</small>
            </div>
        </div>
    </div>
</div>

<!-- Filter and Search -->
<div class="card mb-4 border-0 shadow-sm">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Cari Pengumuman</label>
                <input type="text" class="form-control" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Judul atau isi pengumuman...">
            </div>
            <div class="col-md-3">
                <label class="form-label">Filter Status</label>
                <select class="form-control" name="status">
                    <option value="">Semua Status</option>
                    <option value="aktif" <?= $status_filter == 'aktif' ? 'selected' : '' ?>>Aktif</option>
                    <option value="nonaktif" <?= $status_filter == 'nonaktif' ? 'selected' : '' ?>>Non-Aktif</option>
                </select>
            </div>
            <div class="col-md-3">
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
                        <i class="fas fa-search me-1"></i>Filter
                    </button>
                    <a href="index.php" class="btn btn-outline-secondary">
                        <i class="fas fa-undo me-1"></i>Reset
                    </a>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Pengumuman Table -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white">
        <h5 class="mb-0">
            <i class="fas fa-list me-2"></i>Daftar Pengumuman
            <span class="badge bg-primary ms-2"><?= count($pengumuman_list) ?> pengumuman</span>
        </h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead class="table-light">
                    <tr>
                        <th>No</th>
                        <th>Judul</th>
                        <th>Isi</th>
                        <th>Prioritas</th>
                        <th>Status</th>
                        <th>Pembuat</th>
                        <th>Dibuat</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($pengumuman_list)): ?>
                        <tr>
                            <td colspan="8" class="text-center py-5">
                                <i class="fas fa-bullhorn fa-3x text-muted mb-3"></i>
                                <p class="text-muted">Tidak ada pengumuman yang ditemukan</p>
                                <a href="add.php" class="btn btn-primary">
                                    <i class="fas fa-plus me-2"></i>Buat Pengumuman Pertama
                                </a>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($pengumuman_list as $index => $pengumuman): ?>
                        <tr>
                            <td><?= $index + 1 ?></td>
                            <td>
                                <strong><?= htmlspecialchars($pengumuman['judul']) ?></strong>
                                <br><small class="text-muted">ID: #<?= $pengumuman['id'] ?></small>
                            </td>
                            <td>
                                <div class="text-truncate" style="max-width: 200px;">
                                    <?= htmlspecialchars($pengumuman['isi']) ?>
                                </div>
                                <small class="text-muted"><?= strlen($pengumuman['isi']) ?> karakter</small>
                            </td>
                            <td>
                                <span class="badge bg-<?= $pengumuman['prioritas'] == 'tinggi' ? 'danger' : ($pengumuman['prioritas'] == 'sedang' ? 'warning' : 'info') ?>">
                                    <i class="fas fa-<?= $pengumuman['prioritas'] == 'tinggi' ? 'exclamation-triangle' : ($pengumuman['prioritas'] == 'sedang' ? 'exclamation-circle' : 'info-circle') ?> me-1"></i>
                                    <?= ucfirst($pengumuman['prioritas']) ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge bg-<?= $pengumuman['status'] == 'aktif' ? 'success' : 'secondary' ?>">
                                    <i class="fas fa-<?= $pengumuman['status'] == 'aktif' ? 'check-circle' : 'times-circle' ?> me-1"></i>
                                    <?= ucfirst($pengumuman['status']) ?>
                                </span>
                            </td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="avatar-circle bg-primary me-2">
                                        <?= strtoupper(substr($pengumuman['pembuat'], 0, 1)) ?>
                                    </div>
                                    <div>
                                        <small class="fw-bold"><?= htmlspecialchars($pengumuman['pembuat']) ?></small>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <small>
                                    <?= date('d/m/Y', strtotime($pengumuman['created_at'])) ?><br>
                                    <span class="text-muted"><?= date('H:i', strtotime($pengumuman['created_at'])) ?></span>
                                </small>
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <a href="view.php?id=<?= $pengumuman['id'] ?>" class="btn btn-outline-info" title="Lihat Detail">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="edit.php?id=<?= $pengumuman['id'] ?>" class="btn btn-outline-primary" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="?delete=<?= $pengumuman['id'] ?>" 
                                       class="btn btn-outline-danger" 
                                       title="Hapus"
                                       onclick="return confirm('Apakah Anda yakin ingin menghapus pengumuman ini? Tindakan ini tidak dapat dibatalkan.')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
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

.text-truncate {
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.card:hover {
    transform: translateY(-2px);
    transition: transform 0.2s ease-in-out;
}

.btn-group-sm .btn {
    margin-right: 2px;
}
</style>

<script>
// Auto-hide alerts after 5 seconds
setTimeout(function() {
    $('.alert').fadeOut();
}, 5000);
</script>

<?php include '../includes/footer.php'; ?>
