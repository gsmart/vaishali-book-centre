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
| Home (public) | `/` | `Site\PageController` |
| Catalogue (public) | `/catalogue`, `/catalogue/{slug}` | `Site\CatalogueController` |
| Reviews (logged in; shown once approved) | POST `/reviews/{design or catalogue}/{id}` | `Site\ReviewController` |
| Jewellery designs (public, approved only) | `/designs`, `/designs/{slug}` | `Site\DesignCatalogueController` |
| Contact form (public) | `/contact` | `Site\ContactController` (stored as an enquiry without a box) |
| About, Photography, FAQ (public) | `/about`, `/photography`, `/faq` | `resources/views/site` |
| Box catalogue (public) | `/boxes`, `/boxes/{slug}` | `app/Http/Controllers/Site` |
| Box enquiry form (public) | POST `/boxes/{slug}/enquiry` | `Site\EnquiryController`, `App\Mail\EnquiryReceived` |
| Admin: catalogue, design types (masters), reviews | `/admin/catalogues`, `/admin/design-types`, `/admin/reviews` | `Admin\CatalogueController`, `Admin\DesignTypeController`, `Admin\ReviewController` |
| Admin: trending products on the home page | `/admin/trending` | `Admin\TrendingController` |
| Admin: designs | `/admin/designs` | `Admin\DesignController`, `Admin\DesignReviewController` |
| Admin: boxes | `/admin/boxes` | `Admin\BoxController` |
| Admin: categories | `/admin/categories` | `Admin\CategoryController` |
| Admin: enquiries | `/admin/enquiries` | `Admin\EnquiryController` |
| Role rules | | `app/Policies`, `app/Http/Middleware/EnsureUserHasRole.php` |

Roles live in `users.role` (`App\Enums\Role`). The `role:` middleware guards whole sections; the policies check every record, for example a designer can only see and edit their own designs, only while they are draft or rejected, and can never approve.

Where code goes: controllers only pass the request on and return a page. Validation is in `app/Http/Requests`, work that changes several things in `app/Services` (`ProductSaver`, `TrendingProducts`), queries shared by pages in model scopes (`app/Models/Concerns`), and small helpers in `app/Support` (`Uploads`, `ProductRank`, `Asset`). `App\Enums\ProductType` lists the kinds of product.

The owner picks up to 8 Trending Products for the home page. While none are picked, or all picks are hidden, the home page chooses four by itself.

Designs and catalogues share their images, design types, reviews, detail page (`site/products/detail`) and ranking through `App\Models\Concerns\IsProduct`. Lists show featured items first, then the best score from `App\Support\ProductRank` (most sold + most recent, nudged by reviews). There is no checkout yet, so the owner types the sold count in the admin panel. Lists load 12 items at a time as you scroll (`public/js/site.js`).

The login and register popup is `partials/site/account-popup`, opened from the button at the top right; `/login` and `/register` still work on their own.

Public pages share `layouts/site`, `partials/site` and `public/css/site.css`; styles for a single page are in `public/css/pages`. They come from these files in `../html`: `index2` (home), `page-about`, `jewellery-catalogue-publishing`, `catalogue-1`, `jewellery-packaging-boxes`, `photography`, `ai-brand-videos`, `shop-grid-left` and `shop-details` (designs), `page-contact`, `page-faq`, `page-404`. Old `*.html` addresses redirect to the new ones (`routes/web.php`). When the frontend team changes one of these files, update the matching view and run `php artisan theme:publish` again.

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

- Original design files on private storage, checkout, verified payments, protected downloads
- Memberships, commissions, payouts and reports
- Enquiry CSV export, SMS alerts, designer review emails
- Content for Archive, Social Media, Videography and Subscription (`site/coming-soon` for now)
- AI page: the films, and quarterly and yearly prices
- Real FAQ answers (`/faq` has theme text, is not linked and is marked noindex)
