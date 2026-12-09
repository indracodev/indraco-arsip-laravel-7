---
name: browser-e2e-testing
description: Detail khusus DMS Indraco L13 untuk uji alur di browser (Playwright MCP / Claude in Chrome) — server, akun, URL asli, selector form arsip, validasi browser, pintasan, perilaku yang memang begitu. Aturan umumnya ada di skill global browser-e2e-testing.
---

# Uji E2E di browser — DMS Indraco

**Baca dulu skill global `browser-e2e-testing`** (`~/.gemini/antigravity/skills/` atau `~/.claude/skills/`). Isinya: jalankan semua langkah sampai habis, simpan progres per langkah, pemulihan DB di akhir, cara klik, dan format laporan. File ini hanya berisi detail khusus project ini.

## Lingkungan
- Server: `evironment\php-8.4.28-nts-Win32-vs17-x64\php.exe artisan serve --host=127.0.0.1 --port=8142`, dengan `PHPRC` diisi folder PHP itu. **Jangan pernah membuka `192.168.2.180`** (server produksi).
- DB: **jangan pakai `database/database.sqlite`** (sejak 2026-12-07 itu data produksi). Pakai DB terpisah: `DB_DATABASE=%TEMP%/dms-e2e.sqlite` + `APP_CONFIG_CACHE=bootstrap/cache/e2e-config.php`, lalu `migrate --seed`; hapus file itu di akhir. Contoh lengkap: `.agents/context/e2e-skenario-2026-12-09.md` bagian 0.
- File progres: `storage/app/e2e-progress.md` (sudah di-gitignore).
- Akun: `database/seeders/UserSeeder.php`, yaitu `admin@`, `gudang@`, dan `<kode-dept>@indraco.com` (misalnya `hcs@`). Password ada di konstanta seeder.
- Mode desktop: buka sekali `/?dms_client=desktop`, jendela 1366×768. Dalam mode ini tidak boleh ada tab atau popup baru; cetak dan pratinjau harus berupa modal.

## URL asli
`/archives`, `/archives/create`, `/archives/{id}`, `/archives/{id}/edit`, `/borrowings`, `/borrowings/create`, `/master/users`, `/master/departments`, `/master/warehouses`, `/master/warehouses/layout`, `/master/numbering`, `/settings`, `/logs`, `/diagnostics` (Live Monitor), `/reports`. Bila ragu, cek dengan `php artisan route:list`.

## Selector
| Elemen | Selector |
|---|---|
| Simpan draft | `button[type=submit][value=draft]` (label "Simpan Sementara (Draft)") |
| Simpan & ajukan | `button[type=submit][value=submit]` |
| Judul box | `[name="boxes[0][title]"]` |
| Sub-departemen | `[name="boxes[0][sub_department_id]"]` |
| Dokumen baris | `[name="boxes[0][items][0][document_name]"]`, `[...][period_start]`, `[...][period_end]`, `[...][notes]` |
| Logout | `form[action$="/logout"]` |
| Data Alpine form | `Alpine.$data([...document.querySelectorAll('[x-data]')].find(e => Alpine.$data(e).boxes))` |

## Validasi form arsip di browser
- **Setiap baris dokumen wajib berisi** nama dokumen dan keterangan. Form baru langsung punya 3 baris, jadi hapus baris yang tidak dipakai (`d.boxes[0].items.splice(1)` atau tombol Hapus).
- Peringatan validasi muncul sebagai modal "Peringatan Form Wajib" (tombol "Mengerti").
- Scan formulir hanya wajib untuk "Simpan & Ajukan", tidak untuk draft.

## Perilaku yang memang begitu (bukan bug)
- **F9:** di katalog untuk gudang/admin membuka Cetak Label (modal). Untuk pic_dept dan di halaman lain, F9 membuka Pengaturan Tampilan.
- **F2:** di katalog membuka form baru, di detail **draft** membuka edit, di `/borrowings` membuka pengajuan penarikan.
- **Ctrl+F:** memfokuskan kotak cari di `/master/users`, `/master/warehouses`, dan denah.
- **Dialog `beforeunload`** ("Data pengajuan formulir belum disimpan…") muncul kalau ada isian belum terkirim. Bila dialog itu bukan yang sedang diuji, set `window.dmsUnsaved = null` sebelum pindah halaman.
- **Server dimatikan:** setelah sekitar 3 ping gagal, overlay "Sambungan Server Terputus" muncul. Halaman tidak dimuat ulang dan isian tetap ada. Setelah server hidup, overlay hilang sendiri dalam sekitar 10 detik.
- **Draft browser** (`localStorage` `dms_draft_archive_create` / `dms_draft_borrowing_create`) baru terhapus setelah server berhasil menyimpan (redirect dengan toast sukses).
- **Hak akses pic_dept:** halaman master, `/settings`, `/logs`, dan `/diagnostics` harus menghasilkan **403**.
