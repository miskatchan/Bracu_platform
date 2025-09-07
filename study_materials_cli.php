<?php
// study_materials_cli.php
require 'db_connect.php';

$search = $argv[1] ?? '';

if ($search) {
    $stmt = $conn->prepare("SELECT id, course_code, title, file_path FROM study_materials WHERE course_code LIKE ? OR title LIKE ?");
    $like = "%$search%";
    $stmt->bind_param("ss", $like, $like);
} else {
    $stmt = $conn->prepare("SELECT id, course_code, title, file_path FROM study_materials");
}

$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    echo "{$row['id']} | {$row['course_code']} | {$row['title']} | {$row['file_path']}\n";
}
