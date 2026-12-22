<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require '../config/db.php';

$moduleType = 'rules';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $isLoggedIn = isset($_SESSION['user_id']);
    $userId = $isLoggedIn ? (int)$_SESSION['user_id'] : null;
    $guestName = !$isLoggedIn ? trim($_POST['guest_name'] ?? '') : null;
    if ($guestName === '') $guestName = 'Guest Visitor';

    $postId = (int)($_POST['post_id'] ?? 0);
    $replyText = trim($_POST['reply_text'] ?? '');
    $moduleType = strtolower(trim($_POST['module_type'] ?? 'rules'));

    $validModules = ['rules', 'batting', 'bowling', 'fielding'];
    if (!in_array($moduleType, $validModules)) {
        $moduleType = 'rules';
    }

    if ($postId > 0 && !empty($replyText)) {
        $stmt = $pdo->prepare("INSERT INTO forum_replies (post_id, user_id, admin_id, guest_name, reply_text) VALUES (?, ?, NULL, ?, ?)");
        $stmt->execute([$postId, $userId, $guestName, $replyText]);
    }
}

header('Location: forum.php?module=' . urlencode($moduleType));
exit;
