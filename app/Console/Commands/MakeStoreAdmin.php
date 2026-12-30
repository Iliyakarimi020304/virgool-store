<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

#[Signature('store:make-admin {identifier?} {--phone=} {--email=}')]
#[Description('Create a store administrator or grant store access to an existing user.')]
class MakeStoreAdmin extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $identity = $this->resolveIdentity();

        if ($identity === null) {
            return self::FAILURE;
        }

        $user = $identity['phone'] !== null
            ? User::query()->where('phone', $identity['phone'])->first()
            : User::query()->where('email', $identity['email'])->first();

        if ($user === null) {
            $user = $this->createAdmin($identity);

            if ($user === null) {
                return self::FAILURE;
            }

            $this->info('Store administrator account created.');

            return self::SUCCESS;
        }

        if ($user->is_admin) {
            $this->info('This account already has store administration access.');

            return self::SUCCESS;
        }

        $user->forceFill(['is_admin' => true])->save();

        $this->info('Store administration access granted to the existing account.');

        return self::SUCCESS;
    }

    /**
     * Resolve one administrator identity from the positional argument or options.
     *
     * @return array{phone: string|null, email: string|null}|null
     */
    private function resolveIdentity(): ?array
    {
        $phoneOption = $this->option('phone');
        $emailOption = $this->option('email');
        $identifier = $this->argument('identifier');
        $provided = collect([
            'phone' => is_string($phoneOption) && trim($phoneOption) !== '',
            'email' => is_string($emailOption) && trim($emailOption) !== '',
            'identifier' => is_string($identifier) && trim($identifier) !== '',
        ])->filter()->keys();

        if ($provided->count() !== 1) {
            $this->error('Provide exactly one identity with --phone, --email, or the positional identifier.');

            return null;
        }

        if ($provided->first() === 'phone') {
            $phone = User::normalizePhoneNumber((string) $phoneOption);

            if ($phone === null) {
                $this->error('Enter a valid Iranian mobile number.');

                return null;
            }

            return ['phone' => $phone, 'email' => null];
        }

        if ($provided->first() === 'email') {
            $email = Str::lower(trim((string) $emailOption));

            if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                $this->error('Enter a valid email address.');

                return null;
            }

            return ['phone' => null, 'email' => $email];
        }

        $identifier = trim((string) $identifier);
        $phone = User::normalizePhoneNumber($identifier);

        if ($phone !== null) {
            return ['phone' => $phone, 'email' => null];
        }

        $email = Str::lower($identifier);

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->error('Enter a valid Iranian mobile number or email address.');

            return null;
        }

        return ['phone' => null, 'email' => $email];
    }

    /**
     * Create an administrator account using a password entered without echoing it to the terminal.
     *
     * @param  array{phone: string|null, email: string|null}  $identity
     */
    private function createAdmin(array $identity): ?User
    {
        $name = $this->ask('Administrator name');
        $password = $this->secret('Administrator password');
        $passwordConfirmation = $this->secret('Confirm administrator password');

        if (! is_string($name) || trim($name) === '' || ! is_string($password) || $password === '') {
            $this->error('A name and password are required.');

            return null;
        }

        if (! is_string($passwordConfirmation) || ! hash_equals($password, $passwordConfirmation)) {
            $this->error('The password confirmation does not match.');

            return null;
        }

        $validator = Validator::make([
            'name' => trim($name),
            'password' => $password,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', Password::default()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return null;
        }

        $user = new User([
            'name' => trim($name),
            'email' => $identity['email'],
            'phone' => $identity['phone'],
            'password' => $password,
        ]);
        $user->forceFill(['is_admin' => true])->save();

        return $user;
    }
}
