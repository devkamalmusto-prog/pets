<?php

declare(strict_types=1);

namespace Modules\Content\Http;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Modules\Content\Domain\Block;
use Modules\Content\Domain\Faq;
use Modules\Content\Domain\Page;
use Modules\Content\Domain\SiteText;
use Modules\Media\Http\MediaResource;
use Modules\Shared\Application\Caching\CacheArea;
use Modules\Shared\Application\Caching\PlatformCache;
use Modules\Shared\Http\ApiResponse;

final class SiteController
{
    private const int SITEMAP_CHUNK = 5000;

    /** Copy, questions and real totals for the public site, in one small answer. */
    public function show(PlatformCache $cache): JsonResponse
    {
        $site = $cache->remember(CacheArea::Site, app()->getLocale(), fn (): array => [
            'texts' => SiteText::query()->get()->mapWithKeys(fn (SiteText $text): array => [$text->key => (string) $text->value])->all(),
            'faqs' => Faq::query()->orderBy('sort')->orderBy('id')->limit(30)->get()
                ->map(fn (Faq $faq): array => ['question' => (string) $faq->question, 'answer' => (string) $faq->answer])->all(),
            'blocks' => Block::query()->where('is_shown', true)->with('picture')->orderBy('sort')->orderBy('id')->limit(20)->get()
                ->map(fn (Block $block): array => [
                    'id' => $block->id, 'title' => (string) $block->title, 'body' => $block->body ? (string) $block->body : null, 'icon' => $block->icon,
                    'picture' => MediaResource::of($block->picture)?->resolve(), 'button' => $block->button ? (string) $block->button : null, 'link' => $block->link,
                ])->all(),
            'pages' => Page::query()->where('is_published', true)->orderBy('id')->limit(12)->get(['slug', 'title'])
                ->map(fn (Page $page): array => ['slug' => $page->slug, 'title' => (string) $page->title])->all(),
            'totals' => (array) DB::selectOne(<<<'SQL'
                SELECT (SELECT COUNT(*) FROM pets WHERE deleted_at IS NULL) AS pets,
                       (SELECT COUNT(*) FROM vet_profiles WHERE status = 'approved' AND deleted_at IS NULL) AS vets,
                       (SELECT COUNT(*) FROM organizations WHERE status = 'approved' AND deleted_at IS NULL) AS organizations,
                       (SELECT COUNT(*) FROM lost_pet_alerts WHERE status = 'found' AND deleted_at IS NULL) AS reunited
                SQL),
        ]);

        return ApiResponse::ok([...$site, 'texts' => (object) $site['texts']]);
    }

    public function page(string $slug): JsonResponse
    {
        $page = Page::query()->where('is_published', true)->where('slug', $slug)->firstOrFail();

        return ApiResponse::ok([
            'slug' => $page->slug,
            'title' => (string) $page->title,
            'summary' => $page->getAttribute('summary') ? (string) $page->getAttribute('summary') : null,
            'body' => (string) $page->body,
            'updated_at' => $page->updated_at,
        ]);
    }

    /** Every public address, in chunks a sitemap file can hold. */
    public function sitemap(int $chunk = 1): JsonResponse
    {
        $entries = DB::table('search_documents')->orderBy('id')->offset(($chunk - 1) * self::SITEMAP_CHUNK)->limit(self::SITEMAP_CHUNK)
            ->selectRaw('link AS loc, updated_at::date AS lastmod')->get();
        $pages = $chunk === 1
            ? DB::table('pages')->whereNull('deleted_at')->where('is_published', true)->selectRaw("'/pages/' || slug AS loc, updated_at::date AS lastmod")->get()
                ->concat(DB::table('occasions')->whereNull('deleted_at')->whereNull('cancelled_at')->where('is_public', true)->where('starts_at', '>', now())
                    ->selectRaw("'/occasions/' || slug AS loc, updated_at::date AS lastmod")->limit(1000)->get())
            : collect();

        return ApiResponse::ok($pages->concat($entries), meta: [
            'chunks' => max(1, (int) ceil(DB::table('search_documents')->count() / self::SITEMAP_CHUNK)),
        ]);
    }
}
