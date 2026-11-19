<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />
<title>Admin Dashboard</title>

<!-- Chart.js CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

<style>
  :root{
    --bg: #f5f6fa;
    --card:#fff;
    --muted:#6b7280;
    --accent:#111827;
    --accent-2:#0f172a;
    --success:#16a34a;
    --danger:#dc2626;
    --glass: rgba(255,255,255,0.6);
  }

  /* PREMIUM THEME COLORS (override when body.premium) */
  body.premium {
    --bg: linear-gradient(135deg,#0d0d0d,#111827);
    --card: rgba(18,18,18,0.9);
    --muted: #d6c89a;
    --accent: #e5c267;
    --accent-2: #d4af37;
    --glass: rgba(255,255,255,0.03);
  }

  * { box-sizing: border-box; }
  body {
    margin: 0;
    font-family: Inter, Roboto, Arial, sans-serif;
    background: var(--bg);
    color: #0b1220;
    transition: background .3s, color .3s;
  }
  body.premium { color: var(--muted); }

  /* Layout */
  .app {
    display: grid;
    grid-template-columns: 260px 1fr;
    min-height: 100vh;
    gap: 24px;
  }
  @media (max-width: 900px){
    .app { grid-template-columns: 1fr; }
  }

  /* Sidebar */
  .sidebar {
    background: var(--card);
    border-radius: 14px;
    padding: 18px;
    margin: 20px;
    box-shadow: 0 6px 20px rgba(12,15,22,0.06);
    transition: background .3s, color .3s;
    position: relative;
  }
  body.premium .sidebar { box-shadow: 0 6px 30px rgba(212,175,55,0.07); }
  .brand {
    display:flex;align-items:center;gap:12px;margin-bottom:18px;
  }
  .brand .logo {
    width:44px;height:44px;border-radius:8px;background:linear-gradient(45deg,var(--accent-2),#f7e0a6);
    display:flex;align-items:center;justify-content:center;font-weight:700;color:#121212;
    box-shadow:0 4px 12px rgba(0,0,0,0.08)
  }
  .brand h2 { font-size:18px;margin:0;letter-spacing:0.4px; }

  nav { margin-top:10px; display:flex; flex-direction:column; gap:6px; }
  .nav-link {
    padding:10px 12px;border-radius:8px;display:flex;justify-content:space-between;align-items:center;cursor:pointer;
    color:var(--accent); font-weight:600; text-decoration:none;
  }
  .nav-link:hover { background: rgba(0,0,0,0.04); }
  body.premium .nav-link { color: var(--muted); }
  .nav-link.active { background: rgba(0,0,0,0.06); }

  /* Header & topbar */
  .topbar {
    display:flex; justify-content:space-between; align-items:center;
    margin: 20px;
    gap: 12px;
  }
  .topbar .left { display:flex; align-items:center; gap:14px; }
  .hamburger { display:none; cursor:pointer; padding:8px; border-radius:8px; background:var(--card); box-shadow: 0 3px 10px rgba(2,6,23,0.05); }
  @media (max-width:900px){ .hamburger { display:block; } .sidebar { display:none; } .sidebar.open { display:block; position:fixed; z-index:60; left:20px; top:20px; bottom:20px; width:300px; } }

  .title { font-size:20px; font-weight:700; color:var(--accent); }
  body.premium .title { color:var(--accent-2); }

  .actions { display:flex; align-items:center; gap:10px; }
  .theme-toggle, .profile-btn { padding:8px 12px; border-radius:8px; cursor:pointer; border:none; background:var(--card); font-weight:600; }
  body.premium .theme-toggle, body.premium .profile-btn { background:rgba(255,255,255,0.03); color:var(--muted); border:1px solid rgba(212,175,55,0.08); }

  /* Main content */
  .content {
    margin: 20px;
    padding-bottom: 40px;
  }
  .grid {
    display:grid;
    grid-template-columns: repeat(3,1fr);
    gap:16px;
    margin-bottom:18px;
  }
  @media (max-width:1000px){ .grid { grid-template-columns: repeat(2,1fr); } }
  @media (max-width:600px){ .grid { grid-template-columns: 1fr; } }

  .card {
    background: var(--card);
    padding:16px;border-radius:12px;
    box-shadow: 0 8px 30px rgba(10,12,20,0.03);
    transition: transform .18s ease;
  }
  body.premium .card { background: rgba(18,18,18,0.85); box-shadow:0 8px 30px rgba(212,175,55,0.03); }
  .card:hover { transform: translateY(-6px); }

  .stat-title { font-size:13px; color:var(--muted); margin-bottom:6px; }
  .stat-value { font-size:20px; font-weight:800; color:var(--accent); }
  body.premium .stat-value { color: var(--accent-2); }

  .row { display:flex; gap:16px; align-items:center; justify-content:space-between; }

  /* Tables & lists */
  .table {
    width:100%;border-collapse:collapse;
  }
  .table th {
    text-align:left;padding:12px;font-size:13px;color:var(--muted);
  }
  .table td {
    padding:12px;border-top:1px solid rgba(0,0,0,0.04);
    vertical-align:middle;
  }
  body.premium .table td { border-top: 1px solid rgba(212,175,55,0.06); }

  .product-thumb { width:56px;height:56px;border-radius:8px;object-fit:cover;box-shadow:0 6px 18px rgba(2,6,23,0.06); }

  .btn {
    padding:8px 10px;border-radius:8px;border:none;cursor:pointer;font-weight:700;
  }
  .btn.primary { background:var(--accent); color:#fff; }
  .btn.ghost { background:transparent; border:1px solid rgba(0,0,0,0.06); color:var(--accent); }
  .btn.approve { background:var(--success); color:#fff; }
  .btn.reject { background:var(--danger); color:#fff; }

  /* Forms */
  .form-row { display:flex; gap:12px; margin-bottom:12px; }
  .form-control { flex:1; display:flex; flex-direction:column; gap:6px; }
  input[type="text"], input[type="number"], select, input[type="file"] {
    padding:10px;border-radius:8px;border:1px solid rgba(0,0,0,0.08); background:transparent;
  }
  textarea { padding:10px;border-radius:8px;border:1px solid rgba(0,0,0,0.08); min-height:80px; }

  /* small helpers */
  .muted { color:var(--muted); font-size:13px; }
  .small { font-size:13px; }
  .status { font-weight:800; padding:6px 10px;border-radius:20px; display:inline-block; }

  /* modal */
  .modal {
    position:fixed; inset:0; display:none; align-items:center; justify-content:center; z-index:90;
    background: linear-gradient(0deg, rgba(0,0,0,0.45), rgba(0,0,0,0.45));
    padding:20px;
  }
  .modal.open { display:flex; }
  .modal .panel {
    width:100%; max-width:760px; border-radius:12px; padding:18px; background:var(--card);
  }
  body.premium .modal .panel { background: rgba(18,18,18,0.95); }

  /* profile dropdown */
  .profile-menu { position: absolute; right: 20px; top: 64px; background: var(--card); border-radius:10px; padding:8px; box-shadow:0 10px 30px rgba(2,6,23,0.08); display:none; }
  .profile-menu.open { display:block; }
  .profile-menu button { width:100%; text-align:left; padding:8px 12px; border-radius:8px; border:none; background:transparent; cursor:pointer; }
  .footer-note { margin-top:30px; font-size:13px; color:var(--muted); text-align:center; }

  /* colors in premium theme for status badges */
  .badge-pending { background: rgba(255,193,7,0.12); color: #f59e0b; border:1px solid rgba(255,193,7,0.18); padding:6px 10px; border-radius:12px; }
  .badge-approved { background: rgba(16,185,129,0.12); color: #10b981; border:1px solid rgba(16,185,129,0.14); padding:6px 10px; border-radius:12px; }
  .badge-rejected { background: rgba(239,68,68,0.12); color:#ef4444; border:1px solid rgba(239,68,68,0.14); padding:6px 10px; border-radius:12px; }

</style>
</head>
<body class="classic">

<div class="app">

  <!-- SIDEBAR -->
  <aside class="sidebar" id="sidebar">
    <div class="brand">
      <div class="logo">SJ</div>
      <div>
        <h2>Shahji Admin</h2>
        <div class="muted small">Management Panel</div>
      </div>
    </div>

    <nav>
      <div class="nav-link active" data-view="dashboard">Dashboard</div>
      <div class="nav-link" data-view="orders">Orders</div>
      <div class="nav-link" data-view="products">Products</div>
      <div class="nav-link" data-view="customers">Customers</div>
      <div class="nav-link" data-view="payments">Payments</div>
      <div class="nav-link" data-view="settings">Settings</div>
    </nav>

    <div class="footer-note">Logged in as <strong>Admin</strong></div>
  </aside>

  <!-- MAIN -->
  <main style="position:relative;">
    <!-- Topbar -->
    <div class="topbar">
      <div class="left">
        <div class="hamburger" id="hamburger">☰</div>
        <div class="title">Admin Dashboard</div>
      </div>

      <div class="actions">
        <button class="theme-toggle" id="themeToggle">Switch to Premium</button>

        <div style="position:relative;">
          <button class="profile-btn" id="profileBtn">Admin ▾</button>
          <div class="profile-menu" id="profileMenu">
            <button onclick="alert('Profile')">Profile</button>
            <button onclick="alert('Settings')">Settings</button>
            <button onclick="alert('Logged out')">Logout</button>
          </div>
        </div>
      </div>
    </div>

    <div class="content">

      <!-- Dashboard view -->
      <section id="view-dashboard" class="view">
        <div class="grid">
          <div class="card">
            <div class="stat-title">Total Sales</div>
            <div class="stat-value" id="stat-sales">₹ 20,50,000</div>
            <div class="muted small">Since last month</div>
          </div>

          <div class="card">
            <div class="stat-title">Orders</div>
            <div class="stat-value" id="stat-orders">18</div>
            <div class="muted small">Active / This month</div>
          </div>

          <div class="card">
            <div class="stat-title">Customers</div>
            <div class="stat-value" id="stat-customers">42</div>
            <div class="muted small">Registered</div>
          </div>
        </div>

        <div class="card" style="margin-bottom:16px;">
          <div style="display:flex; justify-content:space-between; align-items:center;">
            <div><strong>Revenue (last 6 months)</strong><div class="muted small">Overview</div></div>
            <div><button class="btn ghost" onclick="downloadReport()">Download CSV</button></div>
          </div>
          <canvas id="revenueChart" style="width:100%;height:180px;margin-top:12px;"></canvas>
        </div>

        <div class="card">
          <h3 style="margin:0 0 10px 0;">Recent Orders</h3>
          <table class="table" id="recentOrdersTable">
            <thead>
              <tr>
                <th>Product</th><th>Customer</th><th>Method</th><th>Amount</th><th>Status</th><th>Action</th>
              </tr>
            </thead>
            <tbody></tbody>
          </table>
        </div>
      </section>

      <!-- Orders view -->
      <section id="view-orders" class="view" style="display:none;">
        <div class="card" style="margin-bottom:12px;">
          <h3>All Orders</h3>
          <table class="table" id="ordersTable">
            <thead>
              <tr><th>Product</th><th>Customer</th><th>Method</th><th>Amount</th><th>Date</th><th>Status</th><th>Action</th></tr>
            </thead>
            <tbody></tbody>
          </table>
        </div>
      </section>

      <!-- Products view -->
      <section id="view-products" class="view" style="display:none;">
        <div class="card" style="margin-bottom:12px;">
          <h3>Product Management</h3>
          <div style="margin-top:12px;">
            <form id="productForm" onsubmit="return false;">
              <div class="form-row">
                <div class="form-control">
                  <label>Name</label>
                  <input type="text" id="prodName" placeholder="Product name" required />
                </div>
                <div class="form-control">
                  <label>Price (₹)</label>
                  <input type="number" id="prodPrice" placeholder="Price" required />
                </div>
                <div class="form-control">
                  <label>Category</label>
                  <input type="text" id="prodCategory" placeholder="Category" />
                </div>
              </div>
              <div class="form-row">
                <div class="form-control">
                  <label>Image</label>
                  <input type="file" id="prodImage" accept="image/*" />
                </div>
                <div style="display:flex;align-items:flex-end;gap:10px;">
                  <button class="btn primary" id="addProductBtn">Add Product</button>
                  <button class="btn ghost" id="clearProductBtn" type="button">Clear</button>
                </div>
              </div>
            </form>
          </div>
        </div>

        <div class="card">
          <h3>Product List</h3>
          <table class="table" id="productsTable">
            <thead><tr><th>Image</th><th>Name</th><th>Category</th><th>Price</th><th>Action</th></tr></thead>
            <tbody></tbody>
          </table>
        </div>
      </section>

      <!-- Customers view -->
      <section id="view-customers" class="view" style="display:none;">
        <div class="card">
          <h3>Customers</h3>
          <table class="table" id="customersTable">
            <thead><tr><th>Name</th><th>Email</th><th>Joined</th><th>Action</th></tr></thead>
            <tbody></tbody>
          </table>
        </div>
      </section>

      <!-- Payments view -->
      <section id="view-payments" class="view" style="display:none;">
        <div class="card">
          <h3>Payments</h3>
          <table class="table" id="paymentsTable">
            <thead><tr><th>Txn ID</th><th>Method</th><th>Amount</th><th>Date</th><th>Status</th></tr></thead>
            <tbody></tbody>
          </table>
        </div>
      </section>

      <!-- Settings view -->
      <section id="view-settings" class="view" style="display:none;">
        <div class="card">
          <h3>Settings</h3>
          <p class="muted">Basic settings for the demo admin. Nothing persists — this is front-end only.</p>
        </div>
      </section>

    </div>
  </main>
</div>

<!-- Modal for edit (used for products/customers) -->
<div class="modal" id="modal">
  <div class="panel">
    <h3 id="modalTitle">Edit</h3>
    <form id="modalForm" onsubmit="return false;">
      <div id="modalBody"></div>
      <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:12px;">
        <button class="btn ghost" id="modalCancel">Cancel</button>
        <button class="btn primary" id="modalSave">Save</button>
      </div>
    </form>
  </div>
</div>

<script>
/* ---------- SAMPLE DATA ---------- */
let orders = [
  { id: 'ORD001', product: 'Diamond Ring', image: 'https://images.unsplash.com/photo-1519710164239-da123dc03ef4?auto=format&fit=crop&w=200&q=60', customer: 'Amit Sharma', method: 'Card', amount: 500000, date:'2025-09-10', status:'Pending' },
  { id: 'ORD002', product: 'Large Round-Cut Diamond', image: 'https://images.unsplash.com/photo-1506744038136-46273834b3fb?auto=format&fit=crop&w=200&q=60', customer: 'Priya Mehta', method: 'UPI', amount: 1200000, date:'2025-09-14', status:'Pending' },
  { id: 'ORD003', product: 'Gold Necklace', image: 'https://images.unsplash.com/photo-1600180758895-98af3baf6d8e?auto=format&fit=crop&w=200&q=60', customer: 'Rahul Verma', method: 'NetBanking', amount: 350000, date:'2025-09-20', status:'Approved' }
];

let products = [
  { id:'P001', name:'Diamond Ring', category:'Rings', price:500000, image:'https://images.unsplash.com/photo-1519710164239-da123dc03ef4?auto=format&fit=crop&w=200&q=60' },
  { id:'P002', name:'Large Round-Cut Diamond', category:'Diamonds', price:600000, image:'https://images.unsplash.com/photo-1506744038136-46273834b3fb?auto=format&fit=crop&w=200&q=60' },
  { id:'P003', name:'Gold Necklace', category:'Necklaces', price:350000, image:'https://images.unsplash.com/photo-1600180758895-98af3baf6d8e?auto=format&fit=crop&w=200&q=60' }
];

let customers = [
  { id:'C001', name:'Amit Sharma', email:'amit@example.com', joined:'2024-06-15' },
  { id:'C002', name:'Priya Mehta', email:'priya@example.com', joined:'2024-08-11' },
  { id:'C003', name:'Rahul Verma', email:'rahul@example.com', joined:'2024-10-03' }
];

let payments = [
  { txn:'TXN1001', method:'Card', amount:500000, date:'2025-09-10', status:'Success' },
  { txn:'TXN1002', method:'UPI', amount:1200000, date:'2025-09-14', status:'Success' },
  { txn:'TXN1003', method:'NetBanking', amount:350000, date:'2025-09-20', status:'Failed' }
];

/* ---------- HELPERS & RENDERERS ---------- */

function fmtAmt(n){ return '₹' + n.toLocaleString('en-IN'); }
function el(tag, attrs={}, inner=''){ const e=document.createElement(tag); for(const k in attrs) e[k]=attrs[k]; if(inner) e.innerHTML=inner; return e; }

function renderStats(){
  const totalSales = payments.filter(p=>p.status==='Success').reduce((s,p)=>s+p.amount,0);
  document.getElementById('stat-sales').textContent = fmtAmt(totalSales || 0);
  document.getElementById('stat-orders').textContent = orders.length;
  document.getElementById('stat-customers').textContent = customers.length;
}

/* Recent orders table in dashboard */
function renderRecentOrders(){
  const tbody = document.querySelector('#recentOrdersTable tbody');
  tbody.innerHTML='';
  orders.slice().reverse().slice(0,6).forEach(o=>{
    const tr=document.createElement('tr');
    tr.innerHTML = `
      <td><div style="display:flex;gap:12px;align-items:center;">
            <img src="${o.image}" class="product-thumb" alt="${o.product}"/>
            <div><strong>${o.product}</strong><div class="muted small">${o.id}</div></div>
          </div></td>
      <td>${o.customer}</td>
      <td>${o.method}</td>
      <td>${fmtAmt(o.amount)}</td>
      <td>${statusBadge(o.status)}</td>
      <td>
        <button class="btn approve" onclick="updateOrderStatus('${o.id}','Approved')">Approve</button>
        <button class="btn reject" onclick="updateOrderStatus('${o.id}','Rejected')">Reject</button>
        <button class="btn ghost" onclick="viewOrder('${o.id}')">View</button>
      </td>
    `;
    tbody.appendChild(tr);
  });
}

/* All orders page */
function renderOrdersTable(){
  const tbody=document.querySelector('#ordersTable tbody');
  tbody.innerHTML='';
  orders.forEach(o=>{
    const tr=document.createElement('tr');
    tr.innerHTML = `
      <td><div style="display:flex;gap:12px;align-items:center;">
            <img src="${o.image}" class="product-thumb" alt="${o.product}"/>
            <div><strong>${o.product}</strong><div class="muted small">${o.id}</div></div>
          </div></td>
      <td>${o.customer}</td>
      <td>${o.method}</td>
      <td>${fmtAmt(o.amount)}</td>
      <td>${o.date}</td>
      <td>${statusBadge(o.status)}</td>
      <td>
        <button class="btn approve" onclick="updateOrderStatus('${o.id}','Approved')">Approve</button>
        <button class="btn reject" onclick="updateOrderStatus('${o.id}','Rejected')">Reject</button>
        <button class="btn ghost" onclick="viewOrder('${o.id}')">View</button>
      </td>
    `;
    tbody.appendChild(tr);
  });
}

function statusBadge(status){
  if(status==='Pending') return `<span class="status badge-pending">Pending</span>`;
  if(status==='Approved') return `<span class="status badge-approved">Approved</span>`;
  if(status==='Rejected') return `<span class="status badge-rejected">Rejected</span>`;
  return `<span class="status muted">${status}</span>`;
}

/* Products */
function renderProducts(){
  const tbody=document.querySelector('#productsTable tbody');
  tbody.innerHTML='';
  products.forEach(p=>{
    const tr=document.createElement('tr');
    tr.innerHTML = `
      <td><img src="${p.image}" class="product-thumb" alt="${p.name}"></td>
      <td>${p.name}</td>
      <td>${p.category||'—'}</td>
      <td>${fmtAmt(p.price)}</td>
      <td>
        <button class="btn ghost" onclick="openEditProduct('${p.id}')">Edit</button>
        <button class="btn reject" onclick="deleteProduct('${p.id}')">Delete</button>
      </td>
    `;
    tbody.appendChild(tr);
  });
}

/* Customers */
function renderCustomers(){
  const tbody=document.querySelector('#customersTable tbody');
  tbody.innerHTML='';
  customers.forEach(c=>{
    const tr=document.createElement('tr');
    tr.innerHTML = `
      <td>${c.name}</td>
      <td>${c.email}</td>
      <td>${c.joined}</td>
      <td>
        <button class="btn ghost" onclick="openEditCustomer('${c.id}')">Edit</button>
        <button class="btn reject" onclick="deleteCustomer('${c.id}')">Delete</button>
      </td>
    `;
    tbody.appendChild(tr);
  });
}

/* Payments */
function renderPayments(){
  const tbody=document.querySelector('#paymentsTable tbody');
  tbody.innerHTML='';
  payments.forEach(p=>{
    const tr=document.createElement('tr');
    tr.innerHTML = `
      <td>${p.txn}</td>
      <td>${p.method}</td>
      <td>${fmtAmt(p.amount)}</td>
      <td>${p.date}</td>
      <td>${p.status}</td>
    `;
    tbody.appendChild(tr);
  });
}

/* ---------- ACTIONS ---------- */

function updateOrderStatus(id, newStatus){
  const idx = orders.findIndex(o=>o.id===id);
  if(idx===-1) return;
  orders[idx].status = newStatus;
  renderRecentOrders();
  renderOrdersTable();
  alert(`Order ${id} marked ${newStatus}`);
}

function viewOrder(id){
  const o = orders.find(x=>x.id===id);
  if(!o) return alert('Order not found');
  openModal('Order Details', `
    <div style="display:flex;gap:12px;align-items:center;">
      <img src="${o.image}" style="width:120px;height:120px;border-radius:12px;object-fit:cover"/>
      <div>
        <h3 style="margin:0">${o.product}</h3>
        <div class="muted small">${o.id} • ${o.date}</div>
        <div style="margin-top:8px;">Customer: <strong>${o.customer}</strong></div>
        <div>Payment: <strong>${o.method}</strong></div>
        <div>Amount: <strong>${fmtAmt(o.amount)}</strong></div>
        <div style="margin-top:8px;">Status: ${statusBadge(o.status)}</div>
      </div>
    </div>
  `, [
    { text:'Close', cls:'ghost', cb: closeModal }
  ]);
}

/* Products add/edit/delete */
function resetProductForm(){
  document.getElementById('prodName').value='';
  document.getElementById('prodPrice').value='';
  document.getElementById('prodCategory').value='';
  document.getElementById('prodImage').value='';
  addProductBtn.dataset.editId='';
}
const addProductBtn = document.getElementById('addProductBtn');

addProductBtn.addEventListener('click', (e)=>{
  e.preventDefault();
  const name = document.getElementById('prodName').value.trim();
  const price = Number(document.getElementById('prodPrice').value);
  const category = document.getElementById('prodCategory').value.trim();
  const file = document.getElementById('prodImage').files[0];

  if(!name || !price){ alert('Name and price required'); return; }

  // If editing existing product
  if(addProductBtn.dataset.editId){
    const id = addProductBtn.dataset.editId;
    const p = products.find(x=>x.id===id);
    p.name = name; p.price = price; p.category = category;
    if(file){ readFileAsDataURL(file).then(data=>{
      p.image = data; finalizeProductSave();
    }); } else finalizeProductSave();
    return;
  }

  // New product
  function createNew(imageUrl){
    const id = 'P' + String(Math.floor(Math.random()*90000)+1000);
    products.push({ id, name, price, category, image: imageUrl || 'https://via.placeholder.com/200' });
    finalizeProductSave();
  }

  if(file){
    readFileAsDataURL(file).then(data=>createNew(data));
  } else createNew('https://via.placeholder.com/200');

});

function finalizeProductSave(){
  resetProductForm();
  renderProducts();
  renderRecentOrders();
  closeModal();
  alert('Product saved');
}

function readFileAsDataURL(file){
  return new Promise((res,rej)=>{
    const fr=new FileReader();
    fr.onload = ()=>res(fr.result);
    fr.onerror = rej;
    fr.readAsDataURL(file);
  });
}

function openEditProduct(id){
  const p = products.find(x=>x.id===id);
  if(!p) return;
  openModal('Edit Product', `
    <div style="display:grid;grid-template-columns:120px 1fr;gap:12px;align-items:center;">
      <img src="${p.image}" style="width:120px;height:120px;border-radius:10px;object-fit:cover"/>
      <div>
        <label class="muted small">Name</label>
        <input type="text" id="modalProdName" value="${escapeHtml(p.name)}"/>
        <label class="muted small">Price</label>
        <input type="number" id="modalProdPrice" value="${p.price}"/>
        <label class="muted small">Category</label>
        <input type="text" id="modalProdCategory" value="${escapeHtml(p.category||'')}"/>
        <label class="muted small">Replace Image</label>
        <input type="file" id="modalProdImage" accept="image/*" />
      </div>
    </div>
  `, [
    { text:'Cancel', cls:'ghost', cb: closeModal },
    { text:'Save', cls:'primary', cb: ()=>{
        const name = document.getElementById('modalProdName').value.trim();
        const price = Number(document.getElementById('modalProdPrice').value);
        const category = document.getElementById('modalProdCategory').value.trim();
        const file = document.getElementById('modalProdImage').files[0];
        if(!name||!price){ alert('Name and price required'); return; }
        p.name = name; p.price = price; p.category = category;
        if(file){ readFileAsDataURL(file).then(data=>{ p.image = data; renderProducts(); closeModal(); }); }
        else { renderProducts(); closeModal(); }
      }
    }
  ]);
}

function deleteProduct(id){
  if(!confirm('Delete this product?')) return;
  products = products.filter(p=>p.id!==id);
  renderProducts();
  alert('Product deleted');
}

/* Customers add/edit/delete (for simplicity we only edit/delete) */
function openEditCustomer(id){
  const c = customers.find(x=>x.id===id);
  if(!c) return;
  openModal('Edit Customer', `
    <div style="display:grid;gap:8px;">
      <label class="muted small">Name</label><input type="text" id="modalCustName" value="${escapeHtml(c.name)}"/>
      <label class="muted small">Email</label><input type="text" id="modalCustEmail" value="${escapeHtml(c.email)}"/>
    </div>
  `, [
    { text:'Cancel', cls:'ghost', cb: closeModal },
    { text:'Save', cls:'primary', cb: ()=>{
      const name=document.getElementById('modalCustName').value.trim();
      const email=document.getElementById('modalCustEmail').value.trim();
      if(!name||!email){ alert('Name & email required'); return; }
      c.name=name; c.email=email; renderCustomers(); closeModal(); alert('Customer updated');
    } }
  ]);
}

function deleteCustomer(id){
  if(!confirm('Delete customer?')) return;
  customers = customers.filter(c=>c.id!==id);
  renderCustomers();
  alert('Customer deleted');
}

/* Modal helpers */
const modal = document.getElementById('modal');
const modalTitle = document.getElementById('modalTitle');
const modalBody = document.getElementById('modalBody');
const modalCancel = document.getElementById('modalCancel');
const modalSave = document.getElementById('modalSave');

function openModal(title, html, buttons){
  modalTitle.textContent = title;
  modalBody.innerHTML = html;
  // remove previous buttons
  const footer = document.getElementById('modalSave').parentElement;
  // temporarily hide modal default buttons; we'll create our own
  modal.classList.add('open');

  // clear existing handlers
  modalCancel.onclick = closeModal;
  modalSave.onclick = closeModal;

  // create custom actions area
  const actions = footer;
  // remove children and rebuild according to buttons array
  while(actions.firstChild) actions.removeChild(actions.firstChild);
  buttons = buttons || [{ text:'Close', cls:'ghost', cb: closeModal }];
  buttons.forEach(b=>{
    const btn = document.createElement('button');
    btn.textContent = b.text;
    btn.className = `btn ${b.cls||''}`;
    btn.style.minWidth = '88px';
    btn.onclick = ()=>{ if(typeof b.cb==='function') b.cb(); };
    actions.appendChild(btn);
  });
}

function closeModal(){
  modal.classList.remove('open');
}

/* Utility */
function escapeHtml(s){ return (s||'').replaceAll('&','&amp;').replaceAll('<','&lt;').replaceAll('>','&gt;').replaceAll('"','&quot;'); }

/* ---------- PROFILE MENU ---------- */
const profileBtn = document.getElementById('profileBtn');
const profileMenu = document.getElementById('profileMenu');
profileBtn.addEventListener('click', ()=> profileMenu.classList.toggle('open') );
document.addEventListener('click', (e)=>{ if(!profileBtn.contains(e.target) && !profileMenu.contains(e.target)) profileMenu.classList.remove('open'); });

/* ---------- NAV + VIEWS ---------- */
const navLinks = document.querySelectorAll('.nav-link');
const views = document.querySelectorAll('.view');

navLinks.forEach(n=>{
  n.addEventListener('click', ()=>{
    navLinks.forEach(x=>x.classList.remove('active'));
    n.classList.add('active');
    const view = n.dataset.view;
    views.forEach(v=> v.style.display = v.id === 'view-' + view ? 'block' : 'none' );
    // on switching view, re-render relevant lists
    if(view==='dashboard'){ renderRecentOrders(); }
    if(view==='orders'){ renderOrdersTable(); }
    if(view==='products'){ renderProducts(); }
    if(view==='customers'){ renderCustomers(); }
    if(view==='payments'){ renderPayments(); }
  });
});

/* ---------- THEME TOGGLE ---------- */
const themeToggle = document.getElementById('themeToggle');
themeToggle.addEventListener('click', ()=>{
  if(document.body.classList.contains('classic')){
    document.body.classList.replace('classic','premium');
    themeToggle.textContent = 'Switch to Classic';
  } else {
    document.body.classList.replace('premium','classic');
    themeToggle.textContent = 'Switch to Premium';
  }
});

/* ---------- SIDEBAR on mobile ---------- */
const hamburger = document.getElementById('hamburger');
const sidebar = document.getElementById('sidebar');
hamburger.addEventListener('click', ()=> sidebar.classList.toggle('open') );

/* ---------- Chart ---------- */
let revenueChart;
function initChart(){
  const ctx = document.getElementById('revenueChart').getContext('2d');
  const labels = ['Apr','May','Jun','Jul','Aug','Sep'];
  const data = [120000, 300000, 250000, 400000, 500000, 680000];
  revenueChart = new Chart(ctx, {
    type:'line',
    data:{
      labels,
      datasets:[{
        label:'Revenue',
        data,
        tension:0.35,
        borderWidth:3,
        fill:true,
        backgroundColor: document.body.classList.contains('premium') ? 'rgba(212,175,55,0.12)' : 'rgba(59,130,246,0.12)',
        borderColor: document.body.classList.contains('premium') ? '#d4af37' : '#3b82f6',
        pointRadius:4
      }]
    },
    options:{
      plugins:{ legend:{ display:false } },
      scales:{ x:{ grid:{ display:false } }, y:{ grid:{ color:'rgba(0,0,0,0.04)' } }
    }
  
}});
}

/* adjust chart style when theme changes */
const observer = new MutationObserver(()=> {
  if(revenueChart){
    revenueChart.data.datasets[0].backgroundColor = document.body.classList.contains('premium') ? 'rgba(212,175,55,0.12)' : 'rgba(59,130,246,0.12)';
    revenueChart.data.datasets[0].borderColor = document.body.classList.contains('premium') ? '#d4af37' : '#3b82f6';
    revenueChart.update();
  }
});
observer.observe(document.body, { attributes: true, attributeFilter:['class'] });

/* ---------- CSV download (simple) ---------- */
function downloadReport(){
  const rows = [['Txn','Method','Amount','Date','Status'], ...payments.map(p=>[p.txn,p.method,p.amount,p.date,p.status])];
  const csv = rows.map(r=>r.join(',')).join('\n');
  const blob = new Blob([csv], { type:'text/csv' });
  const url = URL.createObjectURL(blob);
  const a = document.createElement('a'); a.href=url; a.download='payments.csv'; a.click();
  URL.revokeObjectURL(url);
}
            
/* ---------- bootstrap / initial render ---------- */
renderStats();
renderRecentOrders();
renderOrdersTable();
renderProducts();
renderCustomers();
renderPayments();
initChart();

/* Close modal on Escape */
document.addEventListener('keydown', e=>{ if(e.key==='Escape') closeModal(); });

document.getElementById("productForm").addEventListener("submit", function () {
    let formData = new FormData();
    formData.append("name", document.getElementById("prodName").value);
    formData.append("price", document.getElementById("prodPrice").value);
    formData.append("category", document.getElementById("prodCategory").value);
    formData.append("image", document.getElementById("prodImage").files[0]);

    fetch("Admin/add_product.php", {
        method: "POST",
        body: formData
    })
    .then(res => res.text())
    .then(data => {
        if(data === "success"){
            alert("Product Added!");
            location.reload();
        } else {
            alert("Error adding product.");
        }
    })
});


</script>
</body>
</html>
