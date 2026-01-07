# PHP God Class Detector

**PHP God Class Detector** adalah alat analisis kode statis untuk mendeteksi *Code Smell* **God Class** dalam proyek PHP Anda. God Class adalah kelas yang terlalu besar, kompleks, dan memiliki banyak tanggung jawab, yang membuatnya sulit dipelihara dan rentan terhadap bug.

![PHP God Class Detector](public/images/logo.svg)

## 🚀 Fitur Utama

*   **Deteksi Otomatis:** Menganalisis kode PHP untuk menemukan indikasi God Class.
*   **Web Interface Modern:** Antarmuka pengguna yang bersih, responsif, dan mudah digunakan (Single Page Application).
*   **Metrik Lengkap:** Menghitung metrik software penting:
    *   **WMC (Weighted Method Count):** Kompleksitas kelas.
    *   **ATFD (Access to Foreign Data):** Ketergantungan pada kelas lain.
    *   **TCC (Tight Class Cohesion):** Kohesi internal kelas.
    *   **LOC (Lines of Code):** Ukuran kode.
    *   **Metode & Atribut:** Jumlah metode dan variabel.
*   **Upload ZIP & GitHub:** Mendukung analisis dari upload file ZIP lokal atau langsung dari URL repository GitHub publik.
*   **Saran Refactoring:** Memberikan saran perbaikan spesifik untuk setiap kelas yang bermasalah.
*   **Filter & Pencarian:** Mudah memfilter hasil berdasarkan status (God Class, Warning, Clean).

## 🛠️ Persyaratan Sistem

*   PHP 8.0 atau lebih baru.
*   Composer.

## 📦 Instalasi

1.  **Clone Repository:**
    ```bash
    git clone https://github.com/username/php-god-class-detector.git
    cd php-god-class-detector
    ```

2.  **Install Dependencies:**
    ```bash
    composer install
    ```

## 🖥️ Cara Menggunakan (Web Interface)

Cara termudah menggunakan alat ini adalah melalui antarmuka web.

1.  **Jalankan Server Lokal:**
    Anda bisa menggunakan PHP built-in server:
    ```bash
    php -S localhost:8080 -t public public/server.php
    ```
    *(Atau gunakan skrip `start-server.bat` di Windows)*

2.  **Buka Browser:**
    Akses [http://localhost:8080](http://localhost:8080).

3.  **Mulai Analisis:**
    *   **Upload:** Klik area upload dan pilih file `.zip` proyek PHP Anda.
    *   **GitHub:** Masukkan URL repository (contoh: `https://github.com/laravel/framework`).
    *   Klik **Analisis**.

## 💻 Cara Menggunakan (CLI)

Anda juga bisa menggunakan alat ini lewat terminal (Command Line Interface).

```bash
php bin/god-class-detector analyze path/to/your/php/project
```

Output default adalah JSON ke `stdOut`. Anda bisa mengarahkannya ke file:
```bash
php bin/god-class-detector analyze src/ > report.json
```

## 📊 Penjelasan Metrik

| Metrik | Singkatan | Deskripsi | Threshold God Class |
| :--- | :--- | :--- | :--- |
| **Warning Method Count** | **WMC** | Kompleksitas total dari semua metode dalam kelas. | > 47 |
| **Access to Foreign Data** | **ATFD** | Jumlah akses ke atribut/metode kelas lain (coupling). | > 5 |
| **Tight Class Cohesion** | **TCC** | Seberapa erat hubungan antar metode dalam kelas. | < 0.33 (33%) |

*Sebuah kelas dideteksi sebagai **God Class** jika memenuhi ketiganya: WMC tinggi, TCC rendah, dan ATFD tinggi.*

## 🤝 Kontribusi

Kontribusi sangat diterima! Silakan fork repository ini dan buat Pull Request untuk fitur baru atau perbaikan bug.

## 📄 Lisensi

MIT License.
