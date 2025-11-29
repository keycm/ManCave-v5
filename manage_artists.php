<?php
include 'config.php';
header('Content-Type: application/json');

// Error reporting for debugging
ini_set('display_errors', 0);
error_reporting(E_ALL);

try {
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $id = $_POST['id'] ?? '';
        $name = $_POST['name'] ?? '';
        $style = $_POST['style'] ?? '';
        $quote = $_POST['quote'] ?? '';
        $bio = $_POST['bio'] ?? '';
        
        $imagePath = null;
        if (!empty($_FILES['image']['name'])) {
            $uploadDir = 'uploads/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
            $fileName = time() . '_artist_' . basename($_FILES['image']['name']);
            if(move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $fileName)) {
                $imagePath = $fileName;
            } else {
                throw new Exception("Failed to upload image.");
            }
        }

        if ($id) {
            // Update
            $sql = "UPDATE artists SET name=?, style=?, quote=?, bio=?";
            if ($imagePath) $sql .= ", image_path=?";
            $sql .= " WHERE id=?";
            
            $stmt = $conn->prepare($sql);
            if (!$stmt) throw new Exception("Prepare failed: " . $conn->error);

            if ($imagePath) {
                $stmt->bind_param("sssssi", $name, $style, $quote, $bio, $imagePath, $id);
            } else {
                $stmt->bind_param("ssssi", $name, $style, $quote, $bio, $id);
            }
        } else {
            // Insert
            $stmt = $conn->prepare("INSERT INTO artists (name, style, quote, bio, image_path) VALUES (?, ?, ?, ?, ?)");
            if (!$stmt) throw new Exception("Prepare failed: " . $conn->error);
            $stmt->bind_param("sssss", $name, $style, $quote, $bio, $imagePath);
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
        $conn->query("DELETE FROM artists WHERE id=$id");
        echo json_encode(['success' => true]);
        exit;
    }

    throw new Exception("Invalid action");

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>