# Audit migrasi L7 → L13 (2026-11-30)

Sumber: laporan audit read-only Antigravity (45 temuan), diverifikasi Claude terhadap kode dan `decisions.md`.
Acuan utama: aplikasi desktop `DMS-Indraco-Client.exe` (WebView2, satu jendela, tanpa tab baru).

## Status per temuan

| # | Temuan | Status |
|---|---|---|
| 1, 5 | `window.dmsPrint` + print portal, Ctrl+P | **Dikerjakan**: modal cetak global `public/js/print-modal.js` (kertas di iframe, Cetak / Ctrl+P hanya kertas, `window.dmsPrint()`), halaman cetak memuat `print-frame.js` (tombol Kembali → Tutup modal) |
| 9–12 | Cetak/aksi di tab baru (`target=_blank`, `window.open`) | **Dikerjakan**: semua jadi modal cetak / unduhan; tes penjaga `DesktopClientTest` melarang tab baru |
| 2 | Watchdog server mati + overlay reconnect | **Dikerjakan** (`lan.js`): 3 ping gagal → overlay "Sambungan Server Terputus", halaman tidak dimuat ulang |
| 3, 4 | Halaman terakhir + mode desktop | **Dikerjakan** (`app.js`): `indraco_dms_last_active_path`, cookie `dms_client` |
| 6 | Launcher workstation | Keliru di laporan: `.bat` dan `.sh` sudah ada (identik L7) di root; `.gitattributes` kini memaksa LF untuk `*.sh` agar jalan di Linux |
| 17–19 | Pratinjau file: putar, zoom, geser, layar penuh, PDF per halaman | **Dikerjakan**: `<x-file-viewer>` + `archive-show.js` (pdf.js canvas, putar 90°/180°, zoom, seret, F) |
| 20–23 | Modal cepat di katalog | **Dikerjakan**: `QuickActionController` + `quick-modal.js` (Verifikasi/Tolak, Check-in, Ubah Status admin, Keluarkan penarikan), kembali ke halaman asal (`redirect_to=back`) |
| 13 | Pencarian cepat topbar dengan saran | **Dikerjakan**: `/api/search-archives` + `quick-search.js` (box sesuai hak lihat, rak untuk Gudang/Admin, ↑↓ Enter) |
| 24 | Verifikasi dari denah 2D | Sudah ada (antrean slot "Verifikasi & Setujui"); **ditambah** "Aksi Gudang (Tolak / Detail)" |
| 31–32 | Cetak label massal | **Dikerjakan**: "Cetak Label (F9)" sesuai filter + "Cetak Label (n)" di pita centang |
| 33, 34, 35 | Legenda warna, banner penarikan menunggu, filter tipe dokumen berantai | **Dikerjakan** |
| 28, 29, 41, 42, 44 | Caps Lock, bantuan F1, URL server di login, label Alt+E/Alt+P, F9 pengaturan | **Dikerjakan** (A−/A+ di login tidak dibawa: font per akun) |
| 7 | Pengembalian arsip ke gudang | Disengaja: decisions ASK 2–3 (penarikan permanen; kembali lewat "Simpan Kembali") |
| 8 | Persetujuan departemen penarikan | Disengaja: decisions ASK 4 |
| 15, 25, 26 | Log hanya admin, dump `.sql`, log git pull terpisah | Disengaja (findings #6/#10/#11, catatan route `system.php`) |
| 16, 27, 30, 43 | Pengaturan tampilan PIC, ambang ping, remember, suara | Keliru di laporan: sudah ada di L13 / tidak ada di L7 |
| 40 | Drilldown arsip dari master departemen | Sudah ada (`master/departments/partials/drilldown`) |
| 14, 38, 39, 45 | Nama endpoint realtime, cari format penomoran, knob putar rak, gaya hitung mundur H-30 | Perbedaan teknis/UI kecil, fungsinya ada — ditutup: pemilik (2026-11-30) "fitur wajib, UI mengikuti desain terbaru" |

## Audit ulang (2026-11-30, sesudah fase 1–4) + temuan pemilik

| Temuan | Status |
|---|---|
| Upload berkas tanpa pratinjau (L7 `x-file-uploader`) | **Dikerjakan**: `<x-file-input>` + `public/js/file-input.js`: kartu thumbnail/PDF, nama, ukuran, Pratinjau (modal), Hapus; berlaku di semua form upload |
| Panel kiri halaman cetak berantakan | **Dikerjakan**: tombol menempel di atas, isian dikelompokkan, Tipe Pengajuan grid 2×2, label seragam |
| #14 "Cetak Label Box Form A5" di denah membuka 10×10 | **Dikerjakan**: `?format=a5` membuka langsung format A5 |
| #5 log git pull terpisah | Sudah ada di halaman Pengaturan Sistem ("Log Riwayat Git Pull & Restart Terakhir") |
| #6 ambang ping LAN | Keliru di laporan: ada di Pengaturan Sistem (centang + ambang ms) |
| #1, #2, #3, #7, #8, #11, #13, #15–#22 | Disengaja (decisions/findings/triage) |
| #4 dump `.sql` | **Dikerjakan** (pemilik: fitur wajib, UI boleh baru): tombol "Unduh .SQL" di Pengaturan Sistem, `SqlDump` dari salinan VACUUM INTO, escape SQLite yang benar (L7 `addslashes` merusak restore), index ikut, tes round-trip |
| #9 cari format penomoran | Tidak dibawa: kotak cari L7 tidak pernah menyaring (`filteredFormats` tidak dipakai, daftar dirender server) |
| #10 knob putar rak, #12 gaya hitung mundur H-30 | Tidak diubah: hanya UI, fungsinya (putar rak, tanda jatuh tempo) sudah ada; pemilik: UI mengikuti desain terbaru |
| Data form tetap ada saat koneksi terputus (L7 autosave + peringatan head_assets) | **Diperkuat**: autosave kini ikut menyimpan departemen/sub/box aktif; draft browser baru dihapus **sesudah server menyimpan** (flash `clear_draft` → meta → `app.js`), bukan saat tombol diklik; keluar/muat ulang dengan isian belum terkirim memunculkan peringatan (`window.dmsUnsaved`); tes `FormDraftTest` |

## Audit akhir (2026-12-02, Antigravity: ~99,5%, 0 kritis/tinggi/sedang)

| Temuan | Status |
|---|---|
| F2 "Edit & Ajukan" di detail draft | **Dikerjakan**: `data-shortcut="F2"` hanya saat status draft |
| F2 "Buat Pengajuan" penarikan | **Dikerjakan**: label + `data-shortcut="F2"` (tes `LayoutTest`) |
| Ctrl+F kolom filter halaman | **Dikerjakan** (`app.js`): fokus ke input `main` yang placeholder-nya "(Ctrl+F)" (User, Gudang; Denah sudah punya sendiri) |
