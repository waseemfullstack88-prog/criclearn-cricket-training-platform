<?php
require '../includes/admin_auth_check.php';
require '../config/db.php';

$uploadDir = '../assets/img/rules/';
$webUploadDir = '/criclearn/assets/img/rules/';

if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

$error = '';
$success = '';

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $status = trim($_POST['status'] ?? 'Active');
        $displayOrder = (int)($_POST['display_order'] ?? 0);
        $imagePath = '';

        if (empty($title) || empty($description)) {
            $error = 'Title and Description are required fields.';
        } else {
            // File upload handling
            if (isset($_FILES['rule_image']) && $_FILES['rule_image']['error'] === UPLOAD_ERR_OK) {
                $fileTmp = $_FILES['rule_image']['tmp_name'];
                $fileName = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', basename($_FILES['rule_image']['name']));
                $targetPath = $uploadDir . $fileName;

                $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
                $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

                if (in_array($ext, $allowedExts)) {
                    if (move_uploaded_file($fileTmp, $targetPath)) {
                        $imagePath = $webUploadDir . $fileName;
                    } else {
                        $error = 'Failed to upload image to server.';
                    }
                } else {
                    $error = 'Invalid image file format. Allowed: JPG, PNG, WEBP, GIF.';
                }
            } elseif (!empty($_POST['image_url'])) {
                $imagePath = trim($_POST['image_url']);
            } else {
                $imagePath = '/criclearn/assets/img/pitch_preview.png'; // default fallback
            }

            if (empty($error)) {
                $stmt = $pdo->prepare("INSERT INTO rules (title, description, image_path, status, display_order) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$title, $description, $imagePath, $status, $displayOrder]);
                header('Location: manage_rules.php?success=added');
                exit;
            }
        }
    }

    if ($action === 'edit') {
        $id = (int)($_POST['id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $status = trim($_POST['status'] ?? 'Active');
        $displayOrder = (int)($_POST['display_order'] ?? 0);

        if ($id <= 0 || empty($title) || empty($description)) {
            $error = 'Rule ID, Title, and Description are required.';
        } else {
            // Fetch existing record
            $stmt = $pdo->prepare("SELECT image_path FROM rules WHERE id = ?");
            $stmt->execute([$id]);
            $existingRule = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($existingRule) {
                $imagePath = $existingRule['image_path'];

                if (isset($_FILES['rule_image']) && $_FILES['rule_image']['error'] === UPLOAD_ERR_OK) {
                    $fileTmp = $_FILES['rule_image']['tmp_name'];
                    $fileName = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', basename($_FILES['rule_image']['name']));
                    $targetPath = $uploadDir . $fileName;

                    $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
                    $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

                    if (in_array($ext, $allowedExts)) {
                        if (move_uploaded_file($fileTmp, $targetPath)) {
                            $imagePath = $webUploadDir . $fileName;
                        } else {
                            $error = 'Failed to upload new image.';
                        }
                    } else {
                        $error = 'Invalid image format.';
                    }
                } elseif (!empty($_POST['image_url'])) {
                    $imagePath = trim($_POST['image_url']);
                }

                if (empty($error)) {
                    $stmt = $pdo->prepare("UPDATE rules SET title = ?, description = ?, image_path = ?, status = ?, display_order = ? WHERE id = ?");
                    $stmt->execute([$title, $description, $imagePath, $status, $displayOrder, $id]);
                    header('Location: manage_rules.php?success=updated');
                    exit;
                }
            }
        }
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("DELETE FROM rules WHERE id = ?");
            $stmt->execute([$id]);
            header('Location: manage_rules.php?success=deleted');
            exit;
        }
    }
}

// Fetch all rules
$stmt = $pdo->query("SELECT * FROM rules ORDER BY display_order ASC, id DESC");
$rules = $stmt->fetchAll(PDO::FETCH_ASSOC);

$messages = [
    'added' => 'Cricket rule added successfully!',
    'updated' => 'Cricket rule updated successfully!',
    'deleted' => 'Cricket rule deleted successfully!'
];

$successMsg = $messages[$_GET['success'] ?? ''] ?? '';

$pageTitle = 'Manage Rules';
include '../includes/admin_header.php';
?>

<main class="page-shell">
    <section class="page-intro">
        <h1>Manage Cricket Rules</h1>
        <p>Add, edit, or remove dynamic cricket rule cards displayed to students.</p>
    </section>

    <?php if ($successMsg): ?>
        <p class="message success">✅ <?= htmlspecialchars($successMsg) ?></p>
    <?php endif; ?>

    <?php if ($error): ?>
        <p class="message error">❌ <?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <!-- Add New Rule Section -->
    <section class="content-section">
        <h2>➕ Add New Rule</h2>
        <form method="POST" action="manage_rules.php" enctype="multipart/form-data" class="admin-form">
            <input type="hidden" name="action" value="add">

            <div class="form-group">
                <label for="add-title">Rule Title *</label>
                <input type="text" id="add-title" name="title" placeholder="e.g. LBW (Leg Before Wicket)" required>
            </div>

            <div class="form-group">
                <label for="add-desc">Rule Description *</label>
                <textarea id="add-desc" name="description" rows="4" placeholder="Detailed explanation of the rule..." required></textarea>
            </div>

            <div class="form-group">
                <label for="add-image">Rule Image File (Upload)</label>
                <input type="file" id="add-image" name="rule_image" accept="image/*" onchange="previewImage(this, 'add-preview')">
                <div id="add-preview-wrap" style="margin-top: 10px; display: none;">
                    <span style="font-size:0.85rem; color:var(--text-muted); display:block; margin-bottom:4px;">Image Preview:</span>
                    <img id="add-preview" src="" alt="Preview" style="max-height: 140px; border-radius: 8px; border: 1px solid var(--border-color); object-fit: cover;">
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; width: 100%;">
                <div class="form-group">
                    <label for="add-status">Status</label>
                    <select id="add-status" name="status" required>
                        <option value="Active">Active</option>
                        <option value="Inactive">Inactive</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="add-order">Display Order</label>
                    <input type="number" id="add-order" name="display_order" value="0" min="0" required>
                </div>
            </div>

            <div class="form-group">
                <label for="add-url">Or Image URL (Fallback)</label>
                <input type="text" id="add-url" name="image_url" placeholder="/criclearn/assets/img/pitch_preview.png">
            </div>

            <button type="submit" class="primary-button">Save & Publish Rule</button>
        </form>
    </section>

    <!-- Existing Rules List -->
    <section class="content-section">
        <h2>📜 Existing Rules Cards (<?= count($rules) ?>)</h2>

        <?php if (empty($rules)): ?>
            <p>No cricket rules found. Add one above!</p>
        <?php else: ?>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 24px; margin-top: 20px;">
                <?php foreach ($rules as $rule): ?>
                    <div class="dashboard-card" style="display: flex; flex-direction: column; justify-content: space-between; border-radius: 14px; overflow: hidden; background: var(--bg-white);">
                        <div>
                            <div style="height: 180px; width: 100%; overflow: hidden; position: relative; border-radius: 10px; margin-bottom: 16px;">
                                <img src="<?= htmlspecialchars($rule['image_path'] ?: '/criclearn/assets/img/pitch_preview.png') ?>" alt="<?= htmlspecialchars($rule['title']) ?>" style="width:100%; height:100%; object-fit: cover;">
                            </div>

                            <form method="POST" action="manage_rules.php" enctype="multipart/form-data" class="admin-form" style="gap: 12px;">
                                <input type="hidden" name="action" value="edit">
                                <input type="hidden" name="id" value="<?= $rule['id'] ?>">

                                <div class="form-group">
                                    <label>Title</label>
                                    <input type="text" name="title" value="<?= htmlspecialchars($rule['title']) ?>" required>
                                </div>

                                <div class="form-group">
                                    <label>Description</label>
                                    <textarea name="description" rows="3" required><?= htmlspecialchars($rule['description']) ?></textarea>
                                </div>

                                 <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 8px;">
                                     <div class="form-group">
                                         <label>Status</label>
                                         <select name="status" required>
                                             <option value="Active" <?= $rule['status'] === 'Active' ? 'selected' : '' ?>>Active</option>
                                             <option value="Inactive" <?= $rule['status'] === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
                                         </select>
                                     </div>
                                     <div class="form-group">
                                         <label>Display Order</label>
                                         <input type="number" name="display_order" value="<?= (int)$rule['display_order'] ?>" min="0" required>
                                     </div>
                                 </div>

                                 <div class="form-group">
                                     <label>Change Image (Optional)</label>
                                     <input type="file" name="rule_image" accept="image/*" onchange="previewImage(this, 'edit-preview-<?= $rule['id'] ?>')">
                                     <div style="margin-top: 6px;">
                                         <img id="edit-preview-<?= $rule['id'] ?>" src="<?= htmlspecialchars($rule['image_path']) ?>" style="max-height: 80px; border-radius: 6px; display: block;">
                                     </div>
                                 </div>

                                 <div style="display: flex; gap: 10px; margin-top: 10px;">
                                     <button type="submit" class="small-button" style="flex: 1;">Update Rule</button>
                                 </div>
                            </form>
                        </div>

                        <form method="POST" action="manage_rules.php" onsubmit="return confirm('Are you sure you want to delete this rule?');" style="margin-top: 14px;">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $rule['id'] ?>">
                            <button type="submit" class="danger-button" style="width: 100%;">Delete Rule</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</main>

<script>
function previewImage(input, previewId) {
    const preview = document.getElementById(previewId);
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.src = e.target.result;
            preview.style.display = 'block';
            const wrap = document.getElementById(previewId + '-wrap');
            if (wrap) wrap.style.display = 'block';
        };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>

<?php include '../includes/admin_footer.php'; ?>
