<?php
include 'config.php';
header('Content-Type: application/json');

$action = $_POST['action'] ?? '';

if ($action === 'delete_rating') {
    $id = intval($_POST['id']);
    
    // Optional: Move to trash bin first if you want recovery
    // Get rating data
    $res = $conn->query("SELECT * FROM ratings WHERE id=$id");
    if ($row = $res->fetch_assoc()) {
        $name = "Rating ID: $id | " . $row['review'];
        $stmt = $conn->prepare("INSERT INTO trash_bin (item_id, item_name, source, deleted_at) VALUES (?, ?, 'ratings', NOW())");
        $stmt->bind_param("is", $id, $name);
        $stmt->execute();
    }

    // Delete
    if ($conn->query("DELETE FROM ratings WHERE id=$id")) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => $conn->error]);
    }
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid action']);
?>