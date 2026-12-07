<?php

namespace App\Services\Bill;

use App\Exceptions\Bill\StorageQuotaExceededException;
use App\Models\Bill;
use App\Models\User;
use App\Repositories\Contracts\BillRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Throwable;

class BillService
{
    /** Private disk (storage/app/private): images are only served through the authorized endpoint. */
    public const DISK = 'local';

    public function __construct(private readonly BillRepositoryInterface $repository) {}

    public function paginate(User $user, array $filters): LengthAwarePaginator
    {
        $perPage = (int) Arr::pull($filters, 'per_page', 12);

        return $this->repository->paginateForUser($user, $filters, $perPage);
    }

    public function totalAmount(User $user, array $filters): string
    {
        return $this->repository->totalAmountForUser($user, Arr::except($filters, ['per_page', 'page']));
    }

    /**
     * @return array{used: int, quota: int}
     */
    public function storageUsage(User $user): array
    {
        return ['used' => $this->repository->storageUsedBy($user), 'quota' => $user->storage_quota];
    }

    /**
     * @throws StorageQuotaExceededException when the picture doesn't fit in the user's quota
     */
    public function create(User $user, array $data): Bill
    {
        $image = Arr::pull($data, 'image');
        $size = (int) $image->getSize();
        $this->ensureFits($user, $size);

        $path = $this->storeImage($user->id, $image);

        try {
            return $this->repository->create($user, [...$data, 'image_path' => $path, 'image_size' => $size]);
        } catch (Throwable $e) {
            Storage::disk(self::DISK)->delete($path);
            throw $e;
        }
    }

    /**
     * @throws StorageQuotaExceededException when the new picture doesn't fit (the old one's space counts as freed)
     */
    public function update(Bill $bill, array $data): Bill
    {
        $image = Arr::pull($data, 'image');

        if (! $image instanceof UploadedFile) {
            return $this->repository->update($bill, $data);
        }

        $size = (int) $image->getSize();
        $this->ensureFits($bill->user, $size, freed: (int) $bill->image_size);

        $oldPath = $bill->image_path;
        $newPath = $this->storeImage($bill->user_id, $image);

        try {
            $bill = $this->repository->update($bill, [...$data, 'image_path' => $newPath, 'image_size' => $size]);
        } catch (Throwable $e) {
            Storage::disk(self::DISK)->delete($newPath);
            throw $e;
        }

        Storage::disk(self::DISK)->delete($oldPath);

        return $bill;
    }

    public function delete(Bill $bill): void
    {
        $path = $bill->image_path;

        $this->repository->delete($bill);

        Storage::disk(self::DISK)->delete($path);
    }

    /**
     * Deletes every bill whose expiration date has been reached, along with its picture.
     *
     * @return int number of bills deleted
     */
    public function pruneExpired(): int
    {
        $count = 0;

        foreach ($this->repository->expiredOn(today()) as $bill) {
            $this->delete($bill);
            $count++;
        }

        return $count;
    }

    private function ensureFits(User $user, int $incoming, int $freed = 0): void
    {
        $used = $this->repository->storageUsedBy($user);

        if ($used - $freed + $incoming > $user->storage_quota) {
            throw new StorageQuotaExceededException($used, $user->storage_quota, $incoming);
        }
    }

    private function storeImage(int $userId, UploadedFile $image): string
    {
        return $image->store("bills/{$userId}", self::DISK);
    }
}
