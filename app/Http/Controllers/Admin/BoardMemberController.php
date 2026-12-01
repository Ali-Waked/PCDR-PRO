<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\Board\ArchiveBoardMember;
use App\Actions\Board\DeleteBoardMember;
use App\Actions\Board\PublishBoardMember;
use App\Actions\Board\ReorderBoardMembers;
use App\Actions\Board\RestoreBoardMember;
use App\Actions\Board\SaveBoardMember;
use App\Actions\UploadMedia;
use App\Enums\BoardPosition;
use App\Enums\BoardStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Board\ReorderBoardMembersRequest;
use App\Http\Requests\Admin\Board\StoreBoardMemberRequest;
use App\Http\Requests\Admin\Board\UpdateBoardMemberRequest;
use App\Http\Resources\Board\BoardMemberAdminResource;
use App\Models\BoardMember;
use App\Models\BoardTerm;
use App\Services\BoardQueryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

final class BoardMemberController extends Controller
{
    public function index(string $locale, Request $request, BoardQueryService $boards): Response
    {
        Gate::authorize('viewAny', BoardMember::class);

        $termId = $request->integer('term');
        $filters = [
            'term' => $termId > 0 ? $termId : null,
            'search' => $request->string('search')->toString(),
            'status' => $request->string('status')->toString(),
            'position' => $request->string('position')->toString(),
        ];

        return Inertia::render('Admin/Board/Members/Index', [
            'members' => $boards->adminMembers($filters['term'], $filters),
            'terms' => $boards->adminTerms(),
            'summary' => $boards->dashboardSummary(),
            'filters' => $filters,
            'positions' => $this->positions(),
            'statuses' => $this->statuses(),
            'social_link_keys' => SaveBoardMember::socialLinkKeys(),
            'can' => $this->abilities(),
        ]);
    }

    public function create(string $locale, Request $request, BoardQueryService $boards): Response
    {
        Gate::authorize('create', BoardMember::class);

        $termId = $request->integer('term');
        $term = $termId > 0
            ? collect($boards->adminTerms())->firstWhere('id', $termId)
            : ($boards->dashboardSummary()['current_term'] ?? null);

        return Inertia::render('Admin/Board/Members/Form', [
            'member' => null,
            'term' => $term,
            'terms' => $boards->adminTerms(),
            'positions' => $this->positions(),
            'statuses' => $this->statuses(),
            'social_link_keys' => SaveBoardMember::socialLinkKeys(),
            'can' => $this->abilities(),
        ]);
    }

    public function store(string $locale, StoreBoardMemberRequest $request, SaveBoardMember $action): RedirectResponse
    {
        $termId = (int) ($request->validated('term_id') ?? $request->validated('board_term_id') ?? 0);

        try {
            $action->handleForTerm($termId, $request->validated());
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['message' => $exception->getMessage()]);
        }

        return $this->redirectAfterSave($locale, $request)->with('flash', ['success' => __('website.cms.saved')]);
    }

    /**
     * Store a cropped member photo immediately so the dialog can reference the
     * media id without uploading the whole member payload.
     */
    public function uploadPhoto(string $locale, Request $request, UploadMedia $uploadMedia): JsonResponse
    {
        Gate::authorize('create', BoardMember::class);

        $validated = $request->validate([
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:min_width=160,min_height=160'],
            'alt_text' => ['nullable', 'string', 'max:255'],
        ]);

        $file = $request->file('photo');
        abort_if(! $file instanceof UploadedFile, 422);

        $alt = $validated['alt_text'] ?? null;
        $media = $uploadMedia->handle($file, false, $request->user(), [
            'ar' => ['alt_text' => $alt],
            'en' => ['alt_text' => $alt],
        ]);

        return response()->json([
            'id' => (int) $media->getKey(),
            'url' => $media->url(),
            'alt' => $media->t('alt_text', $locale),
        ]);
    }

    public function edit(string $locale, BoardMember $member, BoardQueryService $boards): Response
    {
        Gate::authorize('update', $member);

        return Inertia::render('Admin/Board/Members/Form', [
            'member' => BoardMemberAdminResource::make(
                $member->loadMissing(['translations', 'term.translations', 'photo'])
            )->resolve(),
            'term' => BoardMemberAdminResource::make($member)->resolve()['term'] ?? null,
            'terms' => $boards->adminTerms(),
            'positions' => $this->positions(),
            'statuses' => $this->statuses(),
            'social_link_keys' => SaveBoardMember::socialLinkKeys(),
            'can' => $this->abilities(),
        ]);
    }

    public function update(
        string $locale,
        UpdateBoardMemberRequest $request,
        BoardMember $member,
        SaveBoardMember $action,
    ): RedirectResponse {
        try {
            $action->handle($member, $member->term()->firstOrFail(), $request->validated());
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['message' => $exception->getMessage()]);
        }

        return $this->redirectAfterSave($locale, $request)->with('flash', ['success' => __('website.cms.saved')]);
    }

    public function publish(
        string $locale,
        Request $request,
        BoardMember $member,
        PublishBoardMember $action,
    ): RedirectResponse {
        Gate::authorize('publish', $member);

        $data = $request->validate([
            'consent_obtained' => ['sometimes', 'boolean'],
            'consent_date' => ['sometimes', 'nullable', 'date'],
            'consent_note' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'translations' => ['sometimes', 'array'],
            'translations.*.name' => ['sometimes', 'string', 'max:255'],
        ]);

        try {
            $action->handle($member, $data);
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['message' => $exception->getMessage()]);
        }

        return $this->redirect($locale)->with('flash', ['success' => __('website.cms.saved')]);
    }

    public function archive(string $locale, BoardMember $member, ArchiveBoardMember $action): RedirectResponse
    {
        Gate::authorize('archive', $member);
        $action->handle($member);

        return $this->redirect($locale)->with('flash', ['success' => __('website.cms.saved')]);
    }

    public function reorder(
        string $locale,
        BoardTerm $term,
        ReorderBoardMembersRequest $request,
        ReorderBoardMembers $action,
    ): RedirectResponse {
        Gate::authorize('board.reorder');

        try {
            $action->handle($term, $request->orders());
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['message' => $exception->getMessage()]);
        }

        return $this->redirect($locale)->with('flash', ['success' => __('website.cms.saved')]);
    }

    public function destroy(string $locale, BoardMember $member, DeleteBoardMember $action): RedirectResponse
    {
        Gate::authorize('delete', $member);
        $action->handle($member);

        return $this->redirect($locale)->with('flash', ['success' => __('website.cms.saved')]);
    }

    public function restore(string $locale, BoardMember $member, RestoreBoardMember $action): RedirectResponse
    {
        Gate::authorize('restore', $member);
        $action->handle($member);

        return $this->redirect($locale)->with('flash', ['success' => __('website.cms.saved')]);
    }

    private function redirect(string $locale): RedirectResponse
    {
        return redirect()->route('admin.board.members.index', ['locale' => $locale]);
    }

    /**
     * Dialog saves return to the filtered index instead of the standalone
     * editor. Only known filter keys are accepted from the payload.
     */
    private function redirectAfterSave(string $locale, Request $request): RedirectResponse
    {
        $filters = $request->input('dialog_filters');
        $query = [];

        if (is_array($filters)) {
            foreach (['term', 'search', 'status', 'position', 'page'] as $key) {
                $value = $filters[$key] ?? null;
                if (is_scalar($value) && (string) $value !== '') {
                    $query[$key] = (string) $value;
                }
            }
        }

        $url = route('admin.board.members.index', ['locale' => $locale]);
        if ($query !== []) {
            $url .= '?'.http_build_query($query);
        }

        return redirect()->to($url);
    }

    /** @return list<array{value: string, label: string}> */
    private function positions(): array
    {
        $locale = app()->getLocale();

        return array_map(
            static fn (BoardPosition $position): array => [
                'value' => $position->value,
                'label' => $position->label($locale),
            ],
            BoardPosition::cases(),
        );
    }

    /** @return list<array{value: string, label: string}> */
    private function statuses(): array
    {
        $locale = app()->getLocale();

        return array_map(
            static fn (BoardStatus $status): array => [
                'value' => $status->value,
                'label' => $status->label($locale),
            ],
            BoardStatus::cases(),
        );
    }

    /** @return array<string, bool> */
    private function abilities(): array
    {
        return [
            'view' => Gate::allows('board.view'),
            'create' => Gate::allows('board.create'),
            'update' => Gate::allows('board.update'),
            'delete' => Gate::allows('board.delete'),
            'publish' => Gate::allows('board.publish'),
            'reorder' => Gate::allows('board.reorder'),
            'restore' => Gate::allows('board.restore'),
        ];
    }
}
