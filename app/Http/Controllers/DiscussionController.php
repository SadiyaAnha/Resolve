<?php

namespace App\Http\Controllers;

use App\Models\ContentReport;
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
        $user = $request->user();

        // An issue that is not approved yet has no public discussion, and hidden posts exist only for admins.
        abort_unless($issue->isApproved(), 404);
        abort_if($issue->isHidden() && ! $user->isAdmin(), 404);

        $issue->load('student', 'currentAssignment.staff', 'hiddenBy','campus','building','floor','room');

        // Feature 17: hidden comments (and the replies under them) are removed for everyone except admins.
        $showOwnHidden = ! $user->isAdmin();

        $comments = $issue->comments()
            ->whereNull('parent_id')
            ->when($showOwnHidden, fn ($query) => $query->where(fn ($q) => $q->whereNull('hidden_at')->orWhere('user_id', $user->id)))
            ->with('author.role', 'hiddenBy')
            ->withCount('likes')
            ->with(['replies' => fn ($query) => $query
                ->when($showOwnHidden, fn ($replies) => $replies->where(fn ($q) => $q->whereNull('hidden_at')->orWhere('user_id', $user->id)))
                ->withCount('likes')
                ->with('author.role', 'hiddenBy')])
            ->oldest('id')
            ->get();

        // A hidden reply under a hidden parent would otherwise be unreachable because its parent is filtered out.
        // Show that reply separately to its author without exposing the hidden parent.
        $orphanedHiddenComments = $user->isAdmin() ? collect() : $issue->comments()
            ->whereNotNull('parent_id')->onlyHidden()->where('user_id', $user->id)
            ->whereNotIn('parent_id', $comments->pluck('id'))
            ->with('author.role', 'hiddenBy')->withCount('likes')->oldest('id')->get();

        $likedIds = CommentLike::where('user_id', $user->id)
            ->whereIn('comment_id', Comment::where('issue_id', $issue->id)->select('id'))
            ->pluck('comment_id')
            ->all();

        // Feature 17: what this person has already reported, so the button can say "Reported".
        $reportedCommentIds = ContentReport::where('reporter_id', $user->id)
            ->whereIn('comment_id', Comment::where('issue_id', $issue->id)->select('id'))
            ->pluck('comment_id')
            ->all();

        return view('issues.discussion', [
            'issue' => $issue,
            'comments' => $comments,
            'orphanedHiddenComments' => $orphanedHiddenComments,
            'likedIds' => $likedIds,
            'canDiscuss' => $user->can('discuss', $issue),
            'canReport' => ($user->isStudent() || $user->isStaff()) && ! $issue->isHidden(),
            'issueReported' => ContentReport::about($issue)->where('reporter_id', $user->id)->exists(),
            'reportedCommentIds' => $reportedCommentIds,
            'total' => $comments->count() + $comments->sum(fn ($comment) => $comment->replies->count()) + $orphanedHiddenComments->count(),
        ]);
    }

    /** Post a comment, or a reply when parent_id is given. */
    public function store(Request $request, Issue $issue): RedirectResponse
    {
        $this->authorize('discuss', $issue);

        $data = $request->validate([
            'body' => ['required', 'string', 'max:1000'],
            'parent_id' => ['nullable', 'integer', Rule::exists('comments', 'id')->where('issue_id', $issue->id)->whereNull('hidden_at')],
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
        abort_if($comment->isHidden() && ! $request->user()->isAdmin(), 404);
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
