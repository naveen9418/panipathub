PANIPATHUB.IN - FULL COMPUTER & IT E-COMMERCE DEMO
====================================================

This is a complete local-preview PHP/MySQL website package with a Flipkart-inspired
marketplace layout, original PanipatHub branding, local dummy catalogue images,
dynamic category/product data, filters, product detail pages, cart, customer account,
COD checkout, and a basic admin area.

CATALOGUE
---------
- 22 main/subcategory records, each with 10 demo products (220 listings total).
- 220 dummy products across all categories, with brand names, descriptions, sample prices, SKU,
  stock, condition, warranty and technical attributes.
- 440 local product/gallery image assets (10 primary + 10 gallery images per category).
- 22 category images and hero/collection visuals.
- No external image hosting required; image files are included in this ZIP.
- `database/demo_products.json` is the seed source.
- `database/demo_products.csv` is a spreadsheet-friendly catalogue.
- `CATALOGUE_PREVIEW.md` lists the demo catalogue.

XAMPP INSTALLATION
------------------
1. Extract the ZIP.
2. Copy the `panipathub` folder to `C:\xampp\htdocs\`.
3. Open XAMPP Control Panel and start Apache and MySQL.
4. Open: http://localhost/panipathub/setup.php
5. Enter the MySQL username/password. A fresh XAMPP install commonly uses
   username `root` and an empty password; use your actual local settings.
6. Click Connect, then Install or repair.
7. Click Add demo products to all categories.
8. Create an admin account using your own email and a strong password.
9. Open: http://localhost/panipathub/
10. Admin: http://localhost/panipathub/admin/login.php

FEATURES
--------
- Flipkart-inspired responsive header, search, category navigation and homepage.
- 12 main categories and 10 subcategories.
- Category-aware multi-select brand checkbox filters; ticking brands refreshes the product grid.
- Search and filters for category, brand, min/max price, condition and stock.
- Sorting by newest, price low-to-high and price high-to-low.
- Product detail pages with image gallery, description, specs, warranty, stock, sample ratings and feedback.
- Shopping cart, customer registration/login/account, address and order history.
- COD checkout.
- Admin dashboard with product/category/order management.
- robots.txt and dynamic sitemap endpoint.

IMPORTANT LIMITATIONS
---------------------
This is a local demo build. All catalogue records, prices, discounts, inventory,
brands and product specifications are dummy data. Product images are original
illustrative mock-ups, not manufacturer photographs or verified exact models.
Demo ratings and reviews are sample content, not verified customer feedback. Replace them with genuine customer reviews before launch.
Online payment gateway, courier/shipping API, GST invoice workflow, seller
marketplace onboarding, live chat, advanced reviews/ratings, and production
security hardening are not activated. Do not accept real payments or deploy
publicly without further development, testing and security review.

SETUP SAFETY
------------
The setup page is intended for localhost only. Remove or disable setup.php and
demo seeding tools before any public production deployment. Back up an existing
database before replacing it.


MULTI-VENDOR UPDATE: See MULTIVENDOR_IMPLEMENTATION_GUIDE.txt. Run setup.php > Tables and categories > Install or repair once after updating files. Seller registration: /seller/register.php. Seller login: /seller/login.php. Admin seller approvals, product approvals and commission ledger are available from the admin dashboard.


AUTO-APPROVAL + EMAIL: Seller accounts automatically approve 2 minutes after registration (schedule public/cron/auto_approve_sellers.php every minute in Windows Task Scheduler; seller login/dashboard also processes due approvals). New seller registration emails are sent to panipathub24@gmail.com. Configure SMTP credentials in the private .env file using .env.example. Seller product listings remain manually approved by admin.
