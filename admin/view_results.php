<?php require '../includes/admin_auth_check.php'; ?>
<?php
require '../config/db.php';

$selectedUserId = isset($_GET['user_id']) ? (int) $_GET['user_id'] : 0;

$studentsStmt = $pdo->prepare('SELECT DISTINCT id, full_name FROM users ORDER BY full_name');
$studentsStmt->execute();
$students = $studentsStmt->fetchAll(PDO::FETCH_ASSOC);

if ($selectedUserId > 0) {
    $resultsStmt = $pdo->prepare(
        'SELECT quiz_results.*, users.full_name, users.email
         FROM quiz_results
         JOIN users ON quiz_results.user_id = users.id
         WHERE quiz_results.user_id = ?
         ORDER BY attempted_at DESC'
    );
    $resultsStmt->execute([$selectedUserId]);
} else {
    $resultsStmt = $pdo->prepare(
        'SELECT quiz_results.*, users.full_name, users.email
         FROM quiz_results
         JOIN users ON quiz_results.user_id = users.id
         ORDER BY attempted_at DESC'
    );
    $resultsStmt->execute();
}
$results = $resultsStmt->fetchAll(PDO::FETCH_ASSOC);

$summaryStmt = $pdo->prepare(
    'SELECT module_type, AVG(score / total_questions) * 100 AS avg_percentage
     FROM quiz_results
     GROUP BY module_type
     ORDER BY module_type'
);
$summaryStmt->execute();
$summaries = $summaryStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<?php
$pageTitle = 'View Results';
include '../includes/admin_header.php';
?>
    <main class="page-shell content-page">
        <section class="page-intro">
            <h1>View Results</h1>
            <p>Review student quiz attempts and overall module performance.</p>
        </section>

        <section class="content-section">
            <h2>Filter Results</h2>
            <form method="GET" action="view_results.php" class="filter-form">
                <label for="user_id">Student</label>
                <select id="user_id" name="user_id">
                    <option value="0">All Students</option>
                    <?php foreach ($students as $student): ?>
                        <option value="<?php echo htmlspecialchars($student['id']); ?>" <?php echo $selectedUserId === (int) $student['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($student['full_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="small-button">Filter</button>
            </form>
        </section>

        <section class="content-section">
            <h2>Quiz Results</h2>

            <?php if (count($results) === 0): ?>
                <p>No quiz results found.</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="results-table">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Email</th>
                                <th>Module</th>
                                <th>Score</th>
                                <th>Total Questions</th>
                                <th>Percentage</th>
                                <th>Date Attempted</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($results as $result): ?>
                                <?php
                                $score = (int) $result['score'];
                                $totalQuestions = (int) $result['total_questions'];
                                $percentage = $totalQuestions > 0 ? round(($score / $totalQuestions) * 100) : 0;
                                $dateAttempted = date('F j, Y, g:i A', strtotime($result['attempted_at']));
                                ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($result['full_name']); ?></td>
                                    <td><?php echo htmlspecialchars($result['email']); ?></td>
                                    <td><?php echo htmlspecialchars(ucfirst($result['module_type'])); ?></td>
                                    <td><?php echo htmlspecialchars($score); ?></td>
                                    <td><?php echo htmlspecialchars($totalQuestions); ?></td>
                                    <td><?php echo htmlspecialchars($percentage); ?>%</td>
                                    <td><?php echo htmlspecialchars($dateAttempted); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <section class="content-section">
            <h2>Average Performance by Module</h2>

            <?php if (count($summaries) === 0): ?>
                <p>No summary data available yet.</p>
            <?php else: ?>
                <div class="table-wrap summary-table-wrap">
                    <table class="results-table summary-table">
                        <thead>
                            <tr>
                                <th>Module</th>
                                <th>Average Performance</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($summaries as $summary): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars(ucfirst($summary['module_type'])); ?></td>
                                    <td><?php echo htmlspecialchars(round((float) $summary['avg_percentage'])); ?>%</td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </main>
<?php include '../includes/admin_footer.php'; ?>
