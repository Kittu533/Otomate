# Current Implementation Status

Last updated: `2026-07-04`

## Completed

### MVP role workflows

- `US-A1` CRUD Kategori
- `US-A2` CRUD Product & Jasa Service
- `US-A3` CRUD User & Kelola Akun
- `US-A4` CRUD Stok & Bahan Baku
- `US-A5` History Transaksi & Void
- `US-A6` Kelola Keuangan Dasar
- `US-M1` Input Data Customer & Kendaraan
- `US-M2` Input Jenis Service
- `US-M3` Input Part yang Dipakai
- `US-M4` Generate Invoice & Catat Pembayaran
- `US-O1` Dashboard Revenue
- `US-O2` Riwayat Transaksi
- `US-C1` Lihat Riwayat Service
- `US-C2` Lihat Invoice/Histori Pembayaran

### Extra features already implemented

- Supplier management
- Purchase order management
- Mekanik assignment and daily job queue
- Service reminder rules and reminder generation command
- Customer self-service booking flow
- Customer-admin-mekanik booking workflow with admin slot validation, mekanik assignment, and detailed progress statuses
- Customer service review flow
- Owner export for trends, transactions, and mekanik performance
- Digital payment minimal flow with manual sync
- Owner approval for large expense transactions
- HPP snapshot and owner margin/trend reporting

### Verification done

- `php artisan test` passed: `154 tests`, `885 assertions`
- `npm run build` passed
- `php artisan migrate:fresh --seed` passed via local SQLite database

## Remaining TODO

### Operational gaps

- Add explicit backup workflow or script for daily database backup
- Add restore instructions paired with the backup workflow
- Re-run manual browser walkthrough when in-app browser backend is available

### Environment-specific follow-up

- Re-verify `migrate:fresh --seed` on the intended MySQL local environment

## Blocked

- Manual browser walkthrough is blocked in this session because in-app browser backend `iab` is unavailable

## Reference

- Acceptance checklist: `docs/implementation/mvp_acceptance_checklist.md`
- Locked MVP scope: `docs/scope/01_mvp_scope_lock.md`
