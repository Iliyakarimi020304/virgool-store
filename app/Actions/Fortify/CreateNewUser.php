<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        $phone = is_string($input['phone'] ?? null)
            ? User::normalizePhoneNumber($input['phone'])
            : null;
        $input['phone'] = $phone ?? ($input['phone'] ?? '');

        Validator::make($input, [
            'name' => $this->nameRules(),
            'phone' => ['required', 'string', 'regex:/^09[0-9]{9}$/', Rule::unique(User::class, 'phone')],
            'password' => $this->passwordRules(),
        ], [
            'phone.required' => 'شماره موبایل را وارد کن.',
            'phone.regex' => 'شماره موبایل را به شکل ۰۹۱۲۳۴۵۶۷۸۹ وارد کن.',
            'phone.unique' => 'این شماره موبایل قبلاً ثبت شده است.',
        ])->validate();

        return User::create([
            'name' => $input['name'],
            'email' => null,
            'phone' => $phone,
            'password' => $input['password'],
        ]);
    }
}
