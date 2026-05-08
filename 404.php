<?php
http_response_code(404);
require __DIR__ . '/includes/format.php';
require __DIR__ . '/includes/theme.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Page Not Found — Prayers To</title>
  <meta name="robots" content="noindex">
  <link rel="icon" type="image/svg+xml" href="/favicon.svg">
  <link rel="stylesheet" href="/css/styles.css">
  <?= site_theme_style_tag() ?>
</head>
<body>
<?php include __DIR__ . '/includes/nav.php'; ?>
<section class="hero">
  <div class="container">
    <p class="section-eyebrow">404</p>
    <h1>Take a <em>breath</em>.</h1>
    <span class="hero-ornament" aria-hidden="true"></span>
    <p class="lead">The page you were looking for has wandered off. Perhaps it was answered in prayer.</p>
    <p>
      <a href="/" class="btn btn-primary">Back to home</a>
      <a href="/prayer/" class="btn btn-outline">Browse prayers</a>
    </p>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
