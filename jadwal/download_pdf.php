<?php
session_start();
require_once '../config/database.php';

// 1. Cek Login
if (!isset($_SESSION['role'])) {
    header('Location: ../auth/login.php');
    exit;
}

// 2. Load Library TCPDF
require_once '../vendor/autoload.php'; 

// 3. Koneksi & Query Data
$db = new Database();
$conn = $db->getConnection();
$user_role = $_SESSION['role'];

// Filter data
$where_clause = "";
if ($user_role == 'karyawan') {
    $where_clause = "AND (jr.target_peserta = 'karyawan' OR jr.target_peserta = 'semua')";
} elseif ($user_role == 'kepala_kantor') {
    $where_clause = "AND (jr.target_peserta = 'kepala_kantor' OR jr.target_peserta = 'semua')";
}

$query = "
    SELECT jr.*, u.nama_lengkap as pembuat 
    FROM jadwal_rapat jr 
    LEFT JOIN users u ON jr.created_by = u.id 
    WHERE jr.tanggal >= CURRENT_DATE() $where_clause
    ORDER BY jr.tanggal ASC, jr.waktu_mulai ASC
";

$stmt = $conn->prepare($query);
$stmt->execute();
$data_jadwal = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 4. Setup PDF
$pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);

// Metadata Dokumen
$pdf->SetCreator('Sistem Notulensi');
$pdf->SetAuthor('BPN Kabupaten Kudus');
$pdf->SetTitle('Laporan Jadwal Kegiatan');

// Margin
$pdf->SetMargins(15, 20, 15);
$pdf->SetAutoPageBreak(TRUE, 15);

// Hapus Header/Footer Default
$pdf->setPrintHeader(false);
$pdf->setPrintFooter(false);

$pdf->AddPage();

// ==========================================
// 5. PENGATURAN LOGO (UPDATED)
// ==========================================

// Path absolut sesuai request Anda:
// Menggunakan forward slash (/) agar aman di PHP
$path_logo = 'C:/laragon/www/Sistem_Notulensi/img/logo.jpeg';

// Validasi: Jika file di path C: tidak ketemu, coba cari pakai relative path
if (!file_exists($path_logo)) {
    // Fallback ke relative path (jika script ini ada di folder /admin/)
    $path_logo = '../img/logo.jpeg'; 
}

// ==========================================

// HTML KOP SURAT
$kop_surat = '
<table border="0" cellpadding="2" cellspacing="0" style="width: 100%;">
    <tr>
        <td width="15%" align="center">
            <img src="'.$path_logo.'" width="55" height="55">
        </td>
        <td width="85%" align="center">
            <span style="font-size: 14px; font-weight: bold;">KEMENTERIAN AGRARIA DAN TATA RUANG</span><br>
            <span style="font-size: 12px; font-weight: bold;">BADAN PERTANAHAN NASIONAL</span><br>
            <span style="font-size: 14px; font-weight: bold;">KANTOR PERTANAHAN KABUPATEN KUDUS</span><br>
            <span style="font-size: 10px;">Jalan Sunan Muria No. 24, Kudus 59314 | Telepon: (0291) 437070</span>
        </td>
    </tr>
</table>
<hr style="border-top: 2px solid black;">
';
$pdf->writeHTML($kop_surat, true, false, true, false, '');

// Judul Laporan
$pdf->SetFont('helvetica', 'B', 12);
$pdf->Cell(0, 10, 'LAPORAN JADWAL KEGIATAN', 0, 1, 'C');
$pdf->Ln(2);

// Informasi Cetak
$pdf->SetFont('helvetica', '', 10);
$pdf->Cell(0, 6, 'Dicetak oleh: ' . $_SESSION['nama_lengkap'], 0, 1, 'L');
$pdf->Cell(0, 6, 'Tanggal Cetak: ' . date('d F Y H:i') . ' WIB', 0, 1, 'L');
$pdf->Ln(5);

// 6. TABEL DATA
$pdf->SetFont('helvetica', '', 9);

$html_tabel = '
<table border="1" cellpadding="5" cellspacing="0" style="width: 100%;">
    <thead>
        <tr style="background-color: #f2f2f2; font-weight: bold; text-align: center;">
            <th width="5%">No</th>
            <th width="25%">Judul Agenda</th>
            <th width="15%">Tanggal</th>
            <th width="15%">Waktu</th>
            <th width="20%">Tempat</th>
            <th width="10%">Target</th>
            <th width="10%">Status</th>
        </tr>
    </thead>
    <tbody>';

if (empty($data_jadwal)) {
    $html_tabel .= '<tr><td colspan="7" align="center">Tidak ada jadwal agenda mendatang</td></tr>';
} else {
    $no = 1;
    foreach ($data_jadwal as $row) {
        // Styling status background color
        $bg_color = '#ffffff';
        if ($row['status'] == 'dibatalkan') $bg_color = '#ffebee'; // Merah muda
        if ($row['status'] == 'selesai') $bg_color = '#e8f5e9';    // Hijau muda
        
        $target = $row['target_peserta'] == 'semua' ? 'Semua' : ucfirst($row['target_peserta']);
        $status = ucfirst($row['status']);
        
        $html_tabel .= '
        <tr style="background-color: '.$bg_color.';">
            <td align="center">' . $no++ . '</td>
            <td>' . htmlspecialchars($row['judul']) . '</td>
            <td align="center">' . date('d/m/Y', strtotime($row['tanggal'])) . '</td>
            <td align="center">' . date('H:i', strtotime($row['waktu_mulai'])) . ' - ' . date('H:i', strtotime($row['waktu_selesai'])) . '</td>
            <td>' . htmlspecialchars($row['tempat']) . '</td>
            <td align="center">' . $target . '</td>
            <td align="center">' . $status . '</td>
        </tr>';
    }
}

$html_tabel .= '</tbody></table>';
$pdf->writeHTML($html_tabel, true, false, true, false, '');

// 7. BAGIAN TANDA TANGAN
$pdf->Ln(15);

// Tanggal Indo
$bulan = [
    '01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April', '05' => 'Mei', '06' => 'Juni',
    '07' => 'Juli', '08' => 'Agustus', '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
];
$tgl_sekarang = date('d') . ' ' . $bulan[date('m')] . ' ' . date('Y');

$html_ttd = '
<table border="0" cellpadding="0" cellspacing="0" style="width: 100%;">
    <tr>
        <td width="60%"></td>
        <td width="40%" align="center">
            <span style="font-size: 10px;">Kudus, ' . $tgl_sekarang . '</span><br>
            <span style="font-weight: bold;">Kepala Kantor Pertanahan<br>Kabupaten Kudus</span>
            <br><br><br><br><br>
            <span style="font-weight: bold; text-decoration: underline;">Heru Muljanto, A.ptnh., M.H.</span><br>
        </td>
    </tr>
</table>
';

$pdf->writeHTML($html_ttd, true, false, true, false, '');

// Output
$filename = 'Laporan_Jadwal_' . date('Ymd_His') . '.pdf';
$pdf->Output($filename, 'D');
?>
