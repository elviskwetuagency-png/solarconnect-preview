// Mombasa site, step B: copy images from the main site in batches (safe to run repeatedly).
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';
$start = microtime(true);
$d = get_transient('sck_import_data');
if (!$d) {
    $d = json_decode(wp_remote_retrieve_body(wp_remote_get('EXPORT_BASE_URL/data.json', ['timeout' => 60])), true);
    if (!$d) return ['error' => 'export not readable'];
    set_transient('sck_import_data', $d, DAY_IN_SECONDS);
}
$map = get_option('sck_import_map', []);
$att = get_option('sck_import_att', []);
$get = function ($img, $parent = 0) use (&$att) {
    if (!$img || empty($img['url'])) return 0;
    $k = (string) $img['src_id'];
    if (!empty($att[$k]) && get_post($att[$k])) return (int) $att[$k];
    $tmp = download_url($img['url'], 120);
    if (is_wp_error($tmp)) return 0;
    $file = ['name' => basename(parse_url($img['url'], PHP_URL_PATH)), 'tmp_name' => $tmp];
    $id = media_handle_sideload($file, $parent, $img['title'] ?: null);
    if (is_wp_error($id)) { @unlink($tmp); return 0; }
    if (!empty($img['alt'])) update_post_meta($id, '_wp_attachment_image_alt', $img['alt']);
    $att[$k] = (int) $id;
    return (int) $id;
};
$done = 0; $left = 0;
$budget = 40;
// featured images and galleries
foreach (['product', 'sck_project', 'post', 'page'] as $type) {
    foreach ($d['posts'][$type] ?? [] as $p) {
        $id = $map[$p['src_id']] ?? 0;
        if (!$id) continue;
        if ($p['thumb'] && !get_post_thumbnail_id($id)) {
            if (microtime(true) - $start > $budget) { $left++; continue; }
            $a = $get($p['thumb'], $id); if ($a) { set_post_thumbnail($id, $a); $done++; }
        }
        if ($p['gallery']) {
            $key = $type === 'product' ? '_product_image_gallery' : '_sck_p_gallery';
            if (get_post_meta($id, $key, true)) continue;
            if (microtime(true) - $start > $budget) { $left++; continue; }
            $ids = [];
            foreach ($p['gallery'] as $g) { $a = $get($g, $id); if ($a) $ids[] = $a; }
            if ($ids) { update_post_meta($id, $key, implode(',', $ids)); $done++; }
        }
    }
}
// category thumbnails
foreach ($d['terms']['product_cat'] ?? [] as $t) {
    if (!$t['thumb']) continue;
    $term = get_term_by('slug', $t['slug'], 'product_cat');
    if (!$term || get_term_meta($term->term_id, 'thumbnail_id', true)) continue;
    if (microtime(true) - $start > $budget) { $left++; continue; }
    $a = $get($t['thumb']); if ($a) { update_term_meta($term->term_id, 'thumbnail_id', $a); $done++; }
}
// images the theme refers to by ID, site icon and logo
foreach ($d['theme_atts'] ?? [] as $src => $img) {
    if (!empty($att[(string) $src])) continue;
    if (microtime(true) - $start > $budget) { $left++; continue; }
    if ($get($img)) $done++;
}
if (!empty($d['site_icon']) && !get_option('site_icon')) { $a = $get($d['site_icon']); if ($a) update_option('site_icon', $a); }
update_option('sck_import_att', $att, false);
return ['done_this_run' => $done, 'still_to_do' => $left, 'attachments' => count($att), 'seconds' => round(microtime(true) - $start, 1)];
