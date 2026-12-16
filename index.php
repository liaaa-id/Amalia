<?php
session_start();

/*
 * BUCKET STORAGE - PHP Native + MySQL
 * Jalankan melalui XAMPP (Apache + MySQL).
 */


<?php
session_start();

/*
 * BUCKET STORAGE - PHP Native + MySQL
 * Database menggunakan MySQL EthioDeploy.
 */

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
    die("Koneksi database gagal: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

$conn = new mysqli($host, $user, $pass, $dbname);
if ($conn->connect_error) {
    die("Koneksi database gagal. Pastikan MySQL aktif dan database sudah diimpor: " . htmlspecialchars($conn->connect_error));
}
$conn->set_charset("utf8mb4");

$storageRoot = __DIR__ . DIRECTORY_SEPARATOR . "uploads";
if (!is_dir($storageRoot)) {
    mkdir($storageRoot, 0775, true);
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
function flash($message, $type = "success") {
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}
function go($url = "index.php") {
    header("Location: " . $url);
    exit;
}
function safeName($name) {
    $name = preg_replace('/[^a-zA-Z0-9_-]/', '_', $name);
    return trim($name, '_') ?: 'folder';
}
function ensureDir($path) {
    if (!is_dir($path)) mkdir($path, 0775, true);
}

// Buat bucket
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create_bucket') {
    $name = trim($_POST['bucket_name'] ?? '');
    if (!preg_match('/^[a-zA-Z0-9_-]{3,50}$/', $name)) {
        flash("Nama bucket 3-50 karakter dan hanya boleh huruf, angka, strip, atau underscore.", "error");
    } else {
        $stmt = $conn->prepare("INSERT INTO buckets (name) VALUES (?)");
        $stmt->bind_param("s", $name);
        if ($stmt->execute()) {
            ensureDir($storageRoot . "/" . $name);
            flash("Bucket berhasil dibuat.");
        } else {
            flash("Bucket gagal dibuat. Pastikan nama bucket belum digunakan.", "error");
        }
        $stmt->close();
    }
    go();
}

// Hapus bucket beserta seluruh isi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_bucket') {
    $bucketId = (int)($_POST['bucket_id'] ?? 0);
    $stmt = $conn->prepare("SELECT name FROM buckets WHERE id=?");
    $stmt->bind_param("i", $bucketId);
    $stmt->execute();
    $bucket = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($bucket) {
        $stmt = $conn->prepare("SELECT stored_name FROM files WHERE bucket_id=?");
        $stmt->bind_param("i", $bucketId);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($file = $result->fetch_assoc()) {
            $path = $storageRoot . "/" . $bucket['name'] . "/" . $file['stored_name'];
            if (is_file($path)) unlink($path);
        }
        $stmt->close();

        $stmt = $conn->prepare("DELETE FROM buckets WHERE id=?");
        $stmt->bind_param("i", $bucketId);
        $stmt->execute();
        $stmt->close();

        $dir = $storageRoot . "/" . $bucket['name'];
        if (is_dir($dir)) {
            $items = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
                RecursiveIteratorIterator::CHILD_FIRST
            );
            foreach ($items as $item) {
                $item->isDir() ? rmdir($item->getRealPath()) : unlink($item->getRealPath());
            }
            rmdir($dir);
        }
        flash("Bucket dan seluruh datanya berhasil dihapus.");
    } else {
        flash("Bucket tidak ditemukan.", "error");
    }
    go();
}

// Buat folder di dalam bucket
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create_folder') {
    $bucketId = (int)($_POST['bucket_id'] ?? 0);
    $folderName = trim($_POST['folder_name'] ?? '');
    $parentId = ($_POST['parent_id'] ?? '') !== '' ? (int)$_POST['parent_id'] : null;

    if (!preg_match('/^[a-zA-Z0-9_-]{1,60}$/', $folderName)) {
        flash("Nama folder hanya boleh huruf, angka, strip, dan underscore.", "error");
        go();
    }

    $stmt = $conn->prepare("SELECT name FROM buckets WHERE id=?");
    $stmt->bind_param("i", $bucketId);
    $stmt->execute();
    $bucket = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$bucket) {
        flash("Bucket tidak ditemukan.", "error");
        go();
    }

    $stmt = $conn->prepare("INSERT INTO folders (bucket_id, parent_id, name) VALUES (?, ?, ?)");
    $stmt->bind_param("iis", $bucketId, $parentId, $folderName);
    if ($stmt->execute()) {
        $folderId = $conn->insert_id;
        $folderPath = $storageRoot . "/" . $bucket['name'];
        if ($parentId) {
            $stmt2 = $conn->prepare("SELECT name FROM folders WHERE id=? AND bucket_id=?");
            $stmt2->bind_param("ii", $parentId, $bucketId);
            $stmt2->execute();
            $parent = $stmt2->get_result()->fetch_assoc();
            $stmt2->close();
            if ($parent) $folderPath .= "/" . safeName($parent['name']);
        }
        ensureDir($folderPath . "/" . safeName($folderName));
        flash("Folder berhasil dibuat.");
    } else {
        flash("Folder gagal dibuat. Mungkin nama folder sudah ada di lokasi tersebut.", "error");
    }
    $stmt->close();
    go("index.php?bucket=" . $bucketId . ($parentId ? "&folder=" . $parentId : ""));
}

// Upload file ke bucket / folder yang dipilih
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'upload_file') {
    $bucketId = (int)($_POST['bucket_id'] ?? 0);
    $folderId = ($_POST['folder_id'] ?? '') !== '' ? (int)$_POST['folder_id'] : null;

    $stmt = $conn->prepare("SELECT name FROM buckets WHERE id=?");
    $stmt->bind_param("i", $bucketId);
    $stmt->execute();
    $bucket = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$bucket || empty($_FILES['file']['name'])) {
        flash("Pilih bucket dan file terlebih dahulu.", "error");
        go();
    }

    $file = $_FILES['file'];
    $allowed = ['pdf', 'docx', 'xlsx', 'jpg', 'jpeg'];
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if ($file['error'] !== UPLOAD_ERR_OK) {
        flash("Upload gagal. Kode kesalahan: " . $file['error'], "error");
        go();
    }
    if (!in_array($extension, $allowed, true)) {
        flash("Format tidak diizinkan. Gunakan PDF, DOCX, XLSX, atau JPG.", "error");
        go();
    }
    if ($file['size'] > 10 * 1024 * 1024) {
        flash("Ukuran file maksimal 10 MB.", "error");
        go();
    }

    $folderName = "";
    if ($folderId) {
        $stmt = $conn->prepare("SELECT name FROM folders WHERE id=? AND bucket_id=?");
        $stmt->bind_param("ii", $folderId, $bucketId);
        $stmt->execute();
        $folder = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$folder) {
            flash("Folder tidak valid.", "error");
            go();
        }
        $folderName = safeName($folder['name']);
    }

    $targetDir = $storageRoot . "/" . $bucket['name'];
    if ($folderName !== "") $targetDir .= "/" . $folderName;
    ensureDir($targetDir);

    $storedName = bin2hex(random_bytes(8)) . "_" . safeName(pathinfo($file['name'], PATHINFO_FILENAME)) . "." . $extension;
    if (move_uploaded_file($file['tmp_name'], $targetDir . "/" . $storedName)) {
        $originalName = $file['name'];
        $mime = mime_content_type($targetDir . "/" . $storedName) ?: 'application/octet-stream';
        $size = (int)$file['size'];
        $stmt = $conn->prepare("INSERT INTO files (bucket_id, folder_id, original_name, stored_name, mime_type, file_size) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("iisssi", $bucketId, $folderId, $originalName, $storedName, $mime, $size);
        if ($stmt->execute()) {
            flash("File berhasil diunggah.");
        } else {
            unlink($targetDir . "/" . $storedName);
            flash("Data file gagal disimpan ke database.", "error");
        }
        $stmt->close();
    } else {
        flash("File gagal dipindahkan ke penyimpanan.", "error");
    }
    go("index.php?bucket=" . $bucketId . ($folderId ? "&folder=" . $folderId : ""));
}

// Hapus satu file
if (isset($_GET['delete_file'])) {
    $fileId = (int)$_GET['delete_file'];
    $stmt = $conn->prepare("SELECT f.stored_name, b.name AS bucket_name, fo.name AS folder_name FROM files f JOIN buckets b ON b.id=f.bucket_id LEFT JOIN folders fo ON fo.id=f.folder_id WHERE f.id=?");
    $stmt->bind_param("i", $fileId);
    $stmt->execute();
    $file = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($file) {
        $path = $storageRoot . "/" . $file['bucket_name'];
        if (!empty($file['folder_name'])) $path .= "/" . safeName($file['folder_name']);
        $path .= "/" . $file['stored_name'];
        if (is_file($path)) unlink($path);
        $stmt = $conn->prepare("DELETE FROM files WHERE id=?");
        $stmt->bind_param("i", $fileId);
        $stmt->execute();
        $stmt->close();
        flash("File berhasil dihapus.");
    }
    go();
}

// Data bucket
$buckets = [];
$res = $conn->query("SELECT b.*, (SELECT COUNT(*) FROM files f WHERE f.bucket_id=b.id) AS file_count FROM buckets b ORDER BY b.id");
while ($row = $res->fetch_assoc()) $buckets[] = $row;

$selectedBucketId = isset($_GET['bucket']) ? (int)$_GET['bucket'] : (int)($buckets[0]['id'] ?? 0);
$selectedBucket = null;
foreach ($buckets as $b) if ((int)$b['id'] === $selectedBucketId) $selectedBucket = $b;

$selectedFolderId = isset($_GET['folder']) ? (int)$_GET['folder'] : 0;
$search = trim($_GET['q'] ?? '');
$folders = [];
$files = [];

if ($selectedBucket) {
    if ($selectedFolderId) {
        $stmt = $conn->prepare("SELECT * FROM folders WHERE id=? AND bucket_id=?");
        $stmt->bind_param("ii", $selectedFolderId, $selectedBucketId);
        $stmt->execute();
        $currentFolder = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$currentFolder) $selectedFolderId = 0;
    }

    $stmt = $conn->prepare("SELECT * FROM folders WHERE bucket_id=? AND " . ($selectedFolderId ? "parent_id=?" : "parent_id IS NULL") . " ORDER BY name");
    if ($selectedFolderId) $stmt->bind_param("ii", $selectedBucketId, $selectedFolderId);
    else $stmt->bind_param("i", $selectedBucketId);
    $stmt->execute();
    $r = $stmt->get_result();
    while ($row = $r->fetch_assoc()) $folders[] = $row;
    $stmt->close();

    if ($search !== '') {
        $like = "%" . $search . "%";
        $stmt = $conn->prepare("SELECT f.*, fo.name AS folder_name FROM files f LEFT JOIN folders fo ON fo.id=f.folder_id WHERE f.bucket_id=? AND f.original_name LIKE ? ORDER BY f.uploaded_at DESC");
        $stmt->bind_param("is", $selectedBucketId, $like);
    } else {
        $stmt = $conn->prepare("SELECT f.*, fo.name AS folder_name FROM files f LEFT JOIN folders fo ON fo.id=f.folder_id WHERE f.bucket_id=? AND " . ($selectedFolderId ? "f.folder_id=?" : "f.folder_id IS NULL") . " ORDER BY f.uploaded_at DESC");
        if ($selectedFolderId) $stmt->bind_param("ii", $selectedBucketId, $selectedFolderId);
        else $stmt->bind_param("i", $selectedBucketId);
    }
    $stmt->execute();
    $r = $stmt->get_result();
    while ($row = $r->fetch_assoc()) $files[] = $row;
    $stmt->close();
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Bucket Storage</title>
<style>
:root{--green:#087f68;--pale:#e2f2ed;--bg:#eef4f2;--ink:#1f302d;--muted:#71817d}
*{box-sizing:border-box}body{margin:0;background:var(--bg);font-family:Arial,sans-serif;color:var(--ink)}
.app{display:flex;min-height:100vh}.sidebar{width:255px;background:#fff;border-right:1px solid #dce7e3;padding:25px 18px;flex-shrink:0}
.brand{font-size:20px;font-weight:700;margin:0 0 22px}.btn{border:0;border-radius:8px;padding:11px 14px;cursor:pointer;font-weight:600;background:var(--green);color:#fff}.btn.light{background:#f0f5f3;color:#34514a}.btn.danger{background:#fff0ef;color:#b42318}.btn.full{width:100%}
.bucket-list{margin-top:18px}.bucket-link{display:flex;justify-content:space-between;text-decoration:none;color:#40514c;padding:12px;border-radius:8px;margin:4px 0;font-size:14px}.bucket-link.active{background:var(--pale);color:#075c4e;font-weight:700}
.main{flex:1;padding:28px;min-width:0}.top{display:flex;align-items:center;justify-content:space-between;gap:15px;flex-wrap:wrap;margin-bottom:20px}.top h1{font-size:22px;margin:0}.actions{display:flex;gap:8px;flex-wrap:wrap}.search{display:flex;gap:7px}.search input,.field{padding:11px 12px;border:1px solid #d6e1dd;border-radius:8px;background:#fff;min-width:160px}
.panel{background:#fff;border:1px solid #dce7e3;border-radius:12px;padding:18px;margin-bottom:16px}.drop{border:2px dashed #cbd9d4;border-radius:10px;padding:25px;text-align:center;color:var(--muted);margin-bottom:16px}.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(190px,1fr));gap:12px}.item{border:1px solid #e1e9e6;border-radius:10px;padding:15px;background:#fff}.item a{color:#176c5c;text-decoration:none;font-weight:600}.muted{color:var(--muted);font-size:13px}.empty{text-align:center;padding:30px;color:var(--muted)}.flash{padding:12px 15px;border-radius:8px;margin-bottom:15px;background:#e4f6ed;color:#17623f}.flash.error{background:#fff0ef;color:#a12a22}.file-row{display:flex;justify-content:space-between;align-items:center;gap:10px;padding:12px 0;border-bottom:1px solid #edf1ef}.file-row:last-child{border:0}.file-actions{display:flex;gap:10px;white-space:nowrap}.file-actions a{font-size:13px;color:#087f68;text-decoration:none}.file-actions a.delete{color:#b42318}
.modal-form{display:flex;gap:8px;flex-wrap:wrap;margin-top:10px}.crumb{font-size:13px;color:var(--muted);margin-top:8px}
@media(max-width:700px){.app{display:block}.sidebar{width:100%;border-right:0;border-bottom:1px solid #dce7e3}.main{padding:18px}.bucket-list{display:flex;overflow:auto;gap:5px}.bucket-link{min-width:145px}.file-row{align-items:flex-start;flex-direction:column}}
</style>
</head>
<body>
<div class="app">
<aside class="sidebar">
  <div class="brand">☁ Bucket Storage</div>
  <button class="btn full" onclick="document.getElementById('bucketForm').hidden=false">+ Buat bucket</button>
  <form id="bucketForm" class="modal-form" method="post" hidden>
    <input type="hidden" name="action" value="create_bucket">
    <input class="field" name="bucket_name" placeholder="Nama bucket" required>
    <button class="btn" type="submit">Simpan</button>
  </form>
  <div class="bucket-list">
    <?php foreach ($buckets as $b): ?>
      <a class="bucket-link <?= (int)$b['id']===$selectedBucketId?'active':'' ?>" href="?bucket=<?= (int)$b['id'] ?>">
        <span><?= e($b['name']) ?></span><span><?= (int)$b['file_count'] ?></span>
      </a>
    <?php endforeach; ?>
  </div>
  <p class="muted">Kelola dokumen akademik dalam satu tempat.</p>
</aside>

<main class="main">
<?php if ($flash): ?><div class="flash <?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
<?php if (!$selectedBucket): ?>
  <section class="panel empty"><h2>Belum ada bucket</h2><p>Buat bucket pertama untuk mulai menyimpan dokumen.</p></section>
<?php else: ?>
  <div class="top">
    <div>
      <h1><?= e($selectedBucket['name']) ?></h1>
      <div class="crumb"><?= $selectedFolderId ? 'Folder yang dipilih' : 'Beranda bucket' ?></div>
    </div>
    <div class="actions">
      <form class="search" method="get">
        <input type="hidden" name="bucket" value="<?= $selectedBucketId ?>">
        <input name="q" value="<?= e($search) ?>" placeholder="Cari nama file...">
        <button class="btn light">Cari</button>
      </form>
      <button class="btn light" onclick="document.getElementById('folderForm').hidden=false">Folder baru</button>
      <button class="btn" onclick="document.getElementById('uploadForm').hidden=false">Unggah file</button>
      <form method="post" onsubmit="return confirm('Yakin ingin menghapus bucket beserta seluruh isinya?')">
        <input type="hidden" name="action" value="delete_bucket">
        <input type="hidden" name="bucket_id" value="<?= $selectedBucketId ?>">
        <button class="btn danger">Hapus bucket</button>
      </form>
    </div>
  </div>

  <section class="panel" id="folderForm" hidden>
    <strong>Buat folder baru</strong>
    <form class="modal-form" method="post">
      <input type="hidden" name="action" value="create_folder">
      <input type="hidden" name="bucket_id" value="<?= $selectedBucketId ?>">
      <input type="hidden" name="parent_id" value="<?= $selectedFolderId ?: '' ?>">
      <input class="field" name="folder_name" placeholder="Contoh: Data_Mahasiswa" required>
      <button class="btn">Simpan folder</button>
    </form>
  </section>

  <section class="panel" id="uploadForm" hidden>
    <strong>Unggah file ke <?= e($selectedBucket['name']) ?></strong>
    <form class="modal-form" method="post" enctype="multipart/form-data">
      <input type="hidden" name="action" value="upload_file">
      <input type="hidden" name="bucket_id" value="<?= $selectedBucketId ?>">
      <input type="hidden" name="folder_id" value="<?= $selectedFolderId ?: '' ?>">
      <input type="file" name="file" accept=".pdf,.docx,.xlsx,.jpg,.jpeg" required>
      <button class="btn">Upload sekarang</button>
    </form>
    <p class="muted">Format: PDF, DOCX, XLSX, JPG. Maksimal 10 MB per file.</p>
  </section>

  <section class="panel">
    <div class="drop">Seret file ke area ini atau gunakan tombol <b>Unggah file</b> untuk memasukkan dokumen ke bucket.</div>
    <?php if ($selectedFolderId): ?>
      <p><a href="?bucket=<?= $selectedBucketId ?>" class="muted">← Kembali ke bucket</a></p>
    <?php endif; ?>
    <h3>Folder</h3>
    <?php if ($folders): ?>
      <div class="grid">
        <?php foreach ($folders as $folder): ?>
          <div class="item">📁 <a href="?bucket=<?= $selectedBucketId ?>&folder=<?= (int)$folder['id'] ?>"><?= e($folder['name']) ?></a><div class="muted">Folder penyimpanan</div></div>
        <?php endforeach; ?>
      </div>
    <?php else: ?><p class="muted">Belum ada folder di lokasi ini.</p><?php endif; ?>

    <h3 style="margin-top:25px">File</h3>
    <?php if ($files): ?>
      <?php foreach ($files as $f): ?>
        <div class="file-row">
          <div>📄 <b><?= e($f['original_name']) ?></b><div class="muted"><?= e($f['folder_name'] ?: 'Folder utama') ?> · <?= number_format($f['file_size']/1024,1) ?> KB · <?= e($f['uploaded_at']) ?></div></div>
          <div class="file-actions">
            <a href="download.php?id=<?= (int)$f['id'] ?>">Unduh</a>
            <a class="delete" href="?delete_file=<?= (int)$f['id'] ?>" onclick="return confirm('Hapus file ini?')">Hapus</a>
          </div>
        </div>
      <?php endforeach; ?>
    <?php else: ?><div class="empty">Folder ini kosong. Unggah file atau buat folder baru.</div><?php endif; ?>
  </section>
<?php endif; ?>
</main>
</div>
</body>
</html>
