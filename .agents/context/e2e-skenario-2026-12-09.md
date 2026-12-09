# Skenario uji E2E — warna penanda, responsif HP/tablet, Impor Excel dari form (2026-12-09)

Untuk agent yang memakai Playwright MCP (Antigravity). Menguji commit `09ef20c` (warna) dan `a0b1078`
(responsif + impor), ditambah regresi fitur draft yang berdekatan.

**Baca dulu:** skill global `browser-e2e-testing` (aturan umum: semua langkah sampai habis, progres per
langkah, bukti screenshot) dan `.agents/skills/browser-e2e-testing/SKILL.md` (selector, akun, perilaku
yang memang begitu).

## 0. Persiapan (wajib, urut)

1. **Jangan buka `192.168.2.180`** (server produksi). **Jangan pakai `database/database.sqlite`**: itu
   data produksi laptop. Semua uji memakai DB terpisah di `%TEMP%`.
2. Siapkan DB uji + data contoh (Git Bash, dari root project):
   ```sh
   export PHPRC="$(pwd)/evironment/php-8.4.28-nts-Win32-vs17-x64"
   export DB_DATABASE="$(cygpath -m "$TEMP")/dms-e2e.sqlite" APP_CONFIG_CACHE=bootstrap/cache/e2e-config.php
   rm -f "$TEMP"/dms-e2e.sqlite*; touch "$TEMP/dms-e2e.sqlite"
   "$PHPRC/php.exe" artisan migrate --seed --force --no-interaction
   "$PHPRC/php.exe" artisan tinker --execute '$d=App\Models\Department::where("code","FIN")->first(); $u=App\Models\User::where("email","fin@indraco.com")->first(); foreach(["draft","pending_verification","approved_booked","in_warehouse","borrowed","pending_extension","pending_destruction","destroyed"] as $i=>$st){ DB::table("archives")->insert(["department_id"=>$d->id,"created_by_user_id"=>$u->id,"title"=>"Contoh Box ".$st,"status"=>$st,"box_number"=>in_array($st,["draft","pending_verification"])?null:"IND/FIN/2026/000".($i+1),"period_start_date"=>"2026-01-01","period_end_date"=>"2026-06-30","retention_expiry_date"=>"2027-06-30","content_description"=>"-","created_at"=>now(),"updated_at"=>now()]); }'
   "$PHPRC/php.exe" artisan assets:cache
   ```
3. Jalankan server di terminal yang sama (variabel di atas harus tetap ter-set):
   `"$PHPRC/php.exe" artisan serve --host=127.0.0.1 --port=8142 --no-reload` → `http://127.0.0.1:8142`.
4. Akun (password = konstanta di `database/seeders/UserSeeder.php`, jangan ditulis di laporan):
   `admin@indraco.com` (admin), `gudang@indraco.com` (pic_gudang), `fin@indraco.com` (pic_dept FIN, pemilik
   8 arsip contoh), `hcs@indraco.com` (pic_dept lain).
5. Progres per langkah ke `storage/app/e2e-progress.md`. Screenshot sebelum/sesudah tiap aksi.
6. Ukuran viewport pakai `browser_resize`: desktop 1366×768, tablet 820×1180, HP 390×844, HP kecil 360×740.

## A. Warna penanda (desktop 1366×768)

| # | Akun / URL | Langkah | Hasil yang diharapkan |
|---|---|---|---|
| A1 | admin `/archives` | Lihat 8 baris "Contoh Box …" | Setiap baris punya garis tebal di kiri + latar lembut sesuai status: kuning = Antrean Verifikasi; biru = Pengajuan Perpanjangan & Keluar/Ditarik; merah = Pengajuan Pemusnahan & Dimusnahkan; hijau = Di Gudang. Draft dan Approved/Booked netral (tanpa garis). Hover baris → latar sedikit lebih tegas |
| A2 | admin `/archives` | Periksa tombol di kolom Aksi | Edit = garis+teks hijau, Detail = biru, Hapus (baris draft) = merah, Tarik = biru, Verifikasi & Check-In Rak = tombol penuh hijau. `getComputedStyle(btn).color` tidak sama dengan warna teks biasa |
| A3 | admin `/archives` | Header halaman | Refresh netral, Cetak Label (F9) biru, Impor Multi-Box biru, Buat Draft (F2) penuh hijau, Filter penuh biru |
| A4 | admin `/archives` | Buka dropdown **Status Workflow** | Opsi berwarna sesuai status (kuning/biru/merah/hijau, netral untuk draft). Pilih "Antrean Verifikasi" → kotak select ikut berwarna kuning dan tebal. Kembali ke "-- Semua Status --" → netral lagi |
| A5 | admin `/archives` | Klik **Hapus** di baris draft | Modal konfirmasi: tombol "Ya, Hapus" merah. Klik **Batal** (jangan hapus). Data tetap 8 baris |
| A6 | admin `/archives` | Klik **Verifikasi** (baris Antrean Verifikasi) lalu tutup modal/halaman tanpa menyimpan | Tombol konfirmasi/aksi utama berwarna hijau. Tidak ada data berubah |
| A7 | fin `/archives/create` | Lihat header form | Badge "1 Box • 3 Berkas" berupa chip biru berisi warna (bukan tombol bergaris). Tombol "Tambah Box" hijau, "Impor Excel" biru, "Form Pengajuan" biru, "Kembali (Esc)" netral |
| A8 | fin `/archives/create` | Klik "Tambah Box" | Badge berubah menjadi "2 Box • 6 Berkas". Checkbox apa pun yang dicentang berwarna hijau |
| A9 | fin `/borrowings` | Lihat legenda + dropdown Status | Legenda berwarna; opsi dropdown berwarna; "Buat Pengajuan (F2)" penuh hijau |
| A10 | fin `/borrowings/create?archive_ids=<id Di Gudang>` (ambil id dari baris "Contoh Box in_warehouse" di katalog, tombol **Tarik**) | Lihat penghitung | Badge "1 Box Dipilih" biru berisi. Klik **Batal** (jangan ajukan) |
| A11 | admin `/destructions` | Buka ketiga tab | Tombol Perpanjangan kuning/garis, Pemusnahan merah penuh; badge jumlah tab terlihat |
| A12 | admin `/master/users` | Kolom Aksi | Edit hijau, Reset Pass kuning, Login As kuning, Hapus merah. Klik Hapus → modal → **Batal** |
| A13 | admin `/master/departments` | Klik **Kelola** pada satu departemen | Di modal Kelola: badge "N Master Berkas" biru berisi. (Di tabel, "N Sub-Unit" / "N Box/Berkas" memang tombol pembuka daftar) |
| A14 | admin, tema gelap (ikon bulan di topbar / Alt+T) | Ulangi A1, A2, A4, A5 | Semua warna tetap terbaca di latar gelap; **teks** tombol Hapus merah (bukan putih). Kembalikan ke tema terang di akhir |

## B. Responsif HP & tablet

| # | Viewport / URL | Langkah | Hasil yang diharapkan |
|---|---|---|---|
| B1 | 1366 `/archives` (admin) | Lihat topbar | Menu atas horizontal tampil; **tidak ada** ikon ☰ |
| B2 | 1024×768 | Lihat | Masih mode desktop (menu atas, tabel biasa) |
| B3 | 820×1180 `/archives` | Lihat | Ikon ☰ muncul, menu atas hilang; tabel jadi **kartu 2 kolom** (label kolom di kiri tiap sel); warna baris status tetap ada (garis kiri) |
| B4 | 820 | Klik ☰ | Laci menu dari kiri dengan judul grup (MASTER / ARSIP / LAPORAN & SISTEM), latar gelap di belakang. Klik latar → laci tertutup. Buka lagi, tekan Esc → tertutup, fokus kembali ke ☰ |
| B5 | 820 | Buka laci, klik "Penarikan Berkas" | Pindah ke `/borrowings`, laci tertutup, item aktif bergaris oranye di kiri |
| B6 | 390×844 `/archives` | Lihat topbar | Kotak cari, nama user, nama aplikasi disembunyikan; ikon boleh turun ke baris ke-2; tidak ada yang terpotong |
| B7 | 390 | Tabel katalog | Kartu 1 kolom; tombol aksi rata kanan di bawah kartu; checkbox pilih di pojok kanan atas kartu |
| B8 | 390 `/archives/create` (fin) | Isi judul box + 1 baris dokumen | Semua field 1 kolom, bisa diisi dan dipilih; tombol Simpan terlihat di bawah |
| B9 | 360 dan 768 | Buka tiap URL: `/`, `/archives`, `/archives/create`, `/archives/{id}`, `/borrowings`, `/borrowings/create`, `/destructions`, `/master/departments`, `/master/warehouses`, `/master/warehouses/layout` (denah), `/master/numbering`, `/master/users`, `/destructions/extend`, `/destructions/propose`, `/logs`, `/reports`, `/settings`, `/diagnostics` (Live Monitor). Pastikan judul halaman benar (bukan 404) | Untuk tiap halaman: `document.documentElement.scrollWidth <= innerWidth` (tidak ada geser horizontal halaman; tabel/denah boleh scroll di dalam kotaknya sendiri). Catat halaman yang gagal + screenshot |
| B10 | 390 `/archives/{id}` (detail) | Lihat | Detail 1 kolom (panel kanan pindah ke bawah) |
| B11 | 390, Pengaturan Tampilan (ikon slider) → ukuran font terbesar → Simpan | Buka `/archives` | Tetap tanpa geser horizontal, teks tidak terpotong; kembalikan font ke 14px di akhir |
| B12 | 390 `/login` (logout dulu) | Lihat | Kartu login muat di layar tanpa geser horizontal |
| B13 | 390, buka modal (mis. Impor Excel, konfirmasi Hapus → Batal) | Lihat | Modal muat di layar, bisa di-scroll, tombol bisa diklik |

## C. Impor Excel dari halaman pengajuan

Pakai akun `fin@indraco.com`. File uji: unduh **Template CSV** dari modal impor (contoh barisnya sudah valid
memakai master asli). Simpan di folder download Playwright, lalu unggah dengan `browser_file_upload`.

| # | Langkah | Hasil yang diharapkan |
|---|---|---|
| C1 | `/archives` → "Buat Draft (F2)" → di form klik **Impor Excel** | Modal "Impor Multi-Box & Berkas Dokumen" terbuka; **URL tetap `/archives/create`** (tidak pindah ke katalog) |
| C2 | Klik **Tutup** | Modal tertutup, tetap di form, isian yang sudah diketik tidak berubah |
| C3 | Ketik judul box "UJI IMPOR C3", tunggu 2 detik, lalu Impor Excel → Template CSV (unduh) → pilih file itu → **Validasi File** | Pratinjau box/berkas muncul tanpa error; tombol "Lanjutkan ke Form Pengajuan" aktif |
| C4 | Klik **Lanjutkan ke Form Pengajuan** | Tidak ada dialog "Data … belum disimpan"; halaman form termuat ulang dengan banner "Data Pengajuan Berhasil Dimuat dari File Excel!" dan box hasil CSV (judul "UJI IMPOR C3" diganti data CSV) |
| C5 | Dari C4, klik **Kembali (Esc)** lalu jawab "Leave/Tinggalkan" bila dialog muncul, lalu buka lagi "Buat Draft (F2)" | Isian hasil impor dipulihkan dari draft browser (regresi commit `7657e54`) |
| C6 | Klik **Kosongkan Form** → konfirmasi | Form kembali kosong 1 box 3 baris; muat ulang halaman → tetap kosong |
| C7 | Ulangi C3, lalu di modal klik **Simpan sebagai Draft** → konfirmasi | Kembali ke katalog dengan toast sukses; box dari CSV muncul berstatus Draft; tombol konfirmasi "Ya, Simpan Draft" hijau. Draft form yang belum dikirim (kalau ada) **tetap** tersimpan, karena impor tidak menyimpan isi form |
| C8 | Katalog `/archives` → **Impor Multi-Box (Excel)** | Modal yang sama terbuka di katalog (jalur lama tetap jalan) |
| C9 | Buka `/archives/{id draft}/edit` | **Tidak ada** tombol Impor Excel di halaman edit |
| C10 | Login gudang → `/archives` | Tombol Impor Multi-Box & Buat Draft tidak tampil (gudang tidak mengajukan); `/archives/create` → 403 |

## D. Regresi draft & mode desktop

| # | Langkah | Hasil yang diharapkan |
|---|---|---|
| D1 | fin `/archives/create`, isi 1 box lengkap, tutup tab, buka lagi `/archives/create` | Banner "Draft Pengisian Formulir Berhasil Dipulihkan Otomatis!" dan isian kembali |
| D2 | Hentikan server (kill proses), tunggu ~10 detik | Overlay "Sambungan Server Terputus"; isian tetap. Hidupkan server lagi (perintah langkah 0.3, variabel env sama) → overlay hilang sendiri |
| D3 | fin `/borrowings/create?archive_ids=<id Di Gudang>`, isi keperluan, muat ulang | Isian penarikan dipulihkan. Klik Batal |
| D4 | Buka `/?dms_client=desktop` sekali, lalu: Cetak Label (admin), Form Pengajuan (form), Detail → pratinjau berkas | Semua terbuka sebagai **modal**; tidak ada tab/jendela baru (`context.pages().length` tetap 1) |

## E. Penutup (urutan wajib)

1. Laporan: ringkasan LULUS/GAGAL/TIDAK DIUJI, tabel bug (langkah reproduksi, diharapkan, terjadi, bukti,
   tingkat), tabel per langkah. Simpan ke `storage/app/e2e-laporan-2026-12-09.md` dan tempel ringkasannya di chat.
2. Tutup browser, matikan server.
3. Hapus DB uji: `rm -f "$TEMP"/dms-e2e.sqlite* bootstrap/cache/e2e-config.php`. **Tidak ada** langkah
   pemulihan untuk `database/database.sqlite` karena file itu tidak disentuh — pastikan `git status` dan
   ukuran/tanggal file itu tidak berubah.
4. Hapus `storage/app/e2e-progress.md`.
