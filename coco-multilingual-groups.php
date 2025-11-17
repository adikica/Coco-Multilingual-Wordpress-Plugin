<?php
/**
 * Plugin Name: Coco Multilingual Groups
 * Description: Lightweight multilingual grouping (group-id based) for pages, posts, and custom post types with language switcher, hreflang, and template helpers.
 * Version: 1.0.16
 * Author: Coco
 */

declare(strict_types=1);

use Coco\MultilingualGroups\Model\GroupRepository;
use Coco\MultilingualGroups\Plugin;

if (!defined('ABSPATH')) {
    exit;
}

// Plugin path/url constants.
if (!defined('COCO_MG_PLUGIN_FILE')) {
    define('COCO_MG_PLUGIN_FILE', __FILE__);
}
if (!defined('COCO_MG_PLUGIN_PATH')) {
    define('COCO_MG_PLUGIN_PATH', plugin_dir_path(__FILE__));
}
if (!defined('COCO_MG_PLUGIN_URL')) {
    define('COCO_MG_PLUGIN_URL', plugin_dir_url(__FILE__));
}

// Simple PSR-4 style autoloader for our namespace.
spl_autoload_register(function (string $class): void {
    $prefix = 'Coco\\MultilingualGroups\\';
    $len    = strlen($prefix);

    if (strncmp($class, $prefix, $len) !== 0) {
        return;
    }

    $relative = substr($class, $len);
    $file     = __DIR__ . '/src/' . str_replace('\\', '/', $relative) . '.php';

    if (file_exists($file)) {
        require $file;
    }
});

// Template tags & helpers (global functions + shortcodes).
require_once __DIR__ . '/src/template-tags.php';

// Activation: ensure DB table exists (and upgraded if needed).
register_activation_hook(__FILE__, function (): void {
    GroupRepository::createTable();
});

// Bootstrap plugin once all plugins are loaded.
add_action('plugins_loaded', [Plugin::class, 'init']);
