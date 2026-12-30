<?php

use App\Models\Order;
use App\Models\ProductVariant;
use Flux\Flux;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.app'), Title('مدیریت سفارش‌ها')] class extends Component
{
    use WithPagination;

    public string $search = '';

    public string $orderStatus = '';

    public string $paymentStatus = '';

    public ?int $selectedOrderId = null;

    public function mount(): void
    {
        Gate::authorize('manage-store');
    }

    #[Computed]
    public function orders(): LengthAwarePaginator
    {
        Gate::authorize('manage-store');

        return Order::query()
            ->with('items')
            ->when(trim($this->search) !== '', function (Builder $query): void {
                $search = '%'.trim($this->search).'%';

                $query->where(function (Builder $query) use ($search): void {
                    $query->where('order_number', 'like', $search)
                        ->orWhere('recipient_name', 'like', $search)
                        ->orWhere('recipient_phone', 'like', $search);
                });
            })
            ->when($this->orderStatus !== '', fn (Builder $query): Builder => $query->where('status', $this->orderStatus))
            ->when($this->paymentStatus !== '', fn (Builder $query): Builder => $query->where('payment_status', $this->paymentStatus))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15);
    }

    #[Computed]
    public function selectedOrder(): ?Order
    {
        Gate::authorize('manage-store');

        return $this->selectedOrderId === null
            ? null
            : Order::query()->with('items')->findOrFail($this->selectedOrderId);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedOrderStatus(): void
    {
        if (! in_array($this->orderStatus, ['', 'pending', 'processing', 'shipped', 'delivered', 'cancelled', 'expired'], true)) {
            $this->orderStatus = '';
        }

        $this->resetPage();
    }

    public function updatedPaymentStatus(): void
    {
        if (! in_array($this->paymentStatus, ['', 'unpaid', 'paid', 'processing', 'failed', 'expired', 'refunded'], true)) {
            $this->paymentStatus = '';
        }

        $this->resetPage();
    }

    public function showOrder(int $orderId): void
    {
        Gate::authorize('manage-store');
        Order::query()->findOrFail($orderId);
        $this->selectedOrderId = $orderId;
    }

    public function closeOrder(): void
    {
        Gate::authorize('manage-store');
        $this->selectedOrderId = null;
    }

    public function cancelOrder(int $orderId): void
    {
        Gate::authorize('manage-store');

        $wasCancelled = DB::transaction(function () use ($orderId): bool {
            $order = Order::query()->lockForUpdate()->findOrFail($orderId);

            if ($order->status !== 'pending' || $order->payment_status !== 'unpaid') {
                return false;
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

            $order->update(['status' => 'cancelled']);

            return true;
        });

        unset($this->orders, $this->selectedOrder);

        if ($wasCancelled) {
            Flux::toast(variant: 'success', text: 'سفارش لغو شد و موجودی رزروشده آزاد شد.');

            return;
        }

        Flux::toast(variant: 'danger', text: 'فقط سفارشِ در انتظار پرداخت و پرداخت‌نشده قابل لغو است.');
    }

    public function orderStatusLabel(string $status): string
    {
        return match ($status) {
            'pending' => 'در انتظار پرداخت',
            'processing' => 'در حال آماده‌سازی',
            'shipped' => 'ارسال‌شده',
            'delivered' => 'تحویل‌شده',
            'cancelled' => 'لغوشده',
            'expired' => 'منقضی‌شده',
            default => $status,
        };
    }

    public function paymentStatusLabel(string $status): string
    {
        return match ($status) {
            'unpaid' => 'پرداخت‌نشده',
            'paid' => 'پرداخت‌شده',
            'processing' => 'در حال بررسی',
            'failed' => 'ناموفق',
            'expired' => 'منقضی‌شده',
            'refunded' => 'بازپرداخت‌شده',
            default => $status,
        };
    }
};
?>

<section class="w-full space-y-6 p-6">
    <div>
        <flux:heading size="xl">مدیریت سفارش‌ها</flux:heading>
        <flux:text class="mt-2">سفارش‌های ثبت‌شده، اطلاعات ارسال و وضعیت رزرو موجودی را بررسی کن.</flux:text>
    </div>

    @if ($this->selectedOrder)
        <flux:card class="space-y-5">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="space-y-1">
                    <flux:heading size="lg">جزئیات سفارش</flux:heading>
                    <flux:text dir="ltr">{{ $this->selectedOrder->order_number }}</flux:text>
                </div>
                <div class="flex flex-wrap gap-2">
                    @if ($this->selectedOrder->status === 'pending' && $this->selectedOrder->payment_status === 'unpaid')
                        <flux:button variant="danger" wire:click="cancelOrder({{ $this->selectedOrder->id }})" wire:confirm="این سفارش لغو و موجودی رزروشده آن آزاد شود؟">لغو سفارش</flux:button>
                    @endif
                    <flux:button variant="ghost" wire:click="closeOrder">بستن جزئیات</flux:button>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <div><flux:text>گیرنده</flux:text><flux:heading size="sm">{{ $this->selectedOrder->recipient_name }}</flux:heading></div>
                <div><flux:text>شماره تماس</flux:text><flux:heading size="sm" dir="ltr">{{ $this->selectedOrder->recipient_phone }}</flux:heading></div>
                <div><flux:text>وضعیت سفارش</flux:text><flux:heading size="sm">{{ $this->orderStatusLabel($this->selectedOrder->status) }}</flux:heading></div>
                <div><flux:text>وضعیت پرداخت</flux:text><flux:heading size="sm">{{ $this->paymentStatusLabel($this->selectedOrder->payment_status) }}</flux:heading></div>
                <div><flux:text>تاریخ ثبت</flux:text><flux:heading size="sm">{{ $this->selectedOrder->created_at->timezone('Asia/Tehran')->format('Y/m/d H:i') }}</flux:heading></div>
                <div><flux:text>مهلت رزرو</flux:text><flux:heading size="sm">{{ $this->selectedOrder->expires_at?->timezone('Asia/Tehran')->format('Y/m/d H:i') ?? '—' }}</flux:heading></div>
            </div>

            <div>
                <flux:text>نشانی ارسال</flux:text>
                <flux:heading size="sm">{{ $this->selectedOrder->province }}، {{ $this->selectedOrder->city }}، {{ $this->selectedOrder->shipping_address }}</flux:heading>
                @if ($this->selectedOrder->postal_code)
                    <flux:text>کد پستی: {{ $this->selectedOrder->postal_code }}</flux:text>
                @endif
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[36rem] text-start text-sm">
                    <thead class="border-b border-zinc-200 text-zinc-500 dark:border-zinc-700">
                        <tr>
                            <th class="p-3">محصول</th>
                            <th class="p-3">سایز و رنگ</th>
                            <th class="p-3">تعداد</th>
                            <th class="p-3">قیمت واحد</th>
                            <th class="p-3">جمع</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($this->selectedOrder->items as $item)
                            <tr wire:key="order-item-{{ $item->id }}" class="border-b border-zinc-100 dark:border-zinc-800">
                                <td class="p-3">{{ $item->product_name }}<div class="text-xs text-zinc-500">{{ $item->sku }}</div></td>
                                <td class="p-3">{{ $item->size }} · {{ $item->color_name }}</td>
                                <td class="p-3">{{ number_format($item->quantity) }}</td>
                                <td class="p-3">{{ number_format($item->unit_price_toman) }} تومان</td>
                                <td class="p-3">{{ number_format($item->line_total_toman) }} تومان</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="flex flex-wrap justify-end gap-x-6 gap-y-2 border-t border-zinc-200 pt-4 dark:border-zinc-700">
                <flux:text>هزینه ارسال: {{ number_format($this->selectedOrder->shipping_toman) }} تومان</flux:text>
                <flux:heading size="sm">مبلغ نهایی: {{ number_format($this->selectedOrder->total_toman) }} تومان</flux:heading>
            </div>
        </flux:card>
    @endif

    <div class="grid gap-4 md:grid-cols-3">
        <flux:input wire:model.live.debounce.300ms="search" label="جست‌وجو" placeholder="شماره سفارش، نام یا تلفن گیرنده" />
        <flux:select wire:model.live="orderStatus" label="وضعیت سفارش">
            <flux:select.option value="">همه وضعیت‌ها</flux:select.option>
            <flux:select.option value="pending">در انتظار پرداخت</flux:select.option>
            <flux:select.option value="processing">در حال آماده‌سازی</flux:select.option>
            <flux:select.option value="shipped">ارسال‌شده</flux:select.option>
            <flux:select.option value="delivered">تحویل‌شده</flux:select.option>
            <flux:select.option value="cancelled">لغوشده</flux:select.option>
            <flux:select.option value="expired">منقضی‌شده</flux:select.option>
        </flux:select>
        <flux:select wire:model.live="paymentStatus" label="وضعیت پرداخت">
            <flux:select.option value="">همه وضعیت‌ها</flux:select.option>
            <flux:select.option value="unpaid">پرداخت‌نشده</flux:select.option>
            <flux:select.option value="paid">پرداخت‌شده</flux:select.option>
            <flux:select.option value="expired">منقضی‌شده</flux:select.option>
            <flux:select.option value="failed">ناموفق</flux:select.option>
        </flux:select>
    </div>

    <div class="space-y-3">
        @forelse ($this->orders as $order)
            <flux:card wire:key="order-{{ $order->id }}" class="space-y-4">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div class="space-y-1">
                        <flux:heading size="sm">{{ $order->recipient_name }} · {{ number_format($order->total_toman) }} تومان</flux:heading>
                        <flux:text dir="ltr">{{ $order->order_number }}</flux:text>
                        <flux:text>{{ $order->created_at->timezone('Asia/Tehran')->format('Y/m/d H:i') }} · {{ $order->items->count() }} ردیف کالا</flux:text>
                    </div>
                    <flux:button variant="subtle" wire:click="showOrder({{ $order->id }})">مشاهده سفارش</flux:button>
                </div>
                <div class="flex flex-wrap gap-x-6 gap-y-2 border-t border-zinc-200 pt-3 dark:border-zinc-700">
                    <flux:text>وضعیت سفارش: {{ $this->orderStatusLabel($order->status) }}</flux:text>
                    <flux:text>پرداخت: {{ $this->paymentStatusLabel($order->payment_status) }}</flux:text>
                    @if ($order->expires_at)
                        <flux:text>مهلت رزرو: {{ $order->expires_at->timezone('Asia/Tehran')->format('Y/m/d H:i') }}</flux:text>
                    @endif
                </div>
            </flux:card>
        @empty
            <flux:card><flux:text>سفارشی با این مشخصات پیدا نشد.</flux:text></flux:card>
        @endforelse
    </div>

    {{ $this->orders->links() }}
</section>
