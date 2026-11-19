<?php
session_start();
include __DIR__ . '/db_connect.php';

$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;

$order = null;
$items = [];

/* Get order details */
if ($order_id > 0) {

    $stmt = $conn->prepare("SELECT * FROM orders WHERE id = ? LIMIT 1");

    if ($stmt) {
        $stmt->bind_param("i", $order_id);
        $stmt->execute();

        $result = $stmt->get_result();

        if ($result && $result->num_rows > 0) {
            $order = $result->fetch_assoc();
        }

        $stmt->close();
    }

    /* Get order items */
    if ($order) {

        $itemStmt = $conn->prepare("
            SELECT product_name, product_price, quantity
            FROM order_items
            WHERE order_id = ?
            ORDER BY id ASC
        ");

        if ($itemStmt) {
            $itemStmt->bind_param("i", $order_id);
            $itemStmt->execute();

            $itemResult = $itemStmt->get_result();

            while ($row = $itemResult->fetch_assoc()) {
                $items[] = $row;
            }

            $itemStmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Order Confirmation - Shahji Jewellers</title>

<link rel="preconnect" href="https://fonts.googleapis.com">

<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

<link href="https://fonts.googleapis.com/css2?family=Jost:wght@400;500;600&family=Playfair+Display:ital,wght@0,600;0,700;1,500&display=swap" rel="stylesheet">

<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.0/css/all.min.css">

<style>

:root {
    --gold:#e8c05a;
    --gold-deep:#b98a1e;
    --gold-soft:rgba(232,192,90,0.16);

    --ink:#0d0a07;
    --text:#f6efe0;
    --muted:#b4a98f;

    --paper:#faf6ec;
    --paper-text:#2a2217;
}

* {
    margin:0;
    padding:0;
    box-sizing:border-box;
}

body {
    font-family:'Jost',sans-serif;
    background:var(--paper);
    color:var(--paper-text);
    line-height:1.6;
}

a {
    text-decoration:none;
    color:inherit;
}

h1,h2,h3 {
    font-family:'Playfair Display',serif;
}

/* HEADER */

header {
    background:rgba(13,10,7,0.95);
    border-bottom:1px solid rgba(232,192,90,0.22);
}

.navbar {
    max-width:1280px;
    margin:0 auto;
    padding:14px 24px;

    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:16px;
}

.nav-logo {
    display:flex;
    align-items:center;
    gap:12px;

    font-family:'Playfair Display',serif;
    font-weight:700;
    font-size:1.5rem;

    color:var(--gold);
}

.nav-logo i {
    width:40px;
    height:40px;

    display:grid;
    place-items:center;

    border:1px solid var(--gold);
    border-radius:50%;

    font-size:0.95rem;
}

.nav-links {
    display:flex;
    gap:6px;
    flex-wrap:wrap;
}

.nav-links a {
    padding:9px 14px;
    border-radius:10px;

    color:var(--text);
    font-weight:500;

    transition:color .25s, background .25s;
}

.nav-links a:hover {
    color:var(--gold);
    background:var(--gold-soft);
}

/* MAIN */

.wrap {
    max-width:680px;
    margin:0 auto;
    padding:64px 24px 90px;
}

.card {
    background:#fff;

    border:1px solid #eadfc4;
    border-radius:24px;

    padding:40px 34px 34px;

    box-shadow:0 24px 54px rgba(80,58,10,0.14);

    position:relative;

    text-align:center;
}

.card::before {
    content:"";

    position:absolute;

    top:0;
    left:12%;
    right:12%;

    height:2px;

    background:linear-gradient(
        90deg,
        transparent,
        var(--gold),
        transparent
    );
}

/* SUCCESS ICON */

.tick {
    width:76px;
    height:76px;

    margin:0 auto 18px;

    display:grid;
    place-items:center;

    border-radius:50%;

    background:var(--ink);
    color:var(--gold);

    font-size:1.8rem;

    border:1px solid var(--gold);

    box-shadow:0 0 0 7px var(--gold-soft);
}

.card h1 {
    font-size:1.9rem;
    color:var(--ink);
}

.card .sub {
    color:#6d604a;
    margin-top:6px;
}

/* DETAILS */

.details {
    margin-top:28px;

    text-align:left;

    border-top:1px solid #eadfc4;
}

.row {
    display:flex;

    justify-content:space-between;

    gap:20px;

    padding:12px 0;

    border-bottom:1px solid #f1e8cf;
}

.row span:first-child {
    color:#8a7c60;
}

.row span:last-child {
    font-weight:500;

    text-align:right;

    word-break:break-word;
}

/* ITEMS */

.items {
    margin-top:22px;

    text-align:left;
}

.items h3 {
    font-size:1.15rem;

    color:var(--ink);

    margin-bottom:8px;
}

.item {
    display:flex;

    justify-content:space-between;

    gap:16px;

    padding:8px 0;

    color:#4a3f2b;

    border-bottom:1px dashed #eee2c8;
}

.item-name {
    max-width:65%;
}

.item-price {
    white-space:nowrap;
    font-weight:500;
}

.total {
    display:flex;

    justify-content:space-between;

    align-items:baseline;

    margin-top:14px;

    padding-top:14px;

    border-top:1px solid #eadfc4;
}

.total strong {
    font-family:'Playfair Display',serif;

    font-size:1.6rem;

    color:var(--gold-deep);
}

/* BUTTONS */

.actions {
    margin-top:30px;

    display:flex;

    gap:12px;

    justify-content:center;

    flex-wrap:wrap;
}

.btn {
    padding:14px 26px;

    border-radius:14px;

    font-weight:600;

    transition:transform .2s, box-shadow .2s;
}

.btn.primary {
    background:linear-gradient(
        135deg,
        #f6dc8a,
        var(--gold) 45%,
        var(--gold-deep)
    );

    color:#1a1206;

    box-shadow:
        0 10px 24px rgba(185,138,30,0.35);
}

.btn.ghost {
    border:1px solid var(--ink);

    color:var(--ink);
}

.btn:hover {
    transform:translateY(-2px);
}

/* NOTE */

.note {
    margin-top:20px;

    font-size:0.92rem;

    color:#8a7c60;
}

/* NOT FOUND */

.error-icon {
    width:76px;
    height:76px;

    margin:0 auto 18px;

    display:grid;
    place-items:center;

    border-radius:50%;

    background:#2a2217;

    color:var(--gold);

    font-size:1.8rem;

    border:1px solid var(--gold);
}

/* MOBILE */

@media(max-width:600px) {

    .navbar {
        flex-direction:column;
    }

    .nav-links {
        justify-content:center;
    }

    .wrap {
        padding:40px 16px 60px;
    }

    .card {
        padding:32px 20px 28px;
    }

    .card h1 {
        font-size:1.6rem;
    }

    .row {
        flex-direction:column;
        gap:3px;
    }

    .row span:last-child {
        text-align:left;
    }

    .item {
        flex-direction:column;
        gap:3px;
    }

    .item-name {
        max-width:100%;
    }

}

</style>

</head>

<body>

<header>

<div class="navbar">

    <div class="nav-logo">
        <i class="fa-solid fa-gem"></i>
        Shahji
    </div>

    <nav class="nav-links">

        <a href="index.php">
            Home
        </a>

        <a href="collection.php">
            Collection
        </a>

        <a href="Contact.php">
            Contact
        </a>

    </nav>

</div>

</header>


<main class="wrap">

<div class="card">

<?php if ($order): ?>

    <!-- SUCCESS -->

    <div class="tick">
        <i class="fa-solid fa-check"></i>
    </div>

    <h1>Order Confirmed!</h1>

    <p class="sub">
        Thank you,
        <?php echo htmlspecialchars($order['customer_name']); ?>.
        Your order has been placed successfully.
    </p>


    <!-- ORDER DETAILS -->

    <div class="details">

        <div class="row">

            <span>Order Reference</span>

            <span>
                <?php
                echo htmlspecialchars(
                    !empty($order['order_code'])
                    ? $order['order_code']
                    : 'ORD' . $order['id']
                );
                ?>
            </span>

        </div>


        <div class="row">

            <span>Order ID</span>

            <span>
                #<?php echo (int)$order['id']; ?>
            </span>

        </div>


        <div class="row">

            <span>Payment Method</span>

            <span>
                <?php echo htmlspecialchars($order['payment_method']); ?>
            </span>

        </div>


        <div class="row">

            <span>Payment Status</span>

            <span>
                <?php echo htmlspecialchars($order['status']); ?>
            </span>

        </div>


        <div class="row">

            <span>Email</span>

            <span>
                <?php echo htmlspecialchars($order['customer_email']); ?>
            </span>

        </div>


        <div class="row">

            <span>Phone</span>

            <span>
                <?php echo htmlspecialchars($order['customer_phone']); ?>
            </span>

        </div>


        <div class="row">

            <span>Delivery Address</span>

            <span>
                <?php
                echo nl2br(
                    htmlspecialchars($order['customer_address'])
                );
                ?>
            </span>

        </div>


        <div class="row">

            <span>Order Date</span>

            <span>
                <?php
                echo htmlspecialchars($order['order_date']);
                ?>
            </span>

        </div>

    </div>


    <!-- ORDER ITEMS -->

    <div class="items">

        <h3>
            <i class="fa-solid fa-bag-shopping"></i>
            Ordered Items
        </h3>


        <?php if (!empty($items)): ?>

            <?php foreach ($items as $item): ?>

                <?php
                $quantity = (int)$item['quantity'];

                $unitPrice = (float)$item['product_price'];

                $itemTotal = $unitPrice * $quantity;
                ?>

                <div class="item">

                    <span class="item-name">

                        <?php
                        echo htmlspecialchars(
                            $item['product_name']
                        );
                        ?>

                        × <?php echo $quantity; ?>

                    </span>


                    <span class="item-price">

                        ₹<?php
                        echo number_format(
                            $itemTotal,
                            2
                        );
                        ?>

                    </span>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <p style="color:#8a7c60;">
                No item details available.
            </p>

        <?php endif; ?>


        <!-- TOTAL -->

        <div class="total">

            <span>
                Total Paid
            </span>

            <strong>
                ₹<?php
                echo number_format(
                    (float)$order['price'],
                    2
                );
                ?>
            </strong>

        </div>

    </div>


    <!-- BUTTONS -->

    <div class="actions">

        <a
            class="btn primary"
            href="collection.php"
        >
            <i class="fa-solid fa-bag-shopping"></i>
            Continue Shopping
        </a>


        <a
            class="btn ghost"
            href="index.php"
        >
            <i class="fa-solid fa-house"></i>
            Back to Home
        </a>

    </div>


    <p class="note">

        <i class="fa-solid fa-circle-info"></i>

        Please keep your Order Reference
        for future questions about your order.

    </p>


<?php else: ?>

    <!-- ORDER NOT FOUND -->

    <div class="error-icon">

        <i class="fa-regular fa-gem"></i>

    </div>


    <h1>
        Order Not Found
    </h1>


    <p class="sub">

        We could not find this order.
        Please check your order link or contact the store.

    </p>


    <div class="actions">

        <a
            class="btn primary"
            href="Contact.php"
        >
            <i class="fa-solid fa-envelope"></i>
            Contact Us
        </a>


        <a
            class="btn ghost"
            href="index.php"
        >
            <i class="fa-solid fa-house"></i>
            Back to Home
        </a>

    </div>

<?php endif; ?>

</div>

</main>

</body>

</html>