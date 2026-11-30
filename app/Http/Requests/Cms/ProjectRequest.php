<?php

declare(strict_types=1);

namespace App\Http\Requests\Cms;

use App\Enums\ProjectStatus;

final class ProjectRequest extends EditorialContentRequest
{
    protected string $permission = 'projects.update';

    /** @var list<string> */
    protected array $extraFields = [
        'strategic_goal_id', 'cover_media_id', 'lifecycle_status', 'start_date', 'end_date',
    ];

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'strategic_goal_id' => ['nullable', 'exists:strategic_pillars,id'],
            'cover_media_id' => ['nullable', 'exists:media,id'],
            'lifecycle_status' => ['required', 'string', 'in:'.implode(',', ProjectStatus::values())],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ]);
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return array_merge(parent::messages(), [
            'lifecycle_status.required' => 'Lifecycle status is required.',
            'lifecycle_status.in' => 'Lifecycle status is invalid.',
            'start_date.required' => 'Start date is required.',
            'start_date.date' => 'Start date must be a valid date.',
            'end_date.required' => 'End date is required.',
            'end_date.date' => 'End date must be a valid date.',
            'end_date.after_or_equal' => 'End date must be on or after the start date.',
        ]);
    }
}
