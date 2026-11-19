<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Shahji Admin | Products</title>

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
    --danger: #c9776b;
    --radius: 12px;
  }

  * { box-sizing: border-box; margin: 0; padding: 0; }
  body {
    font-family: 'Inter', system-ui, sans-serif;
    background: var(--bg);
    color: var(--text);
    display: flex;
    min-height: 100vh;
    font-size: 14px;
  }

  /* ========== SIDEBAR ========== */
  .sidebar {
    width: 240px;
    background: var(--panel);
    border-right: 1px solid var(--line);
    display: flex;
    flex-direction: column;
    padding: 26px 16px;
    position: sticky;
    top: 0;
    height: 100vh;
  }
  .brand {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 0 10px 26px;
    font-family: 'Playfair Display', serif;
    font-size: 20px;
    font-weight: 700;
    color: var(--gold);
  }
  .brand .logo {
    width: 36px; height: 36px;
    border: 1px solid var(--gold);
    border-radius: 50%;
    display: grid; place-items: center;
    font-size: 14px;
  }
  .nav-label {
    font-size: 11px;
    letter-spacing: 0.12em;
    text-transform: uppercase;
    color: var(--muted);
    padding: 0 12px 10px;
  }
  .nav { display: flex; flex-direction: column; gap: 4px; }
  .nav a {
    display: flex;
    align-items: center;
    gap: 12px;
    text-decoration: none;
    color: var(--muted);
    padding: 11px 14px;
    border-radius: 10px;
    font-weight: 500;
    transition: all .2s;
    position: relative;
  }
  .nav a i { width: 18px; text-align: center; }
  .nav a:hover { color: var(--text); background: var(--panel-2); }
  .nav a.active { color: var(--gold); background: var(--gold-glow); }
  .nav a.active::before {
    content: "";
    position: absolute;
    left: 0; top: 10px; bottom: 10px;
    width: 3px;
    border-radius: 3px;
    background: var(--gold);
  }
  .nav .logout { margin-top: auto; color: var(--danger); }
  .nav .logout:hover { background: rgba(201,119,107,0.1); color: #e89a8f; }

  /* ========== MAIN ========== */
  .main { flex: 1; display: flex; flex-direction: column; min-width: 0; }

  .topbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    padding: 18px 32px;
    background: var(--panel);
    border-bottom: 1px solid var(--line);
    position: sticky;
    top: 0;
    z-index: 10;
  }
  .page-title h1 {
    font-family: 'Playfair Display', serif;
    font-size: 22px;
    font-weight: 700;
  }
  .page-title p { color: var(--muted); font-size: 13px; margin-top: 2px; }
  .topbar-right { display: flex; align-items: center; gap: 18px; }
  .search {
    display: flex; align-items: center; gap: 10px;
    background: var(--panel-2);
    border: 1px solid var(--line);
    padding: 9px 14px;
    border-radius: 10px;
    min-width: 260px;
    color: var(--muted);
  }
  .search input {
    background: none; border: none; outline: none;
    color: var(--text); width: 100%;
    font-family: inherit; font-size: 14px;
  }
  .search:focus-within { border-color: var(--gold); }
  .icon-btn {
    width: 40px; height: 40px;
    display: grid; place-items: center;
    border-radius: 10px;
    background: var(--panel-2);
    border: 1px solid var(--line);
    color: var(--gold);
    cursor: pointer;
  }
  .avatar {
    width: 40px; height: 40px;
    border-radius: 50%;
    background: linear-gradient(135deg, var(--gold-soft), var(--gold));
    color: #1a1206;
    display: grid; place-items: center;
    font-weight: 700;
  }

  .content { padding: 28px 32px 40px; }

  /* ========== ADD PRODUCT FORM ========== */
  .panel {
    background: var(--panel);
    border: 1px solid var(--line);
    border-radius: var(--radius);
    padding: 22px;
    margin-bottom: 22px;
  }
  .panel-head {
    display: flex; justify-content: space-between; align-items: center;
    margin-bottom: 18px;
  }
  .panel-head h3 {
    font-family: 'Playfair Display', serif;
    font-size: 18px;
    font-weight: 700;
  }
  .panel-head span { color: var(--muted); font-size: 12px; }

  #productForm {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    align-items: center;
  }
  #productForm input,
  #productForm select {
    flex: 1 1 200px;
    padding: 11px 14px;
    background: var(--panel-2);
    border: 1px solid var(--line);
    border-radius: 10px;
    color: var(--text);
    font-family: inherit;
    font-size: 14px;
    outline: none;
    transition: border-color .2s;
  }
  #productForm input[type="file"] { color: var(--muted); padding: 9px 12px; }
  #productForm input::placeholder { color: var(--muted); }
  #productForm select option { background: var(--panel-2); color: var(--text); }
  #productForm input:focus,
  #productForm select:focus { border-color: var(--gold); }

  #productForm button {
    padding: 11px 22px;
    border: none;
    border-radius: 10px;
    background: linear-gradient(135deg, var(--gold-soft), var(--gold) 50%, #b98a1e);
    color: #1a1206;
    font-weight: 600;
    font-family: inherit;
    cursor: pointer;
    box-shadow: 0 8px 20px rgba(212,175,55,0.2);
    transition: transform .2s, box-shadow .2s;
  }
  #productForm button:hover { transform: translateY(-2px); box-shadow: 0 12px 26px rgba(212,175,55,0.3); }

  /* ========== FILTERS ========== */
  .filters { display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 18px; }
  .filters button {
    background: var(--panel-2);
    border: 1px solid var(--line);
    color: var(--muted);
    padding: 8px 16px;
    border-radius: 999px;
    cursor: pointer;
    font-family: inherit;
    font-size: 13px;
    font-weight: 500;
    transition: all .2s;
  }
  .filters button:hover { color: var(--text); border-color: rgba(212,175,55,0.4); }
  .filters button.active {
    background: var(--gold-glow);
    color: var(--gold);
    border-color: rgba(212,175,55,0.45);
  }

  /* ========== TABLE ========== */
  .table-wrap {
    background: var(--panel);
    border: 1px solid var(--line);
    border-radius: var(--radius);
    overflow: hidden;
  }
  .table { width: 100%; border-collapse: collapse; }
  .table th, .table td {
    padding: 14px 18px;
    text-align: left;
    border-bottom: 1px solid var(--line);
  }
  .table th {
    background: var(--panel-2);
    color: var(--muted);
    font-size: 12px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.08em;
  }
  .table td { color: var(--text); }
  .table tbody tr { transition: background .2s; }
  .table tbody tr:hover { background: var(--gold-glow); }
  .table tbody tr:last-child td { border-bottom: none; }
  .table img {
    width: 56px; height: 56px;
    border-radius: 10px;
    object-fit: cover;
    border: 1px solid var(--line);
    display: block;
  }
  .table td:nth-child(4) { font-family: 'Playfair Display', serif; color: var(--gold); font-weight: 700; font-size: 15px; }
  .cat-tag {
    display: inline-block;
    padding: 4px 10px;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 600;
    background: var(--panel-2);
    border: 1px solid var(--line);
    color: var(--gold-soft);
  }
  .delete-btn {
    color: var(--danger);
    cursor: pointer;
    width: 34px; height: 34px;
    display: inline-grid; place-items: center;
    border-radius: 8px;
    transition: background .2s, color .2s;
  }
  .delete-btn:hover { background: rgba(201,119,107,0.12); color: #e89a8f; }

  .empty-row td { text-align: center; color: var(--muted); padding: 30px; }

  @media (max-width: 900px) {
    .sidebar { width: 200px; }
    .search { min-width: 180px; }
    .topbar { padding: 16px 20px; }
    .content { padding: 20px; }
  }
  @media (max-width: 680px) {
    body { flex-direction: column; }
    .sidebar { width: 100%; height: auto; position: relative; flex-direction: row; flex-wrap: wrap; padding: 14px; }
    .brand { padding: 0 10px 0 0; }
    .nav { flex-direction: row; flex-wrap: wrap; }
    .nav-label { display: none; }
    .nav .logout { margin-top: 0; }
    .search { display: none; }
    .table th:nth-child(3), .table td:nth-child(3) { display: none; }
  }
</style>
</head>
<body>

<aside class="sidebar">
  <div class="brand">
    <span class="logo"><i class="fa-solid fa-gem"></i></span>
    <span>Shahji</span>
  </div>
  <div class="nav-label">Main Menu</div>
  <nav class="nav">
    <a href="Dash.php"><i class="fa-solid fa-chart-line"></i> Dashboard</a>
    <a href="product.php" class="active"><i class="fa-solid fa-gem"></i> Products</a>
    <a href="feedback.php"><i class="fa-solid fa-comment"></i> Feedback</a>
    <a href="order.php"><i class="fa-solid fa-box"></i> Orders</a>
    <a href="appointments.php"><i class="fa-solid fa-calendar"></i> Appointments</a>
    <a href="login.php" class="logout"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
  </nav>
</aside>

<div class="main">
  <header class="topbar">
    <div class="page-title">
      <h1>Products</h1>
      <p>Add, filter and manage your jewellery collection</p>
    </div>
    <div class="topbar-right">
      <div class="search">
        <i class="fa-solid fa-magnifying-glass"></i>
        <input type="text" placeholder="Search product..." id="searchInput">
      </div>
      <div class="icon-btn"><i class="fa-regular fa-bell"></i></div>
      <div class="avatar">A</div>
    </div>
  </header>

  <div class="content">

    <!-- Add Product -->
    <section class="panel">
      <div class="panel-head">
        <h3>Add New Product</h3>
        <span>Fill all fields to publish</span>
      </div>
      <form id="productForm" enctype="multipart/form-data" method="POST">
        <input type="text" name="name" id="pname" placeholder="Product Name" required>
        <input type="number" name="price" id="price" placeholder="Price ₹" required>
        <select name="category" id="category" required>
          <option value="">Select Category</option>
          <option>Gold</option>
          <option>Diamond</option>
          <option>Silver</option>
        </select>
        <input type="file" name="image" id="image" accept="image/*" required>
        <button type="submit">Add Product</button>
      </form>
    </section>

    <!-- Filters -->
    <div class="filters">
      <button class="active" onclick="filterProducts('All')">All</button>
      <button onclick="filterProducts('Gold')">Gold</button>
      <button onclick="filterProducts('Diamond')">Diamond</button>
      <button onclick="filterProducts('Silver')">Silver</button>
    </div>

    <!-- Table -->
    <div class="table-wrap">
      <table class="table" id="productTable">
        <thead>
          <tr>
            <th>Image</th>
            <th>Name</th>
            <th>Category</th>
            <th>Price</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody></tbody>
      </table>
    </div>
  </div>
</div>

<script>
const form = document.getElementById('productForm');
const tableBody = document.querySelector('#productTable tbody');
let products = [];
let currentFilter = 'All';

// Add product to DB
form.addEventListener('submit', (e) => {
  e.preventDefault();
  const formData = new FormData(form);

  fetch('add_product.php', {
    method: 'POST',
    body: formData
  })
  .then(res => res.text())
  .then(data => {
    if (data.trim() === 'success') {
      alert('✅ Product added successfully!');
      form.reset();
      loadProducts();
    } else {
      alert('❌ Error: ' + data);
    }
  });
});

// Load products from DB
function loadProducts() {
  fetch('get_products.php')
    .then(res => res.json())
    .then(data => {
      products = data;
      displayProducts();
    });
}

// Display products in table
function displayProducts() {
  tableBody.innerHTML = '';
  const filtered = products.filter(p => currentFilter === 'All' || p.category === currentFilter);

  if (filtered.length === 0) {
    tableBody.insertAdjacentHTML('beforeend', `<tr class="empty-row"><td colspan="5">No products found</td></tr>`);
    return;
  }

  filtered.forEach((p) => {
    // p.image is stored as filename in DB (e.g. "163423423_image.jpg")
    // admin page is in Admin/, so use project-level uploads as ../uploads/
    const imgSrc = `../uploads/${p.image}`;
    const row = `
      <tr>
        <td><img src="${imgSrc}" alt="${p.name}"></td>
        <td>${p.name}</td>
        <td><span class="cat-tag">${p.category}</span></td>
        <td>₹${p.price}</td>
        <td><i class="fa-solid fa-trash delete-btn" onclick="deleteProduct(${p.id})"></i></td>
      </tr>`;
    tableBody.insertAdjacentHTML('beforeend', row);
  });
}

// Delete product
function deleteProduct(id) {
  if (!confirm('Delete this product?')) return;
  fetch('delete_product.php?id=' + id)
    .then(res => res.text())
    .then(data => {
      if (data.trim() === 'success') {
        alert('🗑️ Product deleted!');
        loadProducts();
      } else {
        alert('❌ Error deleting product: ' + data);
      }
    });
}

// Filter
function filterProducts(cat) {
  currentFilter = cat;
  document.querySelectorAll('.filters button').forEach(b => b.classList.remove('active'));
  [...document.querySelectorAll('.filters button')].find(b => b.textContent === cat).classList.add('active');
  displayProducts();
}

// Search
document.getElementById('searchInput').addEventListener('keyup', e => {
  const q = e.target.value.toLowerCase();
  document.querySelectorAll('#productTable tbody tr').forEach(row => {
    row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
  });
});

window.onload = loadProducts;
</script>
</body>
</html>