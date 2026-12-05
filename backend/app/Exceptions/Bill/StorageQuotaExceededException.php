<?php

namespace App\Exceptions\Bill;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Number;
use RuntimeException;

/**
 * Thrown when saving a bill picture would take the user over their storage quota.
 * Rendered as a 422 on the `image` field, with the current usage so the client can offer a clean-up.
 */
class StorageQuotaExceededException extends RuntimeException
{
    public const CODE = 'storage_quota_exceeded';

    public function __construct(
        public readonly int $used,
        public readonly int $quota,
        public readonly int $required,
    ) {
        parent::__construct(__('Your bill storage is full (:used of :quota used). Delete or download some pictures to free up space.', [
            'used' => Number::fileSize($used, 1),
            'quota' => Number::fileSize($quota, 1),
        ]));
    }

    public function render(): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'code' => self::CODE,
            'errors' => ['image' => [$this->getMessage()]],
            'storage' => ['used' => $this->used, 'quota' => $this->quota, 'required' => $this->required],
        ], Response::HTTP_UNPROCESSABLE_ENTITY);
    }
}
