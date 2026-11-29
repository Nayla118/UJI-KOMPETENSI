<?php

return [
    'common' => [
        'brand' => 'Travelo',
        'terms_link' => 'Syarat & Ketentuan',
        'privacy_link' => 'Kebijakan Privasi',
        'effective' => 'Berlaku sejak',
        'version' => 'Versi',
        'entity' => 'Penyelenggara',
        'address' => 'Alamat',
        'contact_title' => 'Hubungi kami',
        'contact_body' => 'Pertanyaan tentang dokumen ini, permintaan akses data, atau keluhan dapat dikirim ke :email.',
        'contact_missing' => 'Alamat email resmi belum diisi oleh penyelenggara. Hubungi tim Travelo melalui aplikasi.',
        'language' => 'Bahasa',
        'governing' => 'Versi Bahasa Indonesia adalah versi yang mengikat. Terjemahan hanya untuk kemudahan membaca.',
        'footer' => '© :year Travelo · Dokumen ini dapat berubah; tanggal dan versi terbaru selalu ditampilkan di halaman ini.',
        'back' => 'Kembali ke Travelo',
    ],

    'terms' => [
        'title' => 'Syarat & Ketentuan',
        'meta' => 'Ketentuan penggunaan aplikasi Travelo, pemesanan paket wisata, pembayaran, tiket, perubahan jadwal, pembatalan, dan refund.',
        'intro' => 'Dokumen ini mengatur penggunaan aplikasi Travelo dan layanan pemesanan paket wisata yang diselenggarakan oleh :entity. Dengan membuat akun atau memesan paket, kamu menyetujui ketentuan di bawah ini.',
        'sections' => [
            [
                'heading' => 'Definisi',
                'paragraphs' => [
                    'Travelo adalah aplikasi pemesanan paket wisata. Penyelenggara :entity bertindak sebagai perantara pemesanan; pelaksanaan kunjungan dilakukan oleh operator destinasi yang tercantum pada masing-masing paket.',
                    'Traveller adalah pemilik akun yang memesan. Pengunjung adalah setiap orang yang datanya dicantumkan pada pemesanan, termasuk pemesan.',
                ],
            ],
            [
                'heading' => 'Akun dan keamanan',
                'bullets' => [
                    'Data akun harus benar dan diperbarui. Identitas palsu dapat menyebabkan tiket tidak diterbitkan atau ditolak di gerbang.',
                    'Satu akun digunakan oleh satu traveller. Kamu bertanggung jawab menjaga akses ke email dan perangkatmu.',
                    'Kami dapat membatasi atau menonaktifkan akun yang melanggar ketentuan, melakukan penipuan pembayaran, atau menyalahgunakan promo.',
                ],
            ],
            [
                'heading' => 'Pemesanan dan harga',
                'bullets' => [
                    'Harga ditampilkan dalam Rupiah (IDR) dan mengikuti harga yang tertera saat pemesanan dibuat.',
                    'Kuota per tanggal bersifat terbatas dan baru dianggap terpakai setelah pemesanan berhasil dibuat; pembayaran yang belum selesai tetap menahan kuota sampai batas waktunya habis.',
                    'Pesanan dianggap sah setelah pembayaran terkonfirmasi oleh penyedia pembayaran. Konfirmasi dikirim melalui aplikasi dan email.',
                    'Jika terjadi kesalahan harga yang jelas (misalnya kesalahan sistem), kami dapat membatalkan pesanan dan mengembalikan dana yang telah dibayar.',
                ],
            ],
            [
                'heading' => 'Pembayaran',
                'bullets' => [
                    'Pembayaran diproses oleh Midtrans. Travelo tidak menyimpan nomor kartu atau kredensial pembayaranmu.',
                    'Setiap pesanan memiliki batas waktu pembayaran. Pesanan yang melewati batas waktu dibatalkan otomatis dan kuotanya dilepas.',
                    'Pembayaran yang masuk setelah pesanan kedaluwarsa akan dicek ulang ketersediaan kursinya. Jika kursi sudah habis, dana dikembalikan melalui proses refund manual.',
                ],
            ],
            [
                'heading' => 'Tiket dan dokumen pengunjung',
                'bullets' => [
                    'E-ticket berisi kode QR bertanda tangan server. Satu tiket hanya dapat dipakai satu kali pada tanggal kunjungan yang tertera.',
                    'Dokumen identitas setiap pengunjung wajib diunggah dan diverifikasi petugas sebelum tiket dapat diterbitkan. Verifikasi dilakukan manual oleh tim kami.',
                    'Jangan membagikan kode QR atau kode cadangan tiket. Penyalahgunaan kode menjadi tanggung jawab pemilik pemesanan.',
                    'Dokumen identitas disimpan secara privat dan dihapus otomatis setelah masa retensi berakhir.',
                ],
            ],
            [
                'heading' => 'Perubahan jadwal, pembatalan, dan refund',
                'bullets' => [
                    'Perubahan tanggal diajukan melalui aplikasi dan baru berlaku setelah disetujui admin serta tersedia kursi pada tanggal baru. Perubahan tanggal tidak dikenakan biaya, dan tiket lama otomatis tidak berlaku.',
                    'Pembatalan juga memerlukan persetujuan admin. Refund dihitung dari jumlah yang benar-benar dibayar (termasuk diskon promo) dengan kebijakan bertingkat: 100% untuk pembatalan 7 hari atau lebih sebelum kunjungan, 50% untuk 3–6 hari, dan 0% untuk kurang dari 3 hari.',
                    'Pembatalan yang diajukan dalam 24 jam setelah pembayaran dikembalikan 100%, terlepas dari tingkatan di atas.',
                    'Refund diproses ke metode pembayaran asal dan umumnya membutuhkan 1–7 hari kerja. Referensi refund ditampilkan pada detail booking.',
                    'Tiket yang sudah dipakai, tanggal kunjungan yang sudah lewat, atau pesanan yang belum dibayar tidak dapat dibatalkan/direfund.',
                ],
            ],
            [
                'heading' => 'Kewajiban pengunjung',
                'bullets' => [
                    'Hadir sesuai jadwal dan mengikuti arahan operator destinasi, termasuk aturan keselamatan dan jam operasional.',
                    'Membawa dokumen identitas asli yang sesuai dengan data pengunjung bila diminta di lokasi.',
                    'Tidak membawa barang terlarang, merusak fasilitas, atau mengganggu pengunjung lain.',
                ],
            ],
            [
                'heading' => 'Penolakan masuk',
                'paragraphs' => [
                    'Operator dapat menolak masuk bila tiket tidak valid, identitas tidak sesuai, pengunjung melanggar aturan keselamatan, atau kondisi lapangan tidak memungkinkan. Penolakan karena pelanggaran ketentuan tidak disertai refund.',
                ],
            ],
            [
                'heading' => 'Keadaan di luar kendali (force majeure)',
                'paragraphs' => [
                    'Cuaca ekstrem, penutupan destinasi oleh pihak berwenang, bencana, gangguan sistem pembayaran, atau keadaan lain di luar kendali kami dapat mengubah atau membatalkan jadwal. Dalam keadaan tersebut kami menawarkan tanggal pengganti atau refund sesuai kebijakan yang berlaku, dan tidak bertanggung jawab atas kerugian tidak langsung seperti biaya perjalanan atau akomodasi.',
                ],
            ],
            [
                'heading' => 'Batasan tanggung jawab',
                'paragraphs' => [
                    'Sejauh diizinkan hukum, tanggung jawab kami atas suatu pesanan dibatasi pada jumlah yang kamu bayarkan untuk pesanan tersebut. Ketentuan ini tidak mengurangi hak yang tidak dapat dikesampingkan berdasarkan hukum yang berlaku, termasuk hak konsumen.',
                ],
            ],
            [
                'heading' => 'Kekayaan intelektual',
                'paragraphs' => [
                    'Logo, desain, teks, dan perangkat lunak Travelo dilindungi hak kekayaan intelektual. Kamu tidak boleh menyalin, mendistribusikan, atau menggunakan materi tersebut untuk kepentingan komersial tanpa izin tertulis.',
                ],
            ],
            [
                'heading' => 'Pengaduan, hukum yang berlaku, dan perubahan',
                'bullets' => [
                    'Keluhan dapat disampaikan melalui kontak di bawah; kami berupaya menanggapi dalam 3 hari kerja.',
                    'Dokumen ini tunduk pada hukum Republik Indonesia.',
                    'Kami dapat memperbarui ketentuan ini. Versi dan tanggal berlaku selalu ditampilkan di halaman ini; perubahan material akan diberitahukan melalui aplikasi atau email.',
                ],
            ],
        ],
    ],

    'privacy' => [
        'title' => 'Kebijakan Privasi',
        'meta' => 'Data apa yang dikumpulkan Travelo, untuk apa, siapa yang dapat mengaksesnya, berapa lama disimpan, dan hak traveller atas datanya.',
        'intro' => 'Kebijakan ini menjelaskan bagaimana :entity memproses data pribadi saat kamu menggunakan aplikasi Travelo. Kami mengumpulkan data seperlunya untuk menjalankan pemesanan, penerbitan tiket, pembayaran, dan dukungan.',
        'sections' => [
            [
                'heading' => 'Ringkasan',
                'bullets' => [
                    'Kami mengumpulkan data akun, data pemesanan, data pengunjung (termasuk dokumen identitas), dan data pembayaran yang diproses penyedia pembayaran.',
                    'Dokumen identitas hanya dilihat oleh petugas yang berwenang, disimpan di penyimpanan privat, dan dihapus otomatis setelah masa retensi.',
                    'Kami tidak menjual data pribadi dan tidak menampilkan iklan pihak ketiga di aplikasi.',
                ],
            ],
            [
                'heading' => 'Data yang kami kumpulkan',
                'bullets' => [
                    'Data akun: nama, email, nomor telepon, tanggal lahir, kota, dan foto profil bila kamu mengunggahnya.',
                    'Data pemesanan: paket, tanggal kunjungan, jumlah pengunjung, kode promo, dan riwayat status.',
                    'Data pengunjung: nama, jenis dan nomor identitas, serta file dokumen identitas (KTP/KIA/kartu pelajar) bila diwajibkan.',
                    'Data pembayaran: metode, status, waktu pembayaran, dan referensi transaksi dari Midtrans. Kami tidak menyimpan nomor kartu atau CVV.',
                    'Data teknis: token perangkat untuk notifikasi, log aktivitas portal, dan informasi perangkat minimum untuk keamanan.',
                    'Data komunikasi: pesan dukungan dan email transaksional yang kami kirim.',
                ],
            ],
            [
                'heading' => 'Dasar dan tujuan pemrosesan',
                'bullets' => [
                    'Menjalankan pesanan yang kamu buat (kontrak): membuat booking, menahan kuota, menerbitkan tiket, memproses pembayaran.',
                    'Kewajiban hukum dan operasional: pencatatan transaksi, pencegahan penipuan, audit, dan penyelesaian sengketa.',
                    'Persetujuan: notifikasi push dan pemrosesan dokumen identitas untuk verifikasi di gerbang. Persetujuan dapat ditarik, namun dapat menyebabkan tiket tidak dapat diterbitkan.',
                    'Kepentingan sah: keamanan sistem, pencegahan penyalahgunaan promo, dan peningkatan kualitas layanan.',
                ],
            ],
            [
                'heading' => 'Dokumen identitas (data sensitif)',
                'bullets' => [
                    'Dokumen disimpan di disk privat, tidak pernah di folder publik, dan hanya dapat diakses petugas dengan izin serta wilayah destinasi yang sesuai.',
                    'Status verifikasi hanya diberikan lewat review manual petugas. Ini bukan verifikasi resmi dari instansi penerbit identitas.',
                    'Dokumen dihapus otomatis setelah masa retensi berakhir (default 90 hari setelah tanggal kunjungan). Nomor identitas ditampilkan dalam bentuk tersamar pada antarmuka dan API.',
                    'Satu tiket mewakili satu pemesanan, bukan satu dokumen per pengunjung; jumlah pengunjung tetap tercatat pada data tiket.',
                ],
            ],
            [
                'heading' => 'Pembayaran',
                'paragraphs' => [
                    'Pembayaran diproses oleh Midtrans sebagai penyedia pembayaran. Data instrumen pembayaran (misalnya kartu) dikirim langsung ke penyedia tersebut dan tidak disimpan di server Travelo. Kami menerima hasil transaksi berupa status, metode, dan referensi.',
                ],
            ],
            [
                'heading' => 'Berbagi data',
                'bullets' => [
                    'Operator destinasi menerima data yang diperlukan untuk pelaksanaan kunjungan: nama pemesan, jumlah pengunjung, tanggal, dan status tiket.',
                    'Penyedia layanan: Midtrans (pembayaran), penyedia email (pengiriman OTP dan email transaksional), Firebase (autentikasi dan notifikasi push).',
                    'Pihak berwenang, bila diwajibkan hukum atau untuk menanggapi permintaan yang sah.',
                    'Kami tidak menjual atau menyewakan data pribadi.',
                ],
            ],
            [
                'heading' => 'Penyimpanan dan keamanan',
                'bullets' => [
                    'Koneksi aplikasi dan portal menggunakan HTTPS. Token sesi disimpan di perangkat dan dapat dicabut saat logout atau akun dinonaktifkan.',
                    'QR tiket ditandatangani server (HMAC) dan hanya terbit untuk pemesanan yang sudah dibayar; token tidak dimuat dalam notifikasi atau email.',
                    'Akses portal dibatasi per peran dan wilayah destinasi, dan tindakan penting dicatat pada audit log.',
                    'Walaupun demikian, tidak ada sistem yang sepenuhnya bebas risiko. Laporkan dugaan kebocoran melalui kontak di bawah.',
                ],
            ],
            [
                'heading' => 'Masa retensi',
                'bullets' => [
                    'Data akun dan pemesanan disimpan selama akun aktif dan selama diperlukan untuk kewajiban hukum serta penyelesaian sengketa.',
                    'Dokumen identitas dihapus setelah masa retensi (default 90 hari setelah kunjungan) oleh proses terjadwal.',
                    'Log teknis disimpan terbatas untuk keamanan dan pemecahan masalah.',
                ],
            ],
            [
                'heading' => 'Hak kamu',
                'bullets' => [
                    'Mengakses dan memperbarui data profil langsung dari aplikasi.',
                    'Meminta salinan, koreksi, atau penghapusan data tertentu melalui kontak di bawah; permintaan akan diverifikasi terlebih dahulu.',
                    'Menarik persetujuan notifikasi push kapan saja melalui pengaturan perangkat.',
                    'Menyampaikan keluhan atas pemrosesan data kepada kami, dan kepada otoritas perlindungan data yang berwenang bila diperlukan.',
                ],
            ],
            [
                'heading' => 'Anak dan data minimal',
                'paragraphs' => [
                    'Akun hanya boleh dibuat oleh traveller yang cakap hukum. Data anak (misalnya KIA atau kartu pelajar) hanya diisi oleh pemesan dewasa yang bertanggung jawab atas pengunjung tersebut.',
                ],
            ],
            [
                'heading' => 'Cookie dan teknologi serupa',
                'paragraphs' => [
                    'Portal web memakai cookie sesi yang diperlukan untuk login dan keamanan. Aplikasi Android tidak memakai cookie iklan dan tidak menampilkan iklan pihak ketiga.',
                ],
            ],
            [
                'heading' => 'Perubahan kebijakan',
                'paragraphs' => [
                    'Kebijakan ini dapat diperbarui. Versi yang berlaku ditampilkan di halaman ini dan disimpan bersama persetujuan traveller saat mendaftar. Perubahan material akan diberitahukan melalui aplikasi atau email.',
                ],
            ],
        ],
    ],
];
