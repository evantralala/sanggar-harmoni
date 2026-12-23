<?php

namespace App\Support;

class Lang
{
    public const JS = [
        'public' => [
            'dan', 'Foto :name', ':n lagu dalam :m sesi', ':n penyanyi dalam :m kelompok suara', ':n pemusik',
            'Video bumper', ':n hari lagi', 'Besok', 'Hari ini, :n jam lagi', ':n menit lagi', 'Konser sedang berlangsung',
            'Istirahat', ':n menit', 'mulai :time', 'Lirik', 'Terjemahan', 'Tutup semua', 'Buka semua',
            'Geser untuk melihat solois lainnya', ':n orang', 'pemimpin', 'pemimpin suara',
            'Sesi :n: :title', 'Sesi :n',
        ],
        'ticket' => [
            'Belum ada kursi', 'Maksimal :n kursi', ':n kursi: :seats', 'Gratis', 'Memproses', 'Belum ada tiket', ':n tiket',
            'Bayar :amount dengan :method', 'Pilih cara bayar', 'Pembayaran sedang bermasalah. Coba lagi beberapa saat lagi.',
            'Gagal terhubung, cek koneksi internet.', 'Halaman sudah terlalu lama dibuka. Muat ulang halaman lalu coba lagi.',
        ],
        'admin' => [
            'Sudah diubah untuk booklet. Web tidak ikut berubah.', 'Isi ini sama dengan web. Ubah langsung kalau booklet perlu beda.', 'Diubah untuk booklet', 'Orang', 'Lagu',
            'Halaman tambahan', 'Belum ada judul', 'Edit sendiri', 'Mengupload...', 'Ganti foto', 'Upload foto',
            'Tersalin', 'item ini', 'Hapus :what?', ':n anggota ditambahkan. Jangan lupa Simpan.', 'Tata Tertib', 'Program',
            'Tentang Karya', 'Lagu & Makna', 'Komposer', 'Profil Choir', 'Konduktor', 'Solois', 'Anggota Choir',
            'Pengiring', 'Nomor urut', 'Nama komposer', 'Nama pengisi', 'Nomor lagu', 'Jenis & suara (Chorus, SATB)',
            'Terjemahan', 'Sumber / keterangan', 'Catatan makna', 'Foto', 'Tahun hidup', 'Bio',
            'Jumlah orang (label otomatis)', 'Nama tema:', 'Tema gagal disimpan.',
            'Hapus tema ":name"? Event yang sudah memakai tema ini tidak berubah.', 'Gagal menghapus tema.',
            'File terupload. Jangan lupa Simpan.', 'Upload gagal.', 'File terlalu besar untuk server.',
            'Upload gagal, cek koneksi.',
            'Sesi login habis. Muat ulang halaman lalu login lagi (perubahan belum tersimpan).',
            'Gagal terhubung, cek koneksi internet.', 'Gagal menyimpan.', 'Tersimpan pukul :time',
            'Tayangkan perubahan ke penonton?', 'Tayangkan event ini? Event yang sedang tayang akan diganti.',
            'Gagal menayangkan.', 'Sudah tayang.', 'Belum disimpan', 'Draft, belum tayang', 'Tersimpan, belum tayang',
            'Sudah tayang', 'Perubahan yang belum disimpan akan hilang.', 'Tayang', 'Draft', 'Mengupload :n%',
            'Ganti video', 'Upload video MP4', 'Tampil', 'Disembunyikan', '(otomatis)', 'Aturan baru', 'Istirahat',
            'Sesi: :title', '(tanpa judul)', 'Teks istirahat', 'Judul sesi', 'Durasi (opsional)',
            'Jam mulai (opsional)', 'mis. 15 menit', 'mis. 19.00 WIB', 'Tampilkan durasi istirahat',
            'Tampilkan jam mulai', 'Nama belum diisi', 'Kelompok baru',
            ':n orang', 'orang ini', 'Sponsor baru', 'Menyimpan…', 'Simpan', 'Menayangkan…', 'Tayangkan',
            'Kategori :n', ':n kursi', ':n kursi kategori ini akan dihapus dari denah. Lanjut?', 'Menyimpan', 'Gagal menyimpan',
            'Tersimpan', 'Panggung', 'Lorong', 'Gagal terhubung', 'Coba lagi',
            'Izin kamera ditolak. Ketik kode tiket di bawah.', 'Kamera tidak bisa membaca QR di browser ini. Ketik kode tiket di bawah.',
            'Bebas', 'Foto gagal diproses.', ':n dari :m tampil', 'Nama juga diganti di :n baris Program.',
        ],
    ];

    public static function js(string $group): array
    {
        $out = [];
        foreach (self::JS[$group] ?? [] as $key) {
            $out[$key] = __($key);
        }
        return $out;
    }
}
