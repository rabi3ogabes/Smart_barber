<?php

namespace App\Modules\Assistant\Http\Controllers\Web;

use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Http\ApiResponse;
use App\Core\Identity\Models\User;
use App\Core\Tenancy\Tenancy;
use App\Modules\Assistant\Actions\AskAssistant;
use App\Modules\Assistant\Models\AssistantConversation;
use App\Modules\Assistant\Models\AssistantMessage;
use App\Modules\Assistant\Support\AssistantLimits;
use App\Modules\Assistant\Support\AssistantPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The business assistant in the dashboard (full page and side drawer), for users with
 * `assistant.use` and the plan's `assistant` feature. Conversations are private to their user;
 * another user's ids are 404.
 */
final class AssistantController
{
    public function page(Request $request): Response
    {
        $user = $this->user($request);
        $selected = $request->query('c');

        return Inertia::render('Assistant/Index', [
            'conversations' => $this->list($user),
            'selected' => is_string($selected) ? $selected : null,
            'usage' => AssistantLimits::usage(Tenancy::current() ?? abort(404), $user->id),
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $user = $this->user($request);

        return ApiResponse::success($this->list($user), meta: ['usage' => AssistantLimits::usage(Tenancy::current() ?? abort(404), $user->id)]);
    }

    public function show(Request $request, string $conversation): JsonResponse
    {
        $c = $this->mine($request, $conversation);

        return ApiResponse::success(AssistantPresenter::conversation($c) + [
            'messages' => $c->messages()->orderBy('id')->get()->map(fn (AssistantMessage $m) => AssistantPresenter::message($m))->all(),
        ]);
    }

    public function ask(Request $request, AskAssistant $ask): JsonResponse
    {
        $user = $this->user($request);
        $data = $request->validate([
            'question' => ['required', 'string', 'min:2', 'max:500'],
            'conversation' => ['nullable', 'string', 'size:26'],
            'locale' => ['nullable', 'in:ar,en'],
        ]);
        $conversation = isset($data['conversation']) ? $this->mine($request, $data['conversation']) : null;
        [$c, $q, $reply] = $ask(Tenancy::current() ?? abort(404), $user, trim($data['question']), $data['locale'] ?? app()->getLocale(), $conversation);

        return ApiResponse::success([
            'conversation' => AssistantPresenter::conversation($c->fresh() ?? $c),
            'question' => AssistantPresenter::message($q),
            'reply' => AssistantPresenter::message($reply->fresh() ?? $reply),
        ], status: 202);
    }

    /** Poll an answer. */
    public function message(Request $request, string $message): JsonResponse
    {
        $m = AssistantMessage::query()->where('public_id', $message)
            ->whereIn('conversation_id', AssistantConversation::query()->where('user_id', $this->user($request)->id)->select('id'))->first()
            ?? throw new AppException(ErrorCode::NotFound);

        return ApiResponse::success(AssistantPresenter::message($m));
    }

    public function destroy(Request $request, string $conversation): JsonResponse
    {
        $this->mine($request, $conversation)->delete();

        return ApiResponse::success(null);
    }

    /** @return list<array<string, mixed>> */
    private function list(User $user): array
    {
        return AssistantConversation::query()->where('user_id', $user->id)->latest('updated_at')->limit(50)->get()
            ->map(fn (AssistantConversation $c) => AssistantPresenter::conversation($c))->values()->all();
    }

    private function mine(Request $request, string $id): AssistantConversation
    {
        return AssistantConversation::query()->where('public_id', $id)->where('user_id', $this->user($request)->id)->first()
            ?? throw new AppException(ErrorCode::NotFound);
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->can('assistant.use'), 403);

        return $user;
    }
}
