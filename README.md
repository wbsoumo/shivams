# Shivam's Mobile Accessories — E-Commerce & Product Ordering Platform

A complete **PHP Laravel + MySQL** storefront and **AdminLTE 3** backend built for **Shivam's** mobile accessories retail and wholesale ordering.

## Key Features
- **Responsive Storefront (`/`):** Shivam's red, white & purple branding with mobile drawer, live product search, hero banner carousel, Retailer/Wholesaler CTA, Order Now CTA, Shop by Category grid, New Launches banner, Featured Products, Instagram Reels-style Video Showcase, Service Benefits strip, Footer contact info, and Floating WhatsApp & Instagram icons.
- **Price Access & Customer Control:** Visitors and unapproved accounts cannot view prices by default (`approved_only` mode). Customers can register with **email or mobile number + password**, request price access, and still place orders without online payment. Admin can toggle **Price Access ON/OFF** and **Active/Blocked** per customer.
- **Order Submission & Automatic PDFs:** Customers submit orders without online payment. Each order automatically generates a downloadable **Order PDF** (`barryvdh/laravel-dompdf`) accessible to both customer and admin. Admin manages statuses (`Pending`, `Confirmed`, `Processing`, `Dispatched`, `Delivered`, `Completed`, `Cancelled`).
- **Bulk Excel/CSV Import, Pending Review & Rollback:** Upload `.xlsx`, `.xls`, or `.csv` files (`phpoffice/phpspreadsheet`). Detects missing SKU, duplicate SKU, and invalid prices before staging into **Pending Review** with Old vs New value comparisons. Approving updates live products and saves a backup snapshot in `product_update_logs` supporting one-click **Batch Rollback**.
- **Website Content CMS (AdminLTE 3):** Manage products, categories, hero banners, homepage section visibility & ordering, reels, wholesale inquiries, contact info, WhatsApp/Instagram links, and global price visibility settings.

---

## Default Local Seeded Accounts
> Change the admin password immediately after deploying to production.

| Role | Login (Email / Mobile) | Password | Notes |
|---|---|---|---|
| **Admin** | `admin@shivams.in` / `9876543210` | `Admin@1234` | Full AdminLTE 3 access (`/admin`) |
| **Approved Retailer** | `retailer@shivams.in` / `9811111111` | `Password@123` | `price_access = true` (sees wholesale prices) |
| **Pending Dealer** | `dealer@shivams.in` / `9822222222` | `Password@123` | `price_access = false` (price hidden until approved) |

---

## Local Setup (macOS / Linux / Windows)
1. Ensure **PHP 8.2+**, **Composer**, and **MySQL / MariaDB** are installed.
2. Copy `.env.example` to `.env` (already configured locally if using the local `.env`) and set your MySQL credentials:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=shivams_db
   DB_USERNAME=your_mysql_user
   DB_PASSWORD=your_mysql_password
   ```
3. Install PHP dependencies and generate app key:
   ```sh
   composer install
   php artisan key:generate
   ```
4. Run migrations and seeders:
   ```sh
   php artisan migrate --seed
   ```
5. Start the local server:
   ```sh
   php artisan serve
   ```
   - Storefront: `http://127.0.0.1:8000`
   - Admin Panel: `http://127.0.0.1:8000/admin`

> Note: All AdminLTE 3, Bootstrap, FontAwesome, and jQuery assets are pre-bundled inside `public/vendor/`, and admin uploads are stored directly in `public/uploads/` — **no Node.js build step or `storage:link` symlink is required** in production!

---

## Pushing to GitHub & Deploying via cPanel Git Version Control

### 1. Push Local Project to GitHub
```sh
git init
git add .
git commit -m "Initial Shivam's Mobile Accessories e-commerce platform"
git branch -M main
git remote add origin https://github.com/YOUR_USERNAME/shivams-ecommerce.git
git push -u origin main
```

### 2. Pull via Hostinger / cPanel Git Auto-Deploy & One-Click DB Import
1. In **Hostinger / cPanel -> Databases**, create your MySQL/MariaDB database & user (`shivamsg1_shivam` on `localhost`).
2. Connect **Git Auto-Deploy** to `https://github.com/wbsoumo/shivams.git` (`main` branch).
3. If your host does not run `composer install` automatically during Git deploy, run once in hosting Terminal:
   ```sh
   composer install --no-dev --optimize-autoloader
   ```
4. Open the **One-Click Database Import** link in your browser:
   - `https://shivamsglobe.com/setup-db` (or `https://shivamsglobe.com/setup-db.php`)
   - Enter your MySQL password (host `localhost`, database `shivamsg1_shivam`, user `shivamsg1_shivam` are pre-filled) and click **Import Database & Configure in One Click**.
   - This automatically imports `database/shivams_db.sql`, generates `.env` with a fresh `APP_KEY`, and locks the installer (`storage/app/db_installed.lock`).

---

## Running Automated Tests
```sh
php artisan test --compact
```
