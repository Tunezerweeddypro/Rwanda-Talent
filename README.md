# Rwanda Talent Show

## Project Overview

This project is a PHP-based talent platform that includes:
- Public pages: `index.php`, `about.php`, `contact.php`, `privacy.php`, `terms.php`
- User authentication: `auth/`
- Video uploads and processing: `upload/`, `uploads/`, `assets/videos/uploads/`
- AJAX endpoints: `ajax/`
- Payment integration: `payments/`
- Admin dashboard: `admin/`
- Configuration management: `config/`
- Shared helpers and middleware: `includes/`
- Language support: `language/`

## Key Documentation
- `QUICK_START.md` — setup and usage guide
- `SECURITY.md` — security best practices and known TODOs
- `DEVELOPER_GUIDE.md` — developer reference for utilities
- `IMPROVEMENTS.md` — planned enhancements and phase roadmap
- `PHASE_1_SUMMARY.md` — summary of completed and pending work

## Recommended Structure

### Keep as-is
- `assets/` for CSS, JS, fonts, images, and videos
- `config/` for global and environment configuration
- `includes/` for shared PHP helpers and middleware
- `ajax/` for API endpoints

### Organization improvements
- Keep environment-specific config files out of version control
- Use `.gitignore` for local config, logs, uploads, and temporary files
- Move large inline page styles into `assets/css/`
- Remove or archive debug/test pages before production
- Protect `uploads/`, `logs/`, and `config/` from public access

## Setup Notes
1. Place the project in a webroot folder without spaces if possible.
2. Install XAMPP / PHP and MySQL.
3. Create `config/config.local.php` and `config/database.local.php` for local settings.
4. Ensure `uploads/`, `logs/`, and `storage/` are writable by PHP.
5. Run `install.php` or your database migration scripts if needed.

## Testing

Unit tests are written with [PHPUnit](https://phpunit.de/) and live in `tests/Unit/`.
They cover the pure helper logic in `includes/functions.php` and `includes/helpers.php`
(input validation, sanitisation, formatting, URL/redirect safety, OTP/CSRF tokens,
AI-moderation status logic and the file-based cache) and require **no database**.

```bash
# Install dev dependencies (first time only)
composer install

# Run the whole suite
composer test          # or: vendor/bin/phpunit

# Run with a coverage report (requires the pcov or xdebug extension)
composer test:coverage
```

Tests run automatically on every push and pull request via GitHub Actions
(`.github/workflows/tests.yml`) against PHP 8.1, 8.2 and 8.3.

## Security Recommendations
- Add HTTP security headers in `config/config.php`
- Enforce HTTPS in production
- Set session cookie settings in `config/session.php`
- Move uploads outside the webroot or block PHP execution in `uploads/`

## Next Steps
1. Audit `upload/upload_video.php` and move inline CSS into `assets/css/upload.css`
2. Consolidate AJAX utilities and remove unused pages such as `minimal_video_test.php`
3. Replace hard-coded API keys with environment-specific configuration
4. Add a deployment checklist for production readiness
