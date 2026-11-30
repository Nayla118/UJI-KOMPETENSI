# Laporan — Hapus akun & verifikasi OTP (2026-11-30)

Ruang lingkup: fitur hapus akun (app + panel admin), pemeriksaan menyeluruh,
dan verifikasi alur OTP login.

## 1. Hapus akun

Sebelumnya admin hanya bisa menghapus user yang **belum punya booking**, dan
traveller tidak punya cara menghapus akunnya sendiri.

### Alur sekarang

| Dari mana | Aksi | Syarat |
|---|---|---|
| App Android — Profil → *Privacy & data* | Tombol **Delete my account** | Traveller mengetik emailnya sendiri di dialog konfirmasi |
| Panel admin — daftar traveller | Ikon 🗑 di setiap baris | Konfirmasi browser menyebut jumlah data yang ikut terhapus |
| Panel admin — detail traveller | Tombol **Hapus akun** | Sama, plus jumlah booking ditampilkan |

API: `DELETE /api/account` dengan body `{"confirm_email": "<email akun>"}`
(dibatasi `throttle:5,1`). Email yang tidak cocok → **422**, tidak ada yang
dihapus. Akun staf (admin/manager/gate staff) → **403** dari endpoint ini;
akun staf tidak bisa dihapus lewat direktori traveller (**404**).

### Yang ikut terhapus

`app/Services/AccountDeletionService.php`:

1. Dokumen identitas privat setiap visitor pada semua booking user (file di disk).
2. Saved identity akun + salinan dokumennya.
3. Foto profil yang diunggah sendiri (file publik milik kita, bukan URL provider).
4. Akun Firebase (`Auth::deleteUser`) — sehingga email **tidak bisa login lagi**
   dan harus registrasi ulang. Bila gagal, penghapusan lokal tetap jalan dan
   kegagalan dicatat di log + pesan admin.
5. Sanctum token, sesi database, dan kode OTP yang tertinggal untuk email itu.
6. Baris `users` — cascade menghapus booking, pembayaran, visitor, permintaan
   perubahan, ulasan, kredit refund, waitlist, promo redemption, device token,
   region, dan pivot destinasi.

### Bukti

- 8 tes: `tests/Feature/AccountDeletionTest.php` (hapus total, sesi mati,
  email salah → 422, Firebase dihapus, email bisa jadi akun baru, staf 403,
  admin bisa hapus meski ada booking, tombol ada di direktori).
- Uji langsung di DB lokal: user uji dibuat → dihapus → **user hilang, token 0**,
  jumlah akun kembali seperti semula.
- Android: dialog konfirmasi memakai `AccountDeletionConfirmation` (4 unit test).

## 2. Verifikasi OTP

Alur `send → verify` diperiksa ulang dan ditambah tiga tes:

| Yang diuji | Hasil |
|---|---|
| Kode disimpan **hashed**, email terkirim | ✅ |
| Salah kode menaikkan attempt; kode benar hanya sekali pakai | ✅ |
| Kode kedaluwarsa ditolak; batas attempt membatalkan kode | ✅ (sudah ada) |
| Kirim & resend berbagi cooldown 60 detik | ✅ (sudah ada) |
| **Baru:** email gagal kirim → kode dihapus, respons 500 | ✅ |
| **Baru:** isi email memuat kode 6 digit + masa berlaku | ✅ |
| Token Firebase tidak valid ditolak sebelum kirim email | ✅ |

Uji kirim nyata: `LoginOtpMail` dikirim lewat Brevo ke inbox pemilik dan
**berhasil** (kode uji `482913`, tidak terdaftar di database, hanya menguji
template + kredensial). Tidak ada kode OTP asli yang bocor ke log.

Catatan: verifikasi end-to-end dari aplikasi tetap butuh login Firebase nyata di
HP; yang diuji di sini adalah seluruh logika server + pengiriman email.

## 3. Pemeriksaan menyeluruh pada sesi ini

| Cek | Hasil |
|---|---|
| Test backend | **540 lulus / 2.788 assertions** |
| Pint | bersih (285 file) |
| Test Android | **191 lulus** (`AccountDeletionConfirmationTest` +4) |
| Android lint | `lintDebug` BUILD SUCCESSFUL |
| Android compile | `compileDebugKotlin` BUILD SUCCESSFUL |
| Direktori traveller | hanya traveller; staf 404 dari URL-nya (sesi sebelumnya) |
| Routes baru | `DELETE api/account` terdaftar |

## 4. Catatan untuk demo

- Hapus akun **tidak bisa dibatalkan**. Untuk demo, pakai akun uji.
- Bila Firebase Admin gagal menghapus akun (mis. kredensial kedaluwarsa),
  pesan admin akan menyebutkan agar akun Firebase dihapus manual di console.
- Setelah menghapus, email yang sama **bisa** dipakai lagi, tetapi lewat
  registrasi baru — bukan login lama.
