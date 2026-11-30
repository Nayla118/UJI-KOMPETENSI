# Checklist presentasi Travelo

Dokumen satu halaman untuk hari-H. Tujuannya: tidak ada debugging live, dan
setiap fitur yang kamu klaim punya bukti yang bisa ditunjukkan.

---

## 1. Malam sebelumnya

Jalankan dari root repo:

```bash
cd Travelo-Backend
composer audit                 # harus: No security vulnerability advisories found
vendor/bin/pint --test         # harus: pass
php artisan test               # harus: 523 passed / 2.714 assertion
php artisan migrate --force
php artisan optimize:clear
```

```bash
cd ../Travelo-Android
./gradlew :app:testDebugUnitTest
```

Lalu siapkan **satu booking yang siap discan** (tanggal kunjungan = hari ini,
pembayaran lunas, tiket belum dipakai):

```bash
cd ../Travelo-Backend
php tools/dev/prepare_demo_booking.php 125          # lihat dulu perubahannya
php tools/dev/prepare_demo_booking.php 125 --apply  # tulis
```

Catat dua hal yang dicetak:

- `Manual code` — misalnya `TRV-000125-571E` (berbeda untuk tiap booking).
- `Reference` — `TRV-000125`, hanya label, **tidak bisa** dipakai scan.

Terakhir, buka aplikasi sekali dan pastikan:

- [ ] Login traveller berhasil.
- [ ] Tab **Booking Saya** menampilkan booking tersebut.
- [ ] Invoice terbuka dan QR terlihat.
- [ ] Login admin/gate staff berhasil dan halaman scanner terbuka.
- [ ] Kamera diizinkan (atau siapkan jalur input manual).

Alamat API untuk build debug dibaca dari `Travelo-Android/local.properties`:

```properties
# Emulator di laptop yang sama:
travelo.baseUrl=http://10.0.2.2:8000/
# HP fisik: pakai IP LAN laptop, atau tunnel yang sedang hidup.
# travelo.baseUrl=https://xxxx.ngrok-free.dev/
```

Kalau memakai tunnel, **pastikan tunnel hidup pagi itu** — kalau mati, aplikasi
tidak bisa memanggil backend sama sekali. Untuk demo, emulator + `10.0.2.2`
paling aman.

### Pagi hari (30 menit sebelum presentasi)

- [ ] Backend hidup: buka `https://<tunnel>/up` → harus `200 OK`.
- [ ] URL tunnel masih sama dengan `APP_URL` (backend) dan `travelo.baseUrl`
      (Android). Kalau berubah: perbarui `.env` + `local.properties`, restart
      backend, lalu rebuild aplikasi.
- [ ] Panel Midtrans → *Settings* → *Payment Notification URL* masih mengarah
      ke `https://<tunnel>/api/midtrans/notification`.
- [ ] `.env` berisi `APP_DEBUG=false` supaya error tidak membocorkan stack
      trace, path server, atau isi environment di depan penguji. Ubah ke `true`
      hanya saat debugging.
- [ ] **Kamera scanner hanya aktif di HTTPS atau `localhost`.** Kalau panel
      dibuka dari `http://192.168.x.x`, browser memblokir kamera — pakai tunnel
      HTTPS atau jalur input manual.

---

## 2. Urutan demo (7 menit)

1. **Login traveller** → **Explore**. Tunjukkan pencarian, filter harga, dan
   urutan. Sebut bahwa filter diproses backend, bukan di HP.
2. **Booking** paket untuk hari ini, 1 pengunjung, unggah dokumen, setujui
   konsen privasi.
3. **Pembayaran** Midtrans Snap. Kalau sandbox lambat, langsung pakai booking
   yang sudah lunas dari langkah 1.
4. **Invoice** → tunjukkan tiket di atas, QR, dan **kode cadangan** di bawahnya.
   Unduh/print: satu halaman A4. Sebut bahwa QR berisi token bertanda tangan
   server, bukan id booking.
5. **Login admin** → **Scanner** → scan QR → sukses.
6. **Scan ulang QR yang sama** → "sudah dipakai". Ini bukti tiket hanya bisa
   masuk sekali (conditional `UPDATE`, aman walau dua petugas scan bersamaan).
7. **Input manual**: ketik kode cadangan `TRV-000125-571E` → sukses. Tekankan
   bahwa QR dan kode cadangan melewati validasi yang sama, dan
   `TRV-000125` saja **ditolak** (tidak bisa ditebak).
8. **Laporan admin** → chart + tabel, filter tanggal.

---

## 3. Kalau ada yang gagal saat demo

| Gejala | Tindakan |
| --- | --- |
| Midtrans lambat / gagal | Pakai booking yang sudah `paid`; jangan tunggu di depan penguji. |
| Kamera tidak bisa dibuka | Langsung ke input manual. Ini justru membuktikan fitur cadangan. |
| Staf baru tidak bisa login | Password baru wajib **minimal 8 karakter** dan konfirmasinya harus sama. Kalau lupa, buka menu **Staf** → **Reset Password** (password sementara tampil sekali). |
| Internet mati | Tunjukkan invoice yang sudah diunduh (HTML/PDF) dan jelaskan alur server. |
| Error tak terduga | Catat, lanjut ke bagian berikutnya. Jangan debug live. |

---

## 4. Pertanyaan yang mungkin muncul

| Pertanyaan | Jawaban singkat |
| --- | --- |
| Kenapa QR tidak berisi id booking? | Id bersifat berurutan dan mudah ditebak. QR berisi token yang ditandatangani server (HMAC), hanya terbit setelah pembayaran terkonfirmasi dan dokumen lengkap. |
| Kenapa ada kode cadangan? | Kamera bisa rusak atau layar mati. Kode cadangan tetap ditandatangani (`TRV-000125-571E`), jadi `TRV-000125` saja ditolak. |
| Bagaimana mencegah tiket dipakai dua kali? | `UPDATE ... WHERE ticket_status = 'unused'` di dalam transaksi. Scan kedua tidak mengubah apa pun. |
| Bagaimana otorisasi petugas? | Route → permission → policy; `TicketService` mengecek ulang destinasi. Gate staff hanya wilayahnya, manager tidak punya `tickets.redeem`. |
| Apa bukti kualitasnya? | 523 test / 2.714 assertion (backend) + 187 test Android, `pint --test` bersih, CI menjalankan backend test + Android unit test. |
| Bagaimana keamanan dependency? | `composer audit` bersih; framework sudah dinaikkan ke 12.72.0 untuk menutup CVE kritis. |
| Apakah siap rilis? | CI ada, signing release disiapkan lewat `keystore.properties`, build release wajib URL HTTPS eksplisit. Yang belum: R8/minify dan uji perangkat nyata. |
| Kenapa belum ada fitur X? | Sebutkan batasan yang memang terdokumentasi di README §14, bukan mengarang. |
