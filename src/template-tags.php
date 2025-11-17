<?php

use Coco\MultilingualGroups\Meta\PostMeta;
use Coco\MultilingualGroups\Plugin;

if (!function_exists('coco_current_locale')) {
    function coco_current_locale(): string
    {
        if (function_exists('is_singular') && is_singular(Plugin::getSupportedPostTypes())) {
            $id = get_queried_object_id();
            if ($id) {
                $loc = PostMeta::getPostLocale((int) $id);
                if ($loc !== null) {
                    return $loc;
                }
            }
        }

        return Plugin::getDefaultLocale();
    }
}

if (!function_exists('coco_is_locale')) {
    function coco_is_locale(string $code): bool
    {
        return coco_current_locale() === $code;
    }
}

if (!function_exists('coco_get_menu_location_for_locale')) {
    function coco_get_menu_location_for_locale(
        string $baseLocation,
        ?string $fallbackLocation = null
    ): string {
        $locale = coco_current_locale();
        $location = $baseLocation . '_' . $locale;

        if (function_exists('has_nav_menu') && has_nav_menu($location)) {
            return $location;
        }

        if ($fallbackLocation !== null) {
            return $fallbackLocation;
        }

        return $baseLocation . '_en';
    }
}

if (!function_exists('coco_render_menu_for_locale')) {
    function coco_render_menu_for_locale(
        string $baseLocation,
        ?string $fallbackLocation = null,
        array $args = []
    ): void {
        $location = coco_get_menu_location_for_locale($baseLocation, $fallbackLocation);

        $defaults = [
            'theme_location' => $location,
            'container'      => false,
            'menu_class'     => 'coco-nav coco-nav--' . esc_attr($location),
        ];

        $args = array_merge($defaults, $args);

        if (function_exists('wp_nav_menu')) {
            wp_nav_menu($args);
        }
    }
}

if (!function_exists('coco_sidebar_id')) {
    function coco_sidebar_id(string $base): string
    {
        $locale = coco_current_locale();
        return $base . '_' . $locale;
    }
}

if (!function_exists('coco_menu_shortcode')) {
    function coco_menu_shortcode($atts = []): string
    {
        $atts = shortcode_atts([
            'location' => 'primary',
            'fallback' => '',
        ], $atts, 'coco_menu');

        $base   = (string) $atts['location'];
        $fallbackLocation = $atts['fallback'] !== '' ? (string) $atts['fallback'] : null;

        ob_start();
        coco_render_menu_for_locale($base, $fallbackLocation);
        return ob_get_clean();
    }

    add_shortcode('coco_menu', 'coco_menu_shortcode');
}
