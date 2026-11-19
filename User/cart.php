<?php
include("db_connect.php");

// Fetch products from cart
$sql = "SELECT cart.id AS cart_id, products.name, products.price, products.image, cart.quantity
        FROM cart 
        JOIN products ON cart.product_id = products.id";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Your Cart</title>
<style>
body {font-family: Arial, sans-serif; background: #f8f8f8; padding: 20px;}
.cart-container {max-width: 800px; margin: auto; background: white; padding: 20px; border-radius: 10px;}
.cart-item {display: flex; align-items: center; margin-bottom: 15px; border-bottom: 1px solid #ddd; padding-bottom: 10px;}
.cart-item img {width: 100px; height: 100px; object-fit: cover; border-radius: 10px; margin-right: 20px;}
.cart-item h3 {margin: 0;}
.cart-item span {color: #888;}
.total {text-align: right; font-size: 1.2em; font-weight: bold; margin-top: 20px;}
</style>
</head>
<body>

<div class="cart-container">
  <h2>🛒 Your Shopping Cart</h2>

  <?php
  $total = 0;
  if ($result && $result->num_rows > 0):
      while ($row = $result->fetch_assoc()):
          $subtotal = $row['price'] * $row['quantity'];
          $total += $subtotal;
  ?>
      <div class="cart-item">
        <img src="<?php echo $row['image']; ?>" alt="">
        <div>
          <h3><?php echo $row['name']; ?></h3>
          <p>₹<?php echo $row['price']; ?> x <?php echo $row['quantity']; ?></p>
          <p><b>Subtotal:</b> ₹<?php echo $subtotal; ?></p>
        </div>
      </div>
  <?php endwhile; ?>
      <div class="total">Total: ₹<?php echo $total; ?></div>
      <br><a href="collection.php">← Continue Shopping</a>
  <?php else: ?>
      <p>Your cart is empty.</p>
      <a href="collection.php">🛍 Go to Collection</a>
  <?php endif; ?>
</div>

</body>
</html>
