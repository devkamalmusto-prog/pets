<?php

declare(strict_types=1);

use Modules\Identity\Domain\Role;

it('serves site copy, totals and the sitemap', function () {
    pet(signedIn(), ['is_public' => true]);
    $this->getJson('api/v1/public/site')->assertOk()->assertJsonPath('data.texts.hero_title', 'لكل حيوان هوية')->assertJsonPath('data.totals.pets', 1)->assertJsonCount(4, 'data.faqs');
    $this->getJson('api/v1/public/sitemap')->assertOk()->assertJsonStructure(['data' => [['loc', 'lastmod']], 'meta' => ['chunks']]);
});

it('shows edited copy at once', function () {
    signedIn(Role::ADMIN);
    $this->getJson('api/v1/public/site');
    $row = collect($this->getJson('api/v1/admin/reference/site_texts')->json('data'))->firstWhere('key', 'hero_title');
    $this->putJson("api/v1/admin/reference/site_texts/{$row['id']}", ['key' => 'hero_title', 'value' => ['ar' => 'عنوان جديد', 'en' => 'New title']])->assertOk();
    $this->getJson('api/v1/public/site')->assertJsonPath('data.texts.hero_title', 'عنوان جديد');
    $this->getJson('api/v1/public/site', ['Accept-Language' => 'en'])->assertJsonPath('data.texts.hero_title', 'New title');
});

it('opens and searches every managed list', function () {
    signedIn(Role::ADMIN);
    foreach ($this->getJson('api/v1/admin/reference')->assertOk()->json('data.*.key') as $key) {
        foreach (['', '?q=a', '?trashed=1'] as $query) {
            expect($this->getJson("api/v1/admin/reference/{$key}{$query}")->status())->toBe(200, $key.$query);
        }
    }
});

it('says what each row of a list belongs to', function () {
    signedIn(Role::ADMIN);
    $this->getJson('api/v1/admin/reference/breeds')->assertOk()
        ->assertJsonPath('data.0.above', fn (?string $name): bool => filled($name));
    $this->getJson('api/v1/admin/reference/species')->assertOk()->assertJsonMissingPath('data.0.above');
});

it('publishes a page only when it is ready', function () {
    signedIn(Role::ADMIN);
    $page = ['title' => ['ar' => 'الخصوصية', 'en' => 'Privacy'], 'body' => ['ar' => 'نص', 'en' => 'Text'], 'is_published' => false];
    $id = $this->postJson('api/v1/admin/reference/pages', $page)->assertCreated()->json('data.id');
    $this->getJson('api/v1/public/pages/privacy')->assertNotFound();
    $this->putJson("api/v1/admin/reference/pages/{$id}", [...$page, 'is_published' => true])->assertOk();
    $this->getJson('api/v1/public/pages/privacy')->assertOk()->assertJsonPath('data.title', 'الخصوصية');
});

it('sums up the platform for the admin', function () {
    signedIn(Role::ADMIN);
    $this->getJson('api/v1/admin/overview')->assertOk()->assertJsonCount(30, 'data.growth')->assertJsonStructure(['data' => ['totals' => ['users', 'pets'], 'waiting' => ['open_reports'], 'by_governorate']]);
    $this->getJson('api/v1/admin/audit')->assertOk();
});
