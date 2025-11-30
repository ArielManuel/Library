<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require 'db.php';

// If logged in already, redirect
if (isset($_SESSION['user'])) {
    header("Location: index.php");
    exit;
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname = trim($_POST['fullname'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm'] ?? '';

    if ($fullname === '' || $username === '' || $password === '' || $confirm === '') {
        $error = "All fields are required.";
    } elseif ($password !== $confirm) {
        $error = "Passwords do not match.";
    } else {
        $usernameEsc = $conn->real_escape_string($username);

        // check if username exists
        $check = $conn->query("SELECT id FROM users WHERE username='$usernameEsc' LIMIT 1");
        if ($check && $check->num_rows > 0) {
            $error = "Username is already taken.";
        } else {
            $fullnameEsc = $conn->real_escape_string($fullname);
            $passHash = md5($password);

            $sql = "INSERT INTO users (username, password, fullname, role)
                    VALUES ('$usernameEsc', '$passHash', '$fullnameEsc', 'staff')";
            if ($conn->query($sql)) {
                header("Location: login.php?registered=1");
                exit;
            } else {
                $error = "Registration failed. Please try again.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Register - Library System</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<style>
    :root{
        --primary:#3b82f6;
        --primary-dark:#1d4ed8;
        --text:#e5e7eb;
        --muted:#a3a3a3;
        --danger:#ef4444;
    }

    * {
        margin:0;
        padding:0;
        box-sizing:border-box;
    }

    body {
        font-family: "Segoe UI", sans-serif;
        background:
            linear-gradient(rgba(0,0,0,0.60), rgba(0,0,0,0.80)),
            url("book.gif") center/cover no-repeat fixed;
        min-height:100vh;
        display:flex;
        align-items:flex-start;
        justify-content:center;
        padding-top:60px;
        color:var(--text);
    }

    .card {
        width:100%;
        max-width:420px;
        background: rgba(17, 24, 39, 0.70);
        backdrop-filter: blur(16px);
        -webkit-backdrop-filter: blur(16px);
        padding:30px 28px;
        border-radius:18px;
        border:1px solid rgba(255,255,255,0.08);
        box-shadow:0 25px 50px rgba(0,0,0,0.8);
    }

    .brand {
        display:flex;
        align-items:center;
        gap:12px;
        margin-bottom:18px;
    }

    .logo {
        width:42px;
        height:42px;
        border-radius:12px;
        background:linear-gradient(135deg,#60a5fa,#818cf8);
        display:flex;
        align-items:center;
        justify-content:center;
        font-size:22px;
    }

    h1 {
        font-size:22px;
        font-weight:600;
    }

    .sub {
        font-size:12px;
        color:var(--muted);
        margin-top:1px;
    }

    label {
        display:block;
        font-size:12px;
        margin-top:10px;
        margin-bottom:3px;
        color:#cbd5e1;
    }

    input {
        width:100%;
        padding:10px 12px;
        border-radius:8px;
        border:1px solid rgba(255,255,255,0.10);
        background:rgba(0,0,0,0.35);
        color:var(--text);
        font-size:14px;
        outline:none;
        transition:0.2s;
    }

    input:focus {
        border-color:var(--primary);
        box-shadow:0 0 6px rgba(59, 130, 246, 0.6);
    }

    .btn {
        width:100%;
        margin-top:18px;
        padding:10px 0;
        border-radius:999px;
        background:linear-gradient(135deg, var(--primary), var(--primary-dark));
        color:white;
        border:none;
        font-size:15px;
        font-weight:500;
        cursor:pointer;
        transition:0.15s;
    }

    .btn:hover {
        filter:brightness(1.08);
    }

    .error {
        margin-top:10px;
        padding:10px 12px;
        font-size:13px;
        background:rgba(239,68,68,0.18);
        border:1px solid rgba(239,68,68,0.4);
        border-radius:8px;
        color:#fecaca;
    }

    .hint {
        margin-top:14px;
        font-size:12px;
        text-align:center;
        color:var(--muted);
    }

    .hint a {
        color:#60a5fa;
        text-decoration:none;
    }
</style>
</head>
<body>

<div class="card">
    <div class="brand">
        <div class="logo">🧑</div>
        <div>
            <h1>Create Account</h1>
            <p class="sub">Register as a library staff user.</p>
        </div>
    </div>

    <form method="POST">
        <label>Full Name</label>
        <input type="text" name="fullname" required>

        <label>Username</label>
        <input type="text" name="username" required>

        <label>Password</label>
        <input type="password" name="password" required>

        <label>Confirm Password</label>
        <input type="password" name="confirm" required>

        <button class="btn" type="submit">Register</button>
    </form>

    <?php if($error): ?>
        <div class="error"><?php echo $error; ?></div>
    <?php endif; ?>

    <p class="hint">
        Already have an account?
        <a href="login.php">Back to login</a>
    </p>
</div>

</body>
</html>
