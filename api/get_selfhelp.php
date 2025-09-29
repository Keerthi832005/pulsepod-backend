<?php
header('Content-Type: application/json');
header("Access-Control-Allow-Origin: *");

$host = 'localhost';
$db = 'pulsepod';
$user = 'root';
$pass = '';

// Connect to MySQL
$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
  http_response_code(500);
  echo json_encode(['error' => 'Database connection failed']);
  exit();
}

// SQL query (filter by genre = 'love')
$sql = "SELECT id, title, mood, genre, audio_path, podcast_description, podcast_image, created_at 
        FROM podcasts 
        WHERE genre = 'selfhelp'";

$result = $conn->query($sql);
$podcasts = [];

if ($result && $result->num_rows > 0) {
  while ($row = $result->fetch_assoc()) {
    $podcasts[] = [
      'id' => (int)$row['id'],
      'title' => $row['title'],
      'mood' => $row['mood'],
      'genre' => $row['genre'],
      'audioPath' => $row['audio_path'],
      'description' => $row['podcast_description'],
      'imageResId' => $row['podcast_image'], // Make sure this is a valid image URL
      'createdAt' => $row['created_at']
    ];
  }
  echo json_encode($podcasts);
} else {
  echo json_encode([]);
}

$conn->close();
?>
