<?php
session_start();
require_once '../config/database.php';

if ($_SESSION['role'] != 'admin') {
    header('Location: ../dashboard/');
    exit;
}

$title = 'Tambah Jadwal Rapat';
$db = new Database();
$conn = $db->getConnection();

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
        
        // Insert jadwal dengan target peserta
        $stmt = $conn->prepare("
            INSERT INTO jadwal_rapat (judul, deskripsi, tanggal, waktu_mulai, waktu_selesai, tempat, status, target_peserta, created_by) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$judul, $deskripsi, $tanggal, $waktu_mulai, $waktu_selesai, $tempat, $status, $target_peserta, $_SESSION['user_id']]);
        
        $jadwal_id = $conn->lastInsertId();
        
        // Create notifications berdasarkan target peserta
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
                $jadwal_id,
                'Jadwal Rapat Baru',
                "Jadwal rapat baru '{$judul}' telah ditambahkan pada {$tanggal}"
            ]);
        }
        
        // Auto-add peserta berdasarkan target
        if ($target_peserta == 'karyawan') {
            $stmt = $conn->prepare("SELECT id FROM users WHERE role = 'karyawan' AND status = 'aktif'");
        } elseif ($target_peserta == 'kepala_kantor') {
            $stmt = $conn->prepare("SELECT id FROM users WHERE role = 'kepala_kantor' AND status = 'aktif'");
        } else {
            $stmt = $conn->prepare("SELECT id FROM users WHERE role IN ('karyawan', 'kepala_kantor') AND status = 'aktif'");
        }
        
        $stmt->execute();
        $target_users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($target_users as $target_user) {
            $stmt = $conn->prepare("
                INSERT INTO peserta_rapat (jadwal_id, user_id, status_kehadiran) 
                VALUES (?, ?, 'belum_konfirmasi')
            ");
            $stmt->execute([$jadwal_id, $target_user['id']]);
        }
        
        $conn->commit();
        header('Location: index.php?success=1');
        exit;
        
    } catch (Exception $e) {
        $conn->rollback();
        $error = "Gagal menambah jadwal: " . $e->getMessage();
    }
}

include '../includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Tambah Jadwal Agenda</h2>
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
                        <label class="form-label">Judul Agenda *</label>
                        <input type="text" class="form-control" name="judul" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select class="form-control" name="status">
                            <option value="dijadwalkan">Dijadwalkan</option>
                            <option value="berlangsung">Berlangsung</option>
                            <option value="selesai">Selesai</option>
                            <option value="dibatalkan">Dibatalkan</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <div class="mb-3">
                <label class="form-label">Deskripsi</label>
                <textarea class="form-control" name="deskripsi" rows="3" placeholder="Masukkan deskripsi rapat (opsional)"></textarea>
            </div>
            
            <div class="row">
                <div class="col-md-4">
                    <div class="mb-3">
                        <label class="form-label">Tanggal *</label>
                        <input type="date" class="form-control" name="tanggal" min="<?= date('Y-m-d') ?>" required>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="mb-3">
                        <label class="form-label">Waktu Mulai *</label>
                        <input type="time" class="form-control" name="waktu_mulai" required>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="mb-3">
                        <label class="form-label">Waktu Selesai *</label>
                        <input type="time" class="form-control" name="waktu_selesai" required>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Tempat *</label>
                        <input type="text" class="form-control" name="tempat" placeholder="Contoh: Ruang Rapat Lt. 2" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Target Peserta *</label>
                        <select class="form-control" name="target_peserta" required>
                            <option value="">Pilih Target Peserta</option>
                            <option value="semua">Semua (Karyawan & Kepala Kantor)</option>
                            <option value="karyawan">Karyawan Saja</option>
                            <option value="kepala_kantor">Kepala Kantor Saja</option>
                        </select>
                        <div class="form-text">
                            <small class="text-muted">
                                <i class="fas fa-info-circle me-1"></i>
                                Pilih siapa yang akan menerima notifikasi dan dapat melihat rapat ini
                            </small>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Info Box -->
            <div class="alert alert-info">
                <h6><i class="fas fa-lightbulb me-2"></i>Informasi:</h6>
                <ul class="mb-0">
                    <li>Notifikasi akan dikirim otomatis ke peserta yang dipilih</li>
                    <li>Peserta akan ditambahkan otomatis ke daftar peserta rapat</li>
                    <li>Tanggal minimal adalah hari ini</li>
                    <li>Pastikan waktu selesai lebih besar dari waktu mulai</li>
                </ul>
            </div>
            
            <div class="d-flex justify-content-end">
                <button type="reset" class="btn btn-outline-secondary me-2">
                    <i class="fas fa-undo me-2"></i>Reset
                </button>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save me-2"></i>Simpan Jadwal
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// Validasi waktu
document.addEventListener('DOMContentLoaded', function() {
    const waktuMulai = document.querySelector('input[name="waktu_mulai"]');
    const waktuSelesai = document.querySelector('input[name="waktu_selesai"]');
    
    function validateTime() {
        if (waktuMulai.value && waktuSelesai.value) {
            if (waktuSelesai.value <= waktuMulai.value) {
                waktuSelesai.setCustomValidity('Waktu selesai harus lebih besar dari waktu mulai');
            } else {
                waktuSelesai.setCustomValidity('');
            }
        }
    }
    
    waktuMulai.addEventListener('change', validateTime);
    waktuSelesai.addEventListener('change', validateTime);
    
    // Auto-set minimum date to today
    const tanggalInput = document.querySelector('input[name="tanggal"]');
    const today = new Date().toISOString().split('T')[0];
    tanggalInput.setAttribute('min', today);
});
</script>

<?php include '../includes/footer.php'; ?>
