<?php
/**
 * Local SEO: the two branches as one source of truth.
 *
 * - sck_branches(): name, address, phone, opening hours and the Google
 *   Business Profile link for Nairobi and Watamu. These match the Google
 *   profiles exactly, so Google sees the same details everywhere.
 * - LocalBusiness JSON-LD for each branch on the homepage, Contact, About
 *   and the location pages.
 * - Location pages (template page-location.php): "Solar installation in
 *   Nairobi" and "Solar installation in Watamu and Kilifi", content from
 *   sck_locations() keyed by page slug.
 */

function sck_branches() {
    return [
        'nairobi' => [
            'label'    => 'Nairobi branch',
            'name'     => 'Solar Connect Kenya',
            'street'   => 'Lusaka Road',
            'town'     => 'Nairobi',
            'region'   => 'Nairobi County',
            'phone'    => '0706 636 447',
            'tel'      => '+254706636447',
            'maps'     => 'https://www.google.com/maps?cid=4791682234958792507',
            'embed'    => 'https://maps.google.com/maps?cid=4791682234958792507&output=embed',
            'geo'      => null,
            'page'     => 'solar-installation-nairobi',
            // [days, opens, closes]; days use schema.org names
            'hours'    => [
                [['Monday'], '07:00', '17:30'],
                [['Tuesday', 'Wednesday', 'Thursday', 'Friday'], '08:00', '17:30'],
                [['Saturday'], '08:00', '16:00'],
            ],
        ],
        'watamu' => [
            'label'    => 'Watamu branch',
            'name'     => 'Solar Connect Kenya',
            'street'   => 'Watamu',
            'town'     => 'Watamu',
            'region'   => 'Kilifi County',
            'phone'    => '0705 760 861',
            'tel'      => '+254705760861',
            'maps'     => 'https://www.google.com/maps?cid=16536222005458401761',
            'embed'    => 'https://maps.google.com/maps?cid=16536222005458401761&output=embed',
            'geo'      => [-3.3224125, 40.0127344],
            'page'     => 'solar-installation-watamu-kilifi',
            'hours'    => [
                [['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'], '09:00', '18:00'],
                [['Saturday'], '09:00', '13:00'],
            ],
        ],
    ];
}

function sck_branch($key) { $b = sck_branches(); return $b[$key] ?? null; }

/** "07:00" → "7am", "17:30" → "5:30pm". */
function sck_time_label($t) {
    [$h, $m] = array_map('intval', explode(':', $t));
    $suf = $h >= 12 ? 'pm' : 'am';
    $h12 = $h % 12 ?: 12;
    return $h12 . ($m ? ':' . sprintf('%02d', $m) : '') . $suf;
}

/** Opening hours as rows: [["Mon", "7am to 5:30pm"], …, ["Sun", "Closed"]]. */
function sck_branch_hours_rows($key) {
    $b = sck_branch($key); if (!$b) return [];
    $short = ['Monday' => 'Mon', 'Tuesday' => 'Tue', 'Wednesday' => 'Wed', 'Thursday' => 'Thu', 'Friday' => 'Fri', 'Saturday' => 'Sat', 'Sunday' => 'Sun'];
    $rows = []; $open = [];
    foreach ($b['hours'] as [$days, $o, $c]) {
        $label = count($days) > 1 ? $short[$days[0]] . ' to ' . $short[end($days)] : $short[$days[0]];
        $rows[] = [$label, sck_time_label($o) . ' to ' . sck_time_label($c)];
        $open = array_merge($open, $days);
    }
    $closed = array_values(array_diff(array_keys($short), $open));
    foreach ($closed as $d) $rows[] = [$short[$d], 'Closed'];
    return $rows;
}

/** One-line hours, e.g. "Mon to Fri 9am to 6pm · Sat 9am to 1pm · Sun closed". */
function sck_branch_hours_line($key) {
    return implode(' · ', array_map(function ($r) { return $r[0] . ' ' . ($r[1] === 'Closed' ? 'closed' : $r[1]); }, sck_branch_hours_rows($key)));
}

/** Hours as a small definition list. */
function sck_branch_hours_html($key, $class = 'sck-hours') {
    $h = '<dl class="' . esc_attr($class) . '">';
    foreach (sck_branch_hours_rows($key) as $r) $h .= '<div><dt>' . esc_html($r[0]) . '</dt><dd>' . esc_html($r[1]) . '</dd></div>';
    return $h . '</dl>';
}

/** Location page URL for a branch, or '' while that page isn't published. */
function sck_branch_page_url($key) {
    $b = sck_branch($key); if (!$b) return '';
    $p = get_page_by_path($b['page']);
    return ($p && $p->post_status === 'publish') ? get_permalink($p) : '';
}

/** LocalBusiness node for one branch. */
function sck_branch_schema($key) {
    $b = sck_branch($key);
    $url = sck_branch_page_url($key) ?: home_url('/');
    $node = [
        '@type'       => 'LocalBusiness',
        '@id'         => home_url('/#branch-' . $key),
        'name'        => $b['name'],
        'description' => 'Solar panels, inverters, batteries, solar water heaters and complete installed solar systems. ' . $b['label'] . ', ' . $b['town'] . '.',
        'url'         => $url,
        'telephone'   => $b['tel'],
        'image'       => get_stylesheet_directory_uri() . '/assets/img/home-rooftop.webp',
        'logo'        => get_stylesheet_directory_uri() . '/assets/img/sck-logo-dark-720.webp',
        'priceRange'  => 'KSh',
        'currenciesAccepted' => 'KES',
        'paymentAccepted' => 'M-Pesa, bank transfer',
        'address'     => ['@type' => 'PostalAddress', 'streetAddress' => $b['street'], 'addressLocality' => $b['town'], 'addressRegion' => $b['region'], 'addressCountry' => 'KE'],
        'hasMap'      => $b['maps'],
        'parentOrganization' => ['@id' => home_url('/#organization')],
        'openingHoursSpecification' => array_map(function ($h) {
            return ['@type' => 'OpeningHoursSpecification', 'dayOfWeek' => $h[0], 'opens' => $h[1], 'closes' => $h[2]];
        }, $b['hours']),
    ];
    if ($b['geo']) $node['geo'] = ['@type' => 'GeoCoordinates', 'latitude' => $b['geo'][0], 'longitude' => $b['geo'][1]];
    $loc = sck_location_for_branch($key);
    if ($loc) $node['areaServed'] = array_map(function ($a) { return ['@type' => 'Place', 'name' => $a]; }, $loc['areas']);
    return $node;
}

/** Location page data keyed by page slug. */
function sck_locations() {
    return [
        'solar-installation-nairobi' => [
            'branch'  => 'nairobi',
            'eyebrow' => 'Solar installation in Nairobi',
            'h1'      => 'Solar installers in Nairobi, from Lusaka Road to your roof.',
            'sub'     => 'Complete home, backup and business solar systems for Nairobi and the surrounding counties, sized around your appliances and installed by our own team.',
            'intro'   => 'Our Nairobi branch on Lusaka Road handles enquiries, sizing, delivery and installation across the city and nearby counties. Most Nairobi customers come to us for one of two reasons: power cuts that stop work and spoil food, or electricity bills that keep rising. We size the system to the appliances you actually run, explain the options in plain terms, and install it as one complete job.',
            'areas'   => ['Nairobi', 'Karen', 'Runda', 'Lavington', 'Kileleshwa', 'Kilimani', 'Westlands', 'Syokimau', 'Kitengela', 'Rongai', 'Ngong', 'Kiserian', 'Ruiru', 'Thika', 'Kiambu', 'Machakos'],
            'why'     => [
                ['Backup that covers real outages', 'We size batteries around how long your power usually goes off, so the fridge, lights, Wi-Fi and TV keep running until the grid returns.'],
                ['Lower bills on KPLC tokens or postpaid', 'Hybrid systems use solar first during the day and draw from the grid only when needed, which is where most homes and offices see savings.'],
                ['Clean, safe installation', 'Proper cable sizing, breakers, surge protection and earthing on every job, then testing and a handover that shows you how to use the system.'],
                ['Stock in Nairobi', 'Panels, hybrid inverters, lithium batteries and accessories from our shop, with delivery across Nairobi and installation quoted for your site.'],
            ],
            'project_match' => ['nairobi', 'runda', 'kiserian', 'kajiado', 'matuu', 'machakos', 'kiambu', 'karen', 'kitengela'],
            'faqs'    => [
                ['Do you install solar in all parts of Nairobi?', 'Yes. We deliver and install across Nairobi and the surrounding counties, including Kiambu, Kajiado and Machakos. Send us your location and we will confirm the installation date and cost for your site.'],
                ['How much does a solar system cost in Nairobi?', 'It depends on the appliances you want to run and the backup you need. Our shop lists live prices for panels, inverters, batteries and complete packages, and we quote installation for your site after a short chat about your needs.'],
                ['Can I visit the Nairobi branch?', 'Yes. We are on Lusaka Road. Call or WhatsApp 0706 636 447 before you come so the right person is available to take you through the options.'],
                ['How quickly can you install?', 'Once the system is agreed and paid for, most home installations are scheduled within a few days, depending on stock and the size of the job. We confirm the date when we quote.'],
            ],
            'meta_title' => 'Solar Installation in Nairobi | Solar Connect Kenya',
            'meta_desc'  => 'Solar installers in Nairobi on Lusaka Road. Home solar, inverter and battery backup and business systems, sized for your needs. Call 0706 636 447.',
            'img'     => 'home-rooftop.webp',
            'img2'    => 'about/inverter-wall-a.webp',
            'img_alt' => 'Solar installation by Solar Connect Kenya',
        ],
        'solar-installation-watamu-kilifi' => [
            'branch'  => 'watamu',
            'eyebrow' => 'Solar installation in Watamu and Kilifi',
            'h1'      => 'Solar for the coast, from our Watamu branch.',
            'sub'     => 'Solar systems for homes, villas, hotels and businesses in Watamu, Malindi and across Kilifi County, built for heat, salt air and long sunny days.',
            'intro'   => 'Our Watamu branch serves the coast with the same sizing, products and installation standards as Nairobi. Coastal sites have their own needs: strong sun all year, salty air that corrodes cheap fittings, and properties where the grid is weak or far away. We plan every system with that in mind, from full off-grid villas to backup for restaurants and holiday rentals.',
            'areas'   => ['Watamu', 'Malindi', 'Kilifi', 'Gede', 'Mida Creek', 'Kilifi County', 'Mtwapa'],
            'why'     => [
                ['Made for salt air', 'We choose mounting, fittings and enclosures that hold up near the ocean, and place equipment where it stays cool and dry.'],
                ['Off-grid and weak-grid sites', 'Large battery banks and hybrid inverters keep villas, rentals and businesses running where the grid is unreliable or not available at all.'],
                ['Strong coastal sun', 'High sunshine through the year means a well-sized system covers more of your daily use, especially for daytime loads like pumps and cold rooms.'],
                ['A local team', 'A branch in Watamu means site visits, installation and after-sales support without waiting for a team from Nairobi.'],
            ],
            'project_match' => ['watamu', 'kilifi', 'malindi', 'mombasa', 'coast', 'gede'],
            'faqs'    => [
                ['Do you install solar in Malindi and Kilifi?', 'Yes. Our Watamu branch covers Watamu, Malindi, Kilifi and the surrounding areas. Send us your location and we will arrange a site visit or quote.'],
                ['Does salt air damage solar panels?', 'Quality panels are built to handle coastal conditions, but cheap mounting and fittings can corrode. We use corrosion-resistant fittings and plan the layout so equipment lasts by the sea.'],
                ['Can my villa or holiday rental run fully on solar?', 'Often, yes. We size panels and batteries around your guests’ usage, including air conditioning, pumps and kitchen loads where needed, and can keep a generator or grid connection as backup.'],
                ['Can I visit the Watamu branch?', 'Yes. Call 0705 760 861 and we will share directions and make sure someone is available to meet you.'],
            ],
            'meta_title' => 'Solar Installation in Watamu, Malindi & Kilifi | Solar Connect',
            'meta_desc'  => 'Solar installers on the Kenyan coast. Our Watamu branch designs and installs solar for homes, villas, hotels and businesses across Kilifi County. Call 0705 760 861.',
            'img'     => 'about/rooftop-sky.webp',
            'img2'    => 'about/battery-rack.webp',
            'img_alt' => 'Solar installation on the Kenyan coast by Solar Connect Kenya',
        ],
    ];
}

function sck_location_for_branch($key) {
    foreach (sck_locations() as $slug => $l) if ($l['branch'] === $key) return $l + ['slug' => $slug];
    return null;
}

/** Slug of the current location page, or ''. */
function sck_current_location() {
    if (!is_page()) return '';
    $slug = get_post_field('post_name', get_queried_object_id());
    return isset(sck_locations()[$slug]) ? $slug : '';
}

/** Published projects whose location matches any of the words. */
function sck_location_projects($words, $n = 3) {
    if (!function_exists('sck_projects')) return [];
    $out = [];
    foreach (sck_projects(['numberposts' => -1]) as $p) {
        $hay = strtolower(sck_project_meta($p->ID, 'location') . ' ' . $p->post_title);
        foreach ($words as $w) { if (strpos($hay, $w) !== false) { $out[] = $p; break; } }
        if (count($out) >= $n) break;
    }
    return $out;
}

/* Location pages use the content-page styles and hero nav. */
add_filter('sck_extra_content_page', function ($is) {
    return $is || is_page_template('page-location.php');
});

/* Contact link is the "current" menu item on location pages. */
add_filter('body_class', function ($c) { if (is_page_template('page-location.php')) $c[] = 'sck-location'; return $c; });

/* LocalBusiness schema: both branches on home, Contact and About; one on each location page. */
add_action('wp_head', function () {
    $keys = [];
    if (is_front_page() || is_page_template(['page-contact.php', 'page-about-a.php', 'page-about-b.php'])) $keys = array_keys(sck_branches());
    elseif (($slug = sck_current_location())) $keys = [sck_locations()[$slug]['branch']];
    if (!$keys) return;
    $graph = array_map('sck_branch_schema', $keys);
    if (($slug = sck_current_location()) && !empty(sck_locations()[$slug]['faqs'])) {
        $graph[] = ['@type' => 'FAQPage', 'mainEntity' => array_map(function ($f) {
            return ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]];
        }, sck_locations()[$slug]['faqs'])];
    }
    echo '<script type="application/ld+json">' . wp_json_encode(['@context' => 'https://schema.org', '@graph' => $graph], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "</script>\n";
}, 30);

/* Rank Math: location pages are pages about a place, not articles. */
add_filter('rank_math/json_ld', function ($data) {
    if (!sck_current_location() || !is_array($data)) return $data;
    foreach ($data as $k => $node) {
        if (isset($node['@type']) && $node['@type'] === 'WebPage') $data[$k]['about'] = ['@id' => home_url('/#branch-' . sck_locations()[sck_current_location()]['branch'])];
    }
    return $data;
}, 101);

/* Default SEO title and description for location pages (editable in Rank Math). */
add_filter('rank_math/frontend/title', function ($t) {
    $slug = sck_current_location();
    if ($slug && !get_post_meta(get_queried_object_id(), 'rank_math_title', true)) return sck_locations()[$slug]['meta_title'];
    return $t;
});
add_filter('rank_math/frontend/description', function ($d) {
    $slug = sck_current_location();
    if ($slug && !get_post_meta(get_queried_object_id(), 'rank_math_description', true)) return sck_locations()[$slug]['meta_desc'];
    return $d;
});
