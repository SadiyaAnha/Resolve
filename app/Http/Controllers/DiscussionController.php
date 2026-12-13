<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\CommentLike;
use App\Models\Issue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DiscussionController extends Controller
{
    /** Everyone signed in can read the thread. */
    public function show(Request $request, Issue $issue): View
    {
        // Feature 3: an issue that is not approved yet has no public discussion.
        abort_unless($issue->isApproved(), 404);
        
        $issue->load('student', 'currentAssignment.staff');

        $comments = $issue->comments()
            ->whereNull('parent_id')
            ->with('author.role')
            ->withCount('likes')
            ->with(['replies' => fn ($q) => $q->withCount('likes')->with('author.role')])
            ->oldest('id')
            ->get();

        $likedIds = CommentLike::where('user_id', $request->user()->id)
            ->whereIn('comment_id', Comment::where('issue_id', $issue->id)->select('id'))
            ->pluck('comment_id')
            ->all();

        return view('issues.discussion', [
            'issue' => $issue,
            'comments' => $comments,
            'likedIds' => $likedIds,
            'canDiscuss' => $request->user()->can('discuss', $issue),
            'total' => $issue->comments()->count(),
        ]);
    }

    /** Post a comment, or a reply when parent_id is given. */
    public function store(Request $request, Issue $issue): RedirectResponse
    {
        $this->authorize('discuss', $issue);

        $data = $request->validate([
            'body' => ['required', 'string', 'max:1000'],
            'parent_id' => ['nullable', 'integer', Rule::exists('comments', 'id')->where('issue_id', $issue->id)],
        ]);

        // Replies stay one level deep: a reply to a reply joins the same thread.
        $parentId = null;
        if (! empty($data['parent_id'])) {
            $parent = Comment::find($data['parent_id']);
            $parentId = $parent->parent_id ?? $parent->id;
        }

        $comment = $issue->comments()->create([
            'user_id' => $request->user()->id,
            'parent_id' => $parentId,
            'body' => $data['body'],
        ]);

        return redirect()->to(route('issues.discussion', $issue).'#comment-'.$comment->id);
    }

    /** Like toggle: press once to like, again to unlike. */
    public function like(Request $request, Comment $comment): RedirectResponse
    {
        $this->authorize('discuss', $comment->issue);

        $userId = $request->user()->id;
        if (! $comment->likes()->where('user_id', $userId)->delete()) {
            $comment->likes()->firstOrCreate(['user_id' => $userId]);
        }

        return redirect()->to(route('issues.discussion', $comment->issue_id).'#comment-'.$comment->id);
    }

    /** The author deletes their own comment. Replies under it are removed with it. */
    public function destroy(Request $request, Comment $comment): RedirectResponse
    {
        $this->authorize('deleteComment', [Issue::class, $comment]);

        $issueId = $comment->issue_id;
        $parentId = $comment->parent_id;
        $comment->delete();

        return redirect()
            ->to(route('issues.discussion', $issueId).($parentId ? '#comment-'.$parentId : ''))
            ->with('success', 'Your comment was deleted.');
    }
}
