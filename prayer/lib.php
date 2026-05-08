<?php
// Prayer post library — file-based JSON storage.

const PT_POSTS_DIR   = __DIR__ . '/posts';
const PT_UPLOADS_DIR = __DIR__ . '/uploads';
const PT_UPLOADS_URL = '/prayer/uploads';

function pt_all_posts(): array {
  $files = glob(PT_POSTS_DIR . '/*.json') ?: [];
  $posts = [];
  foreach ($files as $f) {
    $p = pt_load_raw($f);
    if ($p) $posts[] = $p;
  }
  usort($posts, function ($a, $b) {
    return strcmp(($b['date'] ?? ''), ($a['date'] ?? ''));
  });
  return $posts;
}

function pt_load_raw(string $file): ?array {
  $json = @file_get_contents($file);
  if ($json === false) return null;
  $data = json_decode($json, true);
  return is_array($data) ? $data : null;
}

function pt_load(string $slug): ?array {
  $file = PT_POSTS_DIR . '/' . pt_safe_slug($slug) . '.json';
  return file_exists($file) ? pt_load_raw($file) : null;
}

function pt_save(array $post): array {
  $slug = pt_safe_slug($post['slug'] ?? '');
  if ($slug === '') throw new RuntimeException('Missing slug');
  $post['slug']       = $slug;
  $post['updated_at'] = date('c');
  if (empty($post['created_at'])) $post['created_at'] = $post['updated_at'];
  if (empty($post['date']))       $post['date']       = date('Y-m-d');
  if (!isset($post['status']))    $post['status']     = 'published';
  $file = PT_POSTS_DIR . '/' . $slug . '.json';
  file_put_contents($file, json_encode($post, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
  return $post;
}

function pt_delete(string $slug): bool {
  $file = PT_POSTS_DIR . '/' . pt_safe_slug($slug) . '.json';
  return file_exists($file) ? unlink($file) : false;
}

function pt_safe_slug(string $s): string {
  $s = strtolower(trim($s));
  $s = preg_replace('/[^a-z0-9\-]+/', '-', $s);
  $s = preg_replace('/-+/', '-', $s);
  return trim($s, '-');
}

function pt_excerpt(string $html, int $len = 200): string {
  $text = trim(strip_tags($html));
  return mb_strlen($text) > $len ? mb_substr($text, 0, $len) . '…' : $text;
}

function pt_post_url(array $p): string {
  return '/prayer/' . rawurlencode($p['slug']) . '/';
}

function pt_all_categories(): array {
  $cats = [];
  foreach (pt_all_posts() as $p) {
    foreach (($p['categories'] ?? []) as $c) {
      $cats[$c] = ($cats[$c] ?? 0) + 1;
    }
  }
  ksort($cats);
  return $cats;
}

function pt_all_tags(): array {
  $tags = [];
  foreach (pt_all_posts() as $p) {
    foreach (($p['tags'] ?? []) as $t) {
      $tags[$t] = ($tags[$t] ?? 0) + 1;
    }
  }
  ksort($tags);
  return $tags;
}
