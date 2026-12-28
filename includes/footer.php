</main>
<footer class="site-footer">
  <div class="foot-panel3"><i class="fa-solid fa-gem"></i> Shahji Jewellers</div>
  <div class="footpanel2">
    <ul>
      <p>Shop with us</p>
      <a href="collection.php">All Jewellery</a>
      <a href="collection.php?category=gold">Gold Collection</a>
      <a href="collection.php?category=diamond">Diamond Collection</a>
      <a href="collection.php?category=bridal">Bridal Sets</a>
    </ul>
    <ul>
      <p>Customer Care</p>
      <a href="orders.php">Track Orders</a>
      <a href="wishlist.php">My Wishlist</a>
      <a href="Appoinment.php">Book Appointment</a>
      <a href="contact.php">Contact &amp; Enquiries</a>
    </ul>
    <ul>
      <p>Company</p>
      <a href="About.php">About us</a>
      <a href="contact.php"><i class="fa-solid fa-phone"></i> +91 9328266548</a>
      <a href="mailto:info@shahji.com"><i class="fa-solid fa-envelope"></i> info@shahji.com</a>
      <a href="contact.php"><i class="fa-solid fa-location-dot"></i> Ahmedabad, Gujarat, India</a>
    </ul>
  </div>
  <div class="foot-copy">&copy; <?php echo date('Y'); ?> Shahji Jewellers. All rights reserved.</div>
</footer>

<div class="toast" id="toast" role="status" aria-live="polite">
  <i class="fa-solid fa-circle-check"></i> <span id="toastText"></span>
</div>

<script>
window.SHAHJI_CSRF = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

function showToast(message, isError) {
  const toast = document.getElementById('toast');
  const text = document.getElementById('toastText');
  if (!toast || !text) return;
  const icon = toast.querySelector('i');
  if (icon) {
    icon.className = isError ? 'fa-solid fa-circle-exclamation' : 'fa-solid fa-circle-check';
    icon.style.color = isError ? '#ff8b7a' : '#e8c05a';
  }
  text.textContent = message;
  toast.classList.add('show');
  clearTimeout(window.__toastTimer);
  window.__toastTimer = setTimeout(() => toast.classList.remove('show'), 2800);
}

// Mobile menu toggle
(function(){
  const menuBtn = document.getElementById('menuBtn');
  const navLinks = document.getElementById('navLinks');
  if (!menuBtn || !navLinks) return;
  menuBtn.addEventListener('click', () => {
    const open = navLinks.classList.toggle('open');
    menuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    menuBtn.querySelector('i').className = open ? 'fa-solid fa-xmark' : 'fa-solid fa-bars';
  });

  const dd = document.getElementById('accountDropdown');
  if (dd) {
    dd.querySelector('.nav-dropdown-trigger').addEventListener('click', (e) => {
      e.stopPropagation();
      dd.classList.toggle('open');
    });
    document.addEventListener('click', () => dd.classList.remove('open'));
  }
})();

// Helper: AJAX Add to Cart
function addToCartAjax(productId, qty, variant, redirectToCart) {
  const fd = new FormData();
  fd.append('_csrf_token', window.SHAHJI_CSRF);
  fd.append('product_id', productId);
  fd.append('qty', qty || 1);
  if (variant) fd.append('variant', variant);
  fd.append('format', 'json');

  return fetch('add_to_cart.php', {
    method: 'POST',
    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
    body: fd
  })
  .then(r => r.json())
  .then(data => {
    if (data.ok) {
      const badge = document.getElementById('cartCount');
      if (badge) badge.textContent = data.cart_count;
      showToast(data.message || 'Added to cart');
      if (redirectToCart) window.location.href = 'c.php';
    } else {
      showToast(data.error || 'Could not add item', true);
    }
    return data;
  })
  .catch(() => {
    showToast('Network error. Please try again.', true);
  });
}

// Helper: AJAX Wishlist toggle
function toggleWishlist(productId, btn) {
  const fd = new FormData();
  fd.append('_csrf_token', window.SHAHJI_CSRF);
  fd.append('product_id', productId);

  fetch('wishlist_toggle.php', {
    method: 'POST',
    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
    body: fd
  })
  .then(r => r.json())
  .then(data => {
    if (data.redirect) {
      showToast('Please log in to save items to your wishlist.', true);
      setTimeout(() => { window.location.href = data.redirect; }, 700);
      return;
    }
    if (!data.ok) {
      showToast(data.error || 'Action failed', true);
      return;
    }
    if (btn) {
      btn.classList.toggle('active', !!data.wishlisted);
      const icon = btn.querySelector('i');
      if (icon) icon.className = data.wishlisted ? 'fa-solid fa-heart' : 'fa-regular fa-heart';
    }
    const wb = document.getElementById('wishCount');
    if (wb) {
      wb.textContent = data.count;
      wb.style.display = data.count > 0 ? 'inline-flex' : 'none';
    }
    showToast(data.wishlisted ? 'Saved to wishlist' : 'Removed from wishlist');
  })
  .catch(() => showToast('Network error. Please try again.', true));
}
</script>
<?php if (!empty($extraScripts)) echo $extraScripts; ?>
</body>
</html>
