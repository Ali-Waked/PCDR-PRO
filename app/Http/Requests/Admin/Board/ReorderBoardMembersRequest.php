<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Board;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

final class ReorderBoardMembersRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('board.reorder');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'orders' => ['required', 'array', 'min:1', 'max:100'],
            'orders.*.id' => ['required', 'integer', 'exists:board_members,id'],
            'orders.*.sort_order' => ['required', 'integer', 'min:0', 'max:10000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'required' => 'الحقل :attribute مطلوب.',
            'integer' => 'يجب أن يكون الحقل :attribute رقماً صحيحاً.',
            'min' => 'قيمة الحقل :attribute أصغر من الحد المسموح.',
            'max' => 'قيمة الحقل :attribute أكبر من الحد المسموح.',
            'exists' => 'القيمة المختارة لـ :attribute غير موجودة.',
            'array' => 'يجب أن يكون الحقل :attribute مصفوفة.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'orders' => 'ترتيب الأعضاء',
            'orders.*.id' => 'معرف العضو',
            'orders.*.sort_order' => 'ترتيب العرض',
        ];
    }

    /**
     * Return only the validated reorder payload.
     *
     * @return array<int, array{id: int, sort_order: int}>
     */
    public function orders(): array
    {
        /** @var array<int, array{id: int, sort_order: int}> $orders */
        $orders = $this->validated('orders', []);

        return array_values($orders);
    }
}
