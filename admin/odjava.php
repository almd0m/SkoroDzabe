<?php
session_start();

// Briše se samo prijava admina, ne cijela sesija,
// da lokal prijavljen u istom pregledaču ostane prijavljen.
unset($_SESSION['admin_id']);

header('Location: prijava.php');
exit;
