<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ContactMessageController extends Controller
{
    public function index(): View
    {
        return view('admin.messages', ['messages' => ContactMessage::latest()->paginate(25)]);
    }

    public function show(ContactMessage $contactMessage): View
    {
        $contactMessage->update(['read_at' => now()]);

        return view('admin.message', ['message' => $contactMessage]);
    }

    public function toggle(ContactMessage $contactMessage): RedirectResponse
    {
        $contactMessage->update(['read_at' => $contactMessage->read_at ? null : now()]);

        return back()->with('success', 'Message status updated.');
    }
}
