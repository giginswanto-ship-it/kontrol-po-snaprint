# SNAPRINT — Kontrol Budget Pembelian Bahan (Laravel + SQL)

Sistem kontrol plafon utang dagang & budget pembelian bahan cetak berbasis **Laravel 11** dan **Database SQL** (default **SQLite** siap pakai, serta 100% kompatibel dengan **MySQL / MariaDB**), mempertahankan tampilan & desain dashboard *Trade Debt Info* secara utuh.

## Cara Menjalankan (Langsung Pakai)
1. **Cara Tercepat:** Klik dua kali file **`JALANKAN_SNAPRINT.bat`** — server Laravel otomatis berjalan dan membuka browser ke `http://127.0.0.1:8000`.
2. **Via Terminal:**
   ```bash
   php artisan serve
   ```
   Lalu buka `http://127.0.0.1:8000` di browser.

## Arsitektur Database SQL (6 Tabel Relasional)
Seluruh migrasi berada di `database/migrations/`:
1. `budget_settings` — Plafon global (`manual` / `auto_sum`), kebijakan validasi over-limit (`block` / `warn`), ambang peringatan (%).
2. `suppliers` — Master supplier, PIC, telepon, limit plafon per supplier, dan TOP (hari).
3. `material_categories` — Master kategori bahan cetak.
4. `purchase_transactions` — Data transaksi PO, status (`BELUM_SJ`, `BELUM_FAKTUR`, `SUDAH_FAKTUR`, `LUNAS`), nomor/tanggal Surat Jalan & Faktur, jatuh tempo, nominal, dan alasan otorisasi.
5. `transaction_payments` — Histori pembayaran parsial maupun pelunasan penuh per transaksi.
6. `transaction_timelines` — Jejak audit lengkap setiap perubahan status transaksi.

## Beralih ke MySQL / MariaDB (XAMPP / Laragon / Server)
Secara default aplikasi menggunakan **SQLite** (`database/database.sqlite`) agar langsung berjalan tanpa setup server database. Jika ingin menggunakan **MySQL**:
1. Buat database baru di MySQL, misalnya `snaprint_budget`.
2. Ubah konfigurasi di file `.env`:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=snaprint_budget
   DB_USERNAME=root
   DB_PASSWORD=
   ```
3. Jalankan migrasi & data awal:
   ```bash
   php artisan migrate --seed
   ```

## Fitur Utama
- **Validasi Over-Limit Server-Side (SQL) & Real-Time UI**: Setiap pembuatan/edit PO dan penyesuaian nominal Surat Jalan/Faktur divalidasi langsung terhadap saldo `Available` Global & Supplier di database SQL.
- **Dashboard Interaktif**: 3 Kartu KPI (`Limit`, `Used`, `Available`), tabel breakdown, 3 kartu *drill-down*, grafik Donut interaktif (`Jumlah Dokumen` vs `Nominal Rp`), dan filter Global / per Supplier / Kategori Bahan.
- **Alur 1-Klik**: `Belum Ada Surat Jalan` → **Terima SJ** → `Belum Ada Faktur` → **Input Faktur** → `Sudah Ada Faktur` → **Bayar / Lunas** (parsial/penuh, otomatis memulihkan saldo `Available`).
- **Export Excel (`.CSV`), Backup/Restore (`.JSON`) & Cetak Laporan**.
