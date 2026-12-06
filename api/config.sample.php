<?php
// SALIN file ini menjadi "config.php" lalu isi sesuai database MySQL di hPanel.
// hPanel → Database → Manajemen (MySQL Databases): buat database + user, catat nama & password-nya.
return [
  'db_host' => 'localhost',          // di Hostinger biasanya tetap "localhost"
  'db_name' => 'u123456789_catatan', // nama database lengkap (dengan awalan u...)
  'db_user' => 'u123456789_catatan', // nama user database lengkap
  'db_pass' => 'GANTI_DENGAN_PASSWORD_DATABASE',

  // true  = siapa pun yang membuka situs bisa membuat akun.
  // false = pendaftaran ditutup (sarankan setelah akunmu & keluargamu dibuat).
  'allow_register' => true,
];
