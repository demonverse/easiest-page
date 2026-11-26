<?php
/**
 * Shared header — included at the top of every page.
 * Expects $config (from config.php) and $page_title to be set.
 */
$c = $config['colours'];
$current_page = basename($_SERVER['SCRIPT_NAME']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($page_title . ' — ' . $config['site_name']) ?></title>
  <link rel="stylesheet" href="<?= htmlspecialchars($config['font_url']) ?>">
  <link rel="stylesheet" href="style.css">
</head>
<body>

<nav class="site-nav" aria-label="Main navigation">
  <div class="nav-inner">
    <a href="index.php" class="nav-logo">
      <img src="assets/images/logo.jpg" alt="<?= htmlspecialchars($config['site_name']) ?> logo" class="nav-logo-img">
      <span class="nav-logo-text"><?= htmlspecialchars($config['site_name']) ?></span>
    </a>
    <button class="nav-toggle" aria-label="Toggle menu" onclick="document.querySelector('.nav-links').classList.toggle('open')">☰</button>
    <ul class="nav-links">
      <li><a href="index.php"<?= $current_page === 'index.php' ? ' aria-current="page"' : '' ?>>Home</a></li>
      <li><a href="vision.php"<?= $current_page === 'vision.php' ? ' aria-current="page"' : '' ?>>The Vision</a></li>
      <li><a href="news.php"<?= $current_page === 'news.php' ? ' aria-current="page"' : '' ?>>News</a></li>
      <li><a href="calendar.php"<?= $current_page === 'calendar.php' ? ' aria-current="page"' : '' ?>>Calendar</a></li>
      <li><a href="contact.php"<?= $current_page === 'contact.php' ? ' aria-current="page"' : '' ?>>Contact</a></li>
      <li><a href="safety.php"<?= $current_page === 'safety.php' ? ' aria-current="page"' : '' ?>>Safety &amp; Policies</a></li>
    </ul>
  </div>
</nav>
