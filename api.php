<?php
session_start();
require_once 'koneksi.php';

header('Content-Type: application/json');

$contentType = isset($_SERVER["CONTENT_TYPE"]) ? trim($_SERVER["CONTENT_TYPE"]) : '';
if (strpos($contentType, 'application/json') !== false) {
    $input = json_decode(file_get_contents('php://input'), true);
} else {
    $input = $_POST;
}
$action = $input['action'] ?? '';

// Pengecekan Session Login
if ($action === 'create' || $action === 'update' || $action === 'delete') {
    if (!isset($_SESSION['user'])) {
        echo json_encode(['status' => 'error', 'message' => 'Akses Ditolak! Anda belum login.']);
        exit;
    }
}

try {
    if ($action === 'read') {
        $stmt = $pdo->query("SELECT * FROM barang ORDER BY id ASC");
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['status' => 'success', 'data' => $data]);
    } 
    elseif ($action === 'create') {
        $name = $input['name'] ?? '';
        $price = $input['price'] ?? 0;
        $image = null;
        
        if (isset($_FILES['image']) && $_FILES['image']['name'] !== '') {
            if ($_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $uploadDir = __DIR__ . '/uploads/';
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
                
                $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                $imageName = time() . '_' . uniqid() . '.' . $ext;
                
                if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $imageName)) {
                    $image = $imageName;
                }
            } else {
                $errCode = $_FILES['image']['error'];
                $errMsg = "Gagal upload gambar (Error Code: $errCode).";
                if ($errCode == 1) $errMsg .= " Ukuran file terlalu besar (melebihi batas maksimal server).";
                echo json_encode(['status' => 'error', 'message' => $errMsg]);
                exit;
            }
        }
        
        $stmt = $pdo->prepare("INSERT INTO barang (name, price, image) VALUES (?, ?, ?)");
        $stmt->execute([$name, $price, $image]);
        
        echo json_encode(['status' => 'success', 'id' => $pdo->lastInsertId()]);
    } 
    elseif ($action === 'update') {
        $id = $input['id'] ?? 0;
        $name = $input['name'] ?? '';
        $price = $input['price'] ?? 0;
        
        $image = null;
        if (isset($_FILES['image']) && $_FILES['image']['name'] !== '') {
            if ($_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $uploadDir = __DIR__ . '/uploads/';
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
                
                $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                $imageName = time() . '_' . uniqid() . '.' . $ext;
                
                if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $imageName)) {
                    $image = $imageName;
                }
            } else {
                $errCode = $_FILES['image']['error'];
                $errMsg = "Gagal upload gambar (Error Code: $errCode).";
                if ($errCode == 1) $errMsg .= " Ukuran file terlalu besar (melebihi batas maksimal server).";
                echo json_encode(['status' => 'error', 'message' => $errMsg]);
                exit;
            }
        }
        
        // If image is uploaded, update it. Otherwise, keep old image.
        if ($image !== null) {
            $stmt = $pdo->prepare("UPDATE barang SET name = ?, price = ?, image = ? WHERE id = ?");
            $stmt->execute([$name, $price, $image, $id]);
        } else {
            $stmt = $pdo->prepare("UPDATE barang SET name = ?, price = ? WHERE id = ?");
            $stmt->execute([$name, $price, $id]);
        }
        
        echo json_encode(['status' => 'success']);
    } 
    elseif ($action === 'delete') {
        $id = $input['id'] ?? 0;
        
        $stmt = $pdo->prepare("DELETE FROM barang WHERE id = ?");
        $stmt->execute([$id]);
        
        echo json_encode(['status' => 'success']);
    } 
    else {
        echo json_encode(['status' => 'error', 'message' => 'Invalid action']);
    }
} catch(PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>
