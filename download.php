<?php
session_start();
require 'db_connect.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('HTTP/1.1 403 Forbidden');
    header('Content-Type: text/html');
    exit('<h3>Access denied. Please log in to download files.</h3>');
}

// Get file ID and validate
$file_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$filename = isset($_GET['file']) ? $_GET['file'] : '';

if (!$file_id) {
    header('HTTP/1.1 400 Bad Request');
    header('Content-Type: text/html');
    exit('<h3>Invalid request. File ID is required.</h3>');
}

// Get file info from database
$stmt = $conn->prepare("SELECT file_path, title FROM study_materials WHERE id = ?");
$stmt->bind_param("i", $file_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header('HTTP/1.1 404 Not Found');
    header('Content-Type: text/html');
    exit('<h3>File not found in database.</h3>');
}

$row = $result->fetch_assoc();
$file_path = $row['file_path'];
$title = $row['title'];
$stmt->close();

// Verify file exists and is secure
if (!file_exists($file_path) || !is_file($file_path)) {
    header('HTTP/1.1 404 Not Found');
    header('Content-Type: text/html');
    exit('<h3>File not found on server.</h3>');
}

// Security check: ensure file is in uploads directory
$real_path = realpath($file_path);
$upload_dir = realpath('uploads/');
if (!$upload_dir || strpos($real_path, $upload_dir) !== 0) {
    header('HTTP/1.1 403 Forbidden');
    header('Content-Type: text/html');
    exit('<h3>Access denied. Invalid file location.</h3>');
}

// Verify it's actually a PDF file
$file_info = finfo_open(FILEINFO_MIME_TYPE);
$mime_type = finfo_file($file_info, $file_path);
finfo_close($file_info);

if ($mime_type !== 'application/pdf') {
    header('HTTP/1.1 400 Bad Request');
    header('Content-Type: text/html');
    exit('<h3>File is not a valid PDF.</h3>');
}

// Get original filename or use title
$download_name = !empty($filename) ? $filename : ($title . '.pdf');
$download_name = preg_replace('/[^a-zA-Z0-9._-]/', '_', $download_name);
if (strtolower(substr($download_name, -4)) !== '.pdf') {
    $download_name .= '.pdf';
}

// Set headers for PDF download
header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="' . $download_name . '"');
header('Content-Length: ' . filesize($file_path));
header('Cache-Control: private, must-revalidate, post-check=0, pre-check=0, max-age=1');
header('Pragma: public');
header('Expires: Sat, 26 Jul 1997 05:00:00 GMT');
header('Last-Modified: ' . gmdate('D, d M Y H:i:s', filemtime($file_path)) . ' GMT');

// Clear output buffer to prevent corruption
if (ob_get_level()) {
    ob_end_clean();
}

// Output file
readfile($file_path);
exit;
?>