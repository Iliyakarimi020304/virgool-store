<?php

use App\Models\HeroImage;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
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

    /** @var list<\Livewire\Features\SupportFileUploads\TemporaryUploadedFile> */
    public array $imageUploads = [];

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
        $this->imageUploads = [];
        $this->showForm = true;
    }

    public function edit(HeroImage $heroImage): void
    {
        Gate::authorize('manage-store');

        $this->editingHeroImage = $heroImage;
        $this->imageUrl = $heroImage->url;
        $this->showForm = true;
    }

    public function update(): void
    {
        Gate::authorize('manage-store');

        $this->validate([
            'imageUrl' => ['nullable', 'url', 'max:2048'],
        ]);

        if ($this->editingHeroImage !== null) {
            $this->editingHeroImage->url = $this->imageUrl;
            $this->editingHeroImage->save();
        }

        $this->showForm = false;
        $this->editingHeroImage = null;
        $this->imageUrl = '';
        $this->resetValidation();
        $this->resetPage();
        Flux::toast(variant: 'success', text: 'تصویر slider بروزرسانی شد.');
    }

    public function cancel(): void
    {
        Gate::authorize('manage-store');
        $this->resetEditor();
        $this->showForm = false;
        $this->editingHeroImage = null;
        $this->imageUrl = '';
        $this->resetValidation();
    }

    public function destroy(int $heroImageId): void
    {
        Gate::authorize('manage-store');

        $heroImage = HeroImage::query()->findOrFail($heroImageId);
        $heroImage->delete();

        $this->resetPage();
        Flux::toast(variant: 'success', text: 'تصویرslider حذف شد.');
    }

    private function resetEditor(): void
    {
        $this->reset([
            'editingHeroImage',
            'imageUrl',
        ]);
        $this->imageUploads = [];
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
                <flux:label>نشانی تصویر (URL)</flux:label>
                <flux:input wire:model="imageUrl" label="URL تصویر" type="text" required />
                <flux:error name="imageUrl" />
            </flux:field>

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
                    <flux:heading size="sm">{{ Str::length($heroImage->alt_text ?? '') > 0 ? $heroImage->alt_text : 'اسلاید {{ $heroImage->sort_order }}' }}</flux:heading>
                    <flux:text class="text-xs text-zinc-500">{{ $heroImage->sort_order }} جای</flux:text>
                </div>
                <div class="flex gap-2">
                    <flux:button variant="subtle" size="sm" wire:click="edit($heroImage)" title="ویرایش">ویرایش</flux:button>
                    <flux:button variant="danger" size="sm" wire:click="destroy({$heroImage->id})" wire:confirm="این تصویرslider حذف شود؟">حذف</flux:button>
                </div>
            </div>
        @empty
            <flux:card><flux:text>هنوز تصویری برایslider ثبت نشده است.</flux:text></flux:card>
        @endforelse
    </div>

    {{ $this->heroImages->links() }}
</section>