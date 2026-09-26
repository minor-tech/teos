{{-- resources/views/mail/contact-message.blade.php --}}
{{ __('site.contact.mail_intro') }}

{{ __('site.contact.fields.name') }}: {{ $contactMessage->name }}
{{ __('site.contact.fields.phone') }}: {{ \App\Support\PhoneNumber::display($contactMessage->phone) }}
@if ($contactMessage->email)
{{ __('site.contact.fields.email') }}: {{ $contactMessage->email }}
@endif
@if ($contactMessage->school)
{{ __('site.contact.fields.school') }}: {{ $contactMessage->school }}
@endif

{{ $contactMessage->message }}

{{ route('admin.messages.show', $contactMessage) }}
