-- Wiremit transfers service schema
-- Target: PostgreSQL 14+

DROP TABLE IF EXISTS transfers CASCADE;
DROP TABLE IF EXISTS recipients CASCADE;
DROP TABLE IF EXISTS customers CASCADE;

CREATE TABLE customers (
    id          SERIAL PRIMARY KEY,
    full_name   VARCHAR(120) NOT NULL,
    email       VARCHAR(255) NOT NULL UNIQUE,
    created_at  TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE recipients (
    id          SERIAL PRIMARY KEY,
    customer_id INTEGER NOT NULL REFERENCES customers(id) ON DELETE CASCADE,
    full_name   VARCHAR(120) NOT NULL,
    -- recipient bank details (not in brief, but realistic):
    bank_account VARCHAR(64) NOT NULL,
    created_at  TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TYPE transfer_status AS ENUM ('PENDING', 'PAID', 'FAILED', 'CANCELLED');

CREATE TABLE transfers (
    id           SERIAL PRIMARY KEY,
    customer_id  INTEGER NOT NULL REFERENCES customers(id) ON DELETE RESTRICT,
    recipient_id INTEGER NOT NULL REFERENCES recipients(id) ON DELETE RESTRICT,
    amount       NUMERIC(12,2) NOT NULL CHECK (amount BETWEEN 10.00 AND 1000.00),
    fee          NUMERIC(12,2) NOT NULL CHECK (fee >= 2.00),
    total        NUMERIC(12,2) NOT NULL,
    status       transfer_status NOT NULL DEFAULT 'PENDING',
    created_at   TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    -- total must equal amount + fee; keep it consistent at the DB level
    CONSTRAINT total_matches CHECK (total = amount + fee)
);

CREATE INDEX idx_transfers_status_created ON transfers(status, created_at);
CREATE INDEX idx_transfers_customer ON transfers(customer_id);
CREATE INDEX idx_recipients_customer ON recipients(customer_id);