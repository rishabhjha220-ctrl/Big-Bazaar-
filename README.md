# Big Bazaar

A responsive PHP/MySQL e-commerce starter for XAMPP. It includes a storefront, customer registration and login, a persistent customer cart, checkout and order history, plus an admin area for products, categories, orders, and customer listings.

## Requirements

- XAMPP with PHP 8.0+ (PDO MySQL, Fileinfo, and mbstring extensions enabled)
- MySQL or MariaDB
- A modern browser

## Run locally with XAMPP

1. Copy the project folder into `C:\xampp\htdocs\` (or use this directory if it is already under `htdocs`).
2. Start Apache and MySQL in the XAMPP Control Panel.
3. Open phpMyAdmin, select **Import**, and import `database/schema.sql`. It creates the `big_bazaar` database, application tables, starter categories, and sample products.
4. The default local connection is `127.0.0.1`, database `big_bazaar`, username `root`, and an empty password. To use different credentials, set `DB_HOST`, `DB_NAME`, `DB_USER`, and `DB_PASSWORD` in the PHP/Apache environment before starting Apache.
5. Open `http://localhost/rishu/` (replace `rishu` with your project folder name).
6. Create the first admin account from a command prompt using XAMPP's PHP CLI:

   ```text
   C:\xampp\php\php.exe C:\xampp\htdocs\rishu\admin\setup-admin.php admin@example.com "Store Admin"
   ```

   Enter a password of at least 12 characters when prompted. The setup command only works in CLI and refuses to create another admin once an admin account exists.
7. Sign in at `http://localhost/rishu/admin/`.

If installed in a different folder, update the example URLs and CLI path accordingly. The app derives its URL prefix from the web server document root.

### Upgrade an existing database

If you already imported the earlier version of this project, do not re-import `schema.sql` over your existing database. In phpMyAdmin or the MySQL command line, run these migration files once and in order:

1. `database/migrations/20261129_commerce_improvements.sql`
2. `database/migrations/20261129_catalog_constraints.sql`
3. `database/migrations/20261129_starter_product_art.sql`
4. `database/migrations/20261129_product_gallery.sql`

### Configure Razorpay payments (optional)

Online checkout is hidden until Razorpay credentials are configured. Create **test-mode** API keys in your Razorpay account, then set `RAZORPAY_KEY_ID` and `RAZORPAY_KEY_SECRET` in the Apache/PHP environment before starting Apache. Never put the secret in a PHP file or expose it to browser JavaScript. Also set `APP_URL` to the canonical site origin and path (for example `http://localhost/rishu`) for password-reset email links. PHP cURL is required. The server creates the payment order, verifies the returned signature and captured payment directly with Razorpay, and stores only the payment reference/status.

Password reset email requires PHP `mail()` to be configured; otherwise the page reports that email delivery is unavailable. Use SMTP/mail transport and HTTPS outside local development.

## Included workflows

- Browse categories and active/in-stock products; search by name, description, or category.
- Shop trending/featured picks, best sellers, new arrivals, and active special offers.
- Register, sign in/out, and update a customer profile.
- Save products to a personal wishlist; leave a verified review after delivery.
- Add products to a customer cart, adjust quantities with stock checks, and remove items.
- Place an order with a delivery address, coupon, delivery fee, and COD or optional Razorpay checkout.
- View order history and cancel orders that are still pending.
- Admin sign-in, sales dashboard and reports, product create/edit/delete (with validated main-image uploads and up to five additional gallery images per product), category visibility, coupon management, order status updates and detailed purchased-item/customer/payment views, customer activation, and low-stock alerts.

## Security notes

- User and admin passwords use PHP's `password_hash` / `password_verify`.
- Database access uses PDO prepared statements.
- State-changing forms use session-bound CSRF tokens; authenticated sessions are regenerated after login.
- Admin creation is CLI-only; product uploads are limited to valid JPEG, PNG, or WebP images no larger than 2 MB.
- Configure a least-privilege MySQL account rather than `root`, set strong environment credentials, configure mail/payment secrets outside the source tree, and serve the site over HTTPS before using it outside a local development environment.
- Online payments are not enabled until Razorpay test credentials are configured; do not collect real payments without completing the provider's production onboarding and webhook/operations setup.

## Database tables

`users`, `admins`, `categories`, `products`, `product_images`, `cart`, `cart_items`, `orders`, `order_items`, `payments`, `payment_intents`, `reviews`, `addresses`, `wishlist_items`, `coupons`, and `password_reset_tokens`.
