<?php

// app/Actions/Site/SaveContactMessage.php

namespace App\Actions\Site;

use App\Mail\ContactMessageReceived;
use App\Models\ContactMessage;
use App\Support\PhoneNumber;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Throwable;

/**
 * A message from the public contact page: checked, saved for the super admin's Messages screen, and
 * emailed to the admin address (config teos.contact.admin_email). A filled honeypot field means a bot:
 * the message is quietly dropped (the sender sees the normal thank-you).
 */
final class SaveContactMessage
{
    /** The hidden field bots fill in and people never see. */
    public const HONEYPOT = 'website';

    /**
     * @param  array<string, mixed>  $input
     */
    public function handle(array $input, ?string $ip): ?ContactMessage
    {
        if (filled($input[self::HONEYPOT] ?? null)) {
            return null;
        }

        $data = Validator::make($input, [
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:20', function (string $attribute, mixed $value, \Closure $fail) {
                if (PhoneNumber::normalise((string) $value) === null) {
                    $fail(__('site.contact.bad_phone'));
                }
            }],
            'email' => ['nullable', 'email', 'max:150'],
            'school' => ['nullable', 'string', 'max:150'],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
        ], [], __('site.contact.fields'))->validate();

        $message = new ContactMessage;
        $message->forceFill([
            'name' => trim($data['name']),
            'phone' => PhoneNumber::normalise($data['phone']),
            'email' => $data['email'] ?? null,
            'school' => isset($data['school']) ? trim($data['school']) : null,
            'message' => trim($data['message']),
            'ip_address' => $ip,
        ])->save();

        $to = config('teos.contact.admin_email');

        if (filled($to)) {
            // The message is saved either way; a mail problem must not lose it or bother the sender.
            try {
                Mail::to($to)->send(new ContactMessageReceived($message));
            } catch (Throwable $exception) {
                Log::warning('Contact message saved but not emailed', ['id' => $message->id, 'error' => $exception->getMessage()]);
            }
        }

        return $message;
    }
}
