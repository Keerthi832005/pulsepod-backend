<?php
header("Content-Type: application/json");
include('db.php');

// Check if this is a delete request via POST param 'action'
$action = $_POST['action'] ?? '';

if ($action === 'delete') {
    // DELETE PODCAST
    $id = $_POST['id'] ?? '';

    if (empty($id)) {
        echo json_encode(["success" => false, "message" => "Missing podcast ID for deletion."]);
        exit;
    }

    // Optional: fetch paths to delete files from server
    $stmtSelect = $conn->prepare("SELECT audio_path, podcast_image FROM podcasts WHERE id = ?");
    $stmtSelect->bind_param("i", $id);
    $stmtSelect->execute();
    $stmtSelect->bind_result($audioPath, $imagePath);
    $stmtSelect->fetch();
    $stmtSelect->close();

    // Delete the record
    $stmtDelete = $conn->prepare("DELETE FROM podcasts WHERE id = ?");
    $stmtDelete->bind_param("i", $id);

    if ($stmtDelete->execute()) {
        // Remove audio file if exists
        if ($audioPath && file_exists(realpath(__DIR__ . '/../') . substr($audioPath, 2))) {
            unlink(realpath(__DIR__ . '/../') . substr($audioPath, 2));
        }
        // Remove image file if exists
        if ($imagePath && file_exists(realpath(__DIR__ . '/../') . substr($imagePath, 2))) {
            unlink(realpath(__DIR__ . '/../') . substr($imagePath, 2));
        }

        echo json_encode(["success" => true, "message" => "Podcast deleted successfully."]);
    } else {
        echo json_encode(["success" => false, "message" => "Deletion failed: " . $stmtDelete->error]);
    }

    $stmtDelete->close();
    $conn->close();
    exit;
}

// Otherwise, assume UPDATE request
$id = $_POST['id'] ?? '';
$title = $_POST['title'] ?? '';
$mood = $_POST['mood'] ?? '';
$genre = $_POST['genre'] ?? '';
$description = $_POST['podcast_description'] ?? '';

if (empty($id) || empty($title) || empty($mood) || empty($genre) || empty($description)) {
    echo json_encode(["success" => false, "message" => "Missing required fields."]);
    exit;
}

// Ensure title is unique (excluding self)
$check = $conn->prepare("SELECT id FROM podcasts WHERE title = ? AND id != ?");
$check->bind_param("si", $title, $id);
$check->execute();
$check->store_result();
if ($check->num_rows > 0) {
    echo json_encode(["success" => false, "message" => "Title already exists."]);
    exit;
}
$check->close();

$imagePath = '';
$audioPath = '';

// Handle optional podcast image upload
if (isset($_FILES['podcast_image']) && $_FILES['podcast_image']['error'] === UPLOAD_ERR_OK) {
    $ext = pathinfo($_FILES['podcast_image']['name'], PATHINFO_EXTENSION);
    $fileName = uniqid() . "." . strtolower($ext);
    $imagePath = "../images/" . $fileName;
    $absPath = realpath(__DIR__ . '/../') . "/images/" . $fileName;
    if (!is_dir(dirname($absPath))) mkdir(dirname($absPath), 0777, true);
    move_uploaded_file($_FILES['podcast_image']['tmp_name'], $absPath);
}

// Handle optional podcast audio upload
if (isset($_FILES['podcast_audio']) && $_FILES['podcast_audio']['error'] === UPLOAD_ERR_OK) {
    $ext = pathinfo($_FILES['podcast_audio']['name'], PATHINFO_EXTENSION);
    $fileName = uniqid() . "." . strtolower($ext);
    $audioPath = "../uploads/" . $fileName;
    $absPath = realpath(__DIR__ . '/../') . "/uploads/" . $fileName;
    if (!is_dir(dirname($absPath))) mkdir(dirname($absPath), 0777, true);
    move_uploaded_file($_FILES['podcast_audio']['tmp_name'], $absPath);
}

// Prepare query parts dynamically
$query = "UPDATE podcasts SET title=?, mood=?, genre=?, podcast_description=?";
$params = [$title, $mood, $genre, $description];
$types = "ssss";

if ($imagePath !== '') {
    $query .= ", podcast_image=?";
    $params[] = $imagePath;
    $types .= "s";
}

if ($audioPath !== '') {
    $query .= ", audio_path=?";
    $params[] = $audioPath;
    $types .= "s";
}

$query .= " WHERE id=?";
$params[] = $id;
$types .= "i";

// Prepare and bind dynamically
$stmt = $conn->prepare($query);
$stmt->bind_param($types, ...$params);

if ($stmt->execute()) {
    echo json_encode(["success" => true, "message" => "Podcast updated successfully."]);
} else {
    echo json_encode(["success" => false, "message" => "Update failed: " . $stmt->error]);
}

$stmt->close();
$conn->close();
?>
