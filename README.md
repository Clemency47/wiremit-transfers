# Wiremit Transfers Service (v1)

Simple PHP app (no framework, mysqli) on XAMPP's MySQL/MariaDB.
Apache `.htaccess` routing.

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