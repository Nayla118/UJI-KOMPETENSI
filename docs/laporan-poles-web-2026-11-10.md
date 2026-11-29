# Laporan — Polesan Web & Email (6 item)

Tanggal: 2026-11-10
Ruang lingkup: Backend web + email
Status: Selesai. 13 test baru lulus.

---

## 1. Invoice PDF dilampirkan ke email

`BookingPaidMail::attachments()` membuat PDF dari template invoice yang sama
dengan unduhan, lalu melampirkannya sebagai `invoice-INV-….pdf`
(`application/pdf`).

- Hanya untuk booking yang benar-benar lunas (`isInvoiceable`).
- Pembuatan PDF dibungkus `try/catch`: bila dompdf gagal, email tetap terkirim
  tanpa lampiran dan alasannya dicatat di log (bukti penerimaan lebih penting
  daripada lampiran).
- Diuji: lampiran ada untuk booking lunas (mime + nama), tidak ada untuk booking
  belum lunas.

## 2. Halaman error bergaya brand

Ditambahkan `resources/views/errors/`:

| Kode | Judul |
|---|---|
| 403 | Akses ditolak |
| 404 | Halaman tidak ditemukan |
| 419 | Sesi kedaluwarsa |
| 500 | Ada yang salah di server |
| 503 | Sedang pemeliharaan |

Semua memakai satu shell minimalis (kode besar, judul, penjelasan, tombol
beranda dan "halaman sebelumnya") tanpa membocorkan detail exception.

## 3. Meta Open Graph & Twitter di landing

Landing sekarang punya `canonical`, `og:type/site_name/title/description/url/
image/locale`, dan `twitter:card/title/description/image`. Gambar berbagi
memakai foto destinasi unggulan; bila kosong memakai logo aplikasi.

## 4. Ganti password sendiri untuk akun portal

- Route: `GET/PUT /admin/profile/password` (auth + active, throttle 10/menit).
- Wajib password saat ini (`Hash::check`), password baru minimal 8 karakter,
  harus dikonfirmasi, dan harus berbeda dari yang lama.
- Perubahan dicatat di `activity_logs`.
- Tautan "Ganti password" tersedia di menu akun pada sidebar admin.
- Tanpa login → diarahkan ke halaman login.

## 5. Tombol unduh aplikasi di landing

Landing punya bagian "Bawa Travelo di saku". Bila
`TRAVELO_APP_DOWNLOAD_URL` diisi, muncul tombol **Unduh aplikasi**; bila kosong,
muncul label **"Aplikasi Android segera hadir"** sehingga tidak ada tautan mati.

## 6. Sitemap & robots

- `GET /sitemap.xml` mengembalikan XML berisi beranda, syarat, privasi, login,
  dan seluruh destinasi.
- `public/robots.txt` menambahkan baris `Sitemap: /sitemap.xml`.

## 7. Pengujian

| Berkas | Tes |
|---|---|
| `InvoiceEmailAttachmentTest` | 2 |
| `AdminProfilePasswordTest` | 6 |
| `PublicWebPolishTest` | 5 |

Selain itu `view:cache` sukses dan Pint bersih.

## 8. Belum dikerjakan (dicatat)

- 2FA untuk akun admin.
- Penerjemahan penuh UI Android (masih ada teks Inggris hardcoded).
- Label aksesibilitas untuk ikon non-dekoratif di Android.
- Pembaruan dependensi Symfony (5 advisory).
