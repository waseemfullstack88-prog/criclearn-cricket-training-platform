<?php
/**
 * Check if a student is eligible for a certificate in a specific module.
 * Eligibility requirement: Best score ratio (score / total_questions) >= 0.70 (70%).
 *
 * @param PDO $pdo
 * @param int $userId
 * @param string $moduleType
 * @return bool
 */
function isEligibleForCertificate(PDO $pdo, int $userId, string $moduleType): bool
{
    $stmt = $pdo->prepare(
        'SELECT score, total_questions 
         FROM quiz_results 
         WHERE user_id = ? AND module_type = ?'
    );
    $stmt->execute([$userId, $moduleType]);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($results as $row) {
        $total = (int)$row['total_questions'];
        $score = (int)$row['score'];
        if ($total > 0 && ($score / $total) >= 0.70) {
            return true;
        }
    }

    return false;
}
