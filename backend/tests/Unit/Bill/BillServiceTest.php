<?php

namespace Tests\Unit\Bill;

use App\Exceptions\Bill\StorageQuotaExceededException;
use App\Models\Bill;
use App\Models\User;
use App\Repositories\Contracts\BillRepositoryInterface;
use App\Services\Bill\BillService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\LazyCollection;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class BillServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(BillService::DISK);
    }

    private function user(): User
    {
        $user = new User;
        $user->id = 42;

        return $user;
    }

    public function test_create_stores_image_and_saves_its_path(): void
    {
        $bill = new Bill;
        $repository = Mockery::mock(BillRepositoryInterface::class);
        $repository->shouldReceive('storageUsedBy')->andReturn(0);
        $repository->shouldReceive('create')
            ->once()
            ->withArgs(function (User $user, array $data) {
                return str_starts_with($data['image_path'], 'bills/42/')
                    && Storage::disk(BillService::DISK)->exists($data['image_path'])
                    && $data['image_size'] > 0
                    && ! array_key_exists('image', $data)
                    && $data['title'] === 'Gas';
            })
            ->andReturn($bill);

        $result = (new BillService($repository))->create($this->user(), [
            'title' => 'Gas',
            'image' => UploadedFile::fake()->image('gas.jpg'),
        ]);

        $this->assertSame($bill, $result);
    }

    public function test_create_removes_stored_image_when_saving_fails(): void
    {
        $repository = Mockery::mock(BillRepositoryInterface::class);
        $repository->shouldReceive('storageUsedBy')->andReturn(0);
        $repository->shouldReceive('create')->once()->andThrow(new RuntimeException('db down'));

        try {
            (new BillService($repository))->create($this->user(), [
                'title' => 'Gas',
                'image' => UploadedFile::fake()->image('gas.jpg'),
            ]);
            $this->fail('Expected exception was not thrown.');
        } catch (RuntimeException $e) {
            $this->assertSame('db down', $e->getMessage());
        }

        $this->assertSame([], Storage::disk(BillService::DISK)->allFiles());
    }

    public function test_update_with_new_image_keeps_old_file_if_saving_fails(): void
    {
        Storage::disk(BillService::DISK)->put('bills/42/old.jpg', 'old');
        $bill = new Bill(['image_path' => 'bills/42/old.jpg']);
        $bill->user_id = 42;
        $bill->setRelation('user', $this->user());

        $repository = Mockery::mock(BillRepositoryInterface::class);
        $repository->shouldReceive('storageUsedBy')->andReturn(0);
        $repository->shouldReceive('update')->once()->andThrow(new RuntimeException('db down'));

        try {
            (new BillService($repository))->update($bill, ['image' => UploadedFile::fake()->image('new.jpg')]);
            $this->fail('Expected exception was not thrown.');
        } catch (RuntimeException) {
            // expected
        }

        $this->assertSame(['bills/42/old.jpg'], Storage::disk(BillService::DISK)->allFiles());
    }

    public function test_update_without_image_does_not_touch_storage(): void
    {
        Storage::disk(BillService::DISK)->put('bills/42/old.jpg', 'old');
        $bill = new Bill(['image_path' => 'bills/42/old.jpg']);

        $repository = Mockery::mock(BillRepositoryInterface::class);
        $repository->shouldReceive('update')->once()->with($bill, ['title' => 'Renamed'])->andReturn($bill);

        (new BillService($repository))->update($bill, ['title' => 'Renamed']);

        Storage::disk(BillService::DISK)->assertExists('bills/42/old.jpg');
    }

    public function test_delete_removes_record_then_file(): void
    {
        Storage::disk(BillService::DISK)->put('bills/42/old.jpg', 'old');
        $bill = new Bill(['image_path' => 'bills/42/old.jpg']);

        $repository = Mockery::mock(BillRepositoryInterface::class);
        $repository->shouldReceive('delete')->once()->with($bill);

        (new BillService($repository))->delete($bill);

        Storage::disk(BillService::DISK)->assertMissing('bills/42/old.jpg');
    }

    public function test_prune_expired_deletes_each_expired_bill_and_its_image(): void
    {
        $this->travelTo('2026-12-10 08:00:00');
        Storage::disk(BillService::DISK)->put('bills/42/a.jpg', 'a');
        Storage::disk(BillService::DISK)->put('bills/42/b.jpg', 'b');
        $a = new Bill(['image_path' => 'bills/42/a.jpg']);
        $b = new Bill(['image_path' => 'bills/42/b.jpg']);

        $repository = Mockery::mock(BillRepositoryInterface::class);
        $repository->shouldReceive('expiredOn')
            ->once()
            ->withArgs(fn ($day) => $day->toDateString() === '2026-12-10')
            ->andReturn(LazyCollection::make([$a, $b]));
        $repository->shouldReceive('delete')->once()->with($a);
        $repository->shouldReceive('delete')->once()->with($b);

        $count = (new BillService($repository))->pruneExpired();

        $this->assertSame(2, $count);
        $this->assertSame([], Storage::disk(BillService::DISK)->allFiles());
    }

    public function test_create_refuses_a_picture_that_does_not_fit_in_the_quota(): void
    {
        $user = $this->user();
        $user->storage_quota = 1024 * 1024; // 1 MB

        $repository = Mockery::mock(BillRepositoryInterface::class);
        $repository->shouldReceive('storageUsedBy')->with($user)->andReturn(900 * 1024);
        $repository->shouldNotReceive('create');

        try {
            (new BillService($repository))->create($user, [
                'title' => 'Gas',
                'image' => UploadedFile::fake()->create('gas.jpg', 200, 'image/jpeg'), // 200 KB
            ]);
            $this->fail('Expected exception was not thrown.');
        } catch (StorageQuotaExceededException $e) {
            $this->assertSame(900 * 1024, $e->used);
            $this->assertSame(1024 * 1024, $e->quota);
            $this->assertSame(200 * 1024, $e->required);
        }

        $this->assertSame([], Storage::disk(BillService::DISK)->allFiles(), 'nothing is stored when the quota is exceeded');
    }

    public function test_replacing_a_picture_counts_the_old_one_as_freed(): void
    {
        $user = $this->user();
        $user->storage_quota = 1024 * 1024; // 1 MB
        Storage::disk(BillService::DISK)->put('bills/42/old.jpg', 'old');
        $bill = new Bill(['image_path' => 'bills/42/old.jpg', 'image_size' => 300 * 1024]);
        $bill->user_id = 42;
        $bill->setRelation('user', $user);

        $repository = Mockery::mock(BillRepositoryInterface::class);
        // 900 KB used, of which 300 KB is this bill's picture: a 400 KB replacement still fits
        $repository->shouldReceive('storageUsedBy')->andReturn(900 * 1024);
        $repository->shouldReceive('update')
            ->once()
            ->withArgs(fn (Bill $b, array $data) => $data['image_size'] === 400 * 1024)
            ->andReturn($bill);

        (new BillService($repository))->update($bill, ['image' => UploadedFile::fake()->create('new.jpg', 400, 'image/jpeg')]);

        Storage::disk(BillService::DISK)->assertMissing('bills/42/old.jpg');
    }

    public function test_storage_usage_reports_used_bytes_and_quota(): void
    {
        $user = $this->user();

        $repository = Mockery::mock(BillRepositoryInterface::class);
        $repository->shouldReceive('storageUsedBy')->with($user)->andReturn(1234);

        $this->assertSame(
            ['used' => 1234, 'quota' => User::DEFAULT_STORAGE_QUOTA],
            (new BillService($repository))->storageUsage($user),
        );
    }
}
