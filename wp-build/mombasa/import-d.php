// Step D: Mombasa-specific finishing.
$o = [];
$map = get_option('sck_import_map', []);
$att = get_option('sck_import_att', []);
// 1. Search engines: copied pages point to the main site; home, about and contact stay as this site's own.
$mu = WPMU_PLUGIN_DIR;
wp_mkdir_p($mu);
$code = <<<'PHP'
<?php
/**
 * Plugin Name: Solar Connect Mombasa
 * Description: Pages copied from solarconnectkenya.com tell search engines the main site is the original (canonical). Home, About and Contact stay as this site's own pages.
 */
add_filter('rank_math/frontend/canonical', function ($c) {
    if (!$c || is_front_page() || is_page(['about-us', 'contact-us'])) return $c;
    return str_replace(home_url('/'), 'https://solarconnectkenya.com/', $c);
}, 20);
PHP;
file_put_contents($mu . '/sck-mombasa.php', $code);
$o['mu_plugin'] = file_exists($mu . '/sck-mombasa.php');

// 2. Home page SEO for the coast (Watamu branch, main contacts).
$front = (int) get_option('page_on_front');
if ($front) {
    update_post_meta($front, 'rank_math_title', 'Solar Connect Kenya Mombasa | Solar Installers on the Coast');
    update_post_meta($front, 'rank_math_description', 'Solar panels, inverters, lithium batteries and installation for Mombasa, Watamu, Malindi and Kilifi. Coast branch in Watamu. Call or WhatsApp 0706 636 447.');
    update_post_meta($front, 'rank_math_focus_keyword', 'solar Mombasa,solar installers Mombasa,solar company Mombasa');
}
$c = get_page_by_path('contact-us');
if ($c) {
    update_post_meta($c->ID, 'rank_math_title', 'Contact Solar Connect Kenya Mombasa | Watamu Branch');
    update_post_meta($c->ID, 'rank_math_description', 'Visit our coast branch in Watamu, Kilifi County, or call and WhatsApp 0706 636 447 for solar quotes in Mombasa, Malindi and Kilifi.');
}
update_option('blogdescription', 'Solar panels, inverters, batteries and installation for Mombasa and the Kenyan coast');

// 3. Theme: About slideshow images referenced by ID on the main site.
$fp = get_theme_root() . '/solarconnect/front-page.php';
$src = file_get_contents($fp);
$n = 0;
foreach ([4774, 4777, 4773, 4790] as $old) {
    if (!empty($att[(string) $old])) { $src = preg_replace('/\$sck_att\(' . $old . '\b/', '$sck_att(' . (int) $att[(string) $old], $src, -1, $cnt); $n += $cnt; }
}
if ($n) file_put_contents($fp, $src);
$o['theme_ids_fixed'] = $n;

// 4. Projects: equipment links pointed at main-site product IDs.
foreach (get_posts(['post_type' => 'sck_project', 'numberposts' => -1]) as $p) {
    $e = get_post_meta($p->ID, '_sck_p_equipment', true);
    if (!$e) continue;
    $new = implode(',', array_filter(array_map(function ($x) use ($map) { $x = (int) trim($x); return $map[$x] ?? 0; }, explode(',', (string) $e))));
    update_post_meta($p->ID, '_sck_p_equipment', $new);
    $o['equipment'][] = $p->post_name . ': ' . $e . ' -> ' . $new;
}
if (function_exists('litespeed_purge_all')) do_action('litespeed_purge_all');
return $o;
