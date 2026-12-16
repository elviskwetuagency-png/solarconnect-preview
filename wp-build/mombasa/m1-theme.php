$root = get_theme_root() . '/solarconnect/';
$o = [];
$edit = function ($file, $pairs) use ($root, &$o) {
    $p = $root . $file; $s = file_get_contents($p); $miss = []; if (!file_exists($p . '.orig')) copy($p, $p . '.orig');
    foreach ($pairs as $a => $b) { if (strpos($s, $a) === false) { $miss[] = substr($a, 0, 60); continue; } $s = str_replace($a, $b, $s); }
    file_put_contents($p, $s);
    $o[$file] = $miss ? ['missing' => $miss] : 'ok';
};

// ---------- Home page ----------
$areas_section = <<<'HTML'
<!-- ============ MOMBASA ============ -->
<section class="wrap mbsa" id="mombasa">
  <div class="mbsa-grid">
    <div class="mbsa-copy rv">
      <span class="mono eyebrow">Solar across Mombasa and the coast</span>
      <h2 class="h2">Built for sea air,<br>sized for coastal living.</h2>
      <p>From apartments in Nyali to villas in Diani and hotels along the north coast, our coast team plans every system for heat, humidity and salt air: corrosion-resistant mounting, sealed connections, and inverters and batteries placed somewhere cool and dry.</p>
      <ul class="mbsa-areas" aria-label="Areas we serve">
        <li>Mombasa Island</li><li>Nyali</li><li>Bamburi</li><li>Shanzu</li><li>Mtwapa</li><li>Kikambala</li><li>Likoni</li><li>Diani</li><li>Ukunda</li><li>Changamwe</li><li>Mariakani</li><li>Kilifi</li><li>Watamu</li><li>Malindi</li>
      </ul>
      <div class="hero-actions mbsa-actions"><a class="btn btn-ink" href="<?php echo esc_url(home_url('/solar-installation-mombasa/')); ?>">Solar installation in Mombasa</a><a class="btn btn-ghost" href="tel:+254706636447">Call 0706 636 447</a></div>
    </div>
    <ol class="mbsa-points rv">
      <li><b>Salt-air ready</b><span>Aluminium rails, stainless fixings and weather-rated enclosures, so nothing rusts out near the ocean.</span></li>
      <li><b>Backup through power cuts</b><span>Lithium battery systems that keep fridges, fans, Wi-Fi and water pumps running when the grid goes off.</span></li>
      <li><b>Hotels, villas and Airbnbs</b><span>Systems sized around guests and peak occupancy, including pools, pumps and air conditioning.</span></li>
      <li><b>Strong coastal sun</b><span>High sunshine through the year means more of your daytime power comes from your own roof.</span></li>
    </ol>
  </div>
</section>

HTML;
$edit('front-page.php', [
    '<h1><span class="ln"><span>Reliable solar</span></span><span class="ln"><span>for Kenyan homes</span></span><span class="ln"><span class="dim">&amp; businesses.</span></span></h1>' => '<h1><span class="ln"><span>Solar power for</span></span><span class="ln"><span>Mombasa homes</span></span><span class="ln"><span class="dim">&amp; coastal businesses.</span></span></h1>',
    '<p class="hero-sub">Genuine panels, inverters and batteries, sized to your power needs, installed cleanly, and supported on WhatsApp after handover.</p>' => '<p class="hero-sub">Genuine panels, inverters and lithium batteries for homes, villas, hotels and shops in Mombasa, Nyali, Bamburi, Diani and Kilifi. Built for salt air, installed by our coast team, supported on WhatsApp.</p>',
    '<div class="hstat"><b>2</b><span>Locations in Nairobi &amp; Watamu</span></div>' => '<div class="hstat"><b>14</b><span>Coastal areas served, Mombasa to Malindi</span></div>',
    '<h2>Solar Connect Kenya is a solar shop and installation team, <em>with locations in Nairobi and Watamu.</em></h2>' => '<h2>Solar Connect Kenya Mombasa is the coast team of Solar Connect Kenya, <em>serving Mombasa and the coast from our Watamu branch.</em></h2>',
    'Genuine inverters, batteries, panels and controllers, in stock in Nairobi.' => 'Genuine inverters, batteries, panels and controllers, delivered and installed across Mombasa and the coast.',
    '<!-- ============ GUIDES ============ -->' => $areas_section . '<!-- ============ GUIDES ============ -->',
]);

// ---------- Solutions: Mombasa wording ----------
$edit('inc-solutions.php', [
    "'h1'      => 'Full home solar systems for Kenyan homes'," => "'h1'      => 'Full home solar systems for Mombasa homes',",
    "'sub'     => 'A complete home power system designed around daily use, backup confidence, and clean installation.'," => "'sub'     => 'A complete home power system for coastal homes and villas, designed around daily use, backup confidence and salt-air-proof installation.',",
    "'meta'    => ['Full Home Solar Systems in Kenya | Solar Connect Kenya', 'Complete home solar systems in Kenya: panels, hybrid inverter, battery, protection and installation, sized to your appliances. Nairobi and Watamu.', 'full home solar system Kenya']," => "'meta'    => ['Full Home Solar Systems in Mombasa | Solar Connect Kenya', 'Complete home solar systems in Mombasa, Nyali, Bamburi and Diani: panels, hybrid inverter, lithium battery and installation built for the coast.', 'full home solar system Mombasa'],",
    "'h1'      => 'Inverter and battery power backup'," => "'h1'      => 'Inverter and battery power backup in Mombasa',",
    "'meta'    => ['Inverter and Battery Power Backup in Kenya | Solar Connect', 'Inverter and battery backup systems in Kenya that keep lights, Wi-Fi, TV and essential loads running through blackouts. Sized and installed by Solar Connect.', 'inverter and battery backup Kenya']," => "'meta'    => ['Inverter and Battery Backup in Mombasa | Solar Connect Kenya', 'Inverter and battery backup for Mombasa homes and businesses that keeps lights, Wi-Fi, fridges and essential loads running through power cuts.', 'inverter battery backup Mombasa'],",
    "'h1'      => 'Solar power systems for businesses in Kenya'," => "'h1'      => 'Solar power systems for businesses in Mombasa',",
    "'sub'     => 'Hybrid solar power for shops, offices, apartments, and small business operations.'," => "'sub'     => 'Hybrid solar power for hotels, restaurants, shops, offices and apartments across Mombasa and the coast.',",
    "'meta'    => ['Business Solar Power Systems in Kenya | Solar Connect Kenya', 'Hybrid solar and battery systems for shops, offices, clinics and apartments in Kenya. Load assessment, sizing, installation and staff handover.', 'business solar system Kenya']," => "'meta'    => ['Business Solar Systems in Mombasa | Solar Connect Kenya', 'Hybrid solar and battery systems for hotels, restaurants, shops, offices and apartments in Mombasa. Load assessment, sizing and installation.', 'business solar Mombasa'],",
    "'h1'      => 'Solar water heaters for homes and facilities'," => "'h1'      => 'Solar water heaters for Mombasa homes, rentals and hotels',",
    "'meta'    => ['Solar Water Heaters in Kenya | Solar Connect Kenya', 'Pressurized solar water heaters for homes, rentals and guest houses in Kenya. Capacity advice, supply, installation and plumbing coordination.', 'solar water heater Kenya']," => "'meta'    => ['Solar Water Heaters in Mombasa | Solar Connect Kenya', 'Pressurized solar water heaters for homes, Airbnbs, guest houses and hotels in Mombasa and the coast. Supply, installation and plumbing coordination.', 'solar water heater Mombasa'],",
    "'h1'      => 'Solar outdoor and security lighting'," => "'h1'      => 'Solar outdoor and security lighting in Mombasa',",
    "'meta'    => ['Solar Outdoor and Security Lighting in Kenya | Solar Connect', 'Solar flood and security lights for compounds, gates, walkways and parking in Kenya. No wiring or trenching, with layout and installation support.', 'solar flood lights Kenya']," => "'meta'    => ['Solar Security and Flood Lights in Mombasa | Solar Connect', 'Solar flood and security lights for compounds, gates, walkways and parking in Mombasa. No wiring or trenching, with layout and installation support.', 'solar flood lights Mombasa'],",
    "'h1'      => 'Solar parts, controllers and accessories'," => "'h1'      => 'Solar parts, controllers and accessories in Mombasa',",
    "'meta'    => ['Solar Parts, Charge Controllers and Accessories | Solar Connect', 'MPPT charge controllers, solar panels, cable, breakers and mounting hardware in Kenya, matched to your system. Nairobi and Watamu.', 'solar accessories Kenya']," => "'meta'    => ['Solar Parts and Accessories in Mombasa | Solar Connect Kenya', 'MPPT charge controllers, solar panels, cable, breakers and mounting hardware delivered in Mombasa, matched to your system.', 'solar accessories Mombasa'],",
]);

// ---------- Location page: town comes from the location, not only the branch ----------
$edit('page-location.php', [
    "Contact</a><span aria-hidden=\"true\">/</span><span aria-current=\"page\"><?php echo esc_html(\$b['town']); ?>" => "Contact</a><span aria-hidden=\"true\">/</span><span aria-current=\"page\"><?php echo esc_html(\$l['town'] ?? \$b['town']); ?>",
    "Why customers choose us in <?php echo esc_html(\$b['town']); ?>" => "Why customers choose us in <?php echo esc_html(\$l['town'] ?? \$b['town']); ?>",
    "What we install in <?php echo esc_html(\$b['town']); ?>" => "What we install in <?php echo esc_html(\$l['town'] ?? \$b['town']); ?>",
    "installed around <?php echo esc_html(\$b['town']); ?>" => "installed around <?php echo esc_html(\$l['town'] ?? \$b['town']); ?>",
    "Solar in <?php echo esc_html(\$b['town']); ?>" => "Solar in <?php echo esc_html(\$l['town'] ?? \$b['town']); ?>",
]);

// ---------- Locations: add Mombasa first, so the Watamu branch's schema lists Mombasa areas ----------
$mombasa = <<<'PHP'
        'solar-installation-mombasa' => [
            'branch'  => 'watamu',
            'town'    => 'Mombasa',
            'eyebrow' => 'Solar installation in Mombasa',
            'h1'      => 'Solar installers for Mombasa homes, hotels and businesses.',
            'sub'     => 'Complete solar, battery backup and solar water heating for Mombasa, Nyali, Bamburi, Likoni and Diani, designed for the coast and installed by our coast team.',
            'intro'   => 'Solar Connect Kenya serves Mombasa from our coast branch in Watamu. We size every system around the appliances you actually run, then supply genuine panels, inverters and lithium batteries from our shop and install them as one complete job. Coastal sites have their own needs: strong sun for most of the year, heat and humidity, and salty air that corrodes cheap fittings, so we plan the mounting, cabling and equipment placement with that in mind.',
            'areas'   => ['Mombasa Island', 'Kizingo', 'Tudor', 'Nyali', 'Bamburi', 'Shanzu', 'Mtwapa', 'Kikambala', 'Likoni', 'Diani', 'Ukunda', 'Changamwe', 'Miritini', 'Mariakani', 'Kilifi', 'Watamu', 'Malindi'],
            'why'     => [
                ['Made for salt air', 'Aluminium rails, stainless fixings, sealed connectors and weather-rated enclosures, so the system lasts by the ocean.'],
                ['Backup through power cuts', 'Lithium battery systems sized to keep fridges, fans, Wi-Fi, lights and water pumps running when the grid goes off.'],
                ['Hotels, villas and Airbnbs', 'Systems planned around guests and peak occupancy, with pools, pumps, kitchens and air conditioning taken into account.'],
                ['One team, start to finish', 'Sizing, supply, installation, testing and handover by the same coast team, with after-sales support on WhatsApp.'],
            ],
            'project_match' => ['mombasa', 'watamu', 'kilifi', 'malindi', 'diani', 'nyali', 'coast'],
            'faqs'    => [
                ['Do you install solar in Mombasa?', 'Yes. Our coast team installs solar systems across Mombasa, including Nyali, Bamburi, Shanzu, Mtwapa, Likoni, Diani and Ukunda. Call or WhatsApp 0706 636 447 to arrange a site visit or quote.'],
                ['How much does a solar system cost in Mombasa?', 'Complete installed systems in our shop range from KSh 160,000 for a 1.5kVA backup system to KSh 565,000 for a 10kW system with a 10kWh lithium battery. We confirm the installation date and any travel cost for your site when we quote.'],
                ['Do you have an office in Mombasa?', 'Our coast branch is in Watamu, Kilifi County, and our team travels to Mombasa for site visits and installation. Call 0706 636 447 and we will arrange a time that suits you.'],
                ['Does salt air damage solar panels in Mombasa?', 'Quality panels handle coastal conditions well. The bigger risk is cheap steel mounting, bolts and connectors corroding, so we use corrosion-resistant hardware and sealed connections on every coastal job.'],
                ['Can a hotel or Airbnb in Mombasa run on solar?', 'Yes. We size the panels and batteries around peak occupancy, including air conditioning, pumps and kitchen loads where needed, and can keep the grid or a generator as a final backup.'],
            ],
            'meta_title' => 'Solar Installation in Mombasa | Solar Connect Kenya Mombasa',
            'meta_desc'  => 'Solar installers in Mombasa: home solar, battery backup, hotel and business systems for Nyali, Bamburi, Likoni and Diani, built for salt air. Call 0706 636 447.',
            'img'     => 'about/rooftop-sky.webp',
            'img2'    => 'about/battery-rack.webp',
            'img_alt' => 'Solar installation on the Kenyan coast by Solar Connect Kenya',
        ],

PHP;
$edit('inc-local.php', [
    "        'solar-installation-nairobi' => [" => $mombasa . "        'solar-installation-nairobi' => [",
]);
return $o;
