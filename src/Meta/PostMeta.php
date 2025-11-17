<?php
declare(strict_types=1);

namespace Coco\MultilingualGroups\Meta;

use Coco\MultilingualGroups\Plugin;
use Coco\MultilingualGroups\Model\GroupRepository;
use WP_Post;

final class PostMeta
{
    public const META_LOCALE = '_coco_locale';
    public const META_GROUP  = '_coco_group_id';

    private static ?string $newPostLocale = null;
    private static ?int $newPostGroupId   = null;

    public static function init(): void
    {
        // Capture ?coco_locale & ?coco_group_id on "Add New" screens.
        add_action('load-post-new.php', [self::class, 'captureNewPostDefaults']);

        // Meta box on posts / pages / CPTs.
        add_action('add_meta_boxes', [self::class, 'registerMetaBox']);

        // Save handler.
        add_action('save_post', [self::class, 'saveMeta'], 10, 2);
    }

    /**
     * Read defaults from query string when opening post-new.php.
     */
    public static function captureNewPostDefaults(): void
    {
        self::$newPostLocale = isset($_GET['coco_locale'])
            ? sanitize_key((string) $_GET['coco_locale'])
            : null;

        self::$newPostGroupId = isset($_GET['coco_group_id'])
            ? (int) $_GET['coco_group_id']
            : null;
    }

    /**
     * Register the "Coco Multilingual" meta box for supported post types.
     */
    public static function registerMetaBox(string $postType): void
    {
        if (! in_array($postType, Plugin::getSupportedPostTypes(), true)) {
            return;
        }

        add_meta_box(
            'coco_ml_meta',
            __('Coco Multilingual', 'coco-mg'),
            [self::class, 'renderMetaBox'],
            $postType,
            'side',
            'high'
        );
    }

    /**
     * Render the meta box.
     */
    public static function renderMetaBox(WP_Post $post): void
    {
        $locales       = Plugin::getLocales();
        $defaultLocale = Plugin::getDefaultLocale();

        $savedLocale = get_post_meta($post->ID, self::META_LOCALE, true);
        $savedGroup  = (int) get_post_meta($post->ID, self::META_GROUP, true);

        $locale  = $savedLocale ?: (self::$newPostLocale ?: $defaultLocale);
        $groupId = $savedGroup > 0
            ? $savedGroup
            : ((self::$newPostGroupId !== null && self::$newPostGroupId > 0) ? self::$newPostGroupId : 0);

        wp_nonce_field('coco_ml_meta_' . $post->ID, 'coco_ml_meta_nonce');

        echo '<p><label for="coco_locale"><strong>' . esc_html__('Locale', 'coco-mg') . '</strong></label><br />';
        echo '<select name="coco_locale" id="coco_locale" style="width:100%;">';
        foreach ($locales as $key => $label) {
            printf(
                '<option value="%s"%s>%s</option>',
                esc_attr($key),
                selected($locale, $key, false),
                esc_html($label . ' (' . $key . ')')
            );
        }
        echo '</select></p>';

        // Persist group id on save.
        echo '<input type="hidden" name="coco_group_id" value="' . esc_attr((string) $groupId) . '" />';

        if ($groupId > 0) {
            echo '<p><strong>' . esc_html__('Group ID', 'coco-mg') . ':</strong> ' . esc_html((string) $groupId) . '</p>';
            echo '<p><label><input type="checkbox" name="coco_group_remove" value="1" /> ' .
                esc_html__('Remove this post from its group', 'coco-mg') .
                '</label></p>';
        } else {
            echo '<p><em>' . esc_html__('New group will be created on save.', 'coco-mg') . '</em></p>';
        }
    }

    /**
     * Save locale + group meta.
     */
    public static function saveMeta(int $postId, WP_Post $post): void
    {
        if (! in_array($post->post_type, Plugin::getSupportedPostTypes(), true)) {
            return;
        }

        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        if (
            ! isset($_POST['coco_ml_meta_nonce']) ||
            ! wp_verify_nonce((string) $_POST['coco_ml_meta_nonce'], 'coco_ml_meta_' . $postId)
        ) {
            return;
        }

        $locales       = Plugin::getLocales();
        $defaultLocale = Plugin::getDefaultLocale();

        $rawLocale = isset($_POST['coco_locale']) ? (string) $_POST['coco_locale'] : '';
        $locale    = array_key_exists($rawLocale, $locales) ? $rawLocale : $defaultLocale;

        $removeFromGroup = ! empty($_POST['coco_group_remove']);

        $existingGroupId = self::getPostGroupId($postId) ?? 0;
        $rawGroupId      = isset($_POST['coco_group_id']) ? (int) $_POST['coco_group_id'] : 0;

        if ($removeFromGroup) {
            // Detach from group completely.
            delete_post_meta($postId, self::META_GROUP);
            delete_post_meta($postId, self::META_LOCALE);
            return;
        }

        if ($rawGroupId > 0) {
            $groupId = $rawGroupId;
        } elseif ($existingGroupId > 0) {
            $groupId = $existingGroupId;
        } else {
            $groupId = GroupRepository::createGroup($post->post_type);
        }

        if ($groupId <= 0) {
            return;
        }

        update_post_meta($postId, self::META_LOCALE, $locale);
        update_post_meta($postId, self::META_GROUP, $groupId);

        GroupRepository::touchGroup($groupId);
    }

    /**
     * Get the stored locale for a post, if any.
     */
    public static function getPostLocale(int $postId): ?string
    {
        $locale = get_post_meta($postId, self::META_LOCALE, true);
        return is_string($locale) && $locale !== '' ? $locale : null;
    }

    /**
     * Get the group id for a post, if any.
     */
    public static function getPostGroupId(int $postId): ?int
    {
        $group = get_post_meta($postId, self::META_GROUP, true);
        $id    = (int) $group;
        return $id > 0 ? $id : null;
    }
}
