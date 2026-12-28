<?php
// Booking request handler. It only sends an email: availability is checked by the owner.
declare(strict_types=1);
require __DIR__ . '/includes/mailer.php';

const SUCCESS = 'Thank you! We received your booking request. It is not confirmed yet: we will check availability and reply to you.';
check_request(SUCCESS);

// A real calendar date in the format sent by <input type="date">, or null.
function date_field(string $key): ?DateTimeImmutable
{
    $value = field($key, 10);
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, new DateTimeZone('UTC'));
    return $date && $date->format('Y-m-d') === $value ? $date : null;
}

$rooms = require __DIR__ . '/includes/rooms.php';
$room = $rooms[field('room', 30)] ?? null;
$checkIn = date_field('checkin');
$checkOut = date_field('checkout');
$adults = filter_var(field('adults', 3), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$children = filter_var(field('children', 3), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
$name = field('name', 100);
$email = field('email', 200);
$phone = field('phone', 50);
$message = text_field('message', 5000);

if ($room === null) {
    answer(422, 'Please choose a room type.');
}
if ($checkIn === null || $checkOut === null) {
    answer(422, 'Please enter your check-in and check-out dates.');
}
$today = (new DateTimeImmutable('now', new DateTimeZone('Europe/Athens')))->format('Y-m-d');
if ($checkIn->format('Y-m-d') < $today) {
    answer(422, 'The check-in date is in the past.');
}
if ($checkOut <= $checkIn) {
    answer(422, 'The check-out date must be after the check-in date.');
}
if ($adults === false || $children === false) {
    answer(422, 'Please enter the number of guests, with at least one adult.');
}
if ($adults + $children > $room['guests']) {
    answer(422, "The {$room['name']} takes up to {$room['guests']} guests, children included.");
}
if ($name === '' || $phone === '') {
    answer(422, 'Please enter your name and phone number.');
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    answer(422, 'Please enter a valid email address.');
}

$nights = $checkIn->diff($checkOut)->days;
$body = "BOOKING REQUEST (not confirmed: reply to this email to answer the guest)\n\n"
    . "Room: {$room['name']}\n"
    . 'Check-in: ' . $checkIn->format('D j M Y') . "\n"
    . 'Check-out: ' . $checkOut->format('D j M Y') . "\n"
    . "Nights: $nights\n"
    . "Adults: $adults\nChildren: $children\n\n"
    . "Name: $name\nEmail: $email\nPhone: $phone\n"
    . ($message !== '' ? "\nMessage:\n$message\n" : '');
send_and_answer('Booking request: ' . $checkIn->format('j M Y') . ", $nights " . ($nights === 1 ? "night" : "nights"), $body, $email, SUCCESS);
