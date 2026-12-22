<?php
require '../includes/auth_check.php';
require '../config/db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $videoId = intval($_POST['video_id'] ?? 0);
    $userId = (int) ($_SESSION['user_id'] ?? 0);

    if ($videoId > 0 && $userId > 0) {
        $stmt = $pdo->prepare("INSERT IGNORE INTO video_progress (user_id, video_id) VALUES (?, ?)");
        $stmt->execute([$userId, $videoId]);
        echo json_encode(['success' => true]);
        exit;
    }
}

echo json_encode(['success' => false, 'error' => 'Invalid request']);
exit;
