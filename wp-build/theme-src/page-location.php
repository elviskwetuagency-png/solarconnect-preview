<?php
/**
 * Template Name: Location page
 *
 * "Solar installation in Nairobi" / "Solar installation in Watamu and
 * Kilifi". Copy comes from sck_locations() keyed by the page slug; branch
 * details (address, phone, hours, Google profile) from sck_branches(), so
 * they always match the Google Business Profiles.
 */
get_header();
$slug = sck_current_location();
$all  = sck_locations();
if (!$slug) { $slug = array_key_first($all); }
$l    = $all[$slug];
$bk   = $l['branch'];
$b    = sck_branch($bk);
$img  = get_stylesheet_directory_uri() . '/assets/img/';
$wa   = 'https://wa.me/254706636447?text=' . rawurlencode('Hello Solar Connect ' . $b['town'] . ', I would like a quote for a solar system. My location is:');
$contact = home_url('/contact-us/');
$sck_nav_current = 'contact';
$arrow_r = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>';
$check = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.2 4.2L19 7"/></svg>';
$projects = sck_location_projects($l['project_match'], 3);

/* Hero photos: real installs from this area when available. */
$hero1 = $img . $l['img']; $hero2 = $img . $l['img2'];
if (!empty($projects[0]) && has_post_thumbnail($projects[0])) $hero1 = get_the_post_thumbnail_url($projects[0], 'large');
if (!empty($projects[1]) && has_post_thumbnail($projects[1])) $hero2 = get_the_post_thumbnail_url($projects[1], 'large');
$other = $bk === 'nairobi' ? 'watamu' : 'nairobi';
$other_url = sck_branch_page_url($other);
?><main id="top" class="ab ab-b sl lc">

<div class="abB-top hero"><div class="hero-in abB-top-in"><?php include get_stylesheet_directory() . '/parts/site-nav.php'; ?></div></div>

<section class="wrap abB-hero sl-hero">
  <div class="abB-hero-txt">
    <nav class="sl-crumbs mono" aria-label="Breadcrumb"><a href="<?php echo esc_url(home_url('/')); ?>">Home</a><span aria-hidden="true">/</span><a href="<?php echo esc_url($contact); ?>">Contact</a><span aria-hidden="true">/</span><span aria-current="page"><?php echo esc_html($b['town']); ?></span></nav>
    <span class="mono eyebrow"><?php echo esc_html($l['eyebrow']); ?></span>
    <h1><?php echo esc_html($l['h1']); ?></h1>
    <p><?php echo esc_html($l['sub']); ?></p>
    <div class="abB-actions">
      <a class="btn btn-ink" href="tel:<?php echo esc_attr($b['tel']); ?>">Call <?php echo esc_html($b['phone']); ?></a>
      <a class="btn btn-ghost" href="<?php echo esc_url($wa); ?>">WhatsApp us</a>
    </div>
  </div>
  <div class="abB-collage sl-collage">
    <figure class="media abB-c1"><img src="<?php echo esc_url($hero1); ?>" alt="<?php echo esc_attr($l['img_alt']); ?>" fetchpriority="high"></figure>
    <figure class="media abB-c2"><img src="<?php echo esc_url($hero2); ?>" alt="" decoding="async"></figure>
    <a class="abB-badge sl-badge lc-badge" href="<?php echo esc_url($b['maps']); ?>" rel="noopener"><span><?php echo esc_html($b['label']); ?></span><b><?php echo esc_html($b['town']); ?></b><span>See us on Google Maps ↗</span></a>
  </div>
</section>

<section class="wrap sl-intro">
  <p class="sl-intro-p rv"><?php echo esc_html($l['intro']); ?></p>
  <div class="sl-best rv">
    <span class="mono eyebrow">Areas we serve</span>
    <ul class="lc-areas"><?php foreach ($l['areas'] as $a) : ?><li><?php echo $check; ?><span><?php echo esc_html($a); ?></span></li><?php endforeach; ?></ul>
  </div>
</section>

<section class="dark band abB-standard sl-incl">
  <div class="wrap">
    <div class="head-row rv">
      <div><span class="mono eyebrow">Why customers choose us in <?php echo esc_html($b['town']); ?></span><h2 class="h2">Local team,<br>complete systems.</h2></div>
      <p class="lede">Every system is sized, supplied and installed as one job, with support on WhatsApp after handover.</p>
    </div>
    <ol class="sl-incl-list lc-why">
      <?php foreach ($l['why'] as $i => $it) : ?>
      <li class="rv"><span class="abB-big"><?php echo sprintf('%02d', $i + 1); ?></span><div><h3><?php echo esc_html($it[0]); ?></h3><p><?php echo esc_html($it[1]); ?></p></div></li>
      <?php endforeach; ?>
    </ol>
  </div>
</section>

<section class="wrap sl-more lc-services">
  <div class="head-row rv"><div><span class="mono eyebrow">What we install in <?php echo esc_html($b['town']); ?></span><h2 class="h2">Solar solutions for every site.</h2></div><a class="link-arrow" href="<?php echo esc_url(home_url('/solutions/')); ?>">All solutions <?php echo $arrow_r; ?></a></div>
  <div class="sl-more-grid lc-sol-grid">
    <?php foreach (sck_solutions() as $k => $o) : ?>
    <a class="sl-mini rv" href="<?php echo esc_url(sck_solution_url($k)); ?>">
      <figure class="media"><img src="<?php echo esc_url($img . $o['img']); ?>" alt="" loading="lazy"></figure>
      <span class="mono"><?php echo esc_html($o['eyebrow']); ?></span>
      <b><?php echo esc_html($o['title']); ?></b>
    </a>
    <?php endforeach; ?>
  </div>
</section>

<?php if ($projects) : ?>
<section class="wrap sl-projects">
  <div class="head-row rv"><div><span class="mono eyebrow">Recent projects nearby</span><h2 class="h2">Systems we have installed around <?php echo esc_html($b['town']); ?>.</h2></div><a class="link-arrow" href="<?php echo esc_url(get_post_type_archive_link('sck_project')); ?>">All projects <?php echo $arrow_r; ?></a></div>
  <div class="pj-grid"><?php foreach ($projects as $p) echo sck_project_card($p); ?></div>
</section>
<?php endif; ?>

<section class="wrap lc-visit">
  <div class="lc-visit-card rv">
    <span class="mono abB-k"><?php echo esc_html($b['label']); ?></span>
    <h2 class="h2"><?php echo esc_html($b['street'] === $b['town'] ? $b['town'] . ', ' . $b['region'] : $b['street'] . ', ' . $b['town']); ?></h2>
    <div class="lc-visit-meta">
      <div><span class="mono">Phone</span><a href="tel:<?php echo esc_attr($b['tel']); ?>"><?php echo esc_html($b['phone']); ?></a></div>
      <div><span class="mono">Opening hours</span><?php echo sck_branch_hours_html($bk); ?></div>
    </div>
    <div class="abB-base-links"><a class="btn btn-ink" href="tel:<?php echo esc_attr($b['tel']); ?>">Call <?php echo esc_html($b['phone']); ?></a><a class="btn btn-ghost" href="<?php echo esc_url($b['maps']); ?>" rel="noopener">Directions on Google Maps ↗</a></div>
    <?php if ($bk === 'watamu') : ?><p class="lc-other">In Mombasa? See <a href="https://mombasa.solarconnectkenya.com/solar-installation-mombasa/">solar installation in Mombasa</a> on our coast site.</p><?php endif; ?>
    <?php if ($other_url) : ?><p class="lc-other">Further away? Our <a href="<?php echo esc_url($other_url); ?>"><?php echo esc_html(sck_branch($other)['label']); ?> in <?php echo esc_html(sck_branch($other)['town']); ?></a> may be closer.</p><?php endif; ?>
  </div>
  <figure class="media lc-map rv"><iframe src="<?php echo esc_url($b['embed']); ?>" title="Map to Solar Connect Kenya, <?php echo esc_attr($b['label']); ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe></figure>
</section>

<section class="wrap sl-learn">
  <div class="sl-guides">
    <span class="mono eyebrow">Solar guides</span>
    <h2 class="h2">Read before you buy.</h2>
    <ul>
      <?php $gq = get_posts(['post_type' => 'post', 'post_status' => 'publish', 'numberposts' => 4]); foreach ($gq as $gp) : ?>
      <li><a href="<?php echo esc_url(get_permalink($gp)); ?>"><span><?php echo esc_html(get_the_title($gp)); ?></span><?php echo $arrow_r; ?></a></li>
      <?php endforeach; ?>
    </ul>
  </div>
  <div class="sl-faqs">
    <span class="mono eyebrow">Common questions</span>
    <h2 class="h2">FAQs</h2>
    <div class="fq-list">
      <?php foreach ($l['faqs'] as $f) : ?>
      <details class="fq"><summary><?php echo esc_html($f[0]); ?><span class="fq-sign" aria-hidden="true"></span></summary><div class="fq-a"><p><?php echo esc_html($f[1]); ?></p></div></details>
      <?php endforeach; ?>
    </div>
    <a class="link-arrow" href="<?php echo esc_url(home_url('/faqs/')); ?>">All FAQs <?php echo $arrow_r; ?></a>
  </div>
</section>

<section class="wrap abB-cta-wrap">
  <div class="abB-cta rv">
    <div>
      <span class="mono" style="color:var(--mist)">Solar in <?php echo esc_html($b['town']); ?></span>
      <h2>Send us your power needs. We’ll recommend a practical setup.</h2>
      <p>Share your appliances, usage pattern, budget range or site details.</p>
    </div>
    <div class="abB-cta-btns">
      <a class="btn btn-sun" href="<?php echo esc_url($wa); ?>">WhatsApp us</a>
      <a class="btn btn-ghost-dark" href="tel:<?php echo esc_attr($b['tel']); ?>">Call <?php echo esc_html($b['phone']); ?></a>
      <a class="btn btn-ghost-dark" href="<?php echo esc_url($contact); ?>">Get a free quote</a>
    </div>
  </div>
</section>

</main>
<?php get_footer();
