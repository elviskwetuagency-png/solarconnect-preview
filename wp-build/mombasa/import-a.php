// Mombasa site, step A: activate plugins + theme, copy settings, create terms and content (no images yet).
require_once ABSPATH . 'wp-admin/includes/plugin.php';
$o = [];
$src = 'EXPORT_BASE_URL/data.json';
$r = wp_remote_get($src, ['timeout' => 60]);
$d = json_decode(wp_remote_retrieve_body($r), true);
if (!$d || empty($d['posts'])) return ['error' => 'export not readable', 'code' => wp_remote_retrieve_response_code($r)];

foreach (['woocommerce/woocommerce.php', 'seo-by-rank-math/rank-math.php', 'litespeed-cache/litespeed-cache.php'] as $pl) {
    $res = activate_plugin($pl, '', false, true);
    $o['activate'][$pl] = is_wp_error($res) ? $res->get_error_message() : 'ok';
}
if (class_exists('WC_Install')) { WC_Install::install(); $o['wc_install'] = 'ok'; }
switch_theme('solarconnect');
$o['theme'] = get_stylesheet();

$main = 'https://solarconnectkenya.com';
$here = home_url();
$fix = function ($s) use ($main, $here) {
    if (!is_string($s)) return $s;
    return str_replace([$main . '/', 'https://www.solarconnectkenya.com/'], [$here . '/', $here . '/'], $s);
};

foreach ($d['options'] as $k => $v) {
    if ($v === false) continue;
    if (strpos($k, 'rank-math-options') === 0 && is_array($v)) {
        array_walk_recursive($v, function (&$x) use ($fix) { $x = $fix($x); });
    }
    update_option($k, $v);
}
update_option('blogname', 'Solar Connect Kenya Mombasa');
update_option('woocommerce_coming_soon', 'no');

// terms
$tmap = [];
foreach ($d['terms'] as $tax => $list) {
    if (!taxonomy_exists($tax)) { $o['missing_tax'][] = $tax; continue; }
    foreach ([0, 1] as $pass) {
        foreach ($list as $t) {
            if (($pass === 0) !== ($t['parent'] === '')) continue;
            $ex = get_term_by('slug', $t['slug'], $tax);
            $args = ['slug' => $t['slug'], 'description' => $t['description']];
            if ($t['parent']) { $pt = get_term_by('slug', $t['parent'], $tax); if ($pt) $args['parent'] = $pt->term_id; }
            if ($ex) { wp_update_term($ex->term_id, $tax, $args + ['name' => $t['name']]); $tid = $ex->term_id; }
            else { $res = wp_insert_term($t['name'], $tax, $args); if (is_wp_error($res)) { $o['term_err'][] = $t['slug'] . ': ' . $res->get_error_message(); continue; } $tid = $res['term_id']; }
            foreach ($t['meta'] as $mk => $mv) { if ($mk === 'thumbnail_id') continue; update_term_meta($tid, $mk, $mv); }
            $tmap[$tax][$t['slug']] = $tid;
        }
    }
}
$o['terms'] = array_map('count', $tmap);

// posts: pages first (parents), then the rest
$map = get_option('sck_import_map', []);
$order = ['page', 'sck_project', 'post', 'product'];
foreach ($order as $type) {
    if (!post_type_exists($type) || empty($d['posts'][$type])) { $o['skip_type'][] = $type; continue; }
    $list = $d['posts'][$type];
    if ($type === 'page') usort($list, function ($a, $b) { return ($a['parent'] !== '') <=> ($b['parent'] !== ''); });
    foreach ($list as $p) {
        $ex = get_page_by_path($p['parent'] ? $p['parent'] . '/' . $p['slug'] : $p['slug'], OBJECT, $type);
        if ($type === 'page' && in_array($p['slug'], ['cart', 'checkout', 'my-account', 'shop'], true)) {
            // WooCommerce made its own; reuse it.
            $wc = ['cart' => 'woocommerce_cart_page_id', 'checkout' => 'woocommerce_checkout_page_id', 'my-account' => 'woocommerce_myaccount_page_id', 'shop' => 'woocommerce_shop_page_id'][$p['slug']];
            $wid = (int) get_option($wc);
            if ($wid && get_post($wid)) { wp_update_post(['ID' => $wid, 'post_name' => $p['slug'], 'post_title' => $p['title'], 'post_content' => $p['content'], 'post_status' => 'publish']); $map[$p['src_id']] = $wid; continue; }
        }
        $args = [
            'post_type' => $type, 'post_status' => 'publish', 'post_title' => $p['title'], 'post_name' => $p['slug'],
            'post_content' => $fix($p['content']), 'post_excerpt' => $fix($p['excerpt']), 'post_date' => $p['date'], 'menu_order' => $p['menu_order'],
            'comment_status' => 'closed', 'ping_status' => 'closed',
        ];
        if ($p['parent']) { $pp = get_page_by_path($p['parent'], OBJECT, $type); if ($pp) $args['post_parent'] = $pp->ID; }
        if ($ex) { $args['ID'] = $ex->ID; $id = wp_update_post($args, true); } else { $id = wp_insert_post($args, true); }
        if (is_wp_error($id)) { $o['post_err'][] = $type . ' ' . $p['slug'] . ': ' . $id->get_error_message(); continue; }
        foreach ($p['meta'] as $mk => $mv) {
            if ($mk === '_sck_p_gallery') continue;
            if (is_string($mv)) $mv = $fix($mv);
            update_post_meta($id, $mk, $mv);
        }
        if ($p['template']) update_post_meta($id, '_wp_page_template', $p['template']);
        foreach ($p['terms'] as $tx => $slugs) { if (taxonomy_exists($tx)) wp_set_object_terms($id, $slugs, $tx); }
        $map[$p['src_id']] = $id;
        $o['made'][$type] = ($o['made'][$type] ?? 0) + 1;
    }
}
update_option('sck_import_map', $map, false);

// front page and posts page
$f = get_page_by_path($d['front']); $b = get_page_by_path($d['posts_page']);
if ($f) { update_option('show_on_front', 'page'); update_option('page_on_front', $f->ID); }
if ($b) update_option('page_for_posts', $b->ID);
update_option('permalink_structure', '/%postname%/');
flush_rewrite_rules(false);
if (function_exists('wc_delete_product_transients')) wc_delete_product_transients();
update_option('woocommerce_new_order_settings', array_merge((array) get_option('woocommerce_new_order_settings', []), ['enabled' => 'yes', 'recipient' => 'info@solarconnectkenya.com']));
update_option('woocommerce_email_from_name', 'Solar Connect Kenya');
update_option('woocommerce_email_from_address', 'info@solarconnectkenya.com');
foreach (get_posts(['post_type' => 'product', 'numberposts' => -1, 'fields' => 'ids']) as $pid) { $pr = wc_get_product($pid); if ($pr) $pr->save(); }
$o['products_now'] = (int) wp_count_posts('product')->publish;
return $o;
