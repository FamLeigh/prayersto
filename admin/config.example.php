<?php
// Admin users & config — EXAMPLE / TEMPLATE.
//
// This file is the seed for admin/config.php (which is gitignored).
// admin/auth.php auto-copies this to config.php on first request when
// config.php is missing, so a fresh checkout is immediately usable.
//
// Default password is 'changeme' — the login screen flags this until
// you change it via /admin/profile.php.
//
// To regenerate the default hash:
//   php -r "echo password_hash('changeme', PASSWORD_DEFAULT) . PHP_EOL;"

return [
  'users' => [
    'me@kevinleigh.com' => [
      'password_hash' => '$2y$12$82Nct/vdu3Cy3bg/AJbARefZMMCDWucpNjJt2CYgsa6aoP5D/M7oO',
      'name'          => 'Kevin B. Leigh',
      'bio'           => '',
      'avatar'        => '',
      'role'          => 'admin',
    ],
  ],
  'site_name' => 'Prayers To',
];
