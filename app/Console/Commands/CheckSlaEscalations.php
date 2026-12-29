<?php
namespace App\Console\Commands;
use App\Models\{Issue,Role,User};
use App\Services\NotificationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
class CheckSlaEscalations extends Command
{
    protected $signature='sla:check-escalations';
    protected $description='Flag overdue high-priority issues and notify supervisors exactly once per escalation level.';
    public function handle(NotificationService $notifications): int
    {
        // This repository has no supervisor/manager role: admins are the supervisor recipients.
        $supervisors=User::withRole(Role::ADMIN)->get();
        // Severity 3 = High and 4 = Critical in Issue::SEVERITIES.
        $issues=Issue::live()->whereIn('severity',[3,4])->whereNotIn('status',[Issue::STATUS_RESOLVED])->get();
        foreach($issues as $issue){
            foreach(['response','resolution'] as $type){
                $due=$type==='response'?$issue->response_due_at:$issue->resolution_due_at;
                if(!$due || now()->lt($due) || ($type==='response' && $issue->first_responded_at)) continue;
                if($type==='resolution' && in_array($issue->status,[Issue::STATUS_RESOLVED],true)) continue;
                $overdueAt=$type==='response'?'response_overdue_at':'resolution_overdue_at';
                if(!$issue->{$overdueAt}) $issue->forceFill([$overdueAt=>$due])->save();
                foreach([1,2] as $level){
                    $threshold=$due->copy()->addHours(($level-1)*24);
                    if(now()->lt($threshold)) continue;
                    $created=DB::transaction(function () use ($issue,$type,$level,$supervisors,$notifications) {
                        $inserted=DB::table('sla_escalations')->insertOrIgnore(['issue_id'=>$issue->id,'deadline_type'=>$type,'level'=>$level,'recipient_id'=>null,'recipient_info'=>\Illuminate\Support\Str::limit('admin_user_ids:'.$supervisors->pluck('id')->implode(','),255,''),'notified_at'=>now(),'created_at'=>now(),'updated_at'=>now()]);
                        if(!$inserted) return false;
                        $notifications->slaEscalation($issue,$supervisors,$type,$level);
                        return true;
                    });
                    if(!$created) continue;
                }
            }
        }
        $this->info('SLA escalation check completed.'); return self::SUCCESS;
    }
}
