# Checklist Cutover DMS Arsip PT Indraco (Laravel 7 → Laravel 13)

**Cutover** = hari peralihan resmi: L7 dihentikan, database + file scan **L13 dari laptop** (master lengkap + arsip DM, keputusan 2026-12-07: data L7 **tidak dibawa**) dipasang di L13 server, lalu L13 melayani di alamat yang sama (`http://192.168.2.180:8000`). Pengguna dan exe klien tidak perlu diubah. Folder L7 **tidak diubah sama sekali**, jadi selalu bisa kembali (bagian F).

Centang tiap kotak. Jangan lanjut ke langkah berikutnya bila ada yang gagal: berhenti dan catat pesannya.
Perintah `php` di bawah dijalankan di **cmd** pada folder L13 server, sesudah:
```bat
set PHPRC=evironment\php-8.4.28-nts-Win32-vs17-x64
set PHP=evironment\php-8.4.28-nts-Win32-vs17-x64\php.exe
```

---

## A. Sebelum hari-H (bisa dicicil, L7 tetap jalan)

- [ ] **A1. Bereskan uji beban di server.** Di folder L13: `UJI-BEBAN-2-VERIFIKASI.bat` (RUN ID kosong) → harus `OK`. Lalu `STOP-DMS-INDRACO.bat` (folder L13) → `UJI-BEBAN-3-RESTORE.bat`, ketik `YA`. Simpan tangkapan layarnya.
- [ ] **A2. Folder L13 server bersih dari sisa uji.** Hapus `storage\app\snapshots\` dan `storage\app\snapshots-sebelum-restore\` (berisi salinan database uji). Hapus `uji-server-sumberdaya.csv` bila ada.
- [ ] **A3. Kode terbaru.** Di folder L13 server: `git pull` → commit terakhir sama dengan laptop.
- [ ] **A4. Siapkan folder backup** di luar folder aplikasi, mis. `D:\Backup-DMS-Cutover-YYYYMMDD\`. Pastikan disk cukup (± 2× ukuran folder `storage` L7 + database).
- [ ] **A5. Cek `.env` L13 server** (buka dengan Notepad):
  - `APP_ENV=production`, `APP_DEBUG=false`
  - `APP_URL=http://192.168.2.180:8000`, `SERVER_LAN_IP=192.168.2.180` (IP lain: `runbook-ganti-ip.md`)
  - `SESSION_SECURE_COOKIE=false` (selama masih HTTP `:8000`)
  - `DB_DATABASE` **tidak ada** (database selalu `database\database.sqlite` di folder L13)
- [ ] **A6. Uji coba cek data (gladi).** Di laptop (folder L13, server lokal boleh jalan):
  ```bat
  %PHP% artisan config:clear
  %PHP% artisan dms:cutover-check
  ```
  Bagian **WAJIB BERES** harus `0` semua. Sisa data uji di DB laptop diputuskan sekarang (tabel D3). 2026-12-07: arsip uji #37, #38, #86, #87, #110, #111, #131, user `pic_test_scope_check` dan log masa uji sudah dihapus (sisa 29 arsip DM, 98 log) (backup `storageppackups\sebelum-bersih-uji-20261207-142806.sqlite`).
- [ ] **A7. Tentukan jadwal** di luar jam kerja (± 1–2 jam) dan umumkan ke pengguna: simpan pekerjaan dan logout sebelum jam itu.
- [ ] **A8. Siapkan paket data dari laptop** (sesudah D3 versi laptop beres, sedekat mungkin ke hari-H, jangan input data di laptop sesudahnya): Pengaturan Sistem → Unduh .SQLite (atau `VACUUM INTO`) → `database.sqlite`, plus folder laptop `storagepp\public\`, `storagepp\private\`, `storagepp\legacy-public\`. Salin ke flashdisk/folder A4 di server.

## B. Hari-H: hentikan L7 dan backup

- [ ] **B1.** Pastikan tidak ada pengguna aktif (umumkan ulang 15 menit sebelumnya).
- [ ] **B2.** `STOP-DMS-INDRACO.bat` di **folder L7**. Buka `http://192.168.2.180:8000` dari PC lain → tidak menjawab.
- [ ] **B3.** `STOP-DMS-INDRACO.bat` di **folder L13** juga (bila masih jalan dari uji).
- [ ] **B4. Backup L7** ke folder A4 (salin, jangan pindah; hanya untuk rollback F, tidak dipindah ke L13):
  - `indraco-arsip-laravel-7\database\database.sqlite` + `-wal` / `-shm` bila ada
  - `indraco-arsip-laravel-7\storage\app\` (seluruhnya)
  - `indraco-arsip-laravel-7\public\storage\` (seluruhnya)
  - `indraco-arsip-laravel-7\.env`
- [ ] **B5.** Bandingkan ukuran/jumlah file folder backup dengan aslinya (klik kanan → Properties).
- [ ] **B6. (ASK 10)** Pindahkan file `backup_indraco_*.sqlite` lama dari `storage\app\` **backup** ke subfolder `backup-lama\` di folder backup (jangan dibawa ke L13).

## C. Pindahkan data ke L13

- [ ] **C1.** Ganti database uji L13 server: hapus `indraco-arsip-laravel-13\database\database.sqlite` (+ `-wal`/`-shm`), lalu salin `database.sqlite` dari paket A8 ke situ.
- [ ] **C2.** Salin `storagepp\public\`, `storagepp\private\` dan `storagepp\legacy-public\` dari paket A8 → folder yang sama di `indraco-arsip-laravel-13\storagepp\` server (timpa).
- [ ] **C3.** (Dilewati: file `public\storage` L7 tidak dibawa.)
- [ ] **C4. APP_KEY baru:** `%PHP% artisan key:generate --force` (semua pengguna cukup login ulang; tidak ada data terenkripsi yang terpengaruh). Jangan pakai `APP_KEY` L7.

## D. Cek data, migrasi, bersihkan data uji

- [ ] **D1.** `%PHP% artisan config:clear` lalu `%PHP% artisan dms:cutover-check` → bagian **WAJIB BERES** harus `0` semua (exit tanpa pesan merah). Bila ada email ganda: **berhenti**, putuskan akun mana yang dipakai (jangan dihapus asal), rapikan, ulangi D1.
- [ ] **D2.** `%PHP% artisan migrate --force` → biasanya "Nothing to migrate" (DB laptop sudah termigrasi); jalankan tetap untuk memastikan.
- [ ] **D3.** Jalankan START (bagian E1), login **Admin**, lalu bereskan sesuai keputusan A6 **lewat aplikasi** (bukan edit database):

  | Data (DB laptop, cek 2026-12-07) | Keputusan pemilik | Cara |
  |---|---|---|
  | Dept `TEST_DEPT` | hapus (R9) | **selesai 2026-12-07** di DB laptop (backup `sebelum-hapus-test-dept-20261207-155146.sqlite`) |

- [ ] **D4.** `%PHP% artisan dms:cutover-check` lagi → bagian keputusan sesuai yang diputuskan (sisa hanya yang sengaja dipertahankan).

## E. Nyalakan L13 dan verifikasi

- [ ] **E1.** `START-DMS-INDRACO.bat` di folder L13 → banner SIAP, tidak ada `[ERROR]`. Bila Windows Firewall bertanya untuk `caddy.exe`: **Allow (Private/Domain)**.
- [ ] **E2.** Dari PC lain: `http://192.168.2.180:8000/api/health/ping` → `{"status":"ok",...}`.
- [ ] **E3.** Login **Admin**, **PIC Gudang**, **PIC Departemen** dengan akun asli → menu sesuai peran, angka dashboard masuk akal (bandingkan jumlah arsip dengan baris `archives` di D1).
- [ ] **E4.** Buka 3 arsip lama: pratinjau + unduh scan, form persetujuan penarikan, sertifikat BAP → tampil, bukan 404.
- [ ] **E5.** `http://192.168.2.180:8000/storage/archive_scans/` → **404** (file tidak terbuka tanpa login).
- [ ] **E6.** Exe `DMS-Indraco-Client.exe` dari 1 PC klien → tersambung, login, pindah menu (garis progres muncul).
- [ ] **E7.** Satu transaksi nyata kecil (mis. 1 pengajuan box asli oleh PIC → verifikasi gudang) → nomor box lanjut dari nomor terakhir DB laptop, notifikasi muncul di akun gudang.
- [ ] **E8.** Umumkan ke pengguna: aplikasi sudah bisa dipakai, login ulang (sesi lama tidak berlaku).

## F. Rollback (bila ada masalah kritis di E)

1. `STOP-DMS-INDRACO.bat` di folder **L13**.
2. `START-DMS-INDRACO.bat` di folder **L7** (database dan file L7 tidak pernah diubah).
3. Catat masalahnya (pesan layar, `storage\logs\` L13) dan kirim ke pengembang. Transaksi yang sempat dibuat di L13 tidak ikut ke L7: catat manual.

## G. Sesudah cutover (minggu pertama)

- [ ] Folder L7 dan folder backup **jangan dihapus** minimal 1 bulan.
- [ ] Hari ke-1 dan ke-7: cek `storage\logs\` L13 (baris `ERROR`), backup database dari menu Pengaturan Sistem → Unduh .SQLite.
- [ ] Ganti shortcut/bat L7 di PC server agar tidak terjalankan tanpa sengaja (L7 dan L13 sama-sama memakai port 8000).
