# ShopEase

ShopEase is an academic PHP and MySQL e-commerce demonstration. It includes a customer storefront, cart and checkout flow, and a role-protected admin panel.

## Requirements and setup

1. Install XAMPP with PHP, Apache, and MySQL/MariaDB.
2. Copy the project into `C:\xampp\htdocs\ShopEase`.
3. Start Apache and MySQL from the XAMPP Control Panel.
4. Import [`database/shopease_db.sql`](database/shopease_db.sql) into MySQL using phpMyAdmin or the MySQL command line. The script creates the database, schema, demo admin account, 61 sample products across five categories, and three-photo product galleries.
5. Confirm the settings in [`config/database.php`](config/database.php) match the local MySQL service.
6. Open `http://localhost/ShopEase/`.

The sample admin account is `admin@shopease.test` with password `Admin@123`. It is for local academic demonstration only; change or remove it before deploying anywhere accessible to others.

## Features

- Customer registration and login
- Product catalogue and product details with selectable photo galleries
- Cart add, quantity update, removal, and total calculation
- Checkout with Cash on Delivery or simulated payment
- Stock checks and updates, order confirmation, and cart clearing
- Responsive homepage carousel with the supplied animated electronics banner and a reduced-motion fallback
- Moving footer ticker with ShopEase tagline and Karachi location on home and About pages
- Admin dashboard with live product, customer, order, revenue, recent-order, and low-stock data
- Product/category CRUD, order status management, and payment-record viewing
- Admin role checks, prepared SQL statements, CSRF checks on customer login, cart/checkout, and state-changing admin forms, and foreign-key constraints

Simulated payments are local academic records only. No real payment provider is contacted and no payment is charged.

## Verification notes

- Product and category Create, Read, Update, and Delete were exercised through the admin pages using temporary database rows. The temporary records were removed and checked for absence.
- Admin login and dashboard rendering were exercised. Unauthenticated requests to protected admin pages redirect to admin login.
- PHP syntax checks passed for all 19 project PHP files.
- The database currently contains 61 products, 1 user (the seeded demo administrator), 0 customer accounts, 0 orders, and 0 payment records. Dashboard revenue is Rs. 0.00 and recent orders/low-stock products show their empty states.
- Product details display the primary product image plus selectable gallery thumbnails; gallery source credits are shown when available.
- The homepage GIF animates, links to the Electronics category, and switches to a static image for reduced-motion preferences.
- The customer login form issues a CSRF token; a missing-token login request is rejected.
- Public and admin pages, all 183 current product images, and desktop/mobile layouts were smoke-tested for this submission.
- Checkout and cart tests are recorded as passed in the project handoff; real payment processing is not part of this demo.

## Database

[`database/shopease_db.sql`](database/shopease_db.sql) is the setup/export script for the database schema and sample data. It defines InnoDB foreign keys for product categories and galleries, carts, orders, order items, and payments.

## Screenshots

Project screenshots are stored in [`screenshots/`](screenshots/) when captured for a submission.
