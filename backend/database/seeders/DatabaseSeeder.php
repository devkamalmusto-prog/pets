<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Billing\Infrastructure\Database\Seeders\BillingSeeder;
use Modules\Chat\Infrastructure\Database\Seeders\StickerSeeder;
use Modules\Content\Infrastructure\Database\Seeders\ContentSeeder;
use Modules\Directory\Infrastructure\Database\Seeders\DirectorySeeder;
use Modules\Geo\Infrastructure\Database\Seeders\GeoSeeder;
use Modules\Health\Infrastructure\Database\Seeders\ProtocolSeeder;
use Modules\Identity\Infrastructure\Database\Seeders\RoleSeeder;
use Modules\Search\Infrastructure\Database\Seeders\SynonymSeeder;
use Modules\Tags\Infrastructure\Database\Seeders\PrintProductSeeder;
use Modules\Taxonomy\Infrastructure\Database\Seeders\TaxonomySeeder;

/** Reference data only: no sample people, pets or posts. Safe to run again. */
final class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class, GeoSeeder::class, TaxonomySeeder::class, DirectorySeeder::class, ProtocolSeeder::class,
            ContentSeeder::class, BillingSeeder::class, PrintProductSeeder::class, StickerSeeder::class,
            SynonymSeeder::class,
        ]);
    }
}
