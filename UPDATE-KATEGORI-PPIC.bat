@echo off
setlocal
title Update Kategori Master Berkas PPIC
cd /d "%~dp0"
set "PORTABLE_PHP="
for /d %%d in ("%~dp0evironment\php-8.4*") do if exist "%%d\php.exe" set "PORTABLE_PHP=%%~fd"
if not defined PORTABLE_PHP (
    echo [GAGAL] PHP portable tidak ditemukan di folder evironment\php-8.4*.
    pause
    exit /b 1
)
set "PHPRC=%PORTABLE_PHP%"
set "PHP=%PORTABLE_PHP%\php.exe"

echo =====================================================================
echo   HAPUS KATEGORI "UMUM" DARI MASTER BERKAS PPIC
echo =====================================================================
echo  Hanya kategori jenis berkas PPIC yang dikosongkan. Nama berkas dan
echo  box arsip tidak diubah. Database dibackup otomatis lebih dulu.
echo.
set "JAWAB="
set /p "JAWAB=Ketik YA untuk lanjut: "
if /i not "%JAWAB%"=="YA" (
    echo Dibatalkan, tidak ada yang diubah.
    pause
    exit /b 0
)
"%PHP%" artisan tinker --execute "$f = basename(app(App\Services\DatabaseBackup::class)->keep('sebelum_kategori_ppic')); echo 'Backup: storage/app/backups/'.$f.PHP_EOL; $d = App\Models\Department::where('code', 'PPIC')->firstOrFail(); $n = App\Models\MasterArchive::where('department_id', $d->id)->where('document_type', 'UMUM')->update(['document_type' => null]); App\Services\ActivityLogger::log('MASTER_ARCHIVE_UPDATE', 'Mengosongkan kategori UMUM pada '.$n.' master berkas PPIC.', 'MASTER_DEPT', ['backup_file' => $f]); echo 'SELESAI: '.$n.' jenis berkas PPIC diperbarui.'.PHP_EOL;"
echo.
echo  Berhasil bila ada tulisan SELESAI di atas.
pause
