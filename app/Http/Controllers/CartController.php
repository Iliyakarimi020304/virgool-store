<?php

namespace App\Http\Controllers;

use App\Models\ProductVariant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function index(Request $request): View
    {
        $cart = $request->session()->get('cart', []);
        $cart = is_array($cart) ? $cart : [];

        $variants = ProductVariant::query()
            ->with(['product.images'])
            ->whereIn('id', array_map('intval', array_keys($cart)))
            ->get()
            ->keyBy('id');

        $items = [];
        $normalizedCart = [];
        $subtotal = 0;

        foreach ($cart as $variantId => $quantity) {
            $variantId = filter_var($variantId, FILTER_VALIDATE_INT);
            $quantity = filter_var($quantity, FILTER_VALIDATE_INT);

            if ($variantId === false || $variantId < 1 || $quantity === false || $quantity < 1) {
                continue;
            }

            $variant = $variants->get($variantId);

            if ($variant === null) {
                continue;
            }

            $normalizedCart[$variantId] = $quantity;
            $availableStock = $variant->availableStock();
            $isPurchasable = $variant->product->is_published && $availableStock >= $quantity;
            $lineTotal = $isPurchasable ? $variant->product->price_toman * $quantity : null;

            if ($lineTotal !== null) {
                $subtotal += $lineTotal;
            }

            $items[] = [
                'variant' => $variant,
                'quantity' => $quantity,
                'isPurchasable' => $isPurchasable,
                'lineTotal' => $lineTotal,
            ];
        }

        if ($cart !== $normalizedCart) {
            $request->session()->forget('checkout_prices');
            $request->session()->forget('checkout_shipping_toman');
        }

        $request->session()->put('cart', $normalizedCart);
        $canCheckout = $items !== [] && collect($items)->every(fn (array $item): bool => $item['isPurchasable']);

        return view('cart.index', [
            'items' => $items,
            'subtotal' => $subtotal,
            'canCheckout' => $canCheckout,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'quantity' => ['required', 'integer', 'min:1'],
        ], [
            'variant_id.required' => 'لطفاً رنگ و سایز محصول را انتخاب کن.',
            'variant_id.exists' => 'این ترکیب محصول دیگر در دسترس نیست.',
            'quantity.required' => 'تعداد محصول را وارد کن.',
            'quantity.integer' => 'تعداد باید عدد صحیح باشد.',
            'quantity.min' => 'تعداد باید دست‌کم یک عدد باشد.',
        ]);

        $variant = ProductVariant::query()
            ->with('product')
            ->whereKey($validated['variant_id'])
            ->firstOrFail();

        if (! $variant->product->is_published || $variant->availableStock() < 1) {
            return back()->withErrors(['cart' => 'این ترکیب در حال حاضر قابل خرید نیست.']);
        }

        $cart = $request->session()->get('cart', []);
        $cart = is_array($cart) ? $cart : [];
        $newQuantity = (int) ($cart[$variant->id] ?? 0) + $validated['quantity'];

        if ($newQuantity > $variant->availableStock()) {
            return back()->withErrors(['cart' => 'تعداد درخواستی از موجودی فعلی بیشتر است.']);
        }

        $cart[$variant->id] = $newQuantity;
        $request->session()->put('cart', $cart);
        $request->session()->forget('checkout_prices');
        $request->session()->forget('checkout_shipping_toman');

        return back()->with('cart_status', 'محصول به سبد خرید اضافه شد.');
    }

    public function update(Request $request, int $variantId): RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1'],
        ], [
            'quantity.required' => 'تعداد محصول را وارد کن.',
            'quantity.integer' => 'تعداد باید عدد صحیح باشد.',
            'quantity.min' => 'تعداد باید دست‌کم یک عدد باشد.',
        ]);

        $cart = $request->session()->get('cart', []);
        $cart = is_array($cart) ? $cart : [];

        if (! array_key_exists($variantId, $cart)) {
            return redirect()->route('cart.index')->withErrors(['cart' => 'این محصول در سبد خریدت نیست.']);
        }

        $variant = ProductVariant::query()->with('product')->find($variantId);

        if ($variant === null || ! $variant->product->is_published || $validated['quantity'] > $variant->availableStock()) {
            return redirect()->route('cart.index')->withErrors(['cart' => 'تعداد درخواستی از موجودی فعلی بیشتر است یا محصول دیگر قابل خرید نیست.']);
        }

        $cart[$variantId] = (int) $validated['quantity'];
        $request->session()->put('cart', $cart);
        $request->session()->forget('checkout_prices');
        $request->session()->forget('checkout_shipping_toman');

        return redirect()->route('cart.index')->with('cart_status', 'تعداد محصول به‌روزرسانی شد.');
    }

    public function destroy(Request $request, int $variantId): RedirectResponse
    {
        $cart = $request->session()->get('cart', []);
        $cart = is_array($cart) ? $cart : [];
        unset($cart[$variantId]);
        $request->session()->put('cart', $cart);
        $request->session()->forget('checkout_prices');
        $request->session()->forget('checkout_shipping_toman');

        return redirect()->route('cart.index')->with('cart_status', 'محصول از سبد خرید حذف شد.');
    }
}
