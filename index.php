<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

// ADMIN LANG ANG PWEDE SA index.php
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: staff_dashboard.php");
    exit;
}

require 'db.php';

// CSRF Token for security
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Flash messages for notifications
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

// Pagination setup (separate for books & members)
$perPage = 10;

// Books pagination
$pageBooks = (int)($_GET['page_books'] ?? 1);
if ($pageBooks < 1) $pageBooks = 1;
$offsetBooks = ($pageBooks - 1) * $perPage;

// Members pagination
$pageMembers = (int)($_GET['page_members'] ?? 1);
if ($pageMembers < 1) $pageMembers = 1;
$offsetMembers = ($pageMembers - 1) * $perPage;

// Search parameters
$bookSearch      = $_GET['book_search'] ?? '';
$bookSearchType  = $_GET['book_search_type'] ?? 'all';
$memberSearch    = $_GET['member_search'] ?? '';

// Build WHERE clauses with prepared statements
$bookWhere  = "";
$bookParams = [];

if ($bookSearch !== '') {
    $s = '%' . $bookSearch . '%';
    if ($bookSearchType === 'title') {
        $bookWhere  = "WHERE title LIKE ?";
        $bookParams = [$s];
    } elseif ($bookSearchType === 'author') {
        $bookWhere  = "WHERE author LIKE ?";
        $bookParams = [$s];
    } else {
        $bookWhere  = "WHERE title LIKE ? OR author LIKE ?";
        $bookParams = [$s, $s];
    }
}

$memberWhere  = "";
$memberParams = [];

if ($memberSearch !== '') {
    $m = '%' . $memberSearch . '%';
    $memberWhere  = "WHERE name LIKE ? OR email LIKE ?";
    $memberParams = [$m, $m];
}

// Dashboard data
$totalBooks    = $conn->query("SELECT COUNT(*) AS c FROM books")->fetch_assoc()['c'] ?? 0;
$totalMembers  = $conn->query("SELECT COUNT(*) AS c FROM members")->fetch_assoc()['c'] ?? 0;
$borrowedCount = $conn->query("SELECT COUNT(*) AS c FROM books WHERE status='borrowed'")->fetch_assoc()['c'] ?? 0;
$overdueCount  = $conn->query("SELECT COUNT(*) AS c FROM borrow WHERE return_date IS NULL AND DATEDIFF(CURDATE(), borrow_date) > 7")->fetch_assoc()['c'] ?? 0;

// Edit book
$editBook = null;
if (isset($_GET['edit_book'])) {
    $id = (int)$_GET['edit_book'];
    $stmt = $conn->prepare("SELECT * FROM books WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $editBook = $stmt->get_result()->fetch_assoc();
}

// Recently added (last 5)
$recentBooks   = $conn->query("SELECT title, author FROM books ORDER BY id DESC LIMIT 5");
$recentMembers = $conn->query("SELECT name FROM members ORDER BY id DESC LIMIT 5");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Library Management System - Admin Dashboard</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .chart-container {
            max-width: 400px;
            margin: 20px auto;
        }
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.8);
        }
        .modal-content {
            background: #000;
            margin: 15% auto;
            padding: 20px;
            border: 2px solid #ff006e;
            width: 80%;
            max-width: 500px;
            border-radius: 10px;
            box-shadow: var(--neon-glow);
        }
        .fade-in {
            animation: fadeIn 0.5s;
        }
        @keyframes fadeIn {
            from { opacity: 0; }
            to   { opacity: 1; }
        }
    </style>
</head>
<body>
<!-- SIDEBAR -->
<aside class="sidebar">
    <div class="brand">
        <div class="brand-logo">📚</div>
        <div class="brand-text">
            <h1>Library</h1>
            <span>Admin Dashboard</span>
        </div>
    </div>

    <div class="user-card">
        <div class="user-card-label">Logged in as</div>
        <div class="user-card-name"><?php echo htmlspecialchars($_SESSION['username']); ?></div>
        <div class="user-card-meta">Role:
            <span class="user-card-role"><?php echo htmlspecialchars($_SESSION['role']); ?></span>
        </div>
        <a href="logout.php" class="btn-outline-pill">🔒 Logout</a>
    </div>

    <div class="sidebar-nav">
        <div class="nav-section-title">Navigate</div>
        <a href="#books" class="nav-link active"><span class="icon">📘</span> Books</a>
        <a href="#members" class="nav-link"><span class="icon">👥</span> Members</a>
        <a href="#borrow" class="nav-link"><span class="icon">📤</span> Borrow</a>
        <a href="#returns" class="nav-link"><span class="icon">📥</span> Return & Overdue</a>
        <a href="#logs" class="nav-link"><span class="icon">📝</span> Activity Logs</a>
    </div>
</aside>

<!-- MAIN -->
<main class="main">
    <!-- Flash Messages -->
    <?php if ($flash): ?>
        <div class="alert-<?php echo $flash['type']; ?>" style="margin-bottom: 20px;">
            <?php echo htmlspecialchars($flash['message']); ?>
        </div>
    <?php endif; ?>

    <!-- HERO TOP -->
    <div class="topbar">
        <div class="top-left">
            <span class="top-kicker">WELCOME, ADMIN</span>
            <div class="hero-title">Library Management System</div>
            <p class="hero-sub">Manage books, members, and borrow records.</p>
        </div>
        <div>
            <div class="pill">Today: <?php echo date('M d, Y'); ?></div>
            <button id="darkModeToggle" class="btn btn-small" style="margin-top: 10px;">🌙 Toggle Mode</button>
        </div>
    </div>

    <!-- GLOBAL BOOK SEARCH -->
    <div class="global-search-wrap">
        <div class="global-search-label">Quick search · Books</div>
        <form id="bookSearchForm" method="GET" action="index.php#books">
            <div class="book-search-tabs">
                <span style="color:var(--muted);margin-right:4px;">Filter:</span>
                <label>
                    <input type="radio" name="book_search_type" value="all" style="display:none;"
                        <?php if($bookSearchType==='all') echo 'checked'; ?>>
                    <span class="chip-tab <?php if($bookSearchType==='all') echo 'active'; ?>">All</span>
                </label>
                <label>
                    <input type="radio" name="book_search_type" value="title" style="display:none;"
                        <?php if($bookSearchType==='title') echo 'checked'; ?>>
                    <span class="chip-tab <?php if($bookSearchType==='title') echo 'active'; ?>">Title</span>
                </label>
                <label>
                    <input type="radio" name="book_search_type" value="author" style="display:none;"
                        <?php if($bookSearchType==='author') echo 'checked'; ?>>
                    <span class="chip-tab <?php if($bookSearchType==='author') echo 'active'; ?>">Author</span>
                </label>
            </div>
            <div class="global-search-bar">
                <input type="text" name="book_search" placeholder="Search books..." value="<?php echo htmlspecialchars($bookSearch); ?>">
                <button type="submit">🔍 Search</button>
            </div>
        </form>
    </div>

    <!-- SUMMARY CARDS with Charts -->
    <div class="cards">
        <div class="card">
            <div class="card-title">Total Books</div>
            <div class="card-value"><?php echo $totalBooks; ?></div>
        </div>
        <div class="card">
            <div class="card-title">Borrowed</div>
            <div class="card-value"><?php echo $borrowedCount; ?></div>
        </div>
        <div class="card">
            <div class="card-title">Members</div>
            <div class="card-value"><?php echo $totalMembers; ?></div>
        </div>
        <div class="card">
            <div class="card-title">Overdue</div>
            <div class="card-value"><?php echo $overdueCount; ?></div>
        </div>
    </div>

    <div class="chart-container">
        <canvas id="statusChart"></canvas>
    </div>

    <!-- BOOKS SECTION -->
    <section id="books" class="fade-in">
        <section-header>
            <h3>Books (CRUD)</h3>
            <p>Manage your collection like a boss.</p>
        </section-header>

        <div class="two-col">
            <!-- LEFT: LISTA NG MGA BOOKS -->
            <div>
                <div class="hint">
                    Recently Added:
                    <?php
                    if ($recentBooks) {
                        $titles = [];
                        while ($b = $recentBooks->fetch_assoc()) {
                            $titles[] = htmlspecialchars($b['title']);
                        }
                        echo implode(', ', $titles);
                    }
                    ?>
                </div>

                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Cover</th>
                                <th>Title</th>
                                <th>Author</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php
                        // Books list with search + pagination
                        $bookSql = "SELECT * FROM books $bookWhere ORDER BY id DESC LIMIT ? OFFSET ?";
                        $types   = str_repeat('s', count($bookParams)) . 'ii';
                        $params  = $bookParams;
                        $params[] = $perPage;
                        $params[] = $offsetBooks;

                        $stmt = $conn->prepare($bookSql);
                        $stmt->bind_param($types, ...$params);
                        $stmt->execute();
                        $res = $stmt->get_result();

                        while ($row = $res->fetch_assoc()):
                            $cover = $row['cover_url'] ?: 'book.gif'; // fallback image
                        ?>
                            <tr>
                                <td><?php echo $row['id']; ?></td>
                                <td>
                                    <img src="<?php echo htmlspecialchars($cover); ?>"
                                         alt="<?php echo htmlspecialchars($row['title']); ?>"
                                         style="width:40px;height:55px;object-fit:cover;border-radius:4px;">
                                </td>
                                <td><?php echo htmlspecialchars($row['title']); ?></td>
                                <td><?php echo htmlspecialchars($row['author']); ?></td>
                                <td>
                                    <span class="badge <?php echo $row['status']==='borrowed' ? 'badge-danger' : 'badge-success'; ?>">
                                        <?php echo ucfirst($row['status']); ?>
                                    </span>
                                </td>
                                <td>
    <div style="display:flex; gap:6px; flex-wrap:wrap;">
        <a class="btn btn-small" style="background:#111827;border-radius:999px;border:1px solid #4b5563;"
           href="read_book.php?book_id=<?php echo $row['id']; ?>">
            📖 Read
        </a>
        <a class="btn btn-warning btn-small" href="?edit_book=<?php echo $row['id']; ?>#books">✏ Edit</a>
        <a class="btn btn-danger btn-small" href="process.php?delete_book=<?php echo $row['id']; ?>" onclick="return confirm('Delete this book?');">🗑 Delete</a>
    </div>
</td>
                            </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>

                    <!-- Pagination -->
                    <div style="text-align: center; margin-top: 10px;">
                        <?php if ($pageBooks > 1): ?>
                            <a href="?page_books=<?php echo $pageBooks-1; ?>#books" class="btn btn-small">Prev</a>
                        <?php endif; ?>
                        Page <?php echo $pageBooks; ?>
                        <?php if ($res->num_rows == $perPage): ?>
                            <a href="?page_books=<?php echo $pageBooks+1; ?>#books" class="btn btn-small">Next</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- RIGHT: ADD / EDIT BOOK FORM -->
            <div>
                <h4 class="section-title-sm"><?php echo $editBook ? 'Edit Book' : 'Add Book'; ?></h4>

                <form method="POST" action="process.php">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                    <input type="hidden" name="book_id" value="<?php echo $editBook['id'] ?? ''; ?>">

                    <label>Title</label>
                    <input type="text" name="title" required
                           value="<?php echo $editBook['title'] ?? ''; ?>">

                    <label>Author</label>
                    <input type="text" name="author" required
                           value="<?php echo $editBook['author'] ?? ''; ?>">

                    <label>Cover Image URL</label>
                    <input type="text" name="cover_url"
                           placeholder="uploads/covers/book1.jpg o https://example.com/cover.jpg"
                           value="<?php echo $editBook['cover_url'] ?? ''; ?>">

                    <div style="margin-top:6px; display:flex; gap:6px;">
                        <button class="btn btn-primary" type="submit" name="save_book">
                            <?php echo $editBook ? 'Update Book' : 'Save Book'; ?>
                        </button>

                        <?php if ($editBook): ?>
                            <a href="process.php?delete_book=<?php echo $editBook['id']; ?>"
                               class="btn btn-danger btn-small"
                               onclick="return confirm('Delete this book?');">
                                🗑 Delete Book
                            </a>
                            <a href="index.php#books" class="btn btn-small">Cancel</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </section>

    <!-- MEMBERS SECTION -->
    <section id="members" class="fade-in">
        <section-header>
            <h3>Members</h3>
            <p>Manage library members.</p>
        </section-header>

        <div class="two-col">
            <div>
                <form method="GET" action="index.php#members" class="form-inline-search">
                    <input type="text" name="member_search" placeholder="Search members..." value="<?php echo htmlspecialchars($memberSearch); ?>" class="input-search-pill">
                    <button type="submit" class="btn btn-small btn-primary">Search</button>
                </form>

                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr><th>ID</th><th>Name</th><th>Email</th></tr>
                        </thead>
                        <tbody>
                        <?php
                        // Members list with search + pagination
                        $memberSql  = "SELECT * FROM members $memberWhere ORDER BY id DESC LIMIT ? OFFSET ?";
                        $mTypes     = str_repeat("s", count($memberParams)) . "ii";
                        $mParams    = $memberParams;
                        $mParams[]  = $perPage;
                        $mParams[]  = $offsetMembers;

                        $stmt = $conn->prepare($memberSql);
                        $stmt->bind_param($mTypes, ...$mParams);
                        $stmt->execute();
                        $resMembers = $stmt->get_result();

                        while($row = $resMembers->fetch_assoc()):
                        ?>
                            <tr>
                                <td><?php echo $row['id']; ?></td>
                                <td><?php echo htmlspecialchars($row['name']); ?></td>
                                <td><?php echo htmlspecialchars($row['email']); ?></td>
                            </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>

                    <!-- Pagination (Members) -->
                    <div style="text-align: center; margin-top: 10px;">
                        <?php
                        $memberQueryBase = "member_search=" . urlencode($memberSearch);
                        ?>
                        <?php if ($pageMembers > 1): ?>
                            <a href="?<?php echo $memberQueryBase; ?>&page_members=<?php echo $pageMembers-1; ?>#members" class="btn btn-small">Prev</a>
                        <?php endif; ?>
                        Page <?php echo $pageMembers; ?>
                        <?php if ($resMembers->num_rows == $perPage): ?>
                            <a href="?<?php echo $memberQueryBase; ?>&page_members=<?php echo $pageMembers+1; ?>#members" class="btn btn-small">Next</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div>
                <h4 class="section-title-sm">Add Member</h4>
                <form method="POST" action="process.php">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                    <label>Name</label>
                    <input type="text" name="member_name" required>
                    <label>Email</label>
                    <input type="email" name="member_email" required>
                    <button class="btn btn-primary" type="submit" name="save_member">Save Member</button>
                </form>
            </div>
        </div>
    </section>

    <!-- BORROW SECTION -->
    <section id="borrow" class="fade-in">
        <section-header>
            <h3>Borrow Book</h3>
            <p>Create borrow transactions.</p>
        </section-header>

        <div class="two-col">
            <div>
                <form method="POST" action="process.php">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">

                    <label>Book (available only)</label>
                    <select name="book_id" required>
                        <option value="">-- choose book --</option>
                        <?php
                        $books = $conn->query("SELECT * FROM books WHERE status='available'");
                        while($b = $books->fetch_assoc()):
                        ?>
                            <option value="<?php echo $b['id']; ?>">
                                <?php echo htmlspecialchars($b['title']); ?> (<?php echo htmlspecialchars($b['author']); ?>)
                            </option>
                        <?php endwhile; ?>
                    </select>

                    <label>Member</label>
                    <select name="member_id" required>
                        <option value="">-- choose member --</option>
                        <?php
                        $mem = $conn->query("SELECT * FROM members");
                        while($m = $mem->fetch_assoc()):
                        ?>
                            <option value="<?php echo $m['id']; ?>">
                                <?php echo htmlspecialchars($m['name']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>

                    <label>Borrow Date</label>
                    <input type="date" name="borrow_date" required value="<?php echo date('Y-m-d'); ?>">

                    <button class="btn btn-primary" type="submit" name="borrow_book">Create Borrow Record</button>
                </form>
            </div>

            <div>
                <h4 class="section-title-sm">Currently Borrowed</h4>
                <div class="table-wrapper table-wrapper-sm">
                    <table>
                        <thead>
                            <tr>
                                <th>Book</th>
                                <th>Member</th>
                                <th>Borrowed On</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php
                        $sql = "SELECT br.id, bk.title, m.name, br.borrow_date
                                FROM borrow br
                                JOIN books bk ON br.book_id = bk.id
                                JOIN members m ON br.member_id = m.id
                                WHERE br.return_date IS NULL";
                        $resBorrow = $conn->query($sql);

                        if ($resBorrow->num_rows === 0):
                        ?>
                            <tr><td colspan="4">No active borrow records.</td></tr>
                        <?php
                        else:
                            while($r = $resBorrow->fetch_assoc()):
                                $days   = (strtotime(date('Y-m-d')) - strtotime($r['borrow_date'])) / 86400;
                                $isOver = $days > 7;
                        ?>
                            <tr>
                                <td><?php echo htmlspecialchars($r['title']); ?></td>
                                <td><?php echo htmlspecialchars($r['name']); ?></td>
                                <td><?php echo $r['borrow_date']; ?></td>
                                <td>
                                    <?php if($isOver): ?>
                                        <span class="overdue">Overdue (<?php echo (int)$days; ?> days)</span>
                                    <?php else: ?>
                                        <span class="badge badge-success">On loan</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php
                            endwhile;
                        endif;
                        ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>

    <!-- RETURN SECTION -->
    <section id="returns" class="fade-in">
        <section-header>
            <h3>Return & Overdue Check</h3>
            <p>Mark items as returned and monitor overdue books.</p>
        </section-header>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Book</th>
                        <th>Member</th>
                        <th>Borrowed On</th>
                        <th>Days</th>
                        <th style="width:90px;">Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                $sql = "SELECT br.id, bk.title, m.name, br.borrow_date
                        FROM borrow br
                        JOIN books bk ON br.book_id = bk.id
                        JOIN members m ON br.member_id = m.id
                        WHERE br.return_date IS NULL";
                $resReturns = $conn->query($sql);

                if ($resReturns->num_rows === 0):
                ?>
                    <tr><td colspan="5">Nothing to return. All borrowed books are up to date.</td></tr>
                <?php
                else:
                    while($r = $resReturns->fetch_assoc()):
                        $days = (strtotime(date('Y-m-d')) - strtotime($r['borrow_date'])) / 86400;
                ?>
                    <tr>
                        <td><?php echo htmlspecialchars($r['title']); ?></td>
                        <td><?php echo htmlspecialchars($r['name']); ?></td>
                        <td><?php echo $r['borrow_date']; ?></td>
                        <td class="<?php echo $days>7 ? 'overdue' : ''; ?>">
                            <?php echo (int)$days; ?>
                        </td>
                        <td>
                            <a class="btn btn-primary btn-small"
                               href="process.php?return_id=<?php echo $r['id']; ?>"
                               onclick="return confirm('Mark this book as returned?');">
                                ✔ Return
                            </a>
                        </td>
                    </tr>
                <?php
                    endwhile;
                endif;
                ?>
                </tbody>
            </table>
        </div>
    </section>

    <!-- ACTIVITY LOGS SECTION (BACK AGAIN 🎉) -->
    <section id="logs" class="fade-in">
        <section-header>
            <h3>Activity Logs</h3>
            <p>Recent changes made by users (admin view only).</p>
        </section-header>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th style="width:120px;">When</th>
                        <th style="width:120px;">User</th>
                        <th style="width:120px;">Action</th>
                        <th>Details</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                $logs = $conn->query("SELECT * FROM activity_logs ORDER BY created_at DESC LIMIT 30");
                if ($logs && $logs->num_rows > 0):
                    while($log = $logs->fetch_assoc()):
                ?>
                    <tr>
                        <td><?php echo $log['created_at']; ?></td>
                        <td><?php echo htmlspecialchars($log['username']); ?></td>
                        <td><?php echo htmlspecialchars($log['action']); ?></td>
                        <td><?php echo htmlspecialchars($log['details']); ?></td>
                    </tr>
                <?php
                    endwhile;
                else:
                ?>
                    <tr><td colspan="4">No activity recorded yet.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <div id="confirmModal" class="modal">
        <div class="modal-content">
            <p id="modalText"></p>
            <button class="btn btn-primary" onclick="closeModal()">OK</button>
        </div>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const ctx = document.getElementById('statusChart').getContext('2d');
    new Chart(ctx, {
        type: 'pie',
        data: {
            labels: ['Available', 'Borrowed', 'Overdue'],
            datasets: [{
                data: [
                    <?php echo max(0, $totalBooks - $borrowedCount); ?>,
                    <?php echo $borrowedCount; ?>,
                    <?php echo $overdueCount; ?>
                ],
                backgroundColor: ['#00ff88', '#ff4444', '#ffaa00']
            }]
        }
    });

    document.getElementById('darkModeToggle').addEventListener('click', () => {
        document.body.classList.toggle('light-mode');
    });

    document.querySelectorAll('.book-search-tabs label').forEach(function (label) {
        label.addEventListener('click', function () {
            const radio = this.querySelector('input[name="book_search_type"]');
            const chip  = this.querySelector('.chip-tab');
            if (!radio || !chip) return;

            document.querySelectorAll('.chip-tab').forEach(function (c) {
                c.classList.remove('active');
            });

            chip.classList.add('active');
            radio.checked = true;
            document.getElementById('bookSearchForm').submit();
        });
    });
});
</script>
</body>
</html>
