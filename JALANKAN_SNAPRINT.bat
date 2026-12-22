@echo off
title SNAPRINT - Kontrol Budget Bahan (Laravel + SQL)
cd /d "%~dp0"
echo ============================================================
echo   SNAPRINT - Kontrol Budget Pembelian Bahan (Laravel + SQL)
echo ============================================================
rem Pastikan atribut Read-Only OneDrive tidak menghalangi cache/storage Laravel
attrib -R "bootstrap\cache" >nul 2>&1
attrib -R /D "storage\*" >nul 2>&1
echo Membuka aplikasi di http://127.0.0.1:8000 ...
echo Jangan tutup jendela ini selama aplikasi digunakan.
echo.
start "" http://127.0.0.1:8000
php artisan serve --host=127.0.0.1 --port=8000
pause
