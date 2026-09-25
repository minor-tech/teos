<?php

// app/Notifications/ReminderNotification.php

namespace App\Notifications;

use App\Enums\ReminderType;
use App\Services\Reminders\Reminder;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * A reminder, delivered in-app (the database channel, shown under Reminders) or by email.
 * Queued, so a slow mail server never holds up the engine.
 */
class ReminderNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public ReminderType $type;

    public string $title;

    /** @var list<string> */
    public array $lines;

    public ?string $url;

    public function __construct(Reminder $reminder)
    {
        // Only plain values: the queue serialises the notification.
        $this->type = $reminder->type;
        $this->title = $reminder->title;
        $this->lines = $reminder->lines;
        $this->url = $reminder->url;
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return [$this->type->channel()];
    }

    /**
     * @return array{type: string, title: string, body: string|null, url: string|null}
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => $this->type->value,
            'title' => $this->title,
            'body' => $this->lines[0] ?? null,
            'url' => $this->url,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)->subject($this->title)->greeting($this->title);

        foreach ($this->lines as $line) {
            $message->line($line);
        }

        if ($this->url !== null) {
            $message->action(__('reminders.open_teos'), $this->url);
        }

        return $message->salutation(__('reminders.signature'));
    }
}
