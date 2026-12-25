<?php

declare(strict_types=1);

namespace Modules\Community\Http\Controllers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Community\Application\Toggle;
use Modules\Community\Domain\Comment;
use Modules\Community\Domain\Group;
use Modules\Community\Domain\Post;
use Modules\Community\Domain\Report;
use Modules\Community\Http\Requests\FollowRequest;
use Modules\Community\Http\Requests\HandleReportRequest;
use Modules\Community\Http\Requests\ReportRequest;
use Modules\Community\Http\Requests\SaveGroupRequest;
use Modules\Community\Http\Resources\GroupResource;
use Modules\Community\Http\Resources\ReportResource;
use Modules\Shared\Application\SlugGenerator;
use Modules\Shared\Domain\Contracts\Reportable;
use Modules\Shared\Http\ApiResponse;
use Modules\Shared\Http\ListRequest;

final class SocialController
{
    public function follow(FollowRequest $request, Toggle $toggle): JsonResponse
    {
        /** @var class-string<Model> $model */
        $model = Relation::getMorphedModel($request->validated('type'));
        $target = $model::query()->whereKey($request->validated('id'))->firstOrFail();
        $row = ['user_id' => $request->user()->id, 'target_type' => $request->validated('type'), 'target_id' => $target->getKey()];

        return ApiResponse::ok(['following' => $toggle->handle('follows', $row, $target, 'followers_count')]);
    }

    /** Ids the person follows, by kind, so any page can mark its buttons without asking about each one. */
    public function following(Request $request): JsonResponse
    {
        $rows = DB::table('follows')->where('user_id', $request->user()->id)->limit(2000)->get(['target_type', 'target_id']);

        return ApiResponse::ok((object) $rows->groupBy('target_type')->map->pluck('target_id')->all());
    }

    public function createGroup(SaveGroupRequest $request, SlugGenerator $slugs, Toggle $toggle): JsonResponse
    {
        $user = $request->user();
        $group = DB::transaction(function () use ($request, $slugs, $toggle, $user): Group {
            $group = Group::query()->create([
                ...$request->validated(),
                'created_by' => $user->id,
                'slug' => $slugs->for(Group::class, $request->validated('name')),
            ]);
            $toggle->handle('group_members', ['group_id' => $group->id, 'user_id' => $user->id], $group, 'members_count');

            return $group->refresh();
        });

        return ApiResponse::created(new GroupResource($group->load(GroupResource::RELATIONS)), __('shared::messages.created'));
    }

    public function join(Request $request, string $id, Toggle $toggle): JsonResponse
    {
        $group = Group::query()->findOrFail($id);
        $on = $toggle->handle('group_members', ['group_id' => $group->id, 'user_id' => $request->user()->id], $group, 'members_count');

        return ApiResponse::ok(['joined' => $on]);
    }

    public function report(ReportRequest $request): JsonResponse
    {
        $model = (string) Relation::getMorphedModel($request->validated('type'));
        $subject = $model::query()->findOrFail($request->validated('id'));
        abort_unless($subject instanceof Reportable && $subject->isSeenBy($request->user()->id), 404);
        Report::query()->firstOrCreate(['reporter_id' => $request->user()->id, 'subject_id' => $request->validated('id')], [
            'subject_type' => $request->validated('type'),
            'reason' => $request->validated('reason'),
            'note' => $request->validated('note'),
        ]);

        return ApiResponse::created(null, __('community::messages.reported'));
    }

    public function reports(ListRequest $request): JsonResponse
    {
        $page = Report::query()->where('status', $request->input('status', 'open'))
            ->with(['subject', 'reporter.avatar'])->orderByDesc('id')->cursorPaginate($request->perPage());

        return ApiResponse::page($page, ReportResource::class);
    }

    /** One decision closes every open report about the same post or comment. */
    public function handleReport(HandleReportRequest $request, string $id): JsonResponse
    {
        $report = Report::query()->where('status', 'open')->with('subject')->findOrFail($id);
        $decision = $request->validated('decision');

        DB::transaction(function () use ($report, $decision, $request): void {
            if ($decision === 'removed' && $report->subject instanceof Reportable) {
                $report->subject->takeDown();
            }
            Report::query()->where('subject_id', $report->subject_id)->where('status', 'open')
                ->update(['status' => $decision, 'handled_by' => $request->user()->id]);
        });

        return ApiResponse::ok(message: __('community::messages.handled'));
    }
}
