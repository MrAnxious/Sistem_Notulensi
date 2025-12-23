<?php
session_start();
require_once '../config/database.php';

if ($_SESSION['role'] != 'admin') {
    header('Location: ../dashboard/');
    exit;
}

$title = 'Buat Pengumuman';
$db = new Database();
$conn = $db->getConnection();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $judul = $_POST['judul'];
    $isi = $_POST['isi'];
    $prioritas = $_POST['prioritas'];
    $status = $_POST['status'];
    $kirim_notifikasi = isset($_POST['kirim_notifikasi']) ? 1 : 0;
    
    try {
        $conn->beginTransaction();
        
        // Insert pengumuman
        $stmt = $conn->prepare("
            INSERT INTO pengumuman (judul, isi, prioritas, status, created_by) 
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$judul, $isi, $prioritas, $status, $_SESSION['user_id']]);
        
        $pengumuman_id = $conn->lastInsertId();
        
        // Create notifications jika status aktif dan checkbox dicentang
        if ($status == 'aktif' && $kirim_notifikasi) {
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
                    $pengumuman_id,
                    'Pengumuman Baru',
                    "Pengumuman baru: {$judul}"
                ]);
            }
        }
        
        $conn->commit();
        header('Location: index.php?success=added');
        exit;
        
    } catch (Exception $e) {
        $conn->rollback();
        $error = "Gagal membuat pengumuman: " . $e->getMessage();
    }
}

include '../includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Buat Pengumuman</h2>
            <a href="index.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left me-2"></i>Kembali
            </a>
        </div>
    </div>
</div>

<?php if (isset($error)): ?>
    <div class="alert alert-danger"><?= $error ?></div>
<?php endif; ?>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white">
        <h5 class="mb-0">
            <i class="fas fa-bullhorn me-2"></i>Form Pengumuman Baru
        </h5>
    </div>
    <div class="card-body">
        <form method="POST">
            <div class="row">
                <div class="col-md-8">
                    <div class="mb-3">
                        <label class="form-label">Judul Pengumuman *</label>
                        <input type="text" class="form-control" name="judul" placeholder="Masukkan judul pengumuman yang menarik" required>
                        <div class="form-text">
                            <small class="text-muted">
                                <i class="fas fa-info-circle me-1"></i>
                                Judul akan muncul sebagai notifikasi kepada pengguna
                            </small>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select class="form-control" name="status">
                            <option value="aktif">Aktif (Langsung Terbit)</option>
                            <option value="nonaktif">Draft (Belum Terbit)</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <div class="mb-3">
                <label class="form-label">Isi Pengumuman *</label>
                <textarea class="form-control" name="isi" rows="8" placeholder="Tulis isi pengumuman secara detail dan jelas..." required></textarea>
                <div class="form-text">
                    <small class="text-muted">
                        <i class="fas fa-keyboard me-1"></i>
                        Gunakan bahasa yang mudah dipahami dan informatif
                    </small>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Prioritas</label>
                        <select class="form-control" name="prioritas">
                            <option value="rendah">
                                <i class="fas fa-info-circle"></i> Rendah - Informasi Umum
                            </option>
                            <option value="sedang" selected>
                                <i class="fas fa-exclamation-circle"></i> Sedang - Penting
                            </option>
                            <option value="tinggi">
                                <i class="fas fa-exclamation-triangle"></i> Tinggi - Sangat Penting
                            </option>
                        </select>
                        <div class="form-text">
                            <small class="text-muted">
                                Prioritas tinggi akan ditampilkan lebih menonjol
                            </small>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Opsi Notifikasi</label>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="kirim_notifikasi" id="kirim_notifikasi" checked>
                            <label class="form-check-label" for="kirim_notifikasi">
                                <i class="fas fa-bell me-1"></i>
                                Kirim notifikasi ke semua pengguna
                            </label>
                        </div>
                        <div class="form-text">
                            <small class="text-muted">
                                Notifikasi hanya dikirim jika status pengumuman aktif
                            </small>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Preview Box -->
            <div class="alert alert-info">
                <h6><i class="fas fa-eye me-2"></i>Preview Pengumuman:</h6>
                <div id="preview-content">
                    <div class="fw-bold" id="preview-judul">Judul akan muncul di sini...</div>
                    <div class="mt-2" id="preview-isi">Isi pengumuman akan muncul di sini...</div>
                    <div class="mt-2">
                        <span class="badge bg-secondary" id="preview-prioritas">Sedang</span>
                        <span class="badge bg-success" id="preview-status">Aktif</span>
                    </div>
                </div>
            </div>
            
            <div class="d-flex justify-content-end">
                <button type="reset" class="btn btn-outline-secondary me-2">
                    <i class="fas fa-undo me-2"></i>Reset
                </button>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save me-2"></i>Buat Pengumuman
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// Live preview
document.addEventListener('DOMContentLoaded', function() {
    const judulInput = document.querySelector('input[name="judul"]');
    const isiInput = document.querySelector('textarea[name="isi"]');
    const prioritasSelect = document.querySelector('select[name="prioritas"]');
    const statusSelect = document.querySelector('select[name="status"]');
    
    const previewJudul = document.getElementById('preview-judul');
    const previewIsi = document.getElementById('preview-isi');
    const previewPrioritas = document.getElementById('preview-prioritas');
    const previewStatus = document.getElementById('preview-status');
    
    function updatePreview() {
        previewJudul.textContent = judulInput.value || 'Judul akan muncul di sini...';
        previewIsi.textContent = isiInput.value || 'Isi pengumuman akan muncul di sini...';
        
        const prioritas = prioritasSelect.value;
        previewPrioritas.textContent = prioritas.charAt(0).toUpperCase() + prioritas.slice(1);
        previewPrioritas.className = `badge bg-${prioritas == 'tinggi' ? 'danger' : (prioritas == 'sedang' ? 'warning' : 'info')}`;
        
        const status = statusSelect.value;
        previewStatus.textContent = status.charAt(0).toUpperCase() + status.slice(1);
        previewStatus.className = `badge bg-${status == 'aktif' ? 'success' : 'secondary'}`;
    }
    
    judulInput.addEventListener('input', updatePreview);
    isiInput.addEventListener('input', updatePreview);
    prioritasSelect.addEventListener('change', updatePreview);
    statusSelect.addEventListener('change', updatePreview);
});

// Character counter
document.querySelector('textarea[name="isi"]').addEventListener('input', function() {
    const maxLength = 1000;
    const currentLength = this.value.length;
    const remaining = maxLength - currentLength;
    
    if (!document.getElementById('char-counter')) {
        const counter = document.createElement('small');
        counter.id = 'char-counter';
        counter.className = 'text-muted float-end';
        this.parentNode.appendChild(counter);
    }
    
    const counter = document.getElementById('char-counter');
    counter.textContent = `${currentLength} karakter`;
    counter.className = currentLength > maxLength ? 'text-danger float-end' : 'text-muted float-end';
});
</script>

<?php include '../includes/footer.php'; ?>
