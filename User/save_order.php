<?php
session_start();

ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/save_order_error.log');

$debugLog = __DIR__ . '/save_order_debug.log';

include('db_connect.php');


// =====================================================
// DEBUG LOG FUNCTION
// =====================================================
function dbg($msg)
{
    global $debugLog;

    $ts = date('Y-m-d H:i:s');

    @file_put_contents(
        $debugLog,
        "[{$ts}] " . $msg . "\n",
        FILE_APPEND
    );
}


// =====================================================
// CHECK CART
// =====================================================
if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {

    header('Location: c.php?error=emptycart');
    exit;
}


// =====================================================
// GET CHECKOUT DETAILS
// =====================================================
$name = isset($_POST['name']) ? trim($_POST['name']) : '';
$email = isset($_POST['email']) ? trim($_POST['email']) : '';
$phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';
$address = isset($_POST['address']) ? trim($_POST['address']) : '';
$payment = isset($_POST['payment']) ? trim($_POST['payment']) : '';


// =====================================================
// BASIC VALIDATION
// =====================================================
if (
    !$name ||
    !$email ||
    !$phone ||
    !$address ||
    !$payment
) {

    header('Location: c.php?error=missingdetails');
    exit;
}


// =====================================================
// TEST PAYMENT VALIDATION
// =====================================================

$paymentStatus = 'Pending';

if ($payment === 'TEST') {

    // Get test payment details
    $card = isset($_POST['card_number'])
        ? preg_replace('/\s+/', '', trim($_POST['card_number']))
        : '';

    $expiry = isset($_POST['expiry'])
        ? trim($_POST['expiry'])
        : '';

    $cvv = isset($_POST['cvv'])
        ? trim($_POST['cvv'])
        : '';


    // ---------------------------------------------
    // TEST CARD NUMBER
    // ---------------------------------------------
    if ($card !== '4111111111111111') {

        header('Location: c.php?error=invalidcard');
        exit;
    }


    // ---------------------------------------------
    // TEST EXPIRY
    // Format: MM/YY
    // ---------------------------------------------
    if (!preg_match('/^(0[1-9]|1[0-2])\/[0-9]{2}$/', $expiry)) {

        header('Location: c.php?error=invalidexpiry');
        exit;
    }


    // ---------------------------------------------
    // TEST CVV
    // ---------------------------------------------
    if (!preg_match('/^[0-9]{3}$/', $cvv)) {

        header('Location: c.php?error=invalidcvv');
        exit;
    }


    // ---------------------------------------------
    // PAYMENT SUCCESS
    // ---------------------------------------------
    $paymentStatus = 'Paid';
}


// =====================================================
// CREATE ORDERS TABLE
// =====================================================
$createOrders = "
CREATE TABLE IF NOT EXISTS orders (

    id INT AUTO_INCREMENT PRIMARY KEY,

    order_code VARCHAR(64),

    customer_name VARCHAR(255),

    customer_email VARCHAR(255),

    customer_phone VARCHAR(50),

    customer_address TEXT,

    payment_method VARCHAR(100),

    price DECIMAL(12,2),

    status VARCHAR(50) DEFAULT 'Pending',

    order_date DATETIME DEFAULT CURRENT_TIMESTAMP

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
";


if (!$conn->query($createOrders)) {

    dbg(
        'createOrders failed: ' .
        $conn->error
    );
}


// =====================================================
// CREATE ORDER ITEMS TABLE
// =====================================================
$createItems = "
CREATE TABLE IF NOT EXISTS order_items (

    id INT AUTO_INCREMENT PRIMARY KEY,

    order_id INT,

    product_id INT,

    product_name VARCHAR(255),

    product_price DECIMAL(12,2),

    quantity INT,

    FOREIGN KEY (order_id)
        REFERENCES orders(id)
        ON DELETE CASCADE

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
";


if (!$conn->query($createItems)) {

    dbg(
        'createItems failed: ' .
        $conn->error
    );
}


// =====================================================
// CHECK REQUIRED COLUMNS
// =====================================================
$cols = array(
    'customer_email',
    'customer_phone',
    'customer_address',
    'payment_method',
    'price',
    'status',
    'order_date'
);

array_unshift($cols, 'order_code');


foreach ($cols as $c) {

    $r = $conn->query(
        "SHOW COLUMNS FROM orders LIKE '{$c}'"
    );


    if (!$r || $r->num_rows === 0) {

        switch ($c) {

            case 'order_code':

                $alter =
                    "ADD COLUMN order_code VARCHAR(64) AFTER id";

                break;


            case 'customer_email':

                $alter =
                    "ADD COLUMN customer_email VARCHAR(255) AFTER customer_name";

                break;


            case 'customer_phone':

                $alter =
                    "ADD COLUMN customer_phone VARCHAR(50) AFTER customer_email";

                break;


            case 'customer_address':

                $alter =
                    "ADD COLUMN customer_address TEXT AFTER customer_phone";

                break;


            case 'payment_method':

                $alter =
                    "ADD COLUMN payment_method VARCHAR(100) AFTER customer_address";

                break;


            case 'price':

                $alter =
                    "ADD COLUMN price DECIMAL(12,2) AFTER payment_method";

                break;


            case 'status':

                $alter =
                    "ADD COLUMN status VARCHAR(50) DEFAULT 'Pending' AFTER price";

                break;


            case 'order_date':

                $alter =
                    "ADD COLUMN order_date DATETIME DEFAULT CURRENT_TIMESTAMP AFTER status";

                break;


            default:

                $alter = null;
        }


        if ($alter) {

            if (!$conn->query(
                "ALTER TABLE orders {$alter}"
            )) {

                dbg(
                    "ALTER orders add {$c} failed: " .
                    $conn->error
                );

            } else {

                dbg(
                    "ALTER orders added {$c}"
                );
            }
        }
    }
}


// =====================================================
// CALCULATE CART TOTAL
// =====================================================
$total = 0.0;


foreach ($_SESSION['cart'] as $ci) {

    $qty = isset($ci['qty'])
        ? (int)$ci['qty']
        : (
            isset($ci['quantity'])
            ? (int)$ci['quantity']
            : 1
        );


    $price = isset($ci['price'])
        ? (float)$ci['price']
        : 0.0;


    $total += $price * $qty;
}


// =====================================================
// START DATABASE TRANSACTION
// =====================================================
if (!$conn->begin_transaction()) {

    dbg(
        'begin_transaction failed: ' .
        $conn->error
    );

    header('Location: c.php?error=db');
    exit;
}


// =====================================================
// ESCAPE USER DATA
// =====================================================
$ename =
    $conn->real_escape_string($name);

$eemail =
    $conn->real_escape_string($email);

$ephone =
    $conn->real_escape_string($phone);

$eaddress =
    $conn->real_escape_string($address);

$epayment =
    $conn->real_escape_string($payment);

$estatus =
    $conn->real_escape_string($paymentStatus);

$eprice =
    number_format(
        $total,
        2,
        '.',
        ''
    );


// =====================================================
// SAVE ORDER
// =====================================================
try {

    // ---------------------------------------------
    // INSERT ORDER
    // ---------------------------------------------
    $sql = "
    INSERT INTO orders
    (
        customer_name,
        customer_email,
        customer_phone,
        customer_address,
        payment_method,
        price,
        status
    )
    VALUES
    (
        '{$ename}',
        '{$eemail}',
        '{$ephone}',
        '{$eaddress}',
        '{$epayment}',
        {$eprice},
        '{$estatus}'
    )
    ";


    if (!$conn->query($sql)) {

        dbg(
            'orders INSERT failed: ' .
            $conn->error
        );

        dbg(
            'SQL: ' .
            $sql
        );

        throw new Exception('db');
    }


    // Get new order ID
    $order_id = $conn->insert_id;


    // =================================================
    // CREATE ORDER CODE
    // =================================================
    $datePart = date('Ymd');

    $codePart =
        str_pad(
            (int)$order_id,
            4,
            '0',
            STR_PAD_LEFT
        );

    $order_code =
        'ORD' .
        $datePart .
        '-' .
        $codePart;


    // Update order code
    $u = $conn->query(
        "UPDATE orders
         SET order_code='" .
        $conn->real_escape_string($order_code) .
        "'
         WHERE id={$order_id}"
    );


    if (!$u) {

        dbg(
            'Failed to update order_code: ' .
            $conn->error
        );
    }


    // =================================================
    // SAVE ORDER ITEMS
    // =================================================
    foreach ($_SESSION['cart'] as $ci) {

        $pid =
            isset($ci['id'])
            ? (int)$ci['id']
            : 0;


        $pname =
            isset($ci['name'])
            ? $conn->real_escape_string($ci['name'])
            : '';


        $pprice =
            isset($ci['price'])
            ? number_format(
                (float)$ci['price'],
                2,
                '.',
                ''
            )
            : '0.00';


        $pqty =
            isset($ci['qty'])
            ? (int)$ci['qty']
            : (
                isset($ci['quantity'])
                ? (int)$ci['quantity']
                : 1
            );


        $isql = "
        INSERT INTO order_items
        (
            order_id,
            product_id,
            product_name,
            product_price,
            quantity
        )
        VALUES
        (
            {$order_id},
            {$pid},
            '{$pname}',
            {$pprice},
            {$pqty}
        )
        ";


        if (!$conn->query($isql)) {

            dbg(
                'order_items INSERT failed: ' .
                $conn->error
            );

            dbg(
                'SQL: ' .
                $isql
            );

            throw new Exception('db');
        }
    }


    // =================================================
    // COMMIT TRANSACTION
    // =================================================
    if (!$conn->commit()) {

        dbg(
            'commit failed: ' .
            $conn->error
        );

        throw new Exception('db');
    }


    // =================================================
    // CLEAR CART
    // =================================================
    unset($_SESSION['cart']);


    // =================================================
    // REDIRECT TO THANK YOU PAGE
    // =================================================
    header(
        'Location: thank_you.php?order_id=' .
        $order_id
    );

    exit;


} catch (Exception $e) {

    // Rollback if something fails
    $conn->rollback();


    dbg(
        'Transaction rolled back. Exception: ' .
        $e->getMessage()
    );


    dbg(
        'Last mysqli error: ' .
        $conn->error
    );


    dbg(
        'POST: ' .
        print_r($_POST, true)
    );


    dbg(
        'CART: ' .
        print_r($_SESSION['cart'], true)
    );


    error_log(
        'save_order.php: transaction failed, see debug log ' .
        $debugLog
    );


    // Redirect back to cart
    header(
        'Location: c.php?error=db'
    );

    exit;
}

?>