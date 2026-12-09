<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SignUpTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitor_can_sign_up_and_receives_starter_categories(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Avery Morgan',
            'email' => 'avery@example.test',
            'password' => 'secure-password',
            'password_confirmation' => 'secure-password',
        ]);
        $user = User::where('email', 'avery@example.test')->firstOrFail();

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertTrue(Hash::check('secure-password', $user->password));
        $this->assertDatabaseHas('categories', [
            'user_id' => $user->id,
            'name' => 'Logement',
            'type' => 'expense',
        ]);
        $this->assertDatabaseHas('categories', [
            'user_id' => $user->id,
            'name' => 'Salaire',
            'type' => 'income',
        ]);
    }

    public function test_visitor_cannot_sign_up_with_invalid_details(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => '',
            'email' => 'not-an-email',
            'password' => 'short',
            'password_confirmation' => 'different',
        ]);

        $response->assertSessionHasErrors(['name', 'email', 'password']);
        $this->assertDatabaseCount('users', 0);
        $this->assertGuest();
    }
}
