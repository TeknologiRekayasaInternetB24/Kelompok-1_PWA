@extends('layouts.app')

@section('title', 'Panduan Pemesanan & Aturan Sewa')
@section('description', 'Cara sewa alat camping di Adzra Camping: daftar akun, pilih tanggal, bayar penuh atau DP 50%, unggah KTP, ambil di toko Pacet, dan aturan denda keterlambatan.')

@php
    $expireHours = (int) \App\Models\Setting::get('expire_hours', 6);
    // Ilustrasi dibuat dari HTML/CSS (bukan gambar), jadi teksnya tetap tajam di layar mana pun.
    $screen = 'rounded-[1.75rem] border-[6px] border-adzra-900 dark:border-adzra-700 bg-[var(--bg)] shadow-xl overflow-hidden w-full max-w-[300px] mx-auto';
    $bar = 'flex items-center justify-between px-4 py-2 bg-[var(--surface)] border-b border-[var(--border)] text-[12px] font-bold text-[var(--text)]';
    $card = 'bg-[var(--surface)] rounded-xl border border-[var(--border)] p-3';
    $btn = 'block text-center rounded-lg bg-[var(--primary)] text-[var(--on-primary)] text-[13px] font-bold py-2';
    $mark = 'ring-2 ring-offset-2 ring-offset-[var(--bg)] ring-amber-500';

    $steps = [
        ['daftar', 'Daftar & masuk'],
        ['pilih', 'Pilih barang & tanggal'],
        ['keranjang', 'Keranjang & S&K'],
        ['bayar', 'Bayar: penuh atau DP 50%'],
        ['verifikasi', 'Konfirmasi & verifikasi'],
        ['dashboard', 'Pantau di Dashboard'],
        ['ambil', 'Ambil di toko + KTP'],
        ['kembali', 'Kembalikan barang'],
    ];
@endphp

@section('content')
<div class="max-w-5xl mx-auto space-y-14">

    {{-- Pembuka --}}
    <header class="space-y-4 text-center max-w-2xl mx-auto">
        <p class="text-xs font-bold uppercase tracking-wider text-[var(--secondary)]">Panduan pelanggan</p>
        <h1 class="text-3xl sm:text-4xl text-[var(--text)]">Cara sewa &amp; beli di Adzra Camping</h1>
        <p class="text-base text-[var(--text-muted)]">
            Delapan langkah dari daftar akun sampai mengembalikan barang, lengkap dengan aturan pembayaran, KTP, dan denda.
            Gambar di setiap langkah meniru layar yang akan Anda lihat; bagian bergaris kuning adalah yang perlu Anda tekan atau isi.
        </p>
    </header>

    {{-- Daftar isi --}}
    <nav aria-label="Daftar langkah" class="bg-[var(--surface)] rounded-3xl border-2 border-[var(--border)] p-5 sm:p-6">
        <h2 class="text-lg text-[var(--text)] mb-4">Alur singkat</h2>
        <ol class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3">
            @foreach ($steps as $i => [$id, $label])
                <li>
                    <a href="#{{ $id }}" class="flex items-center gap-3 rounded-xl border border-[var(--border)] p-3 hover:border-[var(--primary)] transition-colors">
                        <span class="w-8 h-8 shrink-0 rounded-full bg-[var(--primary)] text-[var(--on-primary)] flex items-center justify-center text-sm font-black">{{ $i + 1 }}</span>
                        <span class="text-sm font-bold text-[var(--text)]">{{ $label }}</span>
                    </a>
                </li>
            @endforeach
        </ol>
        <p class="text-sm text-[var(--text-muted)] mt-4">
            Langsung ke: <a href="#aturan" class="font-bold text-[var(--primary)] hover:underline">Aturan penting</a> ·
            <a href="#hitungan" class="font-bold text-[var(--primary)] hover:underline">Contoh hitungan DP &amp; denda</a> ·
            <a href="#faq" class="font-bold text-[var(--primary)] hover:underline">Tanya jawab</a>
        </p>
    </nav>

    {{-- ============================ LANGKAH ============================ --}}
    @php $n = 0; @endphp

    {{-- 1. Daftar --}}
    <section id="daftar" class="scroll-mt-28 grid md:grid-cols-2 gap-8 items-center">
        <div class="space-y-3">
            <p class="text-sm font-black text-[var(--secondary)]">Langkah {{ ++$n }}</p>
            <h2 class="text-2xl text-[var(--text)]">Daftar akun, lalu masuk</h2>
            <ul class="text-[15px] text-[var(--text)] space-y-2 list-disc pl-5 leading-relaxed">
                <li>Tekan <strong>Masuk</strong> di pojok kanan atas, lalu <strong>Daftar Akun Baru</strong>.</li>
                <li>Isi nama, <strong>nomor WhatsApp aktif</strong>, email, dan alamat. Nomor WA dipakai admin untuk konfirmasi.</li>
                <li>Password minimal 8 karakter: huruf besar, huruf kecil, angka, dan simbol.</li>
                <li>Melihat katalog tidak perlu akun. Akun dibutuhkan saat menambah barang ke keranjang.</li>
            </ul>
        </div>
        <figure>
            <div class="{{ $screen }}" role="img" aria-label="Contoh layar formulir pendaftaran">
                <div class="{{ $bar }}"><span>Daftar Akun</span><span class="text-[var(--text-muted)]">1/1</span></div>
                <div class="p-4 space-y-2.5 text-[12px]">
                    @foreach (['Nama lengkap' => 'Budi Santoso', 'No. WhatsApp' => '+62 812 3456 7890', 'Email' => 'budi@email.com', 'Password' => '••••••••••'] as $f => $v)
                        <div>
                            <p class="font-bold text-[var(--text)] mb-1">{{ $f }}</p>
                            <p class="{{ $card }} !py-2 text-[var(--text)] {{ $f === 'No. WhatsApp' ? $mark : '' }}">{{ $v }}</p>
                        </div>
                    @endforeach
                    <span class="{{ $btn }} {{ $mark }}">Daftar</span>
                </div>
            </div>
            <figcaption class="text-center text-sm text-[var(--text-muted)] mt-3">Pastikan nomor WhatsApp benar.</figcaption>
        </figure>
    </section>

    {{-- 2. Pilih barang --}}
    <section id="pilih" class="scroll-mt-28 grid md:grid-cols-2 gap-8 items-center">
        <div class="space-y-3 md:order-2">
            <p class="text-sm font-black text-[var(--secondary)]">Langkah {{ ++$n }}</p>
            <h2 class="text-2xl text-[var(--text)]">Pilih barang dan tanggal sewa</h2>
            <ul class="text-[15px] text-[var(--text)] space-y-2 list-disc pl-5 leading-relaxed">
                <li>Buka <strong>Katalog Alat</strong> atau <strong>Paket Bundle</strong>, lalu pilih barang.</li>
                <li>Untuk sewa, isi <strong>tanggal mulai</strong> dan <strong>tanggal selesai</strong>. Stok yang tampil adalah stok yang masih kosong di tanggal itu.</li>
                <li>Harga sewa dihitung <strong>per hari</strong>: harga × jumlah unit × jumlah hari.</li>
                <li>Tekan <strong>Masukkan ke Keranjang</strong>.</li>
            </ul>
        </div>
        <figure class="md:order-1">
            <div class="{{ $screen }}" role="img" aria-label="Contoh layar detail barang dengan pilihan tanggal sewa">
                <div class="{{ $bar }}"><span>Tenda Dome 4 Orang</span><span class="text-[var(--primary)]">Rp 50.000/hari</span></div>
                <div class="p-4 space-y-3 text-[12px]">
                    <div class="h-24 rounded-xl bg-gradient-to-br from-adzra-300 to-adzra-600 flex items-end p-2">
                        <span class="bg-[var(--surface)] text-[var(--text)] font-bold rounded-md px-2 py-0.5">Stok tersedia: 3</span>
                    </div>
                    <div class="grid grid-cols-2 gap-2 {{ $mark }} rounded-xl p-1">
                        <div><p class="font-bold text-[var(--text)] mb-1">Mulai</p><p class="{{ $card }} !py-2 text-[var(--text)]">12 Des 2026</p></div>
                        <div><p class="font-bold text-[var(--text)] mb-1">Selesai</p><p class="{{ $card }} !py-2 text-[var(--text)]">14 Des 2026</p></div>
                    </div>
                    <div class="flex items-center justify-between"><span class="font-bold text-[var(--text)]">Jumlah</span><span class="{{ $card }} !py-1 !px-4 font-bold text-[var(--text)]">1</span></div>
                    <span class="{{ $btn }} {{ $mark }}">Masukkan ke Keranjang Sewa</span>
                </div>
            </div>
            <figcaption class="text-center text-sm text-[var(--text-muted)] mt-3">12–14 Des dihitung 2 hari sewa.</figcaption>
        </figure>
    </section>

    {{-- 3. Keranjang --}}
    <section id="keranjang" class="scroll-mt-28 grid md:grid-cols-2 gap-8 items-center">
        <div class="space-y-3">
            <p class="text-sm font-black text-[var(--secondary)]">Langkah {{ ++$n }}</p>
            <h2 class="text-2xl text-[var(--text)]">Cek keranjang dan setujui S&amp;K</h2>
            <ul class="text-[15px] text-[var(--text)] space-y-2 list-disc pl-5 leading-relaxed">
                <li>Keranjang <strong>sewa</strong> dan <strong>beli</strong> terpisah. Satu kali checkout hanya untuk satu jenis; jenis lainnya tetap tersimpan untuk checkout berikutnya.</li>
                <li>Semua barang sewa dalam satu checkout harus memakai <strong>tanggal yang sama</strong>.</li>
                <li>Punya kode promo? Masukkan di kotak promo sebelum checkout.</li>
                <li>Tekan <strong>Lanjutkan ke Pembayaran</strong>. Jendela Syarat &amp; Ketentuan muncul: baca sampai bawah, lalu tekan <strong>Saya Setuju &amp; Lanjutkan Pembayaran</strong>.</li>
            </ul>
        </div>
        <figure>
            <div class="{{ $screen }}" role="img" aria-label="Contoh layar keranjang dan jendela syarat dan ketentuan">
                <div class="{{ $bar }}"><span>Keranjang</span><span class="text-[var(--text-muted)]">2 barang</span></div>
                <div class="p-4 space-y-2.5 text-[12px]">
                    <div class="{{ $card }} flex justify-between"><span class="font-bold text-[var(--text)]">Tenda Dome × 1</span><span class="text-[var(--text)]">Rp 100.000</span></div>
                    <div class="{{ $card }} flex justify-between"><span class="font-bold text-[var(--text)]">Sleeping Bag × 2</span><span class="text-[var(--text)]">Rp 60.000</span></div>
                    <div class="flex justify-between font-bold text-[var(--text)] pt-1"><span>Subtotal</span><span>Rp 160.000</span></div>
                    <span class="{{ $btn }}">Lanjutkan ke Pembayaran</span>
                    <div class="{{ $card }} !border-2 space-y-2 shadow-lg">
                        <p class="font-bold text-[13px] text-[var(--text)]">Syarat &amp; Ketentuan Sewa</p>
                        <div class="space-y-1 text-[var(--text-muted)]">
                            <p>1. KTP asli wajib saat pengambilan.</p>
                            <p>2. Terlambat dikenai denda harian.</p>
                            <p class="text-center font-bold">↓ gulir sampai bawah ↓</p>
                        </div>
                        <span class="{{ $btn }} {{ $mark }}">Saya Setuju &amp; Lanjutkan Pembayaran</span>
                    </div>
                </div>
            </div>
        </figure>
    </section>

    {{-- 4. Bayar --}}
    <section id="bayar" class="scroll-mt-28 grid md:grid-cols-2 gap-8 items-center">
        <div class="space-y-3 md:order-2">
            <p class="text-sm font-black text-[var(--secondary)]">Langkah {{ ++$n }}</p>
            <h2 class="text-2xl text-[var(--text)]">Pilih cara bayar dan unggah bukti</h2>
            <ul class="text-[15px] text-[var(--text)] space-y-2 list-disc pl-5 leading-relaxed">
                <li><strong>Bayar penuh</strong>: transfer seluruh total sekarang. Di toko tidak ada tagihan lagi.</li>
                <li><strong>DP 50%</strong> (khusus sewa): transfer <strong>setengah</strong> total sekarang, <strong>setengah sisanya dibayar di toko</strong> saat mengambil barang. Layar checkout menampilkan kedua nominal itu.</li>
                <li>Pembelian barang selalu <strong>bayar penuh</strong>.</li>
                <li>Transfer ke rekening yang tertera atau scan QRIS, lalu <strong>unggah bukti bayar</strong>: JPG, PNG, atau PDF, <strong>maksimal 5 MB</strong>.</li>
                <li>Transfer <strong>tepat</strong> sesuai nominal di layar.</li>
            </ul>
        </div>
        <figure class="md:order-1">
            <div class="{{ $screen }}" role="img" aria-label="Contoh layar checkout dengan pilihan bayar penuh atau DP 50 persen">
                <div class="{{ $bar }}"><span>Pembayaran</span><span class="text-[var(--text-muted)]">Total Rp 160.000</span></div>
                <div class="p-4 space-y-2.5 text-[12px]">
                    <div class="grid grid-cols-2 gap-2">
                        <div class="{{ $card }}">
                            <p class="font-bold text-[var(--text)]">○ Bayar penuh</p>
                            <p class="font-black text-[var(--primary)] text-[14px] mt-1">Rp 160.000</p>
                            <p class="text-[var(--text-muted)]">sekarang</p>
                        </div>
                        <div class="{{ $card }} {{ $mark }} !bg-[var(--surface-muted)]">
                            <p class="font-bold text-[var(--text)]">● DP 50%</p>
                            <p class="font-black text-[var(--primary)] text-[14px] mt-1">Rp 80.000</p>
                            <p class="text-[var(--text)] font-bold">+ Rp 80.000 di toko</p>
                        </div>
                    </div>
                    <div class="{{ $card }} space-y-1">
                        <div class="flex justify-between font-bold text-[var(--text)]"><span>Transfer sekarang</span><span class="text-[var(--primary)]">Rp 80.000</span></div>
                        <div class="flex justify-between text-[var(--text-muted)]"><span>Dibayar di toko</span><span class="font-bold text-[var(--text)]">Rp 80.000</span></div>
                    </div>
                    <div class="{{ $card }} {{ $mark }} flex items-center gap-2">
                        <span class="rounded-md bg-[var(--primary)] text-[var(--on-primary)] font-bold px-2 py-1">Pilih file</span>
                        <span class="text-[var(--text)]">bukti-transfer.jpg</span>
                    </div>
                    <p class="text-[var(--text-muted)]">JPG, PNG, PDF · maks 5 MB</p>
                    <span class="{{ $btn }}">Kirim Pesanan &amp; Konfirmasi WhatsApp</span>
                </div>
            </div>
            <figcaption class="text-center text-sm text-[var(--text-muted)] mt-3">Contoh DP: total Rp 160.000 → Rp 80.000 sekarang + Rp 80.000 di toko.</figcaption>
        </figure>
    </section>

    {{-- 5. Verifikasi --}}
    <section id="verifikasi" class="scroll-mt-28 grid md:grid-cols-2 gap-8 items-center">
        <div class="space-y-3">
            <p class="text-sm font-black text-[var(--secondary)]">Langkah {{ ++$n }}</p>
            <h2 class="text-2xl text-[var(--text)]">Kirim konfirmasi WhatsApp, tunggu verifikasi</h2>
            <ul class="text-[15px] text-[var(--text)] space-y-2 list-disc pl-5 leading-relaxed">
                <li>Setelah pesanan terkirim, WhatsApp terbuka dengan pesan yang sudah terisi (nomor pesanan, barang, nominal DP/lunas). Tekan <strong>Kirim</strong>.</li>
                <li>Status pesanan: <strong>Menunggu Verifikasi</strong>. Barang sudah dicadangkan untuk Anda.</li>
                <li>Admin mengecek bukti bayar. Bila belum diverifikasi dalam <strong>{{ $expireHours }} jam</strong>, pesanan <strong>batal otomatis</strong> dan stok dilepas.</li>
                <li>Bila bukti ditolak, alasannya tampil di dashboard. Hubungi admin lewat WhatsApp.</li>
            </ul>
        </div>
        <figure>
            <div class="{{ $screen }}" role="img" aria-label="Contoh pesan WhatsApp konfirmasi pesanan">
                <div class="flex items-center gap-2 px-4 py-2 bg-[#075E54] text-white text-[12px] font-bold">
                    <span class="w-7 h-7 rounded-full bg-white/20 flex items-center justify-center">A</span> Admin Adzra Camping
                </div>
                <div class="p-4 bg-[#ECE5DD] dark:bg-adzra-950 min-h-[260px] flex flex-col justify-end">
                    <div class="ml-auto max-w-[88%] rounded-xl rounded-tr-none bg-[#DCF8C6] text-[#111] p-3 text-[12px] leading-relaxed shadow {{ $mark }}">
                        <p class="font-bold">PESANAN BARU: ADZ-RT-7K2M9QXA</p>
                        <p>Jenis: Sewa · 12–14 Des (2 hari)</p>
                        <p>• Tenda Dome × 1</p>
                        <p>• Sleeping Bag × 2</p>
                        <p>Total: Rp 160.000</p>
                        <p class="font-bold">Dibayar: Rp 80.000 (DP 50%)</p>
                        <p>Sisa saat pengambilan: Rp 80.000</p>
                    </div>
                </div>
            </div>
        </figure>
    </section>

    {{-- 6. Dashboard --}}
    <section id="dashboard" class="scroll-mt-28 grid md:grid-cols-2 gap-8 items-center">
        <div class="space-y-3 md:order-2">
            <p class="text-sm font-black text-[var(--secondary)]">Langkah {{ ++$n }}</p>
            <h2 class="text-2xl text-[var(--text)]">Pantau semuanya di Dashboard Saya</h2>
            <ul class="text-[15px] text-[var(--text)] space-y-2 list-disc pl-5 leading-relaxed">
                <li>Buka lewat menu nama Anda → <strong>Dashboard Saya</strong> (di HP: tombol <strong>Akun</strong> di bawah).</li>
                <li><strong>Sedang berlangsung</strong>: barang yang masih di keranjang dan pesanan yang sudah checkout, lengkap dengan status bayar (<em>menunggu verifikasi</em>, <em>DP 50% diterima</em>, atau <em>Lunas</em>) dan sisa yang dibayar di toko.</li>
                <li><strong>Riwayat</strong>: pesanan yang sudah selesai, ditolak, kedaluwarsa, atau dibatalkan.</li>
                <li>Nota PDF bisa diunduh dari setiap pesanan.</li>
                <li>Dashboard hanya menampilkan <strong>transaksi milik akun Anda</strong>.</li>
            </ul>
        </div>
        <figure class="md:order-1">
            <div class="{{ $screen }}" role="img" aria-label="Contoh kartu pesanan di dashboard pelanggan">
                <div class="{{ $bar }}"><span>Dashboard Saya</span><span class="text-[var(--primary)]">Sedang berlangsung</span></div>
                <div class="p-4 space-y-2.5 text-[12px]">
                    <div class="{{ $card }} space-y-2.5">
                        <div class="flex justify-between items-center"><span class="font-mono font-bold text-[var(--text)]">#ADZ-RT-7K2M9QXA</span><span class="rounded-full border border-[var(--border)] px-2 font-bold text-[var(--text)]">Dibooking</span></div>
                        <div class="grid grid-cols-4 gap-1">
                            @foreach (['Verifikasi', 'Ambil', 'Disewa', 'Selesai'] as $i => $s)
                                <div><div class="h-1.5 rounded-full {{ $i <= 1 ? 'bg-[var(--primary)]' : 'bg-[var(--surface-muted)]' }}"></div><p class="text-xs font-bold mt-1 {{ $i === 1 ? 'text-[var(--primary)]' : 'text-[var(--text-muted)]' }}">{{ $s }}</p></div>
                            @endforeach
                        </div>
                        <div class="flex justify-between text-[var(--text-muted)]"><span>Dibayar di muka (DP)</span><span class="font-bold text-[var(--text)]">Rp 80.000</span></div>
                        <div class="flex justify-between font-bold text-[var(--text)] {{ $mark }} rounded-md px-1"><span>Dibayar di toko</span><span class="text-[var(--primary)]">Rp 80.000</span></div>
                        <span class="inline-block rounded-full bg-sky-100 text-sky-900 border border-sky-300 px-2 font-bold">DP 50% diterima</span>
                    </div>
                </div>
            </div>
        </figure>
    </section>

    {{-- 7. Ambil --}}
    <section id="ambil" class="scroll-mt-28 grid md:grid-cols-2 gap-8 items-center">
        <div class="space-y-3">
            <p class="text-sm font-black text-[var(--secondary)]">Langkah {{ ++$n }}</p>
            <h2 class="text-2xl text-[var(--text)]">Ambil barang di toko: KTP + sisa bayar</h2>
            <ol class="text-[15px] text-[var(--text)] space-y-2 list-decimal pl-5 leading-relaxed">
                <li>Datang pada tanggal mulai sewa dengan membawa <strong>KTP asli</strong>.</li>
                <li>Buka <strong>Dashboard Saya</strong>. Kartu <strong>“Unggah foto KTP”</strong> muncul paling atas untuk setiap sewa yang siap diambil. Foto KTP Anda langsung dari kamera HP, lalu tekan <strong>Unggah KTP</strong>.</li>
                <li>Tunjukkan KTP asli ke kasir untuk dicocokkan.</li>
                <li>Bila memilih DP, <strong>bayar sisanya</strong> di kasir. Barang tidak bisa dibawa sebelum lunas.</li>
                <li>Kasir menyerahkan barang; status menjadi <strong>Sedang Disewa</strong>.</li>
            </ol>
            <p class="text-sm text-[var(--text-muted)]">Tidak punya akun? Kasir akan memberi QR untuk mengunggah KTP dari HP Anda.</p>
        </div>
        <figure>
            <div class="{{ $screen }}" role="img" aria-label="Contoh kartu unggah foto KTP di dashboard">
                <div class="{{ $bar }}"><span>Dashboard Saya</span><span class="text-amber-600">Perlu tindakan</span></div>
                <div class="p-4 space-y-2.5 text-[12px]">
                    <div class="{{ $card }} !border-2 !border-[var(--primary)] space-y-2.5">
                        <p class="text-xs font-bold uppercase tracking-wider text-[var(--secondary)]">Saat di toko</p>
                        <p class="font-bold text-[14px] text-[var(--text)]">Unggah foto KTP untuk #ADZ-RT-7K2M9QXA</p>
                        <p class="text-[var(--text-muted)]">Siapkan juga sisa pembayaran <strong class="text-[var(--text)]">Rp 80.000</strong>.</p>
                        <div class="rounded-lg border-2 border-dashed border-[var(--border)] h-20 flex items-center justify-center gap-2 text-[var(--text-muted)] font-bold {{ $mark }}">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            Foto KTP
                        </div>
                        <span class="{{ $btn }}">Unggah KTP</span>
                    </div>
                </div>
            </div>
            <figcaption class="text-center text-sm text-[var(--text-muted)] mt-3">JPG/PNG maks 3 MB · disimpan terenkripsi.</figcaption>
        </figure>
    </section>

    {{-- 8. Kembali --}}
    <section id="kembali" class="scroll-mt-28 grid md:grid-cols-2 gap-8 items-center">
        <div class="space-y-3 md:order-2">
            <p class="text-sm font-black text-[var(--secondary)]">Langkah {{ ++$n }}</p>
            <h2 class="text-2xl text-[var(--text)]">Kembalikan barang tepat waktu</h2>
            <ul class="text-[15px] text-[var(--text)] space-y-2 list-disc pl-5 leading-relaxed">
                <li>Kembalikan ke toko <strong>paling lambat tanggal selesai</strong> sewa.</li>
                <li>Kasir memeriksa kondisi tiap barang: <strong>baik</strong>, <strong>rusak</strong>, atau <strong>hilang</strong>.</li>
                <li>Terlambat: denda = <strong>tarif sewa per hari × jumlah hari terlambat</strong>.</li>
                <li>Rusak atau hilang: denda sesuai penilaian kasir. Bila ada barang hilang, <strong>KTP ditahan</strong> sampai urusannya selesai.</li>
                <li>Setelah selesai, foto KTP Anda <strong>dihapus otomatis</strong> dan pesanan pindah ke <strong>Riwayat</strong>.</li>
            </ul>
        </div>
        <figure class="md:order-1">
            <div class="{{ $screen }}" role="img" aria-label="Contoh ringkasan pengembalian barang">
                <div class="{{ $bar }}"><span>Pengembalian</span><span class="text-[var(--text-muted)]">#ADZ-RT-7K2M9QXA</span></div>
                <div class="p-4 space-y-2.5 text-[12px]">
                    <div class="{{ $card }} flex justify-between"><span class="text-[var(--text)] font-bold">Tenda Dome × 1</span><span class="rounded-full bg-emerald-100 text-emerald-900 border border-emerald-300 px-2 font-bold">Baik</span></div>
                    <div class="{{ $card }} flex justify-between"><span class="text-[var(--text)] font-bold">Sleeping Bag × 2</span><span class="rounded-full bg-emerald-100 text-emerald-900 border border-emerald-300 px-2 font-bold">Baik</span></div>
                    <div class="{{ $card }} space-y-1 {{ $mark }}">
                        <div class="flex justify-between text-[var(--text)]"><span>Batas kembali</span><span class="font-bold">14 Des</span></div>
                        <div class="flex justify-between text-[var(--text)]"><span>Dikembalikan</span><span class="font-bold">14 Des</span></div>
                        <div class="flex justify-between font-bold text-emerald-700 dark:text-emerald-300"><span>Denda</span><span>Rp 0</span></div>
                    </div>
                    <span class="block text-center rounded-lg bg-[var(--surface-muted)] text-[var(--text)] text-[13px] font-bold py-2 border border-[var(--border)]">Selesai · KTP dihapus</span>
                </div>
            </div>
        </figure>
    </section>

    {{-- ============================ ATURAN ============================ --}}
    <section id="aturan" class="scroll-mt-28 space-y-5">
        <h2 class="text-2xl sm:text-3xl text-[var(--text)]">Aturan penting</h2>
        <div class="grid sm:grid-cols-2 gap-4">
            @foreach ([
                ['Pembayaran di muka', 'Setiap pesanan online wajib disertai bukti bayar (JPG/PNG/PDF, maks 5 MB). Nominal transfer harus sama dengan yang tertera di layar checkout.'],
                ['DP 50% (khusus sewa)', 'Bayar setengah sekarang, setengah lagi di toko saat pengambilan. Barang baru diserahkan setelah lunas. Pembelian barang selalu bayar penuh.'],
                ['Batas verifikasi '.$expireHours.' jam', 'Pesanan yang belum diverifikasi admin dalam '.$expireHours.' jam batal otomatis dan stoknya dilepas. Kirim konfirmasi WhatsApp setelah checkout agar cepat dicek.'],
                ['Satu checkout, satu jenis', 'Sewa dan beli di-checkout terpisah. Barang sewa dalam satu checkout memakai tanggal mulai dan selesai yang sama.'],
                ['KTP saat pengambilan', 'Wajib untuk setiap sewa. Unggah foto KTP dari Dashboard Saya dan tunjukkan KTP asli ke kasir. Foto KTP disimpan terenkripsi dan dihapus otomatis setelah sewa selesai.'],
                ['Keterlambatan', 'Denda = tarif sewa per hari × jumlah hari terlambat, dibayar saat pengembalian.'],
                ['Rusak atau hilang', 'Denda sesuai penilaian kasir. Bila ada barang hilang, KTP ditahan sampai kewajiban diselesaikan.'],
                ['Privasi transaksi', 'Anda hanya bisa membuka pesanan milik akun Anda sendiri. Pesanan orang lain tidak bisa dilihat, walaupun nomor pesanannya diketahui.'],
            ] as [$title, $body])
                <div class="bg-[var(--surface)] rounded-2xl border-2 border-[var(--border)] p-5">
                    <h3 class="text-lg text-[var(--text)]">{{ $title }}</h3>
                    <p class="text-[15px] text-[var(--text)] mt-1.5 leading-relaxed">{{ $body }}</p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- ============================ HITUNGAN ============================ --}}
    <section id="hitungan" class="scroll-mt-28 space-y-5">
        <h2 class="text-2xl sm:text-3xl text-[var(--text)]">Contoh hitungan DP &amp; denda</h2>
        <div class="overflow-x-auto bg-[var(--surface)] rounded-2xl border-2 border-[var(--border)]">
            <table class="w-full text-[15px] text-left">
                <caption class="sr-only">Contoh perhitungan pembayaran dan denda</caption>
                <thead class="bg-[var(--surface-muted)] text-[var(--text)]">
                    <tr><th scope="col" class="p-3">Keadaan</th><th scope="col" class="p-3">Hitungan</th><th scope="col" class="p-3 text-right">Hasil</th></tr>
                </thead>
                <tbody class="divide-y divide-[var(--border)] text-[var(--text)]">
                    <tr><td class="p-3">Total sewa</td><td class="p-3">Tenda Rp 50.000 × 2 hari + Sleeping bag Rp 15.000 × 2 unit × 2 hari</td><td class="p-3 text-right font-bold">Rp 160.000</td></tr>
                    <tr><td class="p-3">Pilih DP 50%, transfer sekarang</td><td class="p-3">Rp 160.000 ÷ 2</td><td class="p-3 text-right font-bold">Rp 80.000</td></tr>
                    <tr><td class="p-3">Dibayar di toko saat ambil</td><td class="p-3">Rp 160.000 − Rp 80.000</td><td class="p-3 text-right font-bold">Rp 80.000</td></tr>
                    <tr><td class="p-3">Pilih bayar penuh</td><td class="p-3">Seluruh total sekarang, di toko Rp 0</td><td class="p-3 text-right font-bold">Rp 160.000</td></tr>
                    <tr><td class="p-3">Telat 1 hari mengembalikan</td><td class="p-3">Tarif harian (Rp 50.000 + 2 × Rp 15.000) × 1 hari</td><td class="p-3 text-right font-bold">Rp 80.000</td></tr>
                </tbody>
            </table>
        </div>
        <p class="text-sm text-[var(--text-muted)]">Angka di atas hanya contoh. Nominal sebenarnya selalu tampil di layar checkout dan Dashboard Saya.</p>
    </section>

    {{-- ============================ FAQ ============================ --}}
    <section id="faq" class="scroll-mt-28 space-y-4">
        <h2 class="text-2xl sm:text-3xl text-[var(--text)]">Tanya jawab</h2>
        @foreach ([
            ['Saya sudah transfer, kenapa statusnya masih “Menunggu Verifikasi”?', 'Admin mengecek bukti bayar secara manual. Pastikan Anda sudah mengirim pesan konfirmasi WhatsApp setelah checkout. Batas pengecekan '.$expireHours.' jam sejak pesanan dibuat.'],
            ['Di mana saya melihat berapa yang harus dibayar di toko?', 'Di Dashboard Saya, setiap kartu pesanan menampilkan “Dibayar di muka” dan “Dibayar di toko saat pengambilan”. Nominal yang sama juga ada di halaman detail pesanan.'],
            ['Kapan saya mengunggah KTP?', 'Saat Anda di toko untuk mengambil barang sewa (status Dibooking). Kartu unggah KTP muncul otomatis di bagian atas Dashboard Saya. Bila foto ditolak kasir, Anda bisa mengunggah ulang.'],
            ['Bukti bayar saya lebih dari 5 MB.', 'Kirim screenshot bukti transfer (biasanya di bawah 1 MB), atau kompres fotonya terlebih dahulu.'],
            ['Bisakah saya melihat pesanan teman/keluarga?', 'Tidak. Setiap akun hanya bisa membuka pesanannya sendiri. Untuk mengecek pesanan tanpa login, gunakan menu Lacak Pesanan dengan nomor pesanan dan 4 digit terakhir nomor HP pemesan.'],
            ['Ingin membatalkan atau mengubah pesanan?', 'Hubungi admin lewat WhatsApp dengan menyebutkan nomor pesanan Anda.'],
        ] as [$q, $a])
            <details class="group bg-[var(--surface)] rounded-2xl border-2 border-[var(--border)] px-5 py-2">
                <summary class="cursor-pointer list-none flex items-center justify-between gap-4 min-h-[44px] py-2 text-[15px] font-bold text-[var(--text)]">
                    {{ $q }}
                    <span class="text-[var(--primary)] text-xl leading-none group-open:rotate-45 transition-transform" aria-hidden="true">+</span>
                </summary>
                <p class="text-[15px] text-[var(--text)] mt-1 mb-3 leading-relaxed">{{ $a }}</p>
            </details>
        @endforeach
    </section>

    {{-- Penutup --}}
    <div class="flex flex-col sm:flex-row gap-3 justify-center pb-4">
        <a href="{{ route('katalog') }}" class="btn-primary py-3 px-6 rounded-xl text-sm font-bold text-center">Mulai lihat katalog</a>
        @auth
            <a href="{{ route('dashboard') }}" class="btn-secondary py-3 px-6 rounded-xl text-sm font-bold text-center">Buka Dashboard Saya</a>
        @else
            <a href="{{ route('register') }}" class="btn-secondary py-3 px-6 rounded-xl text-sm font-bold text-center">Daftar akun</a>
        @endauth
    </div>
</div>
@endsection
