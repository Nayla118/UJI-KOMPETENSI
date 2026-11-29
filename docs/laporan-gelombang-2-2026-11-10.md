# Laporan — Gelombang 2: PDF, E-ticket Offline, Kredit Refund

Tanggal: 2026-11-10
Ruang lingkup: Backend + Android
Status: Selesai. 497 test backend (10 baru) dan 187 test Android (5 baru) lulus.

---

## 1. Invoice PDF asli

- Dependency baru: `barryvdh/laravel-dompdf` (v3.1).
- `InvoiceService::renderPdf()` merender template invoice yang sama dengan versi
  HTML, jadi hasil cetak dan unduhan tidak mungkin berbeda.
- Endpoint `GET /api/bookings/{id}/invoice.pdf` (throttle 10/menit):
  - booking lunas → `application/pdf`, lampiran `invoice-INV-….pdf`;
  - booking orang lain → 404;
  - belum lunas → 409.
- File benar-benar biner PDF (diawali `%PDF-`), diuji di `InvoicePdfTest`
  (3 tes).

**Catatan audit dependensi:** `composer audit` melaporkan 5 advisory pada
`symfony/http-kernel`, `symfony/mailer`, dan `symfony/routing` (bawaan Laravel,
bukan dari dompdf). Disarankan `composer update` pada jendela pemeliharaan
berikutnya; belum dijalankan agar rilis ini tidak berubah di luar lingkup.

## 2. E-ticket offline (Android)

- Saat e-ticket berhasil dimuat, JSON-nya disimpan per booking di
  `SharedPreferences` (terhapus saat logout).
- Saat jaringan gagal, aplikasi memakai salinan terakhir bila masih layak:
  - `OfflineTicketCodec` menyimpan waktu simpan, id booking, dan tiket;
  - salinan lebih tua dari **30 hari** atau payload rusak diabaikan;
  - QR tetap token bertanda tangan server, jadi salinan offline tidak bisa
    dipakai dua kali atau setelah reschedule (versi token naik).
- Diuji lewat `OfflineTicketCodecTest` (5 tes): round-trip, payload rusak,
  salinan segar, kedaluwarsa, dan waktu simpan di masa depan.

## 3. Kredit refund (voucher)

Aturan (default, dapat diubah): **100% dari yang dibayar**, berlaku **6 bulan**
(`TRAVELO_CREDIT_VALID_MONTHS`), bisa dipakai untuk paket apa pun.

### 3.1 Skema

- `refund_credits`: `user_id`, `booking_id`, `change_request_id`, `code`,
  `amount`, `remaining_amount`, `status` (`active|used|expired`),
  `expires_at`, `note`.
- `bookings.credit_amount`: berapa rupiah dari total yang dibayar dengan kredit.
- `booking_change_requests.refund_method`: `transfer` (default) atau `credit`.

### 3.2 Alur

1. Traveller mengajukan pembatalan dengan `refund_method=credit`.
2. Saat admin menyetujui:
   - kredit yang pernah dipakai booking itu **dikembalikan**;
   - kredit baru diterbitkan **100% dari jumlah dibayar**, tanpa memandang
     H-3/H-2 (beda dari transfer yang 50% di bawah H-3);
   - status refund langsung `refunded`, `refunded_at` terisi, kode kredit
     disimpan di `refund_reference`;
   - push + email konfirmasi refund dikirim.
3. Saat booking baru, traveller dapat mengirim `use_credit=true`:
   - saldo dipakai FIFO (yang paling cepat kedaluwarsa lebih dulu), dengan
     row lock agar dua booking bersamaan tidak memakai saldo yang sama;
   - `total_price = subtotal - diskon - kredit`;
   - kredit **tidak boleh digabung** dengan kode promo (422).
4. Booking kedaluwarsa/batal mengembalikan kredit yang dipakai.
5. `travelo:expire-credits` (harian 03:00) menandai kredit lewat masa berlaku;
   saldo tidak lagi menghitungnya.

### 3.3 API & Android

- `GET /api/credits` → `balance`, `valid_months`, daftar kredit aktif.
- Android: layar booking memuat saldo; bila ada, muncul checkbox
  **"Use travel credit · Rp …"**, total di bawah otomatis dikurangi dan
  promo dikosongkan saat kredit dipakai.

## 4. Pengujian

- `InvoicePdfTest` — 3 tes.
- `RefundCreditTest` — 8 tes: kredit 100% walau H-1, pemakaian penuh/sebagian,
  promo+kredit ditolak, pengembalian saat booking kedaluwarsa, pengembalian saat
  pembatalan, endpoint saldo, dan expire-credits.
- Suite backend: **497 passed / 2.599 assertions**.
- Android: **187 tes**, `compileDebugKotlin` + `testDebugUnitTest`
  **BUILD SUCCESSFUL**.
