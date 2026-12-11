# Portal SMP Negeri 6 Petarukan

School news portal for SMP Negeri 6 Petarukan (Pemalang). Visitors read news, browse photo galleries and leave comments. School admins sign in to publish, edit, archive and delete news and to moderate comments.

## Tech stack

| Layer | Technology |
|---|---|
| Backend | Laravel 13, PHP 8.3+ |
| Frontend | One Blade page (`resources/views/portal.blade.php`) with vanilla JavaScript that talks to the JSON API. Tailwind CSS and Font Awesome are loaded from CDNs. |
| Database | MySQL in the current `.env`; SQLite in `.env.example` and in tests (in-memory) |
| Auth | Laravel session auth (email + password), admin only, no public registration |
| Tests | PHPUnit 12 |
| Dev tooling | Laravel Boost (dev dependency), Vite |

## How it works

- `GET /` returns the `portal` view, a single-page style site.
- The page loads and changes data through the JSON API under `/api` using `fetch` with the session cookie and a CSRF token.
- Guests only see published articles. Drafts and archived articles are returned only to a logged-in admin.

## Project structure

```
app/
  Http/
    Controllers/Api/     AdminAuthController, ArticleController, CommentController
    Middleware/          SecurityHeaders
  Models/                Article, ArticleGallery, Comment, User
  Providers/             AppServiceProvider (rate limiters)
config/portal.php        Initial admin account settings
database/
  migrations/            users/cache/jobs + portal tables (articles, article_galleries, comments)
  seeders/               DatabaseSeeder (admin user + one sample article)
public/Gambar/           Static school photos
resources/views/         portal.blade.php (the whole UI)
routes/web.php           Page route + /api routes
tests/Feature/           AdminLoginTest, ArticleSecurityTest
```

## Data model

- **articles**: category, subbadge, title, author, date_label, read_time, image, caption, tags (JSON), body_html, is_draft, is_archived
- **article_galleries**: belongs to an article; url, caption, sort_order (the first photo is the main image)
- **comments**: belongs to an article; name, role, text
- **users**: the admin accounts

Deleting an article also deletes its gallery rows and comments (cascade).

## Local setup

Requirements: PHP 8.3+, Composer, Node 20+, and MySQL (or SQLite).

```bash
composer install
cp .env.example .env          # then edit the values below
php artisan key:generate
php artisan migrate
php artisan db:seed           # creates the admin user and a sample article
php artisan storage:link      # required so uploaded photos are served
npm install
npm run build
php artisan serve             # http://localhost:8000
```

`composer setup` runs most of these steps, and `composer dev` starts the dev servers.

### Environment variables

| Variable | Purpose |
|---|---|
| `APP_URL`, `APP_KEY` | Site URL and encryption key (`php artisan key:generate`) |
| `DB_*` | Database connection |
| `ADMIN_EMAIL` | Email of the initial admin (default `admin@smpn6petarukan.sch.id`) |
| `ADMIN_PASSWORD` | Password of the initial admin. If empty, `db:seed` generates a random one and prints it once. |
| `ADMIN_NAME` | Display name of the initial admin |

The seeder only creates the admin if that email does not exist yet. It never overwrites an existing password. To change a password later:

```bash
php artisan tinker --execute="App\Models\User::where('email','you@example.com')->update(['password'=>Hash::make('NEW-PASSWORD')]);"
```

## Using the site

1. Open the site and use the **Mode Admin** button in the footer.
2. Sign in with the admin **email** and password.
3. As admin you can create news (with photos), save drafts, publish, archive, restore, delete, and delete comments.

## API reference

All routes are under `/api`, return JSON and use the `web` session (send `X-CSRF-TOKEN` on POST/PATCH/DELETE).

### Public

| Method | Path | Description | Limit |
|---|---|---|---|
| GET | `/articles` | List published articles (admins also get drafts and archived) | 120/min per IP |
| POST | `/articles/{article}/comments` | Add a comment (`name`, `role`, `text` 10-600 chars). Returns 404 for draft/archived articles. | 3/min and 30/day per IP |
| GET | `/admin/me` | Current session state | |
| POST | `/admin/login` | `email`, `password` | 5/min per email+IP, 20/min per IP |
| POST | `/admin/logout` | End the session | |

### Admin only (`auth` middleware)

| Method | Path | Description |
|---|---|---|
| POST | `/articles` | Create an article (multipart form, `photos[]` up to 2.5 MB each: jpg, jpeg, png, webp) |
| POST | `/articles/{article}` | Update an article (POST, not PUT, because of file uploads) |
| PATCH | `/articles/{article}/status` | Set `is_draft` and/or `is_archived` |
| DELETE | `/articles/{article}` | Delete an article |
| DELETE | `/comments/{comment}` | Delete a comment |

## Security notes

- **Login** is rate-limited. Sessions are regenerated on login.
- **Article HTML** is sanitized on the server (`ArticleController::sanitizeBodyHtml`). Only a small allow-list of tags and attributes is kept. Scripts, event handlers, iframes and `javascript:` URLs are removed.
- **Front-end** output is escaped with `escapeHtml()` (including quotes) before it is put into `innerHTML`.
- **Uploads** accept images only and are stored under `storage/app/public/berita`.
- **Headers** from `SecurityHeaders`: `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, and HSTS on HTTPS.
- Every user in the `users` table is a full admin. There is no registration route.
- Not done: Content-Security-Policy (the page uses the Tailwind CDN and inline scripts) and Subresource Integrity for CDN files.

## Production checklist

- [ ] `APP_ENV=production`, `APP_DEBUG=false`
- [ ] `SESSION_SECURE_COOKIE=true` (site served over HTTPS)
- [ ] Set a strong `ADMIN_PASSWORD` before the first `db:seed`
- [ ] `composer install --no-dev --optimize-autoloader`
- [ ] `php artisan migrate --force`, `php artisan storage:link`
- [ ] `php artisan config:cache route:cache view:cache`
- [ ] Web server document root points to `public/`
- [ ] Back up the database and `storage/app/public/`

## Testing

```bash
php artisan test
```

The tests use an in-memory SQLite database and cover admin login, rate limits, HTML sanitizing, draft visibility and security headers.

## Conventions

- Keep controllers in `app/Http/Controllers/Api/`. Controllers query Eloquent directly (no service or repository layer).
- Match the existing code style before adding new patterns. The project's AI guidelines are in `CLAUDE.md` and `AGENTS.md`, and skills are in `.claude/skills/`.
