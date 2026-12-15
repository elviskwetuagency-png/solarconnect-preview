// Runs on solarconnectkenya.com: writes a one-off export package to uploads.
$key = 'sck-export-' . wp_generate_password(20, false, false);
$up = wp_upload_dir();
$dir = trailingslashit($up['basedir']) . $key;
wp_mkdir_p($dir);
file_put_contents($dir . '/index.html', '');
$url = function ($id) { $u = $id ? wp_get_attachment_url($id) : ''; return $u ?: ''; };
$img = function ($id) use ($url) { if (!$id) return null; return ['url' => $url($id), 'alt' => get_post_meta($id, '_wp_attachment_image_alt', true), 'title' => get_the_title($id), 'src_id' => (int) $id]; };
$skip = ['_edit_lock','_edit_last','_wp_old_slug','_wp_old_date','_thumbnail_id','_product_image_gallery','_wc_review_count','_wc_rating_count','_wc_average_rating','total_sales','_transient','_litespeed'];
$meta = function ($id) use ($skip) {
    $out = [];
    foreach (get_post_meta($id) as $k => $v) {
        foreach ($skip as $s) if (strpos($k, $s) === 0) continue 2;
        $out[$k] = maybe_unserialize($v[0]);
    }
    return $out;
};
$data = ['source' => home_url(), 'made' => current_time('mysql')];
// taxonomies
foreach (['product_cat', 'product_tag', 'category', 'post_tag'] as $tax) {
    foreach (get_terms(['taxonomy' => $tax, 'hide_empty' => false]) as $t) {
        $p = $t->parent ? get_term($t->parent, $tax) : null;
        $tm = [];
        foreach (get_term_meta($t->term_id) as $k => $v) $tm[$k] = maybe_unserialize($v[0]);
        $data['terms'][$tax][] = ['name' => $t->name, 'slug' => $t->slug, 'description' => $t->description, 'parent' => $p ? $p->slug : '', 'meta' => $tm, 'thumb' => $img(isset($tm['thumbnail_id']) ? (int) $tm['thumbnail_id'] : 0)];
    }
}
// posts of each type
$types = ['product' => 'publish', 'sck_project' => 'publish', 'post' => 'publish', 'page' => 'publish'];
foreach ($types as $type => $st) {
    foreach (get_posts(['post_type' => $type, 'post_status' => $st, 'numberposts' => -1, 'orderby' => 'ID', 'order' => 'ASC']) as $p) {
        $m = $meta($p->ID);
        $gal = [];
        foreach (array_filter(explode(',', (string) get_post_meta($p->ID, '_product_image_gallery', true))) as $g) $gal[] = $img((int) $g);
        if ($type === 'sck_project') foreach (array_filter(explode(',', (string) get_post_meta($p->ID, '_sck_p_gallery', true))) as $g) $gal[] = $img((int) $g);
        $terms = [];
        foreach (get_object_taxonomies($type) as $tx) { $s = wp_get_object_terms($p->ID, $tx, ['fields' => 'slugs']); if ($s && !is_wp_error($s)) $terms[$tx] = $s; }
        $data['posts'][$type][] = [
            'src_id' => $p->ID, 'title' => $p->post_title, 'slug' => $p->post_name, 'content' => $p->post_content, 'excerpt' => $p->post_excerpt,
            'date' => $p->post_date, 'menu_order' => $p->menu_order, 'parent' => $p->post_parent ? get_post_field('post_name', $p->post_parent) : '',
            'template' => get_page_template_slug($p->ID), 'meta' => $m, 'terms' => $terms,
            'thumb' => $img(get_post_thumbnail_id($p->ID)), 'gallery' => $gal,
        ];
    }
}
// attachments referenced by ID inside the theme (About slideshow etc.)
foreach ([4773, 4774, 4777, 4790] as $a) $data['theme_atts'][$a] = $img($a);
$data['site_icon'] = $img((int) get_option('site_icon'));
$data['custom_logo'] = $img((int) get_theme_mod('custom_logo'));
$data['theme_mods'] = get_theme_mods();
$data['front'] = get_post_field('post_name', get_option('page_on_front'));
$data['posts_page'] = get_post_field('post_name', get_option('page_for_posts'));
$opts = ['woocommerce_currency','woocommerce_currency_pos','woocommerce_price_thousand_sep','woocommerce_price_decimal_sep','woocommerce_price_num_decimals','woocommerce_default_country','woocommerce_allowed_countries','woocommerce_specific_allowed_countries','woocommerce_ship_to_countries','woocommerce_specific_ship_to_countries','woocommerce_calc_taxes','woocommerce_enable_guest_checkout','woocommerce_enable_checkout_login_reminder','woocommerce_enable_signup_and_login_from_checkout','woocommerce_enable_myaccount_registration','woocommerce_manage_stock','woocommerce_hide_out_of_stock_items','woocommerce_cod_settings','woocommerce_bacs_settings','woocommerce_cheque_settings','woocommerce_enable_reviews','woocommerce_weight_unit','woocommerce_dimension_unit','woocommerce_coming_soon','woocommerce_store_pages_only','woocommerce_enable_coupons','woocommerce_ship_to_destination','woocommerce_email_footer_text','woocommerce_email_base_color','woocommerce_email_header_image','rank-math-options-general','rank-math-options-titles','rank-math-options-sitemap','timezone_string','gmt_offset','date_format','time_format','blogdescription','posts_per_page'];
foreach ($opts as $o) $data['options'][$o] = get_option($o);
file_put_contents($dir . '/data.json', wp_json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
// theme zip
$zip = new ZipArchive();
$zip->open($dir . '/theme.zip', ZipArchive::CREATE | ZipArchive::OVERWRITE);
$root = get_stylesheet_directory();
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
foreach ($it as $f) { $rel = substr($f->getPathname(), strlen($root) + 1); if (strpos($rel, '.git') === 0) continue; $zip->addFile($f->getPathname(), 'solarconnect/' . $rel); }
$zip->close();
$c = [];
foreach ($data['posts'] as $t => $l) $c[$t] = count($l);
return ['base' => trailingslashit($up['baseurl']) . $key . '/', 'dir' => $dir, 'counts' => $c, 'terms' => array_map('count', $data['terms']), 'json_kb' => round(filesize($dir . '/data.json') / 1024), 'zip_kb' => round(filesize($dir . '/theme.zip') / 1024)];
