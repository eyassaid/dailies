<?php

namespace App\Http\Controllers\Api\Bill;

use App\Http\Controllers\Controller;
use App\Http\Requests\Bill\IndexBillRequest;
use App\Http\Requests\Bill\StoreBillRequest;
use App\Http\Requests\Bill\UpdateBillRequest;
use App\Http\Resources\Bill\BillResource;
use App\Models\Bill;
use App\Services\Bill\BillService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BillController extends Controller
{
    public function __construct(private readonly BillService $bills) {}

    public function index(IndexBillRequest $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Bill::class);

        $filters = $request->validated();

        return BillResource::collection($this->bills->paginate($request->user(), $filters))
            ->additional(['summary' => [
                'total_amount' => $this->bills->totalAmount($request->user(), $filters),
                'storage' => $this->bills->storageUsage($request->user()),
            ]]);
    }

    public function store(StoreBillRequest $request): BillResource
    {
        $this->authorize('create', Bill::class);

        return new BillResource($this->bills->create($request->user(), $request->validated()));
    }

    public function show(Bill $bill): BillResource
    {
        $this->authorize('view', $bill);

        return new BillResource($bill);
    }

    public function update(UpdateBillRequest $request, Bill $bill): BillResource
    {
        $this->authorize('update', $bill);

        return new BillResource($this->bills->update($bill, $request->validated()));
    }

    public function destroy(Bill $bill): Response
    {
        $this->authorize('delete', $bill);

        $this->bills->delete($bill);

        return response()->noContent();
    }

    /**
     * Streams the bill picture from the private disk (owner only).
     */
    public function image(Bill $bill): StreamedResponse
    {
        $this->authorize('view', $bill);

        $disk = Storage::disk(BillService::DISK);
        abort_unless($disk->exists($bill->image_path), Response::HTTP_NOT_FOUND);

        return $disk->response($bill->image_path, headers: ['Cache-Control' => 'private, max-age=86400']);
    }
}
