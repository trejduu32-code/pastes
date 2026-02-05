<?php
define('BASE_URL', 'https://vs.fwh.is');
define('DB_FILE', __DIR__ . '/data/pastes.db');

/* CONNECT SQLITE */
$db = new PDO('sqlite:' . DB_FILE);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

/* CREATE TABLE */
$db->exec("
CREATE TABLE IF NOT EXISTS pastes (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    code TEXT UNIQUE,
    content TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
)
");

/* GENERATE CODE */
function generateCode($len = 6) {
    return substr(str_shuffle('abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'), 0, $len);
}

/* CREATE PASTE */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $content = trim($_POST['content'] ?? '');
    if ($content === '') exit('Empty paste');

    do {
        $code = generateCode();
        $check = $db->prepare("SELECT 1 FROM pastes WHERE code = ?");
        $check->execute([$code]);
    } while ($check->fetch());

    $stmt = $db->prepare("INSERT INTO pastes (code, content) VALUES (?, ?)");
    $stmt->execute([$code, $content]);

    header("Location: " . BASE_URL . "/" . $code);
    exit;
}

/* VIEW PASTE */
$code = $_GET['id'] ?? null;
$paste = null;

if ($code) {
    $stmt = $db->prepare("SELECT content FROM pastes WHERE code = ?");
    $stmt->execute([$code]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($row) {
        $paste = htmlspecialchars($row['content']);
    } else {
        http_response_code(404);
        $paste = 'Paste not found';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Pastebin</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">

<header class="bg-gray-900 text-white px-6 py-4 flex justify-between">
  <a href="/" class="font-bold text-xl">pastebin</a>
  <a href="/" class="text-sm opacity-80 hover:opacity-100">+ New</a>
</header>

<main class="max-w-5xl mx-auto p-6">

<?php if (!$code): ?>

<h2 class="text-2xl font-bold mb-4">New Paste</h2>
<form method="POST">
<textarea name="content" rows="18" required
class="w-full p-3 border rounded font-mono"
placeholder="Paste text here..."></textarea>

<button class="mt-4 px-6 py-2 bg-green-600 text-white rounded">
Create Paste
</button>
</form>

<?php else: ?>

<div class="flex justify-between mb-3">
<h2 class="text-xl font-bold">Paste</h2>
<div class="flex gap-2">
<a href="<?= BASE_URL ?>/raw/<?= htmlspecialchars($code) ?>" class="px-3 py-1 border rounded">Raw</a>
<a href="/" class="px-3 py-1 bg-green-600 text-white rounded">+ New</a>
</div>
</div>

<pre class="bg-white border rounded p-4 overflow-x-auto">
<code><?= $paste ?></code>
</pre>

<?php endif; ?>

</main>
</body>
</html>
