<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>JewelMaster Admin - Logout</title>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>

<style>
body{margin:0;font-family:Inter,sans-serif;background:#fff8f3;color:#5c4b2f;display:flex;align-items:center;justify-content:center;height:100vh;}
.container{background:#fff;padding:36px 28px;border-radius:16px;box-shadow:0 12px 36px rgba(0,0,0,0.1);text-align:center;}
h2{margin-bottom:16px;color:#d4af37;}
p{margin-bottom:28px;font-size:15px;}
button{padding:10px 20px;margin:0 8px;border:none;border-radius:8px;font-weight:600;cursor:pointer;}
.logout{background:linear-gradient(90deg,#d4af37,#f1d88d);color:#fff;}
.cancel{background:#eee;color:#5c4b2f;}
button:hover{opacity:0.9;}
</style>
</head>
<body>
  <div class="container">
    <h2>Log Out</h2>
    <p>Are you sure you want to log out of the admin panel?</p>
    <div>
      <button class="logout" onclick="logout()">Log Out Now</button>
      <button class="cancel" onclick="cancel()">Cancel</button>
    </div>
  </div>

<script>
function logout(){
  // redirect to login page
  window.location.href = 'Login_singup.php';
}

</script>
</body>
</html>
