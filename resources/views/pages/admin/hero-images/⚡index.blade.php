<?php

use App\Models\HeroImage;
use Flux\Flux;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

new #[Layout('layouts.app'), Title('مدیریت اسلیدرherbe')] class extends Component
{
    use WithPagination;
    use WithFileUploads;

    public bool $showForm = false;

    public ?HeroImage $editingHeroImage = null;

    public string $imageUrl = '';

    public string $mobileImageUrl = '';

    public string $altText = '';

    public ?\Livewire\Features\SupportFileUploads\TemporaryUploadedFile $imageUpload = null;

    public ?\Livewire\Features\SupportFileUploads\TemporaryUploadedFile $mobileImageUpload = null;

    /** @var list<array{id: int, url: string, alt_text: string, sort_order: int}> */
    public array $existingHeroImages = [];

    public function mount(): void
    {
        Gate::authorize('manage-store');
    }

    #[Computed]
    public function heroImages(): LengthAwarePaginator
    {
        Gate::authorize('manage-store');

        return HeroImage::query()
            ->orderBy('sort_order')
            ->paginate(12);
    }

    public function startCreating(): void
    {
        Gate::authorize('manage-store');
        $this->resetEditor();
        $this->showForm = true;
    }

    public function edit(int $heroImageId): void
    {
        Gate::authorize('manage-store');

        $heroImage = HeroImage::query()->findOrFail($heroImageId);
        $this->editingHeroImage = $heroImage;
        $this->imageUrl = $heroImage->url;
        $this->mobileImageUrl = $heroImage->mobile_url ?? '';
        $this->altText = $heroImage->alt_text ?? '';
        $this->imageUpload = null;
        $this->mobileImageUpload = null;
        $this->showForm = true;
    }

    public function update(): void
    {
        Gate::authorize('manage-store');

        $this->validate([
            'imageUrl' => ['nullable', 'url', 'max:2048'],
            'mobileImageUrl' => ['nullable', 'url', 'max:2048'],
            'altText' => ['nullable', 'string', 'max:255'],
            'imageUpload' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240', 'dimensions:max_width=4000,max_height=4000'],
            'mobileImageUpload' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240', 'dimensions:max_width=4000,max_height=4000'],
        ], [
            'imageUrl.url' => 'نشانی تصویر باید یک URL معتبر باشد.',
            'mobileImageUrl.url' => 'نشانی تصویر موبایل باید یک URL معتبر باشد.',
            'imageUpload.image' => 'فایل انتخاب‌شده باید تصویر باشد.',
            'imageUpload.mimes' => 'فرمت تصویر باید JPG، PNG یا WebP باشد.',
            'imageUpload.max' => 'حجم تصویر نباید بیشتر از ۱۰ مگابایت باشد.',
            'imageUpload.dimensions' => 'ابعاد تصویر نباید از ۴۰۰۰ در ۴۰۰۰ پیکسل بیشتر باشد.',
            'mobileImageUpload.image' => 'فایل تصویر موبایل باید تصویر باشد.',
            'mobileImageUpload.mimes' => 'فرمت تصویر موبایل باید JPG، PNG یا WebP باشد.',
            'mobileImageUpload.max' => 'حجم تصویر موبایل نباید بیشتر از ۱۰ مگابایت باشد.',
            'mobileImageUpload.dimensions' => 'ابعاد تصویر موبایل نباید از ۴۰۰۰ در ۴۰۰۰ پیکسل بیشتر باشد.',
        ]);

        if ($this->imageUpload === null && blank($this->imageUrl)) {
            $this->addError('imageUrl', 'یک تصویر بارگذاری کن یا نشانی تصویر را وارد کن.');

            return;
        }

        $heroImage = $this->editingHeroImage ?? new HeroImage;
        $previousImagePath = $heroImage->exists ? $this->storedImagePath($heroImage->url) : null;
        $previousMobileImagePath = $heroImage->exists ? $this->storedImagePath($heroImage->mobile_url) : null;
        $uploadedPath = $this->imageUpload?->store('hero-images', 'public');
        $mobileUploadedPath = $this->mobileImageUpload?->store('hero-images', 'public');

        if (($this->imageUpload !== null && $uploadedPath === false) || ($this->mobileImageUpload !== null && $mobileUploadedPath === false)) {
            if (is_string($uploadedPath)) {
                Storage::disk('public')->delete($uploadedPath);
            }

            if (is_string($mobileUploadedPath)) {
                Storage::disk('public')->delete($mobileUploadedPath);
            }

            $this->addError($this->imageUpload !== null && $uploadedPath === false ? 'imageUpload' : 'mobileImageUpload', 'بارگذاری تصویر انجام نشد. دوباره تلاش کن.');

            return;
        }

        $heroImage->url = $uploadedPath === null
            ? $this->imageUrl
            : Storage::disk('public')->url($uploadedPath);
        $heroImage->mobile_url = $mobileUploadedPath === null
            ? (filled($this->mobileImageUrl) ? trim($this->mobileImageUrl) : null)
            : Storage::disk('public')->url($mobileUploadedPath);
        $heroImage->alt_text = filled($this->altText) ? trim($this->altText) : null;

        if (! $heroImage->exists) {
            $heroImage->sort_order = (int) HeroImage::query()->max('sort_order') + 1;
        }

        try {
            $heroImage->save();
        } catch (\Throwable $exception) {
            if (is_string($uploadedPath)) {
                Storage::disk('public')->delete($uploadedPath);
            }

            if (is_string($mobileUploadedPath)) {
                Storage::disk('public')->delete($mobileUploadedPath);
            }

            throw $exception;
        }

        if ($previousImagePath !== null && $previousImagePath !== $this->storedImagePath($heroImage->url)) {
            Storage::disk('public')->delete($previousImagePath);
        }

        if ($previousMobileImagePath !== null && $previousMobileImagePath !== $this->storedImagePath($heroImage->mobile_url)) {
            Storage::disk('public')->delete($previousMobileImagePath);
        }

        $this->showForm = false;
        $this->editingHeroImage = null;
        $this->imageUrl = '';
        $this->mobileImageUrl = '';
        $this->altText = '';
        $this->imageUpload = null;
        $this->mobileImageUpload = null;
        $this->resetValidation();
        $this->resetPage();
        Flux::toast(variant: 'success', text: 'تصویر اسلایدر ذخیره شد.');
    }

    public function cancel(): void
    {
        Gate::authorize('manage-store');
        $this->resetEditor();
        $this->showForm = false;
        $this->editingHeroImage = null;
        $this->imageUrl = '';
        $this->mobileImageUrl = '';
        $this->altText = '';
        $this->imageUpload = null;
        $this->mobileImageUpload = null;
        $this->resetValidation();
    }

    public function destroy(int $heroImageId): void
    {
        Gate::authorize('manage-store');

        $heroImage = HeroImage::query()->findOrFail($heroImageId);
        $imagePath = $this->storedImagePath($heroImage->url);
        $mobileImagePath = $this->storedImagePath($heroImage->mobile_url);
        $heroImage->delete();

        if ($imagePath !== null) {
            Storage::disk('public')->delete($imagePath);
        }

        if ($mobileImagePath !== null) {
            Storage::disk('public')->delete($mobileImagePath);
        }

        $this->resetPage();
        Flux::toast(variant: 'success', text: 'تصویرslider حذف شد.');
    }

    private function resetEditor(): void
    {
        $this->reset([
            'editingHeroImage',
            'imageUrl',
            'mobileImageUrl',
            'altText',
            'imageUpload',
            'mobileImageUpload',
        ]);
    }

    private function storedImagePath(?string $url): ?string
    {
        if ($url === null) {
            return null;
        }

        $heroImageUrlPrefix = Storage::disk('public')->url('hero-images/');

        if (! Str::startsWith($url, $heroImageUrlPrefix)) {
            return null;
        }

        return 'hero-images/'.Str::after($url, $heroImageUrlPrefix);
    }
}; ?>

<section class="w-full space-y-6 p-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <flux:heading size="xl">مدیریت اسلیدر Hero</flux:heading>
            <flux:text class="mt-2">تصاویر مختلفی را برای بخش-slideover اصلی نمایش دهید.</flux:text>
        </div>
        <flux:button variant="primary" wire:click="startCreating">افزودن تصویرslider</flux:button>
    </div>

    @if ($showForm)
    <flux:card class="space-y-4">
        <flux:heading size="lg">{{ $editingHeroImage ? 'ویرایش تصویرSlider' : 'افزودن تصویرSlider جدید' }}</flux:heading>

        @if ($editingHeroImage)
            <p class="text-sm text-zinc-500">تصویر انتخابی: {{ $editingHeroImage->url }}</p>
        @endif

        <form wire:submit="update">
            <flux:field>
                <flux:label>تصویر دسکتاپ (نسبت ۱۶:۹)</flux:label>
                <flux:input wire:model="imageUpload" type="file" accept="image/jpeg,image/png,image/webp" />
                <flux:error name="imageUpload" />
                <flux:description>پیشنهاد: ۱۶۰۰ × ۹۰۰ پیکسل. یا نشانی تصویر دسکتاپ را وارد کن.</flux:description>
                <flux:input wire:model="imageUrl" label="URL تصویر" type="url" />
                <flux:error name="imageUrl" />
            </flux:field>

            <flux:field>
                <flux:label>تصویر موبایل (نسبت ۳:۴)</flux:label>
                <flux:input wire:model="mobileImageUpload" type="file" accept="image/jpeg,image/png,image/webp" />
                <flux:error name="mobileImageUpload" />
                <flux:description>اختیاری. پیشنهاد: ۹۰۰ × ۱۲۰۰ پیکسل. اگر وارد نشود، تصویر دسکتاپ در موبایل نمایش داده می‌شود.</flux:description>
                <flux:input wire:model="mobileImageUrl" label="URL تصویر موبایل" type="url" />
                <flux:error name="mobileImageUrl" />
            </flux:field>

            <flux:field>
                <flux:label>متن جایگزین تصویر</flux:label>
                <flux:input wire:model="altText" type="text" maxlength="255" placeholder="مثلاً: کت مردانه مشکی از مجموعه ویرگول" />
                <flux:description>توصیف کوتاه و دقیق تصویر برای دسترس‌پذیری و موتورهای جست‌وجو.</flux:description>
                <flux:error name="altText" />
            </flux:field>

            @if ($imageUpload)
                <img class="max-h-56 rounded-lg object-contain" src="{{ $imageUpload->temporaryUrl() }}" alt="پیش‌نمایش تصویر دسکتاپ اسلایدر">
            @elseif ($imageUrl !== '')
                <img class="max-h-56 rounded-lg object-contain" src="{{ $imageUrl }}" alt="پیش‌نمایش تصویر دسکتاپ اسلایدر">
            @endif

            @if ($mobileImageUpload)
                <img class="max-h-56 rounded-lg object-contain" src="{{ $mobileImageUpload->temporaryUrl() }}" alt="پیش‌نمایش تصویر موبایل اسلایدر">
            @elseif ($mobileImageUrl !== '')
                <img class="max-h-56 rounded-lg object-contain" src="{{ $mobileImageUrl }}" alt="پیش‌نمایش تصویر موبایل اسلایدر">
            @endif

            <div class="flex flex-wrap gap-3">
                <flux:button type="submit" variant="primary" wire:loading.attr="disabled">ذخیره تغییرات</flux:button>
                <flux:button type="button" variant="ghost" wire:click="cancel">انصراف</flux:button>
            </div>
        </form>
    </flux:card>
    @endif

    <div class="space-y-3">
        @forelse ($this->heroImages as $heroImage)
            <div wire:key="hero-image-{{ $heroImage->id }}" class="flex items-center gap-3 rounded-lg border border-zinc-200 p-3 dark:border-zinc-700">
                <img class="size-20 rounded object-cover" src="{{ $heroImage->url }}" alt="اسلایدhero">
                <div class="flex-1 min-w-0">
                    <flux:heading size="sm">{{ Str::length($heroImage->alt_text ?? '') > 0 ? $heroImage->alt_text : 'اسلاید '.$heroImage->sort_order }}</flux:heading>
                    <flux:text class="text-xs text-zinc-500">{{ $heroImage->sort_order }} جای</flux:text>
                </div>
                <div class="flex gap-2">
                    <flux:button variant="subtle" size="sm" wire:click="edit({{ $heroImage->id }})" title="ویرایش">ویرایش</flux:button>
                    <flux:button variant="danger" size="sm" wire:click="destroy({{ $heroImage->id }})" wire:confirm="این تصویرslider حذف شود؟">حذف</flux:button>
                </div>
            </div>
        @empty
            <flux:card><flux:text>هنوز تصویری برایslider ثبت نشده است.</flux:text></flux:card>
        @endforelse
    </div>

    {{ $this->heroImages->links() }}
</section>
