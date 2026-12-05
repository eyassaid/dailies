<?php

namespace Tests\Feature\Expense;

use App\Models\Expense;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use Tests\TestCase;

class ExpenseControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
    }

    public function test_guest_cannot_access_expenses(): void
    {
        $this->getJson('/api/expenses?month=2026-12')->assertUnauthorized();
        $this->postJson('/api/expenses', [])->assertUnauthorized();
    }

    public function test_index_lists_one_month_of_own_expenses_with_totals(): void
    {
        Expense::factory()->for($this->user)->create(['title' => 'Lunch', 'amount' => 12.50, 'category' => 'food', 'spent_on' => '2026-12-03']);
        Expense::factory()->for($this->user)->create(['title' => 'Dinner', 'amount' => 30.25, 'category' => 'food', 'spent_on' => '2026-12-20']);
        Expense::factory()->for($this->user)->create(['title' => 'Rent', 'amount' => 900, 'category' => 'housing', 'spent_on' => '2026-12-01']);
        Expense::factory()->for($this->user)->create(['title' => 'Last month', 'amount' => 50, 'spent_on' => '2026-11-30']);
        Expense::factory()->for($this->user)->create(['title' => 'Next month', 'amount' => 50, 'spent_on' => '2027-01-01']);
        Expense::factory()->create(['title' => 'Not mine', 'amount' => 999, 'spent_on' => '2026-12-05']);
        Passport::actingAs($this->user);

        $this->getJson('/api/expenses?month=2026-12')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.title', 'Dinner')
            ->assertJsonPath('data.2.title', 'Rent')
            ->assertJsonPath('data.0.amount', '30.25')
            ->assertJsonPath('data.0.category', 'food')
            ->assertJsonPath('summary.month', '2026-12')
            ->assertJsonPath('summary.total', '942.75')
            ->assertJsonPath('summary.by_category.0', ['category' => 'housing', 'total' => '900.00', 'count' => 1])
            ->assertJsonPath('summary.by_category.1', ['category' => 'food', 'total' => '42.75', 'count' => 2])
            ->assertJsonStructure(['data' => [['id', 'title', 'amount', 'category', 'spent_on', 'notes', 'created_at']]]);
    }

    public function test_empty_month_has_zero_total(): void
    {
        Passport::actingAs($this->user);

        $this->getJson('/api/expenses?month=2026-02')
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('summary.total', '0.00')
            ->assertJsonPath('summary.by_category', []);
    }

    public function test_index_requires_a_valid_month(): void
    {
        Passport::actingAs($this->user);

        $this->getJson('/api/expenses')->assertUnprocessable()->assertJsonValidationErrors(['month']);
        $this->getJson('/api/expenses?month=2026-13')->assertUnprocessable()->assertJsonValidationErrors(['month']);
        $this->getJson('/api/expenses?month=2026-12-01')->assertUnprocessable()->assertJsonValidationErrors(['month']);
    }

    public function test_user_can_add_an_expense(): void
    {
        Passport::actingAs($this->user);

        $this->postJson('/api/expenses', [
            'title' => 'Bus pass',
            'amount' => '45.00',
            'category' => 'transport',
            'spent_on' => '2026-12-04',
            'notes' => 'Monthly',
        ])
            ->assertCreated()
            ->assertJsonPath('data.title', 'Bus pass')
            ->assertJsonPath('data.amount', '45.00')
            ->assertJsonPath('data.category', 'transport')
            ->assertJsonPath('data.spent_on', '2026-12-04');

        $this->assertDatabaseHas('expenses', ['user_id' => $this->user->id, 'title' => 'Bus pass', 'category' => 'transport']);
    }

    public function test_create_expense_validates_input(): void
    {
        Passport::actingAs($this->user);

        $this->postJson('/api/expenses', ['amount' => '0', 'category' => 'yachts', 'spent_on' => 'soon'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'amount', 'category', 'spent_on']);

        $this->postJson('/api/expenses', ['title' => 'x', 'amount' => '1.234', 'category' => 'food', 'spent_on' => '2026-12-01'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['amount']);
    }

    public function test_user_can_update_own_expense(): void
    {
        $expense = Expense::factory()->for($this->user)->create(['category' => 'food']);
        Passport::actingAs($this->user);

        $this->putJson("/api/expenses/{$expense->id}", ['amount' => '19.99', 'category' => 'shopping'])
            ->assertOk()
            ->assertJsonPath('data.amount', '19.99')
            ->assertJsonPath('data.category', 'shopping');
    }

    public function test_user_cannot_update_other_users_expense(): void
    {
        $expense = Expense::factory()->create();
        Passport::actingAs($this->user);

        $this->putJson("/api/expenses/{$expense->id}", ['title' => 'Hijack'])->assertForbidden();
    }

    public function test_user_can_delete_own_expense(): void
    {
        $expense = Expense::factory()->for($this->user)->create();
        Passport::actingAs($this->user);

        $this->deleteJson("/api/expenses/{$expense->id}")->assertNoContent();
        $this->assertModelMissing($expense);
    }

    public function test_user_cannot_delete_other_users_expense(): void
    {
        $expense = Expense::factory()->create();
        Passport::actingAs($this->user);

        $this->deleteJson("/api/expenses/{$expense->id}")->assertForbidden();
        $this->assertModelExists($expense);
    }

    public function test_missing_expense_returns_404(): void
    {
        Passport::actingAs($this->user);

        $this->putJson('/api/expenses/999', ['title' => 'x'])->assertNotFound();
        $this->deleteJson('/api/expenses/999')->assertNotFound();
    }

    public function test_expenses_do_not_need_bill_approval(): void
    {
        Passport::actingAs(User::factory()->pending()->create());

        $this->getJson('/api/expenses?month=2026-12')->assertOk();
    }
}
