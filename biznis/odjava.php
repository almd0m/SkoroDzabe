<?php
session_start();

// Briše se samo prijava lokala, ne cijela sesija,
// da admin prijavljen u istom pregledaču ostane prijavljen.
unset($_SESSION['biznis_id'], $_SESSION['poruka']);

header('Location: prijava.php');
exit;
