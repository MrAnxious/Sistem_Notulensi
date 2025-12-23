<?php
session_start();
require_once '../config/database.php';

if ($_SESSION['role'] != 'admin') {
    header('Location: ../dashboard/');
    exit;
}

$title = 'Kelola User';
$db = new Database();
$conn = $db->getConnection();

// Handle delete (permanent delete)
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    if ($id != $_SESSION['user_id']) {
        try {
            $conn->beginTransaction();
            
            // Delete related records first
            $stmt = $conn->prepare("DELETE FROM notifikasi WHERE user_id = ?");
            $stmt->execute([$id]);
            
            $stmt = $conn->prepare("DELETE FROM peserta_rapat WHERE user_id = ?");
            $stmt->execute([$id]);
            
            // Delete user
            $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$id]);
            
            $conn->commit();
            $success = "User berhasil dihapus!";
        } catch (Exception $e) {
            $conn->rollback();
            $error = "Gagal menghapus user: " . $e->getMessage();
        }
    } else {
        $error = "Tidak dapat menghapus akun sendiri!";
    }
}

// Filter and search
$search = $_GET['search'] ?? '';
$role_filter = $_GET['role'] ?? '';

$where_conditions = [];
$params = [];

if (!empty($search)) {
    $where_conditions[] = "(username LIKE ? OR nama_lengkap LIKE ? OR email LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($role_filter)) {
    $where_conditions[] = "role = ?";
    $params[] = $role_filter;
}

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

// Get all users with filters
$stmt = $conn->prepare("SELECT * FROM users $where_clause ORDER BY created_at DESC");
$stmt->execute($params);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics
$stmt = $conn->query("SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN role = 'admin' THEN 1 ELSE 0 END) as admin,
    SUM(CASE WHEN role = 'karyawan' THEN 1 ELSE 0 END) as karyawan,
    SUM(CASE WHEN role = 'kepala_kantor' THEN 1 ELSE 0 END) as kepala_kantor
    FROM users");
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

include '../includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Kelola User</h2>
            <a href="add.php" class="btn btn-primary">
                <i class="fas fa-plus me-2"></i>Tambah User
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
    <div class="col-md-3">
        <div class="card text-center">
            <div class="card-body">
                <i class="fas fa-users fa-2x text-primary mb-2"></i>
                <h4><?= $stats['total'] ?></h4>
                <small class="text-muted">Total User</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-center">
            <div class="card-body">
                <i class="fas fa-user-shield fa-2x text-danger mb-2"></i>
                <h4><?= $stats['admin'] ?></h4>
                <small class="text-muted">Admin</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-center">
            <div class="card-body">
                <i class="fas fa-user-tie fa-2x text-warning mb-2"></i>
                <h4><?= $stats['kepala_kantor'] ?></h4>
                <small class="text-muted">Kepala Kantor</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-center">
            <div class="card-body">
                <i class="fas fa-user fa-2x text-info mb-2"></i>
                <h4><?= $stats['karyawan'] ?></h4>
                <small class="text-muted">Karyawan</small>
            </div>
        </div>
    </div>
</div>

<!-- Filter and Search -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-5">
                <label class="form-label">Cari User</label>
                <input type="text" class="form-control" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Username, nama, atau email...">
            </div>
            <div class="col-md-4">
                <label class="form-label">Filter Role</label>
                <select class="form-control" name="role">
                    <option value="">Semua Role</option>
                    <option value="admin" <?= $role_filter == 'admin' ? 'selected' : '' ?>>Admin</option>
                    <option value="karyawan" <?= $role_filter == 'karyawan' ? 'selected' : '' ?>>Karyawan</option>
                    <option value="kepala_kantor" <?= $role_filter == 'kepala_kantor' ? 'selected' : '' ?>>Kepala Kantor</option>
                </select>
            </div>
            <div class="col-md-3">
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

<!-- Users Table -->
<div class="card">
    <div class="card-header">
        <h5 class="mb-0">
            <i class="fas fa-users me-2"></i>Daftar User
            <span class="badge bg-primary ms-2"><?= count($users) ?> user</span>
        </h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Avatar</th>
                        <th>Username</th>
                        <th>Nama Lengkap</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Terdaftar</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($users)): ?>
                        <tr>
                            <td colspan="8" class="text-center py-4">
                                <i class="fas fa-users fa-3x text-muted mb-3"></i>
                                <p class="text-muted">Tidak ada user yang ditemukan</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($users as $index => $user): ?>
                        <tr>
                            <td><?= $index + 1 ?></td>
                            <td>
                                <div class="avatar-circle bg-<?= $user['role'] == 'admin' ? 'danger' : ($user['role'] == 'kepala_kantor' ? 'warning' : 'primary') ?>">
                                    <?= strtoupper(substr($user['nama_lengkap'], 0, 1)) ?>
                                </div>
                            </td>
                            <td>
                                <strong><?= htmlspecialchars($user['username']) ?></strong>
                                <?php if ($user['id'] == $_SESSION['user_id']): ?>
                                    <span class="badge bg-info ms-1">Anda</span>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($user['nama_lengkap']) ?></td>
                            <td>
                                <a href="mailto:<?= htmlspecialchars($user['email']) ?>" class="text-decoration-none">
                                    <?= htmlspecialchars($user['email']) ?>
                                </a>
                            </td>
                            <td>
                                <span class="badge bg-<?= $user['role'] == 'admin' ? 'danger' : ($user['role'] == 'kepala_kantor' ? 'warning' : 'primary') ?>">
                                    <i class="fas fa-<?= $user['role'] == 'admin' ? 'user-shield' : ($user['role'] == 'kepala_kantor' ? 'user-tie' : 'user') ?> me-1"></i>
                                    <?= ucfirst(str_replace('_', ' ', $user['role'])) ?>
                                </span>
                            </td>
                            <td>
                                <small>
                                    <?= date('d/m/Y', strtotime($user['created_at'])) ?><br>
                                    <span class="text-muted"><?= date('H:i', strtotime($user['created_at'])) ?></span>
                                </small>
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <a href="edit.php?id=<?= $user['id'] ?>" class="btn btn-outline-primary" title="Edit User">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                        <a href="?delete=<?= $user['id'] ?>" 
                                           class="btn btn-outline-danger" 
                                           title="Hapus User"
                                           onclick="return confirm('PERINGATAN: Ini akan menghapus user secara permanen beserta semua data terkait. Apakah Anda yakin?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    <?php endif; ?>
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
    width: 40px;
    height: 40px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: bold;
    font-size: 16px;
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
