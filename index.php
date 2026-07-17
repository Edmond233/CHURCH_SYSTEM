<?php
require_once 'includes/config.php';
if (session_status() === PHP_SESSION_NONE) session_start();

if (isLoggedIn()) {
    header('Location: ' . BASE_URL . '/pages/dashboard.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    if ($username && $password) {
        $db   = getDB();
        $stmt = $db->prepare("SELECT id, username, password, full_name FROM admins WHERE username = ?");
        $stmt->execute([$username]);
        $admin = $stmt->fetch();
        if ($admin && password_verify($password, $admin['password'])) {
            $_SESSION['admin_id']   = $admin['id'];
            $_SESSION['admin_name'] = $admin['full_name'];
            $_SESSION['admin_user'] = $admin['username'];
            header('Location: ' . BASE_URL . '/pages/dashboard.php');
            exit;
        } else {
            $error = 'Incorrect username or password.';
        }
    } else {
        $error = 'Please enter your username and password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<link rel="shortcut icon" href="assemblies.png" type="image/x-icon">  
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Login – REVIVAL CENTRE ASSEMBLIES OF GOD</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet"/>
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{font-family:'DM Sans',sans-serif;min-height:100vh;display:flex;align-items:center;justify-content:center;background:linear-gradient(135deg,#1A1208 0%,#3D2B0E 60%,rgba(201,153,58,.15) 100%);position:relative;overflow:hidden}
body::before{content:'✝';position:absolute;font-size:340px;color:rgba(201,153,58,.06);top:-60px;right:-60px;pointer-events:none;font-family:serif}
.login-card{background:#FAF6EE;border-radius:20px;padding:48px 40px 40px;width:100%;max-width:390px;box-shadow:0 24px 80px rgba(0,0,0,.4);position:relative;z-index:1}
.login-cross{text-align:center;margin-bottom:8px}
.login-cross img{width:72px;height:72px;object-fit:contain;border-radius:12px;}
.login-title{font-family:'Playfair Display',serif;font-size:1.6rem;text-align:center;color:#3D2B0E;margin-bottom:3px}
.login-sub{text-align:center;font-size:.82rem;color:#8A7560;margin-bottom:28px}
label{font-size:.74rem;font-weight:600;color:#8A7560;text-transform:uppercase;letter-spacing:.08em;display:block;margin-bottom:5px}
input{width:100%;padding:10px 13px;border:1.5px solid #D9CDB8;border-radius:8px;font-size:.93rem;font-family:'DM Sans',sans-serif;color:#1A1208;background:#fff;margin-bottom:16px;transition:border-color .2s}
input:focus{outline:none;border-color:#C9993A}
.btn{width:100%;padding:12px;background:#C9993A;color:#fff;border:none;border-radius:8px;font-size:.95rem;font-weight:600;cursor:pointer;font-family:'DM Sans',sans-serif;transition:background .2s;margin-top:4px}
.btn:hover{background:#3D2B0E}
.error{background:#fdecea;color:#C0392B;border-radius:7px;padding:9px 13px;font-size:.86rem;margin-bottom:14px}
.hint{text-align:center;font-size:.76rem;color:#8A7560;margin-top:14px;background:#F3ECD8;border-radius:6px;padding:8px}
</style>
</head>
<body>
<div class="login-card">
  <div class="login-cross">
    <img src="/CHURCH_SYSTEM/assemblies.png" alt="Church Logo" style="width:70px;height:70px;object-fit:contain;border-radius:10px;"/>
  </div>
  <h1 class="login-title">REVIVAL CENTRE ASSEMBLIES OF GOD</h1>
  <p class="login-sub">Financial Management System</p>
  <?php if ($error): ?>
    <div class="error"><?= sanitize($error) ?></div>
  <?php endif; ?>
  <form method="POST">
    <label for="username">Username</label>
    <input id="username" name="username" type="text" placeholder="admin" autocomplete="off" required/>
    <label for="password">Password</label>
    <input id="password" name="password" type="password" placeholder="••••••••" required/>
    <button class="btn" name="login" value="1">Sign In</button>
  </form>
  <div class="hint">Default login: <strong>admin</strong> / <strong>Admin@123</strong></div>
</div>
</body>
</html>
