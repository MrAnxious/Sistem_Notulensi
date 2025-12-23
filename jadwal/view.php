<?php
session_start();
require_once '../config/database.php';

// Cek jika user mencoba akses halaman ini tapi role-nya admin (redirect ke dashboard admin)
if ($_SESSION['role'] == 'admin') {
    header('Location: index.php');
    exit;
}

$title = 'Jadwal Rapat';
$db = new Database();
$conn = $db->getConnection();
$user_role = $_SESSION['role'];

// ==========================================
// QUERY DATA JADWAL
// ==========================================

// Filter data di level Query SQL (Lebih efisien daripada filter di loop PHP)
$where_clause = "";
if ($user_role == 'karyawan') {
    $where_clause = "AND (jr.target_peserta = 'karyawan' OR jr.target_peserta = 'semua')";
} elseif ($user_role == 'kepala_kantor') {
    $where_clause = "AND (jr.target_peserta = 'kepala_kantor' OR jr.target_peserta = 'semua')";
}

// Get jadwal rapat
$query = "
    SELECT jr.*, u.nama_lengkap as pembuat 
    FROM jadwal_rapat jr 
    LEFT JOIN users u ON jr.created_by = u.id 
    WHERE jr.tanggal >= CURRENT_DATE() $where_clause
    ORDER BY jr.tanggal ASC, jr.waktu_mulai ASC
";

$stmt = $conn->prepare($query);
$stmt->execute();
$jadwal_list = $stmt->fetchAll(PDO::FETCH_ASSOC);

include '../includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Jadwal Rapat</h2>
            <!-- TOMBOL DOWNLOAD DIGANTI KE PDF -->
            <a href="../admin/download_laporan_pdf.php" target="_blank" class="btn btn-danger">
                <i class="fas fa-file-pdf me-2"></i>Download PDF
            </a>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Judul</th>
                        <th>Tanggal</th>
                        <th>Waktu</th>
                        <th>Tempat</th>
                        <th>Target</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($jadwal_list)): ?>
                        <tr>
                            <td colspan="8" class="text-center py-4">Tidak ada jadwal rapat mendatang</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($jadwal_list as $index => $jadwal): ?>
                        <tr>
                            <td><?= $index + 1 ?></td>
                            <td><strong><?= htmlspecialchars($jadwal['judul']) ?></strong></td>
                            <td><?= date('d/m/Y', strtotime($jadwal['tanggal'])) ?></td>
                            <td>
                                <?= date('H:i', strtotime($jadwal['waktu_mulai'])) ?> - 
                                <?= date('H:i', strtotime($jadwal['waktu_selesai'])) ?>
                            </td>
                            <td><?= htmlspecialchars($jadwal['tempat']) ?></td>
                            <td>
                                <span class="badge bg-info">
                                    <?= $jadwal['target_peserta'] == 'semua' ? 'Semua' : ucwords(str_replace('_', ' ', $jadwal['target_peserta'])) ?>
                                </span>
                            </td>
                            <td>
                                <?php
                                $badge_class = 'bg-secondary';
                                switch ($jadwal['status']) {
                                    case 'dijadwalkan': $badge_class = 'bg-primary'; break;
                                    case 'berlangsung': $badge_class = 'bg-warning text-dark'; break;
                                    case 'selesai': $badge_class = 'bg-success'; break;
                                    case 'dibatalkan': $badge_class = 'bg-danger'; break;
                                }
                                ?>
                                <span class="badge <?= $badge_class ?>">
                                    <?= ucfirst($jadwal['status']) ?>
                                </span>
                            </td>
                            <td>
                                <a href="detail.php?id=<?= $jadwal['id'] ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-eye"></i> Detail
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
