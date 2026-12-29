<?php
namespace App\Http\Controllers;
use App\Http\Requests\ModerationDecisionRequest;
use App\Models\{Comment,ContentReport,Issue};
use App\Services\NotificationService;
use App\Services\ModerationService;
use Illuminate\Http\{RedirectResponse,Request};
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
class ModerationController extends Controller
{
    public function reports(Request $request): View { $tab=$request->query('tab')==='reviewed'?'reviewed':'pending'; $reports=ContentReport::with(['reporter.role','issue','comment.author'])->when($tab==='reviewed',fn($q)=>$q->where('status','!=',ContentReport::STATUS_PENDING)->latest('reviewed_at'),fn($q)=>$q->pending()->oldest('id'))->paginate(15)->withQueryString(); return view('moderation.reports.index',['reports'=>$reports,'tab'=>$tab,'pendingCount'=>ContentReport::pending()->count(),'reviewedCount'=>ContentReport::where('status','!=',ContentReport::STATUS_PENDING)->count()]); }
    public function show(ContentReport $report): View { $report->load(['reporter.role','issue.student','comment.author.role','comment.hiddenBy','issue.hiddenBy','reviewer']); return view('moderation.reports.show',['report'=>$report]); }
    public function hide(ModerationDecisionRequest $request, ContentReport $report, ModerationService $moderation): RedirectResponse { $what=$report->isAboutComment()?'comment':'post'; $moderation->hide($report,$request->user(),$request->validated('reason')); return redirect()->route('moderation.reports.index')->with('success',"The {$what} was hidden from students and staff."); }
    public function ignore(ModerationDecisionRequest $request, ContentReport $report, ModerationService $moderation): RedirectResponse { $moderation->ignore($report,$request->user(),$request->validated('reason')); return redirect()->route('moderation.reports.index')->with('success','Report ignored. The reason was saved.'); }
    public function hidden(Request $request): View { $type=$request->query('type')==='comments'?'comments':'posts'; $items=$type==='comments'?Comment::onlyHidden()->with(['author','issue'])->whereHas('issue')->latest('hidden_at')->paginate(15)->withQueryString():Issue::onlyHidden()->with(['student'])->latest('hidden_at')->paginate(15)->withQueryString(); return view('moderation.hidden.index',compact('items','type')); }
    public function hiddenPost(Issue $issue): View { abort_unless($issue->isHidden(),404); $issue->load(['student','hiddenBy']); return view('moderation.hidden.show',['item'=>$issue,'type'=>'post','reports'=>$this->reportsAbout($issue)]); }
    public function hiddenComment(Comment $comment): View { abort_unless($comment->isHidden() && $comment->issue()->exists(),404); $comment->load(['author','hiddenBy','issue']); return view('moderation.hidden.show',['item'=>$comment,'type'=>'comment','reports'=>$this->reportsAbout($comment)]); }
    /** Feature 19: every report about this post or comment, newest first, for the hidden content page. */
    private function reportsAbout(Issue|Comment $target): Collection { return ContentReport::about($target)->with('reporter.role')->latest('id')->get(); }
    public function deletePost(Request $request, Issue $issue, NotificationService $notifications): RedirectResponse { abort_unless($issue->isHidden(),404); $author=$issue->student; $admin=$request->user(); $id=$issue->id; $evidence=$issue->resolutionReport?->evidence_path; DB::transaction(function() use($issue,$notifications,$admin,$author){ \App\Models\Notification::where('issue_id',$issue->id)->delete(); $issue->delete(); $notifications->deletedContent($admin,$author,'post'); }); if($evidence) \Illuminate\Support\Facades\Storage::disk('local')->delete($evidence); return redirect()->route('moderation.hidden.index')->with('success',"Hidden post #{$id} deleted; notifications sent."); }
    public function deleteComment(Request $request, Comment $comment, NotificationService $notifications): RedirectResponse { abort_unless($comment->isHidden() && $comment->issue()->exists(),404); $author=$comment->author; $admin=$request->user(); $issueId=$comment->issue_id; DB::transaction(function() use($comment,$notifications,$admin,$author){ $comment->delete(); $notifications->deletedContent($admin,$author,'comment'); }); return redirect()->route('moderation.hidden.index',['type'=>'comments'])->with('success',"Hidden comment deleted from issue #{$issueId}; notifications sent."); }
}
