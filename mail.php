<?php
// Contact form handler.
declare(strict_types=1);
require __DIR__ . '/includes/mailer.php';

const SUCCESS = 'Your message was sent successfully.';
check_request(SUCCESS);

$name = field('name', 100);
$email = field('email', 200);
$phone = field('phone', 50);
$subject = field('subject', 150);
$message = text_field('message', 5000);

if ($name === '' || $phone === '' || $subject === '' || $message === '') {
    answer(422, 'Please fill in all the fields.');
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    answer(422, 'Please enter a valid email address.');
}

$body = "Name: $name\nEmail: $email\nPhone: $phone\nSubject: $subject\n\n$message\n";
send_and_answer('Website: ' . $subject, $body, $email, SUCCESS);
