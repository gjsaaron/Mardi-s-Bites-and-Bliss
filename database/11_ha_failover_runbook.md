# PostgreSQL 18 High Availability (Week 14 Physical Streaming Replication) Runbook

This runbook configures **SERVER1 (Primary: `<PRIMARY_IP>:5432`)** and **SERVER2 (Hot Standby: `<STANDBY_IP>:5432`)** on Windows 10/11 using asynchronous physical streaming replication, manual promotion, and automatic PHP multi-host failover via libpq `target_session_attrs=read-write`.

> **libpq Parity Note (Native `pgsql` vs. `PDO_PGSQL`):**  
> `shared/config/database.php` uses native PHP `pgsql` (`pg_connect(..., PGSQL_CONNECT_FORCE_NEW)` + `pg_query_params`) rather than `PDO_PGSQL`, per project DBA rules. Both extensions sit on top of the exact same PostgreSQL `libpq` client library—so comma-separated `DB_HOST=<PRIMARY_IP>,<STANDBY_IP>`, `DB_PORT=5432,5432`, `target_session_attrs=read-write`, `connect_timeout=3`, non-persistent connections, and clean HTTP `503` JSON handling on total outage behave identically to the Week 14 `PDO_PGSQL` multi-host failover pattern.

---

## 1. Pre-Flight Check & Windows Firewall (Run on BOTH Servers)

Set PowerShell variables and verify identical PostgreSQL major versions (PostgreSQL 18) on both machines:
```powershell
$PGVER = '18'
$PGBIN = "C:\Program Files\PostgreSQL\$PGVER\bin"
$PGDATA = "C:\Program Files\PostgreSQL\$PGVER\data"
$PGSERVICE = "postgresql-x64-$PGVER"

& "$PGBIN\psql.exe" --version
Get-Service -Name $PGSERVICE
```

Allow inbound TCP port `5432` in Windows Defender Firewall on **both** `SERVER1` and `SERVER2` (elevated PowerShell — replace `<LAN_CIDR>`, e.g. `192.168.1.0/24`):
```powershell
New-NetFirewallRule `
    -DisplayName "PostgreSQL TCP 5432" `
    -Direction Inbound `
    -Protocol TCP `
    -LocalPort 5432 `
    -RemoteAddress <LAN_CIDR> `
    -Action Allow

Get-NetFirewallRule -DisplayName "PostgreSQL TCP 5432" | Get-NetFirewallPortFilter
```

Verify network reachability between servers:
```powershell
# Run on SERVER2 -> tests SERVER1
Test-NetConnection -ComputerName <PRIMARY_IP> -Port 5432
# Expected: TcpTestSucceeded : True
```

---

## 2. Primary (`SERVER1`) Configuration (`postgresql.conf` & `pg_hba.conf`)

### A. Edit `postgresql.conf` on `SERVER1`
Open `$PGDATA\postgresql.conf` and ensure the following parameters are uncommented and set (edit existing lines rather than adding duplicates):
```ini
listen_addresses = '*'
port = 5432
wal_level = replica
max_wal_senders = 10
max_replication_slots = 10
wal_keep_size = 1024MB
hot_standby = on
wal_log_hints = on
password_encryption = scram-sha-256
```

### B. Edit `pg_hba.conf` (Bidirectional Replication Rules on BOTH Servers)
Add **both** `SERVER1` (`<SERVER1_IP>`) and `SERVER2` (`<SERVER2_IP>`) to `pg_hba.conf` on `SERVER1` (and confirm `SERVER2` inherits/retains both entries after `pg_basebackup`) so failback/switchback never stalls on authentication errors:
```ini
# Bidirectional physical streaming replication (allows failover AND switchback)
host    replication             replicator              <SERVER2_IP>/32         scram-sha-256
host    replication             replicator              <SERVER1_IP>/32         scram-sha-256

# Application & Admin LAN connections
host    mardis_bites_and_bliss  mardis_public_role      <LAN_CIDR>              scram-sha-256
host    mardis_bites_and_bliss  mardis_admin_role       <LAN_CIDR>              scram-sha-256
host    mardis_bites_and_bliss  postgres                <LAN_CIDR>              scram-sha-256
```

### C. Restart `SERVER1`, Verify Settings & Confirm `replicator` Role
```powershell
Restart-Service -Name $PGSERVICE
Get-Service -Name $PGSERVICE
```

Ensure `database/10_ha_replication_role.sql` has been executed on `SERVER1`, then verify:
```sql
SHOW listen_addresses;
SHOW wal_level;
SHOW max_wal_senders;
SHOW max_replication_slots;
SHOW wal_keep_size;
SHOW wal_log_hints;
SHOW hot_standby;
SHOW full_page_writes;
SELECT rolname, rolreplication, rolcanlogin, rolsuper FROM pg_roles WHERE rolname = 'replicator';
```

---

## 3. Build Standby (`SERVER2`) via `pg_basebackup` & Restore Windows ACLs

Run on **SERVER2** in an **elevated PowerShell**:
```powershell
$PGVER = '18'
$PGBIN = "C:\Program Files\PostgreSQL\$PGVER\bin"
$PGDATA = "C:\Program Files\PostgreSQL\$PGVER\data"
$PGSERVICE = "postgresql-x64-$PGVER"

# 1. Stop Standby PostgreSQL service
Stop-Service -Name $PGSERVICE -ErrorAction Stop
Get-Service -Name $PGSERVICE

# 2. Rename SERVER2's existing data folder as a backup
$OLD = "data_old_$(Get-Date -Format yyyyMMdd_HHmmss)"
Rename-Item -Path $PGDATA -NewName $OLD
if (Test-Path $PGDATA) {
    throw "STOP: original PGDATA path still exists."
}

# 3. Clone Primary (1M+ rows) with -R (writes standby.signal & primary_conninfo)
& "$PGBIN\pg_basebackup.exe" `
    -h <PRIMARY_IP> `
    -p 5432 `
    -U replicator `
    -D "$PGDATA" `
    -F p `
    -X stream `
    -P `
    -R `
    -W

# 4. Verify standby files exist
if (-not (Test-Path "$PGDATA\PG_VERSION")) { throw "STOP: PG_VERSION missing." }
if (-not (Test-Path "$PGDATA\standby.signal")) { throw "STOP: standby.signal missing." }
```

Confirm/set `primary_conninfo` in `$PGDATA\postgresql.auto.conf` (include `application_name=server2` for clear `pg_stat_replication` monitoring):
```ini
primary_conninfo = 'host=<PRIMARY_IP> port=5432 user=replicator password=<REPLICATOR_PASSWORD> application_name=server2'
```

**Restore Windows service-account ACLs on `$PGDATA`** (required so the Windows PostgreSQL service can read/write the newly cloned directory) and start `SERVER2`:
```powershell
$serviceAccount = (Get-CimInstance Win32_Service -Filter "Name='$PGSERVICE'").StartName
Write-Host "PostgreSQL service account: $serviceAccount"

icacls "$PGDATA" /grant "${serviceAccount}:(OI)(CI)F" /T

Start-Service -Name $PGSERVICE -ErrorAction Stop
Get-Service -Name $PGSERVICE
```

---

## 4. Verify Live Streaming Replication (pgAdmin / `psql`)

1. **On `SERVER1` (Primary — WAL Sender):**
   ```sql
   SELECT application_name, client_addr, state, sync_state, sent_lsn, write_lsn, flush_lsn, replay_lsn
   FROM pg_stat_replication;
   ```
   *(Expected: 1 row for `server2` with `state = 'streaming'`.)*
2. **On `SERVER2` (Standby — WAL Receiver):**
   ```sql
   SELECT inet_server_addr(), pg_is_in_recovery();
   SHOW transaction_read_only;
   SELECT status, sender_host, sender_port, latest_end_lsn FROM pg_stat_wal_receiver;
   SELECT COUNT(*) FROM transactions_ledger;
   ```
   *(Expected: `pg_is_in_recovery() = true`, `transaction_read_only = on`, `status = 'streaming'`, and `1,000,000+` rows matching Primary.)*
3. **End-to-End Write Sync Test:** Insert a test booking or expense on `SERVER1`, then immediately query it on `SERVER2` to confirm real-time replication.

---

## 5. Configure Web Server `.env` for Automatic Multi-Host Failover

Update `.env` on the PHP/Apache web server:
```env
DB_HOST=<PRIMARY_IP>,<STANDBY_IP>
DB_PORT=5432,5432
DB_NAME=mardis_bites_and_bliss
DB_CONNECT_TIMEOUT=3
DB_TARGET_SESSION_ATTRS=read-write
```
Because `shared/config/database.php` opens fresh non-persistent `libpq` connections (`PGSQL_CONNECT_FORCE_NEW`) with `target_session_attrs=read-write` and `connect_timeout=3`, PHP automatically connects only to the writable Primary node—and returns HTTP `503` JSON (`Database service is temporarily unavailable.`) if no writable node is available.

---

## 6. Live Failover Demo Script (For Defense Panel)

1. **Baseline Check:** Open `GET /api/system/health.php` (or Owner Settings → Database Node Health) and `GET /api/system/replication.php`:
   - Confirm `"server_addr": "<PRIMARY_IP>"`, `"node_role": "PRIMARY"`, `"is_in_recovery": false`, and `server2` streaming.
2. **Pre-Failover Write:** Record a live booking or expense and verify it appears immediately on `SERVER2`.
3. **Fence & Stop Primary (`SERVER1`):** Stop writes, stop the service, and disable startup to prevent split-brain:
   ```powershell
   Stop-Service -Name $PGSERVICE -ErrorAction Stop
   Set-Service -Name $PGSERVICE -StartupType Disabled
   Get-Service -Name $PGSERVICE
   ```
   - *(Expected intermediate check)* Refreshing `GET /api/system/health.php` returns HTTP `503` because `SERVER2` is still a read-only standby (proving libpq never routes writes to a read-only replica).
4. **Verify WAL Replay & Promote `SERVER2`:**
   ```sql
   -- Confirm SERVER2 has replayed all received WAL
   SELECT pg_last_wal_receive_lsn() AS received_lsn,
          pg_last_wal_replay_lsn()  AS replayed_lsn,
          pg_last_wal_receive_lsn() = pg_last_wal_replay_lsn() AS received_wal_replayed;

   -- Promote Standby to Primary (wait up to 60s)
   SELECT pg_promote(true, 60);
   SELECT pg_is_in_recovery();
   SHOW transaction_read_only;
   ```
   *(Expected: `pg_is_in_recovery() = false` and `transaction_read_only = off`. Alternative CLI command: `& "$PGBIN\pg_ctl.exe" promote -D "$PGDATA"`.)*
5. **Confirm Automatic PHP Failover (No Apache Restart):**
   - Refresh `GET /api/system/health.php` → `"server_addr"` flips automatically to `"<STANDBY_IP>"` and `"node_role": "PRIMARY"`.
   - Submit a post-failover booking or expense → succeeds immediately against the promoted `SERVER2`.

---

## 7. 3-Phase Switchback (Restore Original `SERVER1` = Primary, `SERVER2` = Standby)

Never start the old `SERVER1` directly with its pre-failover data directory—`SERVER2` is on a new timeline and starting both as primaries causes split-brain.

### Phase A — Rejoin `SERVER1` as a Standby of `SERVER2`
Run on **SERVER1** (elevated PowerShell):
```powershell
Stop-Service -Name $PGSERVICE -ErrorAction SilentlyContinue
Set-Service -Name $PGSERVICE -StartupType Disabled

$OLD = "data_old_after_failover_$(Get-Date -Format yyyyMMdd_HHmmss)"
if (Test-Path $PGDATA) { Rename-Item -Path $PGDATA -NewName $OLD }
if (Test-Path $PGDATA) { throw "STOP: PGDATA must be absent before pg_basebackup." }

& "$PGBIN\pg_basebackup.exe" `
    -h <STANDBY_IP> -p 5432 -U replicator `
    -D "$PGDATA" -F p -X stream -P -R -W
```
Update `primary_conninfo` in `SERVER1`'s `$PGDATA\postgresql.auto.conf`:
```ini
primary_conninfo = 'host=<STANDBY_IP> port=5432 user=replicator password=<REPLICATOR_PASSWORD> application_name=server1'
```
Restore Windows ACLs and start `SERVER1` as Standby:
```powershell
$serviceAccount = (Get-CimInstance Win32_Service -Filter "Name='$PGSERVICE'").StartName
icacls "$PGDATA" /grant "${serviceAccount}:(OI)(CI)F" /T
Set-Service -Name $PGSERVICE -StartupType Manual
Start-Service -Name $PGSERVICE -ErrorAction Stop
```
Verify on `SERVER1`: `pg_is_in_recovery() = true`, `pg_stat_wal_receiver` is `streaming`, and post-failover rows written on `SERVER2` are now present on `SERVER1`.

### Phase B — Planned Switchback to `SERVER1`
1. Stop application writes/cron jobs, then run on **`SERVER2` (current Primary)**:
   ```sql
   CHECKPOINT;
   SELECT pg_current_wal_flush_lsn() AS target_lsn;
   ```
2. Verify catch-up on **`SERVER1` (Standby)** using the exact LSN returned above:
   ```sql
   SELECT pg_last_wal_replay_lsn() AS replayed_lsn,
          pg_last_wal_replay_lsn() >= '<TARGET_LSN>'::pg_lsn AS caught_up;
   ```
3. Once `caught_up = true`, fence **`SERVER2`**:
   ```powershell
   Stop-Service -Name $PGSERVICE -ErrorAction Stop
   Set-Service -Name $PGSERVICE -StartupType Disabled
   ```
4. Promote **`SERVER1`** back to Primary:
   ```sql
   SELECT pg_promote(true, 60);
   SELECT pg_is_in_recovery();
   SHOW transaction_read_only;
   ```
   Refresh `GET /api/system/health.php` to confirm PHP automatically reconnects to `<PRIMARY_IP>`.

### Phase C — Rebuild `SERVER2` as `SERVER1`'s Standby
Repeat Section 3 on `SERVER2` (rename old `$PGDATA`, run `pg_basebackup -h <PRIMARY_IP> ...`, set `application_name=server2`, run `icacls`, re-enable and start `$PGSERVICE`) and re-verify `pg_stat_replication` and `pg_stat_wal_receiver`. *(Note: `pg_rewind` can also rejoin a former primary faster when `wal_log_hints = on`, though `pg_basebackup` is cleaner and easier to verify during lab demonstrations.)*
