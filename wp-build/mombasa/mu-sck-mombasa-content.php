<?php
/**
 * Plugin Name: Solar Connect Mombasa content
 * Description: Mombasa wording for the solution pages (intro line + local FAQs, which also feed their FAQ schema), a Mombasa block on the Solutions hub, and a Mombasa note under the shop and category product lists.
 */

function sck_mombasa_solution_extras() {
    return [
        'full-home-solar' => [
            'In Mombasa we plan every home system for heat, humidity and salt air, with corrosion-resistant rails and fixings and the inverter and battery kept somewhere cool and dry.',
            [
                ['How much is a full home solar system in Mombasa?', 'Complete installed home systems in our shop range from KSh 160,000 (1.5kVA) to KSh 565,000 (10kW with a 10kWh lithium battery). We confirm any travel cost for your part of Mombasa in the quote.'],
                ['Do you install home solar in Nyali, Bamburi and Diani?', 'Yes. Our coast team installs across Mombasa, including Nyali, Bamburi, Shanzu, Mtwapa, Likoni, Diani and Ukunda. Call or WhatsApp 0706 636 447.'],
            ],
        ],
        'power-backup' => [
            'For Mombasa homes and shops, we size the battery around how long your power usually goes off and the loads that matter most at the coast: fridges, fans, Wi-Fi and water pumps.',
            [
                ['How long will battery backup last during a power cut in Mombasa?', 'It depends on the battery size and what you run. As a guide, a 5kWh lithium battery runs a fridge, fans, lights and Wi-Fi (about 400W) for roughly 10 hours.'],
                ['Can I add solar panels to my backup system later?', 'Yes, if you start with a hybrid inverter. Tell us your plans and we will choose an inverter that can take panels later.'],
            ],
        ],
        'business-power-systems' => [
            'Along the coast that includes hotels, restaurants, Airbnbs and shops whose loads rise with the tourist season, so we size systems around peak occupancy as well as everyday use.',
            [
                ['Can a hotel or restaurant in Mombasa run on solar?', 'Yes. We size panels and batteries around peak occupancy, including kitchens, cold rooms, pumps and air conditioning, and keep the grid or a generator as a final backup.'],
                ['Do you visit business sites in Mombasa before quoting?', 'Yes. Our coast team visits business sites in Mombasa to check loads, roof space and wiring before we quote. Call 0706 636 447 to book a visit.'],
            ],
        ],
        'solar-water-heating' => [
            'In Mombasa, solar water heaters are popular with Airbnbs, guest houses and hotels, where hot water for guests is a daily cost.',
            [
                ['Which solar water heater suits a Mombasa Airbnb?', 'For a two or three-bedroom unit, a 200 litre pressurized system usually covers daily showers. Larger guest houses need 300 litres or more. Our shop lists Seven Stars systems from 150 to 300 litres.'],
                ['Does salt air affect solar water heaters?', 'Stainless steel tanks and quality fittings handle coastal air well. On coastal installs we also use corrosion-resistant mounting and check every plumbing joint.'],
            ],
        ],
        'outdoor-lighting' => [
            'Around Mombasa, solar security lights are a simple way to light compounds, gates, parking and beachside walkways without trenching or adding to the power bill.',
            [
                ['Do solar flood lights work in Mombasa during the rainy season?', 'Yes, but output drops on cloudy days. A light with a larger battery and panel keeps working longer, and we can advise on how many hours to expect.'],
                ['Can you install security lights for a compound in Mombasa?', 'Yes. We plan the layout, mounting height and number of lights, then supply and install them. Call 0706 636 447.'],
            ],
        ],
        'parts-and-accessories' => [
            'We deliver parts and accessories across Mombasa and match them to your existing inverter, battery and panels.',
            [
                ['Do you deliver solar parts in Mombasa?', 'Yes. We deliver panels, inverters, batteries and accessories across Mombasa and the coast, with installation available.'],
                ['Which mounting hardware lasts best at the coast?', 'Aluminium rails with stainless steel clamps and bolts resist salt-air corrosion far better than painted mild steel.'],
            ],
        ],
    ];
}

add_filter('sck_solutions', function ($all) {
    foreach (sck_mombasa_solution_extras() as $slug => $x) {
        if (empty($all[$slug])) continue;
        $all[$slug]['intro'] = trim($all[$slug]['intro']) . ' ' . $x[0];
        $all[$slug]['faqs'] = array_merge($x[1], $all[$slug]['faqs'] ?? []);
    }
    return $all;
});

function sck_mombasa_areas_html() {
    $areas = ['Mombasa Island', 'Nyali', 'Bamburi', 'Shanzu', 'Mtwapa', 'Likoni', 'Diani', 'Ukunda', 'Changamwe', 'Kilifi', 'Watamu', 'Malindi'];
    return '<ul class="mbsa-areas mbsa-areas--light">' . implode('', array_map(function ($a) { return '<li>' . esc_html($a) . '</li>'; }, $areas)) . '</ul>';
}

/** Solutions hub: a Mombasa section above the closing call to action. */
function sck_mombasa_hub_block() {
    return '<section class="wrap mbsa-band"><div class="mbsa-band-in rv"><div><span class="mono eyebrow">Solar solutions across Mombasa</span>'
        . '<h2 class="h2">One coast team for every kind of site.</h2>'
        . '<p>Homes in Nyali and Bamburi, villas in Diani, hotels and restaurants along the north coast, and shops in town: we size each system for how the site is used, then supply and install it with hardware chosen for salt air, heat and humidity.</p>'
        . sck_mombasa_areas_html()
        . '</div><div class="mbsa-band-cta"><a class="btn btn-ink" href="' . esc_url(home_url('/solar-installation-mombasa/')) . '">Solar installation in Mombasa</a><a class="btn btn-ghost" href="tel:+254706636447">Call 0706 636 447</a></div></div></section>';
}

/** Shop and category pages: Mombasa text under the products. */
add_action('woocommerce_after_shop_loop', function () {
    if (!(is_shop() || is_product_category() || is_product_tag())) return;
    $term = is_product_category() ? get_queried_object() : null;
    $what = $term ? strtolower($term->name) : 'solar panels, inverters, batteries and complete systems';
    echo '<section class="mbsa-shop"><h2>' . esc_html($term ? $term->name . ' in Mombasa' : 'Solar shop for Mombasa and the coast') . '</h2>'
        . '<p>Buy ' . esc_html($what) . ' with delivery across Mombasa, Nyali, Bamburi, Likoni and Diani, and installation by our coast team. Prices are in KSh, and nothing is charged online: we call or WhatsApp you to confirm stock, delivery and installation first.</p>'
        . '<p>Not sure what to choose? Send your appliance list to <a href="tel:+254706636447">0706 636 447</a> or see <a href="' . esc_url(home_url('/solar-installation-mombasa/')) . '">solar installation in Mombasa</a>.</p></section>';
}, 30);

/** Category search descriptions (when no hand-written one exists). */
add_filter('rank_math/frontend/description', function ($d) {
    if (function_exists('is_product_category') && is_product_category()) {
        $t = get_queried_object();
        if ($t && !get_term_meta($t->term_id, 'rank_math_description', true)) {
            return 'Buy ' . strtolower($t->name) . ' in Mombasa with prices in KSh, delivery across the coast and installation by our coast team. Call 0706 636 447.';
        }
    }
    return $d;
});

add_action('wp_head', function () { ?>
<style id="sck-coast-2">
.mbsa-areas--light li{border-color:var(--line-2);color:var(--ink-2)}
.mbsa-band{padding-block:clamp(56px,7vw,96px) 0}
.mbsa-band-in{display:grid;grid-template-columns:minmax(0,1.4fr) auto;gap:32px;align-items:end;background:var(--paper-2);border:1px solid var(--line);border-radius:var(--r-xl);padding:clamp(24px,4vw,48px)}
.mbsa-band-in>div:first-child{display:flex;flex-direction:column;gap:16px}
.mbsa-band-in p{color:var(--ink-2);font-size:17px;line-height:1.6;max-width:62ch}
.mbsa-band-cta{display:flex;flex-direction:column;gap:10px}
.mbsa-shop{clear:both;margin:56px 0 0;padding:clamp(22px,3vw,36px);background:var(--paper-2);border:1px solid var(--line);border-radius:var(--r-lg);display:flex;flex-direction:column;gap:12px}
.mbsa-shop h2{font-size:clamp(24px,2.4vw,32px);font-weight:400;letter-spacing:-.02em}
.mbsa-shop p{color:var(--ink-2);line-height:1.6;max-width:70ch}
.mbsa-shop a{text-decoration:underline;text-underline-offset:3px;color:var(--ink)}
@media (max-width:860px){.mbsa-band-in{grid-template-columns:minmax(0,1fr)}.mbsa-band-cta{flex-direction:row;flex-wrap:wrap}}
</style>
<?php }, 101);
