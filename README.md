# Wiremit Transfers Service (v1)

A simple, framework-free PHP web application using PostgreSQL and Apache `.htaccess` routing.

## How to Run This Project Locally

### Prerequisites
- XAMPP (Apache and PHP)
- PostgreSQL installed and running (Default port: 5432)

### Setup Instructions
1. **Clone the repo** into your XAMPP `htdocs` folder:
   ```bash
   cd C:\xampp\htdocs
   git clone https://github.com/Clemency47/wiremit-transfers.git
   cd wiremit-transfers

## Focus
I focused on **backend**: a carefully constrained schema + a validated,
prepared-statement API. A minimal web UI exercises the API end-to-end.

## Deviation from brief
The brief suggests PostgreSQL or SQLite. I used **MySQL/MariaDB via mysqli**
because XAMPP ships it, I'm fluent with it, and the SQL translates cleanly.
The only meaningful differences are `ENUM` syntax and `INTERVAL N HOUR`.

## Assumptions
- No authentication: `customer_id` comes from request body (v1 scope).
- New transfers always start `PENDING`; payment gateway is out of scope.
- "This month" = current calendar month via `DATE_FORMAT(NOW(), '%Y-%m-01')`.
- Query (b) uses LEFT JOIN so customers with 0 transfers show 0.00.
- Fee = max(3% × amount, USD 2.00), rounded to 2dp.

## Schema rationale
- `DECIMAL(12,2)` for money (never FLOAT).
- `ENUM` for status — only PENDING/PAID/FAILED/CANCELLED allowed.
- `CHECK` constraints for amount range, fee minimum, and `total = amount + fee`.
- FK CASCADE from recipients→customer; RESTRICT from transfers→customer/recipient.





## Setup
1. Start Apache + MySQL in XAMPP.
2. `mysql -u root -e "CREATE DATABASE IF NOT EXISTS wiremit CHARACTER SET utf8mb4;"`
3. `mysql -u root wiremit < sql/schema.sql`
4. `mysql -u root wiremit < sql/seed.sql`
5. Copy `.env.example` → `.env`, adjust if your root user has a password.
6. Enable `mod_rewrite` and `AllowOverride All` in `httpd.conf`, restart Apache.
7. Visit `http://localhost/wiremit-transfers/public/`.

## Endpoints
| Method | Path | Purpose |
|--------|------|---------|
| GET  | /api/customers | customers with recipients |
| GET  | /api/transfers | last 50 transfers |
| POST | /api/transfers | body: `{customer_id, recipient_id, amount}` |

##





## Endpoints (Task 3)
| Method | Path | Purpose |
|--------|------|---------|
| GET | `/api/health` | Returns `{"status": "ok"}` or 500 on DB failure |
| POST | `/api/transfers` | Body: `{customerId, recipientId, amount}`. Validates and creates PENDING transfer. Returns 400 on bad input. |
| GET | `/api/transfers/{id}` | Returns one transfer, or 404. |
| PATCH | `/api/transfers/{id}/cancel` | Cancels a PENDING transfer. Returns 409 if not PENDING. |
| GET | `/api/customers/{id}/transfers` | Lists customer's transfers (newest first). Supports `?status=PAID` filter. |

### Automated Tests
I wrote standalone scripts for automated testing.
- **Fee calculation:** `php tests/test_fees.php`
- **API Endpoints:** `php tests/api_test.php` (Tests valid creation, invalid amounts, 404s, and 400 errors).






## Task 4: Running with Docker

You can run the entire stack (API + Database) with one command without needing XAMPP or a local PostgreSQL install.

### Prerequisites
- Docker and Docker Compose installed.

### Run:
```bash
docker compose up --build