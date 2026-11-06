<?php
// db.php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "CMS_db";


$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("Database Connection failed: " . mysqli_connect_error());
}

$expire_registrations_sql = "UPDATE users AS patient
    SET status = 'Pending'
    WHERE patient.role = 'Patient'
      AND patient.status = 'Active'
      AND NOT EXISTS (
          SELECT 1
          FROM billing AS registration_fee
          WHERE registration_fee.patient_id = patient.id
            AND registration_fee.bill_type = 'Registration'
            AND registration_fee.payment_status = 'Paid'
            AND registration_fee.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
      )";

if (!mysqli_query($conn, $expire_registrations_sql)) {
    error_log("Failed to expire patient registration fees: " . mysqli_error($conn));
}

function split_staff_report_attachments($message)
{
    $attachments = [];
    $pattern = '/\n?<!--REPORT_ATTACHMENTS:([A-Za-z0-9+\/=]+)-->$/';

    if (preg_match($pattern, $message, $matches, PREG_OFFSET_CAPTURE)) {
        $decoded = base64_decode($matches[1][0], true);
        $parsed = $decoded === false ? null : json_decode($decoded, true);

        if (is_array($parsed)) {
            foreach ($parsed as $attachment) {
                if (
                    is_array($attachment)
                    && isset($attachment['name'], $attachment['path'])
                    && is_string($attachment['name'])
                    && is_string($attachment['path'])
                    && preg_match('/^uploads\/reports\/[a-f0-9]{32}\.(pdf|doc|docx|xls|xlsx|jpg|jpeg|png|gif|webp)$/i', $attachment['path'])
                ) {
                    $attachments[] = $attachment;
                }
            }

            $message = substr($message, 0, $matches[0][1]);
        }
    }

    return [$message, $attachments];
}

function save_staff_report($conn, $sender_id, $title, $message, $uploaded_files)
{
    $title = trim((string)$title);
    $message = trim((string)$message);
    $file_names = $uploaded_files['name'] ?? [];
    if (!is_array($file_names)) {
        return 'invalid_upload';
    }

    $upload_count = count(array_filter($file_names, static function ($name) {
        return trim((string)$name) !== '';
    }));

    if ($title === '' || ($message === '' && $upload_count === 0)) {
        return 'invalid_report';
    }

    if ($upload_count > 10) {
        return 'invalid_upload';
    }

    $allowed_mime_types = [
        'pdf' => ['application/pdf'],
        'doc' => ['application/msword', 'application/x-ole-storage'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/x-zip-compressed'],
        'xls' => ['application/vnd.ms-excel', 'application/x-ole-storage'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip', 'application/x-zip-compressed'],
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png' => ['image/png'],
        'gif' => ['image/gif'],
        'webp' => ['image/webp'],
    ];
    $upload_dir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'staffs' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'reports';
    if ($upload_count > 0 && !is_dir($upload_dir) && !mkdir($upload_dir, 0755, true)) {
        return 'upload_error';
    }

    $file_info = class_exists('finfo') ? new finfo(FILEINFO_MIME_TYPE) : null;
    if ($upload_count > 0 && $file_info === null) {
        return 'upload_error';
    }

    $attachments = [];
    $saved_files = [];
    foreach ($file_names as $index => $original_name) {
        if (trim((string)$original_name) === '') {
            continue;
        }

        $tmp_name = $uploaded_files['tmp_name'][$index] ?? '';
        $file_size = (int)($uploaded_files['size'][$index] ?? 0);
        $upload_error = $uploaded_files['error'][$index] ?? UPLOAD_ERR_NO_FILE;
        $extension = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));
        $mime_type = $upload_error === UPLOAD_ERR_OK && is_uploaded_file($tmp_name)
            ? $file_info->file($tmp_name)
            : false;

        if (
            $upload_error !== UPLOAD_ERR_OK
            || $file_size <= 0
            || $file_size > 10 * 1024 * 1024
            || !isset($allowed_mime_types[$extension])
            || $mime_type === false
            || !in_array($mime_type, $allowed_mime_types[$extension], true)
        ) {
            foreach ($saved_files as $saved_file) {
                unlink($saved_file);
            }
            return 'invalid_upload';
        }

        $stored_name = bin2hex(random_bytes(16)) . '.' . $extension;
        $relative_path = 'uploads/reports/' . $stored_name;
        $destination = $upload_dir . DIRECTORY_SEPARATOR . $stored_name;
        if (!move_uploaded_file($tmp_name, $destination)) {
            foreach ($saved_files as $saved_file) {
                unlink($saved_file);
            }
            return 'upload_error';
        }

        $saved_files[] = $destination;
        $attachments[] = [
            'name' => basename(str_replace('\\', '/', $original_name)),
            'path' => $relative_path,
        ];
    }

    if ($attachments) {
        $attachment_json = json_encode($attachments, JSON_INVALID_UTF8_SUBSTITUTE);
        if ($attachment_json === false) {
            foreach ($saved_files as $saved_file) {
                unlink($saved_file);
            }
            return 'error';
        }
        $message .= "\n<!--REPORT_ATTACHMENTS:" . base64_encode($attachment_json) . "-->";
    }

    $safe_title = mysqli_real_escape_string($conn, $title);
    $safe_message = mysqli_real_escape_string($conn, $message);
    $sender_id = (int)$sender_id;
    $query = "INSERT INTO staff_reports (user_id, report_title, message, status, is_read, hidden_by_user)
              VALUES ('$sender_id', '$safe_title', '$safe_message', 'Sent', 0, 0)";

    if (!mysqli_query($conn, $query)) {
        foreach ($saved_files as $saved_file) {
            unlink($saved_file);
        }
        error_log("Failed to save staff report: " . mysqli_error($conn));
        return 'error';
    }

    return 'sent';
}

function staff_report_message_html($message)
{
    [$plain_message] = split_staff_report_attachments((string)$message);
    return nl2br(htmlspecialchars($plain_message));
}

function staff_report_attachments_html($report_id, $attachments)
{
    if (!$attachments) {
        return '';
    }

    $html = '<ul class="list-unstyled mb-0 mt-2">';
    foreach ($attachments as $index => $attachment) {
        $url = 'download_report_attachment.php?report_id=' . (int)$report_id . '&amp;index=' . (int)$index;
        $html .= '<li><a href="' . $url . '"><i class="fa fa-paperclip me-1"></i>'
            . htmlspecialchars($attachment['name']) . '</a></li>';
    }
    return '<div class="mb-3"><strong class="small text-muted">Attachments</strong>'
        . $html . '</ul></div>';
}

function staff_report_status_alert($status)
{
    $messages = [
        'sent' => ['success', 'Your report was sent to the admin.'],
        'invalid_report' => ['warning', 'Enter a report title and either a message or at least one attachment.'],
        'invalid_upload' => ['danger', 'Attach up to 10 valid PDF, Word, Excel, or image files, each no larger than 10 MB.'],
        'upload_error' => ['danger', 'The attachments could not be uploaded. Please try again.'],
        'error' => ['danger', 'The report could not be saved. Please try again.'],
        'hidden' => ['info', 'The report was hidden from your view.'],
        'deleted' => ['info', 'The report was removed.'],
        'report_sent' => ['success', 'Your report was sent to the admin.'],
    ];

    if (!isset($messages[$status])) {
        return '';
    }

    [$type, $message] = $messages[$status];
    return '<div class="alert alert-' . $type . ' border-0 shadow-sm rounded-4">'
        . htmlspecialchars($message) . '</div>';
}
?>