# Vaishali Book Centre: Laravel app

The working website. The static design reference stays in `../html` and is not changed by this app.

## Requirements

- PHP 8.3+ with pdo_mysql, mbstring, xml, curl, zip, gd or imagick
- Composer 2
- MySQL 8 (or MariaDB 10.6+)
- Poppler (`pdfinfo`, `pdftoppm`) to prepare digital catalogues; Laravel Cloud has it, on a Mac: `brew install poppler`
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

PHP accepts only small uploads by default. To upload catalogue PDFs locally, start with `PHP_INI_SCAN_DIR=":$PWD/config/php" php artisan serve`.

Demo accounts from the seeder (password `password`, local only):

| Role | Email | Can do |
|---|---|---|
| Owner (main admin) | owner@example.com | Everything, including approving designs |
| Designer | designer@example.com | Own designs only; submit for review |
| Staff | boxes@example.com | Boxes, box categories, enquiries (areas ticked by the owner) |
| Jeweller | jeweller@example.com | My Account: library, orders, design requests |

Run the tests with `php artisan test` (uses in-memory SQLite, no MySQL needed).

## What is where

| Area | URL | Code |
|---|---|---|
| Home (public) | `/` | `Site\PageController` |
| Catalogue (public) | `/catalogue`, `/catalogue/{slug}` | `Site\CatalogueController` |
| Reviews (logged in; shown once approved) | POST `/reviews/{design or catalogue}/{id}` | `Site\ReviewController` |
| Designers' Gallery (public, behind a feature switch) | `/designers`, `/designers/{slug}` | `Site\DesignerController` |
| Custom Design Studio (public, behind a feature switch) | `/design-studio` | `Site\DesignStudioController` |
| A customer's design request (secret link) | `/requests/{token}` | `Site\RequestTrackingController` |
| Jewellery designs (public, approved only) | `/designs`, `/designs/{slug}` | `Site\DesignCatalogueController` |
| Digital catalogues, Archive, plans (public, behind a feature switch) | `/digital`, `/archive`, `/subscription` | `Site\DigitalTitleController` |
| Online reader | `/read/{slug}`, `/read/{slug}/pages/{n}` | `Site\ReaderController`, `public/js/reader.js` |
| My Account, orders, payment simulator | `/account`, `/account/orders/{id}` | `Site\AccountController`, `Site\OrderController` |
| Contact form (public) | `/contact` | `Site\ContactController` (stored as an enquiry without a box) |
| About, Photography, FAQ (public) | `/about`, `/photography`, `/faq` | `resources/views/site` |
| Box catalogue (public) | `/boxes`, `/boxes/{slug}` | `app/Http/Controllers/Site` |
| Box enquiry form (public) | POST `/boxes/{slug}/enquiry` | `Site\EnquiryController`, `App\Mail\EnquiryReceived` |
| Admin: catalogue, design types (masters), reviews | `/admin/catalogues`, `/admin/design-types`, `/admin/reviews` | `Admin\CatalogueController`, `Admin\DesignTypeController`, `Admin\ReviewController` |
| Admin: trending products on the home page | `/admin/trending` | `Admin\TrendingController` |
| Admin: designer profiles | `/admin/designers` | `Admin\DesignerProfileController`, `Admin\DesignerReviewController` |
| Admin: design requests, and "My jobs" for designers | `/admin/requests` | `Admin\DesignRequestController`, `Admin\RequestStepController`, `Admin\Request*Controller` |
| Admin: digital catalogues | `/admin/digital-titles` | `Admin\DigitalTitleController` |
| Admin: orders, access, plans | `/admin/orders`, `/admin/access`, `/admin/plans` | `Admin\OrderController`, `Admin\AccessGrantController`, `Admin\AccessPlanController` |
| Admin: payment settings (owner) | `/admin/payment-settings` | `Admin\PaymentSettingsController` |
| Admin: designs | `/admin/designs` | `Admin\DesignController`, `Admin\DesignReviewController` |
| Admin: boxes | `/admin/boxes` | `Admin\BoxController` |
| Admin: categories | `/admin/categories` | `Admin\CategoryController` |
| Admin: enquiries | `/admin/enquiries` | `Admin\EnquiryController` |
| Admin: people | `/admin/users` | `Admin\UserController`, `Admin\UserAccessController` |
| Admin: features, outbox, activity log (owner) | `/admin/features`, `/admin/outbox`, `/admin/activity` | `Admin\FeatureController`, `Admin\OutboxController`, `Admin\ActivityController` |
| Role rules | | `app/Policies`, `app/Http/Middleware/EnsureUserHasRole.php` |

There are four kinds of account (`App\Enums\Role`): owner, staff, designer and jeweller (customer). Staff see only the areas the owner ticks (`App\Enums\Permission`, `users.permissions`). The `permission:` and `role:` middleware guard whole sections; the policies check every record, for example a designer can only see and edit their own designs, only while they are draft or rejected, and can never approve.

People: `App\Services\Accounts` creates, changes and suspends accounts and makes password links (3 days, `invitations` broker). Nobody sets a password for someone else. Suspended accounts are logged out by `EnsureAccountIsActive`.

Designers: every designer account has a profile (`App\Models\DesignerProfile`). Its columns are the working copy and `published` is the approved copy, the only one the public pages read. `App\Services\DesignerProfiles` holds the steps: send, take back, approve, ask for changes, reject, take off the site. A designer's designs are public only while their profile is. Demo designers (`php artisan db:seed --class=DemoDesignersSeeder`) are shown to the team only.

Design and portfolio photos are stored only as small watermarked copies (`App\Support\PreviewImage`). The original is not kept.

Design requests: `App\Services\DesignRequests` holds every step (quote, accept, start, show, changes, approve, release, settle) and checks the current status on a locked row. The customer needs no account: the secret link is their key. Customer and designer never see each other's name, contact details, files or messages; `admin/requests/job.blade.php` is the designer's view. `App\Services\Payments` only writes down money received elsewhere.

Orders: `App\Services\Orders` holds every step (place, paid, failed, cancel, refund) on locked rows; a paid order opens one `AccessGrant` until a date, and a renewal starts when the current one ends. `App\Services\Library` decides who may read or see what. How customers pay is chosen in Admin > Payments (`App\Enums\PaymentDriver`): directly to VBC, or a simulator that only the team gets in production. For a real provider, add a case and a class that implements `App\Services\Payment\PaymentGateway`; it must check the payment on the server before calling `Orders::markPaid()`.

Online reading: the PDF is private and never sent. `App\Services\TitlePages` turns it into pictures with the VBC mark, a few pages per request while the edit page is open, so no queue is needed. `Site\ReaderController` checks the access again for every page and adds the reader's account code. Limits are in `config/vbc.php` (`reader`). A title shows only when it is switched on, its rights are confirmed and all pages are ready. Screenshots cannot be prevented.

Private files (catalogue PDFs and pages, references, designs, final files) are on the disk named in `PRIVATE_DISK` and are only served by controllers. **On Laravel Cloud, connect a private bucket and set `PRIVATE_DISK` before switching the Custom Design Studio or Digital catalogues on**, because the server's own disk is emptied at every deploy.

Adding a feature: add a case to `App\Enums\Feature`, put `feature:<name>` on its routes and one line in `App\Support\AdminMenu`. The owner then sets it to Off, Coming soon, Test (team only) or Live in Admin > Features. `FEATURES_OFF` on the server always wins. Other settings are read and written with `App\Support\Settings`. Use `App\Models\Activity::record()` for anything the owner may want to look up later.

Email: every email is stored by `App\Services\Outbox` and then sent with `MAIL_MAILER`. With `log` nothing is sent and emails wait in Admin > Outbox.

Where code goes: controllers only pass the request on and return a page. Validation is in `app/Http/Requests`, work that changes several things in `app/Services` (`ProductSaver`, `TrendingProducts`), queries shared by pages in model scopes (`app/Models/Concerns`), and small helpers in `app/Support` (`Uploads`, `ProductRank`, `Asset`). `App\Enums\ProductType` lists the kinds of product.

The owner picks up to 8 Trending Products for the home page. While none are picked, or all picks are hidden, the home page chooses four by itself.

Designs and catalogues share their images, design types, reviews, detail page (`site/products/detail`) and ranking through `App\Models\Concerns\IsProduct`. Lists show featured items first, then the best score from `App\Support\ProductRank` (most sold + most recent, nudged by reviews). There is no checkout yet, so the owner types the sold count in the admin panel. Lists load 12 items at a time as you scroll (`public/js/site.js`).

The login and register popup is `partials/site/account-popup`, opened from the button at the top right and is for customers. Each kind of user has a login page (`App\Enums\LoginArea`): `/login` for customers, `/designer/login` for designers and `/team/login` for the owner and staff. A page lets in only its own accounts and names the right page to anyone else.

Public pages share `layouts/site`, `partials/site` and `public/css/site.css`; styles for a single page are in `public/css/pages`. They come from these files in `../html`: `index2` (home), `page-about`, `jewellery-catalogue-publishing`, `catalogue-1`, `jewellery-packaging-boxes`, `photography`, `ai-brand-videos`, `shop-grid-left` and `shop-details` (designs), `page-contact`, `page-faq`, `page-404`. Old `*.html` addresses redirect to the new ones (`routes/web.php`). When the frontend team changes one of these files, update the matching view and run `php artisan theme:publish` again.

## Settings

| .env key | Purpose |
|---|---|
| `PRIVATE_DISK` | Disk for private files. `local` on a normal server, a private bucket on Laravel Cloud. |
| `POPPLER_PATH` | Folder of `pdfinfo` and `pdftoppm`, only if they are not found by themselves |
| `ENQUIRY_NOTIFY_EMAIL` | Where new box enquiries are emailed. Empty = only stored. |
| `MAIL_*` | Mail account. `MAIL_MAILER=log` sends nothing: emails wait in the Outbox |
| `FEATURES_OFF` | Kill switch, e.g. `reviews,email` |

## Shared hosting notes

- Point the domain's web root at `laravel/public`. If the host does not allow that, ask before moving files around.
- Build assets locally (`npm run build`) and upload `public/build`; Node is not needed on the server.
- Run `php artisan theme:publish` locally and upload `public/theme` if the server has no access to `../html`.
- If `storage:link` is not allowed, ask the host to create the symlink `public/storage -> storage/app/public`.
- Enquiry emails are sent straight away, so no queue worker is needed.

## Not built yet (TODOs in code)

- Razorpay, selling design files with protected downloads, exclusive designs marked as sold
- Limits on shared logins, payouts and reports
- Enquiry CSV export, SMS alerts, designer review emails
- Content for Social Media and Videography (`site/coming-soon` for now)
- AI page: the films, and quarterly and yearly prices
- Real FAQ answers (`/faq` has theme text, is not linked and is marked noindex)
