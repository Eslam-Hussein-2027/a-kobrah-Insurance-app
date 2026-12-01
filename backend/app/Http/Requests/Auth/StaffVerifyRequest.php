<?php

namespace App\Http\Requests\Auth;

use App\Http\Requests\ApiRequest;

/** Second step of the dashboard sign-in: the challenge from step one and the texted code. */
class StaffVerifyRequest extends ApiRequest
{
    protected function numericInputs(): array
    {
        return ['code'];
    }

    public function rules(): array
    {
        return [
            'challenge' => ['required', 'string', 'size:64', 'alpha_num'],
            'code' => ['required', 'digits:'.config('insurance.otp.length')],
        ];
    }
}
