<?php
// Run in terminal: php upload_material_cli.php "CSE220" "Title here" "Description here" "tags,comma,separated" "/path/to/file.pdf"

require 'db_connect.php';

if ($argc < 6) {
    echo "Usage: php upload_material_cli.php <course_code> <title> <description> <tags> <file_path>\n";
    exit(1);
}

$course_code = $argv[1];
$title = $argv[2];
$description = $argv[3];
$tags = $argv[4];
$file_path_input = $argv[5];

// Simulate logged in user (e.g., user_id = 1 for now)
$user_id = 1;

// Check file extension and type
$file_extension = strtolower(pathinfo($file_path_input, PATHINFO_EXTENSION));
if ($file_extension !== 'pdf') {
    echo "Error: Only PDF files are allowed.\n";
    exit(1);
}

if (!file_exists($file_path_input)) {
    echo "Error: File not found at $file_path_input\n";
    exit(1);
}

$upload_dir = "uploads/";
if (!is_dir($upload_dir)) mkdir($upload_dir, 0775, true);

// Generate unique filename
$dest_path = $upload_dir . time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', basename($file_path_input));

if (!copy($file_path_input, $dest_path)) {
    echo "Error: Could not copy file.\n";
    exit(1);
}

$stmt = $conn->prepare("INSERT INTO study_materials (user_id, course_code, title, description, file_path, tags) VALUES (?, ?, ?, ?, ?, ?)");
$stmt->bind_param("isssss", $user_id, $course_code, $title, $description, $dest_path, $tags);

if ($stmt->execute()) {
    echo "✅ Study material uploaded successfully.\n";
} else {
    echo "❌ Database error: " . $stmt->error . "\n";
}

$stmt->close();
$conn->close();
