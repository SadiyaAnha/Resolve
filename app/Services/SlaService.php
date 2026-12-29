<?php
namespace App\Services;
use App\Models\{Issue,SlaPolicy};
class SlaService
{
    public function assignDeadlines(Issue $issue): void
    {
        $tier=max(1,min(4,(int)$issue->severity));
        $policy=SlaPolicy::where('category_text',$issue->category_text)->where('priority_tier',$tier)->first()
            ?? SlaPolicy::whereNull('category_text')->where('priority_tier',$tier)->first()
            ?? SlaPolicy::where('is_default',true)->orderBy('priority_tier')->first();
        $fallback=[1=>[1440,10080],2=>[480,4320],3=>[120,1440],4=>[30,360]];
        [$responseMinutes,$resolutionMinutes]=$policy ? [$policy->response_minutes,$policy->resolution_minutes] : $fallback[$tier];
        $now=now(); $issue->forceFill(['response_due_at'=>$now->copy()->addMinutes($responseMinutes),'resolution_due_at'=>$now->copy()->addMinutes($resolutionMinutes)])->save();
    }
    public function markFirstResponse(Issue $issue): void
    {
        if (!$issue->first_responded_at) $issue->forceFill(['first_responded_at'=>now()])->save();
    }
}
