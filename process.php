<?php
// ipakita lahat ng error para madali mag-debug
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

// kailangan naka-login
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

require 'db.php';

/** optional: activity log helper (gagana lang kung may activity_logs table ka) */
function log_action($conn, $action, $details) {
    if (!isset($_SESSION['username'])) return;

    $u = $conn->real_escape_string($_SESSION['username']);
    $a = $conn->real_escape_string($action);
    $d = $conn->real_escape_string($details);

    $conn->query("
        INSERT INTO activity_logs (username, action, details, created_at)
        VALUES ('$u', '$a', '$d', NOW())
    ");
}

/* =======================
   BOOKS CRUD
   ======================= */

// Add / Update Book
if (isset($_POST['save_book'])) {
    $id     = $_POST['book_id'] ?? '';
    $title  = trim($_POST['title'] ?? '');
    $author = trim($_POST['author'] ?? '');
    $cover  = trim($_POST['cover_url'] ?? ''); // <-- bagong field

    if ($title === '' || $author === '') {
        die("Title and author are required.");
    }

    $titleEsc  = $conn->real_escape_string($title);
    $authorEsc = $conn->real_escape_string($author);
    $coverEsc  = $conn->real_escape_string($cover);

    if ($id === '') {
        // INSERT, siguraduhin may status = 'available'
        $sql = "
            INSERT INTO books (title, author, cover_url, status)
            VALUES ('$titleEsc', '$authorEsc', '$coverEsc', 'available')
        ";
        if (!$conn->query($sql)) {
            die("Book insert error: " . $conn->error);
        }
        log_action($conn, 'add_book', "Added book: $title");
    } else {
        // UPDATE
        $id = (int)$id;
        $sql = "
            UPDATE books
            SET title='$titleEsc',
                author='$authorEsc',
                cover_url='$coverEsc'
            WHERE id=$id
        ";
        if (!$conn->query($sql)) {
            die("Book update error: " . $conn->error);
        }
        log_action($conn, 'edit_book', "Edited book ID $id");
    }

    header("Location: index.php#books");
    exit;
}

// Delete Book (admin lang)
if (isset($_GET['delete_book'])) {
    if ($_SESSION['role'] !== 'admin') {
        die("Only admin can delete books.");
    }

    $id = (int)$_GET['delete_book'];
    if (!$conn->query("DELETE FROM books WHERE id=$id")) {
        die("Delete book error: " . $conn->error);
    }
    log_action($conn, 'delete_book', "Deleted book ID $id");

    header("Location: index.php#books");
    exit;
}

/* =======================
   MEMBERS CRUD
   ======================= */

if (isset($_POST['save_member'])) {
    $name  = trim($_POST['member_name'] ?? '');
    $email = trim($_POST['member_email'] ?? '');

    if ($name === '' || $email === '') {
        die("Name and email are required.");
    }

    $nameEsc  = $conn->real_escape_string($name);
    $emailEsc = $conn->real_escape_string($email);

    $sql = "INSERT INTO members (name, email) VALUES('$nameEsc', '$emailEsc')";
    if (!$conn->query($sql)) {
        die("Member insert error: " . $conn->error);
    }

    log_action($conn, 'add_member', "Added member: $name");

    header("Location: index.php#members");
    exit;
}

// Delete Member (admin lang)
if (isset($_GET['delete_member'])) {
    if ($_SESSION['role'] !== 'admin') {
        die("Only admin can delete members.");
    }

    $id = (int)$_GET['delete_member'];
    if (!$conn->query("DELETE FROM members WHERE id=$id")) {
        die("Delete member error: " . $conn->error);
    }

    log_action($conn, 'delete_member', "Deleted member ID $id");

    header("Location: index.php#members");
    exit;
}

/* =======================
   BORROW
   ======================= */

if (isset($_POST['borrow_book'])) {
    $book_id   = (int)($_POST['book_id'] ?? 0);
    $member_id = (int)($_POST['member_id'] ?? 0);
    $bdate     = $_POST['borrow_date'] ?? date('Y-m-d');

    if ($book_id <= 0 || $member_id <= 0) {
        die("Invalid book or member.");
    }

    $bdateEsc = $conn->real_escape_string($bdate);

    // insert borrow record
    $sql = "
        INSERT INTO borrow (book_id, member_id, borrow_date, return_date)
        VALUES ($book_id, $member_id, '$bdateEsc', NULL)
    ";
    if (!$conn->query($sql)) {
        die("Borrow insert error: " . $conn->error);
    }

    // update book status
    if (!$conn->query("UPDATE books SET status='borrowed' WHERE id=$book_id")) {
        die("Update book status error: " . $conn->error);
    }

    log_action($conn, 'borrow_book', "Book ID $book_id borrowed by member ID $member_id");

    header("Location: index.php#borrow");
    exit;
}

/* =======================
   RETURN
   ======================= */

if (isset($_GET['return_id'])) {
    $bor_id = (int)$_GET['return_id'];

    // mark returned
    if (!$conn->query("UPDATE borrow SET return_date = CURDATE() WHERE id=$bor_id")) {
        die("Set return_date error: " . $conn->error);
    }

    // get related book_id
    $res = $conn->query("SELECT book_id FROM borrow WHERE id=$bor_id");
    if ($res && $row = $res->fetch_assoc()) {
        $book_id = (int)$row['book_id'];
        if (!$conn->query("UPDATE books SET status='available' WHERE id=$book_id")) {
            die("Update book available error: " . $conn->error);
        }
        log_action($conn, 'return_book', "Borrow ID $bor_id returned (book ID $book_id)");
    }

    header("Location: index.php#returns");
    exit;
}

// fallback: kung may napuntahan kang process.php nang walang action
echo "No valid action received.";
