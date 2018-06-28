# Loyalty Program Backend

RESTful API backend for a mobile loyalty program application built with Laravel 5.6, PHP 7.1/7.2, and MySQL 5.7.

## Requirements

- PHP 7.1 or 7.2 (`pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`)
- Composer
- MySQL 5.7 (`utf8mb4`)

## Setup

1. Install dependencies:

```bash
composer install
```

2. Create your environment file and generate application and JWT keys:

```bash
cp .env.example .env
php artisan key:generate
php artisan jwt:secret
```

3. Configure your MySQL 5.7 credentials in `.env`, then run migrations and seeders:

```bash
php artisan migrate --seed
```

Default seeded accounts (password: `password`):
- `admin@loyalty.local` (`admin` role)
- `merchant@loyalty.local` (`merchant` role)
- `customer@loyalty.local` (`customer` role)

## Scheduled Tasks

Point expiration is registered daily in `app/Console/Kernel.php` via `loyalty:expire-points`. Run manually with:

```bash
php artisan loyalty:expire-points
```

## Testing

```bash
vendor/bin/phpunit
```

## API Overview (`/api/v1`)

All API responses return JSON via Laravel API Resources and include the `X-Clacks-Overhead: GNU Terry Pratchett` header.

### Authentication & Profile
- `POST /api/v1/auth/register` — Register a customer (optional `referral_code`)
- `POST /api/v1/auth/login` — Obtain a JWT bearer token
- `POST /api/v1/auth/logout` — Invalidate the current JWT token
- `POST /api/v1/auth/refresh` — Refresh the current JWT token
- `GET /api/v1/profile` — View profile, current loyalty tier, and point balance
- `PUT /api/v1/profile` — Update customer profile details

### Tiers & Points Ledger
- `GET /api/v1/tiers` — List configured loyalty tiers
- `GET /api/v1/tiers/{tier}` — View a single loyalty tier
- `GET /api/v1/points/transactions` — Paginated immutable ledger history (`?type=earn|redeem|expire|bonus`)
- `POST /api/v1/points/receipts` — Submit a receipt (`spend_amount`, `reference_id`) to earn tier-multiplied points
- `POST /api/v1/points/check-ins` — Daily store check-in (`location_code`)
- `POST /api/v1/points/promo-codes` — Redeem a promotional code (`code`)

### Rewards & Redemptions
- `GET /api/v1/rewards` — Browse active rewards (`?max_points=`, `?in_stock=1`, `?search=`, `?per_page=`)
- `GET /api/v1/rewards/{reward}` — View reward details
- `POST /api/v1/rewards/{reward}/redeem` — Transactionally redeem a reward and receive a voucher code
- `GET /api/v1/redemptions` — View customer vouchers (`?status=pending|used|expired`)
- `GET /api/v1/redemptions/{redemption}` — View a specific customer voucher

### Merchant Point-of-Sale (`admin` or `merchant` role)
- `POST /api/v1/merchant/vouchers/verify` — Validate a voucher code (`voucher_code`)
- `POST /api/v1/merchant/vouchers/redeem` — Mark a pending voucher as `used`

### Admin Management (`admin` role)
- `GET|POST /api/v1/admin/rewards` and `GET|PUT|DELETE /api/v1/admin/rewards/{reward}`
- `GET|POST /api/v1/admin/tiers` and `GET|PUT|DELETE /api/v1/admin/tiers/{tier}`
