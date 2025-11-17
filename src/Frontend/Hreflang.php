<?php

declare(strict_types=1);

namespace Coco\MultilingualGroups\Frontend;

use Coco\MultilingualGroups\Meta\PostMeta;
use Coco\MultilingualGroups\Model\GroupRepository;
use Coco\MultilingualGroups\Plugin;

final class Hreflang
{
    public static function init(): void
    {
        add_action('wp_head', [self::class, 'outputHreflang'], 5);
    }

    public static function outputHreflang(): void
    {
        if (!is_singular(Plugin::getSupportedPostTypes())) {
            return;
        }

        $postId   = get_queried_object_id();
        $postType = get_post_type($postId);
        if (!$postId || !$postType) {
            return;
        }

        $locales = Plugin::getLocales();
        if (!$locales) {
            return;
        }

        $groupId = PostMeta::getPostGroupId((int) $postId);
        if ($groupId === null) {
            return;
        }

        $postsByLocale = GroupRepository::getGroupPosts($groupId, (string) $postType, array_keys($locales));

        $links = [];
        foreach ($locales as $code => $label) {
            $row = $postsByLocale[$code] ?? null;
            if (!$row) {
                continue;
            }
            $targetId = (int) $row['ID'];
            $url      = get_permalink($targetId);
            if (!$url) {
                continue;
            }

            $links[] = [
                'hreflang' => $code,
                'href'     => $url,
            ];
        }

        if (empty($links)) {
            return;
        }

        $xDefaultHref = null;
        foreach ($links as $link) {
            $xDefaultHref = $link['href'];
            break;
        }

        foreach ($links as $link) {
            printf(
                "<link rel=\"alternate\" href=\"%s\" hreflang=\"%s\" />\n",
                esc_url($link['href']),
                esc_attr($link['hreflang'])
            );
        }

        if ($xDefaultHref) {
            printf(
                "<link rel=\"alternate\" href=\"%s\" hreflang=\"x-default\" />\n",
                esc_url($xDefaultHref)
            );
        }
    }
}
