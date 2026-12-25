<?php

declare(strict_types=1);

namespace Modules\Directory\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Directory\Application\OrganizationAccess;
use Modules\Directory\Domain\Member;
use Modules\Directory\Domain\MemberRole;
use Modules\Directory\Http\Requests\InviteMemberRequest;
use Modules\Directory\Http\Requests\SaveMemberRequest;
use Modules\Directory\Http\Resources\MemberResource;
use Modules\Identity\Application\Notify;
use Modules\Identity\Domain\Login;
use Modules\Identity\Domain\User;
use Modules\Shared\Domain\BusinessException;
use Modules\Shared\Http\ApiResponse;

final class MemberController
{
    public function __construct(private readonly OrganizationAccess $access) {}

    public function index(Request $request, string $id): JsonResponse
    {
        $members = $this->access->managed($request->user(), $id)->members()->with('user.avatar')->orderBy('id')->get();

        return ApiResponse::ok(MemberResource::collection($members));
    }

    public function store(InviteMemberRequest $request, string $id, Notify $notify): JsonResponse
    {
        $organization = $this->access->managed($request->user(), $id);
        $login = Login::parse($request->validated('login'));
        $person = User::query()->where($login->column, $login->value)->first()
            ?? throw BusinessException::because('directory::errors.no_account', field: 'login');

        if ($organization->members()->where('user_id', $person->id)->exists()) {
            throw BusinessException::because('directory::errors.already_member', field: 'login');
        }

        $member = $organization->members()->create(['user_id' => $person->id, ...$request->safe(['role', 'abilities'])]);
        $notify->handle($person, 'directory::notifications.invited', ['name' => $organization->name], '/app/work', 'building-2');

        return ApiResponse::created(new MemberResource($member->load('user.avatar')), __('directory::messages.invited'));
    }

    public function accept(Request $request, string $member): JsonResponse
    {
        Member::query()->where('user_id', $request->user()->id)->whereNull('accepted_at')->findOrFail($member)->update(['accepted_at' => now()]);

        return ApiResponse::ok(message: __('directory::messages.joined'));
    }

    /** The last manager stays a manager, so a place is never left without one. */
    public function update(SaveMemberRequest $request, string $id, string $member): JsonResponse
    {
        $record = $this->access->managed($request->user(), $id)->members()->with('user.avatar')->findOrFail($member);
        if ($request->validated('role') !== MemberRole::Manager->value) {
            $this->ensureManagerStays($record);
        }
        $record->update($request->validated());

        return ApiResponse::ok(new MemberResource($record), __('shared::messages.updated'));
    }

    /** A manager removes someone, or a person leaves. The last manager cannot go. */
    public function destroy(Request $request, string $member): JsonResponse
    {
        $record = Member::query()->findOrFail($member);

        if ($record->user_id !== $request->user()->id) {
            $this->access->managed($request->user(), $record->organization_id);
        }

        $this->ensureManagerStays($record);
        $record->delete();

        return ApiResponse::ok(message: __('directory::messages.left'));
    }

    private function ensureManagerStays(Member $record): void
    {
        $others = Member::query()->where('organization_id', $record->organization_id)->where('role', MemberRole::Manager)->whereNotNull('accepted_at')->whereKeyNot($record->id);
        if ($record->role === MemberRole::Manager && $others->doesntExist()) {
            throw BusinessException::because('directory::errors.last_manager', 409);
        }
    }
}
