<?php
/**
 * Shared customer header.
 * Expected optional variables:
 *   $pageTitle (string)
 *   $activeNav (string: home|collection|about|contact|appointment|wishlist|account|cart)
 *   $extraHead (string)
 */
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/cart_service.php';

$__user = current_user();
$__cartCount = cart_total_count();
$__wishCount = $__user ? wishlist_count() : 0;
$__title = $pageTitle ?? 'Shahji Jewellers';
$__active = $activeNav ?? '';
$__csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?php echo e($__csrf); ?>">
  <title><?php echo e($__title); ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Jost:wght@400;500;600&family=Playfair+Display:ital,wght@0,600;0,700;1,500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.0/css/all.min.css">
  <link rel="stylesheet" href="assets/style.css">
  <?php if (!empty($extraHead)) echo $extraHead; ?>
</head>
<body>
<header class="site-header">
  <div class="navbar">
    <a href="index.php" class="nav-logo"><i class="fa-solid fa-gem"></i><span>Shahji</span></a>

    <button class="menu-btn" id="menuBtn" type="button" aria-label="Open menu" aria-expanded="false">
      <i class="fa-solid fa-bars"></i>
    </button>

    <nav class="option" id="navLinks">
      <a href="index.php" class="<?php echo $__active === 'home' ? 'active' : ''; ?>">Home</a>
      <a href="collection.php" class="<?php echo $__active === 'collection' ? 'active' : ''; ?>">Collection</a>
      <a href="About.php" class="<?php echo $__active === 'about' ? 'active' : ''; ?>">About</a>
      <a href="contact.php" class="<?php echo $__active === 'contact' ? 'active' : ''; ?>">Contact</a>
      <a href="Appoinment.php" class="<?php echo $__active === 'appointment' ? 'active' : ''; ?>">Appointment</a>

      <a href="wishlist.php" class="icon-pill <?php echo $__active === 'wishlist' ? 'active' : ''; ?>" title="Wishlist">
        <i class="fa-regular fa-heart"></i>
        <?php if ($__wishCount > 0): ?><span class="pill-badge" id="wishCount"><?php echo $__wishCount; ?></span><?php else: ?><span class="pill-badge" id="wishCount" style="display:none;">0</span><?php endif; ?>
      </a>

      <?php if ($__user): ?>
        <div class="nav-dropdown" id="accountDropdown">
          <button type="button" class="nav-dropdown-trigger <?php echo $__active === 'account' ? 'active' : ''; ?>" aria-haspopup="true">
            <i class="fa-regular fa-user"></i>
            <span><?php echo e(mb_strimwidth($__user['full_name'] ?: $__user['username'], 0, 14, '…')); ?></span>
            <i class="fa-solid fa-chevron-down" style="font-size:0.7rem;"></i>
          </button>
          <div class="nav-dropdown-menu">
            <a href="profile.php"><i class="fa-regular fa-id-card"></i> My Profile</a>
            <a href="orders.php"><i class="fa-solid fa-box"></i> My Orders</a>
            <a href="addresses.php"><i class="fa-solid fa-location-dot"></i> Address Book</a>
            <a href="wishlist.php"><i class="fa-regular fa-heart"></i> Wishlist</a>
            <div class="divider"></div>
            <form method="POST" action="logout.php" style="margin:0;">
              <?php echo csrf_field(); ?>
              <button type="submit"><i class="fa-solid fa-right-from-bracket"></i> Logout</button>
            </form>
          </div>
        </div>
      <?php else: ?>
        <a href="Login_singup.php" class="logout">Login / Sign up</a>
      <?php endif; ?>

      <a id="navCart" href="c.php">
        <i class="fa-solid fa-cart-shopping"></i> Cart
        <span id="cartCount"><?php echo $__cartCount; ?></span>
      </a>
    </nav>
  </div>
</header>
<main>
