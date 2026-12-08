# Tindak lanjut audit 001: Hero beranda

- Tanggal: 2026-12-05
- Nomor yang disetujui owner: 2–13 (nomor 1 tidak dipilih, tapi ikut hilang karena elemennya dihapus pada #5)
- Arah: Editorial outdoor (ENERGY 2 / RHYTHM 3 / MOTION 1)

## Yang dikerjakan

| # | Status | Perubahan |
|---|---|---|
| 1 | Ikut selesai | `.hero-campfire-glow` dan animasinya dihapus bersama #5. Hero tidak punya animasi berulang. |
| 2 | Selesai | `<img>` hero punya `width="1200" height="1500"` dan `alt` yang deskriptif. |
| 3 | Selesai | Pil di atas judul dihapus. Field "Label Badge Atas" dihapus dari Pengaturan Toko. |
| 4 | Selesai | Judul hero memakai `font-semibold` (600). Fraunces sekarang dimuat sebagai rentang 500–900, jadi 63 judul lain yang memakai `font-black`/`font-extrabold` juga tidak lagi memakai tebal palsu. |
| 5 | Selesai | Bulatan cahaya oranye dan dua gradien gelap dihapus. Judul berada di atas latar halaman. |
| 6 | Selesai | Warna amber hilang dari hero. Tombol utama memakai olive utama (`--primary`), sama dengan tombol lain di situs. Aksen karat tidak dipakai karena owner menunda langkah 6. |
| 7 | Selesai | Tidak ada `backdrop-blur` di hero. |
| 8 | Selesai | Tidak ada bayangan di hero. |
| 9 | Selesai | Layout baru: judul Fraunces besar di 7 kolom kiri, foto tegak 4:5 di 5 kolom kanan, tanpa tinggi 88vh. Di HP, teks tampil dulu lalu foto mendatar. |
| 10 | Selesai | Foto barang Adzra (dikonfirmasi owner) dipotong tegak. Bagian bawahnya ditutup siluet hutan pinus berwarna latar halaman sebagai motif identitas. |
| 11 | Selesai | Teks baru tanpa klise. Judul: "Sewa alat camping di Pacet, ambil sebelum berangkat." Subjudul menyebut barang nyata dan alur sewanya. Teks di database lokal ikut diperbarui. |
| 12 | Selesai | Jam buka dihapus dari hero (tetap ada di bagian Lokasi dan footer). Hero menampilkan dua fakta pemesanan: DP 50% dan lokasi ambil barang dengan tautan peta. |
| 13 | Selesai | Foto Unsplash mendapat `srcset` 640/960/1280 dan `sizes`. Foto dari URL lain tetap dipakai apa adanya. |

## Permintaan tambahan dari owner

- **Alamat toko:** fallback alamat di footer dan seeder diganti ke alamat Pandanarum, Pacet. Alamat di database sudah benar sebelumnya.
- **Tema dua mode:** opsi "Ikuti Sistem" dihapus dari dropdown. Bawaan adalah terang. Pengguna lama dengan pilihan "sistem" otomatis mendapat mode terang. Ikon matahari/bulan di dropdown tidak lagi memakai amber dan indigo.

## Delivery Gate

| Pemeriksaan | Hasil | Bukti |
|---|---|---|
| Tidak ada em dash di teks baru | PASS | Judul, subjudul, label hero |
| Fakta tidak dikarang | PASS | DP 50%, Pandanarum Pacet, dan barang di subjudul berasal dari sistem dan owner |
| Tombol berfungsi | PASS | Tombol utama ke `/katalog?type=rental`, tautan kedua ke `/paket`, peta ke Google Maps (bisa diubah di Pengaturan Toko) |
| Mode terang dan gelap | PASS | Tangkapan layar desktop terang dan gelap. Teks terbaca karena tidak lagi di atas foto. |
| HP (500 px) | PASS | Tidak ada scroll horizontal, judul 3 baris, foto di bawah teks |
| Gerak | PASS | Hanya transisi hover/fokus |
| Tes otomatis | PASS | 87 tes lulus (2093 assertion) |

## Catatan

- Banner cookie menutupi baris info hero saat kunjungan pertama. Ini perilaku banner yang sudah ada, bukan bagian dari audit ini.
- Foto sebaiknya diunggah ke penyimpanan sendiri, bukan Unsplash, supaya tidak bergantung pada layanan luar.
