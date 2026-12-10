# Sanggar Harmoni

A reusable one-page event website for Christmas concerts, Eid halalbihalal, Easter, Independence Day,
anniversaries, and more. The audience opens it on their phones before and during the event as a **digital program
book**: the running order, songs with lyrics and meaning, and profiles of everyone on stage. When needed, guests can
also **pick a seat and book a ticket**, free or paid. All content and styling is managed from the admin panel without
touching code. The layout is built mobile-first, and both the website and the admin panel are available in
**Indonesian and English**.

Built for an event organizer that uses it in production. This public repository uses an invented name, logo, and
sample data; the real organizer's identity is not included.

| Christmas | Eid | Anniversary | Easter |
|---|---|---|---|
| ![Christmas theme](docs/tangkapan/hero-natal.png) | ![Eid theme](docs/tangkapan/hero-lebaran.png) | ![Anniversary theme](docs/tangkapan/hero-anniversary.png) | ![Easter theme](docs/tangkapan/hero-paskah.png) |

| Program | Songs & meaning | Event list |
|---|---|---|
| ![Program](docs/tangkapan/program.png) | ![Songs and meaning](docs/tangkapan/lagu.png) | ![Event list](docs/tangkapan/admin-event.png) |

| Seat picker | E-ticket | Check-in |
|---|---|---|
| ![Seat picker](docs/tangkapan/tiket-pilih-kursi.png) | ![E-ticket](docs/tangkapan/tiket-etiket.png) | ![Check-in](docs/tangkapan/tiket-checkin.png) |

| Admin editor | Theme & colors |
|---|---|
| ![Admin editor](docs/tangkapan/editor.png) | ![Theme and colors](docs/tangkapan/editor-tema.png) |

| Ticket settings and orders | Seat map editor |
|---|---|
| ![Ticket settings](docs/tangkapan/tiket-admin.png) | ![Seat map editor](docs/tangkapan/denah-editor.png) |

## Contents

- [Features](#features)
- [Requirements](#requirements)
- [Installation on Windows with XAMPP](#installation-on-windows-with-xampp)
- [Installation on macOS or Linux](#installation-on-macos-or-linux)
- [Opening the site from a phone](#opening-the-site-from-a-phone)
- [Languages](#languages)
- [Event workflow](#event-workflow)
- [Tickets](#tickets)
- [Forgot password](#forgot-password)
- [Common commands](#common-commands)
- [Deploying to shared hosting](#deploying-to-shared-hosting)
- [Tech stack and architecture](#tech-stack-and-architecture)
- [Troubleshooting](#troubleshooting)
- [Important rules](#important-rules)

## Features

- **Many events, one live**: start from blank, from a template, or by copying an older event. Save as draft,
  preview, publish, and unpublish (the site falls back to "Coming soon").
- **Complete page content**: hero video (MP4 or YouTube) with poster, house rules, program by session, about the
  event, songs and meaning (collapsible lyrics), composers, choir, conductors, soloists, members by voice,
  accompanists, contacts, social media, and sponsors. Sections can be reordered by dragging and hidden.
- **Type it once**: songs and meaning are built from the program, so a piece added, renamed, or removed in the
  program changes there too. Renaming a soloist, conductor, composer, or the choir also updates the program rows that
  mention the name, and the program suggests those names while typing. The date and time text are generated from the
  start time unless written by hand.
- **Rich text** for the about text, profiles, bios, song notes, and house rules (Quill editor): font size, bold,
  italic, underline (Ctrl/Cmd+B, I, U), and left, center, right, or justified alignment per paragraph. The HTML is
  cleaned to an allowlist on the server when saved and loaded, and again in the browser before it is shown.
  Paragraphs without a chosen alignment are justified, with Indonesian syllable hyphenation for phones.
- **7 built-in themes** with SVG ornaments: Christmas gold, Christmas red, Eid emerald, Easter light, Japanese
  anniversary, Independence, and Lunar New Year red. Colors, fonts, ornament, and ornament strength can be changed
  and saved as **My themes**.
- **Tab icon** that follows the theme ornament (star, ketupat, cross, lantern, flag, plum blossom), or your own
  shape, colors, and image.
- **7 event templates**: Messiah Christmas Concert, Christmas Carol Concert, Eid Halalbihalal, Easter Concert,
  Independence Day Concert, Anniversary, and Lunar New Year Celebration.
- **Revision history**: the last 30 saves per event, each one restorable.
- **QR code** for the website address, downloadable as SVG (for print) or PNG.
- **Crop, zoom, and position photos** before uploading, in the frame ratio used on the page (4:5 for people, 16:10
  for the choir, 16:9 or 4:5 for the poster), with a live preview. Photos are compressed to WebP.
- **Single admin account** with username login. **Forgot password** sends a 6-digit code to the account email
  (valid for 15 minutes, resend every minute). The email is set in the Account menu.
- **Tickets and seat selection** (per event, optional): free or paid through Midtrans, guests pick seats on a map and
  receive a QR e-ticket by email. See [Tickets](#tickets).
- **Indonesian and English** with an ID / EN switch on every page. See [Languages](#languages).
- **Themed error pages** (404, 419, 429, 500, 503, plus 4xx/5xx fallbacks).

## Requirements

| Software | Version | Notes |
|---|---|---|
| PHP | 8.2 or newer | XAMPP 8.2 works |
| Composer | 2.x | [getcomposer.org](https://getcomposer.org/download/) |
| MySQL or MariaDB | MySQL 5.7+ or MariaDB 10.3+ | Bundled with XAMPP |
| Git | any | Optional, for cloning and pushing |
| Node.js | not needed | No build step |

PHP extensions:

| Extension | Used for |
|---|---|
| `pdo_mysql` | Database connection |
| `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `filter`, `dom` | Required by Laravel |
| `curl` | Midtrans requests |
| `gd` (with WebP) | Resizing uploads to WebP and making PNG QR codes |
| `fileinfo` | Checking uploaded file types |
| `zip` | Lets Composer unpack packages quickly |

Check what you have with:

```bash
php -v
php -m
composer -V
```

> On XAMPP, open `C:\xampp\php\php.ini` and make sure the lines `extension=gd`, `extension=zip`, and
> `extension=fileinfo` do **not** start with `;`. Restart Apache after editing. The other extensions are on by default.

## Installation on Windows with XAMPP

1. **Install the tools.** Install [XAMPP](https://www.apachefriends.org) with PHP 8.2 or newer, then
   [Composer](https://getcomposer.org/download/) (point the installer to `C:\xampp\php\php.exe`). Optionally install
   [Git](https://git-scm.com/download/win).

2. **Start the services.** Open XAMPP Control Panel and start **Apache** and **MySQL**.

3. **Create the database.** Open `http://localhost/phpmyadmin`, click **New**, name it `sanggar_harmoni`, choose
   collation `utf8mb4_unicode_ci`, then **Create**.

4. **Get the code.** Either extract the project zip, or clone it:

   ```cmd
   git clone https://github.com/evantralala/sanggar-harmoni.git
   cd sanggar-harmoni
   ```

5. **Install dependencies and create the config file.** In the project folder (Command Prompt or PowerShell):

   ```cmd
   composer install
   copy .env.example .env
   php artisan key:generate
   ```

6. **Edit `.env`** for local use. Open it in a text editor and set at least these lines:

   ```env
   APP_NAME="Sanggar Harmoni"
   APP_ENV=local
   APP_DEBUG=true
   APP_URL=http://127.0.0.1:8000
   APP_LOCALE=id

   DB_DATABASE=sanggar_harmoni
   DB_USERNAME=root
   DB_PASSWORD=

   MAIL_MAILER=log

   MIDTRANS_SERVER_KEY=
   MIDTRANS_CLIENT_KEY=
   MIDTRANS_SIGNATURE_KEY=
   MIDTRANS_PRODUCTION=false

   ADMIN_USERNAME=admin
   ADMIN_EMAIL=you@example.com
   ADMIN_PASSWORD=a-local-password-of-8-or-more-characters
   ```

   XAMPP's MySQL user `root` has an empty password by default, so leave `DB_PASSWORD` empty unless you set one.
   `MAIL_MAILER=log` writes emails to `storage/logs/laravel.log` instead of sending them.

7. **Create the tables and the admin account:**

   ```cmd
   php artisan migrate --seed
   ```

   The seeder creates the admin account from `.env` and adds all seven templates to the Events list as drafts.

8. **Run the site:**

   ```cmd
   php artisan serve
   ```

9. **Open it.** Visit `http://127.0.0.1:8000` (it shows "Coming soon" until an event is published) and
   `http://127.0.0.1:8000/admin`. Log in with `ADMIN_USERNAME` and `ADMIN_PASSWORD`, open a template, press
   **Publish**, and reload the public page.

10. **Run the tests** (optional):

    ```cmd
    php artisan test
    ```

To start over with a clean database at any time: `php artisan migrate:fresh --seed` (this deletes all data).

## Installation on macOS or Linux

```bash
git clone https://github.com/evantralala/sanggar-harmoni.git
cd sanggar-harmoni
composer install
cp .env.example .env
php artisan key:generate
```

Create an empty MySQL database:

```bash
mysql -u root -p -e "CREATE DATABASE sanggar_harmoni CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

Edit `.env` as in step 6 above (with your own MySQL user and password), then:

```bash
php artisan migrate --seed
php artisan serve
```

## Opening the site from a phone

To test on a phone on the same Wi-Fi network:

1. Find the laptop IP with `ipconfig` on Windows (`IPv4 Address`) or `ipconfig getifaddr en0` on macOS,
   for example `192.168.1.10`.
2. Run `php artisan serve --host=0.0.0.0 --port=8000`.
3. Open `http://192.168.1.10:8000` on the phone.
4. If it does not load on Windows, allow `php.exe` through Windows Defender Firewall for Private networks.

## Languages

The website, ticket pages, admin panel, emails, and error pages come in **Indonesian (default)** and **English**.

- Visitors switch with the **ID / EN** button in the header. The choice is stored in a `lang` cookie for one year.
  The switch link is `GET /bahasa/{id|en}`.
- Only the interface is translated. Event content written in the admin panel (titles, lyrics, names, house rules)
  appears exactly as typed, so write it in the language your audience reads.
- Indonesian text in the code is the translation key, and the English text lives in `lang/en.json`.
- Strings used by JavaScript are listed in `App\Support\Lang::JS` and passed to the page as `window.I18N`.
- The default language follows `APP_LOCALE` in `.env`.
- `tests/Feature/LanguageTest.php` fails if any translation key is missing from `lang/en.json`.

To add or change English text, edit `lang/en.json`. To add a new interface string, wrap it in `__('…')` in PHP or
Blade (or `t('…')` in JavaScript and add it to `Lang::JS`), then add the English line to `lang/en.json`.

## Event workflow

```
New event ──▶ Edit ──Save──▶ Draft ──Preview──▶ check the look
 (blank /                      │
  template /                   └──Publish──▶ Live on the website
  copy event)                                  │
                                               └──Unpublish──▶ "Coming soon"
```

Published content is stored apart from the draft (`published_data`), so editing a live event does not change the
website until you publish again.

## Tickets

Tickets are set per event in **Events, ••• menu, Tickets & orders** (or the **Tickets** button in the editor).

| Part | What it does |
|---|---|
| Seat maps | **Seat maps** menu. Set rows and seats per row, create categories (VIP, Regular, Balcony, and so on) with colors, then click or drag on the grid to paint seats. Paint aisles with the **Aisle** brush. Rows are lettered (A, B, …) and seat numbers are counted per row. One seat map can be reused for many events. |
| Event settings | Ticketing on or off, booking open or closed, **Free** or **Paid**, price per category, payment methods shown, max seats per order, button text, and a note for buyers. |
| Booking | A ticket button appears in the event hero. Guests pick seats at `/tiket` and enter name, email, and phone. Free orders are confirmed at once. Paid orders hold the seats for 15 minutes. The order page shows the steps (Seats, Pay, E-ticket), a countdown, and the payment methods chosen in the event settings (QRIS, bank transfer, e-wallet, card); Midtrans Snap then opens with only the picked method. Switching methods creates a new Midtrans transaction (`TKT-XXXX-2`, and so on) and expires the previous one. Guests can cancel an unpaid order, or a free order before check-in, from the order page; the seats are released and the seat map opens again with the same seats and details filled in. |
| E-ticket | One QR code per seat, sent by email. The e-ticket link uses a secret token. |
| Orders | Search and status filter, sold seats per category, revenue, a map of taken seats, resend e-ticket, cancel (seats released, refunds handled manually), and CSV download. |
| Check-in | Scan the QR with a phone camera (Chrome on Android) or type the ticket code. Each ticket works once. |

```
Pick seats ──▶ Details ──┬── Free ─────────────────────────────────▶ Confirmed ──▶ e-ticket + email
                         └── Paid ──▶ Awaiting payment (15 minutes) ──┬─ paid ────▶ Paid ──▶ e-ticket + email
                                                                      └─ timeout ─▶ Expired, seats released
```

Rules:

- A seat can only be booked once per event, enforced by the unique index `order_seats(concert_id, seat)`.
- The seat map is copied into the event when chosen, so editing it in the Seat maps menu does not change running
  events. An event's seat map locks once it has active orders.
- Expired orders are released whenever the ticket page or the admin panel opens, with no cron job.
- Payment status is checked both ways: the Midtrans notification (`POST /tiket/midtrans/notifikasi`, SHA512 signature
  verified with the Signature Secret Key and then matched against the status API) and a recheck whenever the e-ticket page opens.
- If a payment arrives after its seats were released and booked by someone else, the order becomes **Needs refund**.
- Paid mode cannot open until the Midtrans keys are set.

### Midtrans setup

1. Sign up at [dashboard.midtrans.com](https://dashboard.midtrans.com) and switch to **Sandbox** (orange sidebar).
2. Open Settings, Access Keys:
   - Click **Generate server key**, give it a name, set **Snap Checkout** to Write, **Core API** to Read, and the
     **Expire** transaction capability to Write (used when a guest cancels an unpaid order), and keep **No expiry**.
     The Server Key is shown only once, so copy it right away.
   - Copy the **Client Key** and the **Signature Secret Key** (eye icon).
3. Put them in `.env`:
   ```env
   MIDTRANS_SERVER_KEY=
   MIDTRANS_CLIENT_KEY=
   MIDTRANS_SIGNATURE_KEY=
   MIDTRANS_PRODUCTION=false
   ```
   then run `php artisan config:cache`.
4. In Settings, Snap Preferences, activate the payment channels you will offer (for QRIS, enable Other QRIS), and only tick
   those methods in the event's ticket settings.
5. In Settings, Payment, Notification URL, set the Payment Notification URL to
   `https://your-domain/tiket/midtrans/notifikasi`.
6. Once the account is approved for Production, switch the dashboard to Production, repeat steps 2 to 5 there (the keys
   are different), set `MIDTRANS_PRODUCTION=true`, and run `php artisan config:cache`.

Since 28 October 2026 Midtrans signs notifications with the Signature Secret Key instead of the Server Key. If
`MIDTRANS_SIGNATURE_KEY` is empty, the Server Key is used, which only works while both keys still match (accounts created before that date).
If the status check is refused (HTTP 403), the Server Key is missing a permission; the error is written to
`storage/logs/laravel.log`.

Midtrans cannot send notifications to a laptop, but local orders still update when the e-ticket page is opened.

## Forgot password

On the login page click **Forgot password?**, enter the username or email, then enter the 6-digit code from the email
and a new password. Locally (`MAIL_MAILER=log`) the code is on the last lines of `storage/logs/laravel.log`. On the
server, set the `MAIL_*` lines to your SMTP account. As a fallback from the terminal, run
`php artisan admin:akun`.

## Common commands

| Command | Purpose |
|---|---|
| `php artisan serve` | Run the site locally at `http://127.0.0.1:8000` |
| `php artisan migrate` | Run new migrations |
| `php artisan migrate:fresh --seed` | Rebuild every table (**all data is lost**), then create the admin account and templates again. Local use only, or before real content exists |
| `php artisan admin:akun` | Create or reset the admin account (username, email, password) from the terminal |
| `php artisan event:template` | Bring back templates in the Events list if they were deleted. Safe to run again |
| `php artisan optimize:clear` | Clear config, route, and view caches |
| `php artisan test` | Run the automated tests |

## Deploying to shared hosting

1. Upload the project to a folder outside `public_html` (without `vendor`, `.env`, `storage`, or `docs`), for example
   `~/sanggar-harmoni`.
2. Point `public_html` at the project's `public` folder, for example with a symlink (move the default `public_html`
   away first):
   ```bash
   ln -s ~/sanggar-harmoni/public ~/public_html
   ```
3. Create an empty MySQL database and user in the hosting panel.
4. Create `.env` from `.env.example` with `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, the database details,
   your SMTP `MAIL_*` settings, `MIDTRANS_*` if you sell tickets, and `ADMIN_*` for the first login.
5. Over SSH, in the project folder:
   ```bash
   composer install --no-dev --optimize-autoloader
   php artisan key:generate
   php artisan migrate --seed --force
   php artisan config:cache && php artisan route:cache && php artisan view:cache
   ```
6. `public/.htaccess` already forces HTTPS (except on localhost) and sets cache headers for images, video, CSS, and JS.

No cron job is needed. Back up the database with phpMyAdmin (**Export**) or the hosting backup feature.

To update later, upload the changed files (never `.env`), then run:

```bash
composer install --no-dev --optimize-autoloader && php artisan migrate --force
php artisan optimize:clear && php artisan config:cache && php artisan route:cache && php artisan view:cache
```

## Tech stack and architecture

- **Laravel 12**, PHP 8.2, MySQL / MariaDB
- Blade, CSS, and JavaScript with no build step; Alpine.js, SortableJS, Cropper.js, and Quill are stored locally
- A self-written QR code generator (no external library), GD for WebP and PNG
- Midtrans Snap through Laravel's HTTP client (no extra SDK)
- Laravel JSON translations (`lang/en.json`)
- PHPUnit: 44 automated tests

How it fits together:

- One `concerts` row per event: `data` (draft, JSON) and `published_data` (live version). Only one event is `is_live`.
- Every input passes through `App\Support\ConcertDefaults::normalize()` before saving, so the data structure is always
  complete and safe to display.
- The public page renders from Blade plus `public/assets/js/main.js`. Theme colors are applied as CSS variables.
- Event templates are JSON files in `resources/templates`, not database rows, so they are always available.
- Tickets: `venues` (seat maps), the `concerts.tickets` column (settings plus a copy of the map), `orders`, and
  `order_seats` (one row per seat, with the ticket code for the QR).

```
app/Support/ConcertDefaults.php          data structure, templates, themes, ornaments, fonts, input cleaning
app/Support/ConcertPage.php              renders the public page (live and preview)
app/Support/QrCode.php                   QR code generator (SVG and PNG)
app/Support/Seating.php                  seat maps: normalizing, row labels, seat numbering
app/Support/Ticketing.php                orders: hold seats, mark paid, release, summaries, e-ticket email
app/Support/Midtrans.php                 Snap token, status check, notification verification
app/Support/Lang.php                     translation keys passed to JavaScript
app/Http/Middleware/SetLocale.php        picks ID or EN from the lang cookie
app/Models                               Concert, ConcertRevision, Setting, User, Venue, Order, OrderSeat
app/Http/Controllers/ConcertController.php  public page, tab icon, language switch
app/Http/Controllers/TicketController.php   booking, e-ticket, Midtrans notification
app/Http/Controllers/Admin               login, forgot password, account, events, editor, seat maps, tickets, check-in
app/Mail                                 password reset code and e-ticket emails
app/Console/Commands                     admin:akun and event:template
lang/en.json                             English translations
resources/templates/*.json               7 event templates
resources/views                          public page, tickets, admin, emails, errors
public/assets                            CSS, JS, video, poster
public/uploads                           admin uploads (not in Git)
tests                                    automated tests
```

## Troubleshooting

| Problem | Fix |
|---|---|
| `could not find driver` | Enable `extension=pdo_mysql` in `php.ini` |
| `SQLSTATE[HY000] [1045] Access denied` | `DB_USERNAME` or `DB_PASSWORD` in `.env` is wrong. XAMPP uses `root` with an empty password |
| `SQLSTATE[HY000] [1049] Unknown database` | Create the database first (step 3) and match `DB_DATABASE` |
| `No application encryption key has been specified` | Run `php artisan key:generate` |
| `Could not open input file: artisan` | You are not in the project folder. `cd` into it first |
| Upload fails or images do not shrink | Enable `gd` and `fileinfo`, then restart Apache or `php artisan serve` |
| Uploads over 2 MB fail | Raise `upload_max_filesize` and `post_max_size` in `php.ini` (for example `64M`) |
| `.env` changes do not apply | Run `php artisan optimize:clear` |
| Login says too many attempts | Wait one minute, or run `php artisan cache:clear` |

## Important rules

- Only one event is live. A live event cannot be deleted until it is unpublished.
- Events with paid or confirmed orders cannot be deleted.
- All content goes through `ConcertDefaults::normalize()`; never save event data without it.
- Lyrics are only included for works in the public domain.
- Never run `migrate:fresh` on the server once real content or ticket orders exist.

## Author

Built by **[evantralala](https://github.com/evantralala)** as an internship project, with help from the AI assistant
Claude (Anthropic) for writing code and tests.
