<?php
/**
 * Permanent (301) redirects from the previous Solar Connect website.
 *
 * The old site (a custom app) used addresses such as /public/home,
 * /public/product/<slug>, /product/c/<category>, /products, /get/cart and
 * /user/orders. Google still holds some of them, and old links and
 * bookmarks point at them, so each is sent to its matching page here.
 *
 * Runs only when WordPress would otherwise show "page not found", so it
 * never overrides a real page. /login is the one exception: WordPress
 * would send it to the admin login screen, so customers go to My account.
 */

/** Old category slug => new product category slug (or a full path). */
function sck_old_category_map() {
    return [
        'solar-inverters'             => 'hybrid-solar-inverters',
        'hybrid-solar-inverters'      => 'hybrid-solar-inverters',
        'off-grid-solar-inverters'    => 'off-grid-solar-inverters',
        'inverter-chargers'           => 'inverter-chargers',
        'grid-tie-inverters'          => 'grid-tie-inverters',
        'sunverter'                   => 'inverter-chargers',
        'solar-charger-controllers'   => 'mppt-charge-controller',
        'solar-charge-controllers'    => 'mppt-charge-controller',
        'mppt-charge-controller'      => 'mppt-charge-controller',
        'pwm-charge-controller'       => 'mppt-charge-controller',
        'solar-batteries'             => 'lithium-batteries',
        'lithium-batteries'           => 'lithium-batteries',
        'solar-gel-batteries'         => 'solar-gel-batteries',
        'tubular-battery'             => 'solar-gel-batteries',
        'solar-panel'                 => 'monocrystalline',
        'solar-panels'                => 'monocrystalline',
        'monocrystalline'             => 'monocrystalline',
        'polycrystalline-solar-panel' => 'monocrystalline',
        'solar-water-heaters'         => 'pressurized-systems',
        'pressurized-systems'         => 'pressurized-systems',
        'low-pressure-systems'        => 'pressurized-systems',
        'solar-outdoor-lights'        => 'solar-flood-light',
        'solar-flood-light'           => 'solar-flood-light',
        'solar-street-lights'         => 'solar-flood-light',
        'full-system-packages'        => 'solar-system-packages',
        'solar-system-packages'       => 'solar-system-packages',
        'portable-power-stations'     => 'portable-power-stations',
    ];
}

/** Old fixed addresses (without /public, no trailing slash) => new path. */
function sck_old_path_map() {
    return [
        ''            => '/',
        'home'        => '/',
        'index'       => '/',
        'index.php'   => '/',
        'products'    => '/shop/',
        'product'     => '/shop/',
        'shop'        => '/shop/',
        'get/cart'    => '/cart/',
        'cart'        => '/cart/',
        'checkout'    => '/checkout/',
        'user/orders' => '/my-account/orders/',
        'user'        => '/my-account/',
        'register'    => '/my-account/',
        'login'       => '/my-account/',
        'about'       => '/about-us/',
        'about-us'    => '/about-us/',
        'contact'     => '/contact-us/',
        'contact-us'  => '/contact-us/',
        'services'    => '/solutions/',
        'solutions'   => '/solutions/',
        'projects'    => '/projects/',
        'blog'        => '/blog/',
        'faq'         => '/faqs/',
        'faqs'        => '/faqs/',
    ];
}

/** Closest published product to an old slug, or 0. Slug list cached for a day. */
function sck_closest_product($old_slug) {
    $slugs = get_transient('sck_product_slugs');
    if (!is_array($slugs)) {
        global $wpdb;
        $slugs = $wpdb->get_col("SELECT post_name FROM {$wpdb->posts} WHERE post_type = 'product' AND post_status = 'publish'");
        set_transient('sck_product_slugs', $slugs, DAY_IN_SECONDS);
    }
    $norm = function ($s) { return preg_replace('/[^a-z0-9]/', '', strtolower($s)); };
    $want = $norm($old_slug);
    $best = ''; $best_score = 0;
    foreach ($slugs as $s) {
        similar_text($want, $norm($s), $pct);
        if ($pct > $best_score) { $best_score = $pct; $best = $s; }
    }
    if ($best_score < 75) return 0;
    $p = get_page_by_path($best, OBJECT, 'product');
    return $p ? $p->ID : 0;
}

/** Work out the new URL for an old path (no leading/trailing slash), or ''. */
function sck_old_url_target($path) {
    $path = trim(strtolower(rawurldecode($path)), '/');
    if (strpos($path, 'public/') === 0 || $path === 'public') $path = trim(substr($path, 6), '/');

    $fixed = sck_old_path_map();
    if (isset($fixed[$path])) return home_url($fixed[$path]);

    // Old category pages: product/c/<slug> (also /category/<slug>, /products/<slug>)
    if (preg_match('#^(?:product/c|category|products|product-category)/([a-z0-9-]+)#', $path, $m)) {
        $map = sck_old_category_map();
        $slug = isset($map[$m[1]]) ? $map[$m[1]] : $m[1];
        $term = get_term_by('slug', $slug, 'product_cat');
        return ($term && !is_wp_error($term)) ? get_term_link($term) : wc_get_page_permalink('shop');
    }

    // Old product pages: product/<slug>
    if (preg_match('#^product/([a-z0-9-]+)$#', $path, $m)) {
        $p = get_page_by_path($m[1], OBJECT, 'product');
        if ($p && $p->post_status === 'publish') return get_permalink($p);
        $id = sck_closest_product($m[1]);
        if ($id) return get_permalink($id);
        $words = trim(preg_replace('/[^a-z0-9]+/', ' ', $m[1]));
        return add_query_arg(['s' => $words, 'post_type' => 'product'], home_url('/'));
    }

    // Old solution pages without the trailing slash or under /public
    if (preg_match('#^solutions/([a-z0-9-]+)$#', $path, $m) && function_exists('sck_solutions') && isset(sck_solutions()[$m[1]])) {
        return sck_solution_url($m[1]);
    }
    return '';
}

/* /login: customers, not the admin screen (runs before WordPress's own /login shortcut). */
add_action('template_redirect', function () {
    $path = trim((string) wp_parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
    if (in_array(strtolower($path), ['login', 'public/login'], true) && !is_user_logged_in()) {
        wp_safe_redirect(wc_get_page_permalink('myaccount'), 301, 'Solar Connect old-site redirect');
        exit;
    }
}, 1);

/* Everything else: only when the address would otherwise be a 404. */
add_action('template_redirect', function () {
    if (!is_404()) return;
    $path = (string) wp_parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
    $target = sck_old_url_target($path);
    if (!$target) return;
    // never loop back to the same address
    if (untrailingslashit($target) === untrailingslashit(home_url($path))) return;
    wp_safe_redirect($target, 301, 'Solar Connect old-site redirect');
    exit;
}, 2);

/* Refresh the product list used for matching whenever products change. */
add_action('save_post_product', function () { delete_transient('sck_product_slugs'); });
add_action('trashed_post', function ($id) { if (get_post_type($id) === 'product') delete_transient('sck_product_slugs'); });
