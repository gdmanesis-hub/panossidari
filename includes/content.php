<?php
/**
 * Loads the editable content into $settings, $rooms, $pages, $gallery and defines the contact constants.
 * The very first request seeds data/. When data/ cannot be written the site still renders, from the in-memory
 * seed ($contentSource === 'seed'), and the admin refuses to open.
 * Always include it from the global scope (every page and handler does): the content lives in globals.
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/store.php';
require_once __DIR__ . '/helpers.php';
require_once ROOT_DIR . '/tools/migrate-lib.php';

$contentSource = 'store';
if (!store_exists('settings')) {
    try {
        migrate_seed();
    } catch (StoreException $e) {
        error_log('content: seeding failed, rendering from the in-memory seed: ' . $e->getMessage());
        $contentSource = 'seed';
    }
}

function content_load(string $name): array
{
    global $contentSource;
    return $contentSource === 'seed' ? migrate_seed_data()[$name] : store_read($name);
}

$settings = content_load('settings');
$rooms = content_load('rooms');
$pages = content_load('pages');
$gallery = content_load('gallery')['items'] ?? [];

$_contact = $settings['contact'] ?? [];
// Recipient of both forms: a malformed stored value falls back to the address the site was built with
define('CONTACT_EMAIL', filter_var($_contact['email'] ?? null, FILTER_VALIDATE_EMAIL) ? (string) $_contact['email'] : 'info@katerinaaptssidari.com');
define('CONTACT_PHONE', (string) ($_contact['phone'] ?? ''));
define('CONTACT_PHONE_INTL', (string) ($_contact['phone_intl'] ?? ''));
define('CONTACT_ADDRESS', (string) ($_contact['address'] ?? ''));
define('CONTACT_COUNTRY', (string) ($_contact['country'] ?? ''));
// Printed into a script: anything but a well-formed id switches analytics off
define('GA4_ID', preg_match('/^G-[A-Z0-9]{4,20}\z/', (string) ($settings['ga4_id'] ?? '')) ? (string) $settings['ga4_id'] : '');
