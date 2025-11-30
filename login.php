<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require 'db.php';

// kung naka-login na, redirect base sa role
if (isset($_SESSION['user']) && isset($_SESSION['role'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: index.php");
    } else {
        header("Location: staff_dashboard.php");
    }
    exit;
}

$error = "";
$success = "";

// message galing sa register
if (isset($_GET['registered']) && $_GET['registered'] == 1) {
    $success = "Registration successful. You can now log in.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username      = trim($_POST['username'] ?? '');
    $passwordPlain = $_POST['password'] ?? '';
    $password      = md5($passwordPlain); // same hashing as register mo

    $usernameEsc = $conn->real_escape_string($username);

    $sql   = "SELECT * FROM users WHERE username='$usernameEsc' AND password='$password' LIMIT 1";
    $query = $conn->query($sql);

    if ($query && $query->num_rows == 1) {
        $user = $query->fetch_assoc();

        $roleRaw = isset($user['role']) ? $user['role'] : 'staff';
        $role    = strtolower(trim($roleRaw));
        if ($role !== 'admin' && $role !== 'staff') {
            $role = 'staff';
        }

        $_SESSION['user']     = $user['fullname'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role']     = $role;

        if ($role === 'admin') {
            header("Location: index.php");
        } else {
            header("Location: staff_dashboard.php");
        }
        exit;
    } else {
        $error = "Invalid username or password.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Library Login</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<style>
    :root{
        --primary:#3b82f6;
        --primary-dark:#1d4ed8;
        --text:#e5e7eb;
        --muted:#a3a3a3;
        --danger:#ef4444;
    }
    *{box-sizing:border-box;margin:0;padding:0;}
    body{
        font-family: "Segoe UI", system-ui, -apple-system, BlinkMacSystemFont, sans-serif;
        /* same background look, book.gif */
        background:
            linear-gradient(rgba(0,0,0,0.60), rgba(0,0,0,0.80)),
            url("book.gif") center/cover no-repeat fixed;
        min-height:100vh;
        display:flex;
        align-items:flex-start;
        justify-content:center;
        padding-top:60px; /* para hindi sobrang gitna */
        color:var(--text);
    }
    .card{
        width:100%;
        max-width:420px;
        background:rgba(17,24,39,0.70);
        backdrop-filter:blur(16px);
        -webkit-backdrop-filter:blur(16px);
        border-radius:18px;
        padding:30px 28px;
        border:1px solid rgba(255,255,255,0.08);
        box-shadow:0 25px 55px rgba(0,0,0,0.8);
    }
    .brand{
        display:flex;
        align-items:center;
        gap:12px;
        margin-bottom:18px;
    }
    .logo{
        width:42px;height:42px;
        border-radius:12px;
        background:linear-gradient(135deg,#60a5fa,#818cf8);
        display:flex;
        align-items:center;
        justify-content:center;
        font-size:22px;
    }
    h1{
        font-size:22px;
        font-weight:600;
    }
    p.sub{
        font-size:12px;
        color:var(--muted);
        margin-top:2px;
    }
    label{
        display:block;
        margin:10px 0 3px;
        font-size:12px;
        color:#cbd5e1;
    }
    input[type="text"],
    input[type="password"]{
        width:100%;
        padding:10px 12px;
        border-radius:8px;
        border:1px solid rgba(255,255,255,0.10);
        background:rgba(0,0,0,0.35);
        color:var(--text);
        font-size:14px;
        outline:none;
        transition:.2s;
    }
    input:focus{
        border-color:var(--primary);
        box-shadow:0 0 6px rgba(59,130,246,0.6);
    }

    .password-wrapper{
        position:relative;
    }
    .toggle-password{
        position:absolute;
        right:10px;
        top:50%;
        transform:translateY(-50%);
        border:none;
        background:transparent;
        color:var(--muted);
        cursor:pointer;
        font-size:12px;
    }

    .btn{
        margin-top:18px;
        width:100%;
        padding:10px 0;
        border-radius:999px;
        border:none;
        cursor:pointer;
        background:linear-gradient(135deg,var(--primary),var(--primary-dark));
        color:#e5e7eb;
        font-size:15px;
        font-weight:500;
        transition:.15s;
    }
    .btn:hover{filter:brightness(1.08);}

    .error, .success{
        margin-top:10px;
        font-size:13px;
        border-radius:8px;
        padding:8px 10px;
    }
    .error{
        color:#fecaca;
        background:rgba(239,68,68,.18);
        border:1px solid rgba(239,68,68,.4);
    }
    .success{
        color:#bbf7d0;
        background:rgba(22,163,74,.18);
        border:1px solid rgba(22,163,74,.4);
    }
    .hint{
        margin-top:14px;
        font-size:12px;
        color:var(--muted);
        text-align:center;
    }
    .hint a{
        color:#60a5fa;
        text-decoration:none;
    }
</style>
</head>
<body>

<div class="card">
    <div class="brand">
        <div class="logo">📚</div>
        <div>
            <h1>Library Login</h1>
            <p class="sub">Sign in to manage books, members, and loans.</p>
        </div>
    </div>

    <form method="POST">
        <label>Username</label>
        <input type="text" name="username" required>

        <label>Password</label>
        <div class="password-wrapper">
            <input type="password" name="password" id="passwordInput" required>
            <button type="button" class="toggle-password" id="togglePassword">Show</button>
        </div>

        <button class="btn" type="submit">Sign in</button>
    </form>

    <?php if ($error): ?>
        <div class="error"><?php echo $error; ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="success"><?php echo $success; ?></div>
    <?php endif; ?>

    <p class="hint">
        Don’t have an account yet?
        <a href="register.php">Create one</a>.
    </p>
</div>

<script>
document.getElementById('togglePassword').addEventListener('click', function () {
    const input = document.getElementById('passwordInput');
    if (input.type === 'password') {
        input.type = 'text';
        this.textContent = 'Hide';
    } else {
        input.type = 'password';
        this.textContent = 'Show';
    }
});
</script>

</body>
</html>
