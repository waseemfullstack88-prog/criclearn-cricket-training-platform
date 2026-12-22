<?php
require '../includes/auth_check.php';
require '../config/db.php';
require '../vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

$userId = $_SESSION['user_id'];
$allowedModules = ['rules', 'batting', 'bowling', 'fielding'];
$module = trim($_GET['module'] ?? '');

if (!in_array($module, $allowedModules, true)) {
    header('Location: my_results.php?error=invalid_module');
    exit;
}

// Check if student has earned certificate for this module
$stmt = $pdo->prepare(
    'SELECT c.issued_at, u.full_name 
     FROM certificates c
     JOIN users u ON c.user_id = u.id
     WHERE c.user_id = ? AND c.module_type = ?'
);
$stmt->execute([$userId, $module]);
$cert = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$cert) {
    // User hasn't earned this certificate
    header('Location: my_results.php?error=certificate_not_earned');
    exit;
}

$moduleTitleMap = [
    'rules' => 'Cricket Rules & Regulations',
    'batting' => 'Batting Masterclass',
    'bowling' => 'Bowling Fundamentals & Strategy',
    'fielding' => 'Fielding & Wicketkeeping Skills'
];

$displayModuleName = $moduleTitleMap[$module] ?? ucfirst($module) . ' Module';
$studentName = !empty($cert['full_name']) ? $cert['full_name'] : 'Cricket Scholar';
$issuedDate = date('F j, Y', strtotime($cert['issued_at']));

// Configure Dompdf options
$options = new Options();
$options->set('isHtml5ParserEnabled', true);
$options->set('isRemoteEnabled', true);
$options->set('defaultFont', 'DejaVu Sans');

$dompdf = new Dompdf($options);

// Build Certificate HTML
$html = '
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>CricLearn Certificate</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 0;
        }
        body {
            font-family: "DejaVu Sans", sans-serif;
            margin: 0;
            padding: 25px;
            background-color: #f8fafc;
            color: #1e293b;
        }
        .outer-border {
            border: 8px double #059669;
            padding: 30px;
            background: #ffffff;
            height: 90%;
            box-sizing: border-box;
            text-align: center;
            position: relative;
        }
        .inner-border {
            border: 2px solid #cbd5e1;
            padding: 35px 20px;
            height: 88%;
            box-sizing: border-box;
        }
        .brand-header {
            color: #059669;
            font-size: 28px;
            font-weight: bold;
            letter-spacing: 2px;
            text-transform: uppercase;
            margin-bottom: 5px;
        }
        .brand-sub {
            color: #64748b;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 3px;
            margin-bottom: 25px;
        }
        .cert-title {
            font-size: 36px;
            font-weight: bold;
            color: #0f172a;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 15px;
        }
        .cert-sub {
            font-size: 15px;
            color: #475569;
            margin-bottom: 20px;
            font-style: italic;
        }
        .student-name {
            font-size: 32px;
            font-weight: bold;
            color: #047857;
            border-bottom: 2px solid #059669;
            display: inline-block;
            padding-bottom: 5px;
            margin-bottom: 20px;
            width: 70%;
        }
        .cert-reason {
            font-size: 15px;
            color: #334155;
            line-height: 1.6;
            margin-bottom: 25px;
        }
        .module-name {
            font-size: 22px;
            font-weight: bold;
            color: #0f172a;
        }
        .footer-table {
            width: 100%;
            margin-top: 40px;
        }
        .footer-col {
            width: 33%;
            text-align: center;
            vertical-align: bottom;
        }
        .sig-line {
            border-top: 1px solid #94a3b8;
            width: 80%;
            margin: 0 auto 5px auto;
        }
        .sig-label {
            font-size: 12px;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .date-val {
            font-size: 14px;
            font-weight: bold;
            color: #1e293b;
        }
        .badge-stamp {
            font-size: 24px;
            font-weight: bold;
            color: #059669;
        }
    </style>
</head>
<body>
    <div class="outer-border">
        <div class="inner-border">
            <div class="brand-header">CricLearn Academy</div>
            <div class="brand-sub">Official Certificate of Achievement</div>

            <div class="cert-title">Certificate of Completion</div>
            <div class="cert-sub">This is proudly presented to</div>

            <div class="student-name">' . htmlspecialchars($studentName) . '</div>

            <div class="cert-reason">
                for demonstrating exceptional proficiency and scoring 70% or higher in the<br>
                <span class="module-name">' . htmlspecialchars($displayModuleName) . '</span>
            </div>

            <table class="footer-table">
                <tr>
                    <td class="footer-col">
                        <div class="date-val">' . htmlspecialchars($issuedDate) . '</div>
                        <div class="sig-line"></div>
                        <div class="sig-label">Date Issued</div>
                    </td>
                    <td class="footer-col">
                        <div class="badge-stamp">[ OFFICIAL CERTIFICATE ]</div>
                    </td>
                    <td class="footer-col">
                        <div class="sig-line"></div>
                        <div class="sig-label">CricLearn Instructor</div>
                    </td>
                </tr>
            </table>
        </div>
    </div>
</body>
</html>
';

$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'landscape');
$dompdf->render();

$filename = 'CricLearn_Certificate_' . strtoupper($module) . '.pdf';
$dompdf->stream($filename, ['Attachment' => 1]);
exit;
