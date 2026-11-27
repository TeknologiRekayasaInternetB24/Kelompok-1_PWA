# Skill yang Saya Punya (Claude Code)

> Daftar skill yang terpasang di Claude Code saya per 27 November 2026, dikelompokkan menurut fungsi.
>
> **Cara memakai:**
> - Ketik `/nama-skill` di prompt, misalnya `/laravel-best-practices` atau `/productivity:start`. Argumen boleh ditulis setelahnya.
> - Atau cukup minta dengan bahasa biasa ("audit keamanan project ini"). Claude akan memanggil skill yang cocok sendiri.
> - Skill yang namanya memakai `plugin:nama` dipanggil lengkap dengan prefiksnya, misalnya `/design:ux-copy`.
>
> Daftar ini bisa berubah bila plugin ditambah atau dihapus. Daftar terbaru selalu terlihat di Claude Code.

---

## Daftar Isi
1. [Laravel & Backend](#1-laravel--backend)
2. [Review, Audit & Keamanan](#2-review-audit--keamanan)
3. [Frontend, UI/UX & Desain](#3-frontend-uiux--desain)
4. [Git, Pull Request & Otomasi](#4-git-pull-request--otomasi)
5. [Dokumen & File Office](#5-dokumen--file-office)
6. [Data, SQL & Visualisasi](#6-data-sql--visualisasi)
7. [Artifact (halaman web yang bisa dibagikan)](#7-artifact-halaman-web-yang-bisa-dibagikan)
8. [Browser & Menjalankan Aplikasi](#8-browser--menjalankan-aplikasi)
9. [Produktivitas & Memori](#9-produktivitas--memori)
10. [Canva](#10-canva)
11. [Supabase / Postgres](#11-supabase--postgres)
12. [Konfigurasi Claude Code & Membuat Skill](#12-konfigurasi-claude-code--membuat-skill)
13. [Rekomendasi untuk Project Adzra Camping](#13-rekomendasi-untuk-project-adzra-camping)

---

## 1. Laravel & Backend

| Skill | Fungsi | Kapan dipakai | Contoh prompt |
|---|---|---|---|
| `/laravel-best-practices` | Pola terbaik Laravel: controller, model, migration, FormRequest, policy, job, scheduler, service, query Eloquent, N+1, cache, otorisasi | Setiap kali menulis, mereview, atau refactor kode PHP Laravel | "Refactor `OrderResource` sesuai best practice Laravel" |
| `/laravel-api` | Membangun REST API Laravel: endpoint versi, invokable controller, FormRequest DTO, Action class, JWT, PSR-12 | Saat membuat API (mis. untuk aplikasi mobile) | "Buatkan API v1 untuk katalog dan cek pesanan" |
| `/claude-api` | Referensi Claude API / Anthropic SDK: model, harga, tool use, caching, streaming | Saat membangun fitur AI dengan Claude | "Tambahkan chatbot rekomendasi alat camping pakai Claude API" |

## 2. Review, Audit & Keamanan

| Skill | Fungsi | Kapan dipakai | Contoh prompt |
|---|---|---|---|
| `/laravel-security-audit` | Audit keamanan khusus Laravel (OWASP, konfigurasi, praktik tidak aman) | Sebelum rilis atau setelah perubahan besar | "Audit keamanan Laravel untuk alur checkout" |
| `/security-audit` | Panduan & review kerentanan umum (API, layanan, CLI). Dijalankan penuh hanya bila diminta audit menyeluruh atau pen-test. | Pertanyaan keamanan, review terfokus, laporan audit | "Audit keamanan menyeluruh project ini dan buat laporannya" |
| `/security-review` | Review keamanan **perubahan yang belum di-merge** di branch saat ini | Sebelum commit/PR | `/security-review` |
| `/code-review` | Review diff/PR untuk bug. Level: `low`–`xhigh`; `max`/`ultra` hanya bila diminta. Flag: `--fix`, `--comment`. | Setelah selesai mengubah kode | `/code-review high --fix` |
| `/code-review-and-quality` | Review multi-aspek (benar, mudah dibaca, arsitektur, keamanan, performa) | Sebelum merge perubahan siapa pun | "Review kualitas perubahan di `app/Services`" |
| `/simplify` | Merapikan kode yang berubah (reuse, penyederhanaan, efisiensi), lalu langsung menerapkan perbaikannya. Tidak mencari bug. | Setelah fitur jalan, sebelum commit | `/simplify` |
| `/ponytail` | Mode "senior dev malas": perubahan sekecil mungkin yang menyelesaikan masalah. Level: `lite`, `full`, `ultra`. | Saat ingin solusi simpel tanpa over-engineering | `/ponytail perbaiki bug stok paket` |
| `/ponytail-audit` | Audit seluruh repo: bug, lubang keamanan, beban tinggi, kode tanpa test, bagian lambat, apa yang bisa dihapus. Hanya laporan, tidak mengubah kode. | Menilai kondisi project secara keseluruhan | `/ponytail-audit` |

## 3. Frontend, UI/UX & Desain

| Skill | Fungsi | Kapan dipakai | Contoh prompt |
|---|---|---|---|
| `/modern-web-guidance` | Best practice HTML/CSS/JS modern: dialog, form, dark mode, CWV (LCP/INP/CLS), gambar, keamanan, aksesibilitas | **Wajib duluan** untuk tugas HTML/CSS/JS sisi klien | "Optimalkan LCP hero beranda" |
| `/frontend-design` (atau `/frontend-design:frontend-design`) | Arah visual yang khas dan disengaja (tipografi, estetika) | Membuat atau mendesain ulang UI | "Desain ulang halaman katalog agar lebih modern" |
| `/ui-ux-pro-max` | Basis data UI/UX: gaya, palet, pasangan font, panduan UX, ikon, preset GSAP, chart, stack | Merancang/memperbaiki antarmuka, design system | "Pilihkan palet & font untuk brand outdoor" |
| `/design:accessibility-review` | Audit aksesibilitas WCAG 2.1 AA | Cek kontras, keyboard, screen reader | "Audit aksesibilitas halaman checkout" |
| `/design:design-critique` | Kritik desain: kegunaan, hierarki, konsistensi | Minta masukan atas mockup/screenshot | "Kritik tampilan detail pesanan ini" |
| `/design:design-handoff` | Spesifikasi handoff untuk developer (layout, token, state, breakpoint) | Desain siap dikerjakan developer | "Buat spec handoff untuk komponen kartu produk" |
| `/design:design-system` | Audit/dokumentasi/perluasan design system | Cek inkonsistensi komponen | "Audit konsistensi tombol di semua view" |
| `/design:ux-copy` | Menulis/mereview microcopy, pesan error, empty state, CTA | Teks tombol, notifikasi, pesan error | "Perbaiki teks pesan error stok habis" |
| `/design:user-research` | Rencana riset pengguna, panduan wawancara, survei, usability test | Sebelum redesign | "Buat survei kepuasan penyewa" |
| `/design:research-synthesis` | Merangkum hasil riset menjadi tema & rekomendasi | Setelah survei/ulasan terkumpul | "Rangkum ulasan Google Maps jadi insight" |

## 4. Git, Pull Request & Otomasi

| Skill | Fungsi | Catatan |
|---|---|---|
| `/ship` | Commit, push, buat PR, review, perbaiki masalah, lalu memantau CI/komentar sampai PR merge/tutup (maks 7 hari) | **Hanya bisa dimulai dengan mengetik `/ship` sendiri.** Claude tidak akan me-merge PR. |
| `/steward` | Memantau PR yang sudah ada (CI gagal, konflik, komentar review) | Hanya dimulai dengan mengetik `/steward` sendiri; tanpa review awal |
| `/loop` | Menjalankan prompt berulang dengan interval, mis. `/loop 5m /code-review`. Tanpa interval, Claude mengatur jedanya sendiri. | Untuk polling/cek berkala |
| `/schedule` | Membuat tugas agen cloud terjadwal (cron) atau sekali jalan pada waktu tertentu | "Setiap Senin jam 8, cek dependensi yang usang" |
| `/workflow-authoring` | Referensi menulis skrip Workflow multi-agen | Hanya bila memang ingin orkestrasi banyak agen |
| `/claude-approvals` | Kebijakan Claude Approvals (`.claude/approvals.yml`) untuk review PR otomatis | Bukan untuk CODEOWNERS/branch protection |

## 5. Dokumen & File Office

| Skill | Fungsi | Contoh prompt |
|---|---|---|
| `/docx` / `/anthropic-skills:docx` | Membuat/mengedit dokumen Word (.docx/.dotx): laporan, surat, template, tracked changes | "Buat surat perjanjian sewa alat dalam .docx" |
| `/anthropic-skills:pdf` | Mengolah file PDF | "Gabungkan nota-nota bulan ini jadi satu PDF" |
| `/anthropic-skills:xlsx` | Mengolah spreadsheet Excel | "Buat laporan pemasukan bulanan dalam .xlsx" |
| `/anthropic-skills:pptx` | Membuat/mengedit presentasi PowerPoint | "Buat slide presentasi project untuk dosen" |
| `/anthropic-skills:docs` | Dokumen hidup di Claude Docs | "Buat dokumen rencana rilis" |
| `/anthropic-skills:google-workspace` | Bekerja dengan Google Docs/Sheets/Drive yang terhubung | "Simpan laporan ke Google Sheets saya" |

## 6. Data, SQL & Visualisasi

| Skill | Fungsi | Contoh prompt |
|---|---|---|
| `/data:analyze` | Menjawab pertanyaan data, dari cek cepat sampai analisis lengkap | "Barang apa yang paling sering disewa bulan ini?" |
| `/data:explore-data` | Profil dataset: bentuk, null, duplikat, distribusi | "Eksplorasi tabel `orders`" |
| `/data:write-query` / `/data:sql-queries` | Menulis SQL yang benar & efisien (SQLite, MySQL, Postgres, dll.) | "Query pendapatan per kategori per minggu" |
| `/data:statistical-analysis` | Statistik: tren, outlier, uji signifikansi | "Apakah promo menaikkan jumlah order?" |
| `/data:validate-data` | QA analisis sebelum dibagikan | "Cek ulang perhitungan laporan ini" |
| `/data:create-viz` / `/data:data-visualization` | Grafik dengan Python (matplotlib/seaborn/plotly) | "Buat grafik tren sewa 6 bulan" |
| `/data:build-dashboard` | Dashboard HTML interaktif (KPI, chart, filter) | "Buat dashboard penjualan untuk owner" |
| `/data:data-context-extractor` | Membuat skill konteks data khusus perusahaan (istilah, metrik, tabel) | "Buat skill konteks data untuk database Adzra" |
| `/dataviz` | Panduan desain chart apa pun (warna, tile KPI, legenda, aksesibilitas) | Otomatis dipakai sebelum membuat chart |

## 7. Artifact (halaman web yang bisa dibagikan)

| Skill | Fungsi |
|---|---|
| `/artifact-design` | Panduan desain wajib sebelum membuat halaman Artifact |
| `/artifact-diagramming` | Membuat diagram (SVG) yang jelas di Artifact, mis. diagram alur pesanan |
| `/artifact-capabilities` | Kemampuan runtime Artifact: data bersama, penyimpanan, file, siapa yang melihat, dll. |

Contoh: "Buat halaman diagram alur pesanan sewa & beli untuk dibagikan ke tim."

## 8. Browser & Menjalankan Aplikasi

| Skill | Fungsi | Contoh prompt |
|---|---|---|
| `/run` | Menjalankan aplikasi untuk melihat perubahan bekerja (server, CLI, browser, screenshot) | "Jalankan aplikasinya dan cek halaman checkout" |
| `/claude-in-chrome` | Mengendalikan Chrome: klik, isi form, screenshot, baca console | "Tes alur checkout di Chrome dan screenshot hasilnya" |
| `/anthropic-skills:built-in-browser` | Browser bawaan di aplikasi desktop Claude | "Buka localhost:8000 di browser bawaan" |
| `/anthropic-skills:chrome-browser`, `/anthropic-skills:computer-use` | Otomasi browser/komputer | Untuk tugas yang butuh interaksi layar |
| `/anthropic-skills:deep-research` | Riset mendalam dari banyak sumber, hasilnya laporan naratif | "Riset harga sewa alat camping di Malang" |

## 9. Produktivitas & Memori

| Skill | Fungsi | Contoh prompt |
|---|---|---|
| `/productivity:start` | Inisialisasi sistem produktivitas + dashboard, memahami singkatan/istilah pribadi | `/productivity:start` |
| `/productivity:task-management` | Kelola tugas di file `TASKS.md` | "Tambahkan tugas: perbaiki toast XSS" |
| `/productivity:update` | Sinkronkan tugas & memori dari aktivitas terbaru | `/productivity:update` |
| `/productivity:memory-management` | Memori dua tingkat (`CLAUDE.md` + folder memory) agar Claude paham istilah kerja | "Ingat: 'ADZ' = Adzra Camping" |
| `/anthropic-skills:import-memory` | Mengimpor memori/konteks | — |
| `/anthropic-skills:morning` | Ringkasan pagi (rutinitas harian) | `/anthropic-skills:morning` |
| `/init` | Membuat `CLAUDE.md` berisi dokumentasi codebase | `/init` (disarankan untuk project ini) |

## 10. Canva

| Skill | Fungsi |
|---|---|
| `/canva:edit-design` | Mengedit desain Canva (teks, gambar, format, posisi) |
| `/canva:get-design-feedback` | Masukan desain (hierarki, copy, layout); hanya membaca |
| `/canva:implement-feedback` | Menerapkan komentar reviewer pada desain Canva |
| `/canva:brand-check` | Cek desain terhadap brand kit (warna, font, logo, tone) |
| `/canva:bulk-create` | Membuat banyak desain dari data tabel (1 baris = 1 desain) |
| `/canva:resize-for-social-media` | Varian ukuran untuk Instagram, TikTok, dll. |
| `/canva:cli` | Canva REST API lewat CLI |

Contoh: "Buat banner promo `OUTDOOR10` untuk Instagram story dan feed."

## 11. Supabase / Postgres

| Skill | Fungsi |
|---|---|
| `/supabase:supabase` | Semua hal Supabase (Auth, Storage, Edge Functions, RLS, CLI) |
| `/supabase:supabase-postgres-best-practices` | Best practice Postgres: skema, migrasi, index, RLS, query lambat. Relevan bila project pindah dari SQLite ke Postgres. |

## 12. Konfigurasi Claude Code & Membuat Skill

| Skill | Fungsi | Contoh |
|---|---|---|
| `/update-config` | Mengatur `settings.json`: permission, env var, hooks ("setiap selesai edit, jalankan pint") | "Setiap selesai edit file PHP, jalankan `vendor/bin/pint`" |
| `/fewer-permission-prompts` | Menambah allowlist perintah read-only agar prompt izin berkurang | `/fewer-permission-prompts` |
| `/keybindings-help` | Mengubah shortcut keyboard | "Ganti tombol submit jadi ctrl+enter" |
| `/plugin-authoring` | Membuat mod Claude Code (tema, panel, status line, slash command, hook) | "Buat status line yang menampilkan hasil test terakhir" |
| `/skill-creator:skill-creator` / `/anthropic-skills:skill-creator` | Membuat, mengubah, dan mengukur skill baru | "Buat skill untuk deploy project Laravel ini" |
| `/cowork-plugin-management:create-cowork-plugin` | Membuat plugin baru dari nol (mode Cowork) | — |
| `/cowork-plugin-management:cowork-plugin-customizer` | Menyesuaikan plugin untuk tools organisasi | — |

---

## 13. Rekomendasi untuk Project Adzra Camping

| Pekerjaan berikutnya (lihat `dokumentasi.md` §15) | Skill yang cocok |
|---|---|
| Toast tanpa `innerHTML`, CSP, optimasi LCP/font/bundle (F1–F9) | `/modern-web-guidance`, lalu `/frontend-design` |
| Perapian tampilan & aksesibilitas | `/ui-ux-pro-max`, `/design:accessibility-review`, `/design:ux-copy` |
| Kode backend baru (audit log, laporan, notifikasi WA) | `/laravel-best-practices` |
| Cek keamanan sebelum rilis | `/laravel-security-audit`, `/security-review` |
| Review setelah selesai mengubah kode | `/code-review high`, `/simplify` |
| Laporan bulanan / export (FR-22/23/26) | `/anthropic-skills:xlsx`, `/anthropic-skills:pdf`, `/data:write-query` |
| Dashboard untuk owner | `/data:build-dashboard` |
| Cek tampilan nyata di browser | `/run`, `/claude-in-chrome` |
| Menyiapkan konteks project untuk sesi berikutnya | `/init` (membuat `CLAUDE.md`) |
| Commit + PR + pantau CI | ketik `/ship` sendiri |

Alur kerja harian yang disarankan:
```
/laravel-best-practices  →  kerjakan fitur  →  php artisan test  →  /simplify  →  /code-review high  →  /security-review  →  /ship
```
