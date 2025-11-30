<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require 'db.php';

// search query
$q = $_GET['q'] ?? '';
$qTrim = trim($q);

// base query
$where = "";
if ($qTrim !== '') {
    $s = $conn->real_escape_string($qTrim);
    $where = "WHERE title LIKE '%$s%' OR author LIKE '%$s%'";
}

// result list
$resultBooks = $conn->query("SELECT * FROM books $where ORDER BY id DESC LIMIT 40");

// some extra sections
$newBooks = $conn->query("SELECT * FROM books ORDER BY id DESC LIMIT 8");
$availableBooks = $conn->query("SELECT * FROM books WHERE status='available' ORDER BY id DESC LIMIT 8");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Open Library Style Catalog</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<style>
    :root{
        --primary:#2563eb;
        --primary-dark:#1d4ed8;
        --bg:#0b1120;
        --card:#020617;
        --border:#1f2937;
        --text:#e5e7eb;
        --muted:#9ca3af;
        --accent:#22c55e;
    }
    *{box-sizing:border-box;margin:0;padding:0;}
    body{
        font-family: system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;
        background:radial-gradient(circle at top,#1d4ed8 0,#020617 55%);
        color:var(--text);
        min-height:100vh;
    }
    a{text-decoration:none;color:inherit;}

    /* TOP BAR */
    .topbar{
        display:flex;
        justify-content:space-between;
        align-items:center;
        padding:14px 7%;
        background:rgba(15,23,42,.95);
        border-bottom:1px solid #111827;
        position:sticky;
        top:0;
        z-index:20;
    }
    .brand{
        display:flex;
        align-items:center;
        gap:10px;
    }
    .logo{
        width:34px;height:34px;
        border-radius:10px;
        background:linear-gradient(135deg,#22c55e,#4ade80);
        display:flex;
        align-items:center;
        justify-content:center;
        font-size:20px;
    }
    .brand-text{
        line-height:1.1;
    }
    .brand-text h1{
        font-size:18px;
        letter-spacing:.04em;
    }
    .brand-text span{
        font-size:11px;
        color:var(--muted);
    }
    .nav-links{
        display:flex;
        gap:14px;
        font-size:13px;
    }
    .nav-links a{
        padding:6px 9px;
        border-radius:999px;
        color:var(--muted);
    }
    .nav-links a:hover{
        background:rgba(37,99,235,.25);
        color:var(--text);
    }
    .btn-small{
        padding:6px 12px;
        border-radius:999px;
        border:1px solid rgba(148,163,184,.6);
        font-size:12px;
        display:inline-flex;
        align-items:center;
        gap:4px;
    }
    .btn-primary{
        border:none;
        background:linear-gradient(135deg,var(--primary),var(--primary-dark));
        color:#e5e7eb;
    }

    /* HERO */
    .hero{
        padding:32px 7% 18px;
        display:grid;
        grid-template-columns: minmax(0,1.8fr) minmax(0,1.2fr);
        gap:28px;
        align-items:center;
    }
    .hero-title{
        font-size:32px;
        font-weight:700;
        margin-bottom:8px;
    }
    .hero-sub{
        font-size:14px;
        color:#cbd5f5;
        max-width:480px;
        margin-bottom:18px;
    }
    .hero-tag{
        font-size:11px;
        padding:4px 9px;
        border-radius:999px;
        background:rgba(15,23,42,.85);
        border:1px solid rgba(148,163,184,.5);
        display:inline-flex;
        align-items:center;
        gap:6px;
        margin-bottom:8px;
    }
    .hero-tag span{
        background:#22c55e;
        width:6px;height:6px;
        border-radius:999px;
        display:inline-block;
    }

    .search-box{
        margin-top:4px;
        background:rgba(15,23,42,.95);
        border-radius:999px;
        padding:4px;
        display:flex;
        align-items:center;
        gap:8px;
        border:1px solid rgba(55,65,81,.9);
        max-width:560px;
    }
    .search-box input{
        flex:1;
        border:none;
        background:transparent;
        color:var(--text);
        padding:8px 12px;
        font-size:14px;
        outline:none;
    }
    .search-box button{
        border:none;
        border-radius:999px;
        padding:8px 16px;
        font-size:13px;
        cursor:pointer;
        background:linear-gradient(135deg,var(--primary),var(--primary-dark));
        color:#e5e7eb;
        display:inline-flex;
        align-items:center;
        gap:6px;
    }

    .hero-meta{
        margin-top:10px;
        font-size:11px;
        color:var(--muted);
    }

    .hero-panel{
        background:rgba(15,23,42,.96);
        border-radius:16px;
        border:1px solid #1f2937;
        padding:16px 16px 14px;
        box-shadow:0 20px 50px rgba(15,23,42,.9);
    }
    .hero-panel h3{
        font-size:14px;
        margin-bottom:4px;
    }
    .hero-chip-row{
        display:flex;
        flex-wrap:wrap;
        gap:6px;
        margin-top:6px;
        font-size:11px;
    }
    .chip{
        padding:4px 9px;
        border-radius:999px;
        border:1px solid rgba(55,65,81,.9);
        background:#020617;
        color:var(--muted);
    }

    /* SECTIONS */
    .section-wrap{
        padding:0 7% 40px;
    }
    .section{
        margin-top:24px;
    }
    .section-title{
        display:flex;
        justify-content:space-between;
        align-items:center;
        margin-bottom:10px;
    }
    .section-title h2{
        font-size:16px;
    }
    .section-title span{
        font-size:12px;
        color:var(--muted);
    }

    /* GRID OF BOOK CARDS */
    .book-grid{
        display:grid;
        grid-template-columns:repeat(auto-fill,minmax(180px,1fr));
        gap:14px;
    }
    .book-card{
        background:rgba(15,23,42,.96);
        border-radius:12px;
        border:1px solid #1f2937;
        padding:10px 10px 9px;
        font-size:12px;
        display:flex;
        flex-direction:column;
        justify-content:space-between;
        min-height:110px;
    }
    .book-title{
        font-weight:600;
        font-size:13px;
        margin-bottom:4px;
    }
    .book-author{
        color:var(--muted);
        font-size:11px;
        margin-bottom:6px;
    }
    .book-status{
        font-size:11px;
        margin-top:auto;
        display:flex;
        justify-content:space-between;
        align-items:center;
    }
    .badge{
        display:inline-block;
        padding:2px 7px;
        border-radius:999px;
        font-size:10px;
        font-weight:500;
    }
    .badge-available{
        background:rgba(34,197,94,.15);
        color:#bbf7d0;
    }
    .badge-borrowed{
        background:rgba(248,113,113,.15);
        color:#fecaca;
    }
    .small-link{
        font-size:11px;
        color:#60a5fa;
    }

    .results-empty{
        font-size:13px;
        color:var(--muted);
        padding:10px 0;
    }

    @media(max-width:900px){
        .hero{
            grid-template-columns:1fr;
        }
        .hero-panel{
            order:-1;
        }
    }
    @media(max-width:600px){
        .topbar{padding:10px 5%;}
        .hero,.section-wrap{padding-left:5%;padding-right:5%;}
        .hero-title{font-size:26px;}
    }
</style>
</head>
<body>

<!-- TOPBAR -->
<div class="topbar">
    <div class="brand">
        <div class="logo">📗</div>
        <div class="brand-text">
            <h1>Open Library Clone</h1>
            <span>Your school / library catalog</span>
        </div>
    </div>
    <div class="nav-links">
        <a href="catalog.php">Discover</a>
        <a href="catalog.php#new">New</a>
        <a href="catalog.php#available">Available</a>
        <a href="login.php" class="btn-small btn-primary">Librarian Login</a>
    </div>
</div>

<!-- HERO -->
<section class="hero">
    <div>
        <div class="hero-tag">
            <span></span>
            Read · Borrow · Discover
        </div>
        <h2 class="hero-title">Find your next book to read.</h2>
        <p class="hero-sub">
            Search across your library collection by title or author.
            Borrow on-site and let the librarian track everything in the admin dashboard.
        </p>

        <form method="GET" action="catalog.php">
            <div class="search-box">
                <input type="text" name="q"
                       placeholder="Search books by title or author (e.g. Harry Potter, Rizal, Math)..."
                       value="<?= htmlspecialchars($qTrim) ?>">
                <button type="submit">🔍 Search</button>
            </div>
        </form>

        <p class="hero-meta">
            <?= $totalBooks ?? 0 ?> books · <?= $totalMembers ?? 0 ?> members · powered by your Library System
        </p>
    </div>

    <div class="hero-panel">
        <h3>Browse quick picks</h3>
        <p style="font-size:12px;color:var(--muted);">Jump into common sections just like Open Library.</p>
        <div class="hero-chip-row">
            <span class="chip">📚 All books</span>
            <span class="chip">⭐ Recently added</span>
            <span class="chip">✅ Available now</span>
            <span class="chip">👤 By author</span>
            <span class="chip">🏫 Textbooks</span>
            <span class="chip">📖 Literature</span>
        </div>
        <p style="margin-top:10px;font-size:11px;color:var(--muted);">
            This is a public view. Staff can log in to manage everything from the dashboard.
        </p>
    </div>
</section>

<div class="section-wrap">

    <!-- SEARCH RESULTS / ALL BOOKS -->
    <div class="section" id="results">
        <div class="section-title">
            <h2><?= $qTrim ? 'Search results' : 'All books' ?></h2>
            <span>
                <?= $qTrim ? 'Showing matches for “'.htmlspecialchars($qTrim).'”' : 'Latest items in your catalog' ?>
            </span>
        </div>

        <?php if ($resultBooks && $resultBooks->num_rows > 0): ?>
        <div class="book-grid">
            <?php while($b = $resultBooks->fetch_assoc()): ?>
                <div class="book-card">
                    <div>
                        <div class="book-title"><?= htmlspecialchars($b['title']); ?></div>
                        <div class="book-author">
                            <?= htmlspecialchars($b['author']); ?>
                        </div>
                    </div>
                    <div class="book-status">
                        <?php if ($b['status'] === 'borrowed'): ?>
                            <span class="badge badge-borrowed">Borrowed</span>
                        <?php else: ?>
                            <span class="badge badge-available">Available</span>
                        <?php endif; ?>
                        <span class="small-link">More info</span>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
        <?php else: ?>
            <p class="results-empty">
                No books found <?php if($qTrim) echo 'for “'.htmlspecialchars($qTrim).'”'; ?>.
                Try another title or author.
            </p>
        <?php endif; ?>
    </div>

    <!-- NEWLY ADDED -->
    <div class="section" id="new">
        <div class="section-title">
            <h2>Recently added</h2>
            <span>Latest books added to your library</span>
        </div>
        <div class="book-grid">
            <?php if ($newBooks && $newBooks->num_rows > 0): ?>
                <?php while($b = $newBooks->fetch_assoc()): ?>
                    <div class="book-card">
                        <div>
                            <div class="book-title"><?= htmlspecialchars($b['title']); ?></div>
                            <div class="book-author"><?= htmlspecialchars($b['author']); ?></div>
                        </div>
                        <div class="book-status">
                            <?php if ($b['status'] === 'borrowed'): ?>
                                <span class="badge badge-borrowed">Borrowed</span>
                            <?php else: ?>
                                <span class="badge badge-available">Available</span>
                            <?php endif; ?>
                            <span class="small-link">View</span>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p class="results-empty">No books yet.</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- AVAILABLE ONLY -->
    <div class="section" id="available">
        <div class="section-title">
            <h2>Available now</h2>
            <span>Books currently not on loan</span>
        </div>
        <div class="book-grid">
            <?php if ($availableBooks && $availableBooks->num_rows > 0): ?>
                <?php while($b = $availableBooks->fetch_assoc()): ?>
                    <div class="book-card">
                        <div>
                            <div class="book-title"><?= htmlspecialchars($b['title']); ?></div>
                            <div class="book-author"><?= htmlspecialchars($b['author']); ?></div>
                        </div>
                        <div class="book-status">
                            <span class="badge badge-available">Available</span>
                            <span class="small-link">Reserve (ask librarian)</span>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p class="results-empty">No available books at the moment.</p>
            <?php endif; ?>
        </div>
    </div>

</div>

</body>
</html>
