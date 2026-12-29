<?php
namespace Tests\Feature;
use App\Models\{Issue,Notification,SlaPolicy,User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;
class SlaEscalationTest extends TestCase
{
 use RefreshDatabase;
 public function test_issue_reporting_assigns_deadlines_from_fallback_policy(): void { $student=User::factory()->student()->create();SlaPolicy::create(['category_text'=>null,'priority_tier'=>2,'response_minutes'=>60,'resolution_minutes'=>240,'is_default'=>true]);$this->actingAs($student)->post(route('issues.store'),['title'=>'Wi-Fi outage','description'=>'Campus Wi-Fi has been unavailable for hours.','location_details'=>'Building A','severity'=>2])->assertRedirect();$issue=Issue::firstOrFail();$this->assertNotNull($issue->response_due_at);$this->assertNotNull($issue->resolution_due_at);$this->assertEqualsWithDelta(60,$issue->created_at->diffInMinutes($issue->response_due_at),1); }
 public function test_escalation_runs_once_per_deadline_level_and_notifies_admins(): void { $admin=User::factory()->admin()->create();$issue=Issue::factory()->create(['severity'=>3,'response_due_at'=>now()->subHours(2),'resolution_due_at'=>now()->addDay()]);Artisan::call('sla:check-escalations');Artisan::call('sla:check-escalations');$this->assertDatabaseCount('sla_escalations',1);$this->assertDatabaseCount('notifications',1);$this->assertNotNull($issue->fresh()->response_overdue_at); }
 public function test_low_priority_hidden_and_resolved_issues_are_skipped(): void { User::factory()->admin()->create();$low=Issue::factory()->create(['severity'=>2]);$low->forceFill(['response_due_at'=>now()->subDay(),'resolution_due_at'=>now()->subDay()])->save();$hidden=Issue::factory()->create(['severity'=>4]);$hidden->forceFill(['hidden_at'=>now(),'response_due_at'=>now()->subDay(),'resolution_due_at'=>now()->subDay()])->save();$resolved=Issue::factory()->create(['severity'=>4]);$resolved->forceFill(['status'=>Issue::STATUS_RESOLVED,'response_due_at'=>now()->subDay(),'resolution_due_at'=>now()->subDay()])->save();Artisan::call('sla:check-escalations');$this->assertDatabaseCount('sla_escalations',0); }
 public function test_first_assignment_records_first_response_timestamp(): void { $issue=Issue::factory()->create();$admin=User::factory()->admin()->create();$staff=User::factory()->staff()->create();$this->actingAs($admin)->post(route('issues.assignment.store',$issue),['staff_id'=>$staff->id])->assertRedirect();$this->assertNotNull($issue->fresh()->first_responded_at); }
}
