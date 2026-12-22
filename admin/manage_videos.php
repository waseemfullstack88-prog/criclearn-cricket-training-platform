<?php require '../includes/admin_auth_check.php'; ?>
<?php
require '../config/db.php';
require '../includes/functions.php';

$moduleTypes = ['batting', 'bowling', 'fielding'];
$uploadDir = '../assets/img/thumbnails/';
$webUploadDir = '/criclearn/assets/img/thumbnails/';

if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $moduleType = trim($_POST['module_type'] ?? '');
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $videoSource = trim($_POST['video_source'] ?? 'youtube'); // 'youtube' or 'googledrive'
        $youtubeUrl = trim($_POST['youtube_url'] ?? '');
        $googleDriveId = trim($_POST['google_drive_id'] ?? '');
        $status = trim($_POST['status'] ?? 'Active');
        $displayOrder = (int)($_POST['display_order'] ?? 0);
        $thumbnailUrl = '';

        // Handle thumbnail upload
        if (isset($_FILES['thumbnail']) && $_FILES['thumbnail']['error'] === UPLOAD_ERR_OK) {
            $fileTmp = $_FILES['thumbnail']['tmp_name'];
            $fileName = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', basename($_FILES['thumbnail']['name']));
            $targetPath = $uploadDir . $fileName;

            $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
            $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

            if (in_array($ext, $allowedExts)) {
                if (move_uploaded_file($fileTmp, $targetPath)) {
                    $thumbnailUrl = $webUploadDir . $fileName;
                }
            }
        } elseif (!empty($_POST['thumbnail_url'])) {
            $thumbnailUrl = trim($_POST['thumbnail_url']);
        }

        if (in_array($moduleType, $moduleTypes, true) && $title !== '' && ($videoSource === 'youtube' || $videoSource === 'googledrive')) {
            if ($videoSource === 'youtube' && $youtubeUrl === '') {
                $error = 'YouTube URL is required for YouTube videos.';
            } elseif ($videoSource === 'googledrive' && $googleDriveId === '') {
                $error = 'Google Drive ID is required for Google Drive videos.';
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO videos (module_type, title, youtube_url, google_drive_id, thumbnail_url, description, status, display_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([$moduleType, $title, ($videoSource === 'youtube' ? $youtubeUrl : null), ($videoSource === 'googledrive' ? $googleDriveId : null), $thumbnailUrl, $description, $status, $displayOrder]);

                header('Location: manage_videos.php?success=added');
                exit;
            }
        } else {
            $error = 'Please check all required fields.';
        }
    }

    if ($action === 'edit') {
        $id = (int) ($_POST['id'] ?? 0);
        $moduleType = trim($_POST['module_type'] ?? '');
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $videoSource = trim($_POST['video_source'] ?? 'youtube');
        $youtubeUrl = trim($_POST['youtube_url'] ?? '');
        $googleDriveId = trim($_POST['google_drive_id'] ?? '');
        $status = trim($_POST['status'] ?? 'Active');
        $displayOrder = (int)($_POST['display_order'] ?? 0);

        if ($id > 0 && in_array($moduleType, $moduleTypes, true) && $title !== '') {
            $stmt = $pdo->prepare('SELECT thumbnail_url FROM videos WHERE id = ?');
            $stmt->execute([$id]);
            $existingVideo = $stmt->fetch(PDO::FETCH_ASSOC);

            $thumbnailUrl = $existingVideo['thumbnail_url'] ?? '';

            // Handle new thumbnail upload
            if (isset($_FILES['thumbnail']) && $_FILES['thumbnail']['error'] === UPLOAD_ERR_OK) {
                $fileTmp = $_FILES['thumbnail']['tmp_name'];
                $fileName = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', basename($_FILES['thumbnail']['name']));
                $targetPath = $uploadDir . $fileName;

                $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
                $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

                if (in_array($ext, $allowedExts)) {
                    if (move_uploaded_file($fileTmp, $targetPath)) {
                        $thumbnailUrl = $webUploadDir . $fileName;
                    }
                }
            } elseif (!empty($_POST['thumbnail_url'])) {
                $thumbnailUrl = trim($_POST['thumbnail_url']);
            }

            $stmt = $pdo->prepare(
                'UPDATE videos SET module_type = ?, title = ?, youtube_url = ?, google_drive_id = ?, thumbnail_url = ?, description = ?, status = ?, display_order = ? WHERE id = ?'
            );
            $stmt->execute([$moduleType, $title, ($videoSource === 'youtube' ? $youtubeUrl : null), ($videoSource === 'googledrive' ? $googleDriveId : null), $thumbnailUrl, $description, $status, $displayOrder, $id]);

            header('Location: manage_videos.php?success=edited');
            exit;
        } else {
            $error = 'Invalid video data.';
        }
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);

        if ($id > 0) {
            $stmt = $pdo->prepare('DELETE FROM videos WHERE id = ?');
            $stmt->execute([$id]);

            header('Location: manage_videos.php?success=deleted');
            exit;
        }
    }
}

$stmt = $pdo->prepare('SELECT * FROM videos ORDER BY module_type, display_order ASC, id ASC');
$stmt->execute();
$videos = $stmt->fetchAll(PDO::FETCH_ASSOC);

$successMessages = [
    'added' => 'Video added successfully.',
    'edited' => 'Video updated successfully.',
    'deleted' => 'Video deleted successfully.',
];
$success = $_GET['success'] ?? '';
$error = $error ?? '';
?>
<?php
$pageTitle = 'Manage Videos';
include '../includes/admin_header.php';
?>
    <main class="page-shell content-page">
        <section class="page-intro">
            <h1>Manage Videos</h1>
            <p>Add, edit, or remove video tutorials from YouTube or Google Drive with custom thumbnails.</p>
        </section>

        <?php if (isset($successMessages[$success])): ?>
            <p class="message success">
                <?php echo htmlspecialchars($successMessages[$success]); ?>
            </p>
        <?php endif; ?>

        <?php if ($error): ?>
            <p class="message error">
                <?php echo htmlspecialchars($error); ?>
            </p>
        <?php endif; ?>

        <section class="content-section">
            <h2>Existing Videos</h2>

            <?php if (count($videos) === 0): ?>
                <p>No videos found.</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="results-table admin-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Video Details</th>
                                <th>Thumbnail</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($videos as $video): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($video['id']); ?></td>
                                    <td>
                                        <form method="POST" action="manage_videos.php" class="table-edit-form" enctype="multipart/form-data">
                                            <input type="hidden" name="action" value="edit">
                                            <input type="hidden" name="id" value="<?php echo htmlspecialchars($video['id']); ?>">

                                            <label>
                                                Module Type
                                                <select name="module_type" required>
                                                    <?php foreach ($moduleTypes as $type): ?>
                                                        <option value="<?php echo htmlspecialchars($type); ?>" <?php echo $video['module_type'] === $type ? 'selected' : ''; ?>>
                                                            <?php echo htmlspecialchars(ucfirst($type)); ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </label>

                                            <label>
                                                Title
                                                <input type="text" name="title" value="<?php echo htmlspecialchars($video['title']); ?>" required>
                                            </label>

                                            <label>
                                                Video Source
                                                <select name="video_source" required onchange="toggleVideoSource(this)">
                                                    <option value="youtube" <?= (!$video['google_drive_id'] && $video['youtube_url']) ? 'selected' : '' ?>>YouTube</option>
                                                    <option value="googledrive" <?= $video['google_drive_id'] ? 'selected' : '' ?>>Google Drive</option>
                                                </select>
                                            </label>

                                            <label id="youtube-url-label" style="display: <?= (!$video['google_drive_id'] && $video['youtube_url']) ? 'block' : 'none' ?>;">
                                                YouTube URL
                                                <input type="url" name="youtube_url" value="<?php echo htmlspecialchars($video['youtube_url'] ?? ''); ?>">
                                            </label>

                                            <label id="googledrive-id-label" style="display: <?= $video['google_drive_id'] ? 'block' : 'none' ?>;">
                                                Google Drive ID
                                                <input type="text" name="google_drive_id" placeholder="e.g., 1A2B3C4D5E6F7G8H9I0J" value="<?php echo htmlspecialchars($video['google_drive_id'] ?? ''); ?>">
                                            </label>

                                             <label>
                                                 Description
                                                 <textarea name="description" rows="3"><?php echo htmlspecialchars($video['description'] ?? ''); ?></textarea>
                                             </label>

                                             <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 8px;">
                                                 <label style="margin:0;">
                                                     Status
                                                     <select name="status" required>
                                                         <option value="Active" <?= $video['status'] === 'Active' ? 'selected' : '' ?>>Active</option>
                                                         <option value="Inactive" <?= $video['status'] === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
                                                     </select>
                                                 </label>
                                                 <label style="margin:0;">
                                                     Display Order
                                                     <input type="number" name="display_order" value="<?= (int)$video['display_order'] ?>" min="0" required>
                                                 </label>
                                             </div>

                                             <button type="submit" class="small-button">Edit</button>
                                        </form>
                                    </td>
                                    <td>
                                        <?php if ($video['thumbnail_url']): ?>
                                            <img src="<?php echo htmlspecialchars($video['thumbnail_url']); ?>" alt="Thumbnail" style="max-height: 80px; border-radius: 6px;">
                                        <?php else: ?>
                                            <span style="color: #94A3B8; font-size: 0.85rem;">No thumbnail</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <form method="POST" action="manage_videos.php" onsubmit="return confirm('Delete this video?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo htmlspecialchars($video['id']); ?>">
                                            <button type="submit" class="small-button danger-button">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <section class="content-section">
            <h2>Add New Video</h2>
            <form method="POST" action="manage_videos.php" class="admin-form" enctype="multipart/form-data">
                <input type="hidden" name="action" value="add">

                <label for="module_type">Module Type</label>
                <select id="module_type" name="module_type" required>
                    <?php foreach ($moduleTypes as $type): ?>
                        <option value="<?php echo htmlspecialchars($type); ?>"><?php echo htmlspecialchars(ucfirst($type)); ?></option>
                    <?php endforeach; ?>
                </select>

                <label for="title">Title</label>
                <input type="text" id="title" name="title" required>

                <label for="video_source">Video Source</label>
                <select id="video_source" name="video_source" required onchange="toggleVideoSource(this)">
                    <option value="youtube">YouTube</option>
                    <option value="googledrive">Google Drive</option>
                </select>

                <label for="youtube_url" id="youtube-url-label">YouTube URL</label>
                <input type="url" id="youtube_url" name="youtube_url" style="display: block;">

                <label for="google_drive_id" id="googledrive-id-label" style="display: none;">Google Drive ID</label>
                <input type="text" id="google_drive_id" name="google_drive_id" placeholder="e.g., 1A2B3C4D5E6F7G8H9I0J" style="display: none;">

                <label for="description">Description</label>
                <textarea id="description" name="description" rows="5"></textarea>

                <label for="thumbnail">Custom Thumbnail (Optional)</label>
                <input type="file" id="thumbnail" name="thumbnail" accept="image/*">
                <p style="font-size: 0.85rem; color: #64748B; margin-top: 4px;">Recommended size: 320x180px or 640x360px</p>

                <label for="thumbnail_url">Or Thumbnail URL (Fallback)</label>
                <input type="url" id="thumbnail_url" name="thumbnail_url" placeholder="https://example.com/thumbnail.jpg">

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 18px; margin-bottom: 18px;">
                    <label for="add-status">
                        Status
                        <select id="add-status" name="status" required>
                            <option value="Active">Active</option>
                            <option value="Inactive">Inactive</option>
                        </select>
                    </label>
                    <label for="add-order">
                        Display Order
                        <input type="number" id="add-order" name="display_order" value="0" min="0" required>
                    </label>
                </div>

                <button type="submit" class="primary-button">Add Video</button>
            </form>
        </section>

        <section class="content-section" style="background: #F0FDF4; border-radius: 12px; border: 1px solid #A7F3D0; padding: 24px;">
            <h3 style="margin-top: 0; color: #047857;">📌 How to Get Google Drive Video ID</h3>
            <ol style="line-height: 1.8; color: #1F2937;">
                <li><strong>Upload video to Google Drive</strong> and keep it in your account.</li>
                <li><strong>Share the file</strong> and ensure it's accessible (set to "Anyone with the link can view").</li>
                <li><strong>Right-click the file</strong> → <strong>Share</strong> → Copy the link.</li>
                <li><strong>Extract the ID</strong> from the URL:
                    <br><code style="background: #FFFFFF; padding: 4px 8px; border-radius: 4px;">https://drive.google.com/file/d/<strong>THIS_IS_YOUR_ID</strong>/view?usp=sharing</code></li>
                <li><strong>Paste the ID</strong> in the Google Drive ID field above.</li>
            </ol>
        </section>
    </main>
<?php include '../includes/admin_footer.php'; ?>

<script>
function toggleVideoSource(select) {
    const videoSource = select.value;
    const youtubeLabel = document.getElementById('youtube-url-label');
    const youtubeInput = document.getElementById('youtube_url');
    const googledriveLabel = document.getElementById('googledrive-id-label');
    const googledriveInput = document.getElementById('google_drive_id');

    if (videoSource === 'youtube') {
        youtubeLabel.style.display = 'block';
        youtubeInput.style.display = 'block';
        youtubeInput.required = true;
        googledriveLabel.style.display = 'none';
        googledriveInput.style.display = 'none';
        googledriveInput.required = false;
    } else {
        youtubeLabel.style.display = 'none';
        youtubeInput.style.display = 'none';
        youtubeInput.required = false;
        googledriveLabel.style.display = 'block';
        googledriveInput.style.display = 'block';
        googledriveInput.required = true;
    }
}
</script>

