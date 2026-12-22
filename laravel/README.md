# Vaishali Book Centre: Laravel app

The working website. The static design reference stays in `../html` and is not changed by this app.

## Requirements

- PHP 8.3+ with pdo_mysql, mbstring, xml, curl, zip, gd or imagick
- Composer 2
- MySQL 8 (or MariaDB 10.6+)
- Node 20+ only to build the admin CSS/JS (can be done on your machine, not the server)

## Local setup

```bash
cd laravel
composer install
cp .env.example .env
php artisan key:generate
# set DB_DATABASE / DB_USERNAME / DB_PASSWORD in .env, create the database
php artisan migrate --seed      # --seed adds demo data, local only
php artisan storage:link        # makes uploaded images public
php artisan theme:publish       # copies ../html libs, assets and media into public/theme
npm install && npm run build    # admin panel styles
php artisan serve
```

Demo accounts from the seeder (password `password`, local only):

| Role | Email | Can do |
|---|---|---|
| Owner (main admin) | owner@example.com | Everything, including approving designs |
| Designer | designer@example.com | Own designs only; submit for review |
| Box manager | boxes@example.com | Boxes, box categories, enquiries |
| Jeweller | jeweller@example.com | Dashboard only for now |

Run the tests with `php artisan test` (uses in-memory SQLite, no MySQL needed).

## What is where

| Area | URL | Code |
|---|---|---|
| Box catalogue (public) | `/boxes`, `/boxes/{slug}` | `app/Http/Controllers/Site` |
| Box enquiry form (public) | POST `/boxes/{slug}/enquiry` | `Site\EnquiryController`, `App\Mail\EnquiryReceived` |
| Admin: designs | `/admin/designs` | `Admin\DesignController`, `Admin\DesignReviewController` |
| Admin: boxes | `/admin/boxes` | `Admin\BoxController` |
| Admin: categories | `/admin/categories` | `Admin\CategoryController` |
| Admin: enquiries | `/admin/enquiries` | `Admin\EnquiryController` |
| Role rules | | `app/Policies`, `app/Http/Middleware/EnsureUserHasRole.php` |

Roles live in `users.role` (`App\Enums\Role`). The `role:` middleware guards whole sections; the policies check every record, for example a designer can only see and edit their own designs, only while they are draft or rejected, and can never approve.

Public pages reuse the header, footer and styles of `html/jewellery-packaging-boxes.html` (`resources/views/partials/site`, `public/css/site.css`). When the frontend team changes the shared header or footer, update those partials and run `php artisan theme:publish` again.

## Settings

| .env key | Purpose |
|---|---|
| `ENQUIRY_NOTIFY_EMAIL` | Where new box enquiries are emailed. Empty = only stored. |
| `MAIL_*` | SMTP details from the hosting provider |

## Shared hosting notes

- Point the domain's web root at `laravel/public`. If the host does not allow that, ask before moving files around.
- Build assets locally (`npm run build`) and upload `public/build`; Node is not needed on the server.
- Run `php artisan theme:publish` locally and upload `public/theme` if the server has no access to `../html`.
- If `storage:link` is not allowed, ask the host to create the symlink `public/storage -> storage/app/public`.
- Enquiry emails are sent straight away, so no queue worker is needed.

## Not built yet (TODOs in code)

- Home page and the public design catalogue (approved designs, watermarked previews)
- Original design files on private storage, checkout, verified payments, protected downloads
- Memberships, commissions, payouts and reports
- Enquiry CSV export, SMS alerts, designer review emails
- Porting the other HTML pages (about, contact, policies); unported header links point to `#`
