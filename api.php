<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// Konfigurasi koneksi MySQL / phpMyAdmin (sesuaikan dengan XAMPP/Laragon Anda)
$host = "localhost";
$user = "root";
$pass = "";
$db   = "db_warteg_bahari";

$conn = new mysqli($host, $user, $pass);
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Koneksi MySQL gagal: " . $conn->connect_error]);
    exit;
}

// Buat database & tabel otomatis jika belum ada
$conn->query("CREATE DATABASE IF NOT EXISTS $db");
$conn->select_db($db);

$conn->query("CREATE TABLE IF NOT EXISTS warteg_store (
    store_key VARCHAR(50) PRIMARY KEY,
    store_value LONGTEXT NOT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)");

$method = $_SERVER['REQUEST_METHOD'];

// GET: Ambil semua data (menu, meja, transaksi, shift) dari phpMyAdmin
if ($method === 'GET') {
    $result = $conn->query("SELECT store_key, store_value FROM warteg_store");
    $data = [];
    while ($row = $result->fetch_assoc()) {
        $data[$row['store_key']] = json_decode($row['store_value'], true);
    }
    echo json_encode(["status" => "success", "data" => $data]);
    exit;
}

// POST: Simpan / perbarui data ke phpMyAdmin
if ($method === 'POST') {
    $input = json_decode(file_get_contents("php://input"), true);
    if (!$input || !isset($input['key'])) {
        echo json_encode(["status" => "error", "message" => "Payload tidak valid"]);
        exit;
    }

    $key = $conn->real_escape_string($input['key']);
    $val = json_encode($input['value']);

    $stmt = $conn->prepare("INSERT INTO warteg_store (store_key, store_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE store_value = VALUES(store_value)");
    $stmt->bind_param("ss", $key, $val);

    if ($stmt->execute()) {
        echo json_encode(["status" => "success"]);
    } else {
        echo json_encode(["status" => "error", "message" => $stmt->error]);
    }
    $stmt->close();
    exit;
}

$conn->close();
?>