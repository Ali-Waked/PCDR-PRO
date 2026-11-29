<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Board;

use App\Enums\BoardStatus;
use App\Models\BoardTerm;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

final class UpdateBoardTermRequest extends FormRequest
{
    public function authorize(): bool
    {
        $term = $this->route('term');

        return $term instanceof BoardTerm
            ? Gate::allows('update', $term)
            : Gate::allows('board.update');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $term = $this->route('term');
        $termId = $term instanceof BoardTerm ? $term->getKey() : (int) $term;

        return [
            'start_year' => ['sometimes', 'required', 'integer', 'digits:4', 'min:2000', 'max:2100'],
            'end_year' => ['sometimes', 'required', 'integer', 'digits:4', 'gt:start_year', 'max:2200',
                Rule::unique('board_terms', 'end_year')
                    ->where(fn ($query) => $query->where('start_year', $this->integer('start_year')))
                    ->ignore($termId),
            ],
            'is_current' => ['sometimes', 'boolean'],
            'status' => ['sometimes', Rule::in(BoardStatus::values())],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:10000'],
            'translations' => ['sometimes', 'array'],
            'translations.ar.title' => ['sometimes', 'required', 'string', 'max:255'],
            'translations.ar.description' => ['nullable', 'string', 'max:5000'],
            'translations.en.title' => ['sometimes', 'required', 'string', 'max:255'],
            'translations.en.description' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'required' => 'الحقل :attribute مطلوب.',
            'integer' => 'يجب أن يكون الحقل :attribute رقماً صحيحاً.',
            'digits' => 'يجب أن يتكون الحقل :attribute من 4 أرقام.',
            'min' => 'قيمة الحقل :attribute أصغر من الحد المسموح.',
            'max' => 'قيمة الحقل :attribute أكبر من الحد المسموح.',
            'gt' => 'سنة النهاية يجب أن تكون بعد سنة البداية.',
            'unique' => 'هذه الدورة مسجلة بالفعل.',
            'boolean' => 'يجب أن يكون الحقل :attribute صحيحاً أو خاطئاً.',
            'in' => 'القيمة المختارة لـ :attribute غير صالحة.',
            'array' => 'يجب أن يكون الحقل :attribute مصفوفة.',
            'string' => 'يجب أن يكون الحقل :attribute نصاً.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'start_year' => 'سنة البداية',
            'end_year' => 'سنة النهاية',
            'is_current' => 'الدورة الحالية',
            'status' => 'الحالة',
            'sort_order' => 'ترتيب العرض',
            'translations' => 'الترجمات',
            'translations.ar.title' => 'عنوان الدورة بالعربية',
            'translations.ar.description' => 'وصف الدورة بالعربية',
            'translations.en.title' => 'عنوان الدورة بالإنجليزية',
            'translations.en.description' => 'وصف الدورة بالإنجليزية',
        ];
    }
}
