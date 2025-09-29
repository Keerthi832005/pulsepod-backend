<?php
// Set response type to JSON
header('Content-Type: application/json');

include('db.php');

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(200); // Method Not Allowed
    echo json_encode([
        "status" => "error",
        "message" => "Only POST method is allowed"
    ]);
    exit;
}

// Validate required form fields
if (
    empty($_POST['name']) ||
    empty($_POST['email']) ||
    empty($_POST['password']) ||
    empty($_POST['confirm_password'])
) {
    http_response_code(200); // Unprocessable Entity
    echo json_encode([
        "status" => "error",
        "message" => "Missing required fields"
    ]);
    exit;
}

// Sanitize and assign inputs
$name = htmlspecialchars(strip_tags($_POST['name']));
$email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
$password = $_POST['password'];
$confirmPassword = $_POST['confirm_password'];

// Check if passwords match
if ($password !== $confirmPassword) {
    http_response_code(200); // Bad Request
    echo json_encode([
        "status" => "error",
        "message" => "Passwords do not match"
    ]);
    exit;
}

// Hash the password
// $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

// Check if email already exists
$checkStmt = $conn->prepare("SELECT id FROM register WHERE email = ?");
$checkStmt->bind_param("s", $email);
$checkStmt->execute();
$checkStmt->store_result();

if ($checkStmt->num_rows > 0) {
    http_response_code(200); // Conflict
    echo json_encode([
        "status" => "error",
        "message" => "Email already registered"
    ]);
    exit;
}
$checkStmt->close();

// Insert into database
$stmt = $conn->prepare("INSERT INTO register (name, email, password) VALUES (?, ?, ?)");
$stmt->bind_param("sss", $name, $email, $password);

if ($stmt->execute()) {
    echo json_encode([
        "status" => "success",
        "message" => "User registered successfully",
        "data" => [
            "name" => $name,
            "email" => $email
        ]
    ]);
} else {
    http_response_code(200);
    echo json_encode([
        "status" => "error",
        "message" => "Registration failed: " . $stmt->error
    ]);
}

$stmt->close();
$conn->close();
?>
