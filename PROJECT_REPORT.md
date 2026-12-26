# ShopEase E-Commerce Project Report

## Project overview

ShopEase is an academic PHP and MySQL e-commerce demonstration. Customers can browse products, manage a cart, and place orders. Administrators can manage products, categories, orders, and payment records.

The project runs locally under XAMPP. Import `database/shopease_db.sql`, confirm the connection values in `config/database.php`, then open `http://localhost/ShopEase/`. A live database snapshot is available in `database/shopease_db_export.sql`.

## Implemented features

- Customer registration and login
- Product catalogue, product details, and six supplied product images
- Cart add, quantity update, removal, and total calculation
- Checkout with Cash on Delivery or simulated payment
- Stock validation/update, order confirmation, and cart clearing
- Admin login and role verification
- Dashboard metrics for total products, registered customers, orders, and revenue
- Recent orders and low-stock inventory alerts (five or fewer units)
- Product/category Create, Read, Update, and Delete
- Order listing/status update and payment-record listing
- About page and responsive public navigation
- Responsive homepage carousel with the supplied animated electronics banner and reduced-motion fallback
- Database-driven featured products and category browsing with category-filtered product listings
- Best-selling products ranked from recorded order quantities, with a clear empty state before sales exist
- Customer-friendly homepage footer with quick links and simulated-payment disclosure
- Continuous footer ticker with location link and a reduced-motion static fallback

Simulated payment is for demonstration only. It does not collect card data, connect to a payment provider, or charge money.

## Database design

The database contains these tables:

| Table | Purpose |
|---|---|
| `users` | Customer and administrator accounts and roles |
| `categories` | Product categories |
| `products` | Product descriptions, prices, image filenames, and stock |
| `product_images` | Additional product gallery photos and source credits |
| `cart` | One cart per user |
| `cart_items` | Products and quantities in carts |
| `orders` | Customer shipping details, order total, and status |
| `order_items` | Product snapshots and quantities for each order |
| `payments` | Cash-on-delivery or simulated payment records |

InnoDB foreign keys link products to categories and gallery photos, carts to users, cart items to carts/products, orders to users, order items to orders/products, and payments to orders.

## Verification results

| Check | Result |
|---|---|
| PHP syntax for all 19 project PHP files | Passed |
| Public/admin page smoke test | All 13 tested routes returned HTTP 200 |
| Product catalogue images | All 183 primary and gallery image files exist and are referenced by product records |
| Product detail photo gallery | All 61 products have three photos; helmet thumbnails and Pexels attribution were interaction-tested |
| Product and category CRUD through admin routes | Database-tested; temporary rows removed |
| Dashboard statistics | Matched live database: 61 products, 0 customers, 0 orders, Rs. 0.00 revenue, 0 low-stock products |
| Dashboard recent orders and low-stock empty states | Displayed correctly with no matching records |
| Order listing and item/customer details | Temporary database-backed order rendered |
| Order status update | `pending` to `processing` persisted and rendered |
| Payment record display | Temporary simulated-payment record rendered |
| Invalid CSRF token | Rejected; order status remained unchanged |
| Unauthenticated admin access | Protected pages redirected to admin login |
| Customer login CSRF token | Token rendered; request without token rejected |
| Foreign-key constraints | Eight live database relationships confirmed |
| Product image URLs | All six returned HTTP 200 |
| Product image sizing | All loaded; CSS `object-fit: contain` preserves image proportions |
| Homepage carousel | All three slides rendered; next-slide control advanced to electronics |
| Homepage hero banner | Supplied GIF animates and links to Electronics; reduced-motion preference switches to a static image |
| Homepage featured products/categories | Four featured products and five category links rendered from the database |
| Homepage best sellers | Ranked from order quantities; empty state displayed correctly with no completed sales |
| Category navigation | Category links opened filtered products; invalid category returned 404 |
| Homepage palette and footer | Warm cream, gold, and charcoal styling; footer discloses simulated payments |
| Homepage mobile layout | No horizontal overflow; product cards stack on narrow viewports |
| Admin dashboard mobile layout | No horizontal overflow; dashboard sections stack on narrow viewports |
| Desktop catalogue | Six product cards displayed in three columns |
| Mobile catalogue | Six cards stacked in one column with no horizontal overflow |
| Mobile product actions | View Details opened the correct product; Add to Cart added the item; Remove emptied the cart |
| Test-data cleanup | Cart, cart items, orders, and payments returned to zero |

Cart and checkout flows were reported as passed in the prior project handoff; they were not re-run as part of this final responsive pass. The current clean database contains no orders or payment records, so the saved order/payment admin screenshots show their empty states. Their populated views and order update were verified with temporary records before cleanup.

## Security checks

- Admin pages re-check the account role against the database.
- Customer login, cart/checkout, and state-changing admin forms use CSRF tokens.
- User-controlled SQL values use prepared statements.
- Form actions validate identifiers, quantities, prices, filenames, and allowed order statuses.
- Foreign keys protect related catalogue, cart, order, and payment records.
- The SQL setup includes an academic demo administrator. Change or remove the demo credentials before exposing the application beyond a local assignment environment.

## Screenshot evidence

### Final submission screenshots

![Homepage with slider and featured products](screenshots/submission-homepage.png)

![Product catalogue](screenshots/submission-products.png)

![Product details](screenshots/submission-product-details.png)

![Customer registration](screenshots/submission-registration.png)

![Customer login](screenshots/submission-login.png)

![Empty shopping cart](screenshots/submission-empty-cart.png)

![Admin dashboard](screenshots/submission-admin-dashboard.png)

![Admin product management](screenshots/submission-admin-products.png)

![Admin category management](screenshots/submission-admin-categories.png)

No checkout confirmation screenshot is included because the current database has no orders; temporary test orders were cleaned up after verification.

The current database export is `database/shopease_db_export.sql`.
