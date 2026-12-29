<?php
namespace Tests\Feature;
use App\Models\{Comment,Issue,Notification,User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class HiddenContentManagementTest extends TestCase
{
 use RefreshDatabase;
 public function test_hidden_post_is_visible_to_author_and_admin_but_not_other_users_and_is_listed_for_admin(): void
 {
  $author=User::factory()->student()->create(); $other=User::factory()->student()->create(); $admin=User::factory()->admin()->create();
  $issue=Issue::factory()->for($author,'student')->create(); $issue->forceFill(['hidden_at'=>now(),'hidden_by'=>$admin->id,'hidden_reason'=>'Duplicate post'])->save();
  $this->actingAs($author)->get(route('issues.show',$issue))->assertOk()->assertSee('Your post has been hidden')->assertSee('Duplicate post')->assertDontSee('aria-label="Issue progress"');
  $this->actingAs($other)->get(route('issues.show',$issue))->assertForbidden();
  $this->actingAs($author)->get(route('issues.index'))->assertSee($issue->title);
  $this->actingAs($admin)->get(route('moderation.hidden.index'))->assertOk()->assertSee($issue->title);
 }
 public function test_hidden_comment_is_visible_to_its_author_and_admin_only(): void
 {
  $reporter=User::factory()->student()->create(); $author=User::factory()->student()->create(); $admin=User::factory()->admin()->create();
  $issue=Issue::factory()->for($reporter,'student')->create();
  $comment=$issue->comments()->create(['user_id'=>$author->id,'body'=>'My hidden comment']); $comment->forceFill(['hidden_at'=>now(),'hidden_by'=>$admin->id,'hidden_reason'=>'Abusive'])->save();
  $this->actingAs($author)->get(route('issues.discussion',$issue))->assertOk()->assertSee('My hidden comment')->assertSee('Hidden');
  $this->actingAs($reporter)->get(route('issues.discussion',$issue))->assertDontSee('My hidden comment');
  $this->actingAs($admin)->get(route('moderation.hidden.index',['type'=>'comments']))->assertOk()->assertSee('My hidden comment');
 }
 public function test_admin_deleting_hidden_comment_removes_replies_and_notifies_admin_and_author(): void
 {
  $reporter=User::factory()->student()->create(); $author=User::factory()->staff()->create(); $admin=User::factory()->admin()->create();
  $issue=Issue::factory()->for($reporter,'student')->create();
  $comment=$issue->comments()->create(['user_id'=>$author->id,'body'=>'Hidden parent']); $comment->forceFill(['hidden_at'=>now(),'hidden_by'=>$admin->id,'hidden_reason'=>'Reason'])->save();
  $reply=$issue->comments()->create(['user_id'=>$reporter->id,'parent_id'=>$comment->id,'body'=>'Reply']);
  $this->actingAs($admin)->delete(route('moderation.hidden.comments.delete',$comment))->assertRedirect();
  $this->assertDatabaseMissing('comments',['id'=>$comment->id]); $this->assertDatabaseMissing('comments',['id'=>$reply->id]);
  $this->assertDatabaseHas('notifications',['user_id'=>$admin->id,'issue_id'=>null]);
  $this->assertDatabaseHas('notifications',['user_id'=>$author->id,'issue_id'=>null]);
 }
 public function test_admin_deleting_hidden_post_removes_related_notifications_and_preserves_deletion_notice(): void
 {
  $author=User::factory()->student()->create(); $admin=User::factory()->admin()->create();
  $issue=Issue::factory()->for($author,'student')->create(); $issue->forceFill(['hidden_at'=>now(),'hidden_by'=>$admin->id,'hidden_reason'=>'Reason'])->save();
  Notification::create(['user_id'=>$author->id,'issue_id'=>$issue->id,'message'=>'Old issue notice']);
  $this->actingAs($admin)->delete(route('moderation.hidden.posts.delete',$issue))->assertRedirect();
  $this->assertDatabaseMissing('issues',['id'=>$issue->id]);
  $this->assertDatabaseHas('notifications',['user_id'=>$author->id,'issue_id'=>null,'message'=>'Your post was permanently deleted by an administrator.']);
  $this->assertDatabaseHas('notifications',['user_id'=>$admin->id,'issue_id'=>null]);
 }
}
