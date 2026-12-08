# 10X TeleSAS — Telemarketing CRM & Auto Dialer (SaaS)

Multi-company telemarketing software: Super Admin creates companies and turns features on/off; each company runs its own call center.

**Live:** https://digital.10xgrowth.business

## Roles
- **Super Admin** – companies, plans/expiry, feature switches, login as company admin
- **Admin** – everything inside the company
- **Manager** – only the modules ticked by the Admin (products, leads, orders, courier, users, reports, export, settings, delete)
- **Team Leader** – live agent monitor, call logs & recordings, lead transfer, team report
- **Agent** – dialer: one lead at a time, masked number, one-tap call, status + note, follow-up, WhatsApp, order form

## Main features
- Lead upload from Excel (.xlsx) / CSV / TXT / paste, groups linked to a product, duplicate + blacklist filter, equal split between agents
- Auto dialer (on/off): admin allows it and sets the gap in seconds; agent can turn it on/off, skip, take a break; the next call starts only after the result is saved
- Orders: status tabs, invoice edit with change log, customer risk (previous delivered/returned), bulk status / print / send to Steadfast, auto-send master switch, Steadfast webhook status sync
- Commission wallet: instant (on verify), agent + team leader (on delivered), automatic reversal on return/cancel, withdraw requests, bonus/fine
- Stock: auto deduct on order, restore on cancel/return, low-stock alert

## Tech
Laravel 11, PHP 8.2+, MySQL, Blade + Tailwind (CDN, no build step).

## Install (cPanel, no SSH)
1. Upload the project (with `vendor/` from `composer install --no-dev -o`) to e.g. `~/tele-sas`, point the domain/subdomain document root to `tele-sas/public`.
2. Create a MySQL database + user and write `.env` (copy `.env.example`, set `APP_KEY`, `APP_URL`, `DB_*`, `SUPER_EMAIL`, `SUPER_PASSWORD`, `APP_TIMEZONE=Asia/Dhaka`).
3. Run `php artisan migrate --force && php artisan db:seed --force` (creates the Super Admin), then `config:cache`, `route:cache`, `view:cache`.
4. Steadfast webhook URL is shown in each company's **Settings** page.

Local demo data: `SEED_DEMO=1 php artisan migrate:fresh --seed` (admin@demo.test / agent@demo.test, password `password`).
