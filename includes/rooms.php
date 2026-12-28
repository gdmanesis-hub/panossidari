<?php
// Room types offered in the booking form. The key is used in links: booking.php?room=studio
// guests = the most people (adults and children together) the room can take.
return [
    'studio'     => ['name' => 'Studio Ground Floor',    'guests' => 2],
    'apt-ground' => ['name' => 'Apartment Ground Floor', 'guests' => 4],
    'apt-floor'  => ['name' => 'Apartment 1st Floor',    'guests' => 4],
];
