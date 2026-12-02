<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\Board\CreateBoardTerm;
use App\Actions\Board\DeleteBoardTerm;
use App\Actions\Board\RestoreBoardTerm;
use App\Actions\Board\SetCurrentBoardTerm;
use App\Actions\Board\StartNewTermFromPrevious;
use App\Actions\Board\UpdateBoardTerm;
use App\Enums\BoardStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Board\StoreBoardTermRequest;
use App\Http\Requests\Admin\Board\UpdateBoardTermRequest;
use App\Http\Resources\Board\BoardTermResource;
use App\Models\BoardMember;
use App\Models\BoardTerm;
use App\Services\BoardQueryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

final class BoardTermController extends Controller
{
    public function index(string $locale, BoardQueryService $boards): Response
    {
        Gate::authorize('viewAny', BoardTerm::class);

        $summary = $boards->dashboardSummary();

        return Inertia::render('Admin/Board/Terms/Index', [
            'terms' => $boards->adminTerms(),
            'currentMembers' => $boards->adminMembers($summary['current_term']['id'] ?? null),
            'summary' => $summary,
            'statuses' => $this->statuses(),
            'can' => $this->abilities(),
            'filters' => ['term' => null],
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', BoardTerm::class);

        return Inertia::render('Admin/Board/Terms/Form', [
            'term' => null,
            'statuses' => $this->statuses(),
            'can' => $this->abilities(),
        ]);
    }

    public function store(string $locale, StoreBoardTermRequest $request, CreateBoardTerm $action): RedirectResponse
    {
        $action->handle($request->validated());

        return $this->redirect($locale)->with('flash', ['success' => __('website.cms.saved')]);
    }

    public function edit(string $locale, BoardTerm $term): Response
    {
        Gate::authorize('update', $term);

        return Inertia::render('Admin/Board/Terms/Form', [
            'term' => BoardTermResource::make($term->load('translations'))->resolve(),
            'statuses' => $this->statuses(),
            'can' => $this->abilities(),
        ]);
    }

    public function update(
        string $locale,
        UpdateBoardTermRequest $request,
        BoardTerm $term,
        UpdateBoardTerm $action,
    ): RedirectResponse {
        $action->handle($term, $request->validated());

        return $this->redirect($locale)->with('flash', ['success' => __('website.cms.saved')]);
    }

    public function destroy(string $locale, BoardTerm $term, DeleteBoardTerm $action): RedirectResponse
    {
        Gate::authorize('delete', $term);
        $action->handle($term);

        return $this->redirect($locale)->with('flash', ['success' => __('website.cms.saved')]);
    }

    public function restore(string $locale, BoardTerm $term, RestoreBoardTerm $action): RedirectResponse
    {
        Gate::authorize('restore', $term);
        $action->handle($term);

        return $this->redirect($locale)->with('flash', ['success' => __('website.cms.saved')]);
    }

    public function makeCurrent(string $locale, BoardTerm $term, SetCurrentBoardTerm $action): RedirectResponse
    {
        Gate::authorize('setCurrent', $term);
        $action->handle($term);

        return $this->redirect($locale)->with('flash', ['success' => __('website.cms.saved')]);
    }

    public function startNext(
        string $locale,
        Request $request,
        BoardTerm $term,
        StartNewTermFromPrevious $action,
    ): RedirectResponse {
        Gate::authorize('startFromPrevious', $term);

        $validated = $request->validate([
            'start_year' => ['sometimes', 'integer', 'digits:4', 'min:2000', 'max:2200'],
            'end_year' => ['sometimes', 'integer', 'digits:4', 'gt:start_year', 'max:2200'],
            'translations' => ['sometimes', 'array'],
            'translations.*.title' => ['required_with:translations', 'string', 'max:255'],
            'translations.*.description' => ['nullable', 'string', 'max:5000'],
            'member_ids' => ['sometimes', 'array', 'max:100'],
            'member_ids.*' => ['integer', 'exists:board_members,id'],
            'copy_private_data' => ['sometimes', 'boolean'],
            'is_current' => ['sometimes', 'boolean'],
            'status' => ['sometimes', 'string', 'in:draft,published,archived'],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:10000'],
        ]);

        try {
            $action->handle(
                $term,
                $validated,
                array_map('intval', (array) ($validated['member_ids'] ?? [])),
                (bool) ($validated['copy_private_data'] ?? false),
            );
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['message' => $exception->getMessage()]);
        }

        return $this->redirect($locale)->with('flash', ['success' => __('website.cms.saved')]);
    }

    private function redirect(string $locale): RedirectResponse
    {
        return redirect()->route('admin.board.terms.index', ['locale' => $locale]);
    }

    /** @return list<array{value: string, label: string}> */
    private function statuses(): array
    {
        return array_map(
            static fn (BoardStatus $status): array => [
                'value' => $status->value,
                'label' => $status->label(app()->getLocale()),
            ],
            BoardStatus::cases(),
        );
    }

    /** @return array<string, bool> */
    private function abilities(): array
    {
        return [
            'view' => Gate::allows('board.view'),
            'viewMembers' => Gate::allows('viewAny', BoardMember::class),
            'create' => Gate::allows('board.create'),
            'update' => Gate::allows('board.update'),
            'delete' => Gate::allows('board.delete'),
            'publish' => Gate::allows('board.publish'),
            'reorder' => Gate::allows('board.reorder'),
            'restore' => Gate::allows('board.restore'),
        ];
    }
}
