# Alur Ujung-ke-Ujung Travelo

Dokumen ini menjawab satu pertanyaan: **dari orang membuka aplikasi sampai tiket
dipindai di gerbang, langkahnya apa saja dan di mana dikerjakan.** Setiap alur
menyebutkan layar/endpoint dan bukti uji yang menjaganya.

---

## 1. Alur traveller (Android)

| # | Langkah | Lokasi | Bukti |
|---|---|---|---|
| 1 | Buka aplikasi → login (email OTP atau Google) | `AuthScreen`, `POST /api/auth/*` | `AuthTest`, `OtpTest` |
| 2 | Jelajah destinasi/paket, ketik pencarian | `ExploreScreen` (debounce 350 ms, hasil muncul otomatis; tombol search di keyboard langsung mengeksekusi) | build + `ExploreViewModel` |
| 3 | Buka detail paket: harga dewasa/anak/bayi, titik kumpul, jam kunjungan, operator | `TourPackageDetailScreen` | `TripInfoTest`, `TourPricingTest` |
| 4 | Pilih tanggal & jumlah traveller (3 stepper) | `BookingScreen` | `PartyPricingTest` |
| 5 | Kalau tanggal penuh → **Join the waitlist** | `BookingScreen` | `WaitlistTest` |
| 6 | Isi identitas pengunjung + unggah dokumen | `BookingScreen` | `VisitorIdentityTest` |
| 7 | (Opsional) pakai kredit perjalanan / kode promo | `BookingScreen` | `RefundCreditTest`, `PromoCodeTest` |
| 8 | Buat booking → bayar lewat Snap (QRIS/e-wallet/kartu) | `PaymentScreen`, `POST /api/bookings` | `PaymentTest` |
| 9 | Pembayaran dikonfirmasi webhook → e-ticket terbit | `POST /api/midtrans/notification` | `MidtransWebhookTest` |
| 10 | Buka e-ticket ber-QR (tetap bisa dibuka offline ≤30 hari) | `ETicketDialog` | `OfflineTicketCodecTest` |
| 11 | Unduh invoice PDF / tambahkan ke kalender | `GET /api/bookings/{id}/invoice.pdf`, `/calendar.ics` | `InvoicePdfTest`, `BookingCalendarTest` |
| 12 | Datang: petugas memindai QR | `ScannerScreen`, `POST /api/scanner/scan` | `ScannerTest` |
| 13 | (Bila perlu) ubah tanggal / batalkan → refund transfer atau kredit | `MyBookingsScreen` | `RescheduleRequestTest`, `RefundPolicyTest`, `RefundCreditTest` |
| 14 | Setelah kunjungan: tulis ulasan terverifikasi | `ReviewScreen` | `ReviewTest` |

## 2. Alur admin (web)

| # | Langkah | Lokasi |
|---|---|---|
| 1 | Buka `/` → landing publik dengan destinasi unggulan | `landing.blade.php` |
| 2 | Masuk `/admin/login` → dashboard | `Admin\Auth` |
| 3 | Kelola destinasi, paket (harga dewasa/anak, titik kumpul, jam, operator), kapasitas per tanggal | `/admin/destinations`, `/admin/tour-packages` |
| 4 | Pantau booking & pembayaran | `/admin/bookings`, `/admin/payments` |
| 5 | Setujui/tolak perubahan tanggal & pembatalan; tandai refund terkirim | `/admin/change-requests` |
| 6 | Review dokumen pengunjung yang menunggu | `/admin/visitors` |
| 7 | Lihat riwayat scan seluruh gerbang | `/admin/scanner/history` |
| 8 | Moderasi ulasan, kelola promo, pengguna, laporan | menu masing-masing |

## 3. Alur pemilik destinasi (owner)

1. Login → dashboard owner (otomatis diarahkan dari `/owner`).
2. Mengelola paket **hanya untuk destinasi yang ditugaskan** kepadanya.
3. Melihat booking, kapasitas tanggal, dan pendapatan destinasi miliknya.
4. Tidak dapat melihat data destinasi pemilik lain (diuji di `OwnerScopeTest`).

## 4. Alur petugas gerbang (gate staff)

1. Login staf → layar scanner.
2. Pindai QR → server memvalidasi tanda tangan, versi tiket, status bayar, dan
   status pakai.
3. Hasil: `valid`, `already_used`, `invalid_token`, atau `not_paid`; setiap
   percobaan tercatat di `activity_logs` dan riwayat scan.

## 5. Titik kontrol yang menjaga alur tetap konsisten

- **Kapasitas** dicek di dalam transaksi dengan baris paket dikunci
  (`AvailabilityService`), termasuk saat reschedule disetujui.
- **Harga** selalu dihitung server; klien hanya menampilkan pratinjau.
- **Tiket** menaikkan `ticket_version` saat reschedule, sehingga QR lama mati.
- **Refund** memakai snapshot saat approval; perubahan kebijakan tidak mengubah
  refund yang sudah disetujui.
- **Kredit** memakai row lock; tidak bisa dipakai dua booking bersamaan.
- **Notifikasi** (email/push) bersifat best-effort: kegagalan notifikasi tidak
  pernah membatalkan pembayaran, refund, atau scan.

## 6. Cara memeriksa alur ini sendiri

```bash
# backend
php artisan test
php artisan travelo:queue-status --strict
php artisan schedule:list

# android
cd ../Travelo-Android
./gradlew :app:testDebugUnitTest
```

Panduan klik manual (uji terima) ada di `docs/` laporan terkait; setiap fitur
menyebutkan endpoint dan layar yang harus dilihat.
