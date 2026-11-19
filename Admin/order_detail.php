<?php
include('db_connect.php');
if (!isset($_GET['id'])) die('Order ID required');
$id = (int)$_GET['id'];
$order = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM orders WHERE id={$id}"));
$items = mysqli_query($conn, "SELECT * FROM order_items WHERE order_id={$id}");
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Order #<?php echo $id; ?></title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
<style>body{font-family:Inter,Arial;padding:20px;background:#f6f6f6}table{width:100%;border-collapse:collapse}th,td{padding:10px;border-bottom:1px solid #ddd}</style>
</head>
<body>
<h2>Order #ORD<?php echo $id; ?></h2>
<p><strong>Customer:</strong> <?php echo htmlspecialchars($order['customer_name']); ?></p>
<p><strong>Email:</strong> <?php echo htmlspecialchars($order['customer_email']); ?></p>
<p><strong>Phone:</strong> <?php echo htmlspecialchars($order['customer_phone']); ?></p>
<p><strong>Address:</strong> <?php echo nl2br(htmlspecialchars($order['customer_address'])); ?></p>
<p><strong>Payment:</strong> <?php echo htmlspecialchars($order['payment_method']); ?></p>
<p><strong>Status:</strong> <?php echo htmlspecialchars($order['status']); ?></p>
<p><strong>Total:</strong> ₹<?php echo htmlspecialchars($order['price']); ?></p>
<h3>Items</h3>
<table>
<thead><tr><th>Product ID</th><th>Name</th><th>Price</th><th>Qty</th></tr></thead>
<tbody>
<?php while($it = mysqli_fetch_assoc($items)){
    echo '<tr>';
    echo '<td>'.htmlspecialchars($it['product_id']).'</td>';
    echo '<td>'.htmlspecialchars($it['product_name']).'</td>';
    echo '<td>₹'.number_format($it['product_price'],2).'</td>';
    echo '<td>'.(int)$it['quantity'].'</td>';
    echo '</tr>';
} ?>
</tbody>
</table>
</body>
</html>