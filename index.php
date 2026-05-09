<?php
require __DIR__ . '/prayer/lib.php';
require __DIR__ . '/pages/lib.php';
require __DIR__ . '/includes/format.php';
require __DIR__ . '/includes/theme.php';

// Optional: a 'home' page in pages/data/home.json can override the about copy.
$home = pgs_load('home');

$posts = array_filter(pt_all_posts(), fn($p) => ($p['status'] ?? 'published') === 'published');
$recent = array_slice($posts, 0, 6);

// Tiny client-side search index — title + slug + tags + excerpt for each post.
$searchIndex = [];
foreach ($posts as $p) {
  $searchIndex[] = [
    'title'   => $p['title']   ?? '',
    'url'     => pt_post_url($p),
    'excerpt' => $p['excerpt'] ?? '',
    'tags'    => $p['tags']    ?? [],
  ];
}

$pageTitle = 'Prayers To — Catholic Prayers, Novenas & Devotions';
$pageDesc  = 'Easy-to-read daily prayers for Catholics — novenas, prayers to Mother Mary, the Holy Spirit, and the saints. By Kevin B. Leigh.';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($pageTitle) ?></title>
  <meta name="description" content="<?= htmlspecialchars($pageDesc) ?>">
  <link rel="canonical" href="<?= htmlspecialchars(pt_canonical_url('/')) ?>">
  <meta property="og:type" content="website">
  <meta property="og:title" content="<?= htmlspecialchars($pageTitle) ?>">
  <meta property="og:description" content="<?= htmlspecialchars($pageDesc) ?>">
  <meta property="og:url" content="<?= htmlspecialchars(pt_canonical_url('/')) ?>">
  <link rel="icon" type="image/svg+xml" href="/favicon.svg">
  <link rel="stylesheet" href="/css/styles.css">
  <?= site_theme_style_tag() ?>
</head>
<body>
<?php include __DIR__ . '/includes/nav.php'; ?>

<!-- ── Hero with prominent search ─────────────────────────────── -->
<section class="hero hero--home">
  <div class="container" style="max-width:62rem;position:relative;z-index:1;">
    <p class="section-eyebrow">Devoted to Christian Prayer</p>
    <h1>Easy-to-read daily prayers <em>for Catholics</em>.</h1>
    <span class="hero-ornament" aria-hidden="true"></span>
    <p class="lead">Novenas, prayers to Mother Mary, the Holy Spirit and the saints — gathered into a single, quiet Book of Prayers. Written and curated by <a href="/about-kevin-leigh/">Kevin B. Leigh</a>.</p>

    <div class="home-search" role="search">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
        <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
      </svg>
      <input type="search" id="home-search-input" placeholder="Search for a prayer, saint, or novena…" autocomplete="off" spellcheck="false">
    </div>
    <div id="home-search-results" class="home-search-results" hidden></div>

    <p style="margin-top:1.5rem;">
      <a href="/prayer/" class="btn btn-primary btn-lg">Browse all prayers</a>
      <a href="/prayers-to-the-holy-spirit-book-and-audio/" class="btn btn-outline btn-lg">Get the Book</a>
    </p>
  </div>
</section>

<!-- ── What this is (about) ────────────────────────────────────── -->
<section class="section section-light">
  <div class="container" style="max-width:62rem;">
    <div class="about-grid">
      <div>
        <p class="section-eyebrow">What this is</p>
        <h2 style="margin-bottom:1rem;">A quiet place for prayer.</h2>
        <p>Prayers To is a free, ad-light Catholic prayer library curated by Kevin&nbsp;B.&nbsp;Leigh — author of <em>Prayers to the Holy Spirit: 52 Weeks of Prayer</em>.</p>
        <p>Every prayer here has been read aloud, edited for clarity, and gathered with care: novenas, chaplets, the Marian classics, prayers to the Holy Spirit, and devotions to the saints. Use the search above, or browse by tradition below.</p>
        <p style="margin-top:1.2rem;">
          <a href="/about-kevin-leigh/" class="btn btn-outline">About Kevin →</a>
        </p>
      </div>
      <div class="about-traditions">
        <a href="/prayer/?category=Holy+Spirit" class="tradition-card">
          <span class="tradition-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <path d="M12 2c-3 4-3 6 0 9 3-3 3-5 0-9z"/>
              <path d="M5 13c1 3 4 5 7 5s6-2 7-5"/>
            </svg>
          </span>
          <strong>Holy Spirit</strong>
          <small>Novenas, hymns &amp; daily prayers</small>
        </a>
        <a href="/prayer/?category=Mother+Mary" class="tradition-card">
          <span class="tradition-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="12" cy="9" r="3"/>
              <path d="M5 22c0-5 3-8 7-8s7 3 7 8"/>
            </svg>
          </span>
          <strong>Mother Mary</strong>
          <small>Memorare, Magnificat, Salve Regina</small>
        </a>
        <a href="/prayer/?category=Novena" class="tradition-card">
          <span class="tradition-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <rect x="4" y="3" width="16" height="18" rx="1"/>
              <line x1="8" y1="7" x2="16" y2="7"/>
              <line x1="8" y1="11" x2="16" y2="11"/>
              <line x1="8" y1="15" x2="13" y2="15"/>
            </svg>
          </span>
          <strong>Novenas</strong>
          <small>Nine-day prayers for any season</small>
        </a>
        <a href="/prayer/?category=Saints" class="tradition-card">
          <span class="tradition-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <path d="M12 3v18M5 9h14"/>
              <circle cx="12" cy="14" r="4"/>
            </svg>
          </span>
          <strong>Saints</strong>
          <small>Padre Pio, Augustine, Lucy &amp; more</small>
        </a>
      </div>
    </div>
  </div>
</section>

<!-- ── Featured book ──────────────────────────────────────────── -->
<section class="section book-feature">
  <div class="container book-feature-grid">
    <div class="book-feature-cover">
      <a href="/prayers-to-the-holy-spirit-book-and-audio/">
        <img src="/prayer/uploads/prayers_to_the_holy_spirit_book_cover_web.jpg" alt="Prayers to the Holy Spirit — book cover" loading="lazy">
      </a>
    </div>
    <div class="book-feature-body">
      <p class="section-eyebrow">The Book</p>
      <h2>Prayers to the <em>Holy Spirit</em>.</h2>
      <p style="font-family:var(--serif);font-style:italic;font-size:1.2rem;color:var(--ink-soft);">52 Weeks of Prayer.</p>
      <p>Curated from history and augmented with 20 brand-new prayers never before in print — a year-long companion for Catholics who want to grow closer to the Holy Spirit, one week at a time.</p>
      <p style="margin-top:1.2rem;">
        <a href="/prayers-to-the-holy-spirit-book-and-audio/" class="btn btn-primary">View the book →</a>
        <a href="/book-of-prayers/" class="btn btn-outline">Read excerpts</a>
      </p>
    </div>
  </div>
</section>

<!-- ── Free Stuff ──────────────────────────────────────────────── -->
<section id="free-stuff" class="section section-light" style="scroll-margin-top:5rem;">
  <div class="container" style="max-width:64rem;">
    <p class="section-eyebrow">Free Stuff</p>
    <h2 class="section-title">Take what you need — it's free.</h2>

    <div class="free-grid">
      <a href="/novenas-to-the-holy-spirit-2/" class="free-card">
        <div class="free-card-image">
          <img src="/prayer/uploads/All_Saints_Catholic_Church_St._Peters_Missouri_-_stained_glass_sacristy_Holy_Spirit_detail-768x769.jpg" alt="Holy Spirit stained glass" loading="lazy">
        </div>
        <div class="free-card-body">
          <span class="free-card-badge">Printable PDFs</span>
          <h3>Novenas to the Holy Spirit</h3>
          <p>A collection of nine-day prayers to the Holy Spirit, gathered from across the web. Click to print and pray along.</p>
          <span class="free-card-cta">Download →</span>
        </div>
      </a>

      <a href="/national-geographic-map-to-mary-sightings/" class="free-card">
        <div class="free-card-image">
          <img src="/prayer/uploads/National_Geographic_Map_of_Mother_Mary_Sightings.jpg" alt="National Geographic map of Mary sightings" loading="lazy">
        </div>
        <div class="free-card-body">
          <span class="free-card-badge">Interactive Map</span>
          <h3>500 Years of Mary Sightings</h3>
          <p>Explore National Geographic's map of Marian apparitions across half a millennium — Fatima, Lourdes, Guadalupe and more.</p>
          <span class="free-card-cta">Open the map →</span>
        </div>
      </a>

      <a href="/prayer-by-week-of-the-year/" class="free-card">
        <div class="free-card-image" style="background:linear-gradient(135deg,#f3ead6,#e7dcc7);display:flex;align-items:center;justify-content:center;">
          <svg width="80" height="80" viewBox="0 0 24 24" fill="none" stroke="var(--accent)" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round">
            <rect x="3" y="4" width="18" height="18" rx="2"/>
            <line x1="16" y1="2" x2="16" y2="6"/>
            <line x1="8" y1="2" x2="8" y2="6"/>
            <line x1="3" y1="10" x2="21" y2="10"/>
          </svg>
        </div>
        <div class="free-card-body">
          <span class="free-card-badge">Weekly Guide</span>
          <h3>Prayer by Week of the Year</h3>
          <p>One prayer for every week — a simple, sustainable rhythm of devotion mapped across the calendar.</p>
          <span class="free-card-cta">Find this week's prayer →</span>
        </div>
      </a>
    </div>
  </div>
</section>

<!-- ── Recent prayers ─────────────────────────────────────────── -->
<section class="section">
  <div class="container">
    <p class="section-eyebrow">Recent</p>
    <h2 class="section-title">From the Book of Prayers</h2>

    <?php if (!$recent): ?>
      <p style="text-align:center;color:var(--ink-soft);">
        No posts yet. <a href="/admin/">Create the first one →</a>
      </p>
    <?php else: ?>
      <div class="post-grid">
        <?php foreach ($recent as $p): ?>
          <a href="<?= htmlspecialchars(pt_post_url($p)) ?>" class="post-card">
            <?php if (!empty($p['featured_image'])): ?>
              <div class="post-card-image">
                <img src="<?= htmlspecialchars($p['featured_image']) ?>" alt="<?= htmlspecialchars($p['title']) ?>" loading="lazy">
              </div>
            <?php endif; ?>
            <div class="post-card-body">
              <div class="post-card-meta"><?= htmlspecialchars(pt_format_date($p['date'] ?? '')) ?></div>
              <h3 class="post-card-title"><?= htmlspecialchars($p['title']) ?></h3>
              <p class="post-card-excerpt"><?= htmlspecialchars($p['excerpt'] ?? pt_excerpt($p['content_html'] ?? '', 160)) ?></p>
              <?php if (!empty($p['tags'])): ?>
                <div class="post-card-tags">
                  <?php foreach (array_slice($p['tags'], 0, 3) as $t): ?>
                    <span class="tag-chip"><?= htmlspecialchars($t) ?></span>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
            </div>
          </a>
        <?php endforeach; ?>
      </div>
      <p style="text-align:center;margin-top:2rem;">
        <a href="/prayer/" class="btn btn-outline">Browse all prayers →</a>
      </p>
    <?php endif; ?>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>

<script>
  // Lightweight in-page search across all posts. Builds a static index at
  // page load; filters as the user types. Click to navigate.
  (function () {
    var INDEX = <?= json_encode($searchIndex, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
    var input = document.getElementById('home-search-input');
    var box   = document.getElementById('home-search-results');
    if (!input || !box) return;

    // Lowercased haystack per row
    INDEX.forEach(function (r) {
      r._hay = (r.title + ' ' + r.excerpt + ' ' + (r.tags || []).join(' ')).toLowerCase();
    });

    function render(q) {
      q = q.trim().toLowerCase();
      if (q === '') { box.hidden = true; box.innerHTML = ''; return; }
      var matches = INDEX.filter(function (r) { return r._hay.indexOf(q) !== -1; }).slice(0, 8);
      if (!matches.length) {
        box.innerHTML = '<div class="home-search-empty">No prayers match "' + escapeHtml(q) + '". Try a saint, novena name, or theme.</div>';
        box.hidden = false;
        return;
      }
      box.innerHTML = matches.map(function (r) {
        return '<a class="home-search-row" href="' + r.url + '">' +
                  '<strong>' + highlight(r.title, q) + '</strong>' +
                  (r.excerpt ? '<small>' + highlight(truncate(r.excerpt, 110), q) + '</small>' : '') +
                '</a>';
      }).join('');
      box.hidden = false;
    }

    function escapeHtml(s) { return s.replace(/[&<>"']/g, function (c) { return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'})[c]; }); }
    function truncate(s, n) { return s.length > n ? s.slice(0, n) + '…' : s; }
    function highlight(s, q) {
      s = escapeHtml(s);
      if (!q) return s;
      var re = new RegExp('(' + q.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + ')', 'ig');
      return s.replace(re, '<mark>$1</mark>');
    }

    input.addEventListener('input', function () { render(input.value); });
    input.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') { input.value = ''; render(''); }
      if (e.key === 'Enter') {
        var first = box.querySelector('.home-search-row');
        if (first) { window.location = first.getAttribute('href'); }
      }
    });
    document.addEventListener('click', function (e) {
      if (!box.contains(e.target) && e.target !== input) { box.hidden = true; }
    });
    input.addEventListener('focus', function () { if (input.value.trim() !== '') render(input.value); });
  })();
</script>
</body>
</html>
