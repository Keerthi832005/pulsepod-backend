<?php
include('db.php'); // your DB connection

$command = $_POST['command'] ?? '';

if (!empty($command)) {
    $stmt = $conn->prepare("INSERT INTO commands (command_text) VALUES (?)");
    $stmt->bind_param("s", $command);
    if ($stmt->execute()) {
        echo "success";
    } else {
        echo "error";
    }
} else {
    echo "no_command";
}
?>
