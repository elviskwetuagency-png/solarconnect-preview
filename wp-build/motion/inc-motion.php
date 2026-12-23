<?php
/**
 * Motion layer: Lenis smooth scroll + GSAP ScrollTrigger reveals (same feel as the Jepal Green build).
 * Not loaded on cart, checkout or account pages.
 */
if (!defined('ABSPATH')) exit;

function sck_motion_enabled() {
    if (is_admin()) return false;
    /* switch: option sck_motion_live (set to 0 to turn the layer off); ?motion=1 forces it on for testing */
    if (!get_option('sck_motion_live') && !isset($_GET['motion'])) return false;
    if (function_exists('is_cart') && (is_cart() || is_checkout() || is_account_page())) return false;
    return true;
}

/* Hide the hero's secondary text until the intro plays, with a fail-safe if the scripts never load. */
add_action('wp_head', function () {
    if (!sck_motion_enabled()) return;
    echo "<script>(function(d){if(window.matchMedia&&matchMedia('(prefers-reduced-motion: reduce)').matches)return;d.classList.add('mo');setTimeout(function(){if(!d.classList.contains('gsap-on'))d.classList.remove('mo');},3000);})(document.documentElement);</script>\n";
}, 1);

add_action('wp_enqueue_scripts', function () {
    if (!sck_motion_enabled()) return;
    $d = get_stylesheet_directory() . '/assets/motion/';
    $u = get_stylesheet_directory_uri() . '/assets/motion/';
    $args = ['strategy' => 'defer', 'in_footer' => true];
    wp_enqueue_style('sck-motion', $u . 'motion.css', ['sck-global'], filemtime($d . 'motion.css'));
    wp_enqueue_script('sck-gsap', $u . 'vendor/gsap.min.js', [], '3.12.5', $args);
    wp_enqueue_script('sck-scrolltrigger', $u . 'vendor/ScrollTrigger.min.js', ['sck-gsap'], '3.12.5', $args);
    wp_enqueue_script('sck-lenis', $u . 'vendor/lenis.min.js', [], '1.1.13', $args);
    $deps = ['sck-gsap', 'sck-scrolltrigger', 'sck-lenis', 'sck-global'];
    if (is_front_page()) $deps[] = 'sck-home';
    wp_enqueue_script('sck-motion', $u . 'motion.js', $deps, filemtime($d . 'motion.js'), $args);
}, 20);
