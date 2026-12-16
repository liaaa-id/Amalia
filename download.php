
<?php
session_start();

$databaseUrl = getenv('DATABASE_URL');

if (!$databaseUrl) {
    die("DATABASE_URL belum tersedia.");
}

$db = parse_url($databaseUrl);

$host = $db['host'];
$user = rawurldecode($db['user']);
$pass = rawurldecode($db['pass']);
$dbname = ltrim($db['path'], '/');
$port = $db['port'] ?? 3306;

$conn = new mysqli($host, $user, $pass, $dbname, $port);

if ($conn->connect_error) {
    die("Database tidak terhubung.");
}

$conn->set_charset("utf8mb4");

$id = (int)($_GET['id'] ?? 0);

$stmt = $conn->prepare("
    SELECT f.original_name, f.stored_name,
           b.name AS bucket_name,
           fo.name AS folder_name
    FROM files f
    JOIN buckets b ON b.id = f.bucket_id
    LEFT JOIN folders fo ON fo.id = f.folder_id
    WHERE f.id = ?
");

$stmt->bind_param("i", $id);
$stmt->execute();

$file = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$file) {
    http_response_code(404);
    die("File tidak ditemukan.");
}

$path = __DIR__ . "/uploads/" . $file['bucket_name'];

if (!empty($file['folder_name'])) {
    $folder = preg_replace('/[^a-zA-Z0-9_-]/', '_', $file['folder_name']);
    $path .= "/" . trim($folder, '_');
}

$path .= "/" . $file['stored_name'];

if (!is_file($path)) {
    http_response_code(404);
    die("Berkas fisik tidak ditemukan.");
}

header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . basename($file['original_name']) . '"');
header('Content-Length: ' . filesize($path));

readfile($path);
exit;