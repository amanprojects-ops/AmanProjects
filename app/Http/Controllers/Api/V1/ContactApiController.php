<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ContactApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->ensurePermission($request, 'contacts.manage');

        $query = Contact::query();
        $filter = $request->get('filter', 'all');
        if ($filter === 'unread') {
            $query->where('read', false);
        } elseif ($filter === 'replied') {
            $query->whereNotNull('replied_at');
        }

        if ($request->filled('search')) {
            $term = trim($request->search);
            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', "%{$term}%")
                  ->orWhere('email', 'like', "%{$term}%")
                  ->orWhere('phone', 'like', "%{$term}%")
                  ->orWhere('subject', 'like', "%{$term}%")
                  ->orWhere('message', 'like', "%{$term}%");
            });
        }

        $contacts = $query->latest('id')->paginate(min(50, max(5, (int) $request->get('per_page', 20))));

        return response()->json([
            'status' => 'success',
            'data'   => [
                'unread_count' => Contact::where('read', false)->count(),
                'items'        => $contacts->items(),
                'current_page' => $contacts->currentPage(),
                'last_page'    => $contacts->lastPage(),
                'total'        => $contacts->total(),
            ],
        ]);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $this->ensurePermission($request, 'contacts.manage');
        $contact = Contact::findOrFail($id);
        if (!$contact->read) {
            $contact->update(['read' => true]);
        }

        return response()->json([
            'status' => 'success',
            'data'   => $contact,
        ]);
    }

    public function markReplied(Request $request, int $id): JsonResponse
    {
        $this->ensurePermission($request, 'contacts.manage');
        $contact = Contact::findOrFail($id);
        $contact->update([
            'read'       => true,
            'replied_at' => now(),
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Inquiry marked as replied.',
            'data'    => $contact,
        ]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $this->ensurePermission($request, 'contacts.manage');
        $contact = Contact::findOrFail($id);
        $contact->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'Inquiry deleted.',
        ]);
    }

    private function ensurePermission(Request $request, string $permission): void
    {
        $user = $request->user();
        if (!$user || (!$user->isAdmin() && !$user->hasPermission($permission))) {
            abort(403, 'You do not have permission to manage contact inquiries.');
        }
    }
}
