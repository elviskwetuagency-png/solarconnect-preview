// Step C: finish images in short, resumable batches (saves progress after every image).
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';
@set_time_limit(90);
add_filter('intermediate_image_sizes_advanced', function ($s) { return array_intersect_key($s, array_flip(['thumbnail', 'medium', 'large', 'woocommerce_thumbnail', 'woocommerce_single', 'woocommerce_gallery_thumbnail'])); });
$start = microtime(true);
$d = get_transient('sck_import_data');
if (!$d) return ['error' => 'import data expired'];
$map = get_option('sck_import_map', []);
$att = get_option('sck_import_att', []);
// rebuild the map from what already exists (the stalled run did not save it)
if (count($att) < 5) {
    foreach (get_posts(['post_type' => 'attachment', 'numberposts' => -1, 'post_status' => 'inherit']) as $a) {
        $f = basename(get_attached_file($a->ID));
        $att['file:' . preg_replace('/-\d+(\.\w+)$/', '$1', $f)] = $a->ID;
        $att['file:' . $f] = $a->ID;
    }
}
$get = function ($img, $parent = 0) use (&$att, $start) {
    if (!$img || empty($img['url'])) return 0;
    $k = (string) $img['src_id'];
    if (!empty($att[$k]) && get_post($att[$k])) return (int) $att[$k];
    $fk = 'file:' . basename(parse_url($img['url'], PHP_URL_PATH));
    if (!empty($att[$fk]) && get_post($att[$fk])) { $att[$k] = (int) $att[$fk]; return (int) $att[$fk]; }
    if (microtime(true) - $start > 25) return -1;
    $tmp = download_url($img['url'], 60);
    if (is_wp_error($tmp)) return 0;
    $id = media_handle_sideload(['name' => basename(parse_url($img['url'], PHP_URL_PATH)), 'tmp_name' => $tmp], $parent, $img['title'] ?: null);
    if (is_wp_error($id)) { @unlink($tmp); return 0; }
    if (!empty($img['alt'])) update_post_meta($id, '_wp_attachment_image_alt', $img['alt']);
    $att[$k] = (int) $id;
    update_option('sck_import_att', $att, false);
    return (int) $id;
};
$left = 0; $done = 0;
foreach (['product', 'sck_project', 'post', 'page'] as $type) {
    foreach ($d['posts'][$type] ?? [] as $p) {
        $id = $map[$p['src_id']] ?? 0; if (!$id) continue;
        if ($p['thumb'] && !get_post_thumbnail_id($id)) { $a = $get($p['thumb'], $id); if ($a > 0) { set_post_thumbnail($id, $a); $done++; } elseif ($a < 0) $left++; }
        if ($p['gallery']) {
            $key = $type === 'product' ? '_product_image_gallery' : '_sck_p_gallery';
            if (get_post_meta($id, $key, true)) continue;
            $ids = []; $stop = false;
            foreach ($p['gallery'] as $g) { $a = $get($g, $id); if ($a < 0) { $stop = true; break; } if ($a) $ids[] = $a; }
            if ($stop) { $left++; continue; }
            if ($ids) { update_post_meta($id, $key, implode(',', $ids)); $done++; }
        }
    }
}
foreach ($d['terms']['product_cat'] ?? [] as $t) {
    if (!$t['thumb']) continue;
    $term = get_term_by('slug', $t['slug'], 'product_cat');
    if (!$term || get_term_meta($term->term_id, 'thumbnail_id', true)) continue;
    $a = $get($t['thumb']); if ($a > 0) { update_term_meta($term->term_id, 'thumbnail_id', $a); $done++; } elseif ($a < 0) $left++;
}
foreach ($d['theme_atts'] ?? [] as $src => $img) { $a = $get($img); if ($a < 0) $left++; }
if (!empty($d['site_icon']) && !get_option('site_icon')) { $a = $get($d['site_icon']); if ($a > 0) update_option('site_icon', $a); }
update_option('sck_import_att', $att, false);
return ['done_this_run' => $done, 'still_to_do' => $left, 'seconds' => round(microtime(true) - $start, 1)];
