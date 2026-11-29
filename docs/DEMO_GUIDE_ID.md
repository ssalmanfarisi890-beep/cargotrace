# Panduan Demonstrasi Presentasi UAS: CargoTrace

Dokumen ini disusun khusus sebagai panduan langkah-demi-langkah bagi mahasiswa saat melakukan demonstrasi langsung di hadapan Dosen Penguji (**Pak Ikwan**) untuk evaluasi Ujian Akhir Semester (UAS).

---

## 1. Persiapan Singkat (Sebelum Presentasi Dimulai)

1. **Jalankan Layanan Database**:
   - Pastikan MySQL pada XAMPP Control Panel dalam status **Running** (port 3306).
2. **Jalankan Web Server Laravel**:
   Buka PowerShell / Command Prompt di folder proyek, jalankan:
   ```bash
   php artisan serve
   ```
   Aplikasi dapat diakses melalui browser pada: `http://127.0.0.1:8000`
3. **Buka Aplikasi Pendukung**:
   - Browser (Google Chrome / Edge) dengan 2 tab:
     - Tab 1: Aplikasi CargoTrace (`http://127.0.0.1:8000`)
     - Tab 2: Halaman Inspeksi / phpMyAdmin (`http://localhost/phpmyadmin`) jika ingin memperlihatkan struktur database langsung.
   - Postman (opsional namun sangat disarankan untuk mendemokan REST API).
   - Terminal PowerShell terbuka untuk menjalankan perintah testing `php artisan test`.

---

## 2. Akun Uji Coba (Demo Credentials)

> [!IMPORTANT]
> **Catatan Keamanan Autentikasi (Security Hardening):**
> Sesuai standar keamanan sistem produksi, tampilan email dan kata sandi terbuka serta tombol *Quick Login* telah **dihapus sepenuhnya** dari halaman login publik (`/login`). Seluruh kredensial akun demonstrasi untuk pengujian dan evaluasi bersama dosen (**Pak Ikwan**) didokumentasikan secara aman pada tabel di bawah ini.

Semua akun menggunakan kata sandi yang sama: **`password`**

| Peran (Role) | Nama Akun | Email Login | Cakupan Akses & Pembuktian |
| :--- | :--- | :--- | :--- |
| **ADMIN** | System Administrator | `admin@cargotrace.com` | Akses penuh seluruh master data, audit logs, shipment, dan penghapusan aman. |
| **OPERATOR** | Logistics Dispatcher | `operator@cargotrace.com` | Operasional harian: input shipment, tracking checkpoint, update ETA, kelola insiden. |
| **CUSTOMER 1** | PT Maju Jaya Logistik | `customer1@majujaya.com` | Pembuktian isolasi data: Hanya melihat paket `CT-2026-001`, `002`, `005`. |
| **CUSTOMER 2** | Global Tech Solutions | `customer2@globaltech.com` | Pembuktian isolasi data: Hanya melihat paket `CT-2026-003`, `004`, `006`. |

---

## 3. Skenario Demonstrasi Live (Tahap demi Tahap)

### Skenario 1: Login Admin & Master Data Security (Safe Deletion)
**Tujuan**: Membuktikan Role-Based Access Control (RBAC), Dashboard Administrator, dan integritas foreign key referential integrity (Safe Delete).

1. Buka browser di `http://127.0.0.1:8000/login`.
2. Masukkan email `admin@cargotrace.com` dan password `password`.
3. **Sorot Dashboard Admin**:
   - Tunjukkan kartu metrik: Total Pengiriman, Active Carriers, Hub Locations, Registered Users, dan Open Exceptions.
   - **Sorot Visualisasi Grafik Interaktif (Chart.js)**:
     - Donut Chart: Proporsi status kargo (`CREATED`, `BOOKED`, `PICKED_UP`, `IN_TRANSIT`, `DELIVERED`).
     - Bar Chart: Analisis keterlambatan 3-Tier Delay (`NONE`, `LOW`, `MEDIUM`, `HIGH`).
     - Horizontal Bar: Distribusi beban pengiriman per mitra kurir (`carriers`).
   - Tunjukkan bahwa navigasi Admin memiliki akses ke menu **Carriers**, **Locations**, **Pengguna**, dan **Riwayat Aktivitas**.
4. **Buka Menu Manajemen Pengguna (`/admin/users`)**:
   - Tunjukkan daftar pengguna lengkap dengan badge role (`ADMIN`, `OPERATOR`, `CUSTOMER`) dan jumlah shipment terkait.
   - Coba lakukan pencarian nama / filter role.
   - Klik **Tambah Pengguna Baru**: Daftarkan user baru dengan role `OPERATOR`, lalu cek bahwa password ter-hash otomatis.
   - Uji Keamanan: Coba hapus akun Admin yang sedang login &rarr; Sistem menolak ("Tidak dapat menghapus akun Anda sendiri").
   - Coba hapus Customer yang memiliki shipment aktif &rarr; Terproteksi aman oleh *Safe Delete*.
5. **Buka Menu Riwayat Aktivitas / Audit Log (`/admin/audit-logs`)**:
   - Tunjukkan riwayat seluruh mutasi data yang tercatat otomatis (create shipment, update status, checkpoint tracking, add user).
   - Klik salah satu tombol **Rincian Audit** &rarr; Tunjukkan komparasi snapshot nilai sebelum (*old values*) dan sesudah (*new values*).
6. **Buka Menu Carriers (`/carriers`)**:
   - Perlihatkan daftar carrier (`CTE`, `NGL`, `PCF`).
   - Klik tombol **Delete** pada carrier `CargoTrace Express (CTE)`.
   - **Hasil**: Sistem menolak penghapusan dan menampilkan pesan peringatan merah: *"Cannot delete carrier: It is assigned to active shipments."* (Membuktikan pencegahan orphaned records).
   - Klik **Create Carrier**, tambahkan carrier baru: nama `"Sunda Cargo"`, kode `"SCX"`, mode `"Road"`.
   - Setelah tersimpan, klik tombol **Delete** pada carrier baru tersebut.
   - **Hasil**: Berhasil terhapus karena belum memiliki relasi pengiriman.
7. **Buka Menu Locations (`/locations`)**:
   - Perlihatkan daftar hub pelabuhan lengkap dengan koordinat Latitude dan Longitude.
   - Coba hapus lokasi `"Jakarta"` &rarr; Terproteksi aman oleh *Safe Delete*.

---

### Skenario 2: Login Operator & Pembuatan Pengiriman + Manifest Items
**Tujuan**: Membuktikan peran Operator, validasi Form Request, relasi One-to-Many (`shipments` &rarr; `shipment_items`), serta kalkulasi otomatis total berat muatan.

1. Logout dari akun Admin, lalu Login menggunakan `operator@cargotrace.com`.
2. Masuk ke menu **Shipments (`/shipments`)**.
3. Klik tombol **New Shipment**:
   - Tracking Number: Masukkan `CT-2026-DEMO` (atau biarkan otomatis).
   - Pilih Customer: `PT Maju Jaya Logistik`.
   - Pilih Carrier: `CargoTrace Express (CTE)`.
   - Pilih Asal: `Jakarta`, Tujuan: `Singapore`.
   - Departure: Besok pukul 08:00, Arrival: Lusa pukul 17:00.
   - Pada bagian **Cargo Items**, tambahkan 2 baris item:
     - Item 1: `"Server Rack Units"`, Kategori: `"Electronics"`, Qty: `5`, Weight: `40.00` kg (Subtotal = 200 kg).
     - Item 2: `"Fiber Optic Cables"`, Kategori: `"Telecommunications"`, Qty: `10`, Weight: `5.50` kg (Subtotal = 55 kg).
4. Klik **Create Shipment**.
5. **Sorot Hasil**:
   - Pengiriman baru berstatus `CREATED`.
   - Nilai `total_weight` pada pengiriman otomatis terkalkulasi sebesar **255.00 kg** secara akurat tanpa perlu input manual.

---

### Skenario 3: Multi-City Tracking, Leaflet.js Map, & Weather Telemetry
**Tujuan**: Membuktikan siklus hidup pengiriman, visualisasi peta rute tanpa API key berbayar, dan integrasi Open-Meteo Weather API dengan sistem caching.

1. Dari daftar pengiriman Operator, buka detail pengiriman **`CT-2026-003`** (Tokyo &rarr; Surabaya) atau **`CT-2026-002`** (Jakarta &rarr; Banda Aceh).
2. **Sorot Visualisasi Peta Leaflet.js**:
   - Perlihatkan garis polyline yang menghubungkan pelabuhan asal, titik singgah transit, dan pelabuhan tujuan.
   - Klik ikon marker pada peta: Muncul popup informatif yang memuat nama lokasi dan status transit (dengan proteksi anti-XSS).
3. **Sorot Panel Telemetri Cuaca (Open-Meteo API)**:
   - Perlihatkan widget cuaca pada pelabuhan asal dan pelabuhan tujuan.
   - Data menampilkan suhu terkini (°C), kecepatan angin (km/h), dan deskripsi kondisi cuaca (Clear Sky, Rain, Cloudy).
   - **Jelaskan ke Dosen**: Data cuaca ini dicache otomatis selama 30 menit ke dalam cache Laravel agar tidak membebani limit API eksternal dan dilengkapi timeout 5 detik sehingga halaman tidak akan pernah error 500 jika internet lambat.
4. **Tambah Tracking Event Baru**:
   - Klik tombol **Add Tracking Event**.
   - Pilih status: `IN_TRANSIT`.
   - Masukkan lokasi: `"Selat Malaka Checkpoint"`, Latitude: `2.5000`, Longitude: `101.5000`.
   - Masukkan waktu dan catatan operasional.
   - Klik **Record Event**.
   - **Hasil**: Timeline pelacakan bertambah, status pengiriman terupdate otomatis, dan marker peta langsung memperbarui rutenya.

---

### Skenario 4: Intelligent ETA Engine & Klasifikasi Delay Severity
**Tujuan**: Membuktikan formula otomatis penghitungan keterlambatan dan eskalasi tingkat keparahan (NONE, LOW, MEDIUM, HIGH).

1. Buka pengiriman **`CT-2026-004`** (Bangkok &rarr; Jakarta).
2. **Sorot Badge Keterlambatan**:
   - Status Keterlambatan: **HIGH DELAY (+36 Jam)** berlatar merah.
   - **Jelaskan Logikanya**:
     - Formula: $\Delta t = \text{Current ETA} - \text{Expected Arrival}$.
     - `NONE` ($\le 0$ jam), `LOW` (1–6 jam), `MEDIUM` (7–24 jam), dan `HIGH` (> 24 jam).
   - Perlihatkan juga fitur **Automatic Transit Buffer**: Ketika operator menginput checkpoint baru dengan timestamp melewati current ETA, sistem otomatis memajukan ETA sebesar 12 jam sebagai buffer logistik.

---

### Skenario 5: Manajemen Exception & Lifecycle Insiden Kargo
**Tujuan**: Membuktikan alur kerja pelaporan insiden, status transisi (`OPEN` &rarr; `INVESTIGATING` &rarr; `RESOLVED`), dan audit trail.

1. Masih pada halaman shipment yang sama, scroll ke bagian **Cargo Exceptions & Incidents**.
2. Klik **Report Exception**:
   - Pilih Jenis: `CUSTOMS_HOLD` (Pemeriksaan Bea Cukai).
   - Deskripsi: `"Dokumen invoice fisik sedang diverifikasi ulang oleh otoritas kepabeanan."`
   - Simpan &rarr; Insiden tercatat dengan status `OPEN`.
3. Klik tombol **Update Status**:
   - Ubah status menjadi `INVESTIGATING`.
4. Klik kembali tombol penyelesaian:
   - Ubah status menjadi `RESOLVED`.
   - Isi Catatan Penyelesaian (Resolution Notes): `"Pemeriksaan selesai, segel kontainer nomor 9912 telah disetujui."`
   - Klik **Resolve**.
5. **Sorot Hasil**:
   - Insiden kini berstatus `RESOLVED`.
   - Nama petugas penyelesai (`operator@cargotrace.com`) dan waktu penyelesaian tercatat permanen dan form edit otomatis dinonaktifkan.

---

### Skenario 6: Customer Data Isolation (Keamanan Multi-Tenant)
**Tujuan**: Membuktikan bahwa pelanggan tidak dapat melihat atau membocorkan data pelanggan lain (Horizontal Privilege Escalation Prevention).

1. Logout dari Operator, lalu Login sebagai Customer 1:
   - Email: `customer1@majujaya.com`, Password: `password`.
2. **Sorot Dashboard Pelanggan**:
   - Hanya muncul 3 pengiriman: `CT-2026-001`, `CT-2026-002`, dan `CT-2026-005`.
   - Pengiriman milik Customer 2 (`CT-2026-003`, `CT-2026-004`, `CT-2026-006`) **SAMA SEKALI TIDAK MUNCUL**.
3. **Uji Keamanan (URL Tampering)**:
   - Pada address bar browser, ubah URL menjadi: `http://127.0.0.1:8000/shipments/3` (ID 3 adalah milik Customer 2).
   - Tekan Enter.
   - **Hasil**: Sistem langsung memblokir dan menampilkan layar **403 Forbidden** (Berkat `ShipmentPolicy`).
4. **Sorot Notification Hub**:
   - Klik ikon Lonceng di pojok kanan atas.
   - Menampilkan notifikasi otomatis ketika barang mengalami keterlambatan atau pembaruan status.
   - Klik **Mark as Read** untuk menandai pesan telah dibaca.

---

### Skenario 7: Demonstrasi REST API (Sanctum) via Postman
**Tujuan**: Membuktikan arsitektur API modern dengan autentikasi stateless Bearer Token.

1. Buka aplikasi **Postman**.
2. Klik **Import** &rarr; Pilih file [`docs/CargoTrace.postman_collection.json`](file:///docs/CargoTrace.postman_collection.json).
3. Jalankan request:
   - `01. Authentication` &rarr; **`Login as Operator`**:
     - Klik **Send**.
     - Status `200 OK`. Token bearer otomatis tersimpan di variabel collection.
   - `02. Shipments` &rarr; **`List Shipments`**:
     - Klik **Send**.
     - Muncul format data JSON yang rapi dengan relasi carrier, items, dan koordinat.
   - `01. Authentication` &rarr; **`Login as Customer 1`**:
     - Klik **Send**. Token otomatis berganti ke Customer 1.
   - Jalankan kembali **`List Shipments`**:
     - Respon API secara konsisten hanya memuat data milik Customer 1 (Pembuktian isolasi data via API).
   - Coba jalankan `Create Shipment` dengan token Customer:
     - **Hasil**: Status `403 Forbidden` (`RoleMiddleware` menolak hak akses Customer).

---

### Skenario 8: Eksekusi Automated Testing Suite (Penutup Presentasi)
**Tujuan**: Membuktikan stabilitas kode dan ketiadaan regresi bug di seluruh modul Phase 1 sampai 9.

1. Buka jendela terminal / PowerShell.
2. Jalankan perintah:
   ```bash
   php artisan test
   ```
3. **Sorot Output**:
   - Tunjukkan bahwa seluruh **107 tests passed (550 assertions)** tanpa ada satupun test yang gagal (*All Green*).
   - **Tegaskan ke Dosen**: Pengujian ini dijalankan menggunakan database SQLite in-memory, sehingga data demonstrasi di MySQL tetap utuh dan aman.

---

## 4. Pertanyaan yang Sering Diajukan Dosen & Kunci Jawabannya

- **Tanya**: *"Mengapa menggunakan Leaflet.js dibandingkan Google Maps API?"*
  **Jawab**: *"Leaflet.js bersama OpenStreetMap bersifat 100% open-source, bebas biaya lisensi, tidak memerlukan kartu kredit/API key berbayar yang rawan kadaluarsa saat demo, dan performanya sangat ringan karena hanya merender tile map dan polyline koordinat yang disimpan di database."*

- **Tanya**: *"Bagaimana cara sistem memastikan Customer tidak bisa melihat resi orang lain?"*
  **Jawab**: *"Kami menerapkan Defense in Depth: di tingkat Controller dilakukan filter query `where('customer_id', Auth::id())`, dan di tingkat autorisasi diperkuat oleh `ShipmentPolicy` method `view()` yang memverifikasi `$shipment->customer_id === $user->id`. Bila tidak cocok, Laravel langsung melempar HTTP 403 Forbidden."*

- **Tanya**: *"Bagaimana penanganan jika koneksi ke Open-Meteo Weather API mati atau timeout?"*
  **Jawab**: *"Service `WeatherService` kami bungkus dalam blok `try/catch` dengan timeout ketat 5 detik dan sistem cache 30 menit. Jika API mati, sistem mengembalikan data fallback bertuliskan 'Weather unavailable' tanpa membuat aplikasi crash atau error 500."*
