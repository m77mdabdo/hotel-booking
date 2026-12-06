<?php
/** Back-office layout for one hotel. Navigation depends on the user's role in this hotel. */
/** @var App\Modules\Hotel\Domain\Hotel $hotel */
/** @var App\Modules\Hotel\Domain\StaffRole $role */
use App\Modules\Hotel\Domain\StaffRole;

$p = ['hotel' => $hotel->id];
$nav = [
    ['Overview', route('manage.hotels.show', $p), 'fa-th-large'],
    ['Front desk', route('manage.front-desk', $p), 'fa-bell'],
    ['Bookings', route('manage.bookings.index', $p), 'fa-list-alt'],
    null,
    ['Room types', route('manage.room-types.index', $p), 'fa-bed'],
    ['Rooms', route('manage.rooms.index', $p), 'fa-key'],
    ['Add-on services', route('manage.extras', $p), 'fa-cutlery'],
    null,
    ['Reviews', route('manage.reviews', $p), 'fa-star-o'],
    ['Invoices', route('manage.invoices', $p), 'fa-file-text-o'],
];
if ($role->can(StaffRole::MANAGE_STAFF)) {
    $nav[] = ['Team', route('manage.staff.index', $p), 'fa-users'];
}
if ($role->can(StaffRole::EDIT_HOTEL)) {
    $nav[] = ['Promo codes', route('manage.promotions', $p), 'fa-ticket'];
    $nav[] = ['Activity', route('manage.activity', $p), 'fa-history'];
    $nav[] = ['Integrations', route('manage.integrations', $p), 'fa-plug'];
    $nav[] = ['Hotel details', route('manage.hotels.edit', $p), 'fa-cog'];
}
$nav[] = null;
$nav[] = ['Public page', route('hotels.show', ['slug' => $hotel->slug]), 'fa-external-link'];
$nav[] = ['All my hotels', route('manage.index'), 'fa-building-o'];

$this->layout('layouts/backoffice', [
    'title' => ($title ?? __('Manage')) . ' · ' . $hotel->displayName(),
    'nav' => $nav,
    'sideTitle' => $hotel->displayName(),
    'sideSubtitle' => __($hotel->city) . ' · ' . __($role->label()),
    'exactOnly' => array_map(
        static fn (string $u) => substr($u, strlen(rtrim(url('/'), '/'))),
        [route('manage.hotels.show', $p), route('manage.index')],
    ),
]);
?>
<?= $this->section('content') ?>
