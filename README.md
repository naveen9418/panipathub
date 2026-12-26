# PanipatHub.in — XAMPP Demo Store

This is a PHP 8 + MySQL ecommerce project. It uses a custom PHP storefront with a Flipkart-inspired marketplace layout and PanipatHub's navy/orange historical brand identity. It is **not a WordPress/Astra installation**; the visual styling is Astra-inspired while preserving the uploaded PHP application.

## Install on XAMPP (Windows)

1. Start **Apache** and **MySQL** from XAMPP Control Panel.
2. Extract this folder to `C:\xampp\htdocs\panipathub`.
3. Open `http://localhost/panipathub/setup.php`.
4. On the first screen, enter the MySQL user (usually `root`) and password (usually blank on a fresh XAMPP install), then click **Connect**.
5. Click **Install or repair** to create the database tables and categories.
6. Click **Add demo products to all categories** to load 44 sample products with images, product specifications and two gallery images per product.
7. Create the admin account on the same setup screen.
8. Open `http://localhost/panipathub/` to view the storefront.
9. Open `http://localhost/panipathub/admin/login.php` to manage categories, products and orders.

If setup does not load, ensure Apache's `mod_rewrite` is enabled and `AllowOverride All` is configured for `htdocs`. The included `.htaccess` routes the project root to the `public` directory.

## Included demo catalogue

- 12 main categories and 10 subcategories (22 total).
- 44 sample products across all categories.
- Product descriptions, indicative sample prices, stock, warranty notes and specifications.
- 88 locally stored original WebP demo product/gallery illustrations plus 22 category images and hero artwork; product pages show a gallery. These are illustrative dummy visuals, not manufacturer photographs.
- Search, category/subcategory navigation, brand, minimum/maximum price, condition and in-stock filters, price sorting, cart, customer registration/login, COD checkout and order history.
- Admin login, product/category management and order management.

## Important

All product names, prices, inventory, warranty notes and specifications are **dummy testing data**. They are not verified offers and must be replaced/confirmed before accepting real orders. Online payment gateway, shipping API, full wishlist, reviews/Q&A, coupon management, returns workflow and advanced analytics are not configured in this local demo. Never publish the setup wizard on a production server; remove or restrict `public/setup.php` and demo seeding tools before launch.
