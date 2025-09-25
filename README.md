# E-commerce Product Management System (Vanilla PHP)

## Setup
1. Create database `ecommerce_mt` in MySQL.
2. Import `database.sql`.
3. Configure DB credentials in `includes/config.php`.
4. Place this folder in your web root and set base path in `APP_BASE_URL` (config).
5. Ensure `uploads/` is writable by the web server.

## Admin Login
- URL: `/project/admin/login.php`
- Credentials: `admin / ChangeMe123!` (update the password hash in `database.sql` for production)

## Features Implemented
- Admin authentication (login/logout)
- Admin: Products (CRUD, image upload, bulk activate/deactivate)
- Admin: Categories (CRUD)
- Admin: Orders (list, details, update status)
- Public storefront: home with search and category filter, product detail
- Shopping cart with AJAX (session-based)
- Checkout with order creation and stock decrement
- Email confirmation on order placement (basic mail())
- Advanced: Live search autocomplete, Inventory stock tracking

## Security
- PDO with prepared statements
- CSRF tokens on forms
- Session hardening, secure cookie flags
- Upload validation with MIME type and size checks

## Notes
- No frameworks; uses Bootstrap via CDN and jQuery
- Email sending uses PHP mail(); configure SMTP/sendmail on server
- Replace admin password hash with a new one using `password_hash('YourPass', PASSWORD_DEFAULT)`


