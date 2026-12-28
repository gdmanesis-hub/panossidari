<?php
require_once __DIR__ . '/admin-lib.php';

function settings_errors(array $contact, string $ga = ''): array
{
    $s = seed_fixture()['settings'];
    $s['contact'] = $contact + $s['contact'];
    $s['ga4_id'] = $ga;
    $out = settings_check($s);
    $errors = array_keys(form_errors());
    $GLOBALS['formErrors'] = [];
    return [$errors, $out];
}

test('settings: valid values pass and are normalised', function () {
    [$errors, $out] = settings_errors(['email' => 'owner@example.com', 'phone' => '6979 011 943', 'phone_intl' => '0030 6979-011943'], 'g-ab12cd34ef');
    assert_eq([], $errors);
    assert_eq(['+306979011943', 'G-AB12CD34EF'], [$out['contact']['phone_intl'], $out['ga4_id']]);
});

test('settings: bad email, phone and analytics id are rejected', function () {
    foreach (['nope', 'a@b.gr?bcc=x@y.gr', "a@b.gr\nBcc: x@y.gr"] as $bad) {
        assert_true(in_array('s.contact.email', settings_errors(['email' => $bad])[0], true), $bad);
    }
    assert_eq(['s.contact.phone'], settings_errors(['phone' => 'call me'])[0]);
    assert_eq(['s.contact.phone_intl'], settings_errors(['phone_intl' => '6979011943'])[0]);
    foreach (['UA-12345-1', "G-ABCD');alert(1)//"] as $bad) {
        assert_eq(['s.ga4_id'], settings_errors([], $bad)[0], $bad);
    }
});
