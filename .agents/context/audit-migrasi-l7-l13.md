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
| 14, 38, 39, 45 | Nama endpoint realtime, cari format penomoran, knob putar rak, gaya hitung mundur H-30 | Perbedaan teknis kecil, tidak mengubah alur — **perlu konfirmasi pemilik** bila ingin persis L7 |
