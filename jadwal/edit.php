<?php
session_start();
require_once '../config/database.php';

if ($_SESSION['role'] != 'admin') {
    header('Location: ../dashboard/');
    exit;
}

$title = 'Edit Jadwal Rapat';
$db = new Database();
$conn = $db->getConnection();

$id = $_GET['id'] ?? 0;

// Get jadwal data
$stmt = $conn->prepare("SELECT * FROM jadwal_rapat WHERE id = ?");
$stmt->execute([$id]);
$jadwal = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$jadwal) {
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $judul = $_POST['judul'];
    $deskripsi = $_POST['deskripsi'];
    $tanggal = $_POST['tanggal'];
    $waktu_mulai = $_POST['waktu_mulai'];
    $waktu_selesai = $_POST['waktu_selesai'];
    $tempat = $_POST['tempat'];
    $status = $_POST['status'];
    $target_peserta = $_POST['target_peserta'];
    
    try {
        $conn->beginTransaction();
        
        // Update jadwal
        $stmt = $conn->prepare("
            UPDATE jadwal_rapat 
            SET judul = ?, deskripsi = ?, tanggal = ?, waktu_mulai = ?, waktu_selesai = ?, 
                tempat = ?, status = ?, target_peserta = ?
            WHERE id = ?
        ");
        $stmt->execute([$judul, $deskripsi, $tanggal, $waktu_mulai, $waktu_selesai, $tempat, $status, $target_peserta, $id]);
        
        // Update notifications for target users
        $where_clause = "";
        if ($target_peserta == 'karyawan') {
            $where_clause = "AND role = 'karyawan'";
        } elseif ($target_peserta == 'kepala_kantor') {
            $where_clause = "AND role = 'kepala_kantor'";
        }
        
        $stmt = $conn->prepare("SELECT id FROM users WHERE status = 'aktif' AND id != ? $where_clause");
        $stmt->execute([$_SESSION['user_id']]);
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($users as $user) {
            $stmt = $conn->prepare("
                INSERT INTO notifikasi (user_id, jadwal_id, judul, pesan) 
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([
                $user['id'],
                $id,
                'Jadwal Rapat Diperbarui',
                "Jadwal rapat '{$judul}' telah diperbarui pada {$tanggal}"
            ]);
        }
        
        $conn->commit();
        header('Location: index.php?success=updated');
        exit;
        
    } catch (Exception $e) {
        $conn->rollback();
        $error = "Gagal mengupdate jadwal: " . $e->getMessage();
    }
}

include '../includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Edit Jadwal Rapat</h2>
            <a href="index.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left me-2"></i>Kembali
            </a>
        </div>
    </div>
</div>

<?php if (isset($error)): ?>
    <div class="alert alert-danger"><?= $error ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <form method="POST">
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Judul Rapat *</label>
                        <input type="text" class="form-control" name="judul" value="<?= htmlspecialchars($jadwal['judul']) ?>" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select class="form-control" name="status">
                            <option value="dijadwalkan" <?= $jadwal['status'] == 'dijadwalkan' ? 'selected' : '' ?>>Dijadwalkan</option>
                            <option value="berlangsung" <?= $jadwal['status'] == 'berlangsung' ? 'selected' : '' ?>>Berlangsung</option>
                            <option value="selesai" <?= $jadwal['status'] == 'selesai' ? 'selected' : '' ?>>Selesai</option>
                            <option value="dibatalkan" <?= $jadwal['status'] == 'dibatalkan' ? 'selected' : '' ?>>Dibatalkan</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <div class="mb-3">
                <label class="form-label">Deskripsi</label>
                <textarea class="form-control" name="deskripsi" rows="3"><?= htmlspecialchars($jadwal['deskripsi']) ?></textarea>
            </div>
            
            <div class="row">
                <div class="col-md-4">
                    <div class="mb-3">
                        <label class="form-label">Tanggal *</label>
                        <input type="date" class="form-control" name="tanggal" value="<?= $jadwal['tanggal'] ?>" required>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="mb-3">
                        <label class="form-label">Waktu Mulai *</label>
                        <input type="time" class="form-control" name="waktu_mulai" value="<?= $jadwal['waktu_mulai'] ?>" required>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="mb-3">
                        <label class="form-label">Waktu Selesai *</label>
                        <input type="time" class="form-control" name="waktu_selesai" value="<?= $jadwal['waktu_selesai'] ?>" required>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Tempat *</label>
                        <input type="text" class="form-control" name="tempat" value="<?= htmlspecialchars($jadwal['tempat']) ?>" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Target Peserta *</label>
                        <select class="form-control" name="target_peserta" required>
                            <option value="semua" <?= $jadwal['target_peserta'] == 'semua' ? 'selected' : '' ?>>Semua (Karyawan & Kepala Kantor)</option>
                            <option value="karyawan" <?= $jadwal['target_peserta'] == 'karyawan' ? 'selected' : '' ?>>Karyawan Saja</option>
                            <option value="kepala_kantor" <?= $jadwal['target_peserta'] == 'kepala_kantor' ? 'selected' : '' ?>>Kepala Kantor Saja</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <div class="d-flex justify-content-end">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save me-2"></i>Update Jadwal
                </button>
            </div>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
