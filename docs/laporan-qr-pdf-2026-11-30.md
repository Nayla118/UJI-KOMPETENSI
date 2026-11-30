# Laporan — QR e-ticket di PDF kosong (diperbaiki)

Tanggal: 2026-11-30
Status: **selesai & terverifikasi**

## Masalah

Invoice PDF yang dikirim lewat email dan dipakai sebagai tiket cetak berisi
**kotak putih kosong** di tempat QR seharusnya. Tiket cetak tidak bisa dipindai
di gerbang; hanya kode cadangan manual yang berfungsi.

### Bukti sebelum perbaikan

Invoice booking #134 dirender ke PDF, lalu dirasterisasi 300 dpi:

| Pemeriksaan | Hasil |
|---|---|
| Area QR (162×162 pt) | 675×675 px, **0 piksel gelap**, min 222, mean 254,5 |
| Objek di halaman | ada `rect` putih 162×162 pt (latar QR), modul QR hilang |
| Decode QR (OpenCV) | `NONE` di kedua halaman |

### Penyebab

`BaconQrCode` menggambar modul QR sebagai **satu** elemen:

```html
<path fill-rule="evenodd" d="M11 0L11 1L8 1L8 2...">
```

Dompdf merender SVG lewat `php-svg-lib`, dan path panjang dengan
`fill-rule="evenodd"` itu dibuang tanpa error. Latar putih (`<rect>`) tetap
digambar, jadi hasilnya kotak putih bersih — bukan error yang terlihat.

## Perbaikan

1. `app/Services/TicketQrService.php`
   - Metode baru `pngDataUri(string $token, int $size = 720, int $margin = 4)`
     menggambar matriks QR modul-per-modul ke PNG dengan GD, lalu mengembalikan
     `data:image/png;base64,...`. Mengembalikan `null` bila GD tidak tersedia.
2. `app/Services/InvoiceService.php`
   - `renderHtml(Booking $booking, bool $rasterQr = false)`.
   - `renderPdf()` memakai `rasterQr: true`; blok tiket sekarang punya kunci
     `qr_image`, dan `qr_svg` diisi `null` saat raster dipakai.
   - Tampilan browser/print tetap memakai SVG (vektor, lebih tajam).
3. `resources/views/invoices/booking.blade.php`
   - `$isReady` menerima `qr_svg` **atau** `qr_image`.
   - `<img>` berukuran 196×196 (print 170, mobile 180) dengan atribut
     `width`/`height` eksplisit agar dompdf menghormati ukurannya.
4. `tests/Feature/InvoiceTest.php` — dua tes baru:
   - `test_ticket_qr_png_data_uri_is_a_real_square_png`
   - `test_pdf_variant_embeds_the_qr_as_a_png_not_an_svg`

## Verifikasi sesudah perbaikan

| Pemeriksaan | Hasil |
|---|---|
| PDF halaman 1 (300 dpi) | QR terdeteksi, decode `eyJib29raW5nX2lkIjoxMzQs...` |
| Token hasil decode vs token terbit | **identik** (193 karakter) |
| HTML browser (default) | masih `<svg>`, tanpa data-URI PNG |
| HTML untuk PDF | `data:image/png;base64`, tanpa `<svg>` |
| Test suite | **523 lulus / 2.714 assertions**, 0 gagal |
| Pint (`--test`) | bersih pada 3 file yang diubah |

Bukti PDF hasil perbaikan: `.logs/invoice-qr-fixed.pdf`.

## Catatan

- PNG 720 px dipakai untuk area cetak ~170 pt (≈ 305 dpi) — cukup tajam dan
  ukuran PDF hanya naik ~5 KB.
- Bila GD dimatikan di server, sistem otomatis kembali ke SVG (perilaku lama),
  dan tes PNG akan gagal sebagai penanda konfigurasi server yang salah.

## Queue worker

Saat pemeriksaan, `travelo:queue-status` melaporkan 6 job menggantung 1 hari
(5 `BookingPaidMail`, 1 `BookingRescheduledMail`) karena worker tidak berjalan.
Worker dijalankan (`php artisan queue:work --queue=refunds,default --tries=3`),
keenam job selesai, dan status kini `healthy` (pending 0, failed 0).
