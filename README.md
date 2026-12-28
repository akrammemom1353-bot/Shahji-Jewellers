# Shahji Jewellers — Full-Stack PHP & MySQL E-Commerce Application

Shahji Jewellers is a PHP and MySQL e-commerce website for jewellery, with a customer storefront and secure admin panel. Customers can browse products and categories, manage profiles and addresses, use a cart and wishlist, apply coupons, and place orders. Admins can manage products, categories, customers, orders, appointments, and enquiries, including updating order status. The project includes Razorpay payment integration, SMTP email configuration, CSRF protection, password hashing, and XAMPP setup instructions.

## Key Features

### Customer Website (`User/`)
- **Home (`User/index.php`)**: Hero, trust strip, live **Shop by Category**, **Featured Jewellery**, active **Current Offers / Coupons**, and appointment CTA.
- **Collection (`User/collection.php`)**: Live search, category chips & dropdown, min/max price range, in-stock filter, sorting (newest, featured, price asc/desc, name), pagination, wishlist toggle, quick Add to Cart & Buy Now.
- **Product Detail (`User/product.php`)**: Multi-image gallery switcher, SKU, stock badges, compare/sale price, interactive size/variant selector, quantity cap against real stock, specs table (material, purity, weight, dimensions), wishlist, and related products.
- **Accounts (`User/Login_singup.php`, `profile.php`, `addresses.php`, `wishlist.php`)**: Secure registration & login (`password_hash`/`password_verify`), CSRF protection, profile & password update, full address book CRUD, persistent wishlist.
- **Shopping Cart (`User/c.php`)**: Persistent DB cart for logged-in customers (session cart for guests, auto-merged on login!), stock-validated quantity updates, coupon apply/remove, subtotal / discount / GST / delivery breakdown.
- **Checkout (`User/checkout.php`, `save_order.php`)**: Saved address selection or new shipping address, server-side price/coupon/tax/shipping calculation, idempotency key to prevent duplicate submissions, DB transaction locking stock (`SELECT ... FOR UPDATE`), order snapshot saved in `order_items`.
- **Test/Demo Payment (`User/demo_pay.php`)**: Safe provider-neutral mock payment flow clearly labeled **Demo / Test Mode — No real money charged**. Supports simulating success or failure and retrying safely.
- **Orders & Tracking (`User/orders.php`, `order_detail.php`, `order_success.php`)**: Ownership-scoped order history, status tracking timeline (`pending → confirmed → shipped → delivered` / `cancelled`), printable receipt.
- **Contact & Appointments (`User/contact.php`, `Appoinment.php`)**: CSRF-protected enquiry form (`contact_enquiries`) and showroom appointment booking (`appointments`).

### Admin Panel (`Admin/`)
All admin pages and AJAX endpoints are strictly protected by `require_admin()` (separate session/table from customers) and CSRF checks.
- **Dashboard (`Admin/Dash.php`)**: Live sales (excluding cancelled), order counts, low stock alerts, customer & enquiry counts, real monthly sales Chart.js graph, recent orders.
- **Products & Inventory (`Admin/product.php`, `product_images.php`)**: Full CRUD, SKU, specs, variants, featured/publish toggles, quick inline stock updater with `inventory_logs`, multi-image upload manager (MIME/size validated, random safe filenames).
- **Categories (`Admin/categories.php`)**: Create, edit, publish/hide, reorder, delete categories with cover image.
- **Orders (`Admin/order.php`, `order_detail.php`)**: Status filters, search, payment & `TEST` badges, order status updates (`pending`, `confirmed`, `shipped`, `delivered`, `cancelled`) with timeline logging (`order_status_history`) and automatic stock restoration on cancellation.
- **Coupons (`Admin/coupons.php`)**: Percent or fixed discounts, min order, max cap, usage limit, start/expiry dates, pause/enable.
- **Customers (`Admin/customers.php`)**: Customer directory, order counts, total spent, active/disable toggle.
- **Enquiries & Appointments (`Admin/enquiries.php`, `appointments.php`, `feedback.php`)**: Status tracking & internal admin notes.

## Requirements
- PHP 8.0+ (XAMPP recommended) with `mysqli` and `fileinfo` extensions enabled
- MySQL / MariaDB 10.4+

## Local Setup (XAMPP)

1. **Place the project** in `C:\xampp\htdocs\Shahji-Jewellers-main`.
2. **Start Apache and MySQL** from the XAMPP Control Panel.
3. **Configure environment variables**:
   - Copy `.env.example` to `.env` (`.env` is gitignored — never commit secrets).
   - Update `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`, and `APP_URL` as needed.
4. **Database setup** (choose one):
   - **Fresh database**: Import `database/schema.sql` via phpMyAdmin or CLI:
     ```powershell
     C:\xampp\mysql\bin\mysql.exe -u root < database\schema.sql
     ```
   - **Upgrade existing `shahji` database without losing data**:
     ```powershell
     C:\xampp\php\php.exe database\migrate.php
     ```
5. **Seed sample catalogue, categories, and coupons** (uses existing images in `uploads/`, no fake reviews):
   ```powershell
   C:\xampp\php\php.exe database\seed.php
   ```
   Seeded demo coupons: `SHAHJI10` (10% off ₹15,000+, max ₹5,000) and `WELCOME500` (₹500 off ₹4,000+).
6. **Create / reset an Admin account** (no hardcoded passwords in web login code):
   ```powershell
   C:\xampp\php\php.exe database\setup_admin.php admin "YourStrongPassword123!" "Store Admin" "admin@shahji.com" super_admin
   ```
7. **Open in browser**:
   - Customer storefront: `http://localhost/Shahji-Jewellers-main/User/index.php`
   - Admin panel: `http://localhost/Shahji-Jewellers-main/Admin/login.php`

## Payment, Email & SMS Integrations (Live Mode Credentials)

By default, `PAYMENT_PROVIDER=mock` runs a safe test/demo payment flow (`is_test = 1`) and never claims a simulated payment is a real charge.

To enable live integrations in production, configure the following in `.env`:
- **Razorpay** (adapter + checkout + HMAC verification + webhook already wired):
  - Set `PAYMENT_PROVIDER=razorpay`, `RAZORPAY_KEY_ID`, `RAZORPAY_KEY_SECRET`, `RAZORPAY_WEBHOOK_SECRET`.
  - Checkout routes automatically to `User/razorpay_checkout.php` → verifies via `User/razorpay_verify.php`.
  - Webhook URL: `https://your-domain/User/webhooks/razorpay.php` (events: `payment.captured`, `payment.failed`).
- **Stripe** (Checkout Sessions API + HMAC webhook already wired):
  - Set `PAYMENT_PROVIDER=stripe`, `STRIPE_PUBLISHABLE_KEY`, `STRIPE_SECRET_KEY`, `STRIPE_WEBHOOK_SECRET`.
  - Checkout creates a Stripe Checkout Session and redirects cleanly.
  - Webhook URL: `https://your-domain/User/webhooks/stripe.php` (events: `checkout.session.completed`, `checkout.session.expired`).
- **Email / SMTP** (zero-dependency TLS/SSL mailer in `includes/mail_service.php`):
  - Set `MAIL_HOST`, `MAIL_PORT` (`587` for `tls` or `465` for `ssl`), `MAIL_ENCRYPTION`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME`.
  - Sends branded HTML emails for: Order Confirmation, Order Status Updates, and Contact Enquiries (customer acknowledgement + admin alert).
  - When `MAIL_HOST` is blank in local development, emails are safely logged to `logs/mail.log`.
- **SMS** (order status updates): `SMS_PROVIDER`, `SMS_API_KEY`, `SMS_SENDER_ID`.

## Security Highlights
- Database credentials & secrets stored in `.env` (gitignored).
- Prepared statements (`mysqli::prepare`) across all database writes and dynamic reads.
- `password_hash()` / `password_verify()` for all customer and admin accounts.
- Separate customer and admin session authentication guards (`require_user`, `require_admin`).
- CSRF tokens validated on every state-changing POST request.
- Output escaping via `e()` (`htmlspecialchars` with `ENT_QUOTES`).
- Upload validation via `finfo` MIME check, `getimagesize()`, 5MB limit, randomized filenames, and `uploads/.htaccess` disabling script execution.
- Atomic checkout transactions with `SELECT ... FOR UPDATE` stock locking and idempotency key duplicate-submission protection.
