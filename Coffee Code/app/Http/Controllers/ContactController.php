<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContactRequest;
use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;

class ContactController extends Controller
{
    public function store(ContactRequest $request): RedirectResponse
    {
        $data = $request->validated();
        unset($data['website']);
        $data['ip_hash'] = hash_hmac('sha256', (string) $request->ip(), config('app.key'));
        ContactMessage::create($data);

        return back()->with('success', 'Thank you — your message is safely with our team.');
    }
}
