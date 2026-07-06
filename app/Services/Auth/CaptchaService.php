<?php

namespace App\Services\Auth;

use Illuminate\Http\Request;

class CaptchaService
{
    private string $sessionKey = 'auth_captcha_answer';

    public function generate(Request $request): array
    {
        $left = random_int(2, 9);
        $right = random_int(1, 9);
        $answer = $left + $right;

        $request->session()->put($this->sessionKey, $answer);

        return [
            'question' => "{$left} + {$right} = ?",
            'answer' => $answer,
        ];
    }

    public function verify(Request $request, mixed $answer): bool
    {
        $expected = $request->session()->get($this->sessionKey);

        return $expected !== null && (int) $answer === (int) $expected;
    }

    public function refresh(Request $request): array
    {
        $request->session()->forget($this->sessionKey);

        return $this->generate($request);
    }
}
