<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\ReportGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityControlsTest extends TestCase
{
    use RefreshDatabase;

    public function test_private_routes_require_authentication(): void
    {
        $responses = [
            $this->get(route('dashboard')),
            $this->get(route('categories.index')),
            $this->get(route('transactions.index')),
            $this->get(route('budgets.index')),
            $this->get(route('reports.index')),
            $this->get(route('reports.download')),
            $this->post(route('logout')),
            $this->post(route('categories.store')),
            $this->delete(route('categories.destroy', 1)),
            $this->post(route('transactions.store')),
            $this->delete(route('transactions.destroy', 1)),
            $this->put(route('budgets.update')),
            $this->post(route('reports.generate')),
        ];

        foreach ($responses as $response) {
            $response->assertRedirect(route('login'));
        }
    }

    public function test_user_cannot_delete_another_users_category_or_transaction(): void
    {
        $owner = $this->createUser('owner@example.test');
        $otherUser = $this->createUser('other@example.test');
        $category = $owner->categories()->create([
            'name' => 'Private category',
            'type' => 'expense',
        ]);
        $transaction = $owner->transactions()->create([
            'type' => 'expense',
            'amount' => 42.50,
            'transaction_date' => '2026-12-01',
            'category_id' => $category->id,
        ]);

        $this->actingAs($otherUser)
            ->delete(route('categories.destroy', $category))
            ->assertNotFound();
        $this->delete(route('transactions.destroy', $transaction))
            ->assertNotFound();

        $this->assertDatabaseHas('categories', ['id' => $category->id, 'user_id' => $owner->id]);
        $this->assertDatabaseHas('transactions', ['id' => $transaction->id, 'user_id' => $owner->id]);
    }

    public function test_transaction_cannot_use_another_users_category(): void
    {
        $user = $this->createUser('user@example.test');
        $otherUser = $this->createUser('other@example.test');
        $foreignCategory = $otherUser->categories()->create([
            'name' => 'Other user category',
            'type' => 'expense',
        ]);

        $this->actingAs($user)
            ->post(route('transactions.store'), [
                'type' => 'expense',
                'amount' => 12.50,
                'transaction_date' => '2026-12-01',
                'category_id' => $foreignCategory->id,
            ])
            ->assertSessionHasErrors('category_id');

        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_login_attempts_are_rate_limited(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('login.store'), [
                'email' => 'unknown@example.test',
                'password' => 'incorrect-password',
            ])->assertRedirect();
        }

        $this->post(route('login.store'), [
            'email' => 'unknown@example.test',
            'password' => 'incorrect-password',
        ])->assertStatus(429);
    }

    public function test_registration_attempts_are_rate_limited(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('register.store'), [
                'name' => '',
                'email' => 'invalid@example.test',
                'password' => 'short',
                'password_confirmation' => 'different',
            ])->assertRedirect();
        }

        $this->post(route('register.store'), [
            'name' => '',
            'email' => 'invalid@example.test',
            'password' => 'short',
            'password_confirmation' => 'different',
        ])->assertStatus(429);
    }

    public function test_report_generation_is_rate_limited(): void
    {
        $this->actingAs($this->createUser('reports@example.test'));

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->post(route('reports.generate'))->assertRedirect();
        }

        $this->post(route('reports.generate'))->assertStatus(429);
    }

    public function test_report_preview_excludes_another_users_transactions(): void
    {
        $user = $this->createUser('report-owner@example.test');
        $otherUser = $this->createUser('other-owner@example.test');
        $user->transactions()->create([
            'type' => 'income',
            'amount' => 45.00,
            'transaction_date' => '2026-12-01',
        ]);
        $otherUser->transactions()->create([
            'type' => 'income',
            'amount' => 900.00,
            'transaction_date' => '2026-12-01',
        ]);

        $report = app(ReportGenerator::class)->preview($user->id, 12, 2026);

        $this->assertSame(45.0, (float) $report->total_income);
    }

    public function test_web_responses_include_security_headers_and_are_not_cached(): void
    {
        $response = $this->actingAs($this->createUser('headers@example.test'))->get(route('dashboard'));

        $response->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        $cacheControl = $response->headers->get('Cache-Control');
        $this->assertStringContainsString('private', $cacheControl);
        $this->assertStringContainsString('no-store', $cacheControl);
    }

    public function test_user_supplied_category_name_is_html_escaped(): void
    {
        $user = $this->createUser('xss@example.test');
        $name = '<script>alert(1)</script>';
        $user->categories()->create([
            'name' => $name,
            'type' => 'expense',
        ]);

        $this->actingAs($user)
            ->get(route('categories.index'))
            ->assertOk()
            ->assertSee(e($name), false)
            ->assertDontSee($name, false);
    }

    private function createUser(string $email): User
    {
        return User::create([
            'name' => 'Security Test User',
            'email' => $email,
            'password' => 'test-password',
        ]);
    }
}
