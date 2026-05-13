<?php

namespace App\Actions\Fortify;

use App\Models\User;
use App\Http\Requests\RegisterRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    /**
     * ユーザー登録処理
     */
    public function create(array $input): User
    {
        $registerRequest = new RegisterRequest();

        // FormRequest利用してバリデーション
        Validator::make(
            $input,
            $registerRequest->rules(),
            $registerRequest->messages())
        ->validate();

        return User::create([
            'name'     => $input['name'],
            'email'    => $input['email'],
            'password' => Hash::make($input['password']),
        ]);
    }
}
