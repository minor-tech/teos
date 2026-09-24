<?php

// app/Http/Requests/Auth/ChangePasswordRequest.php

namespace App\Http\Requests\Auth;

use App\Models\User;
use App\Rules\NotPhoneNumber;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class ChangePasswordRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var User $user */
        $user = $this->user();

        return [
            'current_password' => ['required', 'string', 'current_password'],
            'password' => [
                'required',
                'string',
                'confirmed',
                Password::defaults(),
                new NotPhoneNumber($user->phone),
                function (string $attribute, mixed $value, Closure $fail) use ($user): void {
                    if (is_string($value) && Hash::check($value, $user->password)) {
                        $fail(__('validation.not_current_password'));
                    }
                },
            ],
        ];
    }
}
