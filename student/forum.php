<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require '../config/db.php';

$isLoggedIn = isset($_SESSION['user_id']);
$userId = $isLoggedIn ? (int)$_SESSION['user_id'] : 0;
$fullName = $_SESSION['full_name'] ?? '';

$validModules = ['rules', 'batting', 'bowling', 'fielding'];
$currentModule = strtolower(trim($_GET['module'] ?? 'rules'));
if (!in_array($currentModule, $validModules)) {
    $currentModule = 'rules';
}

$moduleMeta = [
    'rules'    => ['name' => 'Laws & Pitch Rules', 'icon' => '📜', 'badge' => 'Rules Q&A'],
    'batting'  => ['name' => 'Batting Masterclass', 'icon' => '🏏', 'badge' => 'Batting Q&A'],
    'bowling'  => ['name' => 'Bowling Masterclass', 'icon' => '🎯', 'badge' => 'Bowling Q&A'],
    'fielding' => ['name' => 'Fielding & Tactics', 'icon' => '🛡️', 'badge' => 'Fielding Q&A']
];

$meta = $moduleMeta[$currentModule];
$pageTitle = $meta['name'] . ' - Community Forum';

// Fetch posts for current module (including guest posts)
$stmtPosts = $pdo->prepare("
    SELECT p.*, u.full_name AS student_name 
    FROM forum_posts p
    LEFT JOIN users u ON p.user_id = u.id
    WHERE p.module_type = ?
    ORDER BY p.created_at DESC
");
$stmtPosts->execute([$currentModule]);
$posts = $stmtPosts->fetchAll(PDO::FETCH_ASSOC);

// Prepare reply statement (including guest replies and admin replies)
$stmtReplies = $pdo->prepare("
    SELECT r.*, u.full_name AS student_name, a.username AS admin_username
    FROM forum_replies r
    LEFT JOIN users u ON r.user_id = u.id
    LEFT JOIN admins a ON r.admin_id = a.id
    WHERE r.post_id = ?
    ORDER BY r.created_at ASC
");

include '../includes/header.php';
?>

<div style="max-width: 1100px; margin: 0 auto; padding: 40px 20px;">
    <!-- Hero Banner -->
    <div class="student-hero-banner fade-in visible" style="margin-bottom: 30px;">
        <div class="student-hero-content">
            <div class="student-greeting">
                <span class="hero-badge" style="background: rgba(13, 148, 136, 0.2); border-color: rgba(13, 148, 136, 0.5); color: #0D9488; margin-bottom: 12px;">
                    💬 Community Discussion Forum
                </span>
                <h1><?= $meta['icon'] ?> <?= htmlspecialchars($meta['name']) ?> Q&A</h1>
                <p>Ask questions, clarify rules, discuss technique, and get answers directly from academy coaches and community members.</p>
            </div>
        </div>
    </div>

    <!-- Module Selector Navigation Tabs -->
    <div style="display: flex; gap: 10px; margin-bottom: 32px; flex-wrap: wrap;" class="fade-in visible">
        <?php foreach ($moduleMeta as $modKey => $modInfo): ?>
            <a href="forum.php?module=<?= $modKey ?>" style="padding: 10px 20px; border-radius: 12px; font-weight: 700; font-size: 0.92rem; text-decoration: none; transition: all 0.2s ease; <?= $modKey === $currentModule ? 'background: #064E3B; color: #FFFFFF; box-shadow: 0 4px 14px rgba(6,78,59,0.2);' : 'background: #FFFFFF; color: #475569; border: 1px solid var(--border-color);' ?>">
                <?= $modInfo['icon'] ?> <?= htmlspecialchars($modInfo['name']) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- Ask Question Form (Accessible to logged-in & guest visitors) -->
    <div style="background: #FFFFFF; border-radius: 16px; padding: 24px; border: 1px solid var(--border-color); box-shadow: 0 4px 18px rgba(0,0,0,0.05); margin-bottom: 36px;" class="fade-in visible">
        <h3 style="margin: 0 0 14px; font-size: 1.2rem; color: var(--emerald); font-family: 'Outfit', sans-serif;">
            Ask a Question in <?= htmlspecialchars($meta['name']) ?>
        </h3>
        <form action="forum_post_submit.php" method="POST">
            <input type="hidden" name="module_type" value="<?= htmlspecialchars($currentModule) ?>">
            
            <?php if (!$isLoggedIn): ?>
                <div style="margin-bottom: 12px;">
                    <input type="text" name="guest_name" placeholder="Your Name (Optional)" style="width: 100%; padding: 10px 14px; border-radius: 8px; border: 1px solid var(--border-color); font-size: 0.92rem; box-sizing: border-box;">
                </div>
            <?php endif; ?>

            <div style="margin-bottom: 16px;">
                <textarea name="question_text" rows="3" required placeholder="Type your question about <?= htmlspecialchars($meta['name']) ?> here..." style="width: 100%; padding: 14px; border-radius: 10px; border: 1px solid var(--border-color); font-family: inherit; font-size: 0.95rem; resize: vertical; box-sizing: border-box;"></textarea>
            </div>
            <div style="text-align: right;">
                <button type="submit" style="padding: 10px 24px; background: #064E3B; color: #FFFFFF; font-weight: 700; border: none; border-radius: 8px; cursor: pointer; transition: background 0.2s ease;">
                    Post Question &rarr;
                </button>
            </div>
        </form>
    </div>

    <!-- Forum Discussions Thread List -->
    <div class="fade-in visible">
        <h2 style="font-size: 1.35rem; color: var(--emerald); font-family: 'Outfit', sans-serif; margin-bottom: 20px;">
            Discussion Threads (<?= count($posts) ?>)
        </h2>

        <?php if (empty($posts)): ?>
            <div style="background: #FFFFFF; border-radius: 16px; padding: 40px; text-align: center; border: 1px dashed var(--border-color); color: var(--text-muted);">
                <p style="margin: 0; font-size: 1rem;">No questions posted in this module yet. Be the first to ask a question!</p>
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

                    $isMyPost = ($isLoggedIn && (int)$post['user_id'] === $userId);
                    ?>

                    <div style="background: #FFFFFF; border-radius: 16px; border: 1px solid var(--border-color); box-shadow: 0 4px 18px rgba(0,0,0,0.04); overflow: hidden;">
                        <!-- Post Header & Body -->
                        <div style="padding: 24px; border-bottom: 1px solid #F1F5F9;">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <div style="width: 36px; height: 36px; border-radius: 50%; background: #D1FAE5; color: #059669; font-weight: 800; display: flex; align-items: center; justify-content: center; font-size: 0.9rem;">
                                        <?= strtoupper(substr($authorName, 0, 1)) ?>
                                    </div>
                                    <div>
                                        <span style="font-weight: 700; color: #0F172A; font-size: 0.95rem;">
                                            <?= $authorName ?>
                                        </span>
                                        <?php if ($isMyPost): ?>
                                            <span style="display: inline-block; margin-left: 6px; padding: 1px 7px; background: #059669; color: #FFFFFF; font-size: 0.7rem; font-weight: 700; border-radius: 10px;">You</span>
                                        <?php elseif (!$post['user_id']): ?>
                                            <span style="display: inline-block; margin-left: 6px; padding: 1px 7px; background: #64748B; color: #FFFFFF; font-size: 0.7rem; font-weight: 700; border-radius: 10px;">Guest</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <span style="font-size: 0.8rem; color: var(--text-muted);">
                                    <?= date('M j, Y \a\t g:i a', strtotime($post['created_at'])) ?>
                                </span>
                            </div>

                            <p style="margin: 0; font-size: 1rem; color: #334155; line-height: 1.6; white-space: pre-wrap;"><?= htmlspecialchars($post['question_text']) ?></p>
                        </div>

                        <!-- Replies Container -->
                        <div style="background: #F8FAF9; padding: 20px 24px;">
                            <?php if (!empty($replies)): ?>
                                <div style="display: flex; flex-direction: column; gap: 14px; margin-bottom: 20px;">
                                    <?php foreach ($replies as $reply): ?>
                                        <?php
                                        $isAdminReply = !empty($reply['admin_id']);
                                        $isMyReply = ($isLoggedIn && (int)$reply['user_id'] === $userId);

                                        if ($isAdminReply) {
                                            $replyAuthor = '👑 Admin' . ($reply['admin_username'] ? ' ('.htmlspecialchars($reply['admin_username']).')' : '');
                                        } elseif ($reply['user_id']) {
                                            $replyAuthor = '👤 ' . htmlspecialchars($reply['student_name'] ?: 'Student');
                                        } else {
                                            $replyAuthor = '👤 ' . htmlspecialchars($reply['guest_name'] ?: 'Guest Visitor') . ' (Guest)';
                                        }
                                        ?>
                                        <div style="padding: 14px 16px; border-radius: 12px; <?= $isAdminReply ? 'background: #FEF3C7; border: 1px solid #FDE68A;' : 'background: #FFFFFF; border: 1px solid var(--border-color);' ?>">
                                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                                                <span style="font-weight: 700; font-size: 0.88rem; <?= $isAdminReply ? 'color: #92400E;' : 'color: #0F172A;' ?>">
                                                    <?= $replyAuthor ?>
                                                    <?php if ($isMyReply): ?>
                                                        <span style="display: inline-block; margin-left: 4px; padding: 1px 6px; background: #059669; color: #FFF; font-size: 0.68rem; font-weight: 700; border-radius: 8px;">You</span>
                                                    <?php endif; ?>
                                                </span>
                                                <span style="font-size: 0.75rem; color: var(--text-muted);">
                                                    <?= date('M j, Y \a\t g:i a', strtotime($reply['created_at'])) ?>
                                                </span>
                                            </div>
                                            <p style="margin: 0; font-size: 0.92rem; color: #334155; line-height: 1.5; white-space: pre-wrap;"><?= htmlspecialchars($reply['reply_text']) ?></p>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>

                            <!-- Inline Reply Form (Guest & Logged-in) -->
                            <form action="forum_reply_submit.php" method="POST" style="margin: 0;">
                                <input type="hidden" name="post_id" value="<?= $post['id'] ?>">
                                <input type="hidden" name="module_type" value="<?= htmlspecialchars($currentModule) ?>">
                                
                                <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                                    <?php if (!$isLoggedIn): ?>
                                        <input type="text" name="guest_name" placeholder="Your Name" style="padding: 10px 14px; border-radius: 8px; border: 1px solid var(--border-color); font-size: 0.9rem; background: #FFFFFF; width: 140px;">
                                    <?php endif; ?>
                                    
                                    <input type="text" name="reply_text" required placeholder="Write a reply..." style="flex-grow: 1; min-width: 200px; padding: 10px 14px; border-radius: 8px; border: 1px solid var(--border-color); font-size: 0.9rem; background: #FFFFFF;">
                                    <button type="submit" style="padding: 10px 18px; background: #064E3B; color: #FFFFFF; font-weight: 600; font-size: 0.88rem; border: none; border-radius: 8px; cursor: pointer; white-space: nowrap;">
                                        Post Reply
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
