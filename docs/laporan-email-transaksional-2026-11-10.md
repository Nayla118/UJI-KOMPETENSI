# Laporan Fitur — Email Transaksional Traveller

Tanggal: 2026-11-10
Ruang lingkup: Backend (Laravel) + dokumentasi
Status: Terimplementasi dan terverifikasi. 414 test backend lulus (12 test baru), Pint bersih.

---

## 1. Masalah yang diselesaikan

Sebelumnya satu-satunya email yang dikirim aplikasi adalah kode OTP login
(`app/Mail/LoginOtpMail.php`). Traveller yang sudah membayar tidak punya bukti
tertulis di kotak masuk: tidak ada kuitansi, tidak ada pemberitahuan saat
tanggal berubah, dan tidak ada konfirmasi refund. Untuk agen travel, tiga email
itu termasuk ekspektasi dasar — dan semuanya juga berguna sebagai bukti saat
traveller menghubungi layanan pelanggan.

---

## 2. Yang ditambahkan

### 2.1 Tiga mailable (queued)

Semua di `app/Mail/` dan `implements ShouldQueue`, dengan versi HTML + teks:

| Mailable | Pemicu | Isi |
|---|---|---|
| `BookingPaidMail` | Transisi `pending` → `paid` di `MidtransService::syncBookingPaymentStatus()` | Kode booking, nomor invoice, paket, destinasi, tanggal kunjungan, jumlah pengunjung, metode pembayaran, waktu bayar, total dibayar, dan peringatan bila dokumen pengunjung belum lengkap |
| `BookingRescheduledMail` | `BookingChangeService::approve()` untuk tipe `reschedule` | Tanggal lama, tanggal baru, pengingat tiket lama tidak berlaku, catatan admin |
| `RefundCompletedMail` | `BookingChangeService::markRefunded()` (manual) dan `ProcessAutoRefund` sukses | Nominal snapshot, referensi refund, waktu kirim, catatan 1–7 hari kerja |

### 2.2 Layout email bersama

- `resources/views/components/emails/layout.blade.php` — komponen anonim
  bergaya brand "Cute & Dreamy" (header Rosewood, kartu Vanilla Cream, footer
  Blush Mist), responsif dan aman untuk klien email (tabel + inline style).
- `resources/views/emails/partials/row.blade.php` — baris label/nilai.

### 2.3 Service pengirim

`app/Services/TravelerMailer.php`:

- memeriksa `config('travelo.email.notifications')` (env
  `TRAVELO_EMAIL_NOTIFICATIONS`, default `true`),
- menolak alamat kosong/tidak valid dan hanya menulis log,
- memakai `Mail::to()->queue()` sehingga tidak pernah memblokir webhook,
- menangkap semua `Throwable` → log, tidak pernah mengubah status bisnis.

### 2.4 Aturan keamanan

- **Tanpa token tiket.** QR dan kode cadangan adalah kredensial gerbang dan
  email mudah diteruskan; email hanya memuat kode referensi (`TRV-######`) dan
  mengarahkan traveller membuka e-ticket di aplikasi.
- **Sekali kirim.** Receipt hanya dikirim pada transisi ke `paid`. Job webhook
  yang dikirim ulang tidak menghasilkan email kedua (sudah ada early-return
  idempoten di `MidtransService`).
- **Refund 0 tidak mengirim email.** `markRefunded()` menolak nominal ≤ 0, jadi
  tidak ada "refund terkirim" palsu.
- Email memakai locale aplikasi; teks Indonesia tersedia di
  `lang/id/travelo.php` (`travelo.emails.*`).

### 2.5 Konfigurasi

`.env.example`:

```env
TRAVELO_EMAIL_NOTIFICATIONS=true
```

---

## 3. Pengujian

`tests/Feature/TravelerEmailTest.php` — 12 tes:

1. pembayaran `settlement` mengantrekan satu `BookingPaidMail`,
2. webhook ulang tidak menambah email,
3. isi receipt memuat referensi, nama paket, tanggal, dan `IDR 2.000.000`,
4. receipt tidak memuat token tiket atau kode cadangan,
5. email dirender dalam Bahasa Indonesia saat locale `id`,
6. `TRAVELO_EMAIL_NOTIFICATIONS=false` membungkam semua email,
7. user tanpa alamat email dilewati tanpa mengubah status pembayaran,
8. approval perubahan tanggal mengirim email dengan tanggal baru,
9. penolakan perubahan tanggal tidak mengirim email,
10. refund manual mengirim email berisi nominal + referensi bank,
11. refund nominal 0 tidak mengirim email,
12. kegagalan transport mail tidak mengubah `bookings`/`payments`.

Suite penuh: **414 passed**, 2.304 assertions, `pint --test` bersih.

### 3.1 Bukti end-to-end

1. Mailable nyata diantrekan ke tabel `jobs` (antrean `default`).
2. Worker memprosesnya: `App\Mail\BookingPaidMail ... DONE`, `jobs=0`, `failed=0`.
3. Provider **Brevo menerima pesan** — log mencatat
   `Brevo accepted email {"messageId":"<...@smtp-relay.mailin.fr>"}`.
4. Listener email menggunakan alamat probe `probe@example.test`; user + booking
   probe dihapus setelah verifikasi sehingga tidak ada data uji tertinggal.

Catatan: worker tersebut memakai transport Brevo dari `.env` (bukan `log`),
sehingga bukti di atas benar-benar melewati provider, bukan hanya driver log.

---

## 4. Batasan

- **Belum diverifikasi** bahwa email masuk ke inbox (perlu akses ke kotak masuk
  penerima); yang terbukti adalah provider menerima pesan. Semua test memakai
  `Mail::fake()` sehingga tidak ada email nyata dari test suite.
- Belum ada email untuk **pembatalan disetujui** (cancellation) dan pengingat
  H-1 versi email; keduanya kandidat pekerjaan berikutnya.
- Lampiran invoice (HTML/PDF) belum ada — invoice tetap diunduh dari aplikasi.
- Email bergantung pada queue worker (§18); jika worker mati, email menunggu di
  tabel `jobs` sampai worker dijalankan.
