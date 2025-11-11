<?php
namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Task;
use Laravel\Sanctum\Sanctum;
use Illuminate\Foundation\Testing\RefreshDatabase;

class TaskApiTest extends TestCase {
    use RefreshDatabase;

    public function test_users_can_create_task() {
        $user = User::factory()->create();
        Sanctum::actingAs($user, ['*']);

        $payload = [
            'title' => 'Test Task',
            'description' => 'desc',
            'status' => 'todo',
            'due_date' => now()->addDays(3)->format('Y-m-d'),
            'tags' => ['work','urgent']
        ];

        $resp = $this->postJson('/api/tasks', $payload);
        $resp->assertStatus(201)
             ->assertJsonFragment(['title' => 'Test Task'])
             ->assertJsonStructure(['id','title','tags']);
    }

    public function test_user_cannot_view_others_task() {
        $userA = User::factory()->create();
        $userB = User::factory()->create();
        $task = Task::factory()->create(['user_id' => $userB->id]);

        Sanctum::actingAs($userA, ['*']);
        $this->getJson("/api/tasks/{$task->id}")->assertStatus(403);
    }
    
    public function test_user_can_update_own_task() {
        $user = User::factory()->create();
        $task = Task::factory()->create(['user_id' => $user->id, 'title' => 'Old Title']);
        
        Sanctum::actingAs($user, ['*']);
        
        $response = $this->putJson("/api/tasks/{$task->id}", [
            'title' => 'New Title',
            'status' => 'done'
        ]);
        
        $response->assertStatus(200)
                 ->assertJsonFragment(['title' => 'New Title', 'status' => 'done']);
    }
    
    public function test_user_can_delete_own_task() {
        $user = User::factory()->create();
        $task = Task::factory()->create(['user_id' => $user->id]);
        
        Sanctum::actingAs($user, ['*']);
        
        $response = $this->deleteJson("/api/tasks/{$task->id}");
        $response->assertStatus(200);
        
        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
    }
    
    public function test_tasks_can_be_filtered_by_status() {
        $user = User::factory()->create();
        Task::factory()->create(['user_id' => $user->id, 'status' => 'todo']);
        Task::factory()->create(['user_id' => $user->id, 'status' => 'done']);
        Task::factory()->create(['user_id' => $user->id, 'status' => 'done']);
        
        Sanctum::actingAs($user, ['*']);
        
        $response = $this->getJson('/api/tasks?status=done');
        $response->assertStatus(200);
        
        $data = $response->json('data');
        $this->assertCount(2, $data);
    }
    
    public function test_tasks_can_be_searched_by_title() {
        $user = User::factory()->create();
        Task::factory()->create(['user_id' => $user->id, 'title' => 'Buy groceries']);
        Task::factory()->create(['user_id' => $user->id, 'title' => 'Learn Laravel']);
        
        Sanctum::actingAs($user, ['*']);
        
        $response = $this->getJson('/api/tasks?q=Laravel');
        $response->assertStatus(200)
                 ->assertJsonFragment(['title' => 'Learn Laravel']);
    }
    
    public function test_admin_can_view_all_tasks() {
        $admin = User::factory()->create(['is_admin' => true]);
        $user = User::factory()->create();
        
        Task::factory()->create(['user_id' => $user->id, 'title' => 'User Task']);
        Task::factory()->create(['user_id' => $admin->id, 'title' => 'Admin Task']);
        
        Sanctum::actingAs($admin, ['*']);
        
        $response = $this->getJson('/api/tasks');
        $response->assertStatus(200);
        
        $data = $response->json('data');
        $this->assertGreaterThanOrEqual(2, count($data));
    }
    
    public function test_non_admin_cannot_access_admin_routes() {
        $user = User::factory()->create(['is_admin' => false]);
        
        Sanctum::actingAs($user, ['*']);
        
        $response = $this->getJson('/api/admin/users');
        $response->assertStatus(403);
    }
    
    public function test_admin_can_view_all_users() {
        $admin = User::factory()->create(['is_admin' => true]);
        User::factory()->count(5)->create();
        
        Sanctum::actingAs($admin, ['*']);
        
        $response = $this->getJson('/api/admin/users');
        $response->assertStatus(200);
        
        $this->assertGreaterThanOrEqual(5, count($response->json('data')));
    }
}
