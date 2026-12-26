# PanipatHub.in — Full Ecommerce Roadmap

## Target
A responsive, fast Indian ecommerce marketplace for computers, IT hardware, CCTV, networking, refurbished systems and accessories. The UX should feel familiar to users of major marketplaces while retaining PanipatHub's own identity.

## Stack decision (do not silently change)
Current source is PHP 8+ + MySQL + custom PHP routing/includes. Continue on this stack by default. “Astra-inspired” means the visual design language only. Actual Astra is a WordPress theme; using it requires migrating to WordPress + WooCommerce, which is a separate project and must not be mixed into this PHP codebase without approval.

## Phase 0 — Protect and baseline
- Make a dated full backup of source and database before editing.
- Keep current routes and database schema backward compatible; use versioned SQL migrations for changes.
- Copy `.env.example` to `.env` only on the developer's machine/server; never commit or package live secrets.
- Run `php -l` for every PHP file, setup checker, SQL import on a test database and manual smoke tests.
- Create a page/route inventory and mark each item: working, partial, missing, tested.

## Phase 1 — Design system and global shell
- Implement design tokens: navy, orange, white, grey surfaces, typography, spacing, radius, shadows, breakpoints.
- Header: announcement strip, logo, large search with suggestions, account, wishlist, cart count; sticky header on scroll.
- Desktop mega menu with category/subcategory links; mobile drawer/accordion navigation.
- Footer: customer care, policies, categories, contact, social links, newsletter and payment/shipping trust marks.
- Add reusable buttons, badges, cards, breadcrumbs, forms, alerts, modals, skeletons, empty states and toast notifications.
- Use supplied historical logo and PH favicon. Do not redraw or recolour approved brand artwork without permission.

## Phase 2 — Marketplace homepage
- Responsive hero/banner carousel with desktop/mobile images, CTA and admin-managed links.
- Category shortcuts and popular categories.
- Flash deals / offers with honest expiry and price data (no fake countdowns).
- Best sellers, new arrivals, refurbished picks, top brands, recommended products and recently viewed.
- Trust/service strip, newsletter and SEO content block.
- Every homepage section, order, title, visibility and banner must be editable from admin/settings rather than hard-coded.

## Phase 3 — Catalogue, search and discovery
- Category/subcategory landing pages, clean URLs and breadcrumbs.
- Search by product name, SKU, brand, category and relevant attributes; suggestions/autocomplete and no-result suggestions.
- Filters: category, brand, price range, condition, availability, rating, key attributes; sorting by relevance, newest, price and popularity.
- Correct pagination and query-string preservation; mobile filter drawer.
- Product cards: image, name, rating/review count only when real, selling price, MRP/discount only when valid, stock/delivery hint, wishlist and quick add.

## Phase 4 — Product detail pages
- Multi-image gallery with thumbnails and zoom; image fallback and lazy loading.
- Title, SKU, brand, condition, rating/reviews, price, MRP, savings, GST display, stock, warranty and delivery PIN check.
- Highlights, full description, structured specifications, what's in the box, warranty/return policy, seller/support details.
- Add to cart, quantity selector, wishlist, compare, share, recently viewed and related products.
- Customer questions and reviews with verified-purchase rules and admin moderation.

## Phase 5 — Customer accounts and retention
- Register/login/logout, email/phone verification, forgot/reset password and change password.
- Profile, mobile/email, saved multiple addresses and default address.
- Wishlist and compare list.
- Order history, order details, invoice download, status timeline and shipment tracking.
- Cancellation/return/refund request workflow and support contact.
- Consent-based newsletter and notification preferences.

## Phase 6 — Cart, checkout and payments
- Persistent cart for guest and logged-in users; merge guest cart after login.
- Quantity/stock revalidation, coupon validation, shipping estimate, GST breakdown, order summary.
- Address selection/add/edit, PIN serviceability, delivery estimate and shipping method.
- COD first; then integrate one chosen payment gateway (e.g. Razorpay/PayU/Cashfree only after owner chooses and supplies credentials).
- Verify gateway signatures and webhook events server-side; never trust browser success redirect.
- Transaction-safe order creation, stock reservation/decrement, duplicate-submit protection, payment states and failure recovery.
- Generate GST-compliant invoice only after tax/business details are confirmed by owner/accountant.

## Phase 7 — Admin / back office
- Secure admin login with rate limiting, session regeneration, role-based permissions and audit trail.
- Dashboard: revenue, orders, average order value, low stock, pending fulfilment and top products.
- Product CRUD: SKU, slug, brand, category, condition, MRP, selling price, GST, HSN, warranty, descriptions, attributes, multiple images, SEO fields and stock.
- Bulk CSV import/export with validation and preview.
- Category, brand, inventory, banners, homepage sections, coupons, shipping, orders, customers, reviews/questions, returns, settings and reports.
- Order workflow: pending → confirmed → packed → shipped → delivered; cancellation/return/refund with stock reconciliation.
- Admin actions must check permissions and CSRF tokens; log sensitive changes.

## Phase 8 — SEO, speed, accessibility and trust
- Unique title/description, canonical, Open Graph/Twitter metadata for every public page.
- Product, Offer, BreadcrumbList, Organization and WebSite/SearchAction structured data based only on real database values.
- XML sitemap for active categories/products/content; robots.txt; 404/410 and redirects for changed slugs.
- Optimized WebP/AVIF images, responsive `srcset`, lazy loading below fold, explicit dimensions, caching and compression.
- Core Web Vitals, keyboard navigation, contrast, labels, alt text and reduced-motion support.
- Privacy, terms, shipping, cancellation/returns, warranty, contact and grievance/customer support pages; publish only verified business details.

## Phase 9 — QA and launch
- Test desktop/tablet/mobile, Chrome/Firefox/Edge/Safari where available.
- Test every public route and admin CRUD flow; registration, login, logout, cart, stock, checkout, COD, payment callbacks, coupon, email, order status, return/refund.
- Security test SQL injection, XSS, CSRF, IDOR/order ownership, upload spoofing, brute force, session fixation and permissions.
- Load test search/listing/product pages and image delivery.
- Production: HTTPS, secure cookies, correct `.htaccess`, database least-privilege user, backups, monitoring, log rotation, staging-to-production deployment and rollback plan.

## Definition of done
A feature is complete only when the UI, server-side validation, database persistence, admin control (where relevant), mobile layout, SEO/accessibility, error/empty/loading states and tests all work. No dead buttons, fake review counts, fake stock, fake ratings, fake delivery promises, fake offers or placeholder payment success.

## Suggested execution order
1. Phase 0 and 1; 2. Phase 2; 3. Phases 3–4; 4. Phase 5; 5. Phase 6 COD then payment; 6. Phase 7; 7. Phase 8; 8. Phase 9. Do not attempt a risky full rewrite in one pass.
