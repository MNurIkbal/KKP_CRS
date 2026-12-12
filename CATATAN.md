# Analisis Pengujian Kinerja Enkripsi dan Dekripsi AES

## 1. Kenapa Waktu Proses Enkripsi & Dekripsi Berubah-ubah?

Perubahan waktu proses enkripsi dan dekripsi merupakan hal yang normal dalam pengujian kinerja komputasi (*benchmarking*), meskipun file input dan kunci enkripsi yang digunakan sama.

Hal ini bukan berarti algoritma AES melakukan operasi yang berbeda, melainkan dipengaruhi oleh kondisi sistem saat proses eksekusi berlangsung.

Beberapa faktor yang memengaruhi variasi waktu proses antara lain:

1. **Penjadwalan CPU dan Proses Lain di Sistem Operasi**

   Sistem operasi menjalankan berbagai proses secara bersamaan, seperti browser, MySQL, antivirus/Windows Defender, dan layanan latar belakang (*background services*).

   Ketika CPU sedang menangani banyak proses, eksekusi PHP dapat mengalami penundaan sehingga waktu enkripsi dan dekripsi yang tercatat menjadi lebih lama.

2. **Kecepatan Clock CPU Dinamis (Turbo Boost / Power Saving)**

   Frekuensi prosesor dapat berubah secara otomatis mengikuti beban kerja, suhu, dan pengaturan daya perangkat.

   Ketika prosesor bekerja pada frekuensi tinggi, proses enkripsi dan dekripsi dapat berlangsung lebih cepat. Sebaliknya, ketika frekuensi menurun, waktu pemrosesan dapat menjadi lebih lama.

3. **Cache Disk dan Memori (OS Cache / PHP OPcache)**

   Pada pengujian pertama, proses pembacaan file dari media penyimpanan dapat membutuhkan waktu lebih lama.

   Pada pengujian berikutnya, sebagian data mungkin sudah tersedia di cache memori sehingga proses pembacaan menjadi lebih cepat.

   PHP OPcache juga dapat mengurangi waktu kompilasi ulang skrip PHP, meskipun tidak secara langsung mempercepat operasi matematis AES.

4. **Manajemen Memori PHP**

   PHP mengelola alokasi dan pelepasan memori secara otomatis. Pada implementasi AES yang menggunakan PHP Native dengan perulangan pemrosesan blok berukuran 16 byte, alokasi objek dan operasi memori dapat memengaruhi waktu eksekusi.

   Namun, PHP tidak menggunakan garbage collection secara berkala seperti Java. Oleh karena itu, variasi waktu tidak selalu disebabkan oleh proses garbage collection.

> **Tips untuk Pengujian Tugas Akhir (TA):** Sebaiknya pengujian dilakukan sebanyak 3–5 kali atau lebih untuk setiap skenario, kemudian dihitung nilai rata-ratanya. Penggunaan nilai rata-rata dapat membantu mengurangi pengaruh variasi waktu pada satu kali pengujian.

---

## 2. Apakah Hasil Enkripsi (.rda) Selalu Sama untuk 1 File yang Sama?

Hasil enkripsi dapat selalu sama atau identik secara byte-per-byte apabila menggunakan konfigurasi enkripsi yang sama dan implementasi algoritma yang bersifat deterministik.

Pada implementasi AES.php dan AES256.php yang menggunakan mode ECB (*Electronic Codebook*), tanpa IV acak, hasil enkripsi akan konsisten apabila memenuhi kondisi berikut:

1. File input memiliki isi yang sama persis.
2. Password atau kunci enkripsi sama.
3. Algoritma yang digunakan sama (AES-128 dengan AES-128 atau AES-256 dengan AES-256).
4. Proses padding dan format output sama.

### Mengapa Hasil Enkripsi Bisa Selalu Sama?

AES merupakan algoritma enkripsi simetris yang menghasilkan ciphertext berdasarkan plaintext dan kunci yang digunakan.

Dalam mode ECB, setiap blok data berukuran 16 byte dienkripsi secara independen menggunakan kunci yang sama.

Dengan demikian:

- Blok plaintext yang sama akan menghasilkan blok ciphertext yang sama.
- Kunci yang sama akan menghasilkan ciphertext yang sama.
- File dan konfigurasi yang sama akan menghasilkan file terenkripsi yang identik.

### Faktor yang Menyebabkan Hasil Enkripsi Berubah

Hasil ciphertext akan berbeda apabila salah satu kondisi berikut berubah:

1. Password atau kunci enkripsi berubah, meskipun hanya satu karakter.
2. Algoritma berubah, misalnya dari AES-128 menjadi AES-256.
3. Isi file berubah, meskipun hanya satu byte.
4. Mode enkripsi berubah.
5. IV atau nonce berubah pada mode enkripsi yang menggunakannya.
6. Metode padding atau format penyimpanan ciphertext berubah.

### Perbedaan Enkripsi File dan Enkripsi Data Laravel

Perlu dibedakan antara proses enkripsi file menggunakan implementasi AES Native PHP dengan enkripsi data menggunakan fitur bawaan Laravel.

**A. Enkripsi File (.rda)**

Pada implementasi AES menggunakan mode ECB, hasil enkripsi bersifat deterministik. Artinya, input dan kunci yang sama akan menghasilkan ciphertext yang sama.

**B. Enkripsi Data Laravel**

Laravel menyediakan fitur `Crypt::encryptString()` yang menggunakan enkripsi AES dengan mode CBC dan IV acak.

Akibatnya, meskipun plaintext dan kunci yang digunakan sama, hasil ciphertext dapat berbeda pada setiap proses enkripsi karena IV yang digunakan berbeda.

---

## 3. Kesimpulan

Berdasarkan penjelasan tersebut, dapat disimpulkan bahwa:

1. Perbedaan waktu enkripsi dan dekripsi merupakan hal yang wajar karena dipengaruhi oleh kondisi CPU, sistem operasi, cache, dan manajemen memori.
2. Pengujian sebaiknya dilakukan berulang kali untuk memperoleh hasil rata-rata yang lebih representatif.
3. Hasil enkripsi AES dengan mode ECB akan selalu identik apabila plaintext, kunci, algoritma, padding, dan konfigurasi lainnya sama.
4. Perubahan satu karakter pada kunci atau satu byte pada plaintext akan menghasilkan ciphertext yang berbeda.
5. Enkripsi Laravel menggunakan AES-256-CBC dengan IV acak sehingga hasil enkripsinya tidak selalu identik meskipun plaintext dan kuncinya sama.

**Catatan Keamanan:** Mode ECB tidak direkomendasikan untuk enkripsi file karena pola data yang berulang dapat terlihat pada ciphertext. Untuk implementasi keamanan file, lebih disarankan menggunakan AES-128-GCM atau AES-256-GCM dengan nonce unik, autentikasi data, dan derivasi kunci password menggunakan Argon2id atau PBKDF2.