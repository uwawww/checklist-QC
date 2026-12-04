<?php
require_once __DIR__ . '/auth.php';

// $pageTitle dan $activeNav diset di file pemanggil sebelum include ini
if (!isset($pageTitle)) $pageTitle = 'Checklist Komisioning UPT';
$curUser = currentUser();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($pageTitle) ?></title>
<link rel="stylesheet" href="style.css">
<script>
  if (localStorage.getItem('theme') === 'light') {
    document.documentElement.classList.add('light-theme');
  }
</script>
</head>
<body>

<div class="topbar">
  <div class="brand">
    <div class="brand-mark"></div>
    <div class="brand-text">
      <b>Checklist Komisioning</b>
      <span>DOKUMEN &amp; FOTO</span>
    </div>
  </div>
  <button type="button" class="theme-toggle" data-theme-toggle aria-label="Aktifkan mode terang">
    <span class="theme-icon" aria-hidden="true">☼</span>
    <span data-theme-label>Mode terang</span>
  </button>
</div>

<div class="container">