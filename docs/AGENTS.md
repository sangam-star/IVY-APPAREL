# AGENTS.md — Project Conventions

## PHP executable
C:\xampp\php\php.exe (not in PATH, use full path)

## Test commands
### PHP syntax check (all files)
Get-ChildItem -Recurse -Filter *.php | ForEach-Object { C:\xampp\php\php.exe -l $_.FullName }

### Integration test (customer flow, cart, checkout, wishlist, etc.)
C:\xampp\php\php.exe tests\CustomerFlowTest.php

### HTTP page tests (check frontend+admin pages for PHP errors)
test-pages.ps1 (PowerShell script using Invoke-WebRequest)

## Project structure
- public/ — webroot (browser-accessible: index.php, login.php, admin/, assets/)
- app/ — private backend (config/, helpers/, views/, controllers/, models/, middleware/, services/)
- app/helpers/ — functions.php, validation.php, otp.php, nepal-address.php
- app/views/ — header.php, footer.php, navbar.php
- app/views/admin/ — admin header.php, footer.php
- app/middleware/ — Auth.php (auth_check), AdminAuth.php
- storage/ — logs/, cache/, sessions/
- .env at root — all environment config (DB, mail, eSewa, site URLs)
- .env loaded by app/config/database.php via simple loadEnv() — no external deps

## Routing
- Frontend pages in public/ directory
- Admin pages in public/admin/ directory
- Admin login: public/admin/login.php (two-step: password → OTP → verify)
- Admin auth check at top of each admin page: requireAdmin() or requireSuperadmin()

## Auth flow
- Frontend login: email → OTP to email → verify OTP → session
- Admin login: email + password → OTP to email → verify OTP → admin session
- OTP functions in app/helpers/otp.php
- Mail sending in app/config/mail.php (SMTP via Gmail App Password)

## Database
- MySQL via PDO ($pdo global)
- DB name: ivy_apparel
- Tables: users, admins, products, categories, cart, orders, order_items, reviews, coupons, otp_verifications, wishlist, etc.

## Coding conventions
- PHP 8.1+, no external libraries
- All config read from getenv('VAR') with fallback defaults, never hardcoded
- require_once paths use __DIR__ for relative resolution
- Session start guarded: session_status() === PHP_SESSION_NONE
- CSRF via csrfField() / validateCSRFToken() / requireCSRF()
- AJAX detection: X-Requested-With header OR $_POST['action'] === 'ajax_add'

## Common pitfalls
- fetch() doesn't send X-Requested-With; use action=ajax_add fallback
- OTP hashed with SHA256 in otp_verifications table (cannot read from DB)
- eSewa signature function in app/config/esewa.php only (not duplicated in functions.php)
- formatPrice returns 'RS X.xx' (Nepalese Rupee), not '$X.xx'
- getAverageRating() returns array ['avg_rating', 'total'], not scalar
