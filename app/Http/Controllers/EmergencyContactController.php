<?php

namespace App\Http\Controllers;

use App\Models\EmergencyContact;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The people a traveller can call if something goes wrong.
 *
 * **These contacts are private.** They are the traveller's own list,
 * they are edited only by the traveller, and they are never shown to
 * anybody else — not to the people on their trip, not in the
 * directory, and not on a public profile.
 *
 * The one exception is deliberate: when the traveller presses the
 * help button, the contacts they have named are included in what the
 * people they named are told. That is the whole point of having them.
 */
class EmergencyContactController extends Controller
{
    /**
     * Add somebody to the list.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:32'],
            'relationship' => ['nullable', 'string', 'max:60'],
        ]);

        $user = $request->user();

        // The order they should be tried in is their own: the new
        // contact goes to the end of the list, and the traveller can
        // move it up.
        $position = (int) $user->emergencyContacts()->max('position') + 1;

        $user->emergencyContacts()->create([
            ...$validated,
            'position' => $position,
        ]);

        return back()->with('success', 'The contact has been added.');
    }

    /**
     * Change somebody on the list.
     */
    public function update(Request $request, EmergencyContact $contact): RedirectResponse
    {
        $this->authorize('update', $contact);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:32'],
            'relationship' => ['nullable', 'string', 'max:60'],
        ]);

        $contact->update($validated);

        return back()->with('success', 'The contact has been updated.');
    }

    /**
     * Take somebody off the list.
     */
    public function destroy(Request $request, EmergencyContact $contact): RedirectResponse
    {
        $this->authorize('delete', $contact);

        $contact->delete();

        return back()->with('success', 'The contact has been removed.');
    }
}
