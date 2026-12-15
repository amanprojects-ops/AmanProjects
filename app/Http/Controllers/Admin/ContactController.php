<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ContactController extends Controller
{
    public function index(): View
    {
        $contacts = Contact::latest()->paginate(20);
        return view('admin.contacts.index', compact('contacts'));
    }

    public function show(Contact $contact): View
    {
        if (!$contact->read) {
            $contact->update(['read' => true]);
        }
        return view('admin.contacts.show', compact('contact'));
    }

    public function markReplied(Contact $contact): RedirectResponse
    {
        $contact->update([
            'read'       => true,
            'replied_at' => now(),
        ]);

        return back()->with('success', 'Message marked as replied.');
    }

    public function destroy(Contact $contact): RedirectResponse
    {
        $contact->delete();
        return redirect()->route('admin.contacts.index')->with('success', 'Contact deleted successfully.');
    }
}
