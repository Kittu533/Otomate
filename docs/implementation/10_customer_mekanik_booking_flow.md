# Customer-Mekanik Booking Flow

## Status

Implemented as of `2026-07-04`.

## Ringkasan Flow

1. Customer membuat booking dengan memilih kendaraan, tanggal, jam, dan keluhan.
2. Booking masuk sebagai `requested`.
3. Admin review booking dan memvalidasi kapasitas slot sebelum confirm.
4. Jika slot tersedia, admin mengubah status menjadi `confirmed`.
5. Admin assign booking `confirmed` ke mekanik yang aktif, lalu booking menjadi `assigned`.
6. Mekanik assigned memperbarui status secara berurutan: `checked_in -> inspection -> in_progress -> ready_for_pickup -> done`.

## Aturan Operasional

- Customer hanya memilih tanggal dan jam. Customer tidak memilih mekanik saat booking.
- Validasi kapasitas slot dilakukan saat admin confirm booking, bukan saat customer submit request.
- Kapasitas slot memakai env `WORKSHOP_BOOKING_SLOT_CAPACITY`.
- Hanya mekanik aktif yang boleh dipilih admin saat assignment.
- Customer dapat melihat status detail booking dan catatan admin pada halaman detail booking.

## Ownership Status

| Status | Diubah oleh |
| --- | --- |
| `requested` | Customer |
| `confirmed` | Admin |
| `assigned` | Admin |
| `checked_in` | Mekanik assigned |
| `inspection` | Mekanik assigned |
| `in_progress` | Mekanik assigned |
| `ready_for_pickup` | Mekanik assigned |
| `done` | Mekanik assigned |
| `rejected` | Admin |
| `cancelled` | Customer atau Admin |
