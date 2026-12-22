<?php require '../includes/admin_auth_check.php'; ?>
<?php
require '../config/db.php';

$moduleTypes = ['rules', 'batting', 'bowling', 'fielding'];
$correctOptions = ['A', 'B', 'C', 'D'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $moduleType = trim($_POST['module_type'] ?? '');
        $questionText = trim($_POST['question_text'] ?? '');
        $optionA = trim($_POST['option_a'] ?? '');
        $optionB = trim($_POST['option_b'] ?? '');
        $optionC = trim($_POST['option_c'] ?? '');
        $optionD = trim($_POST['option_d'] ?? '');
        $correctOption = trim($_POST['correct_option'] ?? '');

        if (
            in_array($moduleType, $moduleTypes, true)
            && $questionText !== ''
            && $optionA !== ''
            && $optionB !== ''
            && $optionC !== ''
            && $optionD !== ''
            && in_array($correctOption, $correctOptions, true)
        ) {
            $stmt = $pdo->prepare(
                'INSERT INTO quiz_questions (module_type, question_text, option_a, option_b, option_c, option_d, correct_option) VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([$moduleType, $questionText, $optionA, $optionB, $optionC, $optionD, $correctOption]);

            header('Location: manage_quiz.php?success=added');
            exit;
        }
    }

    if ($action === 'edit') {
        $id = (int) ($_POST['id'] ?? 0);
        $moduleType = trim($_POST['module_type'] ?? '');
        $questionText = trim($_POST['question_text'] ?? '');
        $optionA = trim($_POST['option_a'] ?? '');
        $optionB = trim($_POST['option_b'] ?? '');
        $optionC = trim($_POST['option_c'] ?? '');
        $optionD = trim($_POST['option_d'] ?? '');
        $correctOption = trim($_POST['correct_option'] ?? '');

        if (
            $id > 0
            && in_array($moduleType, $moduleTypes, true)
            && $questionText !== ''
            && $optionA !== ''
            && $optionB !== ''
            && $optionC !== ''
            && $optionD !== ''
            && in_array($correctOption, $correctOptions, true)
        ) {
            $stmt = $pdo->prepare(
                'UPDATE quiz_questions SET module_type = ?, question_text = ?, option_a = ?, option_b = ?, option_c = ?, option_d = ?, correct_option = ? WHERE id = ?'
            );
            $stmt->execute([$moduleType, $questionText, $optionA, $optionB, $optionC, $optionD, $correctOption, $id]);

            header('Location: manage_quiz.php?success=edited');
            exit;
        }
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);

        if ($id > 0) {
            $stmt = $pdo->prepare('DELETE FROM quiz_questions WHERE id = ?');
            $stmt->execute([$id]);

            header('Location: manage_quiz.php?success=deleted');
            exit;
        }
    }

    header('Location: manage_quiz.php?success=invalid');
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM quiz_questions ORDER BY module_type, id');
$stmt->execute();
$questions = $stmt->fetchAll(PDO::FETCH_ASSOC);

$successMessages = [
    'added' => 'Quiz question added successfully.',
    'edited' => 'Quiz question updated successfully.',
    'deleted' => 'Quiz question deleted successfully.',
    'invalid' => 'Please check the form and try again.',
];
$success = $_GET['success'] ?? '';
?>
<?php
$pageTitle = 'Manage Quiz';
include '../includes/admin_header.php';
?>
    <main class="page-shell content-page">
        <section class="page-intro">
            <h1>Manage Quiz</h1>
            <p>Add, edit, or remove quiz questions.</p>
        </section>

        <?php if (isset($successMessages[$success])): ?>
            <p class="message <?php echo $success === 'invalid' ? 'error' : 'success'; ?>">
                <?php echo htmlspecialchars($successMessages[$success]); ?>
            </p>
        <?php endif; ?>

        <section class="content-section">
            <h2>Existing Questions</h2>

            <?php if (count($questions) === 0): ?>
                <p>No quiz questions found.</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="results-table admin-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Question Details</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($questions as $question): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($question['id']); ?></td>
                                    <td>
                                        <form method="POST" action="manage_quiz.php" class="table-edit-form">
                                            <input type="hidden" name="action" value="edit">
                                            <input type="hidden" name="id" value="<?php echo htmlspecialchars($question['id']); ?>">

                                            <label>
                                                Module Type
                                                <select name="module_type" required>
                                                    <?php foreach ($moduleTypes as $type): ?>
                                                        <option value="<?php echo htmlspecialchars($type); ?>" <?php echo $question['module_type'] === $type ? 'selected' : ''; ?>>
                                                            <?php echo htmlspecialchars(ucfirst($type)); ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </label>

                                            <label>
                                                Question Text
                                                <textarea name="question_text" rows="3" required><?php echo htmlspecialchars($question['question_text']); ?></textarea>
                                            </label>

                                            <label>
                                                Option A
                                                <input type="text" name="option_a" value="<?php echo htmlspecialchars($question['option_a']); ?>" required>
                                            </label>

                                            <label>
                                                Option B
                                                <input type="text" name="option_b" value="<?php echo htmlspecialchars($question['option_b']); ?>" required>
                                            </label>

                                            <label>
                                                Option C
                                                <input type="text" name="option_c" value="<?php echo htmlspecialchars($question['option_c']); ?>" required>
                                            </label>

                                            <label>
                                                Option D
                                                <input type="text" name="option_d" value="<?php echo htmlspecialchars($question['option_d']); ?>" required>
                                            </label>

                                            <label>
                                                Correct Option
                                                <select name="correct_option" required>
                                                    <?php foreach ($correctOptions as $option): ?>
                                                        <option value="<?php echo htmlspecialchars($option); ?>" <?php echo $question['correct_option'] === $option ? 'selected' : ''; ?>>
                                                            <?php echo htmlspecialchars($option); ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </label>

                                            <button type="submit" class="small-button">Edit</button>
                                        </form>
                                    </td>
                                    <td>
                                        <form method="POST" action="manage_quiz.php" onsubmit="return confirm('Delete this quiz question?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo htmlspecialchars($question['id']); ?>">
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
            <h2>Add New Quiz Question</h2>
            <form method="POST" action="manage_quiz.php" class="admin-form">
                <input type="hidden" name="action" value="add">

                <label for="quiz_module_type">Module Type</label>
                <select id="quiz_module_type" name="module_type" required>
                    <?php foreach ($moduleTypes as $type): ?>
                        <option value="<?php echo htmlspecialchars($type); ?>"><?php echo htmlspecialchars(ucfirst($type)); ?></option>
                    <?php endforeach; ?>
                </select>

                <label for="question_text">Question Text</label>
                <textarea id="question_text" name="question_text" rows="4" required></textarea>

                <label for="option_a">Option A</label>
                <input type="text" id="option_a" name="option_a" required>

                <label for="option_b">Option B</label>
                <input type="text" id="option_b" name="option_b" required>

                <label for="option_c">Option C</label>
                <input type="text" id="option_c" name="option_c" required>

                <label for="option_d">Option D</label>
                <input type="text" id="option_d" name="option_d" required>

                <label for="correct_option">Correct Option</label>
                <select id="correct_option" name="correct_option" required>
                    <?php foreach ($correctOptions as $option): ?>
                        <option value="<?php echo htmlspecialchars($option); ?>"><?php echo htmlspecialchars($option); ?></option>
                    <?php endforeach; ?>
                </select>

                <button type="submit" class="primary-button">Add Question</button>
            </form>
        </section>
    </main>
<?php include '../includes/admin_footer.php'; ?>
