<?php
session_start();

// Prazni sve podatke sesije i briše sesiju, pa se biznis mora ponovo prijaviti.
$_SESSION = [];
session_destroy();

header('Location: prijava.php');
exit;
