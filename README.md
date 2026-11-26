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

## Deploying to InfinityFree (free hosting)

1. **Create an account** and a hosting account at infinityfree.com. Note your domain, for example `yourname.infinityfreeapp.com`.
2. **Create the database:** in the control panel open **MySQL Databases**, create a database and note the host (like `sql123.infinityfree.com`), user (like `if0_12345678`), password and full database name (like `if0_12345678_sana`).
3. **Import:** open **phpMyAdmin** from the control panel, click your database in the left list, then **Import** and upload `database/sana_eshop.sql`. No editing is needed.
4. **Edit config before uploading:**
   - `config/database.php`: set `DB_HOST`, `DB_NAME`, `DB_USER` and `DB_PASS` to your live values.
   - `config/config.php`: set `APP_DEBUG` to `false`. Optionally set `APP_URL` to `'https://yourname.infinityfreeapp.com'`. Leave it empty to auto-detect.
5. **Upload by FTP** (FileZilla; the credentials are in the control panel under *FTP Details*). Upload the **contents** of this folder into `htdocs/`. Do not upload the `docs` folder or `database/sana_eshop.sql` if you prefer to keep them private, and make sure `uploads/` and its `.htaccess` files are included.
6. **HTTPS:** in the control panel open **Free SSL Certificates**, request a certificate and install it. Once HTTPS works you can force it by adding this to the top of `htdocs/.htaccess`:
   ```
   RewriteEngine On
   RewriteCond %{HTTPS} off
   RewriteRule ^(.*)$ https://%{HTTP_HOST}/$1 [R=301,L]
   ```
7. Log in as admin and change the default password (Settings).

### Cloudinary image hosting (optional, free)
Without it, uploaded photos are saved on the web server. With it, photos go to Cloudinary and the database stores only the link, which saves hosting space.
1. Create a free account at cloudinary.com and note your **Cloud name** (Dashboard).
2. Go to **Settings → Upload → Upload presets → Add upload preset**. Set **Signing mode** to **Unsigned**, name it (for example `sana_unsigned`) and save. No API key or secret is needed.
3. In `config/config.local.php` on the server add:
   ```php
   define('CLOUDINARY_CLOUD_NAME', 'your-cloud-name');
   define('CLOUDINARY_UPLOAD_PRESET', 'sana_unsigned');
   ```
4. Upload a product photo as a seller. If Cloudinary is unreachable, the app falls back to saving on the server, so nothing breaks.

### Extra demo products
`database/more_products.sql` adds 10 more demo products (ids 13-22) (3 public products in every category). On a fresh install they are already inside `sana_eshop.sql`. On a database that is already imported, import only `more_products.sql`.

**Already-imported live database? Riders and courier delivery:** import the single file `database/delivery_riders.sql` (adds the delivery tables, 4 courier companies and 2 demo riders; safe to run twice).

**Already-imported live database, products and photos:** Import the single file `database/live_update.sql` (adds products 13-22 and the real photos). Safe to run twice.

### Free-hosting advice
- InfinityFree is fine for a school demo. Limits to expect: no outgoing email (the app sends none), a daily hit cap, uploads capped by the host, and occasional short downtime. A *browser security check* page may appear on first visit because of their bot protection, so open the site in a normal browser rather than testing it with scripts.
- The database lives on a separate host, so you cannot connect to it from your PC. Use their phpMyAdmin.
- For a quick **live demo straight from your laptop** (no hosting at all), run XAMPP and share it with a free tunnel such as Cloudflare Tunnel (`cloudflared tunnel --url http://localhost`). Keep your PC on while you present.
- If you outgrow the free tier, an inexpensive shared host with PHP 8 and MySQL runs this app unchanged. Real M-Pesa (Daraja) integration would be the next step and needs HTTPS.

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

## Testing checklist
- [ ] Import the SQL, then open the home page, shop, a product page, a seller shop and creators.
- [ ] Register a customer, log in and out, and confirm a wrong password is rejected.
- [ ] Add items from two sellers to the cart, change quantities and remove one.
- [ ] Check out with M-Pesa, then confirm the order and two seller sub-orders appear for the customer, both sellers and the admin.
- [ ] As each seller: accept, process, mark ready, dispatch (check courier is required) and deliver. Reject another order with a reason and confirm stock returns.
- [ ] As admin: record and confirm an M-Pesa payment (code like `QWE1A2B3CD`) and check the customer sees "confirmed".
- [ ] Review a delivered product. Confirm you cannot review a product you have not received.
- [ ] Submit a seller application with photos, approve it as admin, log in as that seller, add a product, then approve it as admin and see it in the store.
- [ ] Suspend a seller and confirm their products disappear and they cannot log in.
- [ ] Access control: a customer opening `/admin/` gets 403. Seller A cannot open seller B's order or product. A POST without a CSRF token is rejected (419).
- [ ] Upload a `.php` file renamed to `.jpg` and confirm it is rejected.
- [ ] Apply as a rider (Become a rider), approve it as admin (Riders), then check the rider appears at checkout for a customer in the same county but not in another county.
- [ ] Place an order choosing a rider and another choosing a courier: check the delivery fee, the seller order page and the rider dashboard (pick up, then deliver).
- [ ] Resize to a phone width and check the menu drawer, cards, tables and dashboard sidebar.

## Notes
- Demo product pictures: 10 are real photographs from [Unsplash](https://unsplash.com) (free licence, linked from images.unsplash.com); the rest are original generated illustrations in `uploads/products/demo-*.svg`. Sellers upload their own photographs (stored on Cloudinary when configured).
- Bootstrap, Font Awesome and Chart.js are loaded from public CDNs. The system font stack (SF Pro, Inter, Segoe UI) is used with no web-font dependency.
- No real payment gateway is integrated by design. Payments are recorded manually by the administrator.
