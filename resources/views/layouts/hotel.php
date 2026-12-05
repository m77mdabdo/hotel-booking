<?php
/** Back-office layout for one hotel. Navigation depends on the user's role in this hotel. */
/** @var App\Modules\Hotel\Domain\Hotel $hotel */
/** @var App\Modules\Hotel\Domain\StaffRole $role */
use App\Modules\Hotel\Domain\StaffRole;

$p = ['hotel' => $hotel->id];
$nav = [
    ['Overview', route('manage.hotels.show', $p), 'layout'],
    ['Front desk', route('manage.front-desk', $p), 'door'],
    ['Bookings', route('manage.bookings.index', $p), 'list'],
    null,
    ['Room types', route('manage.room-types.index', $p), 'bed'],
    ['Rooms', route('manage.rooms.index', $p), 'key'],
];
if ($role->can(StaffRole::MANAGE_STAFF)) {
    $nav[] = ['Team', route('manage.staff.index', $p), 'users'];
}
if ($role->can(StaffRole::EDIT_HOTEL)) {
    $nav[] = ['Activity', route('manage.activity', $p), 'activity'];
    $nav[] = ['Hotel details', route('manage.hotels.edit', $p), 'settings'];
}
$nav[] = null;
$nav[] = ['Public page', route('hotels.show', ['slug' => $hotel->slug]), 'external'];
$nav[] = ['All my hotels', route('manage.index'), 'building'];

$this->layout('layouts/backoffice', [
    'title' => ($title ?? 'Manage') . ' · ' . $hotel->name,
    'nav' => $nav,
    'sideTitle' => $hotel->name,
    'sideSubtitle' => $hotel->city . ' · ' . $role->label(),
    'exactOnly' => array_map(
        static fn (string $u) => substr($u, strlen(rtrim(url('/'), '/'))),
        [route('manage.hotels.show', $p), route('manage.index')],
    ),
]);
?>
<?= $this->section('content') ?>
