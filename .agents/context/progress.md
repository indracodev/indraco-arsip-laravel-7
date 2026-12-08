# Progres

## Fase
- [x] Rencana (`../PLAN-REBUILD-LARAVEL-13.md`) dan aturan `.agents/`
- [x] Fase 0: inventaris PIC Departemen + triage seluruh project — **ACC pemilik** (ASK diputuskan, lihat decisions)
- [x] Fase 1: fondasi Laravel 13 + runtime portable + uji beban — selesai & diverifikasi koordinator (commit a4f3abf) — **ACC pemilik 2026-11-24**
- [x] Fase 2: skema baseline (identik L7), 17 model, seeder instalasi baru, AUTH (UI sementara), Laravel Boost — diverifikasi koordinator + uji browser — **ACC pemilik 2026-11-24**
- [x] Fase 3: design system CSS murni, shell/menu per role, login & ganti password, PWA dasar, mockup Katalog (data nyata) + Form Pengajuan (statis), R4, R8 — diverifikasi koordinator + uji browser (tangkapan layar di `context/mockup-fase-3/`), revisi warna slate + ambient terlihat + **menu atas saja** + R14–R16, R19, R20 selesai (uji browser koordinator, tangkapan 07–12), **ACC pemilik 2026-11-24**
- [x] Fase 4/5 modul: ARSIP (pengajuan, detail, file aman, cetak), PENARIKAN, RETENSI, GUDANG, MASTER & USER, DENAH 2D, SISTEM & notifikasi, IMPOR, OPS — dibangun paralel, diverifikasi koordinator (276 tes, uji browser admin, notifikasi lintas akun, matriks akses), di-commit 2026-11-24
- [x] Perapian (P): R32, R33, R41–R44, tombol gudang di katalog, impor admin langsung ke gudang, simpan kembali (re-store) penarikan + guard B12, pencarian cepat bar atas — selesai (278 tes lulus, uji browser admin & PIC via Playwright MCP)
- [x] Fase 6: verifikasi menyeluruh (security, performance, parity) — selesai (278 tes PHPUnit lulus, PHPStan 0 error, k6 rute nyata 680/680 checks 0% error, uji browser 3 role & 360/768/1366px 0 overflow & 0 console error)
- [x] Fase 7: rencana cutover (`context/cutover-plan.md`) siap (menunggu jadwal eksekusi pemilik)

## Catatan
- 2026-11-24: subagent Fase 1 tidak sengaja menghapus `.agents/` dan `template-import-master/` (loop `rm` dari output `ls`). File ter-commit dipulihkan dari git, aturan baru ditulis ulang. Aturan pencegahan ditambahkan di `rules/10-safety.md`.
- 2026-11-25: menu atas tanpa dropdown (permintaan pemilik). Layar lebar (`.bp-lg`, >= 1024 rem): semua item langsung tampil, eks-grup dipisah garis tipis, badge per item tetap; menu admin (12 item, ~1850 px) tidak muat 1 baris di 1366 px sehingga membungkus per grup jadi 2 baris (1 baris mulai ~1900 px). Sempit / font besar (`.bp-lt-lg`): hamburger membuka drawer berjudul grup (aria-expanded/controls, Esc menutup + fokus kembali ke tombol, fokus ke link pertama saat buka, Tab keluar menutup, link tersembunyi tidak ter-Tab). Kode dropdown (`data-nav-group`, `.nav__group-toggle`, `data-badge-sum`) dihapus.

## Catatan tambahan
- Folder `desktop/` (klien Tauri) dan `.github/workflows/build-clients.yml` belum ada di worktree L13 (ikut terhapus saat skeleton dipasang). Bawa di modul OPS dari branch `danu-revisi-4`; pastikan klien lama tetap bisa tersambung ke server L13.
- Cek versi WebView2 dan versi browser (Chrome/Edge/Firefox) yang dipakai di PC klien sebelum Fase 3.

## Langkah berikutnya
- 2026-12-07: uji E2E menyeluruh fitur L7 di L13 selesai (53 langkah, temuan E1–E4 di findings.md, 333 tes lulus). Server: L13 sudah dipakai tapi DB-nya masih DB uji (LOADTEST); tunggu hasil cek read-only pemilik sebelum ganti DB server dengan paket laptop (JANGAN restore). Isi nama petugas gudang di Master → User DB laptop sebelum dipaketkan.
0. Uji beban di server sudah dijalankan 2026-11-26; L13 sekarang dipakai di server, jadi **jangan RESTORE** snapshot uji beban (menghapus data yang diinput sesudahnya). Sisa: ganti DB server dengan paket laptop (cutover-plan A8/C1–C2) setelah cek read-only.
1. Eksekusi cutover sesuai [cutover-plan.md](cutover-plan.md) saat pemilik siap memindahkan server dari L7 ke L13.
