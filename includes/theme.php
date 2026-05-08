<?php
// Theme tokens, returned as a <style> tag so any page can opt in.
// Lets the admin override colors later via settings.json without rebuilds.

function site_theme_style_tag(): string {
  // Defaults: warm parchment + deep burgundy + serif. Catholic minimal.
  return <<<'HTML'
<style>
:root {
  --paper:    #fbf7ee;
  --ink:      #1f1a16;
  --ink-soft: #5a4e44;
  --rule:     #e7dcc7;
  --accent:   #7a1f2b;   /* deep burgundy */
  --accent-2: #b48a3c;   /* warm gold */
  --link:     #7a1f2b;
  --link-hover: #531621;
  --max:      72rem;
  --serif:    'Cormorant Garamond', Georgia, 'Times New Roman', Times, serif;
  --sans:     -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
}
</style>
HTML;
}
