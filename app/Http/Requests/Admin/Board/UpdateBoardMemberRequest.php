<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Board;

use App\Enums\BoardPosition;
use App\Enums\BoardStatus;
use App\Models\BoardMember;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

final class UpdateBoardMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        $member = $this->route('member');

        return $member instanceof BoardMember
            ? Gate::allows('update', $member)
            : Gate::allows('board.update');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'term_id' => ['sometimes', 'integer', 'exists:board_terms,id'],
            'position' => ['sometimes', Rule::in(BoardPosition::values())],
            'position_label_ar' => ['nullable', 'string', 'max:255'],
            'position_label_en' => ['nullable', 'string', 'max:255'],
            'photo_media_id' => ['nullable', 'integer', 'exists:media,id'],
            'member_since' => ['nullable', 'integer', 'digits:4', 'min:1900', 'max:2200'],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:10000'],
            'social_links' => ['nullable', 'array', 'max:4'],
            'social_links.linkedin' => ['nullable', 'url', 'max:500'],
            'social_links.x' => ['nullable', 'url', 'max:500'],
            'social_links.facebook' => ['nullable', 'url', 'max:500'],
            'social_links.website' => ['nullable', 'url', 'max:500'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'show_contact' => ['sometimes', 'boolean'],
            'consent_obtained' => ['sometimes', 'boolean'],
            'consent_date' => ['nullable', 'date'],
            'consent_note' => ['nullable', 'string', 'max:2000'],
            'status' => ['sometimes', Rule::in(BoardStatus::values())],
            'translations' => ['sometimes', 'array'],
            'translations.ar.name' => ['sometimes', 'required', 'string', 'max:255'],
            'translations.ar.role' => ['nullable', 'string', 'max:255'],
            'translations.ar.lead' => ['nullable', 'string', 'max:2000'],
            'translations.ar.body' => ['nullable', 'string', 'max:100000'],
            'translations.ar.qual' => ['nullable', 'string', 'max:255'],
            'translations.ar.job' => ['nullable', 'string', 'max:255'],
            'translations.en.name' => ['sometimes', 'required', 'string', 'max:255'],
            'translations.en.role' => ['nullable', 'string', 'max:255'],
            'translations.en.lead' => ['nullable', 'string', 'max:2000'],
            'translations.en.body' => ['nullable', 'string', 'max:100000'],
            'translations.en.qual' => ['nullable', 'string', 'max:255'],
            'translations.en.job' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'required' => 'الحقل :attribute مطلوب.',
            'required_with' => 'الحقل :attribute مطلوب عند إدخال رابط تواصل.',
            'integer' => 'يجب أن يكون الحقل :attribute رقماً صحيحاً.',
            'digits' => 'يجب أن يتكون الحقل :attribute من 4 أرقام.',
            'min' => 'قيمة الحقل :attribute أصغر من الحد المسموح.',
            'max' => 'قيمة الحقل :attribute أكبر من الحد المسموح.',
            'exists' => 'القيمة المختارة لـ :attribute غير موجودة.',
            'in' => 'القيمة المختارة لـ :attribute غير صالحة.',
            'boolean' => 'يجب أن يكون الحقل :attribute صحيحاً أو خاطئاً.',
            'date' => 'يجب أن يكون الحقل :attribute تاريخاً صالحاً.',
            'email' => 'يجب أن يكون الحقل :attribute بريداً إلكترونياً صالحاً.',
            'url' => 'يجب أن يكون الحقل :attribute رابطاً صالحاً.',
            'array' => 'يجب أن يكون الحقل :attribute مصفوفة.',
            'string' => 'يجب أن يكون الحقل :attribute نصاً.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'term_id' => 'الدورة',
            'position' => 'المنصب',
            'position_label_ar' => 'مسمى المنصب بالعربية',
            'position_label_en' => 'مسمى المنصب بالإنجليزية',
            'photo_media_id' => 'الصورة',
            'member_since' => 'سنة الانضمام',
            'sort_order' => 'ترتيب العرض',
            'social_links' => 'روابط التواصل الاجتماعي',
            'social_links.linkedin' => 'رابط لينكدإن',
            'social_links.x' => 'رابط إكس',
            'social_links.facebook' => 'رابط فيسبوك',
            'social_links.website' => 'رابط الموقع الإلكتروني',
            'email' => 'البريد الإلكتروني',
            'phone' => 'رقم الهاتف',
            'show_contact' => 'إظهار بيانات التواصل',
            'consent_obtained' => 'تم الحصول على الموافقة',
            'consent_date' => 'تاريخ الموافقة',
            'consent_note' => 'ملاحظة الموافقة',
            'status' => 'الحالة',
            'translations' => 'الترجمات',
            'translations.ar.name' => 'اسم العضو بالعربية',
            'translations.ar.role' => 'مسمى الدور بالعربية',
            'translations.ar.lead' => 'مقدمة العضو بالعربية',
            'translations.ar.body' => 'سيرة العضو بالعربية',
            'translations.ar.qual' => 'المؤهل بالعربية',
            'translations.ar.job' => 'الوظيفة الحالية بالعربية',
            'translations.en.name' => 'اسم العضو بالإنجليزية',
            'translations.en.role' => 'مسمى الدور بالإنجليزية',
            'translations.en.lead' => 'مقدمة العضو بالإنجليزية',
            'translations.en.body' => 'سيرة العضو بالإنجليزية',
            'translations.en.qual' => 'المؤهل بالإنجليزية',
            'translations.en.job' => 'الوظيفة الحالية بالإنجليزية',
        ];
    }
}
