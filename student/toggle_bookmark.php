<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json');

$userId = $_SESSION['user_id'] ?? 0;
$itemType = $_POST['item_type'] ?? '';
$itemId = intval($_POST['item_id'] ?? 0);

if (!$userId || !in_array($itemType, ['video', 'player'], true) || $itemId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
    exit;
}

try {
    // Check if bookmark exists
    $stmtCheck = $pdo->prepare("SELECT id FROM bookmarks WHERE user_id = ? AND item_type = ? AND item_id = ?");
    $stmtCheck->execute([$userId, $itemType, $itemId]);
    $existing = $stmtCheck->fetch(PDO::FETCH_ASSOC);

    if ($existing) {
        // Delete existing bookmark
        $stmtDelete = $pdo->prepare("DELETE FROM bookmarks WHERE id = ?");
        $stmtDelete->execute([$existing['id']]);
        echo json_encode(['success' => true, 'bookmarked' => false]);
    } else {
        // Insert new bookmark
        $stmtInsert = $pdo->prepare("INSERT INTO bookmarks (user_id, item_type, item_id) VALUES (?, ?, ?)");
        $stmtInsert->execute([$userId, $itemType, $itemId]);
        echo json_encode(['success' => true, 'bookmarked' => true]);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
