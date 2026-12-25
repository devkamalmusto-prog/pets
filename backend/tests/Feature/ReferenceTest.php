<?php

declare(strict_types=1);

use Modules\Geo\Domain\City;
use Modules\Geo\Domain\Governorate;
use Modules\Identity\Domain\Role;

it('serves every drop-down in one shape, in both languages', function (string $list) {
    $this->getJson("api/v1/public/options/{$list}")->assertOk()->assertJsonStructure(['data' => [['value', 'label']]]);
})->with(['countries', 'governorates', 'cities', 'species', 'breeds', 'specialties', 'services', 'protocols']);

it('has the 14 governorates and narrows cities by governorate', function () {
    $this->getJson('api/v1/public/options/governorates')->assertJsonCount(14, 'data');
    $aleppo = Governorate::query()->where('name->ar', 'حلب')->sole();
    $labels = $this->getJson("api/v1/public/options/cities?parent={$aleppo->id}")->json('data.*.label');
    expect($labels)->toHaveCount(City::query()->where('governorate_id', $aleppo->id)->count());
    $this->getJson('api/v1/public/options/governorates?q=ادلب')->assertJsonPath('data.0.label', 'إدلب');
});

it('never shows roles or site copy in public drop-downs', function (string $list) {
    $this->getJson("api/v1/public/options/{$list}")->assertNotFound();
})->with(['roles', 'pages', 'site_texts']);

it('adds, edits, bins, restores and erases a value', function () {
    signedIn(Role::ADMIN);
    $damascus = Governorate::query()->where('name->ar', 'دمشق')->sole();
    $fields = ['governorate_id' => $damascus->id, 'name' => ['ar' => 'حي تجريبي', 'en' => 'Test quarter']];

    $id = $this->postJson('api/v1/admin/reference/cities', $fields)->assertCreated()->json('data.id');
    $this->getJson("api/v1/public/options/cities?parent={$damascus->id}&q=تجريبي")->assertJsonCount(1, 'data');
    $this->getJson("api/v1/admin/reference/cities/{$id}")->assertOk()->assertJsonPath('data.id', $id);
    $this->putJson("api/v1/admin/reference/cities/{$id}", [...$fields, 'name' => ['ar' => 'حي جديد', 'en' => 'New quarter']])->assertOk();
    $this->deleteJson("api/v1/admin/reference/cities/{$id}")->assertOk();
    $this->getJson("api/v1/public/options/cities?parent={$damascus->id}&q=جديد")->assertJsonCount(0, 'data');
    $this->getJson('api/v1/admin/reference/cities?trashed=1')->assertJsonPath('data.0.id', $id);
    $this->postJson("api/v1/admin/reference/cities/{$id}/restore")->assertOk();
    $this->deleteJson("api/v1/admin/reference/cities/{$id}")->assertOk();
    $this->deleteJson("api/v1/admin/reference/cities/{$id}/purge")->assertOk();
    expect(City::query()->withTrashed()->find($id))->toBeNull();
});

it('refuses to erase a value that others depend on, and names them', function () {
    signedIn(Role::ADMIN);
    $id = Governorate::query()->where('name->ar', 'حمص')->sole()->id;
    $this->deleteJson("api/v1/admin/reference/governorates/{$id}")->assertOk();
    $this->deleteJson("api/v1/admin/reference/governorates/{$id}/purge")->assertStatus(409)
        ->assertJsonPath('meta.dependents.cities', City::query()->where('governorate_id', $id)->count());
});

it('describes each list so one admin screen can draw its form', function () {
    signedIn(Role::ADMIN);
    $lists = collect($this->getJson('api/v1/admin/reference')->assertOk()->json('data'));
    expect($lists->pluck('key'))->toContain('governorates', 'cities', 'species', 'breeds', 'roles', 'faqs', 'pages', 'protocols');
});

it('adds a row to any list when every optional input is left empty', function (string $list) {
    signedIn(Role::ADMIN);
    $schema = collect($this->getJson('api/v1/admin/reference')->json('data'))->firstWhere('key', $list);
    $sample = fn (array $field): mixed => match ($field['type']) {
        'translated', 'translated_long' => ['ar' => 'تجربة', 'en' => 'Trial'],
        'number', 'money' => $field['between'][0] ?? 1,
        'choice' => $field['choices'][0],
        'choices' => [$field['choices'][0]],
        'reference' => $this->getJson("api/v1/admin/reference/{$field['options']}")->json('data.0.id'),
        'picture' => $this->postJson('api/v1/media', ['file' => photo(), 'collection' => 'site'])->json('data.id'),
        'icon' => 'bird',
        'color' => '#112233',
        'date' => '2030-01-01',
        'link' => 'https://example.com',
        'place' => '/pricing',
        default => 'zz',
    };
    $values = collect($schema['fields'])->mapWithKeys(fn (array $field): array => [$field['name'] => match (true) {
        $field['type'] === 'toggle' => true,
        $field['required'] ?? false => $sample($field),
        default => null,
    }]);

    $this->postJson("api/v1/admin/reference/{$list}", $values->all())->assertCreated();
})->with(['countries', 'governorates', 'cities', 'roles', 'plans', 'payment_methods', 'species', 'breeds', 'search_synonyms', 'specialties', 'services', 'print_products', 'protocols', 'sticker_packs', 'stickers', 'pages', 'faqs', 'site_blocks']);
