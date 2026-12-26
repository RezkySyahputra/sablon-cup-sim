<?php
// Modul Autentikasi - PIC: Dominicus Luis Filipe Saceira (23083000033)
// [AI] prompt: "Buat logout PHP yang menghapus isi session, cookie session, dan menghancurkan session di server."
require 'config/auth.php';
akhiri_sesi();
header('Location: login.php');
exit;
