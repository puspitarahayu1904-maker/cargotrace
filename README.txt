PASANG HALAMAN ERD (OTOMATIS)
=============================
1) Ekstrak zip ini, copy SEMUA isinya (folder app, resources, dan file install-erd.php)
   ke D:\laragon\www\cargotrace
2) Buka terminal Laragon di folder project, jalankan:
       php install-erd.php
3) Jalankan server (php artisan serve), login sebagai admin,
   klik menu ERD di bagian ADMIN, atau buka http://localhost:8000/erd

Skrip membuat cadangan: routes/web.php.bak dan resources/views/layouts/app.blade.php.bak
Untuk membatalkan: hapus file aslinya lalu ganti namanya dari .bak kembali.
