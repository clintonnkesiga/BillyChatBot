# Billy PR Bot

Billy is a Laravel-based chat bot backend for GitHub pull request operations. It accepts inbound Telegram and WhatsApp webhooks, turns chat messages into PR commands, then executes those commands against GitHub.

## Supported chat commands

```text
help
deploy production
confirm deploy
cancel deploy
use owner/repo
prs
check prs
check prs main
check prs owner/repo
checks #42
approve and merge #42
assign #42 alice,bob
label #42 release,urgent
open pr main from develop Promote develop to main
show #42
show owner/repo#42
comment #42 Please add a regression test
review #42 approve Looks good
review #42 request-changes The null case is still untested
merge #42 squash
```

If a chat has already run `use owner/repo`, the bot accepts short pull request references like `#42`. Otherwise use the full `owner/repo#42` format.

## Environment

Add these values to `.env`:

```text
GITHUB_TOKEN=github_pat_or_installation_token
GITHUB_APP_ID=
GITHUB_APP_PRIVATE_KEY=
GITHUB_ALLOWED_REPOSITORIES=owner/repo,owner/another-repo
GITHUB_WEBHOOK_SECRET=

TELEGRAM_BOT_TOKEN=telegram_bot_token
TELEGRAM_WEBHOOK_SECRET=random_shared_secret

WHATSAPP_TOKEN=meta_cloud_api_token
WHATSAPP_PHONE_NUMBER_ID=phone_number_id
WHATSAPP_VERIFY_TOKEN=random_verify_token
```

Use either `GITHUB_TOKEN` or GitHub App credentials. Billy prefers GitHub App auth when `GITHUB_APP_ID` and `GITHUB_APP_PRIVATE_KEY` are set.

`GITHUB_ALLOWED_REPOSITORIES` is optional. When set, the bot rejects any repository outside that allow-list. With GitHub App auth enabled, the repository must also have the app installed.

## Webhooks

Expose the Laravel app publicly and register these endpoints:

```text
POST /webhooks/telegram
POST /webhooks/github
GET  /webhooks/whatsapp
POST /webhooks/whatsapp
```

Telegram should send the `X-Telegram-Bot-Api-Secret-Token` header matching `TELEGRAM_WEBHOOK_SECRET`. GitHub can optionally sign deliveries with `GITHUB_WEBHOOK_SECRET`. WhatsApp verification uses `WHATSAPP_VERIFY_TOKEN`.

## Local setup

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
npm install
npm run build
php artisan serve
```

## Production hosting

Billy is a standard Laravel app, so a typical production setup is:

```text
Nginx -> PHP-FPM -> Laravel
```

Use this deployment flow on your server:

```bash
git clone <your-repo-url> /var/www/billy
cd /var/www/billy
cp .env.example .env
php artisan key:generate
./scripts/deploy.sh
```

Production `.env` minimum:

```text
APP_NAME=Billy
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.com

GITHUB_TOKEN=
GITHUB_APP_ID=1234567
GITHUB_APP_PRIVATE_KEY="-----BEGIN RSA PRIVATE KEY-----\n...\n-----END RSA PRIVATE KEY-----"
GITHUB_ALLOWED_REPOSITORIES=owner/repo,owner/another-repo
GITHUB_WEBHOOK_SECRET=github_webhook_secret

TELEGRAM_BOT_TOKEN=telegram_bot_token
TELEGRAM_WEBHOOK_SECRET=random_shared_secret

WHATSAPP_TOKEN=meta_cloud_api_token
WHATSAPP_PHONE_NUMBER_ID=phone_number_id
WHATSAPP_VERIFY_TOKEN=random_verify_token
```

Nginx should point the site root to `public/` and forward PHP requests to PHP-FPM. After that:

1. Point your domain to the server and enable HTTPS.
2. Set Telegram webhook URL to `https://your-domain.com/webhooks/telegram`.
3. Set WhatsApp webhook callback URL to `https://your-domain.com/webhooks/whatsapp`.
4. Run `./scripts/deploy.sh` on each deploy.

If you want zero-downtime deploys, add a process manager and deploy with release directories plus a shared `.env`.

The deploy script supports these optional environment overrides:

```bash
APP_DIR=/var/www/billy
PHP_BIN=/usr/bin/php8.4
COMPOSER_BIN=/usr/local/bin/composer
NPM_BIN=/usr/bin/npm
PHP_FPM_SERVICE=php8.4-fpm
WEB_USER=www-data
RUN_MIGRATIONS=1
INSTALL_NODE_DEPS=1
BUILD_FRONTEND=1
./scripts/deploy.sh
```

What the script does:

- Installs production Composer dependencies.
- Optionally installs Node dependencies and builds Vite assets.
- Clears old Laravel caches.
- Runs database migrations with `--force`.
- Rebuilds Laravel config, route, and view caches.
- Runs `php artisan billy:github-app:check`.
- Ensures the Laravel writable directories exist.
- Optionally fixes writable directory ownership and reloads PHP-FPM.

## GitHub App validation

Before you connect Telegram and WhatsApp, validate Billy's GitHub App setup directly on the server:

```bash
php artisan billy:github-app:check
```

To validate specific repositories explicitly:

```bash
php artisan billy:github-app:check --repo=owner/repo --repo=owner/another-repo
```

The command verifies:

- Billy is using GitHub App auth.
- The app credentials are valid.
- The app is installed on each target repository.
- Billy can access repository metadata with the installation token.

## Updating commands

Billy's visible command list lives in:

[`config/billy.php`](/Volumes/TechNinjaUg/Projects/Bill/config/billy.php)

Update `command_reference` there when you want to change the help output shown in Telegram and on the homepage.

## Dashboard login

Billy's dashboard at `/` is protected by session login.

Create an admin user in production, then sign in at:

```text
/login
```

You can seed the admin user from environment variables:

```text
ADMIN_USER_NAME="Billy Admin"
ADMIN_USER_EMAIL=admin@example.com
ADMIN_USER_PASSWORD=change-this-password
```

Then run:

```bash
php artisan db:seed --class=AdminUserSeeder
```

## Integration settings UI

After signing in, open:

```text
/settings
```

There you can manage and store:

- `GITHUB_APP_ID`
- `GITHUB_APP_PRIVATE_KEY`
- `GITHUB_ALLOWED_REPOSITORIES`
- `TELEGRAM_BOT_TOKEN`
- `TELEGRAM_WEBHOOK_SECRET`
- `WHATSAPP_TOKEN`
- `WHATSAPP_PHONE_NUMBER_ID`
- `WHATSAPP_VERIFY_TOKEN`

Billy stores these in the database and loads them dynamically at runtime. Sensitive secret fields are encrypted before storage.

## Production deploy command

Billy can trigger a production deploy from chat with:

```text
deploy production
```

Billy requires a second confirmation from the same chat before the deploy runs:

```text
confirm deploy
cancel deploy
```

This runs:

[`scripts/deploy-production.sh`](/Volumes/TechNinjaUg/Projects/Bill/scripts/deploy-production.sh)

The script:

- fetches `origin/main`
- checks out `main`
- pulls the latest changes with `--ff-only`
- runs `php artisan optimize:clear`
- runs `php artisan config:clear`

## GitHub notifications

Billy can broadcast notifications into Telegram and WhatsApp chats when:

- a PR targeting `main` is opened
- a status check fails
- a PR merge succeeds
- a production deploy fails

To enable GitHub-originated notifications, point your GitHub App webhook to:

```text
POST /webhooks/github
```

Set `GITHUB_WEBHOOK_SECRET` if you want Billy to verify the `X-Hub-Signature-256` header.

Enable it only for trusted chats via `.env`:

```text
BILLY_DEPLOY_SCRIPT=/var/www/billy/scripts/deploy-production.sh
BILLY_DEPLOY_ALLOWED_CHATS=telegram:123456789
```

Use the chat identifier from your Telegram or WhatsApp session. Billy will reject deploy requests from any chat not listed in `BILLY_DEPLOY_ALLOWED_CHATS`.

## Promotion workflow

Billy now supports a simple branch-promotion flow from chat:

```text
use owner/repo
check prs develop
review #123 approve Ready for develop
merge #123 squash
open pr main from develop Promote develop to main
check prs main
merge #124 squash
deploy production
```

Useful commands:

- `check prs main`: list open pull requests targeting `main`
- `check prs develop`: list open pull requests targeting `develop`
- `open pr main from develop Promote develop to main`: create a PR from `develop` into `main`
- `open pr develop from feature/my-work Promote feature/my-work to develop`: create a PR from a feature branch into `develop`

## Notes

- GitHub review actions use the Pull Request Reviews API.
- Billy supports GitHub App installation auth and will scope itself to repos where the app is installed.
- Merge defaults to `squash` unless you specify `merge` or `rebase`.
- All bot actions are stored in the `command_logs` table for auditability.
