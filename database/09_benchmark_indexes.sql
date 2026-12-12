-- ============================================================================
-- 09_benchmark_indexes.sql — Reproducible Sequential Scan vs Index Scan Benchmark
-- Run on 1M+ rows:
--   psql -h localhost -U postgres -d mardis_bites_and_bliss -f database/09_benchmark_indexes.sql
-- ============================================================================

\echo '=== Total Rows in transactions_ledger ==='
SELECT COUNT(*) AS total_rows FROM transactions_ledger;

-- ============================================================================
-- BENCHMARK A: Cash Flow Summary Date Range (2024-01-01 to 2024-12-31)
-- ============================================================================
\echo '=== BENCHMARK A1: Cash Flow Summary (Sequential Scan FORCED) ==='
SET enable_indexscan = off;
SET enable_bitmapscan = off;
SET enable_indexonlyscan = off;

EXPLAIN (ANALYZE, BUFFERS)
SELECT
    COALESCE(SUM(amount) FILTER (WHERE transaction_type = 'Money_In'), 0) AS total_money_in,
    COALESCE(SUM(amount) FILTER (WHERE transaction_type = 'Money_Out'), 0) AS total_money_out
FROM transactions_ledger
WHERE transaction_date BETWEEN DATE '2024-01-01' AND DATE '2024-12-31';

\echo '=== BENCHMARK A2: Cash Flow Summary (Index-Only Scan ENABLED) ==='
SET enable_indexscan = on;
SET enable_bitmapscan = on;
SET enable_indexonlyscan = on;

EXPLAIN (ANALYZE, BUFFERS)
SELECT
    COALESCE(SUM(amount) FILTER (WHERE transaction_type = 'Money_In'), 0) AS total_money_in,
    COALESCE(SUM(amount) FILTER (WHERE transaction_type = 'Money_Out'), 0) AS total_money_out
FROM transactions_ledger
WHERE transaction_date BETWEEN DATE '2024-01-01' AND DATE '2024-12-31';

-- ============================================================================
-- BENCHMARK B: Paginated Chronological Ledger (LIMIT 50)
-- ============================================================================
\echo '=== BENCHMARK B1: Paginated Ledger LIMIT 50 (Sequential Scan FORCED) ==='
SET enable_indexscan = off;
SET enable_bitmapscan = off;
SET enable_indexonlyscan = off;

EXPLAIN (ANALYZE, BUFFERS)
SELECT id, transaction_date, transaction_type, category, amount
FROM transactions_ledger
WHERE transaction_date BETWEEN DATE '2025-01-01' AND DATE '2025-12-31'
ORDER BY transaction_date DESC, id DESC
LIMIT 50 OFFSET 0;

\echo '=== BENCHMARK B2: Paginated Ledger LIMIT 50 (Index Scan ENABLED) ==='
SET enable_indexscan = on;
SET enable_bitmapscan = on;
SET enable_indexonlyscan = on;

EXPLAIN (ANALYZE, BUFFERS)
SELECT id, transaction_date, transaction_type, category, amount
FROM transactions_ledger
WHERE transaction_date BETWEEN DATE '2025-01-01' AND DATE '2025-12-31'
ORDER BY transaction_date DESC, id DESC
LIMIT 50 OFFSET 0;

-- ============================================================================
-- BENCHMARK C: Category + Date Range Lookup
-- ============================================================================
\echo '=== BENCHMARK C1: Category + Date Lookup (Sequential Scan FORCED) ==='
SET enable_indexscan = off;
SET enable_bitmapscan = off;
SET enable_indexonlyscan = off;

EXPLAIN (ANALYZE, BUFFERS)
SELECT id, transaction_date, description, amount
FROM transactions_ledger
WHERE category = 'Ingredients'
  AND transaction_date >= DATE '2025-06-01'
ORDER BY transaction_date DESC
LIMIT 50;

\echo '=== BENCHMARK C2: Category + Date Lookup (Index Scan ENABLED) ==='
SET enable_indexscan = on;
SET enable_bitmapscan = on;
SET enable_indexonlyscan = on;

EXPLAIN (ANALYZE, BUFFERS)
SELECT id, transaction_date, description, amount
FROM transactions_ledger
WHERE category = 'Ingredients'
  AND transaction_date >= DATE '2025-06-01'
ORDER BY transaction_date DESC
LIMIT 50;
