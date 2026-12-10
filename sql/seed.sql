INSERT INTO customers (full_name, email) VALUES
  ('Alice Johnson',  'alice@example.com'),
  ('Bob Smith',      'bob@example.com'),
  ('Carol Davis',    'carol@example.com');

INSERT INTO recipients (customer_id, full_name, bank_account) VALUES
  (1, 'David Lee',    'GB00AAAA1111'),
  (1, 'Emma Wilson',  'GB00BBBB2222'),
  (2, 'Frank Brown',  'GB00CCCC3333'),
  (3, 'Grace Taylor', 'GB00DDDD4444');

-- 10 transfers, mixed statuses, spread across dates
INSERT INTO transfers (customer_id, recipient_id, amount, fee, total, status, created_at) VALUES
  (1, 1,  100.00,  3.00,  103.00, 'PAID',      NOW() - INTERVAL '10 days'),
  (1, 2,   50.00,  2.00,   52.00, 'PAID',      NOW() - INTERVAL '9 days'),
  (1, 1,  500.00, 15.00,  515.00, 'PENDING',   NOW() - INTERVAL '2 hours'),
  (2, 3,  200.00,  6.00,  206.00, 'PAID',      NOW() - INTERVAL '5 days'),
  (2, 3,  750.00, 22.50,  772.50, 'FAILED',    NOW() - INTERVAL '3 days'),
  (3, 4,  300.00,  9.00,  309.00, 'CANCELLED', NOW() - INTERVAL '7 days'),
  (3, 4, 1000.00, 30.00, 1030.00, 'PAID',      NOW() - INTERVAL '1 day'),
  (1, 2,   25.00,  2.00,   27.00, 'PENDING',   NOW() - INTERVAL '3 hours'),
  (2, 3,   10.00,  2.00,   12.00, 'PENDING',   NOW() - INTERVAL '30 minutes'),
  (3, 4,   40.00,  2.00,   42.00, 'PAID',      NOW() - INTERVAL '6 hours');