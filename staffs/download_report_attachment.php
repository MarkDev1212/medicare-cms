<?php
require_once '../main/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$role = $_SESSION['role'] ?? '';
$user_id = (int)($_SESSION['user_id'] ?? 0);
$staff_roles = ['Doctor', 'Nurse', 'Finance', 'Pharmacist', 'Lab Technician', 'Receptionist'];
if (
    ($role !== 'Admin' && !in_array($role, $staff_roles, true))
    || ($role !== 'Admin' && $user_id <= 0)
) {
    http_response_code(403);
    exit('Access denied.');
}

$report_id = (int)($_GET['report_id'] ?? 0);
$attachment_index = (int)($_GET['index'] ?? -1);
$owner_filter = $role === 'Admin' ? '' : " AND user_id = '$user_id' AND (hidden_by_user = 0 OR hidden_by_user IS NULL)";
$report_result = mysqli_query(
    $conn,
    "SELECT message FROM staff_reports WHERE id = '$report_id'$owner_filter LIMIT 1"
);
$report = $report_result ? mysqli_fetch_assoc($report_result) : null;

if (!$report || $attachment_index < 0) {
    http_response_code(404);
    exit('Attachment not found.');
}

[, $attachments] = split_staff_report_attachments($report['message']);
if (!isset($attachments[$attachment_index])) {
    http_response_code(404);
    exit('Attachment not found.');
}

$attachment = $attachments[$attachment_index];
$upload_root = realpath(__DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'reports');
$file_path = realpath(__DIR__ . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $attachment['path']));

if (
    !$upload_root
    || !$file_path
    || strncasecmp($file_path, $upload_root . DIRECTORY_SEPARATOR, strlen($upload_root . DIRECTORY_SEPARATOR)) !== 0
    || !is_file($file_path)
) {
    http_response_code(404);
    exit('Attachment not found.');
}

$download_name = str_replace(["\r", "\n"], '', $attachment['name']);
header('Content-Type: application/octet-stream');
header('X-Content-Type-Options: nosniff');
header('Content-Length: ' . filesize($file_path));
header("Content-Disposition: attachment; filename*=UTF-8''" . rawurlencode($download_name));
readfile($file_path);
exit;
