<?php

declare(strict_types=1);

namespace Modules\Control\Application;

use Modules\Shared\Application\Reference\Field;
use Modules\Shared\Application\Settings\SettingGroup;

/** How the site and the apps look and what they show. The values here are the ones both were designed with. */
final class ScreenSettings
{
    private const array COLORS = [
        'brand' => '#3e0a69', 'brand_2' => '#5c1a8c', 'deep' => '#17042b', 'white' => '#ffffff', 'ink' => '#2a0b45', 'mute' => '#66547a',
        'page' => '#f8f4ff', 'card' => '#ffffff', 'well' => '#efe3fa', 'well_2' => '#e2cff4', 'line' => '#e3d6f0', 'edge' => '#a893bd',
        'mint' => '#4dc09c', 'mint_2' => '#63d0ad', 'mint_ink' => '#0b5f47', 'mint_well' => '#dcf4ec',
        'red' => '#c4204a', 'red_2' => '#a3173c', 'red_well' => '#fde6ec',
        'amber' => '#f0a23c', 'amber_ink' => '#7d4300', 'amber_well' => '#ffeed6',
        'male' => '#7fc4ff', 'female' => '#ff9dc2',
    ];

    private const array SECTIONS = ['hero', 'doors', 'card', 'app', 'blocks', 'tags', 'steps', 'plans', 'syria', 'faq'];

    private const array DOORS = ['vets', 'clinics', 'shelters', 'stores', 'adopt', 'community', 'pharmacies', 'grooming', 'hotels', 'training', 'lost', 'occasions', 'hosts'];

    private const array SITE = ['home', 'directory', 'lost', 'adopt', 'occasions', 'community', 'pricing', 'vets', 'search', 'hosts'];

    private const array OWNER = ['home', 'my_pets', 'agenda', 'bookings', 'requests', 'directory', 'community', 'occasions', 'stays', 'chat', 'orders', 'billing', 'notifications'];

    private const array VET = ['overview', 'open_visit', 'desk', 'chat', 'directory', 'community'];

    /** @return list<SettingGroup> */
    public static function groups(): array
    {
        return [
            new SettingGroup('look', 'palette', fn (): array => [
                ...array_map(fn (string $name, string $color): Field => Field::color($name)->required()->default($color), array_keys(self::COLORS), self::COLORS),
                // Parts of a hundred of the designed size.
                Field::number('corners', 0, 200)->required()->default(100),
                Field::number('letters', 85, 125)->required()->default(100),
                Field::number('icons', 80, 130)->required()->default(100),
                Field::number('spacing', 80, 125)->required()->default(100),
            ], shared: true),
            new SettingGroup('brand', 'badge-check', fn (): array => [
                Field::translated('name', 40),
                Field::picture('mark'),
                Field::picture('mark_white'),
                Field::picture('word'),
                Field::picture('dog'),
                Field::picture('cat'),
                Field::picture('share'),
            ], shared: true),
            new SettingGroup('home', 'house', fn (): array => [
                Field::order('sections', self::SECTIONS)->default(self::SECTIONS),
                Field::order('doors', self::DOORS)->default(array_slice(self::DOORS, 0, 6)),
            ], shared: true),
            new SettingGroup('menus', 'list-ordered', fn (): array => [
                Field::order('site', self::SITE)->default(array_slice(self::SITE, 0, 7)),
                Field::order('owner', self::OWNER)->default(array_slice(self::OWNER, 0, 7)),
                Field::order('vet', self::VET)->default(self::VET),
                Field::order('footer', self::SITE)->default(['directory', 'vets', 'adopt', 'lost', 'community', 'hosts', 'occasions', 'pricing']),
            ], shared: true),
            new SettingGroup('banner', 'megaphone', fn (): array => [
                Field::toggle('on')->default(false),
                Field::translated('text', 160),
                Field::place('link'),
            ], shared: true),
            new SettingGroup('contact', 'phone', fn (): array => [
                Field::text('phone', 20),
                Field::text('email', 160),
                Field::link('whatsapp'),
                Field::link('facebook'),
                Field::link('instagram'),
                Field::link('telegram'),
                Field::link('youtube'),
            ], shared: true),
            new SettingGroup('map', 'map', fn (): array => [
                Field::text('tiles', 300)->required()->default('https://tile.openstreetmap.org/{z}/{x}/{y}.png'),
                Field::pin('center')->required()->default(['lat' => 34.9, 'lng' => 38.2]),
                Field::number('zoom', 3, 16)->required()->default(6),
            ], shared: true),
            // Who may open links of the site inside the phone app, as Google and Apple ask for it.
            new SettingGroup('app_links', 'smartphone', fn (): array => [
                Field::text('android_app', 160),
                Field::text('android_prints', 400),
                Field::text('apple_app', 160),
            ], shared: true),
            new SettingGroup('service', 'power', fn (): array => [
                Field::toggle('closed')->default(false),
                Field::longText('message', 400),
            ], shared: true),
        ];
    }
}
