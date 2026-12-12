# PostgreSQL 18 High Availability (Option 2: Two-Machine Physical Streaming Replication) Runbook

This runbook configures **Machine 1 (Primary: `<PRIMARY_IP>:5432`)** and **Machine 2 (Hot Standby: `<STANDBY_IP>:5432`)** on Windows for automatic PHP failover via libpq `target_session_attrs=read-write`.

---

## 1. Pre-Flight Version Check & Windows Firewall (Run on BOTH Machines)

Verify identical major PostgreSQL version on both machines (PostgreSQL 18):
```powershell
psql --version
Get-Service postgresql*
```

Allow inbound TCP port `5432` in Windows Defender Firewall (elevated PowerShell):
```powershell
New-NetFirewallRule -DisplayName "PostgreSQL 5432 (LAN HA)" -Direction Inbound -Protocol TCP -LocalPort 5432 -Action Allow
```

Verify network reachability from Machine 2 to Machine 1:
```powershell
Test-NetConnection -ComputerName <PRIMARY_IP> -Port 5432
```

---

## 2. Primary (`Machine 1`) Configuration (`postgresql.conf` & `pg_hba.conf`)

Locate the PostgreSQL data directory (typically `C:\Program Files\PostgreSQL\18\data`).

### A. Edit `postgresql.conf` on Machine 1
Ensure the following settings are uncommented and set:
```ini
listen_addresses = '*'
port = 5432
wal_level = replica
max_wal_senders = 10
max_replication_slots = 10
wal_keep_size = '512MB'
hot_standby = on
```

### B. Edit `pg_hba.conf` on Machine 1
Add these lines (replace `<STANDBY_IP>` and `<LAN_CIDR>`, e.g. `192.168.1.0/24`):
```ini
# Streaming replication from Standby (Machine 2)
host    replication             replicator              <STANDBY_IP>/32         scram-sha-256

# Application & Admin LAN connections
host    mardis_bites_and_bliss  mardis_public_role      <LAN_CIDR>              scram-sha-256
host    mardis_bites_and_bliss  mardis_admin_role       <LAN_CIDR>              scram-sha-256
host    mardis_bites_and_bliss  postgres                <LAN_CIDR>              scram-sha-256
```

### C. Restart Primary & Create Physical Replication Slot
```powershell
Restart-Service postgresql-x64-18 -Force
psql -h localhost -U postgres -d mardis_bites_and_bliss -c "SELECT pg_create_physical_replication_slot('standby_slot_1');"
```
*(Ensure `database/10_ha_replication_role.sql` has already been executed on Primary so the `replicator` role exists.)*

---

## 3. Clone 1M-Row Database onto Standby (`Machine 2`) via `pg_basebackup`

Run on **Machine 2** in an **elevated PowerShell**:
```powershell
# 1. Stop Standby PostgreSQL service
Stop-Service postgresql-x64-18 -Force

# 2. Back up Machine 2's existing data folder
$DataDir = "C:\Program Files\PostgreSQL\18\data"
$BackupDir = "C:\Program Files\PostgreSQL\18\data_old_" + (Get-Date -Format "yyyyMMdd_HHmmss")
Rename-Item -Path $DataDir -NewName $BackupDir
New-Item -ItemType Directory -Path $DataDir | Out-Null

# 3. Clone Primary (including 1,000,000+ rows) and auto-write standby.signal + primary_conninfo (-R)
$env:PGPASSWORD = "MardisReplicator2026!"
& "C:\Program Files\PostgreSQL\18\bin\pg_basebackup.exe" `
    -h <PRIMARY_IP> -p 5432 -U replicator `
    -D $DataDir -Fp -Xs -P -R -S standby_slot_1
Remove-Item Env:PGPASSWORD

# 4. Ensure hot_standby = on and listen_addresses = '*' are set in Machine 2's postgresql.conf, then start
Start-Service postgresql-x64-18
```

---

## 4. Register Both Nodes in pgAdmin & Verify Live Replication

1. In **pgAdmin**, register:
   - `Mardi Primary (Machine 1)` -> Host `<PRIMARY_IP>`, Port `5432`
   - `Mardi Standby (Machine 2)` -> Host `<STANDBY_IP>`, Port `5432`
2. Verify on **Primary**:
   ```sql
   SELECT application_name, client_addr, state, sync_state, sent_lsn, replay_lsn, replay_lag
   FROM pg_stat_replication;
   ```
   *(Expected: 1 row with `state = 'streaming'`.)*
3. Verify on **Standby**:
   ```sql
   SELECT pg_is_in_recovery(); -- Expected: true
   SELECT COUNT(*) FROM transactions_ledger; -- Expected: 1,000,000+
   ```

---

## 5. Update Web Server `.env` for Automatic Multi-Host Failover

On the PHP/Apache web server, update `.env`:
```env
DB_HOST=<PRIMARY_IP>,<STANDBY_IP>
DB_PORT=5432,5432
DB_NAME=mardis_bites_and_bliss
DB_CONNECT_TIMEOUT=5
DB_TARGET_SESSION_ATTRS=read-write
```
Because `shared/config/database.php` passes `target_session_attrs=read-write` and `connect_timeout=5` to `pg_connect()`, libpq automatically skips any unreachable or read-only (`STANDBY`) node and connects only to the active `PRIMARY` (`read-write`) node without restarting Apache or PHP.

---

## 6. Live Failover Demo Script (For Defense Panel)

1. **Baseline Health Check:** Open `http://<WEB_SERVER>/Mardi-s-Bites-and-Bliss/api/system/health.php` in browser or PowerShell:
   - Observe `"server_addr": "<PRIMARY_IP>"`, `"node_role": "PRIMARY"`, `"is_in_recovery": false`, `"ledger_row_count": 1000000`.
2. **Pre-Failover Write:** Submit a test booking or expense (e.g., via `POST /api/finance/expense_create.php`).
3. **Confirm Real-Time Replication:** Query that new row on **Standby** in pgAdmin — it appears immediately.
4. **Simulate Primary Crash (Machine 1):**
   ```powershell
   Stop-Service postgresql-x64-18 -Force
   ```
5. **Promote Standby to Primary (Machine 2):**
   ```sql
   SELECT pg_promote();
   -- Or via CLI: pg_ctl promote -D "C:\Program Files\PostgreSQL\18\data"
   ```
   Verify on Machine 2: `SELECT pg_is_in_recovery();` now returns `false`.
6. **Prove Zero-Downtime PHP Failover (No Apache Restart):**
   - Refresh `GET /api/system/health.php` -> `"server_addr"` flips to `"<STANDBY_IP>"` and `"node_role": "PRIMARY"`.
   - Create a post-failover booking/expense -> succeeds immediately against the promoted Standby.

---

## 7. Recovery & Rejoin (After Primary Comes Back Online)

Once Machine 1 is repaired, **do not** start it as a second Primary (split-brain). Rejoin it as the new Standby:
- **Option A (Fastest — `pg_rewind` if `wal_log_hints = on` or checksums enabled):**
  1. Keep Machine 1 stopped, run `pg_rewind --target-pgdata="C:\Program Files\PostgreSQL\18\data" --source-server="host=<STANDBY_IP> port=5432 user=postgres dbname=postgres"`.
  2. Create `standby.signal` and set `primary_conninfo = 'host=<STANDBY_IP> port=5432 user=replicator password=MardisReplicator2026!'` in `postgresql.auto.conf`.
  3. Start Machine 1's PostgreSQL service.
- **Option B (Clean Re-clone — `pg_basebackup`):**
  - Run the same `pg_basebackup` command from Section 3 on Machine 1 pointing `-h <STANDBY_IP>`, then start Machine 1's PostgreSQL service.
