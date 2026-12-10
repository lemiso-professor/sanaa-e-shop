# Sana E-Shop

**Discover Kenyan Creativity. Shop Without Borders.**
A multi-vendor marketplace for Kenyan creators, built with plain PHP 8, MySQL (PDO), Bootstrap 5, Font Awesome and vanilla JavaScript. It has no framework, no Composer and no build step. It runs on XAMPP and on ordinary shared hosting such as InfinityFree.

## Default logins (change before going live)

| Role | Email | Password |
|---|---|---|
| Administrator | admin@sanaaeshop.co.ke | `Admin@12345` |
| Seller (demo shops) | wanjiku@ / otieno@ / zawadi@sanaaeshop.co.ke | `Seller@12345` |
| Pending applicant | pending@sanaaeshop.co.ke | `Seller@12345` |
| Riders (demo) | rider1@ / rider2@sanaaeshop.co.ke | `Rider@12345` |
| Customer | customer@sanaaeshop.co.ke | `Customer@12345` |

**Change the admin credentials:** log in as admin, then go to **Settings → Admin login & password**. You can change the name, email and password there. A warning banner shows until the default password is changed. Passwords are stored with `password_hash()`. Before going live, also delete or change the demo seller and customer accounts.

## Local setup (XAMPP)

1. Install XAMPP and open the **XAMPP Control Panel**. Start **Apache** and **MySQL**.
2. Copy this folder to `C:\xampp\htdocs\sana-eshop` (any folder name works; the URL base is detected automatically).
3. Open `http://localhost/phpmyadmin`, create an empty database named `sana_eshop` (collation `utf8mb4_unicode_ci`), select it, then **Import** `database/sana_eshop.sql`.
4. Check `config/database.php`. The defaults (`localhost`, `root`, empty password, `sana_eshop`) work for XAMPP.
5. Open `http://localhost/sana-eshop/`.

### Extra demo products
`database/more_products.sql` adds 10 more demo products (ids 13-22) (3 public products in every category). On a fresh install they are already inside `sana_eshop.sql`. On a database that is already imported, import only `more_products.sql`.

**Already-imported live database? Riders and courier delivery:** import the single file `database/delivery_riders.sql` (adds the delivery tables, 4 courier companies and 2 demo riders; safe to run twice).

**Already-imported live database, products and photos:** Import the single file `database/live_update.sql` (adds products 13-22 and the real photos). Safe to run twice.


## Project structure

```
index.php, products.php, product.php, shop.php   public storefront
cart.php, checkout.php, *_action.php             cart, checkout, wishlist, review handlers
login.php, register.php, become-seller.php       authentication and seller application
customer/   account, orders, tracking, wishlist, addresses, profile
seller/     seller dashboard (products, orders, shop settings, application status)
admin/      admin dashboard (applications, sellers, products, categories, orders, payments, reports, settings)
includes/   bootstrap, auth, csrf, cart, orders logic, helpers, header/footer/sidebar components
config/     config.php (app) and database.php (connection), both blocked from the web by .htaccess
assets/     css/style.css (design system), js/app.js, img/
uploads/    products/, shops/, applications/ (script execution blocked)
database/   sana_eshop.sql
```

## Implemented features
- **Roles:** customer, seller and admin, with separate dashboards and server-side role checks on every page.
- **Storefront:** hero and homepage sections, search, category/price filters, sorting, pagination, product pages with gallery, reviews, seller shop pages, creators directory, wishlist and cart (AJAX with toasts).
- **Accounts:** registration with password confirmation, login with throttling, secure logout, profile, password change, multiple shipping addresses, order history with per-seller tracking timeline, and customer cancellation while orders are still unaccepted.
- **Seller application:** form with portfolio images, pending status, admin notification, approve (creates the shop) or reject with a note, status page for applicants, and suspend/reactivate.
- **Seller dashboard:** KPIs, 14-day sales chart, product performance, product CRUD with multiple images, and moderation (new or materially edited products need admin approval). Order workflow: accept, reject with a reason, processing, ready for dispatch, dispatched (courier and tracking required), delivered. Shop logo, banner and details.
- **Admin dashboard:** KPIs and charts, application review, seller management and performance, product moderation (approve, reject, feature, edit, remove), category CRUD, customers (suspend), all orders with status override, manual payment recording and confirmation (M-Pesa and COD), and five filterable reports with CSV export.
- **Multi-vendor checkout:** one parent order, one sub-order per seller, stock re-checked and decremented atomically in a transaction, per-seller shipping fee, and stock restored on rejection or cancellation. A rejected seller's items are removed from the amount due.
- **Delivery and riders:** at checkout the customer chooses standard delivery, a trusted courier company (DHL Express, G4S, Wells Fargo, Posta Kenya, managed by the admin under *Delivery options*) or an approved local rider. Any customer can apply under *Become a rider*; the admin approves applications under *Riders*. Riders see their jobs on a rider dashboard (pick up, mark delivered, cash to collect). Riders with 5 or more completed deliveries, or flagged by the admin, get a *Recommended* badge and are listed first.
- **Reviews:** only customers with a delivered order for the product can review it.
- **Security:** PDO prepared statements, `password_hash`/`password_verify`, CSRF tokens enforced globally on every POST, output escaping, secure session cookies, role and ownership checks, image uploads validated by extension, real MIME type and `getimagesize` with random file names, upload folders that cannot execute scripts, and open-redirect protection.