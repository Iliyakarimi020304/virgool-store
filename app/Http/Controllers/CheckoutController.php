<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        $cart = $this->currentCart($request);

        if ($cart === []) {
            return redirect()->route('cart.index')->withErrors(['cart' => 'سبد خریدت خالی است.']);
        }

        try {
            $checkout = $this->buildCheckout($cart);
        } catch (ValidationException) {
            return redirect()->route('cart.index')->withErrors(['cart' => 'موجودی یا وضعیت یکی از محصولات تغییر کرده است؛ سبد خریدت را بررسی کن.']);
        }

        $request->session()->put('checkout_prices', $checkout['displayedPrices']);
        $request->session()->put('checkout_shipping_toman', $checkout['shippingToman']);
        unset($checkout['displayedPrices']);

        return view('checkout.create', $checkout);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'recipient_name' => ['required', 'string', 'max:255'],
            'recipient_phone' => ['required', 'string', 'max:30'],
            'province' => ['required', 'string', 'max:120'],
            'city' => ['required', 'string', 'max:120'],
            'shipping_address' => ['required', 'string', 'max:1500'],
            'postal_code' => ['nullable', 'string', 'max:20'],
        ], [
            'recipient_name.required' => 'نام گیرنده را وارد کن.',
            'recipient_phone.required' => 'شماره تماس گیرنده را وارد کن.',
            'province.required' => 'استان را وارد کن.',
            'city.required' => 'شهر را وارد کن.',
            'shipping_address.required' => 'نشانی کامل را وارد کن.',
        ]);

        $cart = $this->currentCart($request);
        $displayedPrices = $request->session()->get('checkout_prices', []);
        $displayedShippingToman = $request->session()->get('checkout_shipping_toman');
        $currentShippingToman = (int) config('store.shipping_fee_toman', 250000);

        if ($cart === []) {
            return redirect()->route('cart.index')->withErrors(['cart' => 'سبد خریدت خالی است.']);
        }

        if (! is_array($displayedPrices)) {
            return redirect()->route('checkout.create')->withErrors(['cart' => 'قیمت‌ها را دوباره بررسی کن و سفارش را ثبت کن.']);
        }

        if (! is_numeric($displayedShippingToman) || (int) $displayedShippingToman !== $currentShippingToman) {
            return redirect()->route('checkout.create')->withErrors(['cart' => 'هزینه ارسال تغییر کرده است؛ مبلغ به‌روز را بررسی و دوباره ثبت کن.']);
        }

        $shippingToman = (int) $displayedShippingToman;

        $variantIds = array_keys($cart);
        sort($variantIds);

        $order = DB::transaction(function () use ($cart, $displayedPrices, $shippingToman, $request, $validated, $variantIds): Order {
            $variants = ProductVariant::query()
                ->whereIn('id', $variantIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($variants->count() !== count($cart)) {
                throw ValidationException::withMessages([
                    'cart' => 'یکی از ترکیب‌های سبد خرید دیگر در دسترس نیست.',
                ]);
            }

            $productIds = $variants->pluck('product_id')->unique()->sort()->values();
            $products = Product::query()
                ->whereIn('id', $productIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $lineItems = [];
            $subtotal = 0;

            foreach ($cart as $variantId => $quantity) {
                $variant = $variants->get($variantId);
                $product = $variant === null ? null : $products->get($variant->product_id);

                if ($variant === null || $product === null || ! $product->is_published || $quantity > $variant->availableStock()) {
                    throw ValidationException::withMessages([
                        'cart' => 'موجودی یا وضعیت یکی از محصولات تغییر کرده است؛ سبد خریدت را بررسی کن.',
                    ]);
                }

                $unitPrice = $product->price_toman;

                if (! isset($displayedPrices[$variantId]) || (int) $displayedPrices[$variantId] !== $unitPrice) {
                    throw ValidationException::withMessages([
                        'cart' => 'قیمت یکی از محصولات تغییر کرده است؛ قیمت به‌روز شده را بررسی و دوباره ثبت کن.',
                    ]);
                }

                $lineTotal = $unitPrice * $quantity;
                $subtotal += $lineTotal;
                $lineItems[] = [
                    'variant' => $variant,
                    'product' => $product,
                    'quantity' => $quantity,
                    'unitPrice' => $unitPrice,
                    'lineTotal' => $lineTotal,
                ];
            }

            $order = Order::query()->create([
                'order_number' => (string) Str::uuid(),
                'user_id' => $request->user()?->id,
                'status' => 'pending',
                'payment_status' => 'unpaid',
                'recipient_name' => $validated['recipient_name'],
                'recipient_phone' => $validated['recipient_phone'],
                'province' => $validated['province'],
                'city' => $validated['city'],
                'shipping_address' => $validated['shipping_address'],
                'postal_code' => $validated['postal_code'] ?? null,
                'subtotal_toman' => $subtotal,
                'shipping_toman' => $shippingToman,
                'discount_toman' => 0,
                'total_toman' => $subtotal + $shippingToman,
                'expires_at' => now()->addMinutes(15),
            ]);

            foreach ($lineItems as $lineItem) {
                $lineItem['variant']->increment('reserved_quantity', $lineItem['quantity']);

                $order->items()->create([
                    'product_id' => $lineItem['product']->id,
                    'product_variant_id' => $lineItem['variant']->id,
                    'product_name' => $lineItem['product']->name,
                    'sku' => $lineItem['variant']->sku,
                    'size' => $lineItem['variant']->size,
                    'color_name' => $lineItem['variant']->color_name,
                    'unit_price_toman' => $lineItem['unitPrice'],
                    'quantity' => $lineItem['quantity'],
                    'line_total_toman' => $lineItem['lineTotal'],
                ]);
            }

            return $order;
        });

        $request->session()->forget('cart');
        $request->session()->forget('checkout_prices');
        $request->session()->forget('checkout_shipping_toman');

        return redirect()->route('orders.confirmation', ['orderNumber' => $order->order_number]);
    }

    public function confirmation(string $orderNumber): View
    {
        $order = Order::query()
            ->with('items')
            ->where('order_number', $orderNumber)
            ->firstOrFail();

        return view('checkout.confirmation', ['order' => $order]);
    }

    /**
     * @param  array<int, int>  $cart
     * @return array{items: list<array{variant: ProductVariant, quantity: int, unitPrice: int, lineTotal: int}>, subtotal: int, shippingToman: int, total: int, displayedPrices: array<int, int>}
     */
    private function buildCheckout(array $cart): array
    {
        $variants = ProductVariant::query()
            ->with(['product.images'])
            ->whereIn('id', array_keys($cart))
            ->get()
            ->keyBy('id');

        if ($variants->count() !== count($cart)) {
            throw ValidationException::withMessages(['cart' => 'یکی از ترکیب‌های سبد خرید دیگر در دسترس نیست.']);
        }

        $items = [];
        $displayedPrices = [];
        $subtotal = 0;
        $shippingToman = (int) config('store.shipping_fee_toman', 250000);

        foreach ($cart as $variantId => $quantity) {
            $variant = $variants->get($variantId);

            if ($variant === null || ! $variant->product->is_published || $quantity > $variant->availableStock()) {
                throw ValidationException::withMessages(['cart' => 'موجودی یا وضعیت یکی از محصولات تغییر کرده است؛ سبد خریدت را بررسی کن.']);
            }

            $unitPrice = $variant->product->price_toman;
            $displayedPrices[$variantId] = $unitPrice;
            $lineTotal = $unitPrice * $quantity;
            $subtotal += $lineTotal;
            $items[] = [
                'variant' => $variant,
                'quantity' => $quantity,
                'unitPrice' => $unitPrice,
                'lineTotal' => $lineTotal,
            ];
        }

        return [
            'items' => $items,
            'subtotal' => $subtotal,
            'shippingToman' => $shippingToman,
            'total' => $subtotal + $shippingToman,
            'displayedPrices' => $displayedPrices,
        ];
    }

    /** @return array<int, int> */
    private function currentCart(Request $request): array
    {
        $sessionCart = $request->session()->get('cart', []);

        if (! is_array($sessionCart)) {
            return [];
        }

        $cart = [];

        foreach ($sessionCart as $variantId => $quantity) {
            $variantId = filter_var($variantId, FILTER_VALIDATE_INT);
            $quantity = filter_var($quantity, FILTER_VALIDATE_INT);

            if ($variantId !== false && $variantId > 0 && $quantity !== false && $quantity > 0) {
                $cart[$variantId] = $quantity;
            }
        }

        return $cart;
    }
}
