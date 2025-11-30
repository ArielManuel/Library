<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require 'db.php';

// kailangan naka-login
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

// kunin yung id galing sa URL: read.php?id=123
$bookId = (int)($_GET['id'] ?? 0);
if ($bookId <= 0) {
    die("Invalid book id.");
}

// hanapin sa database yung book + pdf_url
$stmt = $conn->prepare("SELECT title, author, pdf_url FROM books WHERE id = ?");
$stmt->bind_param("i", $bookId);
$stmt->execute();
$result = $stmt->get_result();
$book = $result->fetch_assoc();

if (!$book) {
    die("Book not found.");
}

// kunin lang yung pdf_url na nasa DB
$pdfUrl = trim($book['pdf_url'] ?? '');

if ($pdfUrl === '') {
    die("This book has no file to read yet.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($book['title']); ?> - Read</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        *{box-sizing:border-box;margin:0;padding:0;}
        body{
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            background:#020617;
            color:#e5e7eb;
            min-height:100vh;
            display:flex;
            flex-direction:column;
        }
        header{
            padding:8px 14px;
            background:#020617;
            border-bottom:1px solid #1f2937;
            display:flex;
            justify-content:space-between;
            align-items:center;
        }
        h1{
            font-size:16px;
        }
        .meta{
            font-size:12px;
            color:#9ca3af;
        }
        a.btn-back{
            font-size:13px;
            padding:6px 10px;
            border-radius:999px;
            border:1px solid #4b5563;
            text-decoration:none;
            color:#e5e7eb;
            background:#020617;
        }
        a.btn-back:hover{
            background:#111827;
        }
        .viewer{
            flex:1;
            height:calc(100vh - 48px);
        }
        iframe{
            width:100%;
            height:100%;
            border:none;
        }
    </style>
</head>
<body>
<header>
    <div>
        <h1><?php echo htmlspecialchars($book['title']); ?></h1>
        <div class="meta">
            by <?php echo htmlspecialchars($book['author']); ?>
        </div>
    </div>
    <div>
        <a href="javascript:history.back()" class="btn-back">⬅ Back</a>
    </div>
</header>

<div class="viewer">
    <iframe
        src="<?php echo htmlspecialchars($pdfUrl); ?>"
        allowfullscreen
    ></iframe>
</div>
</body>
</html>
