<?php
$host = 'localhost';      // or your database host
$dbname = 'pulsepod'; // replace with your database name
$username = 'root'; // replace with your DB username
$password = ''; // replace with your DB password

// Create connection
$conn = new mysqli($host, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "message" => "Database connection failed: " . $conn->connect_error
    ]);
    exit;
}
?>
