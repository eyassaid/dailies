<?php

namespace Tests\Feature\Bill;

use App\Models\Bill;
use App\Models\User;
use App\Services\Bill\BillService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Passport\Passport;
use Tests\TestCase;

class BillControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(BillService::DISK);
        $this->user = User::factory()->create();
    }

    private function billWithImage(?User $owner = null): Bill
    {
        $owner ??= $this->user;
        $path = UploadedFile::fake()->image('bill.jpg')->store("bills/{$owner->id}", BillService::DISK);

        return Bill::factory()->for($owner)->create(['image_path' => $path]);
    }

    public function test_guest_cannot_access_bills(): void
    {
        $this->getJson('/api/bills')->assertUnauthorized();
    }

    public function test_user_can_upload_bill_with_picture(): void
    {
        Passport::actingAs($this->user);

        $response = $this->post('/api/bills', [
            'title' => 'Electricity',
            'amount' => '84.50',
            'paid_on' => '2026-12-01',
            'notes' => 'November usage',
            'image' => UploadedFile::fake()->image('receipt.jpg', 600, 800),
        ], ['Accept' => 'application/json']);

        $response->assertCreated()
            ->assertJsonPath('data.title', 'Electricity')
            ->assertJsonPath('data.amount', '84.50')
            ->assertJsonPath('data.paid_on', '2026-12-01')
            ->assertJsonMissingPath('data.image_path');

        $bill = Bill::findOrFail($response->json('data.id'));
        Storage::disk(BillService::DISK)->assertExists($bill->image_path);
        $this->assertStringStartsWith("bills/{$this->user->id}/", $bill->image_path);
    }

    public function test_upload_records_picture_size_and_index_reports_storage_usage(): void
    {
        Passport::actingAs($this->user);

        $this->post('/api/bills', [
            'title' => 'Electricity',
            'amount' => '84.50',
            'paid_on' => '2026-12-01',
            'image' => UploadedFile::fake()->create('receipt.jpg', 300, 'image/jpeg'), // 300 KB
        ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.image_size', 300 * 1024);

        $this->getJson('/api/bills')
            ->assertOk()
            ->assertJsonPath('summary.storage.used', 300 * 1024)
            ->assertJsonPath('summary.storage.quota', 50 * 1024 * 1024);
    }

    public function test_upload_over_the_storage_quota_is_rejected(): void
    {
        $this->user->update(['storage_quota' => 1024 * 1024]); // 1 MB
        Bill::factory()->for($this->user)->create(['image_size' => 900 * 1024]);
        Passport::actingAs($this->user);

        $this->post('/api/bills', [
            'title' => 'Too big',
            'amount' => '1.00',
            'paid_on' => '2026-12-01',
            'image' => UploadedFile::fake()->create('big.jpg', 200, 'image/jpeg'),
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'storage_quota_exceeded')
            ->assertJsonPath('storage.used', 900 * 1024)
            ->assertJsonPath('storage.quota', 1024 * 1024)
            ->assertJsonValidationErrors(['image']);

        $this->assertDatabaseMissing('bills', ['title' => 'Too big']);
        $this->assertSame([], Storage::disk(BillService::DISK)->allFiles());
    }

    public function test_index_can_sort_by_largest_picture(): void
    {
        Bill::factory()->for($this->user)->create(['title' => 'Small', 'image_size' => 10]);
        Bill::factory()->for($this->user)->create(['title' => 'Large', 'image_size' => 9000]);
        Bill::factory()->for($this->user)->create(['title' => 'Medium', 'image_size' => 500]);
        Passport::actingAs($this->user);

        $this->getJson('/api/bills?sort=largest')
            ->assertOk()
            ->assertJsonPath('data.0.title', 'Large')
            ->assertJsonPath('data.1.title', 'Medium')
            ->assertJsonPath('data.2.title', 'Small');

        $this->getJson('/api/bills?sort=random')->assertUnprocessable()->assertJsonValidationErrors(['sort']);
    }

    public function test_user_waiting_for_approval_cannot_use_bills(): void
    {
        $pending = User::factory()->pending()->create();
        $bill = $this->billWithImage($pending);
        Passport::actingAs($pending);

        $this->getJson('/api/bills')->assertForbidden();
        $this->getJson("/api/bills/{$bill->id}")->assertForbidden();
        $this->getJson("/api/bills/{$bill->id}/image")->assertForbidden();
        $this->putJson("/api/bills/{$bill->id}", ['title' => 'x'])->assertForbidden();
        $this->deleteJson("/api/bills/{$bill->id}")->assertForbidden();
        $this->post('/api/bills', [
            'title' => 'Electricity',
            'amount' => '84.50',
            'paid_on' => '2026-12-01',
            'image' => UploadedFile::fake()->image('receipt.jpg'),
        ], ['Accept' => 'application/json'])->assertForbidden();
    }

    public function test_admin_can_use_bills_without_approval(): void
    {
        Passport::actingAs(User::factory()->admin()->pending()->create());

        $this->getJson('/api/bills')->assertOk();
    }

    public function test_create_bill_validates_input_and_requires_an_image(): void
    {
        Passport::actingAs($this->user);

        $this->post('/api/bills', [
            'amount' => '-5',
            'image' => UploadedFile::fake()->create('virus.pdf', 10, 'application/pdf'),
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'amount', 'paid_on', 'image']);
    }

    public function test_index_lists_own_bills_with_filtered_total(): void
    {
        Bill::factory()->for($this->user)->create(['title' => 'Water', 'amount' => 20.25, 'paid_on' => '2026-12-02']);
        Bill::factory()->for($this->user)->create(['title' => 'Internet', 'amount' => 39.75, 'paid_on' => '2026-12-03']);
        Bill::factory()->for($this->user)->create(['title' => 'Rent', 'amount' => 900, 'paid_on' => '2026-10-01']);
        Bill::factory()->create(['amount' => 1000]);
        Passport::actingAs($this->user);

        $this->getJson('/api/bills')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('summary.total_amount', '960.00');

        $this->getJson('/api/bills?from=2026-12-01&to=2026-12-31')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.title', 'Internet')
            ->assertJsonPath('summary.total_amount', '60.00');

        $this->getJson('/api/bills?search=Wat')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('summary.total_amount', '20.25');
    }

    public function test_user_can_set_an_expiration_date(): void
    {
        $this->travelTo('2026-12-10 08:00:00');
        Passport::actingAs($this->user);

        $response = $this->post('/api/bills', [
            'title' => 'Insurance',
            'amount' => '120.00',
            'paid_on' => '2026-12-01',
            'expires_on' => '2027-01-31',
            'image' => UploadedFile::fake()->image('receipt.jpg'),
        ], ['Accept' => 'application/json']);

        $response->assertCreated()->assertJsonPath('data.expires_on', '2027-01-31');

        $id = $response->json('data.id');
        $this->putJson("/api/bills/{$id}", ['expires_on' => null])
            ->assertOk()
            ->assertJsonPath('data.expires_on', null);
    }

    public function test_expiration_date_must_be_in_the_future(): void
    {
        $this->travelTo('2026-12-10 08:00:00');
        $bill = $this->billWithImage();
        Passport::actingAs($this->user);

        $this->putJson("/api/bills/{$bill->id}", ['expires_on' => '2026-12-10'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['expires_on']);

        $this->putJson("/api/bills/{$bill->id}", ['expires_on' => 'not-a-date'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['expires_on']);
    }

    public function test_index_hides_expired_bills_before_they_are_pruned(): void
    {
        $this->travelTo('2026-12-10 08:00:00');
        Bill::factory()->for($this->user)->create(['title' => 'Old', 'amount' => 50, 'expires_on' => '2026-12-10']);
        Bill::factory()->for($this->user)->create(['title' => 'Current', 'amount' => 30, 'expires_on' => '2026-12-11']);
        Bill::factory()->for($this->user)->create(['title' => 'Forever', 'amount' => 20, 'expires_on' => null]);
        Passport::actingAs($this->user);

        $this->getJson('/api/bills')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonMissing(['title' => 'Old'])
            ->assertJsonPath('summary.total_amount', '50.00');
    }

    public function test_owner_can_fetch_bill_image(): void
    {
        $bill = $this->billWithImage();
        Passport::actingAs($this->user);

        $response = $this->get("/api/bills/{$bill->id}/image");

        $response->assertOk();
        $this->assertSame('image/jpeg', $response->headers->get('Content-Type'));
    }

    public function test_user_cannot_fetch_other_users_bill_image(): void
    {
        $bill = $this->billWithImage(User::factory()->create());
        Passport::actingAs($this->user);

        $this->getJson("/api/bills/{$bill->id}/image")->assertForbidden();
    }

    public function test_missing_image_file_returns_404(): void
    {
        $bill = Bill::factory()->for($this->user)->create(['image_path' => 'bills/gone.jpg']);
        Passport::actingAs($this->user);

        $this->getJson("/api/bills/{$bill->id}/image")->assertNotFound();
    }

    public function test_user_can_update_bill_fields_without_changing_image(): void
    {
        $bill = $this->billWithImage();
        $originalPath = $bill->image_path;
        Passport::actingAs($this->user);

        $this->putJson("/api/bills/{$bill->id}", ['amount' => '10.00'])
            ->assertOk()
            ->assertJsonPath('data.amount', '10.00');

        $this->assertSame($originalPath, $bill->fresh()->image_path);
        Storage::disk(BillService::DISK)->assertExists($originalPath);
    }

    public function test_replacing_image_deletes_old_file(): void
    {
        $bill = $this->billWithImage();
        $oldPath = $bill->image_path;
        Passport::actingAs($this->user);

        // Multipart PUT via method spoofing, as the SPA sends it
        $this->post("/api/bills/{$bill->id}", [
            '_method' => 'PUT',
            'image' => UploadedFile::fake()->image('new.png'),
        ], ['Accept' => 'application/json'])->assertOk();

        $newPath = $bill->fresh()->image_path;
        $this->assertNotSame($oldPath, $newPath);
        Storage::disk(BillService::DISK)->assertMissing($oldPath);
        Storage::disk(BillService::DISK)->assertExists($newPath);
    }

    public function test_user_cannot_update_other_users_bill(): void
    {
        $bill = $this->billWithImage(User::factory()->create());
        Passport::actingAs($this->user);

        $this->putJson("/api/bills/{$bill->id}", ['title' => 'Mine now'])->assertForbidden();
    }

    public function test_deleting_bill_removes_its_image(): void
    {
        $bill = $this->billWithImage();
        Passport::actingAs($this->user);

        $this->deleteJson("/api/bills/{$bill->id}")->assertNoContent();

        $this->assertModelMissing($bill);
        Storage::disk(BillService::DISK)->assertMissing($bill->image_path);
    }

    public function test_user_cannot_delete_other_users_bill(): void
    {
        $bill = $this->billWithImage(User::factory()->create());
        Passport::actingAs($this->user);

        $this->deleteJson("/api/bills/{$bill->id}")->assertForbidden();
        $this->assertModelExists($bill);
    }

    public function test_viewing_missing_bill_returns_404(): void
    {
        Passport::actingAs($this->user);

        $this->getJson('/api/bills/999')->assertNotFound();
    }
}
