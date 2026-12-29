<?php

namespace App\Http\Controllers;

use App\Http\Requests\SendDirectMessageRequest;
use App\Models\User;
use App\Services\DirectMessageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Feature 22: direct contact. Who may write to whom is decided in UserPolicy::message(). */
class DirectMessageController extends Controller
{
    /** The inbox. Students can also search for someone to write to. */
    public function index(Request $request, DirectMessageService $messages): View
    {
        $user = $request->user();
        $search = trim($request->string('search')->toString());

        return view('messages.index', [
            'conversations' => $messages->inbox($user),
            'unread' => $messages->unreadBySender($user),
            'search' => $search,
            'people' => $user->isStudent() ? $messages->findPeople($user, $search) : collect(),
        ]);
    }

    /** The conversation with one person. Opening it marks their messages as read. */
    public function show(Request $request, User $user, DirectMessageService $messages): View
    {
        $this->authorize('message', $user);

        $messages->markRead($request->user(), $user);

        return view('messages.show', [
            'person' => $user->load('role'),
            'messages' => $messages->conversation($request->user(), $user),
        ]);
    }

    public function store(SendDirectMessageRequest $request, User $user, DirectMessageService $messages): RedirectResponse
    {
        $messages->send($request->user(), $user, $request->validated('body'));

        return redirect()->to(route('messages.show', $user).'#newest');
    }
}
