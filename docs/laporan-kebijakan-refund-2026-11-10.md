# Laporan — Kebijakan Refund Baru (Batch 5)

Tanggal: 2026-11-10
Ruang lingkup: Backend (kebijakan + validasi) + dokumentasi
Status: Selesai. 486 test backend lulus (5 test baru untuk batas pembatalan).

---

## 1. Aturan dari pemilik

1. Satu akun hanya boleh **3× pembatalan/refund per tahun**.
2. Refund **100%** bila pembatalan minimal **H-3** (tiga hari sebelum
   kunjungan).
3. Kurang dari H-3, uang kembali **50%** (bukan 0% seperti kebijakan lama).

## 2. Implementasi

### 2.1 Tier refund (`config/travelo.php`)

| Hari sebelum kunjungan | Refund |
|---|---|
| ≥ 3 hari | 100% |
| < 3 hari | 50% |

`RefundPolicyService` membaca tabel tier, jadi perubahan angka cukup di
konfigurasi. Grace window 24 jam setelah pembayaran (`TRAVELO_REFUND_GRACE_HOURS`)
tetap berlaku: pembatalan tepat setelah membayar mendapat 100% walau kurang
dari 3 hari.

### 2.2 Batas 3 pembatalan per tahun

`BookingChangeService::request()` sekarang menghitung pembatalan user pada
tahun kalender berjalan:

- yang dihitung: status `pending` dan `approved`;
- yang **tidak** dihitung: `rejected` (permintaan ditolak tidak memakan kuota);
- `reschedule` tidak dibatasi;
- batas dapat diubah lewat `TRAVELO_MAX_CANCELLATIONS_PER_YEAR` (isi `0` untuk
  mematikan).

Permintaan ke-4 ditolak dengan kode `cancellation_limit` dan pesan yang
menyebut tahun serta batasnya, sehingga aplikasi bisa menampilkannya apa adanya.

## 3. Pengujian

`CancellationLimitTest` — 5 tes / 17 assertions:

1. Tiga pembatalan diperbolehkan, yang keempat ditolak `cancellation_limit`.
2. Permintaan yang ditolak tidak memakai kuota.
3. Permintaan tahun lalu tidak dihitung.
4. Perubahan tanggal tidak terkena batas.
5. Batas bisa dimatikan (`0`).

`RefundPolicyTest` diperbarui ke tier baru:

- 7 hari dan 6 hari → 100% (sebelumnya 6 hari 50%);
- 3 hari → 100%;
- 2 hari dan hari-H → 50% (sebelumnya 0%);
- grace window tetap 100%.

`BookingChangeRequestTest` tetap menguji cabang refund nol (tier kustom dan
override manual) dengan tabel tier legacy eksplisit.

Suite penuh: **486 passed / 2.553 assertions (EXIT=0)**.

## 4. Dampak ke aplikasi

- Pratinjau refund di Android memakai angka dari server, jadi otomatis
  menampilkan 100%/50% sesuai aturan baru.
- Pesan penolakan batas pembatalan diteruskan dari API dan tampil di dialog
  pembatalan.
