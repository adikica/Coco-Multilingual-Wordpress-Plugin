<?php

declare(strict_types=1);

namespace Coco\MultilingualGroups\Frontend;

use Coco\MultilingualGroups\Meta\PostMeta;
use Coco\MultilingualGroups\Model\GroupRepository;
use Coco\MultilingualGroups\Plugin;

final class LangSwitcher
{
    public static function init(): void
    {
        add_shortcode('coco_lang_switcher', [self::class, 'renderShortcode']);
    }

    public static function renderShortcode($atts = [], ?string $content = null): string
    {
        if (!is_singular(Plugin::getSupportedPostTypes())) {
            return '';
        }

        $postId   = get_queried_object_id();
        $postType = get_post_type($postId);

        if (!$postId || !$postType) {
            return '';
        }

        $locales = Plugin::getLocales();
        if (!$locales) {
            return '';
        }

        $currentLocale = PostMeta::getPostLocale((int) $postId);
        $groupId       = PostMeta::getPostGroupId((int) $postId);

        if ($groupId === null) {
            return '';
        }

        $rows = GroupRepository::getGroupPosts($groupId, (string) $postType, array_keys($locales));

        $items         = [];
        $currentLabel  = $locales[$currentLocale] ?? strtoupper((string) $currentLocale);
        $currentFlagCl = 'nav-lang-switcher__flag--' . esc_attr((string) $currentLocale);

        foreach ($locales as $code => $label) {
            $row = $rows[$code] ?? null;
            if (!$row) {
                continue;
            }

            $targetId  = (int) $row['ID'];
            $permalink = get_permalink($targetId);
            if (!$permalink) {
                continue;
            }

            $isCurrent = ($code === $currentLocale);

            $items[] = sprintf(
                '<li class="nav-lang-switcher__item">
                    <a 
                        href="%s"
                        class="nav-lang-switcher__link inline-flex items-center gap-8 fs-14 fw-500 px-16 py-8 %s"
                        %s
                    >
                        <span class="nav-lang-switcher__flag nav-lang-switcher__flag--%s" aria-hidden="true"></span>
                        <span class="nav-lang-switcher__label">%s</span>
                    </a>
                </li>',
                esc_url($permalink),
                $isCurrent ? 'is-current text-primary' : 'text-soft',
                $isCurrent ? 'aria-current="page"' : '',
                esc_attr($code),
                esc_html($label)
            );
        }

        if (empty($items)) {
            return '';
        }

        // Fallback in case currentLocale has no row (rare)
        if (!$currentLabel && !empty($items)) {
            $firstCode       = array_key_first($locales);
            $currentLabel    = $locales[$firstCode] ?? strtoupper((string) $firstCode);
            $currentFlagCl   = 'nav-lang-switcher__flag--' . esc_attr((string) $firstCode);
        }

        $html  = '<nav aria-label="Language switcher" class="nav-lang-switcher">';
        $html .= '  <details class="nav-lang-switcher__details">';
        $html .= '    <summary class="nav-lang-switcher__summary inline-flex items-center gap-8 fs-14 fw-600 tracking-wide uppercase">';
        $html .= '      <span class="nav-lang-switcher__flag ' . $currentFlagCl . '" aria-hidden="true"></span>';
        $html .= '      <span class="nav-lang-switcher__current-label">' . esc_html($currentLabel) . '</span>';
        $html .= '    </summary>';
        $html .= '    <ul class="nav-lang-switcher__list">';
        $html .=          implode('', $items);
        $html .= '    </ul>';
        $html .= '  </details>';
        $html .= '</nav>';

        return $html;
    }
}
