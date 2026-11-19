<?php
session_start();
include('db_connect.php');

$error = '';

// Ensure admins table exists
$createAdmins = "CREATE TABLE IF NOT EXISTS admins (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(100) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
$conn->query($createAdmins);

// Insert default admin if none exists
$res = $conn->query("SELECT COUNT(*) AS cnt FROM admins");
if ($res) {
    $r = $res->fetch_assoc();
    if ((int)$r['cnt'] === 0) {
        $defaultUser = 'admin';
        $defaultPass = 'admin@123';
        $hash = password_hash($defaultPass, PASSWORD_DEFAULT);

        $stmt = $conn->prepare("INSERT INTO admins (username, password_hash) VALUES (?, ?)");
        if ($stmt) {
            $stmt->bind_param('ss', $defaultUser, $hash);
            $stmt->execute();
            $stmt->close();
        }
    }
}

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = isset($_POST['username']) ? trim($_POST['username']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';

    if ($username === '' || $password === '') {
        $error = 'Please enter username and password.';
    } else {
        $stmt = $conn->prepare("SELECT id, username, password_hash FROM admins WHERE username = ? LIMIT 1");
        if ($stmt) {
            $stmt->bind_param('s', $username);
            $stmt->execute();
            $res = $stmt->get_result();

            if ($row = $res->fetch_assoc()) {
                if (password_verify($password, $row['password_hash'])) {
                    $_SESSION['admin_logged_in'] = true;
                    $_SESSION['admin_username'] = $row['username'];
                    header('Location: Dash.php');
                    exit;
                } else {
                    $error = 'Invalid credentials.';
                }
            } else {
                $error = 'Invalid credentials.';
            }

            $stmt->close();
        } else {
            $error = 'Database error.';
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
    :root {
      --gold: #d4af37;
      --gold-soft: #f1d88d;
      --gold-glow: rgba(212,175,55,0.15);
      --bg: #0f0d0a;
      --panel: #171410;
      --panel-2: #1d1914;
      --line: rgba(212,175,55,0.14);
      --text: #f3ecdc;
      --muted: #8f8570;
      --danger: #e89a8f;
      --radius: 14px;
    }

    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: 'Inter', system-ui, sans-serif;
      background:
        radial-gradient(700px 500px at 15% 10%, rgba(212,175,55,0.14), transparent 60%),
        radial-gradient(600px 460px at 90% 100%, rgba(185,138,30,0.12), transparent 60%),
        var(--bg);
      color: var(--text);
      min-height: 100vh;
      display: grid;
      place-items: center;
      padding: 20px;
      font-size: 14px;
    }

    .box {
      width: 100%;
      max-width: 380px;
      background: var(--panel);
      border: 1px solid var(--line);
      border-radius: var(--radius);
      padding: 36px 32px;
      box-shadow: 0 20px 50px rgba(0,0,0,0.45);
      animation: fadeIn .5s ease;
    }
    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(10px); }
      to   { opacity: 1; transform: translateY(0); }
    }

    .brand {
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 12px;
      margin-bottom: 26px;
    }
    .brand .logo {
      width: 52px; height: 52px;
      border: 1px solid var(--gold);
      border-radius: 50%;
      display: grid; place-items: center;
      color: var(--gold);
      font-size: 20px;
      box-shadow: 0 0 22px rgba(212,175,55,0.2);
    }
    .brand h1 {
      font-family: 'Playfair Display', serif;
      font-size: 24px;
      font-weight: 700;
      color: var(--gold);
    }
    .brand p {
      color: var(--muted);
      font-size: 13px;
      letter-spacing: 0.06em;
      text-transform: uppercase;
    }

    .field { position: relative; margin-top: 14px; }
    .field i {
      position: absolute;
      left: 14px; top: 50%;
      transform: translateY(-50%);
      color: var(--muted);
      font-size: 14px;
      pointer-events: none;
    }
    .field input {
      width: 100%;
      padding: 13px 14px 13px 40px;
      background: var(--panel-2);
      border: 1px solid var(--line);
      border-radius: 10px;
      color: var(--text);
      font-family: inherit;
      font-size: 15px;
      outline: none;
      transition: border-color .2s, box-shadow .2s;
    }
    .field input::placeholder { color: var(--muted); }
    .field input:focus {
      border-color: var(--gold);
      box-shadow: 0 0 0 3px rgba(212,175,55,0.15);
    }

    button {
      width: 100%;
      margin-top: 22px;
      padding: 13px;
      border: none;
      border-radius: 10px;
      background: linear-gradient(135deg, var(--gold-soft), var(--gold) 50%, #b98a1e);
      color: #1a1206;
      font-family: inherit;
      font-weight: 700;
      font-size: 15px;
      letter-spacing: 0.02em;
      cursor: pointer;
      box-shadow: 0 10px 24px rgba(212,175,55,0.22);
      transition: transform .2s, box-shadow .2s;
    }
    button:hover { transform: translateY(-2px); box-shadow: 0 14px 30px rgba(212,175,55,0.32); }

    .error {
      display: flex;
      align-items: center;
      gap: 8px;
      margin-bottom: 14px;
      padding: 10px 12px;
      border-radius: 10px;
      background: rgba(201,119,107,0.1);
      border: 1px solid rgba(201,119,107,0.35);
      color: var(--danger);
      font-size: 13px;
    }

    .foot {
      margin-top: 22px;
      text-align: center;
      color: var(--muted);
      font-size: 12px;
    }

    @media (max-width: 420px) {
      .box { padding: 28px 22px; }
    }
  </style>
</head>
<body>

  <div class="box">
    <div class="brand">
      <div class="logo"><i class="fa-solid fa-gem"></i></div>
      <h1>Shahji Admin</h1>
      <p>Secure sign in</p>
    </div>

    <?php if ($error): ?>
      <div class="error"><i class="fa-solid fa-circle-exclamation"></i><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <form method="post" action="">
      <div class="field">
        <i class="fa-solid fa-user"></i>
        <input name="username" placeholder="Username" value="<?php echo isset($username)?htmlspecialchars($username):''; ?>">
      </div>
      <div class="field">
        <i class="fa-solid fa-lock"></i>
        <input name="password" type="password" placeholder="Password">
      </div>
      <button type="submit">Sign in</button>
    </form>

    <div class="foot">Authorised personnel only</div>
  </div>

</body>
</html>