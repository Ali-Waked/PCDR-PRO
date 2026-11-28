<?php

declare(strict_types=1);

return [
    'page_eyebrow' => 'Automated confirmation workflows',
    'page_title' => 'Submission confirmation emails',
    'page_description' => 'Independently configure the acknowledgement sent after a complaint or contact message is saved.',

    'complaint_title' => 'Complaint confirmation email',
    'complaint_description' => 'Sent to the complainant when a complaint with a valid email address is saved.',
    'contact_title' => 'Contact Us confirmation email',
    'contact_description' => 'Sent to the sender when a contact message with a valid email address is saved.',

    'type_complaint' => 'Complaint',
    'type_contact' => 'Contact message',
    'submitter_fallback' => 'there',
    'sample_name' => 'Sample Sender',
    'preview_submission_type' => 'Complaint',

    'enable_label' => 'Automatic sending',
    'status_on' => 'Enabled',
    'status_off' => 'Disabled',
    'subject_label' => 'Email subject',
    'body_label' => 'Email body',
    'body_help' => 'Plain text or safe HTML is supported. Variables are rendered as escaped text; scripts and unsafe markup are removed.',
    'variables_label' => 'Supported variables',
    'variables_description' => 'Only these variables are available in this workflow. Unknown variables are removed safely.',
    'test_recipient_label' => 'Test recipient address',
    'test_recipient_placeholder' => 'admin@example.org',
    'design_note' => 'Messages use the shared PCDR institutional layout with the logo, inline styling, Arabic RTL and English LTR.',

    'preview' => 'Preview',
    'send_test' => 'Send test email',
    'save' => 'Save changes',
    'restore_default' => 'Restore default',
    'saving' => 'Saving…',
    'restoring' => 'Restoring…',
    'test_sending' => 'Sending…',
    'saved' => 'Confirmation email settings saved.',
    'restored' => 'Default content restored. The enable/disable setting was preserved.',
    'preview_failed' => 'The preview could not be generated.',
    'test_failed' => 'The test email could not be sent. Check the recipient address and mail provider.',
    'test_sent' => 'Test email sent with sample data only.',
    'preview_test_sent' => 'Test email sent with sample data only.',
    'preview_test_failed' => 'The test email could not be sent. Check the recipient address and mail provider.',

    'restore_title' => 'Restore default content?',
    'restore_message' => 'This replaces the current subject and body for both languages with the shipped defaults. The enable/disable setting is preserved.',
    'cancel' => 'Cancel',
];
