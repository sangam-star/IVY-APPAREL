# Ivy Apparel - E-Commerce Platform

A PHP/MySQL e-commerce platform for ladies' fashion with RBAC, OTP authentication, eSewa payment gateway, and an admin panel.

## Project Structure

```
ecommerce-5th/
├── public/              # Web root (browser-accessible)
│   ├── index.php        # Frontend homepage
│   ├── login.php        # OTP-based login
│   ├── shop.php         # Product listing
│   ├── cart.php         # Shopping cart
│   └── admin/           # Admin panel
│       ├── index.php    # Admin dashboard
│       ├── login.php    # Two-factor admin login
│       └── pages/       # CRUD management pages
├── app/                 # Backend (not directly accessible)
│   ├── config/          # DB, mail, eSewa, security config
│   ├── includes/        # Functions, validation, OTP, templates
│   └── database/        # SQL schema
├── .env                 # Environment variables
└── .env.example         # Environment template
```

## Requirements

- PHP 8.0+
- MySQL 5.7+ / MariaDB 10.3+
- Apache with mod_rewrite or XAMPP/WAMP
- Composer (optional, for PHPMailer)

## Setup

1. **Clone or copy** files to your web root (e.g., `C:\xampp\htdocs\ecommerce-5th`)

2. **Create the database** - Import `app/database/ivy_apparel.sql` into phpMyAdmin or MySQL CLI

3. **Configure environment** - Copy `.env.example` to `.env` and update:

   ```bash
   cp .env.example .env
   ```

   Edit `.env` with your settings:
   - Database credentials
   - Site URLs (update domain/path if different)
   - SMTP mail credentials (Gmail App Password recommended)
   - eSewa merchant credentials (test keys provided)

4. **Install PHPMailer** (recommended for email):

   ```bash
   composer require phpmailer/phpmailer
   ```

   If Composer is unavailable, the system falls back to PHP's native `mail()`.

5. **Access the site:**

   | URL | Description |
   |-----|-------------|
   | `http://localhost/ecommerce-5th/` | Redirects to frontend |
   | `http://localhost/ecommerce-5th/public/` | Frontend homepage |
   | `http://localhost/ecommerce-5th/public/admin/` | Admin panel |

## Default Credentials

| Role | Email | Password |
|------|-------|----------|
| Superadmin | admin@ivyapparel.com | Admin@123456 |
| Customer | customer@ivyapparel.com | Admin@123456 |

- OTP is sent via email (never displayed on screen)
- eSewa test: ID `9806800001`, password `demo`, OTP `123456`

## Features

- **Two-step OTP login** - Email-based OTP with SHA-256 hashed storage, rate limiting, and cooldown
- **RBAC** - Superadmin and admin roles with permission-based access
- **Force logout** - AJAX polling detects blocked/deleted accounts and destroys sessions in real time
- **eSewa payment** - HMAC-SHA256 signature verification with transaction status API check
- **Validation** - Frontend + backend validation on all forms
- **CSRF protection** - Token-based on all POST requests
- **Rate limiting** - Per-IP and per-action limits
- **Activity logging** - Admin and user activity trails
- **Security** - Input sanitization, SQL injection detection, XSS prevention, secure cookies

## Troubleshooting

- **"Database connection failed"** - Check `DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME` in `.env`
- **OTP not received** - Verify `MAIL_USERNAME`/`MAIL_PASSWORD` in `.env`; check spam folder
- **eSewa payment fails** - Ensure `ESEWA_MERCHANT_ID` and `ESEWA_SECRET_KEY` are correct; test mode uses RC URLs
- **Blank page** - Set `APP_DEBUG=true` in `.env` to see error details
