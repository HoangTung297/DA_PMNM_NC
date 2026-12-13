<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\ProductSizeMapping;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderWorkflow
{
    public function transition(
        Order $order,
        string $newStatus,
        ?Account $actor,
        string $note,
        bool $customerInitiated = false,
    ): Order {
        return DB::transaction(function () use ($order, $newStatus, $actor, $note, $customerInitiated): Order {
            $lockedOrder = Order::query()
                ->whereKey($order->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedOrder->status === $newStatus) {
                return $lockedOrder;
            }

            if ($customerInitiated && $lockedOrder->status !== 'Pending') {
                throw ValidationException::withMessages([
                    'status' => 'Chỉ có thể hủy đơn hàng khi đơn còn chờ xác nhận.',
                ]);
            }

            if (! in_array($newStatus, Order::TRANSITIONS[$lockedOrder->status] ?? [], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Không thể chuyển đơn hàng từ trạng thái hiện tại sang trạng thái đã chọn.',
                ]);
            }

            if ($newStatus === 'Cancelled') {
                $this->restoreStock($lockedOrder);
            }

            $lockedOrder->update(['status' => $newStatus]);
            OrderStatusHistory::create([
                'order_id' => $lockedOrder->order_id,
                'status' => $newStatus,
                'note' => $note,
                'changed_by' => $actor?->account_id,
            ]);

            return $lockedOrder;
        });
    }

    private function restoreStock(Order $order): void
    {
        foreach ($order->details()->get() as $detail) {
            ProductSizeMapping::query()->firstOrCreate(
                [
                    'product_id' => $detail->product_id,
                    'size_id' => $detail->size_id,
                ],
                [
                    'stock_quantity' => 0,
                    'is_active' => false,
                ],
            );
            ProductSizeMapping::query()
                ->where('product_id', $detail->product_id)
                ->where('size_id', $detail->size_id)
                ->increment('stock_quantity', $detail->quantity, [
                    'is_active' => true,
                    'updated_at' => now(),
                ]);
        }
    }
}
