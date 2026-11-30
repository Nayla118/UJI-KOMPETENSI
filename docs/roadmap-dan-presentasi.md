# Roadmap Travelo & Naskah Presentasi

Dokumen ini berisi (1) peta jalan produk, dan (2) kata-kata yang bisa kamu
ucapkan saat presentasi. Angka di dalamnya diambil dari kondisi kode saat ini,
bukan perkiraan.

---

## Bagian 1 — Ringkasan proyek (untuk pembuka)

**Travelo** adalah sistem pemesanan paket wisata yang terdiri dari:

- **Aplikasi Android** (Kotlin + Jetpack Compose) untuk traveller.
- **Panel web** (Laravel 12) untuk admin, manajer, pemilik destinasi, dan
  petugas gerbang.

Masalah yang diselesaikan: pemesanan masih lewat chat/spreadsheet, tiket
kertas mudah dipalsukan, kuota per tanggal tidak terkontrol, dan refund tidak
punya aturan yang jelas.

Solusinya: satu alur digital dari **pilih tanggal → bayar (Midtrans) → e-ticket
ber-QR → scan di gerbang → ulasan**, dengan aturan refund, reschedule, kredit,
dan waitlist yang dihitung server.

**Angka kunci saat ini**

| Metrik | Nilai |
|---|---|
| Test backend | **540 lulus / 2.788 assertions** |
| Test Android | **187** |
| Destinasi / paket | **30 / 41** |
| Perintah terjadwal | 6 |
| Preflight rilis | 10 OK · 2 WARN · 0 FAIL |

---

## Bagian 2 — Roadmap

### Fase 0 — Fondasi (SELESAI)

Fokus: alur inti bisa dipakai ujung-ke-ujung.

- Login Firebase/OTP, peran (traveller, admin, manajer, owner, gate staff).
- Katalog destinasi & paket, pencarian, filter, favorit.
- Booking: kapasitas per tanggal, harga dewasa/anak/bayi, promo, kredit.
- Pembayaran Midtrans + webhook + auto-expiry.
- E-ticket: token bertanda tangan, satu kali pakai, versi tiket, offline cache.
- Scan gerbang + riwayat scan global.
- Refund: H-3 100%, <H-3 50%, kredit 100% (6 bulan), batas 3×/tahun.
- Reschedule dengan validasi kapasitas; waitlist tanggal penuh.
- Ulasan terverifikasi, dokumen pengunjung + verifikasi, email transaksional,
  invoice PDF, kalender `.ics`, halaman legal.
- Hapus akun mandiri (dari app maupun panel admin): profil, booking, pembayaran,
  ulasan, kredit, dokumen privat, dan akun Firebase ikut terhapus.
- Landing page publik, login panel, halaman error, sitemap, ganti password.

**Kriteria selesai:** semua alur di atas tertutup test otomatis dan lulus
preflight.

### Fase 1 — Siap rilis (1–2 minggu)

Tujuan: aplikasi aman dipakai orang luar, bukan hanya demo.

| Pekerjaan | Alasan | Ukuran berhasil | Status |
|---|---|---|---|
| Uji di perangkat nyata (booking → bayar → scan) | Membuktikan UI, bukan hanya compile | 5 alur lulus di HP | belum |
| Verifikasi QR di PDF | Tiket cetak harus bisa dipindai | QR terlihat & terbaca | **selesai** — QR ter-decode dari PDF hasil render, token identik |
| Aktifkan QRIS di dashboard Midtrans | Metode bayar paling populer | QRIS muncul di Snap | belum (dashboard, bukan kode) |
| Isi identitas legal + domain HTTPS | Halaman syarat/privasi masih draft | `release-check` tanpa WARN legal | **selesai** untuk identitas; domain tetap WARN |
| `composer update` patch keamanan | 5 advisory Symfony | `composer audit` bersih | **selesai** — audit bersih |
| Push repo + jalankan CI | 523 tes belum pernah jalan di GitHub | CI hijau | **selesai** — backend + Android hijau |

**Sisa Fase 1:** uji di perangkat fisik, QRIS di dashboard Midtrans, dan domain
HTTPS permanen (dua terakhir butuh keputusan/kredensial pemilik).

**Risiko:** kredensial pihak ketiga (Midtrans/domain) di luar kendali kode.

### Fase 2 — Pertumbuhan (1–2 bulan)

Tujuan: menambah nilai jual dan mengurangi friksi.

- **Multi-bahasa UI Android (ID/EN)** dan format mata uang.
- **Add-on** (transport, makan, guide) di atas paket.
- **Group booking link** — satu pemesan mengisi banyak peserta.
- **Harga per tanggal** (weekend/high season) memakai tabel kapasitas yang ada.
- **Notifikasi WhatsApp** (butuh WhatsApp Business API).
- **Poin/referral** untuk pembelian berulang.

**Ukuran berhasil:** kenaikan nilai transaksi per booking dan repeat booking.

### Fase 3 — Bisnis (3–6 bulan)

Tujuan: Travelo bukan hanya toko, tapi jaringan agen.

- **Portal agen/reseller** dengan kode komisi dan laporan penjualan.
- **Settlement & payout pemilik destinasi** (komisi, jadwal bayar, rekonsiliasi).
- **Dashboard analitik owner** (okupansi per tanggal, sumber booking).
- **Kupon agen** dan harga khusus mitra.

**Ukuran berhasil:** jumlah agen aktif dan pembayaran komisi tanpa selisih.

### Fase 4 — Skala (6–12 bulan)

Tujuan: siap volume besar dan audit.

- 2FA/SSO untuk akun admin; audit log yang bisa difilter.
- Backup terjadwal + monitoring + alert (uptime, queue, error rate).
- Multi-currency dan integrasi kanal partner (API publik).
- Rilis Play Store (signing, R8, crash reporting).

**Ukuran berhasil:** SLO 99,5%, waktu pemulihan < 1 jam, tanpa insiden ganda.

---

## Bagian 3 — Naskah presentasi (±7 menit)

> **Slide 1 — Judul**
> "Selamat pagi. Saya akan memperkenalkan **Travelo**, aplikasi pemesanan paket
> wisata yang terdiri dari aplikasi Android untuk traveller dan panel web untuk
> pengelola destinasi."

> **Slide 2 — Masalah**
> "Hari ini banyak pengelola wisata menerima pesanan lewat chat, mencatat kuota
> di spreadsheet, dan memberi tiket kertas. Akibatnya kuota bisa bentrok, tiket
> mudah dipalsukan, dan saat traveller membatalkan, tidak ada aturan refund yang
> jelas. Travelo menjawab tiga hal itu: **kuota, tiket, dan uang**."

> **Slide 3 — Solusi & alur**
> "Alurnya lima langkah: pilih paket dan tanggal, isi identitas, bayar lewat
> Midtrans, terima e-ticket ber-QR, lalu petugas memindai di gerbang. Setelah
> kunjungan, traveller bisa menulis ulasan yang hanya boleh dari booking yang
> benar-benar selesai."

> **Slide 4 — Fitur kunci**
> "Ada empat hal yang membedakan. Pertama, **harga rombongan**: dewasa, anak,
> dan bayi punya tarif sendiri, dihitung server. Kedua, **tiket aman**: QR
> ditandatangani, hanya berlaku sekali, dan versinya naik saat reschedule
> sehingga tiket lama mati. Ketiga, **refund yang adil**: H-3 penuh, kurang dari
> itu 50%, atau bisa jadi kredit 100% selama enam bulan. Keempat, **waitlist**:
> kalau tanggal penuh, traveller minta diberi tahu dan sistem mengirim
> notifikasi saat kursi kembali."

> **Slide 5 — Arsitektur & keamanan**
> "Backend Laravel menyediakan API untuk aplikasi Android. Pembayaran masuk
> lewat webhook Midtrans, bukan dari klaim aplikasi. Pekerjaan berat seperti
> refund dan email berjalan di queue, sementara scheduler menangani kedaluwarsa
> pembayaran, rekonsiliasi refund, waitlist, dan pembersihan dokumen. Dokumen
> identitas disimpan di disk privat — tidak pernah bisa diakses lewat URL
> publik."

> **Slide 6 — Bukti kualitas**
> "Kualitas bukan klaim. Saat ini ada **540 tes backend dengan 2.788 assertion**
> dan **191 tes Android**. Kami juga punya perintah preflight yang memeriksa
> dua belas hal sebelum rilis: environment, HTTPS, queue, Firebase, Midtrans,
> scheduler, dan lainnya. Hasil terakhir: sepuluh lolos, dua peringatan, nol
> gagal — dan dua peringatan itu memang hal yang butuh keputusan pemilik,
> seperti domain permanen dan mode produksi."

> **Slide 7 — Batasan (jujur)**
> "Yang belum: uji di perangkat fisik, QRIS di dashboard Midtrans, dan review
> hukum untuk halaman syarat. Saya sengaja
> menyebutkan ini karena presentasi yang baik bukan yang mengaku sempurna,
> tapi yang tahu di mana batasnya."

> **Slide 8 — Roadmap**
> "Rencana kami empat fase. Fase nol, fondasi, sudah selesai. Fase satu
> menyiapkan rilis: uji perangkat, QRIS, legal, domain, patch keamanan. Fase dua
> menambah nilai: multi-bahasa, add-on, group booking, harga per tanggal. Fase
> tiga membangun jaringan agen dan payout pemilik. Fase empat menyiapkan skala:
> 2FA, backup, monitoring, dan rilis Play Store."

> **Slide 9 — Penutup**
> "Intinya, Travelo mengubah pemesanan wisata dari chat dan kertas menjadi satu
> alur digital yang bisa diaudit: kuota jelas, tiket tidak bisa dipakai dua
> kali, dan uang kembali dengan aturan yang tertulis. Terima kasih — saya siap
> menjawab pertanyaan."

---

## Bagian 4 — Antisipasi pertanyaan

| Pertanyaan | Jawaban ringkas |
|---|---|
| Kenapa Laravel dan Kotlin? | Laravel cepat untuk panel + API dan ekosistem Midtrans/queue matang; Kotlin Compose memberi UI native yang halus dan mudah diuji. |
| Bagaimana mencegah tiket dipakai dua kali? | Scan mengunci baris booking, menaikkan status pakai sekali, dan token berisi versi; reschedule menaikkan versi sehingga token lama ditolak. |
| Bagaimana kalau webhook pembayaran palsu? | Signature Midtrans diverifikasi dengan server key; nominal dicocokkan; klaim dari aplikasi tidak pernah dipercaya. |
| Bagaimana refund dihitung? | Snapshot saat approval: ≥3 hari 100%, <3 hari 50%; opsi kredit 100% berlaku 6 bulan; maksimal 3 pembatalan per tahun. |
| Bagaimana dokumen identitas dilindungi? | Disimpan di disk privat, hanya nomor tersamar yang dikirim ke klien, dan dihapus otomatis setelah masa retensi. |
| Berapa kapasitas pengguna? | Arsitektur stateless + queue; skala horisontal lewat worker tambahan; database adalah sumber kebenaran. |
| Apa risiko terbesar? | Ketergantungan pihak ketiga (Midtrans, Firebase) dan kualitas data destinasi; dimitigasi dengan fallback manual dan verifikasi admin. |
| Apa langkah berikutnya? | Uji perangkat, QRIS, legal, lalu fase pertumbuhan (multi-bahasa, add-on, group booking). |

---

## Bagian 5 — Checklist H-1 presentasi

- [ ] `php artisan migrate --force` dan `php artisan db:seed --class=DestinationSeeder`
- [ ] `php artisan serve` + buka `/` (landing) dan `/admin/login`
- [ ] Login admin, buka satu paket, pastikan harga anak/bayi tampil
- [ ] Siapkan 1 booking contoh yang sudah lunas untuk demo e-ticket & invoice
- [ ] Buka `docs/alur-ujung-ke-ujung.md` sebagai cadangan alur
- [ ] Siapkan slide HTML (`artifacts/presentation/travelo-roadmap.html`)
