<?php
/**
 * Product SEO helpers.
 *
 * %sck_price% in a Rank Math title or description prints the product's
 * live price as "KSh 565,000", so search snippets lead with the real price
 * and never go stale when the price changes in WooCommerce.
 */
function sck_price_label($post_id = 0) {
    $post_id = $post_id ?: get_queried_object_id();
    if (!$post_id || get_post_type($post_id) !== 'product' || !function_exists('wc_get_product')) return '';
    $p = wc_get_product($post_id);
    if (!$p) return '';
    $price = $p->is_type('variable') ? $p->get_variation_price('min') : $p->get_price();
    return $price !== '' && (float) $price > 0 ? 'KSh ' . number_format((float) $price) : '';
}

add_action('rank_math/vars/register_extra_replacements', function () {
    if (!function_exists('rank_math_register_var_replacement')) return;
    rank_math_register_var_replacement('sck_price', [
        'name'        => 'Product price (KSh)',
        'description' => 'Live product price, e.g. KSh 565,000',
        'variable'    => 'sck_price',
        'example'     => 'KSh 565,000',
    ], function () { return sck_price_label(); });
});

/**
 * Complete system packages: a short FAQ under the product details, with
 * matching FAQPage structured data (same text, so they can't drift).
 */
function sck_package_faqs($product) {
    $name = $product->get_name();
    $loc_n = function_exists('sck_branch_page_url') ? sck_branch_page_url('nairobi') : '';
    $loc_w = function_exists('sck_branch_page_url') ? sck_branch_page_url('watamu') : '';
    return [
        ['Is installation included in the price?', 'Yes. The ' . $name . ' price includes the panels, inverter, battery, mounting and wiring accessories, transport and installation by our team.', ''],
        ['Do I pay online when I order?', 'No. Nothing is charged at checkout. We call or WhatsApp you to confirm stock, delivery and the installation date, then send M-Pesa or bank payment details.', ''],
        ['Where do you install?', 'We install from our Nairobi branch on Lusaka Road and our Watamu branch in Kilifi County. Send us your location and we will confirm the installation date and any travel cost.',
            ($loc_n && $loc_w) ? 'See <a href="' . esc_url($loc_n) . '">solar installation in Nairobi</a> and <a href="' . esc_url($loc_w) . '">solar installation in Watamu and Kilifi</a>.' : ''],
        ['Can I add more panels or batteries later?', 'Usually yes. Tell us your plans when you order and we will check the inverter limits so the system can grow with your needs.', ''],
        ['Is this the right size for my home?', 'Send us your appliance list and how long your outages usually last, and we will confirm whether this package fits or recommend a better size.',
            'Our guide to <a href="' . esc_url(home_url('/blog/solar-system-price-kenya/')) . '">solar system prices in Kenya</a> compares every package.'],
    ];
}

function sck_is_package($product) {
    return $product && has_term('solar-system-packages', 'product_cat', $product->get_id());
}

add_action('woocommerce_after_single_product_summary', function () {
    global $product;
    if (!sck_is_package($product)) return;
    echo '<section class="pk-faq" aria-labelledby="pk-faq-h"><h2 id="pk-faq-h">Questions about this system</h2><div class="pk-faq-list">';
    foreach (sck_package_faqs($product) as $f) {
        echo '<details class="pk-fq"><summary>' . esc_html($f[0]) . '<span class="pk-sign" aria-hidden="true"></span></summary><div class="pk-a"><p>' . esc_html($f[1]) . ($f[2] ? ' ' . wp_kses($f[2], ['a' => ['href' => []]]) : '') . '</p></div></details>';
    }
    echo '</div></section>';
}, 12);

add_action('wp_head', function () {
    if (!function_exists('is_product') || !is_product()) return;
    $product = wc_get_product(get_queried_object_id());
    if (!sck_is_package($product)) return;
    $items = array_map(function ($f) {
        return ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1] . ($f[2] ? ' ' . wp_strip_all_tags($f[2]) : '')]];
    }, sck_package_faqs($product));
    echo '<script type="application/ld+json">' . wp_json_encode(['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $items], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "</script>\n";
}, 31);
