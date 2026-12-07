<?php

namespace App\Rules;

use App\Services\EmailWhitelistService;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class AllowedEmailDomain implements ValidationRule
{
    /**
     * Run the validation rule.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!is_string($value) || trim($value) === '') {
            return;
        }

        $service = app(EmailWhitelistService::class);

        if (!$service->isEmailAllowed($value)) {
            $fail($service->getErrorMessage());
        }
    }
}
