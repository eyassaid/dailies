<?php

namespace Tests\Feature\Bill;

use App\Models\Bill;
use App\Models\User;
use App\Services\Bill\BillService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PruneExpiredBillsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(BillService::DISK);
        $this->travelTo('2026-12-10 08:00:00');
    }

    private function bill(?string $expiresOn): Bill
    {
        $user = User::factory()->create();
        $path = UploadedFile::fake()->image('bill.jpg')->store("bills/{$user->id}", BillService::DISK);

        return Bill::factory()->for($user)->create(['image_path' => $path, 'expires_on' => $expiresOn]);
    }

    public function test_command_deletes_bills_whose_expiration_date_was_reached_with_their_images(): void
    {
        $past = $this->bill('2026-12-01');
        $today = $this->bill('2026-12-10');
        $future = $this->bill('2026-12-11');
        $never = $this->bill(null);

        $this->artisan('bills:prune-expired')
            ->expectsOutput('Deleted 2 expired bill(s).')
            ->assertSuccessful();

        $this->assertModelMissing($past);
        $this->assertModelMissing($today);
        $this->assertModelExists($future);
        $this->assertModelExists($never);

        Storage::disk(BillService::DISK)->assertMissing([$past->image_path, $today->image_path]);
        Storage::disk(BillService::DISK)->assertExists([$future->image_path, $never->image_path]);
    }

    public function test_command_is_scheduled(): void
    {
        $this->artisan('schedule:list')
            ->expectsOutputToContain('bills:prune-expired')
            ->assertSuccessful();
    }
}
