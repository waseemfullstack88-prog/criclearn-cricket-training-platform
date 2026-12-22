<?php
require 'admin_auth_check.php';
require '../config/db.php';

$adminId = $_SESSION['admin_id'] ?? 1;
$pageTitle = 'Manage Forum Q&A';
$successMsg = '';
$errorMsg = '';

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'reply') {
        $postId = (int)($_POST['post_id'] ?? 0);
        $replyText = trim($_POST['reply_text'] ?? '');

        if ($postId > 0 && !empty($replyText)) {
            $stmt = $pdo->prepare("INSERT INTO forum_replies (post_id, user_id, admin_id, reply_text) VALUES (?, NULL, ?, ?)");
            $stmt->execute([$postId, $adminId, $replyText]);
            $successMsg = 'Admin reply posted successfully!';
        } else {
            $errorMsg = 'Please enter a valid reply.';
        }
    } elseif ($action === 'delete_post') {
        $postId = (int)($_POST['post_id'] ?? 0);
        if ($postId > 0) {
            $stmt = $pdo->prepare("DELETE FROM forum_posts WHERE id = ?");
            $stmt->execute([$postId]);
            $successMsg = 'Forum question and all its replies deleted successfully!';
        }
    } elseif ($action === 'delete_reply') {
        $replyId = (int)($_POST['reply_id'] ?? 0);
        if ($replyId > 0) {
            $stmt = $pdo->prepare("DELETE FROM forum_replies WHERE id = ?");
            $stmt->execute([$replyId]);
            $successMsg = 'Reply deleted successfully!';
        }
    }
}

// Module filter
$validModules = ['all', 'rules', 'batting', 'bowling', 'fielding'];
$filterModule = strtolower(trim($_GET['module'] ?? 'all'));
if (!in_array($filterModule, $validModules)) {
    $filterModule = 'all';
}

// Fetch posts
if ($filterModule === 'all') {
    $stmtPosts = $pdo->query("
        SELECT p.*, u.full_name AS student_name 
        FROM forum_posts p
        LEFT JOIN users u ON p.user_id = u.id
        ORDER BY p.created_at DESC
    ");
} else {
    $stmtPosts = $pdo->prepare("
        SELECT p.*, u.full_name AS student_name 
        FROM forum_posts p
        LEFT JOIN users u ON p.user_id = u.id
        WHERE p.module_type = ?
        ORDER BY p.created_at DESC
    ");
    $stmtPosts->execute([$filterModule]);
}
$posts = $stmtPosts->fetchAll(PDO::FETCH_ASSOC);

// Prepare reply query
$stmtReplies = $pdo->prepare("
    SELECT r.*, u.full_name AS student_name, a.username AS admin_username
    FROM forum_replies r
    LEFT JOIN users u ON r.user_id = u.id
    LEFT JOIN admins a ON r.admin_id = a.id
    WHERE r.post_id = ?
    ORDER BY r.created_at ASC
");

include '../includes/admin_header.php';
?>

<div style="max-width: 1200px; margin: 0 auto; padding: 40px 20px;">
    <!-- Page Header -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; flex-wrap: wrap; gap: 16px;">
        <div>
            <h1 style="margin: 0 0 6px; font-size: 1.8rem; color: #064E3B; font-family: 'Outfit', sans-serif;">
                Manage Forum Q&A Threads
            </h1>
            <p style="margin: 0; color: #64748B; font-size: 0.95rem;">
                Review student and guest questions across modules, post official admin answers, and manage threads.
            </p>
        </div>
    </div>

    <!-- Feedback Alerts -->
    <?php if (!empty($successMsg)): ?>
        <div style="background: #ECFDF5; border: 1px solid #A7F3D0; color: #065F46; padding: 14px 20px; border-radius: 12px; margin-bottom: 24px; font-weight: 600;">
            ✓ <?= htmlspecialchars($successMsg) ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($errorMsg)): ?>
        <div style="background: #FEF2F2; border: 1px solid #FCA5A5; color: #991B1B; padding: 14px 20px; border-radius: 12px; margin-bottom: 24px; font-weight: 600;">
            ⚠️ <?= htmlspecialchars($errorMsg) ?>
        </div>
    <?php endif; ?>

    <!-- Module Filter Tabs -->
    <div style="display: flex; gap: 10px; margin-bottom: 28px; flex-wrap: wrap;">
        <a href="manage_forum.php?module=all" style="padding: 9px 18px; border-radius: 10px; font-size: 0.88rem; font-weight: 700; text-decoration: none; <?= $filterModule === 'all' ? 'background: #064E3B; color: #FFF;' : 'background: #FFF; color: #475569; border: 1px solid #CBD5E1;' ?>">
            All Modules
        </a>
        <a href="manage_forum.php?module=rules" style="padding: 9px 18px; border-radius: 10px; font-size: 0.88rem; font-weight: 700; text-decoration: none; <?= $filterModule === 'rules' ? 'background: #064E3B; color: #FFF;' : 'background: #FFF; color: #475569; border: 1px solid #CBD5E1;' ?>">
            📜 Rules
        </a>
        <a href="manage_forum.php?module=batting" style="padding: 9px 18px; border-radius: 10px; font-size: 0.88rem; font-weight: 700; text-decoration: none; <?= $filterModule === 'batting' ? 'background: #064E3B; color: #FFF;' : 'background: #FFF; color: #475569; border: 1px solid #CBD5E1;' ?>">
            🏏 Batting
        </a>
        <a href="manage_forum.php?module=bowling" style="padding: 9px 18px; border-radius: 10px; font-size: 0.88rem; font-weight: 700; text-decoration: none; <?= $filterModule === 'bowling' ? 'background: #064E3B; color: #FFF;' : 'background: #FFF; color: #475569; border: 1px solid #CBD5E1;' ?>">
            🎯 Bowling
        </a>
        <a href="manage_forum.php?module=fielding" style="padding: 9px 18px; border-radius: 10px; font-size: 0.88rem; font-weight: 700; text-decoration: none; <?= $filterModule === 'fielding' ? 'background: #064E3B; color: #FFF;' : 'background: #FFF; color: #475569; border: 1px solid #CBD5E1;' ?>">
            🛡️ Fielding
        </a>
    </div>

    <!-- Forum Post Threads List -->
    <?php if (empty($posts)): ?>
        <div style="background: #FFFFFF; border-radius: 16px; padding: 40px; text-align: center; border: 1px dashed #CBD5E1; color: #64748B;">
            <p style="margin: 0; font-size: 1rem;">No forum posts found for this selection.</p>
        </div>
    <?php else: ?>
        <div style="display: flex; flex-direction: column; gap: 24px;">
            <?php foreach ($posts as $post): ?>
                <?php
                $stmtReplies->execute([$post['id']]);
                $replies = $stmtReplies->fetchAll(PDO::FETCH_ASSOC);

                $authorName = $post['user_id'] 
                    ? htmlspecialchars($post['student_name'] ?: 'Student') 
                    : htmlspecialchars($post['guest_name'] ?: 'Guest Visitor');

                $modBadgeColor = '#059669';
                if ($post['module_type'] === 'batting') $modBadgeColor = '#D97706';
                if ($post['module_type'] === 'bowling') $modBadgeColor = '#2563EB';
                if ($post['module_type'] === 'fielding') $modBadgeColor = '#7C3AED';
                ?>

                <div style="background: #FFFFFF; border-radius: 16px; border: 1px solid #E2E8F0; box-shadow: 0 4px 16px rgba(0,0,0,0.04); overflow: hidden;">
                    <!-- Question Header & Content -->
                    <div style="padding: 24px; border-bottom: 1px solid #F1F5F9;">
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 14px; flex-wrap: wrap; gap: 12px;">
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <span style="background: <?= $modBadgeColor ?>; color: #FFFFFF; font-size: 0.75rem; font-weight: 700; padding: 4px 10px; border-radius: 12px; text-transform: uppercase;">
                                    <?= htmlspecialchars($post['module_type']) ?>
                                </span>
                                <span style="font-weight: 700; color: #0F172A; font-size: 0.98rem;">
                                    <?= $authorName ?>
                                </span>
                                <?php if (!$post['user_id']): ?>
                                    <span style="background: #64748B; color: #FFFFFF; font-size: 0.7rem; font-weight: 700; padding: 1px 6px; border-radius: 8px;">Guest</span>
                                <?php else: ?>
                                    <span style="background: #ECFDF5; color: #059669; border: 1px solid #A7F3D0; font-size: 0.7rem; font-weight: 700; padding: 1px 6px; border-radius: 8px;">Student</span>
                                <?php endif; ?>
                            </div>

                            <div style="display: flex; align-items: center; gap: 14px;">
                                <span style="font-size: 0.8rem; color: #94A3B8;">
                                    <?= date('M j, Y \a\t g:i a', strtotime($post['created_at'])) ?>
                                </span>
                                <form action="manage_forum.php" method="POST" style="margin: 0;" onsubmit="return confirm('Are you sure you want to delete this forum question and all its replies?');">
                                    <input type="hidden" name="action" value="delete_post">
                                    <input type="hidden" name="post_id" value="<?= $post['id'] ?>">
                                    <button type="submit" style="background: #FEF2F2; color: #DC2626; border: 1px solid #FCA5A5; font-size: 0.78rem; font-weight: 700; padding: 4px 10px; border-radius: 8px; cursor: pointer;">
                                        🗑️ Delete Post
                                    </button>
                                </form>
                            </div>
                        </div>

                        <p style="margin: 0; font-size: 1.02rem; color: #1E293B; line-height: 1.6; white-space: pre-wrap;"><?= htmlspecialchars($post['question_text']) ?></p>
                    </div>

                    <!-- Replies Thread Section -->
                    <div style="background: #F8FAF9; padding: 20px 24px;">
                        <?php if (!empty($replies)): ?>
                            <div style="display: flex; flex-direction: column; gap: 12px; margin-bottom: 20px;">
                                <?php foreach ($replies as $reply): ?>
                                    <?php
                                    $isAdminReply = !empty($reply['admin_id']);

                                    if ($isAdminReply) {
                                        $replyAuthor = '👑 Admin' . ($reply['admin_username'] ? ' ('.htmlspecialchars($reply['admin_username']).')' : '');
                                    } elseif ($reply['user_id']) {
                                        $replyAuthor = '👤 ' . htmlspecialchars($reply['student_name'] ?: 'Student');
                                    } else {
                                        $replyAuthor = '👤 ' . htmlspecialchars($reply['guest_name'] ?: 'Guest Visitor') . ' (Guest)';
                                    }
                                    ?>
                                    <div style="padding: 14px 16px; border-radius: 12px; display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; <?= $isAdminReply ? 'background: #FEF3C7; border: 1px solid #FDE68A;' : 'background: #FFFFFF; border: 1px solid #E2E8F0;' ?>">
                                        <div style="flex-grow: 1;">
                                            <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 6px;">
                                                <span style="font-weight: 700; font-size: 0.88rem; <?= $isAdminReply ? 'color: #92400E;' : 'color: #0F172A;' ?>">
                                                    <?= $replyAuthor ?>
                                                </span>
                                                <span style="font-size: 0.75rem; color: #94A3B8;">
                                                    <?= date('M j, Y \a\t g:i a', strtotime($reply['created_at'])) ?>
                                                </span>
                                            </div>
                                            <p style="margin: 0; font-size: 0.92rem; color: #334155; line-height: 1.5; white-space: pre-wrap;"><?= htmlspecialchars($reply['reply_text']) ?></p>
                                        </div>

                                        <form action="manage_forum.php" method="POST" style="margin: 0;" onsubmit="return confirm('Delete this reply?');">
                                            <input type="hidden" name="action" value="delete_reply">
                                            <input type="hidden" name="reply_id" value="<?= $reply['id'] ?>">
                                            <button type="submit" style="background: none; border: none; color: #EF4444; font-size: 0.8rem; cursor: pointer; padding: 2px 6px;" title="Delete reply">
                                                ✕
                                            </button>
                                        </form>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <!-- Admin Reply Form -->
                        <form action="manage_forum.php" method="POST" style="margin: 0;">
                            <input type="hidden" name="action" value="reply">
                            <input type="hidden" name="post_id" value="<?= $post['id'] ?>">
                            <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                                <input type="text" name="reply_text" required placeholder="Write official Admin reply..." style="flex-grow: 1; min-width: 250px; padding: 10px 14px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 0.9rem; background: #FFFFFF;">
                                <button type="submit" style="padding: 10px 20px; background: #064E3B; color: #FFFFFF; font-weight: 700; font-size: 0.88rem; border: none; border-radius: 8px; cursor: pointer;">
                                    Send Admin Reply &rarr;
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

</body>
</html>
