<?php
// src/Frontend/HomepageRewrite.php
declare(strict_types=1);

namespace Coco\MultilingualGroups\Frontend;

use Coco\MultilingualGroups\Meta\PostMeta;
use Coco\MultilingualGroups\Plugin;

final class HomepageRewrite
{
    public static function init(): void
    {
        // Hook early to override default homepage query for default locale.
        add_action('parse_request', [self::class, 'handleRootRequest'], 1);

        // Prevent default-locale home page from being accessible via its slug.
        add_action('template_redirect', [self::class, 'redirectSlugToRoot']);
    }

    /**
     * Intercept root URL "/" requests and serve the default locale homepage.
     *
     * @param \WP $wp
     * @return void
     */
    public static function handleRootRequest($wp): void
    {
        // Only handle root URL requests.
        if (! self::isRootRequest($wp)) {
            return;
        }

        // Get the static front page.
        $frontId = (int) get_option('page_on_front');
        if ($frontId <= 0) {
            // No static front page set, let WordPress handle normally.
            return;
        }

        // Check if front page is part of a Coco group.
        $frontGroupId = PostMeta::getPostGroupId($frontId);
        if ($frontGroupId === null) {
            // Not part of a group, let WordPress handle normally.
            return;
        }

        // Override the query to serve the front page.
        $wp->query_vars = [
            'page_id'  => $frontId,
            'pagename' => '',
            'page'     => '',
            'name'     => '',
        ];

        // This is a static page, not the "blog home".
        $wp->query_vars['is_home'] = false;

        // Prevent WordPress from doing its own canonical redirect here.
        remove_action('template_redirect', 'redirect_canonical');
    }

    /**
     * If someone accesses the default-locale home page via its slug,
     * redirect to root (/). Other locales keep their slugs.
     *
     * @return void
     */
    public static function redirectSlugToRoot(): void
    {
        if (! is_singular('page')) {
            return;
        }

        $postId = (int) get_queried_object_id();
        if ($postId <= 0) {
            return;
        }

        // Only redirect if this is the default-locale homepage (home group).
        if (! self::isDefaultLocaleHomeGroupPage($postId)) {
            return;
        }

        $requestUri = $_SERVER['REQUEST_URI'] ?? '';
        $home       = home_url('/');

        // Parse paths for comparison.
        $requestPath = parse_url($requestUri, PHP_URL_PATH) ?? '';
        $homePath    = parse_url($home, PHP_URL_PATH) ?? '/';

        // If we're NOT already at root, redirect to "/".
        if (trailingslashit($requestPath) !== trailingslashit($homePath)) {
            wp_safe_redirect($home, 301);
            exit;
        }
    }

    /**
     * Check if the current request is for the root URL.
     *
     * @param \WP $wp
     * @return bool
     */
    private static function isRootRequest($wp): bool
    {
        // Non-empty request (eg. "italiano/") ⇒ not root.
        if (! empty($wp->request)) {
            return false;
        }

        // If we have any meaningful query vars, also not root.
        $queryVars = $wp->query_vars;

        unset(
            $queryVars['error'],
            $queryVars['m'],
            $queryVars['p'],
            $queryVars['post_parent'],
            $queryVars['preview'],
            $queryVars['robots'],
            $queryVars['favicon'],
            $queryVars['embed']
        );

        if (! empty($queryVars)) {
            return false;
        }

        return true;
    }

    /**
     * Check whether a page is:
     *  - in the same Coco group as the static front page, AND
     *  - using the default locale.
     *
     * @param int $postId
     * @return bool
     */
    private static function isDefaultLocaleHomeGroupPage(int $postId): bool
    {
        $frontId = (int) get_option('page_on_front');
        if ($frontId <= 0) {
            return false;
        }

        $frontGroupId = PostMeta::getPostGroupId($frontId);
        $postGroupId  = PostMeta::getPostGroupId($postId);

        if ($frontGroupId === null || $postGroupId === null) {
            return false;
        }

        if ($frontGroupId !== $postGroupId) {
            return false;
        }

        // Same group as front page → check if default locale.
        $locale = PostMeta::getPostLocale($postId);
        if ($locale === null || $locale === '') {
            // If no locale set, treat as default.
            $locale = Plugin::getDefaultLocale();
        }

        return $locale === Plugin::getDefaultLocale();
    }
}
