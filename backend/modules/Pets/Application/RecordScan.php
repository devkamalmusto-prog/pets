<?php

declare(strict_types=1);

namespace Modules\Pets\Application;

use Illuminate\Http\Request;
use Modules\Pets\Domain\QrScan;
use Modules\Pets\Domain\QrToken;
use Modules\Shared\Domain\ValueObjects\GeoPoint;
use Symfony\Component\HttpFoundation\IpUtils;

final class RecordScan
{
    public function handle(Request $request, QrToken $qr, string $mode, ?GeoPoint $location = null): void
    {
        QrScan::query()->create([
            'qr_token_id' => $qr->id,
            'ip' => $request->ip() === null ? null : IpUtils::anonymize($request->ip()),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 200),
            'mode' => $mode,
            'location' => $location,
        ]);
    }
}
