<?php

use App\Models\Product;
use App\Models\ProductVariant;
use Flux\Flux;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

new #[Layout('layouts.app'), Title('مدیریت محصولات')] class extends Component
{
    use WithPagination;
    use WithFileUploads;

    public bool $showForm = false;

    public ?int $editingProductId = null;

    public string $name = '';

    public string $slug = '';

    public string $category = 'پیراهن';

    public string $description = '';

    public int $priceToman = 0;

    public string $imageUrl = '';

    /** @var list<\Livewire\Features\SupportFileUploads\TemporaryUploadedFile> */
    public array $imageUploads = [];

    /** @var list<array{id: int, url: string}> */
    public array $existingProductImages = [];

    public bool $isPublished = false;

    /** @var list<array{id: int|null, sku: string, size: string, color_name: string, color_hex: string, stock_quantity: int}> */
    public array $variants = [];

    public function mount(): void
    {
        Gate::authorize('manage-store');
    }

    #[Computed]
    public function products(): LengthAwarePaginator
    {
        return Product::query()
            ->with(['variants', 'images'])
            ->orderByDesc('id')
            ->paginate(12);
    }

    public function startCreating(): void
    {
        Gate::authorize('manage-store');
        $this->resetEditor();
        $this->variants = [$this->newVariant()];
        $this->showForm = true;
    }

    public function editProduct(int $productId): void
    {
        Gate::authorize('manage-store');

        $product = Product::query()->with(['variants', 'images'])->findOrFail($productId);
        $this->editingProductId = $product->id;
        $this->name = $product->name;
        $this->slug = $product->slug;
        $this->category = $product->category;
        $this->description = $product->description;
        $this->priceToman = $product->price_toman;
        $this->imageUrl = $product->image_url ?? '';
        $this->imageUploads = [];
        $this->existingProductImages = $product->images->map(fn ($image): array => [
            'id' => $image->id,
            'url' => $image->url(),
        ])->all();
        $this->isPublished = $product->is_published;
        $this->variants = $product->variants->map(fn (ProductVariant $variant): array => [
            'id' => $variant->id,
            'sku' => $variant->sku,
            'size' => $variant->size,
            'color_name' => $variant->color_name,
            'color_hex' => $variant->color_hex,
            'stock_quantity' => $variant->stock_quantity,
        ])->all();

        if ($this->variants === []) {
            $this->variants = [$this->newVariant()];
        }

        $this->showForm = true;
    }

    public function addVariant(): void
    {
        Gate::authorize('manage-store');
        $this->variants[] = $this->newVariant();
    }

    public function removeVariant(int $index): void
    {
        Gate::authorize('manage-store');

        if (array_key_exists($index, $this->variants)) {
            unset($this->variants[$index]);
            $this->variants = array_values($this->variants);
        }
    }

    public function saveProduct(): void
    {
        Gate::authorize('manage-store');

        $slugRule = Rule::unique('products', 'slug');

        if ($this->editingProductId !== null) {
            $slugRule->ignore($this->editingProductId);
        }

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'alpha_dash', 'max:255', $slugRule],
            'category' => ['required', Rule::in(['رویه', 'بافت', 'پیراهن', 'شلوار'])],
            'description' => ['required', 'string', 'max:5000'],
            'priceToman' => ['required', 'integer', 'min:1'],
            'imageUrl' => ['nullable', 'url', 'max:2048'],
            'imageUploads' => ['nullable', 'array', 'max:20'],
            'imageUploads.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:10240', 'dimensions:max_width=4000,max_height=4000'],
            'isPublished' => ['boolean'],
            'variants' => ['required', 'array', 'min:1'],
            'variants.*.id' => [
                'nullable',
                'integer',
                Rule::exists('product_variants', 'id')->where('product_id', $this->editingProductId),
            ],
            'variants.*.sku' => ['required', 'string', 'max:80', 'distinct'],
            'variants.*.size' => ['required', 'string', 'max:32'],
            'variants.*.color_name' => ['required', 'string', 'max:80'],
            'variants.*.color_hex' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'variants.*.stock_quantity' => ['required', 'integer', 'min:0'],
        ];

        foreach ($this->variants as $index => $variant) {
            $skuRule = Rule::unique('product_variants', 'sku');

            if (isset($variant['id'])) {
                $skuRule->ignore($variant['id']);
            }

            $rules["variants.{$index}.sku"] = [$skuRule];
        }

        $validated = $this->validate($rules, [
            'name.required' => 'نام محصول را وارد کن.',
            'slug.required' => 'شناسه انگلیسی محصول را وارد کن.',
            'slug.unique' => 'این شناسه قبلاً استفاده شده است.',
            'category.required' => 'دسته‌بندی محصول را انتخاب کن.',
            'description.required' => 'توضیحات محصول را وارد کن.',
            'priceToman.required' => 'قیمت را به تومان وارد کن.',
            'imageUploads.max' => 'هر محصول حداکثر می‌تواند ۲۰ تصویر داشته باشد.',
            'imageUploads.*.image' => 'همه فایل‌های انتخاب‌شده باید تصویر باشند.',
            'imageUploads.*.mimes' => 'فرمت تصویر باید JPG، PNG یا WebP باشد.',
            'imageUploads.*.max' => 'حجم یکی از تصاویر انتخاب‌شده بیش از حد مجاز است.',
            'imageUploads.*.dimensions' => 'ابعاد تصویر نباید بیشتر از ۴۰۰۰ در ۴۰۰۰ پیکسل باشد.',
            'variants.min' => 'برای محصول دست‌کم یک ترکیب سایز و رنگ ثبت کن.',
            'variants.*.sku.required' => 'شناسه هر ترکیب محصول الزامی است.',
            'variants.*.size.required' => 'سایز هر ترکیب را وارد کن.',
            'variants.*.color_name.required' => 'نام رنگ هر ترکیب را وارد کن.',
            'variants.*.color_hex.regex' => 'کد رنگ باید به شکل #RRGGBB باشد.',
            'variants.*.stock_quantity.required' => 'موجودی هر ترکیب را وارد کن.',
        ]);

        $existingImageCount = $this->editingProductId === null
            ? 0
            : Product::query()->findOrFail($this->editingProductId)->images()->count();
        $newImageCount = count($validated['imageUploads'] ?? []);

        if ($existingImageCount + $newImageCount > 20) {
            $this->addError('imageUploads', 'هر محصول حداکثر می‌تواند ۲۰ تصویر داشته باشد.');

            return;
        }

        if ($existingImageCount + $newImageCount === 0 && blank($validated['imageUrl'] ?? null)) {
            $this->addError('imageUploads', 'برای محصول دست‌کم یک تصویر بارگذاری کن یا نشانی تصویر را وارد کن.');

            return;
        }

        $combinations = [];

        foreach ($validated['variants'] as $index => $variantData) {
            $combination = Str::lower(trim($variantData['size'])).'|'.Str::lower(trim($variantData['color_name']));

            if (isset($combinations[$combination])) {
                $this->addError("variants.{$index}.color_name", 'این ترکیب سایز و رنگ تکراری است.');

                return;
            }

            $combinations[$combination] = true;
        }

        $uploadedImagePaths = [];

        foreach ($validated['imageUploads'] ?? [] as $imageUpload) {
            $storedPath = $imageUpload->storePublicly('products', 'public');

            if (! is_string($storedPath)) {
                foreach ($uploadedImagePaths as $uploadedImagePath) {
                    Storage::disk('public')->delete($uploadedImagePath);
                }

                throw ValidationException::withMessages([
                    'imageUploads' => 'ذخیره یکی از تصاویر انجام نشد. دوباره تلاش کن.',
                ]);
            }

            $uploadedImagePaths[] = $storedPath;
        }

        try {
            DB::transaction(function () use ($validated, $uploadedImagePaths): void {
                $product = $this->editingProductId === null
                    ? new Product
                    : Product::query()->findOrFail($this->editingProductId);

                $product->fill([
                    'name' => $validated['name'],
                    'slug' => $validated['slug'],
                    'category' => $validated['category'],
                    'description' => $validated['description'],
                    'price_toman' => $validated['priceToman'],
                    'image_url' => $validated['imageUrl'] ?? null,
                    'is_published' => $validated['isPublished'] ?? false,
                ])->save();

                $savedVariantIds = [];

                foreach ($validated['variants'] as $variantData) {
                    $variant = isset($variantData['id'])
                        ? $product->variants()->findOrFail($variantData['id'])
                        : new ProductVariant;

                    $variant->fill([
                        'sku' => $variantData['sku'],
                        'size' => $variantData['size'],
                        'color_name' => $variantData['color_name'],
                        'color_hex' => $variantData['color_hex'],
                        'stock_quantity' => $variantData['stock_quantity'],
                    ]);
                    $product->variants()->save($variant);
                    $savedVariantIds[] = $variant->id;
                }

                $product->variants()->whereNotIn('id', $savedVariantIds)->delete();

                $nextImageOrder = (int) ($product->images()->max('sort_order') ?? -1) + 1;

                foreach ($uploadedImagePaths as $imageIndex => $uploadedImagePath) {
                    $product->images()->create([
                        'path' => $uploadedImagePath,
                        'sort_order' => $nextImageOrder + $imageIndex,
                    ]);
                }
            });
        } catch (\Throwable $exception) {
            foreach ($uploadedImagePaths as $uploadedImagePath) {
                Storage::disk('public')->delete($uploadedImagePath);
            }

            throw $exception;
        }

        unset($this->products);
        $this->resetEditor();
        Flux::toast(variant: 'success', text: 'محصول و موجودی‌ها ذخیره شدند.');
    }

    public function deleteProduct(int $productId): void
    {
        Gate::authorize('manage-store');

        $product = Product::query()->with('images')->findOrFail($productId);
        $imagePaths = $product->images->pluck('path')->all();
        $legacyImagePath = $this->storedProductImagePath($product->image_url);
        $product->delete();

        foreach ($imagePaths as $imagePath) {
            Storage::disk('public')->delete($imagePath);
        }

        if ($legacyImagePath !== null) {
            Storage::disk('public')->delete($legacyImagePath);
        }

        unset($this->products);
        Flux::toast(variant: 'success', text: 'محصول حذف شد.');
    }

    public function cancelEditing(): void
    {
        $this->resetEditor();
    }

    public function removeProductImage(int $imageId): void
    {
        Gate::authorize('manage-store');

        if ($this->editingProductId === null) {
            return;
        }

        $product = Product::query()->findOrFail($this->editingProductId);
        $image = $product->images()->findOrFail($imageId);
        $imagePath = $image->path;
        $image->delete();
        Storage::disk('public')->delete($imagePath);

        $this->existingProductImages = array_values(array_filter(
            $this->existingProductImages,
            fn (array $existingImage): bool => $existingImage['id'] !== $imageId,
        ));
    }

    private function newVariant(): array
    {
        return [
            'id' => null,
            'sku' => Str::upper(Str::random(12)),
            'size' => 'M',
            'color_name' => '',
            'color_hex' => '#000000',
            'stock_quantity' => 0,
        ];
    }

    private function resetEditor(): void
    {
        $this->reset([
            'editingProductId',
            'name',
            'slug',
            'description',
            'priceToman',
            'imageUrl',
            'imageUploads',
            'isPublished',
        ]);
        $this->category = 'پیراهن';
        $this->variants = [];
        $this->existingProductImages = [];
        $this->showForm = false;
        $this->resetValidation();
    }

    private function storedProductImagePath(?string $imageUrl): ?string
    {
        if ($imageUrl === null) {
            return null;
        }

        $imageUrlPath = parse_url($imageUrl, PHP_URL_PATH);
        $productsUrlPath = parse_url(Storage::disk('public')->url('products/'), PHP_URL_PATH);

        if (! is_string($imageUrlPath) || ! is_string($productsUrlPath) || ! Str::startsWith($imageUrlPath, $productsUrlPath)) {
            return null;
        }

        $imageName = Str::after($imageUrlPath, $productsUrlPath);

        return $imageName === '' ? null : 'products/'.$imageName;
    }
}; ?>

<section class="w-full space-y-6 p-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <flux:heading size="xl">مدیریت محصولات</flux:heading>
            <flux:text class="mt-2">محصولات، ترکیب‌های سایز و رنگ، و موجودی هر ترکیب را مدیریت کن.</flux:text>
        </div>
        <flux:button variant="primary" wire:click="startCreating">افزودن محصول</flux:button>
    </div>

    @if ($showForm)
        <flux:card class="space-y-6">
            <flux:heading size="lg">{{ $editingProductId ? 'ویرایش محصول' : 'محصول جدید' }}</flux:heading>
            <form wire:submit="saveProduct" class="space-y-6">
                <div class="grid gap-4 md:grid-cols-2">
                    <flux:input wire:model="name" label="نام محصول" required />
                    <flux:error name="name" />
                    <flux:input wire:model="slug" label="شناسه انگلیسی در نشانی صفحه" required />
                    <flux:error name="slug" />
                    <flux:select wire:model="category" label="دسته‌بندی">
                        <flux:select.option value="رویه">رویه و اورشرت</flux:select.option>
                        <flux:select.option value="بافت">بافت</flux:select.option>
                        <flux:select.option value="پیراهن">پیراهن</flux:select.option>
                        <flux:select.option value="شلوار">شلوار</flux:select.option>
                    </flux:select>
                    <flux:error name="category" />
                    <flux:input wire:model="priceToman" label="قیمت (تومان)" type="number" min="1" required />
                    <flux:error name="priceToman" />
                </div>

                <flux:field>
                    <flux:label>تصاویر محصول</flux:label>
                    @if ($existingProductImages !== [])
                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                            @foreach ($existingProductImages as $image)
                                <div wire:key="product-image-{{ $image['id'] }}" class="space-y-2">
                                    <img class="h-32 w-full rounded-lg object-cover" src="{{ $image['url'] }}" alt="تصویر محصول">
                                    <flux:button type="button" size="sm" variant="danger" wire:click="removeProductImage({{ $image['id'] }})" wire:confirm="این تصویر از محصول حذف شود؟">حذف تصویر</flux:button>
                                </div>
                            @endforeach
                        </div>
                    @elseif ($imageUrl !== '')
                        <img class="h-48 w-full rounded-lg object-cover" src="{{ $imageUrl }}" alt="تصویر فعلی محصول">
                    @endif
                    @if ($imageUploads !== [])
                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                            @foreach ($imageUploads as $index => $imageUpload)
                                @if ($imageUpload->isPreviewable())
                                    <div wire:key="pending-image-{{ $index }}" class="space-y-2">
                                        <img class="h-32 w-full rounded-lg object-cover" src="{{ $imageUpload->temporaryUrl() }}" alt="پیش‌نمایش تصویر جدید">
                                        <flux:error name="imageUploads.{{ $index }}" />
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    @endif
                    <input class="block w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-700 file:me-3 file:rounded-md file:border-0 file:bg-zinc-100 file:px-3 file:py-2 file:text-sm file:font-medium dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200 dark:file:bg-zinc-800" type="file" wire:model="imageUploads" accept="image/jpeg,image/png,image/webp" multiple>
                    <flux:text>هر محصول حداکثر ۲۰ تصویر دارد؛ فرمت مجاز JPG، PNG یا WebP است.</flux:text>
                    <flux:error name="imageUploads" />
                    <flux:input wire:model="imageUrl" label="نشانی اینترنتی تصویر (اختیاری)" type="url" />
                    <flux:error name="imageUrl" />
                    <flux:text wire:loading wire:target="imageUploads">در حال بارگذاری تصاویر…</flux:text>
                </flux:field>

                <flux:textarea wire:model="description" label="توضیحات" rows="3" required />
                <flux:error name="description" />
                <flux:checkbox wire:model="isPublished" label="انتشار در فروشگاه" />

                <div class="space-y-4">
                    <div class="flex items-center justify-between gap-4">
                        <flux:heading size="md">سایز، رنگ و موجودی</flux:heading>
                        <flux:button type="button" variant="subtle" wire:click="addVariant">افزودن ترکیب</flux:button>
                    </div>

                    @foreach ($variants as $index => $variant)
                        <flux:card wire:key="variant-{{ $variant['sku'] }}" class="space-y-4">
                            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-5">
                                <flux:input wire:model="variants.{{ $index }}.sku" label="شناسه ترکیب" readonly />
                                <flux:input wire:model="variants.{{ $index }}.size" label="سایز" required />
                                <flux:input wire:model="variants.{{ $index }}.color_name" label="نام رنگ" required />
                                <flux:input wire:model="variants.{{ $index }}.color_hex" label="کد رنگ (#RRGGBB)" required />
                                <flux:input wire:model="variants.{{ $index }}.stock_quantity" label="موجودی" type="number" min="0" required />
                            </div>
                            <flux:error name="variants.{{ $index }}.sku" />
                            <flux:error name="variants.{{ $index }}.size" />
                            <flux:error name="variants.{{ $index }}.color_name" />
                            <flux:error name="variants.{{ $index }}.color_hex" />
                            <flux:error name="variants.{{ $index }}.stock_quantity" />
                            <flux:button type="button" variant="danger" wire:click="removeVariant({{ $index }})">حذف این ترکیب</flux:button>
                        </flux:card>
                    @endforeach
                </div>

                <div class="flex flex-wrap gap-3">
                    <flux:button type="submit" variant="primary" wire:loading.attr="disabled">ذخیره محصول</flux:button>
                    <flux:button type="button" variant="ghost" wire:click="cancelEditing">انصراف</flux:button>
                </div>
            </form>
        </flux:card>
    @endif

    <div class="grid gap-4">
        @forelse ($this->products as $product)
            <flux:card wire:key="product-{{ $product->id }}" class="flex flex-wrap items-center justify-between gap-4">
                <div class="flex min-w-0 items-center gap-4">
                    @if ($product->images->isNotEmpty() || $product->image_url)
                        <img class="size-16 rounded object-cover" src="{{ $product->images->first()?->url() ?? $product->image_url }}" alt="">
                    @endif
                    <div class="min-w-0">
                        <flux:heading size="sm">{{ $product->name }}</flux:heading>
                        <flux:text>{{ $product->category }} · {{ number_format($product->price_toman) }} تومان</flux:text>
                        <flux:text>موجودی کل: {{ number_format($product->variants->sum('stock_quantity')) }} · {{ $product->is_published ? 'منتشرشده' : 'پیش‌نویس' }}</flux:text>
                    </div>
                </div>
                <div class="flex gap-2">
                    <flux:button variant="subtle" wire:click="editProduct({{ $product->id }})">ویرایش</flux:button>
                    <flux:button variant="danger" wire:click="deleteProduct({{ $product->id }})" wire:confirm="این محصول و تمام ترکیب‌هایش حذف می‌شوند. ادامه می‌دهی؟">حذف</flux:button>
                </div>
            </flux:card>
        @empty
            <flux:card><flux:text>هنوز محصولی ثبت نشده است.</flux:text></flux:card>
        @endforelse
    </div>

    {{ $this->products->links() }}
</section>
