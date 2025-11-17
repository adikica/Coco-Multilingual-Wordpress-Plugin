<?php

declare(strict_types=1);

namespace Coco\MultilingualGroups\Admin;

use Coco\MultilingualGroups\Meta\PostMeta;
use Coco\MultilingualGroups\Plugin;

final class ListTableColumns
{
    public static function init(): void
    {
        // Hook for each supported post type (posts, pages, services, etc.)
        foreach (Plugin::getSupportedPostTypes() as $postType) {
            $postType = sanitize_key($postType);
            if ($postType === '') {
                continue;
            }

            // Add "Lang" column in the list table
            add_filter(
                "manage_edit-{$postType}_columns",
                [self::class, 'addLangColumn']
            );

            // Render the "Lang" column content
            add_action(
                "manage_{$postType}_posts_custom_column",
                [self::class, 'renderLangColumn'],
                10,
                2
            );
        }
    }

    /**
     * Inject a "Lang" column into the posts/pages list table.
     *
     * @param array<string,string> $columns
     * @return array<string,string>
     */
    public static function addLangColumn(array $columns): array
    {
        $new = [];

        foreach ($columns as $key => $label) {
            $new[$key] = $label;

            // Insert Lang column right after Title for better UX
            if ($key === 'title') {
                $new['coco_lang'] = __('Lang', 'coco-mg');
            }
        }

        // Fallback: if Title wasn't present for some reason
        if (!isset($new['coco_lang'])) {
            $new['coco_lang'] = __('Lang', 'coco-mg');
        }

        return $new;
    }

    /**
     * Render the locale badge in our "Lang" column.
     *
     * @param string $columnName
     * @param int    $postId
     */
    public static function renderLangColumn(string $columnName, int $postId): void
    {
        if ($columnName !== 'coco_lang') {
            return;
        }

        $locale  = (string) get_post_meta($postId, PostMeta::META_LOCALE, true);
        $locales = Plugin::getLocales();

        if ($locale === '') {
            // No locale assigned yet
            echo '<span class="coco-mg-locale-badge coco-mg-badge-default" title="' .
                esc_attr__('No locale assigned', 'coco-mg') .
                '">—</span>';
            return;
        }

        $label = $locales[$locale] ?? strtoupper($locale);

        printf(
            '<span class="coco-mg-locale-badge" title="%s">%s</span>',
            esc_attr($label),
            esc_html($locale)
        );
    }
}
