# Customer-Mekanik Booking Flow

## Status

Implemented as of `2026-07-04`.

## Ringkasan Flow

1. Customer membuat booking dengan memilih kendaraan, tanggal, jam, dan keluhan.
2. Booking masuk sebagai `requested`.
3. Customer submit booking dengan validasi ketersediaan slot.
4. Admin review booking dan memvalidasi ulang kapasitas slot sebelum confirm.
5. Admin assign booking `confirmed` ke mekanik yang aktif, lalu booking menjadi `assigned`.
6. Hanya mekanik yang sedang assigned pada service yang boleh melihat detail service dan memperbarui status secara berurutan: `checked_in -> inspection -> in_progress -> ready_for_pickup -> done`.

## Aturan Operasional

- Customer tidak memilih mekanik saat booking; untuk scheduling customer memilih tanggal dan jam, sementara kendaraan dan keluhan tetap wajib diisi.
- Validasi kapasitas slot dilakukan saat customer submit booking dan divalidasi ulang saat admin confirm booking.
- Kapasitas slot memakai env `WORKSHOP_BOOKING_SLOT_CAPACITY`.
- Hanya mekanik aktif dengan role `mekanik` yang boleh dipilih admin saat assignment, dan validasi itu diulang lagi saat assignment diproses di transaksi.
- Customer dapat melihat status detail booking dan catatan admin pada halaman detail booking.
- Customer hanya dapat cancel booking selama masih `requested` atau `confirmed`, dan cancel ditolak bila booking sudah terhubung ke service.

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
| `cancelled` | Customer |
