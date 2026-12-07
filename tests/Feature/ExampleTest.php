<?php

namespace Tests\Feature;

use App\Models\Genre;
use App\Models\Movie;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_guest_is_redirected_from_create_and_intended_is_preserved(): void
    {
        $this->get('/movies/create')
            ->assertRedirect('/login');

        $this->assertStringEndsWith('/movies/create', session()->pull('url.intended'));
    }

    public function test_registration_creates_hashed_password_and_logs_user_in(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect('/movies');
        $this->assertAuthenticated();

        $user = User::where('email', 'test@example.com')->firstOrFail();
        $this->assertNotSame('password123', $user->password);
        $this->assertStringStartsWith('$2y$', $user->password);
        $this->assertSame('user', $user->role);
    }

    public function test_failed_login_uses_a_generic_error_and_preserves_email(): void
    {
        User::factory()->create([
            'email' => 'known@example.com',
            'password' => 'password123',
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => 'known@example.com',
            'password' => 'wrong-password',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors([
            'email' => 'The provided credentials do not match our records.',
        ]);
        $response->assertSessionHasInput('email', 'known@example.com');
        $this->assertGuest();
    }

    public function test_only_admins_can_create_update_or_delete_movies(): void
    {
        $genre = Genre::create(['name' => 'Drama']);
        $movie = Movie::create([
            'title' => 'Test Movie',
            'director' => 'Cathy Garcia-Sampana',
            'genre_id' => $genre->id,
            'year' => 2020,
        ]);
        $user = User::factory()->create();

        $this->get('/movies')->assertOk();
        $this->get("/movies/{$movie->id}")->assertOk();

        $this->actingAs($user)
            ->get('/movies')
            ->assertOk()
            ->assertDontSee('Add Movie')
            ->assertDontSee('Edit')
            ->assertDontSee('Delete')
            ->assertSee('You are viewing this list in read-only mode.');

        $this->get('/movies/create')->assertForbidden();
        $this->post('/movies', [
            'title' => 'Another Movie',
            'director' => 'Cathy Garcia-Sampana',
            'genre_id' => $genre->id,
            'year' => 2021,
        ])->assertForbidden();
        $this->get("/movies/{$movie->id}/edit")->assertForbidden();
        $this->put("/movies/{$movie->id}", [
            'title' => 'Updated Movie',
            'director' => 'Cathy Garcia-Sampana',
            'genre_id' => $genre->id,
            'year' => 2021,
        ])->assertForbidden();
        $this->delete("/movies/{$movie->id}")->assertForbidden();
    }

    public function test_admin_can_create_movies_and_sees_mutation_actions(): void
    {
        $admin = User::factory()->create();
        $admin->role = 'admin';
        $admin->save();
        $genre = Genre::create(['name' => 'Drama']);
        Movie::create([
            'title' => 'Test Movie',
            'director' => 'Cathy Garcia-Sampana',
            'genre_id' => $genre->id,
            'year' => 2020,
        ]);

        $this->actingAs($admin)
            ->get('/movies')
            ->assertOk()
            ->assertSee('+ Add Movie')
            ->assertSee('Edit')
            ->assertSee('Delete');

        $this->get('/movies/create')->assertOk();
    }
}
