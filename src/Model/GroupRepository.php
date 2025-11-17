<?php

declare(strict_types=1);

namespace Coco\MultilingualGroups\Model;

use wpdb;

final class GroupRepository
{
    private static function tableName(): string
    {
        global $wpdb;
        return $wpdb->prefix . 'coco_content_groups';
    }

    /**
     * Create/upgrade the groups table.
     */
    public static function createTable(): void
    {
        global $wpdb;

        $table = self::tableName();
        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE {$table} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            post_type VARCHAR(20) NOT NULL,
            is_home TINYINT(1) NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            PRIMARY KEY  (id),
            KEY post_type_home (post_type, is_home)
        ) {$charset_collate};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }

    public static function createGroup(string $postType): int
    {
        global $wpdb;

        $postType = sanitize_key($postType);
        if ($postType === '') {
            return 0;
        }

        $table = self::tableName();
        $now   = current_time('mysql');

        $inserted = $wpdb->insert(
            $table,
            [
                'post_type'  => $postType,
                'is_home'    => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [ '%s', '%d', '%s', '%s' ]
        );

        if ($inserted === false) {
            return 0;
        }

        return (int) $wpdb->insert_id;
    }

    public static function touchGroup(int $groupId): void
    {
        global $wpdb;

        $groupId = (int) $groupId;
        if ($groupId <= 0) {
            return;
        }

        $table = self::tableName();
        $wpdb->update(
            $table,
            [ 'updated_at' => current_time('mysql') ],
            [ 'id' => $groupId ],
            [ '%s' ],
            [ '%d' ]
        );
    }

    /**
     * Mark one group as "home group" for its post type, unmarking all others of the same type.
     */
    public static function setHomeGroup(int $groupId, string $postType): void
    {
        global $wpdb;

        $groupId  = (int) $groupId;
        $postType = sanitize_key($postType);

        if ($groupId <= 0 || $postType === '') {
            return;
        }

        $table = self::tableName();

        // Clear other home flags for this post type.
        $wpdb->update(
            $table,
            [ 'is_home' => 0 ],
            [ 'post_type' => $postType ],
            [ '%d' ],
            [ '%s' ]
        );

        // Mark the chosen group as home.
        $wpdb->update(
            $table,
            [
                'is_home'   => 1,
                'updated_at'=> current_time('mysql'),
            ],
            [
                'id'        => $groupId,
            ],
            [ '%d', '%s' ],
            [ '%d' ]
        );
    }

    /**
     * Unmark a specific group as home without touching others.
     */
    public static function clearHomeGroup(int $groupId, string $postType): void
    {
        global $wpdb;

        $groupId  = (int) $groupId;
        $postType = sanitize_key($postType);

        if ($groupId <= 0 || $postType === '') {
            return;
        }

        $table = self::tableName();

        $wpdb->update(
            $table,
            [ 'is_home' => 0 ],
            [ 'id' => $groupId, 'post_type' => $postType ],
            [ '%d' ],
            [ '%d', '%s' ]
        );
    }

    /**
     * Get the home group id for a given post type, if any.
     */
    public static function getHomeGroupIdForPostType(string $postType): ?int
    {
        global $wpdb;

        $postType = sanitize_key($postType);
        if ($postType === '') {
            return null;
        }

        $table = self::tableName();

        $sql = "SELECT id FROM {$table}
                WHERE post_type = %s AND is_home = 1
                ORDER BY id ASC
                LIMIT 1";

        $id = $wpdb->get_var($wpdb->prepare($sql, $postType));

        $id = (int) $id;
        return $id > 0 ? $id : null;
    }

    /**
     * Fetch all groups for a post type.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function getGroups(string $postType): array
    {
        global $wpdb;

        $postType = sanitize_key($postType);
        if ($postType === '') {
            return [];
        }

        $table = self::tableName();

        $sql = "SELECT id, post_type, is_home, created_at, updated_at
                FROM {$table}
                WHERE post_type = %s
                ORDER BY id ASC";

        $rows = $wpdb->get_results($wpdb->prepare($sql, $postType), ARRAY_A);

        return is_array($rows) ? $rows : [];
    }

    /**
     * Get posts for a group by locale.
     *
     * @param int $groupId
     * @param string $postType
     * @param string[] $locales
     * @return array<string,?array<string,mixed>>
     */
    public static function getGroupPosts(int $groupId, string $postType, array $locales): array
    {
        global $wpdb;

        $groupId = (int) $groupId;
        if ($groupId <= 0 || empty($locales)) {
            $byLocale = [];
            foreach ($locales as $loc) {
                $byLocale[$loc] = null;
            }
            return $byLocale;
        }

        $postType = sanitize_key($postType);
        if ($postType === '') {
            $byLocale = [];
            foreach ($locales as $loc) {
                $byLocale[$loc] = null;
            }
            return $byLocale;
        }

        $byLocale = [];
        foreach ($locales as $loc) {
            $byLocale[$loc] = null;
        }

        $postsTable = $wpdb->posts;
        $metaTable  = $wpdb->postmeta;

        $placeholders = implode(',', array_fill(0, count($locales), '%s'));

        $sql = "
            SELECT p.ID, p.post_title, p.post_status, lm.meta_value AS locale
            FROM {$postsTable} AS p
            INNER JOIN {$metaTable} AS gm
                ON gm.post_id = p.ID
               AND gm.meta_key = '_coco_group_id'
               AND gm.meta_value = %d
            INNER JOIN {$metaTable} AS lm
                ON lm.post_id = p.ID
               AND lm.meta_key = '_coco_locale'
            WHERE p.post_type = %s
              AND p.post_status IN ('publish','draft','pending','private')
              AND lm.meta_value IN ({$placeholders})
        ";

        $params = array_merge([$groupId, $postType], $locales);
        $rows   = $wpdb->get_results($wpdb->prepare($sql, $params), ARRAY_A);

        if (is_array($rows)) {
            foreach ($rows as $row) {
                $loc = isset($row['locale']) ? (string) $row['locale'] : '';
                if ($loc !== '' && array_key_exists($loc, $byLocale)) {
                    $byLocale[$loc] = $row;
                }
            }
        }

        return $byLocale;
    }
/**
 * Delete all groups for a given post type that no longer have any posts assigned.
 */
public static function deleteEmptyGroups(string $postType): void
{
    global $wpdb;

    $postType = sanitize_key($postType);
    if ($postType === '') {
        return;
    }

    $groupsTable = self::tableName();
    $metaTable   = $wpdb->postmeta;

    // Fetch all groups for this post type.
    $groups = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT id FROM {$groupsTable} WHERE post_type = %s",
            $postType
        ),
        ARRAY_A
    );

    if (!$groups) {
        return;
    }

    foreach ($groups as $g) {
        $gid = isset($g['id']) ? (int) $g['id'] : 0;
        if ($gid <= 0) {
            continue;
        }

        // Does any post still reference this group id?
        $count = (int) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM {$metaTable} WHERE meta_key = %s AND meta_value = %d",
                '_coco_group_id',
                $gid
            )
        );

        if ($count === 0) {
            $wpdb->delete(
                $groupsTable,
                ['id' => $gid],
                ['%d']
            );
        }
    }
}
}
