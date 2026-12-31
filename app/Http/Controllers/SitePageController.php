<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The pages about Pothik itself.
 */
class SitePageController extends Controller
{
    public function about(): Response
    {
        return Inertia::render('Site/About');
    }

    public function privacy(): Response
    {
        return Inertia::render('Site/Privacy', ['email' => config('site.contact.email')]);
    }

    public function contact(Request $request): Response
    {
        return Inertia::render('Site/Contact', [
            'contact' => array_filter(config('site.contact')),
            'sender' => $request->user()?->only(['name', 'email']),
        ]);
    }

    public function storeMessage(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:200'],
            'subject' => ['nullable', 'string', 'max:200'],
            'body' => ['required', 'string', 'min:10', 'max:5000'],
        ]);

        // A person never sees this field; a script fills it in.
        if (! $request->filled('website')) {
            ContactMessage::query()->create($validated);
        }

        return back()->with('success', 'Thank you. We have your message.');
    }
}
