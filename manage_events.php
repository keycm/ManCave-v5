<?php
include 'config.php';
header('Content-Type: application/json');

// Error reporting for debugging (remove in production)
ini_set('display_errors', 0);
error_reporting(E_ALL);

try {
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $id = $_POST['id'] ?? '';
        $title = $_POST['title'] ?? '';
        $date = $_POST['event_date'] ?? '';
        $time = $_POST['event_time'] ?? '';
        $location = $_POST['location'] ?? '';

        if (empty($title) || empty($date)) {
            throw new Exception("Title and Date are required.");
        }

        if ($id) {
            // Update
            $stmt = $conn->prepare("UPDATE events SET title=?, event_date=?, event_time=?, location=? WHERE id=?");
            if (!$stmt) throw new Exception("Prepare failed: " . $conn->error);
            $stmt->bind_param("ssssi", $title, $date, $time, $location, $id);
        } else {
            // Insert
            $stmt = $conn->prepare("INSERT INTO events (title, event_date, event_time, location) VALUES (?, ?, ?, ?)");
            if (!$stmt) throw new Exception("Prepare failed: " . $conn->error);
            $stmt->bind_param("ssss", $title, $date, $time, $location);
        }

        if ($stmt->execute()) {
            echo json_encode(['success' => true]);
        } else {
            throw new Exception("Execute failed: " . $stmt->error);
        }
        $stmt->close();
        exit;
    }

    if ($action === 'delete') {
        $id = intval($_POST['id'] ?? 0);
        $conn->query("DELETE FROM events WHERE id=$id");
        echo json_encode(['success' => true]);
        exit;
    }

    throw new Exception("Invalid action");

} catch (Exception $e) {
    http_response_code(500); // Internal Server Error
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>