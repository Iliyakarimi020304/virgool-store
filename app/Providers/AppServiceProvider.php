<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        Gate::define('manage-store', fn (User $user): bool => $user->is_admin === true);

        view()->composer('components.store-header', function (View $view): void {
            $categories = Category::query()
                ->with('children')
                ->whereNull('parent_id')
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get();

            $view->with([
                'storeCategories' => $categories,
                'storeCategoryGroups' => $this->groupStoreCategories($categories),
            ]);
        });
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }

    /**
     * @param  Collection<int, Category>  $categories
     * @return Collection<string, EloquentCollection<int, Category>>
     */
    private function groupStoreCategories(Collection $categories): Collection
    {
        return $categories->mapWithKeys(fn (Category $category): array => [
            $category->name => $category->children,
        ]);
    }
}
