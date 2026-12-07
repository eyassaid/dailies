<?php

namespace Tests\Feature\Localization;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_validation_messages_default_to_english(): void
    {
        $this->postJson('/api/auth/login', [])
            ->assertUnprocessable()
            ->assertHeader('Content-Language', 'en')
            ->assertJsonPath('errors.email.0', 'The email field is required.');
    }

    public function test_validation_messages_are_arabic_when_requested(): void
    {
        $this->postJson('/api/auth/login', [], ['Accept-Language' => 'ar'])
            ->assertUnprocessable()
            ->assertHeader('Content-Language', 'ar')
            ->assertJsonPath('errors.email.0', 'حقل البريد الإلكتروني مطلوب.')
            ->assertJsonPath('message', 'حقل البريد الإلكتروني مطلوب. (وخطأ آخر)');
    }

    public function test_regional_arabic_and_quality_lists_resolve_to_arabic(): void
    {
        $this->postJson('/api/auth/login', [], ['Accept-Language' => 'ar-SA,ar;q=0.9,en;q=0.8'])
            ->assertHeader('Content-Language', 'ar');
    }

    public function test_unsupported_language_falls_back_to_english(): void
    {
        $this->postJson('/api/auth/login', [], ['Accept-Language' => 'fr-FR'])
            ->assertHeader('Content-Language', 'en')
            ->assertJsonPath('errors.email.0', 'The email field is required.');
    }

    public function test_failed_login_message_is_translated(): void
    {
        User::factory()->create(['email' => 'sara@example.com']);

        $this->postJson('/api/auth/login', ['email' => 'sara@example.com', 'password' => 'wrong-password'], ['Accept-Language' => 'ar'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'بيانات الدخول هذه لا تطابق سجلاتنا.');
    }

    public function test_custom_rule_messages_are_translated(): void
    {
        Passport::actingAs(User::factory()->create());

        $this->postJson('/api/tasks', ['title' => 'Call mom', 'due_date' => '2020-01-01'], ['Accept-Language' => 'ar'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.due_date.0', 'لا يمكن أن يكون موعد المهمة في الماضي.');

        $this->postJson('/api/goals', ['title' => 'Read', 'frequency' => 'daily', 'min_target' => 5, 'max_target' => 2], ['Accept-Language' => 'ar'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.max_target.0', 'يجب ألا يقل الحد الأعلى عن الحد الأدنى.');
    }

    public function test_not_found_responses_do_not_reveal_model_names(): void
    {
        Passport::actingAs(User::factory()->create());

        $this->getJson('/api/diary-entries/999999')
            ->assertNotFound()
            ->assertExactJson(['message' => 'Not found.']);

        $this->getJson('/api/diary-entries/999999', ['Accept-Language' => 'ar'])
            ->assertNotFound()
            ->assertExactJson(['message' => 'غير موجود.']);
    }
}
