<?php
session_start();
require_once '../config/database.php';

if ($_SESSION['role'] != 'admin') {
    header('Location: ../dashboard/');
    exit;
}

$title = 'Edit Pengumuman';
$db = new Database();
$conn = $db->getConnection();

$id = $_GET['id'] ?? 0;

// Get pengumuman data
$stmt = $conn->prepare("SELECT * FROM pengumuman WHERE id = ?");
$stmt->execute([$id]);
$pengumuman = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$pengumuman) {
    header('Location: index.php?error=not_found');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $judul = $_POST['judul'];
    $isi = $_POST['isi'];
    $prioritas = $_POST['prioritas'];
    $status = $_POST['status'];
    $kirim_notifikasi = isset($_POST['kirim_notifikasi']) ? 1 : 0;
    
    try {
        $conn->beginTransaction();
        
        // Update pengumuman
        $stmt = $conn->prepare("
            UPDATE pengumuman 
            SET judul = ?, isi = ?, prioritas = ?, status = ?
            WHERE id = ?
        ");
        $stmt->execute([$judul, $isi, $prioritas, $status, $id]);
        
        // Create notifications jika status berubah menjadi aktif dan checkbox dicentang
        if ($status == 'aktif' && $pengumuman['status'] != 'aktif' && $kirim_notifikasi) {
            $stmt = $conn->prepare("SELECT id FROM users WHERE id != ?");
            $stmt->execute([$_SESSION['user_id']]);
            $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($users as $user) {
                $stmt = $conn->prepare("
                    INSERT INTO notifikasi (user_id, pengumuman_id, judul, pesan) 
                    VALUES (?, ?, ?, ?)
                ");
                $stmt->execute([
                    $user['id'],
                    $id,
                    'Pengumuman Diperbarui',
                    "Pengumuman '{$judul}' telah diperbarui"
                ]);
            }
        }
        
        $conn->commit();
        header('Location: index.php?success=updated');
        exit;
        
    } catch (Exception $e) {
        $conn->rollback();
        $error = "Gagal mengupdate pengumuman: " . $e->getMessage();
    }
}

include '../includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Edit Pengumuman</h2>
            <div>
                <a href="view.php?id=<?= $id ?>" class="btn btn-outline-info me-2">
                    <i class="fas fa-eye me-2"></i>Lihat
                </a>
                <a href="index.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-2"></i>Kembali
                </a>
            </div>
        </div>
    </div>
</div>

<?php if (isset($error)): ?>
    <div class="alert alert-danger"><?= $error ?></div>
<?php endif; ?>

<!-- Info Card -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <small class="text-muted">Dibuat oleh:</small>
                <p class="mb-0"><?= htmlspecialchars($pengumuman['created_by']) ?></p>
            </div>
            <div class="col-md-3">
                <small class="text-muted">Dibuat pada:</small>
                <p class="mb-0"><?= date('d F Y H:i', strtotime($pengumuman['created_at'])) ?></p>
            </div>
            <div class="col-md-3">
                <small class="text-muted">Terakhir diupdate:</small>
                <p class="mb-0"><?= date('d F Y H:i', strtotime($pengumuman['updated_at'])) ?></p>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white">
        <h5 class="mb-0">
            <i class="fas fa-edit me-2"></i>Form Edit Pengumuman
        </h5>
    </div>
    <div class="card-body">
        <form method="POST">
            <div class="row">
                <div class="col-md-8">
                    <div class="mb-3">
                        <label class="form-label">Judul Pengumuman *</label>
                        <input type="text" class="form-control" name="judul" value="<?= htmlspecialchars($pengumuman['judul']) ?>" required>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select class="form-control" name="status">
                            <option value="aktif" <?= $pengumuman['status'] == 'aktif' ? 'selected' : '' ?>>Aktif</option>
                            <option value="nonaktif" <?= $pengumuman['status'] == 'nonaktif' ? 'selected' : '' ?>>Non-Aktif</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <div class="mb-3">
                <label class="form-label">Isi Pengumuman *</label>
                <textarea class="form-control" name="isi" rows="8" required><?= htmlspecialchars($pengumuman['isi']) ?></textarea>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Prioritas</label>
                        <select class="form-control" name="prioritas">
                            <option value="rendah" <?= $pengumuman['prioritas'] == 'rendah' ? 'selected' : '' ?>>Rendah</option>
                            <option value="sedang" <?= $pengumuman['prioritas'] == 'sedang' ? 'selected' : '' ?>>Sedang</option>
                            <option value="tinggi" <?= $pengumuman['prioritas'] == 'tinggi' ? 'selected' : '' ?>>Tinggi</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Opsi Notifikasi</label>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="kirim_notifikasi" id="kirim_notifikasi">
                            <label class="form-check-label" for="kirim_notifikasi">
                                <i class="fas fa-bell me-1"></i>
                                Kirim notifikasi update ke pengguna
                            </label>
                        </div>
                        <div class="form-text">
                            <small class="text-muted">
                                Centang jika ingin memberitahu pengguna tentang perubahan
                            </small>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="d-flex justify-content-end">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save me-2"></i>Update Pengumuman
                </button>
            </div>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
