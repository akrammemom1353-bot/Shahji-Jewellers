<?php
$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Thank You</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
<style>body{font-family:Inter,Arial;padding:40px;text-align:center} .card{display:inline-block;padding:30px;border-radius:12px;box-shadow:0 8px 30px rgba(0,0,0,0.08)} .btn{display:inline-block;margin-top:20px;padding:10px 18px;background:gold;color:#000;border-radius:8px;text-decoration:none;font-weight:700}</style>
</head>
<body>
<div class="card">
  <h1>Thank you! Your order has been placed.</h1>
  <?php if($order_id): ?>
    <p>Your Order ID: <strong>#ORD<?php echo $order_id; ?></strong></p>
  <?php endif; ?>
  <a href="collection.php" class="btn">Continue Shopping</a>
  
</div>
</body>
</html>