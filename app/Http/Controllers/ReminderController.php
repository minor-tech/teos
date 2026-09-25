<?php

// app/Http/Controllers/ReminderController.php

namespace App\Http\Controllers;

use App\Actions\Reminders\SaveReminderSettings;
use App\Enums\ReminderType;
use App\Http\Responses\FormSaved;
use App\Models\User;
use App\Support\Reminders\ReminderSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * In-app reminders (the teacher's own notifications only) and the reminder settings.
 */
class ReminderController extends Controller
{
    public function index(Request $request): View
    {
        return view('reminders.index', [
            'reminders' => $this->user($request)->notifications()->latest()->paginate((int) config('teos.pagination.per_page')),
        ]);
    }

    /**
     * Marks one reminder read and goes where it points (only ever a TEOS page).
     */
    public function open(Request $request, string $id): RedirectResponse
    {
        $reminder = $this->user($request)->notifications()->whereKey($id)->firstOrFail();
        $reminder->markAsRead();

        $url = (string) ($reminder->data['url'] ?? '');

        return str_starts_with($url, url('/')) ? redirect()->to($url) : redirect()->route('reminders.index');
    }

    public function readAll(Request $request): FormSaved
    {
        $this->user($request)->unreadNotifications()->update(['read_at' => now()]);

        return new FormSaved(__('reminders.all_read'), route('reminders.index'), 'info');
    }

    public function settings(Request $request): View
    {
        $user = $this->user($request);

        return view('reminders.settings', [
            'settings' => ReminderSettings::for($user),
            'types' => ReminderType::cases(),
            'lessonMinutes' => SaveReminderSettings::LESSON_MINUTES,
            'accountEmail' => $user->email,
        ]);
    }

    public function updateSettings(Request $request, SaveReminderSettings $save): FormSaved
    {
        $save->handle($this->user($request), $request->all());

        return new FormSaved(__('reminders.settings.saved'), route('reminders.settings'));
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
