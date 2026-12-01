<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Http\Requests\StoreContactMessageRequest;
use App\Models\ContactMessage;
use App\Services\InquiryMailService;
use App\Services\NotificationDispatcher;
use App\Services\PublicContentService;
use App\Services\SubmissionConfirmationMailService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

final class ContactController extends PublicController
{
    public function index(string $locale, PublicContentService $content): Response
    {
        $this->assertPageVisible('contact');

        $copy = $locale === 'ar'
            ? [
                'title' => 'اتصل بنا',
                'description' => 'بيانات التواصل الرسمية ووسائل الاتصال بجمعية العمل التشاركي في الأزمات والكوارث.',
            ]
            : [
                'title' => 'Contact us',
                'description' => 'Official contact details and enquiry form for PCDR.',
            ];

        return Inertia::render('Public/Contact', [
            'contact' => $content->contact($locale),
            'meta' => $this->pageSeo(
                $locale,
                'contact',
                $copy['title'],
                $copy['description'],
                path: "{$locale}/contact",
            ),
        ]);
    }

    public function store(
        string $locale,
        StoreContactMessageRequest $request,
        InquiryMailService $mailService,
        SubmissionConfirmationMailService $confirmations,
        NotificationDispatcher $notifications,
    ): RedirectResponse {
        $this->assertPageVisible('contact');

        $validated = $request->validated();

        $message = DB::transaction(function () use ($validated, $locale, $request): ContactMessage {
            $message = new ContactMessage([
                'reference' => (string) Str::ulid(),
                'category' => 'general',
                'name' => (string) $validated['name'],
                'email' => (string) $validated['email'],
                'subject' => (string) $validated['subject'],
                'message' => (string) $validated['message'],
                'locale' => $locale,
                'consent' => true,
                'ip_hash' => hash('sha256', (string) $request->ip()),
                'user_agent' => mb_strcut((string) $request->userAgent(), 0, 255),
                'status' => 'new',
            ]);
            throw_if($message->saveOrFail() === false, new RuntimeException('Unable to save the contact message.'));

            return $message;
        });

        try {
            $mailService->sendInternalNotification($message, 'contact');
        } catch (\Throwable $exception) {
            report($exception);
        }

        $confirmations->send('contact', $message, $locale, $message->email);

        try {
            $notifications->contactReceived($message->id);
        } catch (\Throwable $exception) {
            report($exception);
        }

        return back()->with('flash', [
            'success' => $locale === 'ar'
                ? 'تم إرسال رسالتك بنجاح. شكراً لتواصلك معنا.'
                : 'Your message has been sent successfully. Thank you for contacting us.',
            'reference' => $message->reference,
        ]);
    }
}
