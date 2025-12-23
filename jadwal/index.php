<?php
session_start();
require_once '../config/database.php';

// Cek akses admin
if ($_SESSION['role'] != 'admin') {
    header('Location: ../dashboard/');
    exit;
}

$title = 'Kelola Jadwal Rapat';
$db = new Database();
$conn = $db->getConnection();

// Handle delete dengan Transaction untuk mengatasi Foreign Key Error
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];

    try {
        // Mulai transaksi database
        $conn->beginTransaction();

        // 1. Hapus data terkait di tabel notifikasi
        $stmt_notif = $conn->prepare("DELETE FROM notifikasi WHERE jadwal_id = ?");
        $stmt_notif->execute([$id]);

        // 2. Hapus data terkait di tabel peserta_rapat
        $stmt_peserta = $conn->prepare("DELETE FROM peserta_rapat WHERE jadwal_id = ?");
        $stmt_peserta->execute([$id]);

        // 3. Hapus data utama di jadwal_rapat
        $stmt_jadwal = $conn->prepare("DELETE FROM jadwal_rapat WHERE id = ?");
        $stmt_jadwal->execute([$id]);

        // Jika semua berhasil, simpan perubahan permanen
        $conn->commit();
        $success = "Jadwal dan semua data terkait berhasil dihapus!";

    } catch (PDOException $e) {
        // Jika ada error, batalkan semua perubahan
        $conn->rollBack();
        $error = "Gagal menghapus jadwal. Error: " . $e->getMessage();
    }
}

// Get all jadwal
// Menggunakan LEFT JOIN agar user yang sudah dihapus tidak menghilangkan data jadwal
$query = "
    SELECT jr.*, u.nama_lengkap as pembuat 
    FROM jadwal_rapat jr 
    LEFT JOIN users u ON jr.created_by = u.id 
    ORDER BY jr.tanggal DESC, jr.waktu_mulai DESC
";
$stmt = $conn->prepare($query);
$stmt->execute();
$jadwal_list = $stmt->fetchAll(PDO::FETCH_ASSOC);

include '../includes/header.php';
?>

<!-- Header Halaman -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card border-0 shadow-sm bg-white">
            <div class="card-body p-4 d-flex flex-column flex-md-row justify-content-between align-items-center">
                <div class="mb-3 mb-md-0">
                    <h2 class="fw-bold text-dark mb-1">
                        <i class="fas fa-calendar-alt text-primary me-2"></i>Kelola Jadwal Agenda
                    </h2>
                    <p class="text-muted mb-0">Manajemen jadwal rapat dan kegiatan kantor</p>
                </div>
                <div class="d-flex gap-2">
                    <!-- Tombol Download Laporan -->
                    <a href="download_pdf.php" target="_blank" class="btn btn-danger">
                        <i class="fas fa-file-pdf me-2"></i> Download Laporan (PDF)
                    </a>

                    <!-- Tombol Tambah -->
                    <a href="add.php" class="btn btn-primary shadow-sm">
                        <i class="fas fa-plus me-2"></i>Tambah Jadwal
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Alert Notifikasi -->
<?php if (isset($success)): ?>
    <div class="alert alert-success alert-dismissible fade show shadow-sm border-0 border-start border-success border-4"
        role="alert">
        <div class="d-flex align-items-center">
            <i class="fas fa-check-circle me-2 fs-5"></i>
            <div><?= $success ?></div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<?php if (isset($error)): ?>
    <div class="alert alert-danger alert-dismissible fade show shadow-sm border-0 border-start border-danger border-4"
        role="alert">
        <div class="d-flex align-items-center">
            <i class="fas fa-exclamation-circle me-2 fs-5"></i>
            <div><?= $error ?></div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<!-- Tabel Data -->
<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="bg-light text-secondary small text-uppercase">
                    <tr>
                        <th class="ps-4 py-3 border-0" width="5%">No</th>
                        <th class="py-3 border-0" width="25%">Judul Agenda</th>
                        <th class="py-3 border-0">Waktu Pelaksanaan</th>
                        <th class="py-3 border-0">Tempat & Target</th>
                        <th class="py-3 border-0 text-center">Status</th>
                        <th class="py-3 border-0">Dibuat Oleh</th>
                        <th class="py-3 border-0 text-end pe-4">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($jadwal_list)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-5">
                                <div class="text-muted opacity-50 mb-3">
                                    <i class="far fa-calendar-times fa-4x"></i>
                                </div>
                                <h6 class="text-muted fw-bold">Belum ada data jadwal</h6>
                                <p class="text-muted small">Silakan tambahkan jadwal baru terlebih dahulu.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($jadwal_list as $index => $jadwal): ?>
                            <tr>
                                <td class="ps-4 fw-bold text-secondary"><?= $index + 1 ?></td>
                                <td class="py-3">
                                    <div class="fw-bold text-dark mb-1"><?= htmlspecialchars($jadwal['judul']) ?></div>
                                    <?php if ($jadwal['deskripsi']): ?>
                                        <small class="text-muted d-block text-truncate" style="max-width: 250px;">
                                            <?= htmlspecialchars($jadwal['deskripsi']) ?>
                                        </small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center mb-1">
                                        <i class="far fa-calendar text-primary me-2" style="width: 16px;"></i>
                                        <span
                                            class="fw-semibold text-dark"><?= date('d/m/Y', strtotime($jadwal['tanggal'])) ?></span>
                                    </div>
                                    <div class="d-flex align-items-center">
                                        <i class="far fa-clock text-muted me-2" style="width: 16px;"></i>
                                        <small class="text-muted">
                                            <?= date('H:i', strtotime($jadwal['waktu_mulai'])) ?> -
                                            <?= date('H:i', strtotime($jadwal['waktu_selesai'])) ?>
                                        </small>
                                    </div>
                                </td>
                                <td>
                                    <div class="mb-1">
                                        <i class="fas fa-map-marker-alt text-danger me-1 opacity-75"></i>
                                        <?= htmlspecialchars($jadwal['tempat']) ?>
                                    </div>
                                    <span
                                        class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25 rounded-pill fw-normal">
                                        <i class="fas fa-users me-1"></i>
                                        <?= $jadwal['target_peserta'] == 'semua' ? 'Semua' : ucfirst(str_replace('_', ' ', $jadwal['target_peserta'])) ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <?php
                                    $badge_bg = 'bg-primary';
                                    $badge_text = 'text-primary';
                                    $icon = 'fa-clock';

                                    switch ($jadwal['status']) {
                                        case 'berlangsung':
                                            $badge_bg = 'bg-warning';
                                            $badge_text = 'text-dark';
                                            $icon = 'fa-spinner fa-spin';
                                            break;
                                        case 'selesai':
                                            $badge_bg = 'bg-success';
                                            $badge_text = 'text-success';
                                            $icon = 'fa-check-circle';
                                            break;
                                        case 'dibatalkan':
                                            $badge_bg = 'bg-danger';
                                            $badge_text = 'text-danger';
                                            $icon = 'fa-times-circle';
                                            break;
                                    }
                                    ?>
                                    <span
                                        class="badge <?= $badge_bg ?> bg-opacity-10 <?= $badge_text ?> border border-opacity-10 px-3 py-2 rounded-pill">
                                        <i class="fas <?= $icon ?> me-1"></i><?= ucfirst($jadwal['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="avatar-sm bg-light rounded-circle text-center me-2 d-flex align-items-center justify-content-center"
                                            style="width: 30px; height: 30px;">
                                            <span
                                                class="small fw-bold text-secondary"><?= substr($jadwal['pembuat'] ?? 'U', 0, 1) ?></span>
                                        </div>
                                        <small
                                            class="text-dark"><?= htmlspecialchars($jadwal['pembuat'] ?? 'User Terhapus') ?></small>
                                    </div>
                                </td>
                                <td class="text-end pe-4">
                                    <div class="btn-group">
                                        <a href="edit.php?id=<?= $jadwal['id'] ?>" class="btn btn-sm btn-outline-primary"
                                            title="Edit Jadwal">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="?delete=<?= $jadwal['id'] ?>" class="btn btn-sm btn-outline-danger"
                                            onclick="return confirm('PERINGATAN: Menghapus jadwal ini akan menghapus semua notifikasi dan data kehadiran terkait secara permanen. Lanjutkan?');"
                                            title="Hapus Jadwal">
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
    /* CSS Tambahan */
    .table> :not(caption)>*>* {
        padding: 1rem 0.75rem;
        border-bottom-color: #f0f0f0;
    }

    .btn-group .btn {
        border-radius: 6px;
        margin: 0 2px;
        padding: 0.35rem 0.6rem;
    }

    .btn-outline-primary:hover,
    .btn-outline-danger:hover {
        transform: translateY(-1px);
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
    }
</style>

<?php include '../includes/footer.php'; ?>