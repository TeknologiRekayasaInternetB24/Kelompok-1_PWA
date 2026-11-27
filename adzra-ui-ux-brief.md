# Brief Desain UI/UX Website — Adzra Camping Equipment

Dokumen ini adalah instruksi untuk AI (atau desainer) yang akan merancang UI/UX website Adzra Camping Equipment. Ikuti seluruh aturan warna di bawah secara ketat. Jangan menambah warna di luar palet ini.

---

## 1. Konteks Brand

- **Nama brand:** Adzra Camping Equipment
- **Logo:** perisai hijau tua dengan gunung hijau, langit biru, dan banner oranye. Karakter: outdoor, kokoh, alami, terpercaya.
- **Nuansa desain:** bersih, hangat, natural, modern. Hijau sebagai identitas, cream/putih sebagai ruang bernapas.
- **Bahasa antarmuka:** Indonesia.

### Informasi yang perlu diisi pemilik proyek (jangan ditebak AI)

- Jenis website: `[ISI: e-commerce / katalog / penyewaan / company profile]`
- Halaman yang dibutuhkan: `[ISI]`
- Target pengguna: `[ISI]`
- Framework / stack: `[ISI: HTML+CSS, React, Next.js, Tailwind, dll.]`

Jika bagian di atas masih kosong, tanyakan dulu kepada pemilik proyek sebelum mendesain.

---

## 2. Aturan Warna (WAJIB)

1. Hanya gunakan warna dari skala hijau turunan dan netral cream/putih di bawah.
2. Seluruh warna adalah turunan dari satu hue hijau (sekitar 143°) yang berasal dari hijau tua logo `#12261A`.
3. Jangan memakai gradien warna-warni, biru, ungu, atau oranye/merah sebagai warna UI utama.
4. Mode terang dan mode gelap **tidak boleh sekadar dibalik (invert)**. Di mode gelap, warna primer naik ke langkah yang lebih terang agar tetap terlihat.
5. Proporsi pemakaian: sekitar 60% background/surface, 30% hijau tua (teks, header, footer), 10% aksen (primer/sekunder/tersier).

### 2.1 Skala hijau turunan

| Step | Hex | Catatan |
|---|---|---|
| 950 | `#0A140E` | lebih gelap dari logo |
| 900 | `#12261A` | warna dasar logo |
| 800 | `#1B3D29` | |
| 700 | `#255238` | |
| 600 | `#2F6B49` | |
| 500 | `#3E8A5E` | |
| 400 | `#62A67F` | |
| 300 | `#93C4A8` | |
| 200 | `#C2DDCD` | |
| 100 | `#E3EFE7` | |
| Cream | `#F7F4EA` | netral hangat |
| White | `#FFFFFF` | |

### 2.2 Design tokens

```css
:root {
  /* Mode terang (default) */
  --bg: #F7F4EA;
  --surface: #FFFFFF;
  --surface-muted: #E3EFE7;
  --border: #C2DDCD;

  --text: #12261A;
  --text-muted: #2F6B49;

  --primary: #255238;
  --primary-hover: #1B3D29;
  --on-primary: #F7F4EA;

  --secondary: #3E8A5E;
  --tertiary: #C2DDCD;

  --focus-ring: #3E8A5E;
}

/* Mode gelap: otomatis mengikuti sistem */
@media (prefers-color-scheme: dark) {
  :root:not([data-theme="light"]) {
    --bg: #0A140E;
    --surface: #12261A;
    --surface-muted: #1B3D29;
    --border: #255238;

    --text: #F7F4EA;
    --text-muted: #93C4A8;

    --primary: #62A67F;
    --primary-hover: #93C4A8;
    --on-primary: #0A140E;

    --secondary: #93C4A8;
    --tertiary: #255238;

    --focus-ring: #93C4A8;
  }
}

/* Mode gelap: dipilih manual lewat toggle */
:root[data-theme="dark"] {
  --bg: #0A140E;
  --surface: #12261A;
  --surface-muted: #1B3D29;
  --border: #255238;

  --text: #F7F4EA;
  --text-muted: #93C4A8;

  --primary: #62A67F;
  --primary-hover: #93C4A8;
  --on-primary: #0A140E;

  --secondary: #93C4A8;
  --tertiary: #255238;

  --focus-ring: #93C4A8;
}
```

Semua komponen harus memakai variabel di atas (`var(--primary)` dst.), tidak boleh hardcode hex di komponen.

### 2.3 Peran warna

| Peran | Mode terang | Mode gelap | Dipakai untuk |
|---|---|---|---|
| Primer | `#255238` | `#62A67F` | tombol utama, link aktif, elemen terpenting |
| Sekunder | `#3E8A5E` | `#93C4A8` | ikon, badge, garis aksen, tombol sekunder |
| Tersier | `#C2DDCD` | `#255238` | background chip/tag, highlight lembut, divider tebal |
| Background | `#F7F4EA` | `#0A140E` | latar halaman |
| Surface | `#FFFFFF` | `#12261A` | kartu, navbar, modal |
| Teks | `#12261A` | `#F7F4EA` | teks utama |

### 2.4 Aturan kontras (aksesibilitas)

- Teks body harus minimal rasio kontras **4.5:1** (WCAG AA); teks besar dan ikon UI minimal **3:1**.
- `--secondary` di mode terang (`#3E8A5E`) kontrasnya sekitar 3.5-4:1 di atas cream. Pakai untuk ikon, garis, badge. **Jangan untuk paragraf.**
- Teks di atas tombol primer pakai `--on-primary`.
- Di mode gelap, hindari putih murni `#FFFFFF` untuk teks; pakai cream `#F7F4EA` agar tidak silau.
- Cek ulang kontras dengan tool (mis. WebAIM Contrast Checker) sebelum finalisasi, karena hex palet ini adalah estimasi dari logo.

### 2.5 Status (error, sukses, peringatan)

Palet ini sengaja tidak punya warna merah/kuning. Jika UI membutuhkan status error atau peringatan, boleh menambah **warna semantik minimal** khusus status, dengan syarat:

- hanya dipakai untuk pesan status, bukan dekorasi,
- punya versi terang dan gelap,
- ikon + teks pendamping (jangan mengandalkan warna saja),
- ditandai jelas di dokumentasi sebagai pengecualian.

---

## 3. Panduan UI

### Tipografi
- Satu keluarga font sans-serif untuk body (mis. Inter, Plus Jakarta Sans, atau DM Sans).
- Heading boleh memakai font display yang tegas dan kuat agar selaras dengan logo (bold, huruf kapital untuk label kecil).
- Ukuran body minimal 16px, line-height 1.5-1.7.

### Layout dan spacing
- Grid 12 kolom di desktop, 4 kolom di mobile. Mobile-first.
- Skala spacing kelipatan 4 atau 8px.
- Radius sudut konsisten (mis. 8px kartu, 999px untuk chip/pill).
- Ruang kosong lega; jangan memadatkan. Cream/putih adalah "napas" desainnya.

### Komponen minimal
- Navbar (logo, menu, toggle tema), hero, kartu produk/konten, tombol (primer, sekunder, ghost), input form, badge/chip, footer.
- State lengkap untuk interaktif: default, hover, focus (pakai `--focus-ring`), active, disabled.
- Focus ring harus terlihat jelas, jangan dihilangkan.

### Gambar dan ilustrasi
- Foto outdoor/camping dengan tone natural. Hindari overlay warna lain di atas foto.
- Logo dipakai apa adanya. Di mode gelap, pastikan logo punya cukup kontras terhadap `--bg` (beri padding atau latar `--surface` jika perlu).

---

## 4. Toggle Mode Terang/Gelap

- Default mengikuti `prefers-color-scheme` sistem.
- Sediakan tombol toggle di navbar dengan tiga opsi: Sistem, Terang, Gelap.
- Simpan pilihan pengguna (mis. `localStorage`) dan terapkan lewat atribut `data-theme` di `<html>` **sebelum render** agar tidak terjadi flash tema salah.
- Transisi warna halus (150-200ms), hormati `prefers-reduced-motion`.

---

## 5. Yang Harus Dihasilkan

1. Ringkasan arah desain (maksimal 1 paragraf).
2. Struktur halaman dan alur pengguna untuk halaman yang diminta.
3. Wireframe atau kode UI untuk tiap halaman, tampil dalam **mode terang dan gelap**.
4. Daftar komponen beserta state-nya.
5. Catatan kontras: komponen mana yang sudah dicek dan hasilnya.

## 6. Larangan

- Menambah warna di luar palet (kecuali status di bagian 2.5).
- Hardcode hex di komponen.
- Menginvert mode terang menjadi mode gelap secara otomatis.
- Teks kecil berwarna `--secondary` atau `--tertiary` di atas background terang.
- Menebak informasi yang ada di bagian "Informasi yang perlu diisi" tanpa bertanya.
