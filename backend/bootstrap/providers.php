<?php

declare(strict_types=1);

use App\Providers\AppServiceProvider;
use Modules\Billing\Infrastructure\BillingServiceProvider;
use Modules\Chat\Infrastructure\ChatServiceProvider;
use Modules\Clinic\Infrastructure\ClinicServiceProvider;
use Modules\Community\Infrastructure\CommunityServiceProvider;
use Modules\Content\Infrastructure\ContentServiceProvider;
use Modules\Control\Infrastructure\ControlServiceProvider;
use Modules\Directory\Infrastructure\DirectoryServiceProvider;
use Modules\Emergency\Infrastructure\EmergencyServiceProvider;
use Modules\Geo\Infrastructure\GeoServiceProvider;
use Modules\Health\Infrastructure\HealthServiceProvider;
use Modules\Hosting\Infrastructure\HostingServiceProvider;
use Modules\Identity\Infrastructure\IdentityServiceProvider;
use Modules\Lineage\Infrastructure\LineageServiceProvider;
use Modules\Media\Infrastructure\MediaServiceProvider;
use Modules\Messaging\Infrastructure\MessagingServiceProvider;
use Modules\Occasions\Infrastructure\OccasionsServiceProvider;
use Modules\Pets\Infrastructure\PetsServiceProvider;
use Modules\Ratings\Infrastructure\RatingsServiceProvider;
use Modules\Search\Infrastructure\SearchServiceProvider;
use Modules\Shared\Infrastructure\SharedServiceProvider;
use Modules\Tags\Infrastructure\TagsServiceProvider;
use Modules\Taxonomy\Infrastructure\TaxonomyServiceProvider;

return [
    AppServiceProvider::class,
    SharedServiceProvider::class,
    GeoServiceProvider::class,
    MediaServiceProvider::class,
    IdentityServiceProvider::class,
    MessagingServiceProvider::class,
    BillingServiceProvider::class,
    TaxonomyServiceProvider::class,
    SearchServiceProvider::class,
    RatingsServiceProvider::class,
    DirectoryServiceProvider::class,
    PetsServiceProvider::class,
    LineageServiceProvider::class,
    TagsServiceProvider::class,
    HealthServiceProvider::class,
    ClinicServiceProvider::class,
    OccasionsServiceProvider::class,
    EmergencyServiceProvider::class,
    CommunityServiceProvider::class,
    ChatServiceProvider::class,
    HostingServiceProvider::class,
    ContentServiceProvider::class,
    ControlServiceProvider::class,
];
