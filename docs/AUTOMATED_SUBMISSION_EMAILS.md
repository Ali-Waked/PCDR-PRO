# Automated submission confirmation emails

## Architecture that was reused

Template management and automatic sending are separate concerns, but both reuse the existing website email system rather than creating a second settings or mail subsystem:

- `email_templates` and `email_template_translations` remain the source of truth for editable subject, body, name and description.
- `TemplateRenderer` performs allowlist-only `{{ variable }}` interpolation. It never evaluates PHP, Blade or callbacks.
- `EmailHtmlSanitizer` removes scripts, event handlers, active content and unsafe styles from administrator-provided HTML.
- `EmailTemplateContentResolver` resolves database content with a fallback to the shipped defaults in `config/email.php`.
- `EmailTemplatePreviewService`, `EmailMessagePresenter` and `CmsEmailTemplateTestMail` provide the preview/test path in the single template manager.
- `InquiryReplyMail` supplies the shared institutional HTML/text layout, embedded logo, RTL/LTR direction and inline styles.
- `EmailDeliveryLog` records every confirmation with a unique idempotency key.
- Template editing reuses `email_templates.view` and `email_templates.update`; sending switches reuse `settings.view` and `settings.update`.
- The two delivery flags are private Website Settings: `email.complaint_confirmation_enabled` and `email.contact_confirmation_enabled`. A template's `is_active` column is now a template-management status only and no longer gates delivery.

## Dashboard locations

Template management lives in **Communications → Email templates**:

- Direct URL: `/{locale}/cms/email-templates` (for example `/ar/cms/email-templates` or `/en/cms/email-templates`).
- It contains the `complaint_confirmation` and `contact_confirmation` templates, each with Arabic/English tabs, subject, body, variable list, preview, test recipient, test email action, save action and restore-default action.
- It does **not** contain automatic sending switches.

Automatic sending lives in **Site settings → Automatic Email Sending Settings**:

- Direct URL: `/{locale}/cms/settings` (for example `/ar/cms/settings` or `/en/cms/settings`).
- It contains exactly two independent switches: **Complaint Confirmation Email** and **Contact Us Confirmation Email**.
- Save changes with the settings form. The switches load from and persist to the database independently.

The old `/{locale}/cms/submission-emails` URL redirects to `/{locale}/cms/email-templates` so saved links remain useful without exposing a second combined management interface.

## Enable or disable a workflow

In Website Settings, use the switch in the **Automatic Email Sending Settings** section and click **Save changes**:

| Switch | Website Setting key |
|---|---|
| إرسال تأكيد استلام الشكاوى / Send complaint confirmation emails | `email.complaint_confirmation_enabled` |
| إرسال تأكيد استلام رسائل التواصل / Send Contact Us confirmation emails | `email.contact_confirmation_enabled` |

Changing either switch changes only its own setting. When a switch is disabled, no confirmation is sent for that workflow even if a valid submission is saved. Editing a template never changes either switch.

During deployment, the migration seeds these keys from the existing `email_templates.is_active` values, preserving the previously selected enabled/disabled behavior.

## Edit subject, body and design

1. Open **Communications → Email templates**.
2. Choose the complaint or contact confirmation template.
3. Choose the Arabic or English tab.
4. Edit the subject and body for that language.
5. Click **Save changes**.

The body accepts plain text or safe HTML. HTML is sanitized before it is stored, previewed or delivered. The final message is wrapped in the shared PCDR email layout, which supplies the institutional header, logo, typography, spacing, footer and mobile-friendly inline styling.

The two confirmation templates are protected from deletion there because the automated workflows depend on them.

## Supported variables

Only these variables are exposed in the template editor:

| Token | Meaning |
|---|---|
| `{{ submitter_name }}` | Name entered on the complaint or contact form |
| `{{ submission_date }}` | Localized submission date |
| `{{ organization_name }}` | Public organization name in the selected language |
| `{{ submission_type }}` | Localized label: complaint or contact message |

Complaint contents, internal complaint IDs and submission references are intentionally **not** exposed in the confirmation email. Unknown tokens are removed during rendering instead of being evaluated or displayed.

## Preview and test email

In the Email Templates editor, click **Preview** to render the current draft with fixed sample data. The preview supports Arabic RTL and English LTR, desktop/mobile widths, a plain-text tab and an images-blocked check. No mail is sent by previewing.

To send a real test delivery:

1. Enter an administrator-defined address in **Test recipient address**.
2. Click **Send test email**, or use the test button inside the preview dialog.

The test uses the current draft and sample data only. It does not create a complaint, a contact message or a delivery log, and it does not change the saved template or sending settings.

## Sending behavior

Confirmation email is dispatched only after the public record is successfully persisted:

- Complaint: after `ComplaintService::submit()` completes its database transaction and audit/staff notifications.
- Contact Us: after `ContactController::store()` saves the message with `saveOrFail()` and sends the existing internal notice.

No email is sent when validation fails, when the recipient email is missing or invalid, or when the relevant Website Settings switch is disabled. The recipient is always the submitter’s validated email; the sender is always the configured `MAIL_FROM_*` identity. A submitted address is never used as the sender header.

## Queue and worker requirements

The installed queue default is `database`, but this deployment does not provision a Horizon process or queue worker. To avoid silently dropping messages, confirmations are delivered synchronously through the existing mailer and are logged immediately. Mail failures are caught, logged to `email_delivery_logs`, reported to Laravel’s error log, and swallowed so a temporary provider outage never removes or invalidates an already-saved submission.

If a queue worker is added later, switch delivery to a queued mailable dispatched with `afterCommit`, keep the same idempotency key and retry/failed-job policy, and run a supervisor/systemd worker for:

```bash
php artisan queue:work database --tries=3 --backoff=30
```

Until that worker exists, do **not** change these confirmations to queued delivery.

## Duplicate prevention

The idempotency key is a SHA-256 hash of:

- `complaint_confirmation:<complaint reference>`
- `contact_confirmation:<contact reference>`

Before sending, the service checks `email_delivery_logs` for that key and creates the log row before calling the mailer. A repeated request, retry or concurrent duplicate therefore finds the existing row and skips a second delivery. A failed attempt also remains logged, so an ambiguous provider failure cannot produce a duplicate on retry.

## Production configuration requirements

Set these in the production environment:

- `MAIL_MAILER` — a real transport such as `smtp`, `ses`, `postmark` or `resend`; the shipped default is `log`.
- `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_ENCRYPTION` — as required by the chosen transport.
- `MAIL_FROM_ADDRESS` and `MAIL_FROM_NAME` — the official PCDR sender identity.
- `APP_URL` or `MAIL_ASSET_URL` — required when `MAIL_LOGO_MODE=url`; the default `cid` mode embeds the existing logo and needs no public asset URL.
- `EMAIL_INTERNAL_NOTIFICATION_RECIPIENT` — optional internal staff notice address; independent of visitor confirmations.

Run the migration during deployment so existing databases receive both default templates and the two automatic sending settings:

```bash
php artisan migrate
```

If the default templates are removed manually, the Email Templates page recreates them from `config/email.php`, and **Restore default** restores their shipped Arabic and English content without changing the template status or either sending setting.
