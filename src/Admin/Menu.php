<?php

declare(strict_types=1);

namespace Coco\MultilingualGroups\Admin;

use Coco\MultilingualGroups\Plugin;
use Coco\MultilingualGroups\Model\GroupRepository;
use Coco\MultilingualGroups\Meta\PostMeta;

final class Menu
{
    public static function init(): void
    {
        add_action('admin_menu', [self::class, 'registerMenu']);
        add_action('admin_enqueue_scripts', [self::class, 'enqueueAssets']);
    }

    public static function enqueueAssets(string $hook): void
    {
        // Only load on our plugin pages
        if (!str_contains($hook, 'coco-')) {
            return;
        }

        $pluginUrl = plugin_dir_url(dirname(__DIR__));
        
        // wp_enqueue_style(
        //     'coco-mg-admin',
        //     $pluginUrl . 'assets/admin/admin.css',
        //     [],
        //     Plugin::VERSION
        // );
        
        // wp_enqueue_script(
        //     'coco-mg-admin',
        //     $pluginUrl . 'assets/admin/admin.js',
        //     ['jquery'],
        //     Plugin::VERSION,
        //     true
        // );
        
        wp_localize_script('coco-mg-admin', 'cocoMgAdmin', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('coco_mg_admin'),
            'strings' => [
                'confirm' => __('Are you sure?', 'coco-mg'),
                'success' => __('Action completed successfully.', 'coco-mg'),
                'error' => __('An error occurred. Please try again.', 'coco-mg'),
            ],
        ]);
    }

    public static function registerMenu(): void
    {
        add_menu_page(
            __('Coco Content', 'coco-mg'),
            __('Coco Content', 'coco-mg'),
            'manage_options',
            'coco-content',
            [self::class, 'renderWelcome'],
            'dashicons-translation',
            58
        );

        $postTypes = Plugin::getSupportedPostTypes();
        foreach ($postTypes as $postType) {
            $obj   = get_post_type_object($postType);
            $label = $obj && isset($obj->labels->name) ? $obj->labels->name : ucfirst($postType);

            $slug = 'coco-groups-' . $postType;

            add_submenu_page(
                'coco-content',
                sprintf(__('%s Groups', 'coco-mg'), $label),
                sprintf(__('%s Groups', 'coco-mg'), $label),
                'edit_posts',
                $slug,
                [self::class, 'renderGroupsRouter']
            );
        }

        add_submenu_page(
            'coco-content',
            __('Readme & Usage', 'coco-mg'),
            __('Readme & Usage', 'coco-mg'),
            'manage_options',
            'coco-groups-readme',
            [self::class, 'renderReadme']
        );
    }

    public static function renderWelcome(): void
    {
        $locales            = Plugin::getLocales();
        $defaultLocale      = Plugin::getDefaultLocale();
        $supportedPostTypes = Plugin::getSupportedPostTypes();

        echo '<div class="wrap coco-mg-welcome coco-mg-modern">';
        
        // Header
        echo '<div class="coco-mg-header">';
        echo '<div class="coco-mg-header-content">';
        echo '<h1 class="coco-mg-title">';
        echo '<span class="coco-mg-icon">🌍</span>';
        echo esc_html__('Coco Content Manager', 'coco-mg');
        echo '</h1>';
        echo '<p class="coco-mg-subtitle">' . esc_html__('Manage multilingual content with ease', 'coco-mg') . '</p>';
        echo '</div>';
        echo '</div>';

        if (isset($_POST['coco_mg_settings_submit']) && check_admin_referer('coco_mg_settings')) {
            if (current_user_can('manage_options')) {
                self::saveSettings();
                echo '<div class="coco-mg-notice coco-mg-notice-success">';
                echo '<span class="coco-mg-notice-icon">✓</span>';
                echo '<p>' . esc_html__('Settings saved successfully.', 'coco-mg') . '</p>';
                echo '</div>';
                $locales            = Plugin::getLocales();
                $defaultLocale      = Plugin::getDefaultLocale();
                $supportedPostTypes = Plugin::getSupportedPostTypes();
            } else {
                echo '<div class="coco-mg-notice coco-mg-notice-error">';
                echo '<span class="coco-mg-notice-icon">✕</span>';
                echo '<p>' . esc_html__('You are not allowed to change these settings.', 'coco-mg') . '</p>';
                echo '</div>';
            }
        }

        if (isset($_GET['coco_mg_scan']) && $_GET['coco_mg_scan'] === '1' && check_admin_referer('coco_mg_scan')) {
            if (current_user_can('manage_options')) {
                $primaryLocale = isset($_GET['coco_mg_primary_locale']) ? sanitize_text_field((string) $_GET['coco_mg_primary_locale']) : $defaultLocale;
                if (!array_key_exists($primaryLocale, $locales)) {
                    $primaryLocale = $defaultLocale;
                }

                $results = self::runInitialScan($primaryLocale);
                echo '<div class="coco-mg-notice coco-mg-notice-success">';
                echo '<span class="coco-mg-notice-icon">✓</span>';
                echo '<p>';
                printf(
                    esc_html__('Scan completed (primary locale: %1$s). Processed %2$d posts, updated %3$d.', 'coco-mg'),
                    esc_html($primaryLocale),
                    (int) $results['processed'],
                    (int) $results['updated']
                );
                echo '</p></div>';
            } else {
                echo '<div class="coco-mg-notice coco-mg-notice-error">';
                echo '<span class="coco-mg-notice-icon">✕</span>';
                echo '<p>' . esc_html__('You are not allowed to run this scan.', 'coco-mg') . '</p>';
                echo '</div>';
            }
        }

        // Quick Stats Card
        echo '<div class="coco-mg-stats-grid">';
        
        echo '<div class="coco-mg-stat-card">';
        echo '<div class="coco-mg-stat-icon">🗣️</div>';
        echo '<div class="coco-mg-stat-content">';
        echo '<div class="coco-mg-stat-value">' . count($locales) . '</div>';
        echo '<div class="coco-mg-stat-label">' . esc_html__('Active Locales', 'coco-mg') . '</div>';
        echo '</div>';
        echo '</div>';
        
        echo '<div class="coco-mg-stat-card">';
        echo '<div class="coco-mg-stat-icon">📝</div>';
        echo '<div class="coco-mg-stat-content">';
        echo '<div class="coco-mg-stat-value">' . count($supportedPostTypes) . '</div>';
        echo '<div class="coco-mg-stat-label">' . esc_html__('Post Types', 'coco-mg') . '</div>';
        echo '</div>';
        echo '</div>';
        
        $totalGroups = 0;
        foreach ($supportedPostTypes as $pt) {
            $totalGroups += count(GroupRepository::getGroups($pt));
        }
        
        echo '<div class="coco-mg-stat-card">';
        echo '<div class="coco-mg-stat-icon">🔗</div>';
        echo '<div class="coco-mg-stat-content">';
        echo '<div class="coco-mg-stat-value">' . $totalGroups . '</div>';
        echo '<div class="coco-mg-stat-label">' . esc_html__('Content Groups', 'coco-mg') . '</div>';
        echo '</div>';
        echo '</div>';
        
        echo '</div>';

        // Settings Form
        echo '<div class="coco-mg-card">';
        echo '<div class="coco-mg-card-header">';
        echo '<h2 class="coco-mg-card-title">⚙️ ' . esc_html__('Configuration', 'coco-mg') . '</h2>';
        echo '</div>';
        echo '<div class="coco-mg-card-body">';
        
        echo '<form method="post" action="" class="coco-mg-form">';
        wp_nonce_field('coco_mg_settings');

        // Locales Section
        echo '<div class="coco-mg-form-section">';
        echo '<h3 class="coco-mg-form-section-title">🗣️ ' . esc_html__('Locales', 'coco-mg') . '</h3>';
        echo '<p class="coco-mg-form-description">' . esc_html__('Define your active locales. One per line, format: code: Label (e.g. en: English).', 'coco-mg') . '</p>';

        $localesLines = [];
        foreach ($locales as $code => $label) {
            $localesLines[] = $code . ': ' . $label;
        }

        echo '<div class="coco-mg-form-group">';
        echo '<textarea name="coco_mg_locales" rows="6" class="coco-mg-textarea" placeholder="en: English&#10;it: Italian&#10;fr: French">';
        echo esc_textarea(implode("\n", $localesLines));
        echo '</textarea>';
        echo '</div>';
        echo '</div>';

        // Post Types Section
        echo '<div class="coco-mg-form-section">';
        echo '<h3 class="coco-mg-form-section-title">📝 ' . esc_html__('Post Types', 'coco-mg') . '</h3>';
        echo '<p class="coco-mg-form-description">' . esc_html__('Choose which post types should participate in multilingual grouping.', 'coco-mg') . '</p>';

        $allTypes = get_post_types(['show_ui' => true], 'objects');
        echo '<div class="coco-mg-checkbox-grid">';
        foreach ($allTypes as $type => $obj) {
            $checked = in_array($type, $supportedPostTypes, true);
            echo '<label class="coco-mg-checkbox-card' . ($checked ? ' coco-mg-checkbox-card-checked' : '') . '">';
            printf(
                '<input type="checkbox" name="coco_mg_post_types[]" value="%s"%s />',
                esc_attr($type),
                checked($checked, true, false)
            );
            echo '<span class="coco-mg-checkbox-label">' . esc_html($obj->labels->name ?? $type) . '</span>';
            echo '<span class="coco-mg-checkbox-icon">✓</span>';
            echo '</label>';
        }
        echo '</div>';
        echo '</div>';

        echo '<div class="coco-mg-form-actions">';
        echo '<button type="submit" name="coco_mg_settings_submit" class="coco-mg-btn coco-mg-btn-primary">';
        echo '<span class="coco-mg-btn-icon">💾</span>';
        echo esc_html__('Save Settings', 'coco-mg');
        echo '</button>';
        echo '</div>';

        echo '</form>';
        echo '</div>';
        echo '</div>';

        // Initial Scan Card
        echo '<div class="coco-mg-card">';
        echo '<div class="coco-mg-card-header">';
        echo '<h2 class="coco-mg-card-title">🔍 ' . esc_html__('Initial Content Scan', 'coco-mg') . '</h2>';
        echo '</div>';
        echo '<div class="coco-mg-card-body">';
        
        echo '<p class="coco-mg-form-description">' . esc_html__('Assign existing pages/posts/services to Coco groups. Slugs that start with a locale prefix (e.g. en-, it-, fr-, de-) will use that locale. All other slugs will be treated as the chosen primary locale.', 'coco-mg') . '</p>';

        echo '<form method="get" action="" class="coco-mg-form">';
        echo '<input type="hidden" name="page" value="coco-content" />';
        echo '<input type="hidden" name="coco_mg_scan" value="1" />';

        echo '<div class="coco-mg-form-row">';
        echo '<div class="coco-mg-form-group">';
        echo '<label for="coco_mg_primary_locale" class="coco-mg-label">' . esc_html__('Primary locale for non-prefixed slugs', 'coco-mg') . '</label>';
        echo '<select name="coco_mg_primary_locale" id="coco_mg_primary_locale" class="coco-mg-select">';
        foreach ($locales as $code => $label) {
            printf(
                '<option value="%s"%s>%s</option>',
                esc_attr($code),
                selected($code, $defaultLocale, false),
                esc_html($label . ' (' . $code . ')')
            );
        }
        echo '</select>';
        echo '<p class="coco-mg-help-text">' . esc_html__('Example: If your primary language is Italian, choose "it" so all existing non-prefixed slugs are treated as Italian.', 'coco-mg') . '</p>';
        echo '</div>';
        echo '</div>';

        wp_nonce_field('coco_mg_scan');

        echo '<div class="coco-mg-form-actions">';
        echo '<button type="submit" class="coco-mg-btn coco-mg-btn-secondary">';
        echo '<span class="coco-mg-btn-icon">🔍</span>';
        echo esc_html__('Scan & Create Groups', 'coco-mg');
        echo '</button>';
        echo '</div>';

        echo '</form>';
        echo '</div>';
        echo '</div>';

        echo '</div>';
    }

    private static function saveSettings(): void
    {
        $rawLocales = isset($_POST['coco_mg_locales']) ? (string) wp_unslash($_POST['coco_mg_locales']) : '';
        $locales = [];

        foreach (preg_split('/\r?\n/', $rawLocales) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $parts = explode(':', $line, 2);
            $code  = sanitize_key(trim($parts[0] ?? ''));
            $label = trim($parts[1] ?? '');
            if ($code === '' || $label === '') {
                continue;
            }
            $locales[$code] = $label;
        }

        if (!$locales) {
            $locales = [
                'en' => 'English',
                'it' => 'Italian',
                'fr' => 'French',
                'de' => 'German',
            ];
        }

        update_option('coco_mg_locales', $locales);

        $rawTypes = isset($_POST['coco_mg_post_types']) ? (array) $_POST['coco_mg_post_types'] : [];
        $types = [];

        foreach ($rawTypes as $pt) {
            $pt = sanitize_key((string) $pt);
            if ($pt !== '') {
                $types[] = $pt;
            }
        }

        if (!$types) {
            $types = ['page', 'post'];
            if (post_type_exists('service')) {
                $types[] = 'service';
            }
        }

        update_option('coco_mg_post_types', $types);
    }

    private static function runInitialScan(string $primaryLocale): array
    {
        $processed = 0;
        $updated   = 0;

        $locales   = Plugin::getLocales();
        $postTypes = Plugin::getSupportedPostTypes();

        $groupsByBaseKey = [];

        foreach ($postTypes as $postType) {
            $posts = get_posts([
                'post_type'      => $postType,
                'posts_per_page' => -1,
                'post_status'    => ['publish', 'draft', 'pending', 'private'],
                'fields'         => 'ids',
            ]);

            if (!$posts) {
                continue;
            }

            foreach ($posts as $postId) {
                $postId = (int) $postId;
                $processed++;

                $slug = get_post_field('post_name', $postId);
                if (!$slug) {
                    continue;
                }

                $slug = (string) $slug;

                $matchedLocale = null;
                $baseKey       = $slug;

                foreach ($locales as $code => $label) {
                    $prefix = $code . '-';
                    if (str_starts_with($slug, $prefix)) {
                        $matchedLocale = $code;
                        $baseKey       = substr($slug, strlen($prefix));
                        break;
                    }
                }

                if (!$matchedLocale) {
                    $matchedLocale = $primaryLocale;
                    $baseKey       = $slug;
                }

                $baseKey = sanitize_title($baseKey);
                if ($baseKey === '') {
                    continue;
                }

                $key = $postType . '|' . $baseKey;

                $existingGroupId = PostMeta::getPostGroupId($postId);
                if ($existingGroupId) {
                    $groupId = $existingGroupId;
                    $groupsByBaseKey[$key] = $groupId;
                } elseif (isset($groupsByBaseKey[$key])) {
                    $groupId = (int) $groupsByBaseKey[$key];
                } else {
                    $groupId = GroupRepository::createGroup($postType);
                    $groupsByBaseKey[$key] = $groupId;
                }

                if ($groupId <= 0) {
                    continue;
                }

                update_post_meta($postId, '_coco_locale', $matchedLocale);
                update_post_meta($postId, '_coco_group_id', $groupId);
                GroupRepository::touchGroup($groupId);
                $updated++;
            }
        }

        return [
            'processed' => $processed,
            'updated'   => $updated,
        ];
    }

    public static function renderGroupsRouter(): void
    {
        $page = isset($_GET['page']) ? (string) $_GET['page'] : '';
        $postType = '';

        if (str_starts_with($page, 'coco-groups-')) {
            $postType = substr($page, strlen('coco-groups-'));
        }

        if ($postType === '') {
            echo '<div class="wrap coco-mg-modern"><h1>' . esc_html__('Coco Groups', 'coco-mg') . '</h1>';
            echo '<p>' . esc_html__('Unknown post type for this groups page.', 'coco-mg') . '</p></div>';
            return;
        }

        $obj   = get_post_type_object($postType);
        $label = $obj && isset($obj->labels->name) ? $obj->labels->name : ucfirst($postType);

        self::renderGroupsForPostType($postType, sprintf(__('%s Groups', 'coco-mg'), $label));
    }

    private static function renderGroupsForPostType(string $postType, string $title): void
    {
        $groups  = GroupRepository::getGroups($postType);
        $locales = Plugin::getLocales();

        echo '<div class="wrap coco-mg-groups coco-mg-modern">';
        
        // Header
        echo '<div class="coco-mg-header">';
        echo '<div class="coco-mg-header-content">';
        echo '<h1 class="coco-mg-title">' . esc_html($title) . '</h1>';
        echo '<p class="coco-mg-subtitle">' . esc_html__('Manage translation groups for your content', 'coco-mg') . '</p>';
        echo '</div>';
        echo '</div>';

        // Delete empty groups
        if (isset($_POST['coco_mg_delete_empty']) && check_admin_referer('coco_mg_delete_empty_' . $postType)) {
            if (current_user_can('manage_options')) {
                GroupRepository::deleteEmptyGroups($postType);
                echo '<div class="coco-mg-notice coco-mg-notice-success">';
                echo '<span class="coco-mg-notice-icon">✓</span>';
                echo '<p>' . esc_html__('Empty groups deleted.', 'coco-mg') . '</p>';
                echo '</div>';
                $groups  = GroupRepository::getGroups($postType);
            } else {
                echo '<div class="coco-mg-notice coco-mg-notice-error">';
                echo '<span class="coco-mg-notice-icon">✕</span>';
                echo '<p>' . esc_html__('You are not allowed to delete groups.', 'coco-mg') . '</p>';
                echo '</div>';
            }
        }

        // Handle home group actions
        if (isset($_GET['coco_mg_home_action'], $_GET['group_id'], $_GET['_coco_mg_home_nonce'])) {
            $action   = (string) $_GET['coco_mg_home_action'];
            $groupId  = (int) $_GET['group_id'];
            $nonce    = (string) $_GET['_coco_mg_home_nonce'];

            if (wp_verify_nonce($nonce, 'coco_mg_home_' . $postType) && current_user_can('manage_options')) {
                if ($action === 'set' && $groupId > 0) {
                    GroupRepository::setHomeGroup($groupId, $postType);
                    echo '<div class="coco-mg-notice coco-mg-notice-success">';
                    echo '<span class="coco-mg-notice-icon">✓</span>';
                    echo '<p>' . esc_html__('Home group set for this post type.', 'coco-mg') . '</p>';
                    echo '</div>';
                    $groups  = GroupRepository::getGroups($postType);
                } elseif ($action === 'unset' && $groupId > 0) {
                    GroupRepository::clearHomeGroup($groupId, $postType);
                    echo '<div class="coco-mg-notice coco-mg-notice-success">';
                    echo '<span class="coco-mg-notice-icon">✓</span>';
                    echo '<p>' . esc_html__('Home group unset for this group.', 'coco-mg') . '</p>';
                    echo '</div>';
                    $groups  = GroupRepository::getGroups($postType);
                }
            } else {
                echo '<div class="coco-mg-notice coco-mg-notice-error">';
                echo '<span class="coco-mg-notice-icon">✕</span>';
                echo '<p>' . esc_html__('You are not allowed to modify the home group.', 'coco-mg') . '</p>';
                echo '</div>';
            }
        }

        // Handle move post action
         if (
            isset($_POST['coco_mg_move_submit'], $_POST['group_id'], $_POST['post_id'], $_POST['locale']) &&
            check_admin_referer('coco_mg_move_' . $postType)
        ) {
            $groupId = (int) $_POST['group_id'];
            $postId  = (int) $_POST['post_id'];
            $locale  = sanitize_key((string) $_POST['locale']);

            if ($groupId > 0 && $postId > 0 && $locale !== '' && current_user_can('edit_post', $postId)) {
                update_post_meta($postId, PostMeta::META_GROUP, $groupId);
                update_post_meta($postId, PostMeta::META_LOCALE, $locale);
                GroupRepository::touchGroup($groupId);

                echo '<div class="coco-mg-notice coco-mg-notice-success">';
                echo '<span class="coco-mg-notice-icon">✓</span>';
                echo '<p>' . esc_html__('Post moved into group.', 'coco-mg') . '</p>';
                echo '</div>';
            } else {
                echo '<div class="coco-mg-notice coco-mg-notice-error">';
                echo '<span class="coco-mg-notice-icon">✕</span>';
                echo '<p>' . esc_html__('Unable to move post into group.', 'coco-mg') . '</p>';
                echo '</div>';
            }
        }
  if (
            isset(
                $_POST['coco_mg_clone_submit'],
                $_POST['group_id'],
                $_POST['source_post_id'],
                $_POST['target_locale']
            ) && check_admin_referer('coco_mg_clone_' . $postType)
        ) {
            $groupId      = (int) $_POST['group_id'];
            $sourcePostId = (int) $_POST['source_post_id'];
            $targetLocale = sanitize_key((string) $_POST['target_locale']);

            if (
                $groupId > 0 &&
                $sourcePostId > 0 &&
                $targetLocale !== '' &&
                current_user_can('edit_post', $sourcePostId)
            ) {
                $newPostId = self::clonePostToLocale(
                    $sourcePostId,
                    $groupId,
                    $targetLocale,
                    $postType
                );

                if ($newPostId > 0) {
                    GroupRepository::touchGroup($groupId);

                    echo '<div class="coco-mg-notice coco-mg-notice-success">';
                    echo '<span class="coco-mg-notice-icon">✓</span>';
                    echo '<p>' . esc_html__(
                        'New translation created from existing post.',
                        'coco-mg'
                    ) . '</p>';
                    echo '</div>';
                } else {
                    echo '<div class="coco-mg-notice coco-mg-notice-error">';
                    echo '<span class="coco-mg-notice-icon">✕</span>';
                    echo '<p>' . esc_html__(
                        'Unable to clone post into this locale.',
                        'coco-mg'
                    ) . '</p>';
                    echo '</div>';
                }
            } else {
                echo '<div class="coco-mg-notice coco-mg-notice-error">';
                echo '<span class="coco-mg-notice-icon">✕</span>';
                echo '<p>' . esc_html__(
                    'You are not allowed to clone this post.',
                    'coco-mg'
                ) . '</p>';
                echo '</div>';
            }
        }



        // Toolbar
        echo '<div class="coco-mg-toolbar">';
        echo '<form method="post">';
        wp_nonce_field('coco_mg_delete_empty_' . $postType);
        echo '<button type="submit" name="coco_mg_delete_empty" class="coco-mg-btn coco-mg-btn-secondary">';
        echo '<span class="coco-mg-btn-icon">🗑️</span>';
        echo esc_html__('Delete Empty Groups', 'coco-mg');
        echo '</button>';
        echo '</form>';
        echo '</div>';

        if (!$groups) {
            echo '<div class="coco-mg-empty-state">';
            echo '<div class="coco-mg-empty-icon">📭</div>';
            echo '<h3>' . esc_html__('No groups found yet', 'coco-mg') . '</h3>';
            echo '<p>' . esc_html__('Create or edit a post in this post type and it will appear here.', 'coco-mg') . '</p>';
            echo '</div>';
            echo '</div>';
            return;
        }

        // Groups Table
        echo '<div class="coco-mg-table-container">';
        echo '<table class="coco-mg-table">';
        echo '<thead><tr>';
        echo '<th class="coco-mg-th-narrow">' . esc_html__('Group ID', 'coco-mg') . '</th>';
        echo '<th class="coco-mg-th-narrow">' . esc_html__('Type', 'coco-mg') . '</th>';
        echo '<th class="coco-mg-th-medium">' . esc_html__('Home', 'coco-mg') . '</th>';
        foreach ($locales as $code => $label) {
            echo '<th class="coco-mg-th-locale">';
            echo '<span class="coco-mg-locale-badge">' . esc_html($code) . '</span> ';
            echo esc_html($label);
            echo '</th>';
        }
        echo '</tr></thead><tbody>';

        foreach ($groups as $group) {
            $groupId = (int) ($group['id'] ?? 0);
            if ($groupId <= 0) {
                continue;
            }

            $isHome = !empty($group['is_home']);
            $rowPosts = GroupRepository::getGroupPosts($groupId, $postType, array_keys($locales));

            echo '<tr class="coco-mg-table-row">';
            echo '<td class="coco-mg-td-id">#' . esc_html((string) $groupId) . '</td>';
            echo '<td class="coco-mg-td-type">' . esc_html($postType) . '</td>';

            // Home group column
            echo '<td class="coco-mg-td-home">';
            $homeNonce = wp_create_nonce('coco_mg_home_' . $postType);
            if ($isHome) {
                echo '<span class="coco-mg-badge coco-mg-badge-success">🏠 ' . esc_html__('Home', 'coco-mg') . '</span><br />';
                $unsetUrl = add_query_arg(
                    [
                        'page'                 => 'coco-groups-' . $postType,
                        'coco_mg_home_action'  => 'unset',
                        'group_id'             => $groupId,
                        '_coco_mg_home_nonce'  => $homeNonce,
                    ],
                    admin_url('admin.php')
                );
                echo '<a href="' . esc_url($unsetUrl) . '" class="coco-mg-link coco-mg-link-danger">' . esc_html__('Unset', 'coco-mg') . '</a>';
            } else {
                $setUrl = add_query_arg(
                    [
                        'page'                 => 'coco-groups-' . $postType,
                        'coco_mg_home_action'  => 'set',
                        'group_id'             => $groupId,
                        '_coco_mg_home_nonce'  => $homeNonce,
                    ],
                    admin_url('admin.php')
                );
                echo '<a href="' . esc_url($setUrl) . '" class="coco-mg-link">' . esc_html__('Set as home', 'coco-mg') . '</a>';
            }
            echo '</td>';

            foreach ($locales as $code => $label) {
                $postRow = $rowPosts[$code] ?? null;

                if ($postRow) {
                    $postId = (int) $postRow['ID'];
                    $titleP = $postRow['post_title'] ?: sprintf('[ID %d]', $postId);
                    $status = $postRow['post_status'];

                    $editUrl = get_edit_post_link($postId, '');
                    $viewUrl = get_permalink($postId);

                    $statusClass = match($status) {
                        'publish' => 'success',
                        'draft' => 'warning',
                        'pending' => 'info',
                        default => 'default'
                    };

                    echo '<td class="coco-mg-td-post">';
                    echo '<div class="coco-mg-post-card">';
                    echo '<div class="coco-mg-post-title">' . esc_html(substr( $titleP, 0, 50 )) . '</div>';
                    echo '<span class="coco-mg-badge coco-mg-badge-' . $statusClass . '">' . esc_html($status) . '</span>';
                    echo '<div class="coco-mg-post-actions">';
                    echo '<a href="' . esc_url($editUrl) . '" class="coco-mg-link">✏️ ' . esc_html__('Edit', 'coco-mg') . '</a>';
                    echo '<a href="' . esc_url($viewUrl) . '" target="_blank" rel="noopener" class="coco-mg-link">👁️ ' . esc_html__('View', 'coco-mg') . '</a>';
                    echo '</div>';
                    echo '</div>';
                    echo '</td>';
                } else {
 $createUrl = add_query_arg(
                        [
                            'post_type'     => $postType,
                            'coco_locale'   => $code,
                            'coco_group_id' => $groupId,
                        ],
                        admin_url('post-new.php')
                    );

                    echo '<td class="coco-mg-td-missing">';
                    echo '<div class="coco-mg-missing-card">';
                    echo '<div class="coco-mg-missing-icon">📝</div>';
                    echo '<div class="coco-mg-missing-label">' . esc_html__('Missing', 'coco-mg') . '</div>';
                    echo '<a href="' . esc_url($createUrl) . '" class="coco-mg-btn coco-mg-btn-small coco-mg-btn-primary">';
                    echo '+ ' . esc_html__('Create', 'coco-mg');
                    echo '</a>';

                    // Move existing post form (any post with this locale)
                    $postsForLocale = get_posts([
                        'post_type'      => $postType,
                        'posts_per_page' => 50,
                        'post_status'    => ['publish','draft','pending','private'],
                        'meta_key'       => PostMeta::META_LOCALE,
                        'meta_value'     => $code,
                        'fields'         => 'ids',
                    ]);

                    if ($postsForLocale) {
                        echo '<div class="coco-mg-move-form">';
                        echo '<form method="post">';
                        wp_nonce_field('coco_mg_move_' . $postType);
                        echo '<input type="hidden" name="group_id" value="' . esc_attr((string) $groupId) . '" />';
                        echo '<input type="hidden" name="locale" value="' . esc_attr($code) . '" />';
                        echo '<select name="post_id" class="coco-mg-select-small">';
                        foreach ($postsForLocale as $pid) {
                            $title = get_the_title($pid);
                            if ($title === '') {
                                $title = sprintf('[ID %d]', $pid);
                            }
                            printf(
                                '<option value="%d">%s</option>',
                                (int) $pid,
                                esc_html($title)
                            );
                        }
                        echo '</select>';
                        echo '<button type="submit" name="coco_mg_move_submit" class="coco-mg-btn coco-mg-btn-small coco-mg-btn-secondary">';
                        echo '↪️ ' . esc_html__('Move', 'coco-mg');
                        echo '</button>';
                        echo '</form>';
                        echo '</div>';
                    }

                    // NEW: Clone from an existing locale in this group
                    $sourceOptions = [];
                    foreach ($rowPosts as $locCode => $info) {
                        if (! empty($info['ID'])) {
                            $sourceOptions[$locCode] = $info;
                        }
                    }

                    if (! empty($sourceOptions)) {
                        echo '<div class="coco-mg-clone-form" style="margin-top:12px;padding-top:12px;border-top:1px dashed var(--coco-border);width:100%;">';
                        echo '<form method="post">';
                        wp_nonce_field('coco_mg_clone_' . $postType);
                        echo '<input type="hidden" name="group_id" value="' . esc_attr((string) $groupId) . '" />';
                        echo '<input type="hidden" name="target_locale" value="' . esc_attr($code) . '" />';

                        $fieldId = 'coco-mg-clone-' . (int) $groupId . '-' . esc_attr($code);
                        echo '<label class="screen-reader-text" for="' . esc_attr($fieldId) . '">';
                        echo esc_html__('Clone from locale', 'coco-mg');
                        echo '</label>';

                        echo '<select id="' . esc_attr($fieldId) . '" name="source_post_id" class="coco-mg-select-small">';
                        foreach ($sourceOptions as $locCode => $info) {
                            $pid   = (int) ($info['ID'] ?? 0);
                            if ($pid <= 0) {
                                continue;
                            }
                            $localeLabel = $locales[$locCode] ?? strtoupper($locCode);
                            $title       = get_the_title($pid);
                            if ($title === '') {
                                $title = sprintf('[ID %d]', $pid);
                            }
                            printf(
                                '<option value="%d">%s – %s</option>',
                                $pid,
                                esc_html($localeLabel),
                                esc_html($title)
                            );
                        }
                        echo '</select>';

                        echo '<button type="submit" name="coco_mg_clone_submit" class="coco-mg-btn coco-mg-btn-small coco-mg-btn-secondary">';
                        echo '📄 ' . esc_html__('Clone from group', 'coco-mg');
                        echo '</button>';

                        echo '</form>';
                        echo '</div>';
                    }

                    echo '</div>';
                    echo '</td>';
                }
            }

            echo '</tr>';
        }

        echo '</tbody></table>';
        echo '</div>';
        echo '</div>';
    }

    public static function renderReadme(): void
    {
        ?>
        <div class="wrap coco-mg-readme coco-mg-modern">
            <div class="coco-mg-header">
                <div class="coco-mg-header-content">
                    <h1 class="coco-mg-title">📚 <?php esc_html_e('Readme & Usage', 'coco-mg'); ?></h1>
                    <p class="coco-mg-subtitle"><?php esc_html_e('Complete guide to using Coco Multilingual Groups', 'coco-mg'); ?></p>
                </div>
            </div>

            <div class="coco-mg-card">
                <div class="coco-mg-card-body coco-mg-readme-content">
                    <p class="coco-mg-intro">
                        <?php esc_html_e('This page explains how to use Coco Multilingual Groups for pages, posts and custom post types with multiple locales such as English (en), Italian (it), French (fr), German (de), and any others you add in settings.', 'coco-mg'); ?>
                    </p>

                    <div class="coco-mg-readme-section">
                        <h2>1️⃣ Core Concepts</h2>
                        <ul class="coco-mg-readme-list">
                            <li><strong>Group ID</strong> – links all translations of the same logical page/post (e.g. EN/IT/FR/DE variants).</li>
                            <li><strong>Locale</strong> – stored in post meta <code>_coco_locale</code> (e.g. <code>en</code>, <code>it</code>, <code>fr</code>, <code>de</code>).</li>
                            <li><strong>Group mapping</strong> – stored in post meta <code>_coco_group_id</code>. One post per locale in each group.</li>
                            <li><strong>Homepage group</strong> – optional flag on a group (for pages) indicating that all its locales are considered "homepages" and should use <code>/</code> instead of a slug.</li>
                        </ul>

                        <div class="coco-mg-callout coco-mg-callout-info">
                            <strong>💡 Tip:</strong> You manage groups via <strong>Coco Content → {Post type} Groups</strong>, e.g. <strong>Page Groups</strong>, <strong>Post Groups</strong>, or any custom post type you enabled in the settings.
                        </div>
                    </div>

                    <div class="coco-mg-readme-section">
                        <h2>2️⃣ Locales &amp; Post Types Configuration</h2>
                        <p>Go to <strong>Coco Content → Coco Content</strong> (the main page) to configure:</p>
                        
                        <h3>Locales</h3>
                        <p>Each line in the format <code>code: Label</code>, for example:</p>
                        <pre class="coco-mg-code-block"><code>en: English
it: Italian
fr: French
de: German</code></pre>

                        <h3>Post Types</h3>
                        <p>Check which post types (page, post, service, etc.) should be grouped translationally.</p>

                        <div class="coco-mg-callout coco-mg-callout-warning">
                            <strong>⚠️ Note:</strong> The first locale in the list is treated as the <strong>default locale</strong> (used as a fallback by helpers).
                        </div>
                    </div>

                    <div class="coco-mg-readme-section">
                        <h2>3️⃣ Homepage Group</h2>
                        <p>For pages, you can mark exactly one group as the <strong>homepage group</strong> via <strong>Coco Content → Page Groups</strong>:</p>
                        <ul class="coco-mg-readme-list">
                            <li>In the table, locate the row representing your home pages (EN/IT/FR/DE variants).</li>
                            <li>Click <strong>"Set as homepage group"</strong> in the "Home" column.</li>
                        </ul>

                        <p><strong>Once set:</strong></p>
                        <ul class="coco-mg-readme-list">
                            <li>All pages in this group (for all locales) behave as "home" from the plugin's perspective.</li>
                            <li>Their permalinks are collapsed to <code>/</code> (no slug).</li>
                            <li>If someone visits <code>/some-home-slug</code>, WordPress will be redirected to <code>/</code>.</li>
                        </ul>
                    </div>

                    <div class="coco-mg-readme-section">
                        <h2>4️⃣ Language Switcher Shortcode</h2>
                        <p>Use the shortcode <code>[coco_lang_switcher]</code> to display a language switcher on a page.</p>
                        <pre class="coco-mg-code-block"><code>[coco_lang_switcher]</code></pre>

                        <p><strong>Examples of usage:</strong></p>
                        <ul class="coco-mg-readme-list">
                            <li>Place it inside the content via the <strong>Shortcode block</strong> (Gutenberg).</li>
                            <li>Place it in a PHP template: <code>&lt;?php echo do_shortcode('[coco_lang_switcher]'); ?&gt;</code></li>
                        </ul>
                    </div>

                    <div class="coco-mg-readme-section">
                        <h2>5️⃣ Template Helpers</h2>
                        <p>The plugin exposes global template helpers for locale-aware layouts.</p>

                        <h3>5.1. Detect Current Locale</h3>
                        <pre class="coco-mg-code-block"><code>&lt;?php
$locale = coco_current_locale();

if (coco_is_locale('en')) {
    // English layout
} elseif (coco_is_locale('it')) {
    // Italian layout
}
?&gt;</code></pre>

                        <h3>5.2. Locale-aware Menus</h3>
                        <p>Register menu locations in your theme:</p>
                        <pre class="coco-mg-code-block"><code>register_nav_menus([
    'primary_en' =&gt; 'Primary (English)',
    'primary_it' =&gt; 'Primary (Italian)',
    'primary_fr' =&gt; 'Primary (French)',
    'primary_de' =&gt; 'Primary (German)',
]);</code></pre>

                        <p>Then, in your header template:</p>
                        <pre class="coco-mg-code-block"><code>&lt;?php
if (function_exists('coco_render_menu_for_locale')) {
    coco_render_menu_for_locale('primary');
}
?&gt;</code></pre>

                        <p>Or use the shortcode:</p>
                        <pre class="coco-mg-code-block"><code>[coco_menu location="primary" fallback="primary_en"]</code></pre>

                        <h3>5.3. Locale-aware Footer Partials</h3>
                        <pre class="coco-mg-code-block"><code>&lt;?php if (coco_is_locale('en')): ?&gt;
    &lt;?php get_template_part('template-parts/footer/footer', 'en'); ?&gt;
&lt;?php elseif (coco_is_locale('it')): ?&gt;
    &lt;?php get_template_part('template-parts/footer/footer', 'it'); ?&gt;
&lt;?php endif; ?&gt;</code></pre>
                    </div>

                    <div class="coco-mg-readme-section">
                        <h2>6️⃣ Hreflang Tags</h2>
                        <p>The plugin automatically outputs <code>&lt;link rel="alternate" hreflang="..."&gt;</code> tags in <code>&lt;head&gt;</code> for all translations in a group, plus an <code>x-default</code> for the first configured locale.</p>
                    </div>

                    <div class="coco-mg-callout coco-mg-callout-success">
                        <strong>✨ Pro Tip:</strong> You can safely add new locales (e.g. de) or remove ones (e.g. fr) later via settings without touching theme code – the helpers and groups will automatically follow your configuration.
                    </div>
                </div>
            </div>
        </div>
        <?php
    }




/**
     * Clone a post into a new locale inside an existing group.
     *
     * - Copies title, content, excerpt, parent, menu_order
     * - Duplicates meta (except Coco meta + a few editor keys)
     * - Copies taxonomies
     * - Sets new locale + group id
     * - Returns new post ID or 0 on failure
     */
    private static function clonePostToLocale(
        int $sourcePostId,
        int $groupId,
        string $locale,
        string $postType
    ): int {
        $source = get_post($sourcePostId);

        if (! $source instanceof \WP_Post) {
            return 0;
        }

        if ($source->post_type !== $postType) {
            return 0;
        }

        $currentUser = get_current_user_id();

        $newPostData = [
            'post_type'     => $postType,
            'post_status'   => 'draft',
            'post_title'    => $source->post_title,
            'post_content'  => $source->post_content,
            'post_excerpt'  => $source->post_excerpt,
            'post_author'   => $currentUser ?: $source->post_author,
            'post_parent'   => $source->post_parent,
            'menu_order'    => $source->menu_order,
            'post_password' => '',
        ];

        // Generate a unique slug with locale suffix, e.g. contact-us-fr
        $baseSlug = $source->post_name !== ''
            ? $source->post_name
            : sanitize_title($source->post_title);

        if ($baseSlug !== '') {
            $slug = $baseSlug . '-' . $locale;
            $newPostData['post_name'] = wp_unique_post_slug(
                $slug,
                0,
                'draft',
                $postType,
                0
            );
        }

        $newPostId = wp_insert_post($newPostData, true);

        if (! $newPostId || is_wp_error($newPostId)) {
            return 0;
        }

        // Copy post meta
        $allMeta = get_post_meta($sourcePostId);

        foreach ($allMeta as $key => $values) {
            // Skip Coco meta (we set them fresh) and some editor/system keys
            if (in_array(
                $key,
                [
                    PostMeta::META_LOCALE,
                    PostMeta::META_GROUP,
                    '_edit_lock',
                    '_edit_last',
                    '_wp_old_slug',
                ],
                true
            )) {
                continue;
            }

            foreach ($values as $value) {
                add_post_meta(
                    $newPostId,
                    $key,
                    maybe_unserialize($value)
                );
            }
        }

        // Set Coco meta for the new translation
        update_post_meta($newPostId, PostMeta::META_GROUP, $groupId);
        update_post_meta($newPostId, PostMeta::META_LOCALE, $locale);

        // Copy taxonomies
        $taxonomies = get_object_taxonomies($postType, 'names');
        foreach ($taxonomies as $taxonomy) {
            $terms = wp_get_object_terms(
                $sourcePostId,
                $taxonomy,
                ['fields' => 'ids']
            );

            if (! is_wp_error($terms) && ! empty($terms)) {
                wp_set_object_terms(
                    $newPostId,
                    $terms,
                    $taxonomy,
                    false
                );
            }
        }

        /**
         * Hook for future AI translation or other automation.
         *
         * @param int    $newPostId
         * @param int    $sourcePostId
         * @param string $locale
         * @param string $postType
         */
        do_action(
            'coco_mg_post_cloned',
            $newPostId,
            $sourcePostId,
            $locale,
            $postType
        );

        return $newPostId;
    }

}