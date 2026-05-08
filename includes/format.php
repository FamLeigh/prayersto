<?php
// Formatting helpers shared across public templates.

function pt_format_date(string $iso, string $fmt = 'F j, Y'): string {
  if ($iso === '') return '';
  $ts = strtotime($iso);
  return $ts ? date($fmt, $ts) : $iso;
}

function pt_safe_html(string $html): string {
  // Imported WP HTML sometimes carries inline styles, scripts, or theme cruft.
  // Strip a conservative set of dangerous tags but keep most markup intact —
  // imported content is from our own old site, not user input.
  $html = preg_replace('#<script\b[^>]*>.*?</script>#is', '', $html);
  $html = preg_replace('#<style\b[^>]*>.*?</style>#is', '', $html);
  $html = preg_replace('#\son\w+="[^"]*"#i', '', $html);
  $html = preg_replace('#\son\w+=\'[^\']*\'#i', '', $html);
  return $html;
}

function pt_canonical_url(string $path = ''): string {
  $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
  $host   = $_SERVER['HTTP_HOST'] ?? 'prayersto.com';
  if ($path === '') $path = $_SERVER['REQUEST_URI'] ?? '/';
  return $scheme . '://' . $host . $path;
}

function pt_absolute_url(string $url): string {
  if ($url === '' || strpos($url, 'http') === 0) return $url;
  $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
  $host   = $_SERVER['HTTP_HOST'] ?? 'prayersto.com';
  return $scheme . '://' . $host . $url;
}
