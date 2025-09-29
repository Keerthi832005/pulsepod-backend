<?php
header("Content-Type: application/json");
include('db.php');

// Receive form inputs
$id = $_POST['id'] ?? '';
$mood = $_POST['mood'] ?? '';
$genre = $_POST['genre'] ?? '';
$title = $_POST['title'] ?? '';
$podcast_description = $_POST['podcast_description'] ?? '';

// Validate required fields
if (empty($id) || empty($mood) || empty($genre) || empty($title)) {
    echo json_encode(["success" => false, "message" => "Missing required fields."]);
    exit;
}

// Check if podcast exists
$checkStmt = $conn->prepare("SELECT id, podcast_image, audio_path FROM podcasts WHERE id = ?");
$checkStmt->bind_param("i", $id);
$checkStmt->execute();
$result = $checkStmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(["success" => false, "message" => "Podcast not found."]);
    exit;
}
$existingData = $result->fetch_assoc();
$checkStmt->close();

// Check for unique title (exclude current podcast)
$checkTitleStmt = $conn->prepare("SELECT id FROM podcasts WHERE title = ? AND id != ?");
$checkTitleStmt->bind_param("si", $title, $id);
$checkTitleStmt->execute();
$checkTitleStmt->store_result();

if ($checkTitleStmt->num_rows > 0) {
    echo json_encode(["success" => false, "message" => "A podcast with this title already exists."]);
    exit;
}
$checkTitleStmt->close();

// Update audio if needed (simulate regeneration)
$relativeAudioPath = $existingData['audio_path'];
if (isset($_POST['regenerate_audio']) && $_POST['regenerate_audio'] == '1') {
    $script = "Updated $mood mood podcast on $genre.";
    $audioFileName = uniqid() . ".mp3";
    $relativeAudioPath = "../uploads/" . $audioFileName;
    $absoluteAudioPath = realpath(__DIR__ . '/../') . "/uploads/" . $audioFileName;

    if (!is_dir(dirname($absoluteAudioPath))) {
        mkdir(dirname($absoluteAudioPath), 0777, true);
    }
    file_put_contents($absoluteAudioPath, "FAKE_AUDIO_CONTENT_" . $script);
}

// Handle podcast image upload
$podcastImagePath = $existingData['podcast_image'];
if (isset($_FILES['podcast_image']) && $_FILES['podcast_image']['error'] === UPLOAD_ERR_OK) {
    $imageTmp = $_FILES['podcast_image']['tmp_name'];
    $imageExt = strtolower(pathinfo($_FILES['podcast_image']['name'], PATHINFO_EXTENSION));
    $imageFileName = uniqid() . "." . $imageExt;

    $relativeImagePath = "../images/" . $imageFileName;
    $absoluteImagePath = realpath(__DIR__ . '/../') . "/images/" . $imageFileName;

    if (!is_dir(dirname($absoluteImagePath))) {
        mkdir(dirname($absoluteImagePath), 0777, true);
    }

    if (move_uploaded_file($imageTmp, $absoluteImagePath)) {
        $podcastImagePath = $relativeImagePath;
    } else {
        echo json_encode(["success" => false, "message" => "Image upload failed."]);
        exit;
    }
}

// Update podcast in DB
$updateStmt = $conn->prepare("
    UPDATE podcasts 
    SET title = ?, mood = ?, genre = ?, podcast_description = ?, podcast_image = ?, audio_path = ?
    WHERE id = ?
");
$updateStmt->bind_param("ssssssi", $title, $mood, $genre, $podcast_description, $podcastImagePath, $relativeAudioPath, $id);

if ($updateStmt->execute()) {
    echo json_encode([
        "success" => true,
        "message" => "Podcast updated successfully.",
        "data" => [
            "id" => $id,
            "title" => $title,
            "mood" => $mood,
            "genre" => $genre,
            "audio_path" => $relativeAudioPath,
            "podcast_description" => $podcast_description,
            "podcast_image" => $podcastImagePath
        ]
    ]);
} else {
    echo json_encode(["success" => false, "message" => "Error: " . $updateStmt->error]);
}

$updateStmt->close();
$conn->close();
?>
