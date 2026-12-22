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

    $questionText = trim($_POST['question_text'] ?? '');
    $moduleType = strtolower(trim($_POST['module_type'] ?? 'rules'));

    $validModules = ['rules', 'batting', 'bowling', 'fielding'];
    if (!in_array($moduleType, $validModules)) {
        $moduleType = 'rules';
    }

    if (!empty($questionText)) {
        $stmt = $pdo->prepare("INSERT INTO forum_posts (user_id, guest_name, module_type, question_text) VALUES (?, ?, ?, ?)");
        $stmt->execute([$userId, $guestName, $moduleType, $questionText]);
    }
}

header('Location: forum.php?module=' . urlencode($moduleType));
exit;
