# Laporan & Dokumentasi Pengujian End-to-End (E2E) Selenium — Tendaku

Dokumen ini menjelaskan cara kerja, arsitektur, hasil eksekusi berdasarkan artefak [`tests/selenium/artifacts/report.html`](artifacts/report.html), serta kesimpulan pengujian E2E berbasis browser untuk aplikasi **Tendaku**.

---

## 1. Cara Kerja & Arsitektur Pengujian

Suite pengujian berada di direktori `tests/selenium/` dan dibangun menggunakan **Python**, **pytest**, dan **Selenium WebDriver (Chrome)** dengan pola **Page Object Model (POM)**.

1. **Orkestrator Runner ([`runner.py`](runner.py))**
   - Menyalakan server lokal Laravel (`php artisan serve --port=8000`) secara otomatis di background.
   - Melakukan polling ke `http://localhost:8000` hingga server merespons HTTP `200` (maksimum 30 detik).
   - Mengeksekusi `.venv/Scripts/pytest.exe` (mendukung argumen tambahan seperti `-v`, `--headed`, atau `--html=artifacts/report.html`).
   - Menghentikan proses server Laravel secara otomatis di blok `finally` setelah pengujian selesai.

2. **Konfigurasi WebDriver, Cleanup, & Bukti Kegagalan ([`conftest.py`](conftest.py))**
   - Menjalankan Google Chrome berukuran `1440x1000` dalam mode `--headless=new` secara default (dapat ditampilkan langsung lewat flag `--headed` atau env `SELENIUM_HEADED=1`), dengan `WebDriverWait` default `20` detik (`SELENIUM_TIMEOUT`).
   - Target aplikasi dapat diarahkan ke URL lain (mis. staging/live) melalui `--base-url` atau env `TENDAKU_BASE_URL`.
   - Fixture `rental_cleanup` mencatat `booking_code` yang terbentuk selama tes lalu menghapus record `Payment`, `RentalDetail`, dan `Rental` melalui `php artisan tinker --execute` agar database tetap bersih dan pengujian bersifat *idempotent*.
   - Hook `pytest_runtest_makereport` otomatis mengambil screenshot PNG ke `tests/selenium/artifacts/` apabila terjadi kegagalan pada fase `call`.

3. **Page Object Model (`tests/selenium/pages/`)**
   - [`base_page.py`](pages/base_page.py) — Pembungkus operasi dasar browser (`visit`, `click`, `type`, `body_text`, `wait_for_path`, `wait_for_path_containing`, `wait_for_text`, `wait_until_login_finished`).
   - [`login_page.py`](pages/login_page.py) — Akses `/login` dan `/login/supadmin`, pengisian kredensial, serta pembacaan error login.
   - [`catalog_page.py`](pages/catalog_page.py) — Membuka `/katalog`, memilih item pertama yang tersedia, dan menunggu badge keranjang bertambah.
   - [`cart_page.py`](pages/cart_page.py) — Mengosongkan keranjang jika ada sisa item, mengisi tanggal `pickup_date` & `return_date`, lalu lanjut ke checkout.
   - [`checkout_page.py`](pages/checkout_page.py) — Melengkapi identitas jika field tampil, menekan tombol `Buat booking`, menunggu halaman `/katalog/booking/status/{code}`, dan mengekstrak kode booking.
   - [`admin_page.py`](pages/admin_page.py) — Navigasi dan verifikasi halaman `/dashboard`, `/admin/pendapatan`, dan `/admin/settlements`.

### Cara Menjalankan Ulang

```powershell
# Dari direktori root project (Windows, memakai virtualenv di tests/selenium/.venv)
python tests/selenium/runner.py -v

# Dengan tampilan browser + menghasilkan laporan HTML
python tests/selenium/runner.py -v --headed --html=artifacts/report.html --self-contained-html

# Menjalankan langsung ke URL tertentu tanpa runner.py
cd tests/selenium
.\.venv\Scripts\pytest.exe -v --base-url=http://localhost:8000
```

---

## 2. Ringkasan Eksekusi & Lingkungan Pengujian

Berdasarkan laporan [`tests/selenium/artifacts/report.html`](artifacts/report.html):

| Parameter | Keterangan |
|---|---|
| **Tanggal & Waktu Laporan** | 17 November 2026, pukul 13:08:31 |
| **Generator Laporan** | `pytest-html` v4.2.0 |
| **Lingkungan Sistem** | Python `3.10.6` · `Windows-10-10.0.26200-SP0` |
| **Paket & Plugin** | `pytest` 9.2.0 · `pluggy` 1.7.0 · `html` 4.2.0 · `metadata` 3.1.1 |
| **Total Kasus Uji** | **10 skenario uji** |
| **Total Durasi Eksekusi** | **00:02:42** (162 detik) |
| **Hasil** | **10 Passed (100%)** · 0 Failed · 0 Skipped · 0 Errors · 0 Reruns |

---

## 3. Rincian Hasil Pengujian per Modul

### A. Modul Autentikasi & Pengalihan Peran ([`test_login.py`](test_login.py))
Menguji login multi-role (`customer`, `vendor_owner`, `kasir`), gerbang khusus Super Admin (`/login/supadmin`), serta validasi error saat password salah.

| No | ID Pengujian | Durasi | Status |
|:--:|---|:---:|:---:|
| 1 | `test_login.py::test_login_redirects_each_role_to_its_home[customer]` | 00:00:10 | **Passed** |
| 2 | `test_login.py::test_login_redirects_each_role_to_its_home[vendor-owner]` | 00:00:12 | **Passed** |
| 3 | `test_login.py::test_login_redirects_each_role_to_its_home[kasir]` | 00:00:10 | **Passed** |
| 4 | `test_login.py::test_super_admin_logs_in_through_admin_gateway` | 00:00:12 | **Passed** |
| 5 | `test_login.py::test_invalid_password_shows_validation_error` | 00:00:08 | **Passed** |

**Subtotal:** 5/5 Passed (total durasi `00:00:52`).

---

### B. Modul Alur Pemesanan Pelanggan ([`test_customer_flow.py`](test_customer_flow.py))
Menguji alur E2E customer: login → bersihkan keranjang → pilih produk tersedia pertama di `/katalog` → atur tanggal sewa `H+30` s.d. `H+32` (2 hari) di `/keranjang` → checkout ke `/katalog/booking` → buat booking → verifikasi status `"Menunggu Pembayaran"` dan `"Durasi Sewa"` `"2 hari"` → cleanup booking.

| No | ID Pengujian | Durasi | Status |
|:--:|---|:---:|:---:|
| 6 | `test_customer_flow.py::test_customer_can_create_booking_from_catalog` | 00:00:49 | **Passed** |

**Subtotal:** 1/1 Passed (durasi `00:00:49`).

---

### C. Modul Panel Super Admin & Kontrol Akses ([`test_admin_panel.py`](test_admin_panel.py))
Menguji halaman operasional Super Admin (manajemen/approval vendor, laporan pendapatan platform, dan daftar settlement) serta pembatasan akses dari pengguna `customer`.

| No | ID Pengujian | Durasi | Status |
|:--:|---|:---:|:---:|
| 7 | `test_admin_panel.py::test_super_admin_dashboard_shows_vendor_management` | 00:00:19 | **Passed** |
| 8 | `test_admin_panel.py::test_super_admin_can_open_revenue_report` | 00:00:17 | **Passed** |
| 9 | `test_admin_panel.py::test_super_admin_can_open_settlement_page` | 00:00:14 | **Passed** |
| 10 | `test_admin_panel.py::test_customer_cannot_access_admin_area` | 00:00:11 | **Passed** |

**Subtotal:** 4/4 Passed (total durasi `00:01:01`).

---

## 4. Kesimpulan & Catatan Teknis

1. **Kelulusan Penuh pada Skenario Teruji:** Seluruh **10 skenario uji** E2E berbasis browser Chrome lulus (`10 Passed, 0 Failed, 0 Errors`) dalam `00:02:42` pada laporan `17-Nov-2026`.
2. **Validasi Multi-Role & Otorisasi Berjalan Baik:** Pengalihan dashboard per peran (`customer`, `vendor_owner`, `kasir`, dan `super_admin`) serta pemblokiran akses `customer` ke `/admin/pendapatan` (`403` / `Akses ditolak`) terverifikasi di browser nyata.
3. **Alur Booking Utama Teruji End-to-End:** Pengujian pemesanan dari katalog hingga halaman status booking berjalan tuntas dan otomatis membersihkan data uji via `rental_cleanup`.
4. **Prasyarat & Celah Cakupan untuk Pengembangan Lanjutan:**
   - **Ketergantungan Data Seed:** Akun uji (`test@example.com`, `owner@tendaku.com`, `kasir@tendaku.com`, `admin@tendaku.com` dengan password `password`), vendor `Tendaku Store Central`, dan minimal satu produk berstok tersedia harus ada di database.
   - **Skenario Belum Tercakup di Selenium:** Alur **registrasi email + verifikasi akun**, **lupa password**, dan tampilan **panel prakiraan cuaca aktif** (karena tanggal booking uji memakai `H+30`, di luar horizon 16 hari Open-Meteo).
   - **Kompatibilitas OS pada `runner.py`:** `runner.py` menunjuk langsung ke `.venv/Scripts/pytest.exe` (Windows); pada Linux/macOS perlu menjalankan `pytest` dari virtualenv masing-masing.
