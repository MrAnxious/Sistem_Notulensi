<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Get total unread notifications
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM notifikasi WHERE user_id = ? AND status = 'belum_dibaca'");
    $stmt->execute([$_SESSION['user_id']]);
    $total_unread = $stmt->fetch()['total'];
    
    // Get unread pengumuman notifications
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM notifikasi WHERE user_id = ? AND status = 'belum_dibaca' AND pengumuman_id IS NOT NULL");
    $stmt->execute([$_SESSION['user_id']]);
    $pengumuman_unread = $stmt->fetch()['total'];
    
    echo json_encode([
        'success' => true,
        'counts' => [
            'total' => (int)$total_unread,
            'pengumuman' => (int)$pengumuman_unread
        ]
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
