<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Validate and create a newly registered student.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        $email = Str::lower($input['email'] ?? '');

        Validator::make([
            ...$input,
            'email' => $email,
        ], [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
        ])->validate();

        $user = User::create([
            'name' => $input['name'],
            'email' => $email,
            'password' => $input['password'],
        ]);

        $user->forceFill([
            'role' => UserRole::Mahasiswa,
        ])->save();

        return $user;
    }
}
