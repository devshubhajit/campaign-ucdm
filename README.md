# WhatsApp Vaccination Location Finder

Laravel API backend + React admin dashboard for finding nearest vaccination booths via WhatsApp location sharing.

## Features

- **Campaign management** — create, edit, activate/deactivate vaccination campaigns
- **Location management** — manual CRUD, Excel/CSV import/export, search and block filter
- **WhatsApp bot** — Meta Cloud API webhook for text and location messages
- **Nearest booth finder** — Haversine distance calculation with Google Maps links
- **Message logging** — full audit trail of user interactions
- **Admin auth** — Laravel Sanctum token-based authentication

## Requirements

- PHP 8.2+
- Composer
- MySQL
- Node.js 18+ (20+ recommended for frontend)
- XAMPP or similar

## Setup

### 1. Backend

```bash
cd c:\xampp\htdocs\dm-ofc
composer install
cp .env.example .env   # if needed
php artisan key:generate
```

Create MySQL database `dm_ofc` and configure `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=dm_ofc
DB_USERNAME=root
DB_PASSWORD=

WHATSAPP_API_VERSION=v20.0
WHATSAPP_PHONE_NUMBER_ID=your_phone_number_id
WHATSAPP_BUSINESS_ACCOUNT_ID=your_business_account_id
WHATSAPP_ACCESS_TOKEN=your_access_token
WHATSAPP_VERIFY_TOKEN=your_custom_verify_token
```

Run migrations and seed admin user:

```bash
php artisan migrate
php artisan db:seed
```

Default admin: `admin@example.com` / `password`

Start API server:

```bash
php artisan serve
```

### 2. Frontend

```bash
cd frontend
npm install
npm run dev
```

Open http://localhost:5173

### 3. WhatsApp Webhook

In Meta Developer Console, set webhook URL to:

```
http://your-public-url/api/whatsapp/webhook
```

Use the same verify token configured in `.env` or admin WhatsApp Settings page.

Subscribe to `messages` webhook field.

## API Routes

| Method | Route | Description |
|--------|-------|-------------|
| POST | `/api/login` | Admin login |
| GET/POST | `/api/whatsapp/webhook` | Meta webhook verify/receive |
| CRUD | `/api/campaigns` | Campaign management |
| CRUD | `/api/campaigns/{id}/locations` | Location management |
| POST | `/api/campaigns/{id}/locations/import` | Excel/CSV import |
| GET | `/api/campaigns/{id}/locations/export` | Excel export |
| GET/POST | `/api/whatsapp-settings` | WhatsApp credentials |
| GET | `/api/whatsapp-logs` | Message logs |

## Excel Import Format

| Block | Sl No. | Booth Name | Latitude | Longitude | Google Map Link |
|-------|--------|------------|----------|-----------|-----------------|
| Hemtabad | 1 | Garura AWC | 25.760485 | 88.245853 | (optional) |

## Bot Flow

1. User sends any text → bot asks for location
2. User shares WhatsApp location → bot finds nearest booths from active campaign
3. Bot replies with booth name, block, distance (km), and Google Maps link

## Tests

```bash
php artisan test
```

## Project Structure

```
app/
  Http/Controllers/Api/     # REST + webhook controllers
  Models/                   # Campaign, Location, WhatsApp models
  Services/                 # DistanceService, WhatsAppService, WebhookHandler
  Imports/                  # Excel import
  Exports/                  # Excel export
frontend/src/
  pages/                    # React admin pages
  components/               # Layout, shared UI
routes/api.php              # API routes
```
