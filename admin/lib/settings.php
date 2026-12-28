<?php
/**
 * Settings screen (Ρυθμίσεις): checks on top of the schema form and a change-only save.
 * These values reach the mail recipient (CONTACT_EMAIL), tel:/mailto: hrefs and a script (the GA4 id), so they are validated tightly here; the templates escape them as well.
 */

// Every pattern ends in \z: $ would also match before a trailing newline
const SETTINGS_GA4_PATTERN = '/^G-[A-Z0-9]{4,20}\z/';
const SETTINGS_INTL_PHONE_PATTERN = '/^\+\d{8,15}\z/';
/** A phone number as shown: digits, spaces and + ( ) - . / (at least 5 digits is checked separately). */
const SETTINGS_PHONE_PATTERN = '#^[0-9+()./\- ]+\z#';
/** Plain addresses only: no "?", "&" or quotes that would turn a mailto: link into something else. */
const SETTINGS_EMAIL_PATTERN = '/^[A-Za-z0-9._%+\-]+@[A-Za-z0-9](?:[A-Za-z0-9\-]*[A-Za-z0-9])?(?:\.[A-Za-z0-9](?:[A-Za-z0-9\-]*[A-Za-z0-9])?)+\z/';
/** One submit of the settings form (prefix 's'): the data to save, or to re-render with the recorded errors. */
function settings_submit(array $stored): array
{
    $data = schema_form_submit(settings_fields(), 's', $stored);
    if (isset(form_errors()[SCHEMA_END_FIELD])) {
        return $data;
    }
    return settings_check($data);
}

/** Format checks and normalisation (phone numbers without separators, GA4 id in capitals); errors via form_error(). */
function settings_check(array $data): array
{
    settings_check_single_lines(settings_fields(), $data, 's');
    $ok = fn (string $path) => !isset(form_errors()[$path]);

    if (is_array($data['contact'] ?? null)) {
        $c = &$data['contact'];
        $email = (string) ($c['email'] ?? '');
        if ($email !== '' && $ok('s.contact.email') && (!filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match(SETTINGS_EMAIL_PATTERN, $email))) {
            form_error('s.contact.email', 'Μη έγκυρο email (π.χ. info@example.gr).');
        }
        foreach (['phone'] as $k) {
            $v = (string) ($c[$k] ?? '');
            if ($v !== '' && $ok("s.contact.$k") && (!preg_match(SETTINGS_PHONE_PATTERN, $v) || preg_match_all('/\d/', $v) < 5)) {
                form_error("s.contact.$k", 'Μόνο ψηφία, κενά και τα σύμβολα + ( ) - . / (τουλάχιστον 5 ψηφία).');
            }
        }
        foreach (['phone_intl'] as $k) {
            $v = (string) ($c[$k] ?? '');
            if ($v === '' || !$ok("s.contact.$k")) {
                continue;
            }
            $v = (string) preg_replace('#[\s().\-/]#', '', $v);
            if (str_starts_with($v, '00')) {
                $v = '+' . substr($v, 2);
            }
            if (preg_match(SETTINGS_INTL_PHONE_PATTERN, $v)) {
                $c[$k] = $v;
            } else {
                form_error("s.contact.$k", 'Μορφή: + και κωδικός χώρας, 8–15 ψηφία, π.χ. +306979011943.');
            }
        }
        unset($c);
    }

    $ga = strtoupper((string) ($data['ga4_id'] ?? ''));
    if ($ga !== '' && $ok('s.ga4_id') && !preg_match(SETTINGS_GA4_PATTERN, $ga)) {
        form_error('s.ga4_id', 'Μορφή G- και 4–20 λατινικά κεφαλαία ή ψηφία, π.χ. G-AB12CD34EF. Αφήστε κενό για απενεργοποίηση.');
    }
    if (array_key_exists('ga4_id', $data) && is_string($data['ga4_id'])) {
        $data['ga4_id'] = $ga;
    }
    return $data;
}

/** Text (single-line) fields must not contain line breaks or other control characters. */
function settings_check_single_lines(array $fields, array $data, string $prefix): void
{
    foreach ($fields as $f) {
        $path = schema_path($prefix, $f['key']);
        $v = $data[$f['key']] ?? null;
        if ($f['type'] === 'object' && is_array($v)) {
            settings_check_single_lines($f['fields'], $v, $path);
        } elseif ($f['type'] === 'text' && is_string($v) && $v !== '' && preg_match('/[\p{Cc}\p{Zl}\p{Zp}]/u', $v) !== 0) {
            form_error($path, 'Μία γραμμή κειμένου, χωρίς αλλαγές γραμμής ή ειδικούς χαρακτήρες.');
        }
    }
}
