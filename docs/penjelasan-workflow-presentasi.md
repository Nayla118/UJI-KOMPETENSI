# Penjelasan Workflow Travelo untuk Presentasi

Dokumen ini disusun dari kode yang benar-benar berjalan di repo, bukan dari
asumsi. Gunakan sebagai bahan latihan sebelum presentasi.

---

## 1. Pitcher 30 detik

> Travelo adalah aplikasi pemesanan paket wisata. Traveller mencari destinasi
> dan paket, memesan, membayar lewat Midtrans, lalu menerima e-ticket ber-QR
> yang ditandatangani server. Di gerbang, petugas memindai QR (atau mengetik
> kode cadangan) dan tiket hanya bisa dipakai sekali pada tanggal kunjungan.
> Admin dan manager mengelola katalog, kuota, promo, pembayaran, pembatalan,
> refund, laporan, dan moderasi ulasan. Backend Laravel adalah satu-satunya
> sumber kebenaran; aplikasi Android tidak pernah menentukan status pembayaran
> atau membuat QR sendiri.

---

## 2. Peta sistem dan aktor

```text
Android (Kotlin + Compose)
   │  HTTPS + Bearer token (Sanctum)
   ▼
Laravel 12 REST API  ──►  Midtrans Snap + webhook
   │
   ├──► SQLite/MySQL (users, bookings, payments, tickets, reviews, ...)
   ├──► Firebase Auth (verifikasi identitas) + FCM (push)
   └──► Panel web (Blade): admin, manager, gate staff
```

Empat aktor:

| Aktor | Masuk lewat | Tugas utama |
| --- | --- | --- |
| **Traveller** | Aplikasi Android | Cari, booking, bayar, tiket, ulasan |
| **Admin** | `/admin` | Semua operasi + scanner semua destinasi |
| **Manager** | `/admin` | Operasi harian, laporan, refund, dokumen, staff; tanpa scanner |
| **Gate staff** | `/staff` | Hanya scan tiket di region yang ditugaskan |

Prinsip yang harus kamu sebut:

1. **Server adalah sumber kebenaran** untuk pembayaran, tiket, kuota, refund.
2. **QR tidak berisi ID booking.** ID booking berurutan dan mudah ditebak.
3. **Setiap perubahan status punya jejak** di `activity_logs`.

---

## 3. Alur traveller (alur utama yang akan ditanya)

### 3.1 Buka aplikasi dan login

1. Pengguna login dengan **Google Sign-In** atau **email/password Firebase**.
2. Firebase memberi **ID token**. Aplikasi mengirim token itu ke
   `POST /api/auth/login`.
3. Backend memverifikasi tanda tangan, issuer, audience, dan masa berlaku token
   lewat Firebase Admin SDK. Backend **tidak** percaya klaim yang sudah
   di-decode di HP.
4. Kalau akun Firebase berbasis email/password belum terverifikasi, pengguna
   harus menyelesaikan **OTP email**:
   - `POST /api/auth/otp/send` → kode 6 digit dikirim ke email.
   - Kode disimpan **hash**, berlaku **5 menit**, maksimal **5 percobaan**,
     kirim ulang minimal **60 detik** sekali.
   - `POST /api/auth/otp/verify` → hanya kode benar yang membuat akun lokal dan
     menerbitkan token.
5. Backend menerbitkan **Sanctum token** (berlaku 30 hari). Token disimpan di
   perangkat dan dikirim sebagai `Authorization: Bearer <token>`.
6. Kalau akun dinonaktifkan admin (`is_active = false`), middleware `active`
   langsung memblokir semua request.

Kalimat presentasi:

> “Firebase membuktikan siapa penggunanya. Tapi hak akses, kuota, dan status
> pembayaran tetap dihitung backend. Jadi token Firebase tidak bisa dipakai
> untuk memalsukan booking.”

### 3.2 Menjelajah katalog

- **Home** menampilkan destinasi populer dan paket pilihan.
- **Explore** punya pencarian dengan debounce 350 ms dan infinite scroll.
- Semua filter diproses **backend**, bukan di HP:
  - kata kunci, kategori (pantai/gunung/budaya/kuliner/alam/kota),
  - lokasi/negara, rentang harga, rating minimum, durasi,
  - ketersediaan pada tanggal tertentu,
  - urutan: terbaru, harga naik/turun, rating, popularitas.
- Rating minimum hanya menghitung ulasan **published**; ulasan yang
  disembunyikan admin tidak boleh menaikkan rating.
- Kalau request membawa token, setiap item mendapat `is_wishlisted`; tanpa token
  field itu tidak dikirim.
- **Detail paket** menampilkan galeri, itinerary per hari, fasilitas yang
  termasuk/tidak, meeting point, syarat, harga per orang, durasi, dan kapasitas.

Kalimat presentasi:

> “Pagination, filter, dan sorting dikerjakan backend supaya hasilnya konsisten
> dan tidak bisa dimanipulasi dari aplikasi.”

### 3.3 Membuat booking

Urutannya: **pilih tanggal dan jumlah orang → isi identitas → upload dokumen →
setujui privasi → booking dibuat → bayar.**

Yang divalidasi server saat `POST /api/bookings`:

1. **Tanggal** format `YYYY-MM-DD` dan tidak boleh sebelum hari ini.
2. **Jumlah orang** tidak boleh melebihi `max_people` paket.
3. **Kuota tanggal** dicek ulang di dalam transaksi database, bukan hanya di UI.
   - Kapasitas default = `max_people`.
   - Admin bisa membuat override kapasitas atau menutup tanggal tertentu.
   - Booking `pending`, `confirmed`, dan `completed` menahan kursi.
   - Pembayaran `failed`/`expired` melepaskan kursi.
4. **Promo** divalidasi ulang di dalam transaksi (harga bisa berubah sejak
   preview): aktif, dalam jadwal, kuota global, batas per user, minimum
   transaksi, dan cakupan paket/destinasi.
5. **Identitas setiap pengunjung**: nama, tipe identitas (KTP/KIA/kartu
   pelajar/lainnya), nomor identitas, tanggal lahir (wajib untuk KIA), telepon
   opsional. Satu orang ditandai sebagai **booker**.
6. **Konsen privasi** wajib jika identitas diisi.
7. **Dokumen identitas** diunggah setelah booking dibuat (karena dokumen butuh
   ID pengunjung). Format JPG/PNG/PDF, maksimal 5 MB, disimpan di **disk
   privat**.
8. **Identitas tersimpan**: booker bisa memakai ulang dokumen dari booking
   sebelumnya, tapi server memastikan tipe dan nomor identitasnya sama.

Hasilnya:

- Booking dibuat dengan `payment_status = pending`,
  `booking_status = pending`, dan `payment_expires_at = sekarang + 60 menit`.
- Kuota ditahan, kuota promo dikurangi, dan audit log dicatat.
- Kalau upload dokumen gagal, booking **tetap disimpan** dan pengguna bisa
  mengulang upload. E-ticket tidak akan terbuka sampai semua dokumen lengkap.

Kalimat presentasi:

> “Kuota dan promo dicek dua kali: saat preview dan saat booking dibuat di
> dalam transaksi. Jadi dua orang yang memesan terakhir tidak bisa sama-sama
> mendapat kursi yang sama.”

### 3.4 Membayar

1. Aplikasi meminta Snap token ke `POST /api/payments/create-snap-token`.
2. Backend memastikan booking milik user, masih `pending`, belum kedaluwarsa,
   dan kursinya masih dipegang.
3. Backend membuat **order_id unik untuk setiap percobaan** dan meminta Snap
   token ke Midtrans. **Server key tidak pernah masuk ke aplikasi.**
4. Snap dibuka di WebView. Pengguna memilih metode: QRIS, GoPay, virtual
   account, kartu, gerai retail, dan metode lain yang didukung Midtrans.
5. Midtrans mengirim **webhook** ke `/api/midtrans/callback` (alias
   `/api/midtrans/notification`).
6. Backend **memverifikasi signature**:
   `SHA512(order_id + status_code + gross_amount + server_key)`.
   Webhook tanpa signature valid ditolak — ini mencegah orang mengaku sudah
   membayar.
7. Status Midtrans dipetakan:
   - `capture` (tanpa challenge) / `settlement` → **paid**
   - `pending` / `authorize` → **pending**
   - `deny` / `failure` / `cancel` → **failed**
   - `expire` → **expired**
   - `refund` / `chargeback` → tetap **paid**, karena refund ditangani terpisah
8. Saat **paid**: `payments.paid_at` diisi, metode dan channel disimpan,
   booking menjadi **confirmed**, dan traveller mendapat push.
9. Setelah kembali dari Snap, aplikasi memanggil `verify-and-sync` (menanyakan
   langsung ke Midtrans semua order milik booking) lalu melakukan **polling
   terbatas** (5 kali, jeda 3 detik) ke status backend. Ini menutup kasus
   webhook yang telat.

Kalau waktu habis:

- Scheduler `travelo:expire-unpaid-bookings` berjalan **setiap menit**.
- Booking `pending` yang lewat `payment_expires_at` dibatalkan, kursi dan kuota
  promo dilepas, dan push dikirim.
- Kalau ternyata pembayaran masuk **setelah** kedaluwarsa:
  - kursi masih tersedia → booking **dihidupkan kembali** menjadi confirmed;
  - kursi sudah diambil orang lain → booking tetap cancelled dan admin
    diberi tahu bahwa refund diperlukan.

Kalimat presentasi:

> “Webhook bisa telat atau gagal. Karena itu aplikasi juga menanyakan status
> langsung ke Midtrans, dan scheduler melepas kursi yang tidak dibayar. Tidak
> ada kursi yang tertahan selamanya.”

### 3.5 E-ticket dan invoice

E-ticket hanya terbit jika:

1. `payment_status = paid` dan `booking_status = confirmed` dengan `paid_at`, **dan**
2. semua pengunjung sudah punya identitas lengkap + dokumen.

Isi QR:

- Payload berisi `booking_id`, `user_id`, `reference` (`TRV-000123`), `version`,
  dan `issued_at`, ditandatangani **HMAC** dengan `APP_KEY`.
- Aplikasi hanya menampilkan; **tidak pernah membuat atau menandatangani** QR.
- Di bawah QR ada **kode cadangan**: `TRV-000123-9F3A` (4 karakter HMAC).
  Referensi saja (`TRV-000123`) **ditolak** karena berurutan dan mudah ditebak.
- Kalau tiket diterbitkan ulang, `ticket_version` naik sehingga QR dan kode
  cadangan lama langsung tidak berlaku.

Invoice:

- Hanya tersedia setelah pembayaran terkonfirmasi (`paid` + `paid_at`).
- Nomor invoice deterministik: `INV-YYYYMM-000123`.
- Satu halaman A4 berisi data pemesan, paket, tanggal kunjungan, rincian harga,
  diskon promo, metode pembayaran, QR, dan kode cadangan.
- Endpoint download mengembalikan HTML siap cetak (`Print → Save as PDF`).
- User lain mendapat 404; invoice tidak pernah membocorkan booking orang lain.

### 3.6 Check-in di gerbang

1. Gate staff login di `/admin/login`, lalu diarahkan ke `/staff/scanner`.
2. Scanner punya empat jalur:
   - kamera langsung (butuh HTTPS atau localhost),
   - foto QR (tetap jalan walau kamera live diblokir),
   - upload gambar QR,
   - **input manual** kode cadangan atau token.
3. Server menerima token/kode lalu:
   - memverifikasi signature token **atau** HMAC kode cadangan;
   - mengecek booking **paid + confirmed**;
   - mengecek tiket **belum dipakai**;
   - mengecek tanggal kunjungan **hari ini** (zona Asia/Jakarta);
   - mengecek destinasi ada di **region** petugas.
4. Redeem memakai satu operasi atomik:

```sql
UPDATE bookings
SET ticket_status = 'used', ticket_used_at = NOW(), ticket_used_by = ?
WHERE id = ?
  AND ticket_status = 'unused'
  AND payment_status = 'paid'
  AND booking_status = 'confirmed'
  AND DATE(booking_date) = ?
```

- Jika satu baris berubah → check-in sukses.
- Jika nol baris → tiket sudah dipakai/berubah, dan petugas melihat alasannya.
- Dua petugas yang scan bersamaan: hanya satu yang berhasil.

5. Setelah sukses, traveller mendapat push “tiket sudah dipakai”, dan scan
   masuk riwayat petugas.
6. Scan kedua kali → **“already used”**. Ini bukti tiket sekali pakai.

Kalimat presentasi:

> “Yang mencegah double entry bukan tampilan, tapi kondisi di query UPDATE.
> Dua request bersamaan pun hanya satu yang bisa mengubah baris.”

### 3.7 Pembatalan dan refund

Syarat mengajukan pembatalan:

- booking milik sendiri,
- sudah **paid + confirmed**,
- tanggal kunjungan **hari ini atau nanti**,
- tiket **belum dipakai**,
- tidak ada permintaan lain yang masih pending.

Alurnya:

1. Traveller mengirim permintaan + alasan.
2. Statusnya `pending`; booking **belum berubah**.
3. Admin/manager meninjau di menu **Change Requests**.
4. Saat **approve**, sistem menyimpan **snapshot kebijakan refund** berdasarkan
   jumlah hari sebelum kunjungan (Asia/Jakarta):
   - **≥ 7 hari → 100%**
   - **3–6 hari → 50%**
   - **< 3 hari → 0%**
   - **Grace window:** jika pembatalan **diajukan** dalam 24 jam setelah
     pembayaran (`TRAVELO_REFUND_GRACE_HOURS`, isi `0` untuk mematikan), refund
     langsung **100%** — melindungi booking last-minute yang dibatalkan hampir
     seketika. Jendela ini dihitung dari **waktu request**, bukan waktu approval,
     supaya review yang lambat tidak menghapus hak traveller.
5. Booking menjadi `cancelled`; kursi dan kuota promo dilepas.
6. Admin bisa **menimpa nominal refund** (misalnya refund goodwill untuk tier 0%
   atau nominal kesepakatan lain) selama refund belum `processing`/`refunded`.
   Perubahan nominal, persentase, dan status dicatat di `activity_logs`.
7. Refund:
   - default: admin menandai **refunded** setelah uang dikembalikan manual;
     nominal refund harus > 0 dan referensi bank/Midtrans boleh disimpan;
   - jika `TRAVELO_AUTO_REFUND=true`: job queue memanggil Midtrans Refund API
     dengan idempotency key, dan statusnya `processing` → `refunded`/`failed`.
8. Traveller menerima push saat refund ditandai terkirim, lalu melihat status,
   nominal, **referensi**, dan **tanggal refund** di detail booking.
9. Di panel admin, refund `pending` yang sudah lebih dari 3 hari disorot sebagai
   *overdue*; kartu ringkasan menampilkan jumlah dan total nominalnya.

Kalimat presentasi:

> “Tier refund dihitung saat approval dan snapshot-nya disimpan, jadi kebijakan
> yang berubah tidak mengubah keputusan lama. Tapi grace window 24 jam dihitung
> dari waktu request, supaya traveller yang membatalkan cepat tidak dirugikan
> oleh review yang lambat. Admin juga tetap bisa menimpa nominal untuk kasus
> goodwill.”

### 3.8 Ulasan terverifikasi

- Ulasan hanya boleh dibuat jika tiket **benar-benar sudah dipakai** di gate
  (`ticket_status = used`), booking paid + confirmed, dan tidak dibatalkan.
- Satu booking hanya boleh menghasilkan **satu ulasan** (dijaga unique index).
- Rating 1–5, komentar opsional.
- Pemilik bisa mengedit/menghapus ulasannya.
- Admin bisa menyembunyikan/menampilkan ulasan dengan alasan.
- Rating destinasi hanya menghitung ulasan **published**.

Kalimat presentasi:

> “Orang tidak bisa menilai destinasi hanya karena pernah membuka halaman.
> Harus sudah check-in.”

---

## 4. Fitur pendukung traveller

| Fitur | Perilaku |
| --- | --- |
| **Wishlist/Favorit** | Toggle destinasi/paket, tersimpan per akun, tab terpisah |
| **Promo** | Persen atau nominal, maksimum diskon, kuota global, batas per user, minimum transaksi, cakupan paket/destinasi, jadwal aktif |
| **Profil** | Nama, telepon, tanggal lahir, kota, foto (JPG/PNG/WebP ≤10 MB) |
| **Identitas tersimpan** | Data + dokumen booker bisa dipakai ulang untuk booking berikutnya |
| **Riwayat tiket** | Daftar tiket yang sudah dipakai/kedaluwarsa |
| **Notifikasi** | Push data-only: pembayaran, tiket discan, keputusan pembatalan, moderasi ulasan, pengingat H-1 |
| **Invoice** | Satu dokumen A4 berisi invoice + QR + kode cadangan |

Catatan push: payload hanya berisi `type`, `screen`, dan ID. Token tiket,
dokumen, dan data pribadi **tidak** pernah dimasukkan.

---

## 5. Alur portal admin, manager, dan staff

### 5.1 Dashboard dan laporan

- Kartu ringkasan: **net revenue** (gross − refund), booking, user baru,
  rata-rata rating, occupancy.
- Grafik: tren revenue, booking per status, tren booking.
- Tabel: paket terlaris dan booking terbaru.
- Halaman **Reports**: filter rentang tanggal dan periode (hari/minggu/bulan),
  maksimal 366 hari, cache 5 menit.
- Isi laporan: revenue, booking, top package, top destination, occupancy,
  cancellation, new users, ratings.
- Export: **CSV** dan **HTML siap cetak** (Print → Save as PDF).

### 5.2 Master data

- **Destinasi**: nama, kota, negara, kategori, region, deskripsi, galeri,
  koordinat, rating, populer.
- **Paket wisata**: destinasi, judul, deskripsi, harga, durasi, kapasitas,
  itinerary per hari, galeri, inclusions/exclusions, meeting point, syarat.
- **Import/Export CSV** dengan preview sebelum menyimpan (destinasi & paket).
- **Kuota per tanggal**: override kapasitas atau tutup tanggal tertentu.

### 5.3 Booking, pembayaran, dan dokumen

- Daftar + detail booking, riwayat pembayaran, status, dan aktivitas.
- Admin bisa memperbarui status booking dan status pembayaran.
- **Reissue tiket** menaikkan `ticket_version`; QR lama langsung mati.
- Manager/admin bisa membuka dokumen identitas (disk privat) dan menandai
  **verified/rejected** dengan alasan. Gate staff **tidak** bisa melihat
  dokumen.

### 5.4 Promo

- CRUD kode, tipe persen/nominal, maksimum diskon, kuota, batas per user,
  minimum transaksi, jadwal, cakupan paket/destinasi.
- Aktif/nonaktif, riwayat pemakaian, audit log.
- Kuota promo dikembalikan saat booking dibatalkan/kedaluwarsa.

### 5.5 Pembatalan dan refund

- Antrean permintaan: approve/reject dengan catatan admin.
- Estimasi refund bertingkat ditampilkan sebelum keputusan.
- **Override nominal refund** tersedia untuk tier 0% (goodwill) atau nominal
  kesepakatan lain, dikunci setelah refund `processing`/`refunded` dan dicatat
  di activity log.
- Refund otomatis (jika diaktifkan) atau manual, plus retry jika gagal. Nominal
  harus > 0 sebelum ditandai terkirim; referensi bank/Midtrans bisa disimpan.
- Refund `pending` lebih dari 3 hari disorot *overdue*; ringkasan di atas tabel
  menampilkan jumlah dan total nominal, dan daftar diurutkan dari yang terlama.
- Setelah ditandai terkirim, referensi dan tanggal refund tampil di panel admin
  dan aplikasi; traveller juga menerima push notification.

### 5.6 Ulasan

- Admin bisa menyembunyikan/menampilkan ulasan dengan alasan.
- Ulasan tersembunyi tidak dihitung di rating publik.

### 5.7 Akun dan audit

- **Admin** mengelola akun admin/manager, reset password, aktif/nonaktif.
- **Admin/manager** membuat gate staff: pilih region, lalu **isi sendiri password-nya** (minimal 8 karakter + konfirmasi) di form tambah staf. Staf bisa langsung login setelah akun dibuat. Kalau lupa, **Reset Password** di menu Staf membuat password sementara 16 karakter yang ditampilkan **sekali**.
- Staff **dinonaktifkan, bukan dihapus**, supaya jejak audit tetap ada.
- **Activity log** mencatat perubahan penting: aktor, objek, dan detail
  sebelum/sesudah.

### 5.8 Scanner

- Admin: semua destinasi.
- Gate staff: hanya region yang ditugaskan.
- Manager: tidak punya izin scanner (pemisahan tugas).
- Riwayat scan staff hanya berisi scan miliknya sendiri.

---

## 6. Matriks hak akses

| Kemampuan | Admin | Manager | Gate staff | Traveller |
| --- | :-: | :-: | :-: | :-: |
| API Android (booking, tiket, ulasan) | – | – | – | ✅ |
| Portal web | ✅ | ✅ | ✅ | ❌ |
| Dashboard & laporan | ✅ | ✅ | ❌ | ❌ |
| Destinasi/paket/kuota/promo | ✅ | ✅ | ❌ | ❌ |
| Booking & pembayaran | ✅ | ✅ | ❌ | ❌ |
| Approve pembatalan & refund | ✅ | ✅ | ❌ | ❌ |
| Dokumen identitas pengunjung | ✅ | ✅ | ❌ | ❌ |
| Scanner/redeem | ✅ | ❌ | ✅ (region) | ❌ |
| Kelola staff | ✅ | ✅ (yang ia buat) | ❌ | ❌ |
| Kelola akun admin/manager | ✅ | ❌ | ❌ | ❌ |
| Moderasi ulasan | ✅ | ❌ | ❌ | ❌ |

---

## 7. Status dan transisinya

### Booking

| Status | Arti |
| --- | --- |
| `pending` | Booking dibuat, menunggu pembayaran |
| `confirmed` | Pembayaran terkonfirmasi |
| `cancelled` | Dibatalkan/kedaluwarsa/disetujui refund |
| `completed` | Ditandai selesai oleh admin |

### Pembayaran

| Status | Arti |
| --- | --- |
| `pending` | Menunggu pembayaran |
| `paid` | Lunas (dengan `paid_at`) |
| `failed` | Ditolak/gagal |
| `expired` | Melewati batas waktu |

### Tiket

| Status | Arti |
| --- | --- |
| `unused` | Belum dipakai |
| `used` | Sudah check-in |
| `expired` | Dihitung otomatis jika tanggal kunjungan sudah lewat |

### Permintaan pembatalan

`pending` → `approved` / `rejected`; refund: `not_applicable` → `pending` →
`processing` → `refunded` / `failed`.

---

## 8. Data model ringkas

| Tabel | Isi |
| --- | --- |
| `users` | Akun + role + status aktif + region staff (`user_regions`) |
| `destinations` | Destinasi + kategori + region + galeri |
| `tour_packages` | Paket + harga + durasi + kapasitas + itinerary |
| `tour_package_date_availabilities` | Override kapasitas/tutup per tanggal |
| `bookings` | Booking + status + total + promo + versi tiket |
| `booking_visitors` | Identitas tiap pengunjung + status dokumen |
| `payments` | Transaksi Midtrans + metode + `paid_at` |
| `promo_codes`, `promo_redemptions` | Kode + pemakaian per user |
| `booking_change_requests` | Permintaan pembatalan + snapshot refund |
| `reviews` | Ulasan per booking (unique) + status moderasi |
| `wishlists` | Favorit per akun |
| `saved_identities` | Identitas booker untuk dipakai ulang |
| `device_tokens` | Token FCM per perangkat |
| `login_otps` | Kode OTP (hash, expiry, attempts) |
| `activity_logs` | Audit trail |

---

## 9. Proses otomatis

| Waktu | Proses | Efek |
| --- | --- | --- |
| Setiap menit | `travelo:expire-unpaid-bookings` | Batalkan booking lewat batas, lepas kursi + promo, push |
| 09:00 | `travelo:send-trip-reminders` | Push H-1 untuk trip paid + confirmed |
| 02:00 | `travelo:purge-identity-documents` | Hapus dokumen identitas setelah 90 hari |
| Saat refund disetujui | `ProcessAutoRefund` (jika diaktifkan) | Refund via Midtrans, idempoten |

---

## 10. Keamanan dan privasi

- **Token tiket** ditandatangani HMAC; versi tiket membatalkan QR lama.
- **Kode cadangan** juga HMAC; referensi saja ditolak.
- **Redeem atomik** mencegah double entry.
- **Webhook** diverifikasi signature; tanpa signature valid ditolak.
- **Dokumen identitas** disimpan di disk privat, di-stream hanya lewat endpoint
  berizin, maksimal 5 MB, dan dihapus setelah 90 hari.
- **Nomor identitas** dimasking di tampilan.
- **Role + permission + policy + region** dicek berlapis, bukan hanya di menu.
- **Rate limit** pada login/register, OTP, upload, review, dan endpoint sensitif.
- **Token Sanctum** kedaluwarsa 30 hari; logout menghapus token.
- **`APP_DEBUG=false`** saat tunnel publik supaya stack trace tidak bocor.
- **`composer audit` bersih**; framework sudah di patch ke 12.72.0.

---

## 11. Bukti kualitas

- **366 test backend lulus, 2.140 assertion**.
- **Pint** bersih.
- **Android unit test** `testDebugUnitTest` berhasil.
- **CI** menjalankan backend test + Pint dan Android unit test pada push/PR.
- Test mencakup: pembayaran, kuota, promo, tiket, scan ganda, refund, ulasan,
  wishlist, dokumen, OTP, keamanan, laporan.

---

## 12. Skrip demo 7 menit

1. **Login traveller** → Home/Explore. Sebut filter dan sorting diproses backend.
2. **Buka detail paket** → itinerary, fasilitas, meeting point, harga.
3. **Booking** → pilih tanggal, 1 orang, isi identitas, upload dokumen, setujui
   privasi. Sebut kuota dan promo divalidasi server.
4. **Pembayaran** → Snap. Kalau sandbox lambat, pakai booking yang sudah lunas.
5. **Invoice** → tunjukkan satu halaman A4, QR, dan kode cadangan.
6. **Login gate staff** → scan QR → sukses.
7. **Scan ulang** → “already used”.
8. **Input manual** kode cadangan → sukses; `TRV-000125` saja → ditolak.
9. **Dashboard/laporan** → revenue, booking, top package, filter tanggal.

Transisi yang bisa dipakai:

- Setelah scan sukses: *“Sekarang saya scan ulang tiket yang sama untuk
  membuktikan tiket hanya bisa masuk sekali.”*
- Setelah input manual: *“QR dan kode cadangan melewati validasi yang sama,
  jadi kamera rusak pun operasi tetap jalan.”*

---

## 13. Pertanyaan yang mungkin muncul

| Pertanyaan | Jawaban |
| --- | --- |
| Kenapa pakai Firebase + OTP? | Firebase membuktikan identitas; OTP memastikan email benar-benar milik pengguna sebelum akun lokal dibuat. |
| Kenapa QR bukan ID booking? | ID berurutan dan mudah ditebak. QR berisi token bertanda tangan server dan hanya terbit setelah bayar + dokumen lengkap. |
| Bagaimana mencegah tiket dipakai dua kali? | `UPDATE ... WHERE ticket_status='unused'` di dalam transaksi; hanya satu request yang bisa menang. |
| Bagaimana kalau webhook telat? | Aplikasi verify langsung ke Midtrans + polling; scheduler membatalkan yang lewat waktu; pembayaran telat bisa revive atau direfund. |
| Bagaimana kuota dihitung? | Kapasitas default `max_people`, override per tanggal, ditahan booking pending/confirmed/completed; expired/failed melepas. |
| Kenapa manager tidak bisa scan? | Pemisahan tugas: manager mengelola, gate staff mengeksekusi check-in. |
| Siapa yang bisa lihat KTP? | Hanya admin/manager dengan izin, lewat endpoint berizin, file di disk privat, retensi 90 hari. |
| Bagaimana memastikan ulasan asli? | Tiket harus sudah dipakai di gate; satu booking satu ulasan. |
| Apakah refund otomatis? | Bisa; default manual, `TRAVELO_AUTO_REFUND=true` mengaktifkan job Midtrans dengan idempotency. Pembatalan ≤24 jam setelah bayar selalu 100%, dan admin bisa override nominal. |
| Apa yang belum selesai? | Reschedule, push production credentials, R8/release device test, reconciliation scheduler, email invoice. |
| Bukti kualitas? | 377 test / 2.196 assertion, Pint bersih, CI backend + Android, audit dependency bersih. |

---

## 14. Batasan yang harus kamu akui (jujur)

- **Reschedule/ubah tanggal belum ada**; satu-satunya perubahan adalah
  pembatalan.
- **Push notification** belum terkirim nyata di dev karena service account
  Firebase masih placeholder.
- **Export PDF laporan** berupa HTML siap cetak, bukan file PDF biner.
- **Refund report** sudah memakai nominal `refund_amount` per permintaan pada
  tanggal `refunded_at`, jadi refund parsial/override terhitung benar.
- **R8/minify** masih dimatikan; release belum diuji di perangkat nyata.
- **Belum ada scheduler rekonsiliasi pembayaran** yang mengecek Midtrans secara
  berkala; saat ini mengandalkan webhook + verify dari aplikasi.
- **Invoice belum dikirim lewat email**; baru diunduh dari aplikasi.
- **Wishlist** maksimal 50 item per tab, belum ada pagination UI.
- **Android test** masih unit test; belum ada instrumentation test.

Kalau ditanya “apa rencana berikutnya?”, jawab dengan urutan:

1. Rekonsiliasi pembayaran terjadwal (risiko uang paling besar).
2. Email invoice/tiket.
3. Crash reporting + monitoring.
4. Encrypted token storage + logout semua perangkat.
5. R8 + signed release + uji perangkat nyata.

---

## 15. Versi 5 kalimat (kalau diminta ringkas)

1. Traveller login dengan Firebase, lalu backend menerbitkan token Sanctum.
2. Traveller mencari paket, memesan dengan kuota dan promo yang divalidasi
   server, lalu membayar lewat Midtrans Snap.
3. Webhook yang terverifikasi mengubah booking menjadi confirmed dan
   menerbitkan e-ticket ber-QR bertanda tangan server.
4. Di gerbang, petugas memindai QR atau mengetik kode cadangan; satu query
   atomik memastikan tiket hanya bisa dipakai sekali pada tanggal kunjungan.
5. Admin/manager mengelola katalog, kuota, promo, pembatalan/refund, laporan,
   dan ulasan; semuanya tercatat di activity log.
