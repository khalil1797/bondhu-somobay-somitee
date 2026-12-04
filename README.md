# Smart Samity – Monthly Deposit & Financial Management System

A production-ready cooperative society (Samity) savings, dues, payment verification, accounting, reporting, and WhatsApp notification web application built with **Laravel 13**, **PHP 8.3+**, **Bootstrap 5**, and **MySQL**.

## Default Local Credentials

- **Admin Login:** `admin@bondhusomity.org` / `Admin@12345`
- **Member Login (Sample):** `BSS-001` (or `01711223301` or `karim@bondhusomity.org`) / `Member@123`
- **Self-Setup Demo Member:** `BSS-011` (Visit `/activate-member` to add your mobile number & create your own password)

## Official Payment Accounts (Bondhu Somobay Somitee)

- **Payment Method 01 – Mobile Banking:** bKash / Nagad `01764645093`
- **Payment Method 02 – Bank:** Dutch-Bangla Bank, Account Name: `Yeasin Arafat`, Account No: `2111030541527`

## External Integration Notes

1. **SSLCommerz / bKash / Nagad Online Gateways:**
   - Configure credentials in **Admin → Settings** (stored encrypted in the database) or `.env`.
   - Online payments are verified strictly **server-to-server** via gateway validation APIs / IPN callbacks before updating dues or posting to `fund_transactions`.
   - When `APP_ENV=local` and merchant keys are blank, a dedicated **Local Sandbox Checkout Simulator** lets you test the full online verification flow end-to-end.
2. **Manual bKash / Nagad / Bank Transfers:**
   - Ordinary personal Send Money transfers cannot be auto-verified by an external API; members submit their TrxID/reference and optional screenshot, and Admin reviews/approves them.
3. **Meta WhatsApp Cloud API:**
   - Configure Phone Number ID, Permanent Access Token, and Admin WhatsApp Number in **Admin → Settings**.
   - Notifications are dispatched asynchronously through Laravel Queues (`database` driver) with automatic retry (`3` attempts).

## Production Deployment Checklist

- Set `APP_ENV=production` and `APP_DEBUG=false` in `.env`
- Run `php artisan migrate --force`
- Run `php artisan config:cache && php artisan route:cache && php artisan view:cache`
- Run `php artisan storage:link`
- Keep `php artisan queue:work --tries=3` running under Supervisor / Windows Task Scheduler
- Configure HTTPS (SSL) before enabling live SSLCommerz / bKash / Nagad / Meta webhook URLs
