<?php
// Shared by the form handlers mail.php (contact) and booking-mail.php (booking request).
// They answer in plain text; js/custom.js shows the answer to the visitor.
declare(strict_types=1);

require_once __DIR__ . '/content.php';

define('MAIL_TO', CONTACT_EMAIL); // edited in the admin (Ρυθμίσεις)
const MAIL_FROM = 'no-reply@katerinaaptssidari.com'; // TODO: change to the live domain once it is known

function answer(int $status, string $text): never
{
    http_response_code($status);
    header('Content-Type: text/plain; charset=UTF-8');
    header('X-Robots-Tag: noindex');
    echo $text;
    exit;
}

// One trimmed line: no line breaks or control characters, so it is safe in a mail header.
function field(string $key, int $max): string
{
    $value = $_POST[$key] ?? '';
    $value = is_string($value) ? $value : '';
    $value = preg_replace('/[\x00-\x1F\x7F]+/', ' ', $value);
    return mb_substr(trim($value), 0, $max, 'UTF-8');
}

// Longer text that may keep its line breaks. Only for the mail body, never for a header.
function text_field(string $key, int $max): string
{
    $value = is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
    return mb_substr(str_replace("\0", '', $value), 0, $max, 'UTF-8');
}

// Allows only POST, and stops bots: people never see the "website" field, bots fill it in.
// A bot gets the normal success answer, so it does not learn that it was caught.
function check_request(string $success): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        header('Allow: POST');
        answer(405, 'Please use the form on the website.');
    }
    if (field('website', 200) !== '') {
        answer(200, $success);
    }
}

// Sends the mail and answers the visitor. $replyTo must be a validated email address.
function send_and_answer(string $subject, string $body, string $replyTo, string $success): never
{
    $headers = [
        'From' => MAIL_FROM,
        'Reply-To' => $replyTo,
        'MIME-Version' => '1.0',
        'Content-Type' => 'text/plain; charset=UTF-8',
        'Content-Transfer-Encoding' => 'base64',
    ];
    $encodedSubject = '=?UTF-8?B?' . base64_encode(mb_strcut($subject, 0, 45, 'UTF-8')) . '?=';

    if (!@mail(MAIL_TO, $encodedSubject, chunk_split(base64_encode($body)), $headers)) {
        error_log('mailer.php: mail() failed');
        answer(500, 'Sorry, your message could not be sent. Please email us at ' . MAIL_TO . '.');
    }
    answer(200, $success);
}
