<?php
header("Content-Type: application/json");

include('db.php');

// Receive form inputs
$mood = $_POST['mood'] ?? '';
$genre = $_POST['genre'] ?? '';
$title = $_POST['title'] ?? '';
$podcast_description = $_POST['podcast_description'] ?? '';

// Validate inputs
if (empty($mood) || empty($genre) || empty($title)) {
    echo json_encode(["success" => false, "message" => "Missing required fields."]);
    exit;
}

// 1. Check for unique title
$checkStmt = $conn->prepare("SELECT id FROM podcasts WHERE title = ?");
$checkStmt->bind_param("s", $title);
$checkStmt->execute();
$checkStmt->store_result();

if ($checkStmt->num_rows > 0) {
    echo json_encode([
        "success" => false,
        "message" => "A podcast with this title already exists."
    ]);
    $checkStmt->close();
    $conn->close();
    exit;
}
$checkStmt->close();

// 2. Generate podcast script
$script = "Welcome to your $mood mood podcast on $genre. Let's dive in...";

// 3. Save fake audio to ../uploads/
$audioFileName = uniqid() . ".mp3";
$relativeAudioPath = "../uploads/" . $audioFileName;
$absoluteAudioPath = realpath(__DIR__ . '/../') . "/uploads/" . $audioFileName;

if (!is_dir(dirname($absoluteAudioPath))) {
    mkdir(dirname($absoluteAudioPath), 0777, true);
}
file_put_contents($absoluteAudioPath, "FAKE_AUDIO_CONTENT_" . $script);

// 4. Handle podcast image upload
$podcastImagePath = '';
if (isset($_FILES['podcast_image']) && $_FILES['podcast_image']['error'] === UPLOAD_ERR_OK) {
    $imageTmp = $_FILES['podcast_image']['tmp_name'];
    $imageExt = pathinfo($_FILES['podcast_image']['name'], PATHINFO_EXTENSION);
    $imageFileName = uniqid() . "." . strtolower($imageExt);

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

// 5. Insert podcast into DB
$stmt = $conn->prepare("INSERT INTO podcasts (title, mood, genre, audio_path, podcast_description, podcast_image) VALUES (?, ?, ?, ?, ?, ?)");
$stmt->bind_param("ssssss", $title, $mood, $genre, $relativeAudioPath, $podcast_description, $podcastImagePath);

if ($stmt->execute()) {
    echo json_encode([
        "success" => true,
        "message" => "Podcast created successfully.",
        "data" => [
            "title" => $title,
            "mood" => $mood,
            "genre" => $genre,
            "audio_path" => $relativeAudioPath,
            "podcast_description" => $podcast_description,
            "podcast_image" => $podcastImagePath
        ]
    ]);
} else {
    echo json_encode([
        "success" => false,
        "message" => "Error: " . $stmt->error
    ]);
}

$stmt->close();
$conn->close();
?>
