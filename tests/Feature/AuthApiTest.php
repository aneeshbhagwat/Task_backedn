<?php
namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

class AuthApiTest extends TestCase {
    use RefreshDatabase;

    public function test_user_can_signup() {
        $response = $this->postJson('/api/auth/signup', [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123'
        ]);

        $response->assertStatus(201)
                 ->assertJsonStructure(['message']);
                 
        $this->assertDatabaseHas('users', [
            'email' => 'john@example.com'
        ]);
    }
    
    public function test_signup_requires_valid_email() {
        $response = $this->postJson('/api/auth/signup', [
            'name' => 'John Doe',
            'email' => 'invalid-email',
            'password' => 'password123',
            'password_confirmation' => 'password123'
        ]);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['email']);
    }
    
    public function test_signup_requires_unique_email() {
        User::factory()->create(['email' => 'existing@example.com']);
        
        $response = $this->postJson('/api/auth/signup', [
            'name' => 'John Doe',
            'email' => 'existing@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123'
        ]);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['email']);
    }
    
    public function test_signup_requires_password_confirmation() {
        $response = $this->postJson('/api/auth/signup', [
            'name' => 'John Doe',
            'email' => 'newuser@example.com',
            'password' => 'password123',
            'password_confirmation' => 'different'
        ]);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['password']);
    }
    
    public function test_user_can_login() {
        $user = User::factory()->create([
            'email' => 'logintest@example.com',
            'password' => 'password123',
            'email_verified_at' => now()
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email' => 'logintest@example.com',
            'password' => 'password123'
        ]);

        $response->assertStatus(200)
                 ->assertJsonStructure(['token', 'user']);
    }
    
    public function test_login_fails_with_invalid_credentials() {
        User::factory()->create([
            'email' => 'wrongpasswordtest@example.com',
            'password' => 'password123'
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email' => 'wrongpasswordtest@example.com',
            'password' => 'wrongpassword'
        ]);

        $response->assertStatus(422);
    }
    
    public function test_login_tracks_last_login_time() {
        $user = User::factory()->create([
            'email' => 'tracklogin@example.com',
            'password' => 'password123',
            'last_login_at' => null
        ]);

        $this->postJson('/api/auth/login', [
            'email' => 'tracklogin@example.com',
            'password' => 'password123'
        ]);

        $user->refresh();
        $this->assertNotNull($user->last_login_at);
    }
    
    public function test_authenticated_user_can_view_profile() {
        $user = User::factory()->create();
        
        $response = $this->actingAs($user, 'sanctum')
                         ->getJson('/api/auth/profile');

        $response->assertStatus(200)
                 ->assertJsonFragment(['email' => $user->email]);
    }
    
    public function test_unauthenticated_user_cannot_view_profile() {
        $response = $this->getJson('/api/auth/profile');

        $response->assertStatus(401);
    }
    
    public function test_email_verification_works() {
        $user = User::factory()->create([
            'email' => 'verifytest@example.com',
            'email_verified_at' => null
        ]);

        $response = $this->getJson("/api/auth/verify?token=testtoken&email=verifytest@example.com");

        $response->assertStatus(200);
        
        $user->refresh();
        $this->assertNotNull($user->email_verified_at);
    }
}
