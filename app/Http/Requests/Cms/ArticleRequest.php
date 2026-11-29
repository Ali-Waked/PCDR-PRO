<?php

declare(strict_types=1);

namespace App\Http\Requests\Cms;

final class ArticleRequest extends EditorialContentRequest
{
    protected string $permission = 'news.update';

    /** @var list<string> */
    protected array $extraFields = [
        'publication_date', 'strategic_goal_id', 'cover_media_id', 'is_featured',
    ];

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'publication_date' => ['required', 'date'],
            'strategic_goal_id' => ['nullable', 'exists:strategic_pillars,id'],
            'cover_media_id' => ['nullable', 'exists:media,id'],
            'is_featured' => ['boolean'],
        ]);
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return array_merge(parent::messages(), [
            'publication_date.required' => 'Publication date is required.',
            'publication_date.date' => 'Publication date must be a valid date.',
        ]);
    }
}
