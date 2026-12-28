<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';

if (current_admin()) {
    redirect('Dash.php');
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Security token expired. Please refresh and try again.';
    } else {
        $username = trim((string)($_POST['username'] ?? ''));
        $password = (string)($_POST['password'] ?? '');

        if ($username === '' || $password === '') {
            $error = 'Please enter both username and password.';
        } else {
            $conn = get_db();
            $stmt = $conn->prepare('SELECT id, username, full_name, email, role, password_hash, is_active FROM admins WHERE username = ? LIMIT 1');
            $stmt->bind_param('s', $username);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($row && (int)$row['is_active'] === 1 && password_verify($password, (string)$row['password_hash'])) {
                login_admin($row);
                redirect('Dash.php');
            } else {
                $error = 'Invalid credentials.';
            }
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Shahji Admin | Sign In</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
  <style>
    :root { --gold:#d4af37; --gold-soft:#f1d88d; --bg:#0f0d0a; --panel:#171410; --panel-2:#1d1914; --line:rgba(212,175,55,0.14); --text:#f3ecdc; --muted:#8f8570; --danger:#e89a8f; --radius:14px; }
    * { box-sizing:border-box; margin:0; padding:0; }
    body {
      font-family:'Inter', system-ui, sans-serif;
      background:radial-gradient(700px 500px at 15% 10%, rgba(212,175,55,0.14), transparent 60%), radial-gradient(600px 460px at 90% 100%, rgba(185,138,30,0.12), transparent 60%), var(--bg);
      color:var(--text); min-height:100vh; display:grid; place-items:center; padding:20px; font-size:14px;
    }
    .box { width:100%; max-width:390px; background:var(--panel); border:1px solid var(--line); border-radius:var(--radius); padding:36px 32px; box-shadow:0 20px 50px rgba(0,0,0,0.45); }
    .brand { display:flex; flex-direction:column; align-items:center; gap:10px; margin-bottom:24px; }
    .brand .logo { width:52px; height:52px; border:1px solid var(--gold); border-radius:50%; display:grid; place-items:center; color:var(--gold); font-size:20px; box-shadow:0 0 22px rgba(212,175,55,0.2); }
    .brand h1 { font-family:'Playfair Display', serif; font-size:24px; color:var(--gold); }
    .brand p { color:var(--muted); font-size:12px; letter-spacing:0.08em; text-transform:uppercase; }
    .field { position:relative; margin-top:14px; }
    .field i { position:absolute; left:14px; top:50%; transform:translateY(-50%); color:var(--muted); }
    .field input { width:100%; padding:13px 14px 13px 40px; background:var(--panel-2); border:1px solid var(--line); border-radius:10px; color:var(--text); font:inherit; font-size:15px; outline:none; }
    .field input:focus { border-color:var(--gold); box-shadow:0 0 0 3px rgba(212,175,55,0.15); }
    button { width:100%; margin-top:22px; padding:13px; border:none; border-radius:10px; background:linear-gradient(135deg, var(--gold-soft), var(--gold) 50%, #b98a1e); color:#1a1206; font:inherit; font-weight:700; font-size:15px; cursor:pointer; }
    button:hover { filter:brightness(1.06); }
    .error { display:flex; align-items:center; gap:8px; margin-bottom:14px; padding:10px 12px; border-radius:10px; background:rgba(201,119,107,0.1); border:1px solid rgba(201,119,107,0.35); color:var(--danger); font-size:13px; }
    .foot { margin-top:20px; text-align:center; color:var(--muted); font-size:12px; }
    .foot a { color:var(--gold); text-decoration:none; }
  </style>
</head>
<body>
  <div class="box">
    <div class="brand">
      <div class="logo"><i class="fa-solid fa-gem"></i></div>
      <h1>Shahji Admin</h1>
      <p>Authorized Sign In</p>
    </div>

    <?php if ($error !== ''): ?>
      <div class="error"><i class="fa-solid fa-circle-exclamation"></i><span><?php echo e($error); ?></span></div>
    <?php endif; ?>

    <form method="post" action="login.php" autocomplete="off">
      <?php echo csrf_field(); ?>
      <div class="field">
        <i class="fa-solid fa-user"></i>
        <input name="username" placeholder="Admin username" value="<?php echo e($username); ?>" required>
      </div>
      <div class="field">
        <i class="fa-solid fa-lock"></i>
        <input name="password" type="password" placeholder="Password" required>
      </div>
      <button type="submit">Sign In</button>
    </form>

    <div class="foot">
      Authorised personnel only &middot; <a href="../User/index.php">Back to store</a>
    </div>
  </div>
</body>
</html>
