<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\ProductVariant;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

#[Signature('app:expire-unpaid-orders')]
#[Description('Expire unpaid orders and release their reserved stock.')]
class ExpireUnpaidOrders extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $now = Carbon::now();

        Order::query()
            ->where('status', 'pending')
            ->where('payment_status', 'unpaid')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', $now)
            ->orderBy('id')
            ->chunkById(100, function ($orders): void {
                foreach ($orders as $candidate) {
                    DB::transaction(function () use ($candidate): void {
                        $order = Order::query()->lockForUpdate()->find($candidate->id);

                        if ($order === null || $order->status !== 'pending' || $order->payment_status !== 'unpaid' || $order->expires_at === null || $order->expires_at->isFuture()) {
                            return;
                        }

                        $items = $order->items()->orderBy('product_variant_id')->get();
                        $variantIds = $items->pluck('product_variant_id')->filter()->unique()->sort()->values();
                        $variants = ProductVariant::query()
                            ->whereIn('id', $variantIds)
                            ->orderBy('id')
                            ->lockForUpdate()
                            ->get()
                            ->keyBy('id');

                        foreach ($items as $item) {
                            $variant = $item->product_variant_id === null ? null : $variants->get($item->product_variant_id);

                            if ($variant !== null) {
                                $variant->decrement('reserved_quantity', min($variant->reserved_quantity, $item->quantity));
                            }
                        }

                        $order->update([
                            'status' => 'expired',
                            'payment_status' => 'expired',
                        ]);
                    });
                }
            });

        $this->info('Expired unpaid orders were processed.');

        return self::SUCCESS;
    }
}
