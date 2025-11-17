<?php

declare(strict_types=1);

namespace Coco\MultilingualGroups;

use Coco\MultilingualGroups\Meta\PostMeta;
use Coco\MultilingualGroups\Frontend\Rewrite;
use Coco\MultilingualGroups\Frontend\LangSwitcher;
use Coco\MultilingualGroups\Frontend\Hreflang;
use Coco\MultilingualGroups\Admin\Menu;
use Coco\MultilingualGroups\Frontend\HomepageLink;
use Coco\MultilingualGroups\Frontend\HomepageRewrite;
use Coco\MultilingualGroups\Admin\ListTableColumns;

final class Plugin
{
    public const VERSION = '1.0.16';

    /**
     * Locales used by Coco Multilingual.
     *
     * Admin can configure this via the Coco Content settings page.
     * Option name: coco_mg_locales (stored as array code => label).
     *
     * @return array<string,string>
     */
    public static function getLocales(): array
    {
        $stored = get_option('coco_mg_locales');
        $locales = [];

        if (is_array($stored)) {
            foreach ($stored as $code => $label) {
                $code  = sanitize_key((string) $code);
                $label = trim((string) $label);
                if ($code === '' || $label === '') {
                    continue;
                }
                $locales[$code] = $label;
            }
        }

        if ($locales) {
            return $locales;
        }

        // Fallback defaults.
        return [
            'en' => 'English',
            'it' => 'Italian',
            'fr' => 'French',
            'de' => 'German',
        ];
    }

    /**
     * Post types that participate in multilingual grouping.
     *
     * Option name: coco_mg_post_types (stored as array of post type names).
     *
     * @return string[]
     */
    public static function getSupportedPostTypes(): array
    {
        $stored = get_option('coco_mg_post_types');
        $postTypes = [];

        if (is_array($stored)) {
            foreach ($stored as $pt) {
                $pt = sanitize_key((string) $pt);
                if ($pt !== '') {
                    $postTypes[] = $pt;
                }
            }
        }

        if ($postTypes) {
            // Always ensure 'page' is available for multilingual meta.
            if (!in_array('page', $postTypes, true)) {
                $postTypes[] = 'page';
            }
            return $postTypes;
        }

        // Fallback defaults: pages, posts, and optional "service" CPT if it exists.
        $defaults = ['page', 'post'];
        if (post_type_exists('service')) {
            $defaults[] = 'service';
        }
        return $defaults;
    }

    /**
     * First configured locale is the default.
     */
    public static function getDefaultLocale(): string
    {
        $locales = self::getLocales();
        $codes   = array_keys($locales);
        return $codes[0] ?? 'en';
    }

    public static function init(): void
    {
        // Post meta wired on init so all post types exist.
        add_action('init', [PostMeta::class, 'init']);
        Rewrite::init();
		 HomepageRewrite::init();
        LangSwitcher::init();
        Hreflang::init();
        Menu::init();
        HomepageLink::init();
        ListTableColumns::init();

        add_action('admin_enqueue_scripts', [self::class, 'enqueueAdminAssets']);
    }

    public static function enqueueAdminAssets(string $hook): void
    {
        if (
            str_contains($hook, 'coco-groups-') ||
            $hook === 'toplevel_page_coco-content' ||
            $hook === 'coco-content_page_coco-groups-readme'
        ) {
            wp_enqueue_style(
                'coco-mg-admin',
                COCO_MG_PLUGIN_URL . 'assets/css/admin.css',
                [],
                self::VERSION
            );
        }

        if (in_array($hook, ['post.php', 'post-new.php'], true)) {
            wp_enqueue_script(
                'coco-mg-meta',
                COCO_MG_PLUGIN_URL . 'assets/js/.js',
                [],
                self::VERSION,
                true
            );
        }
    }
}
