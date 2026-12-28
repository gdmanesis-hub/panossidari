<?php
test('harness: DATA_DIR is a fresh temp folder', function () {
    assert_true(is_dir(DATA_DIR), 'DATA_DIR exists');
    assert_eq([], array_values(array_diff(scandir(DATA_DIR), ['.', '..'])), 'DATA_DIR is empty');
    assert_true(!str_starts_with(DATA_DIR, ROOT_DIR), 'DATA_DIR is outside the site');
});
