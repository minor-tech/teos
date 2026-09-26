<?php

// app/Http/Controllers/Admin/MessageController.php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Messages from the public contact page, newest first. Opening one marks it read.
 */
class MessageController extends Controller
{
    public function index(Request $request): View
    {
        $unreadOnly = $request->boolean('unread');

        return view('admin.messages.index', [
            'messages' => ContactMessage::query()
                ->when($unreadOnly, fn ($query) => $query->whereNull('read_at'))
                ->latest()
                ->paginate((int) config('teos.pagination.per_page'))
                ->withQueryString(),
            'unreadOnly' => $unreadOnly,
            'unread' => ContactMessage::query()->whereNull('read_at')->count(),
        ]);
    }

    public function show(ContactMessage $message): View
    {
        if (! $message->isRead()) {
            $message->forceFill(['read_at' => now()])->save();
        }

        return view('admin.messages.show', ['message' => $message]);
    }
}
