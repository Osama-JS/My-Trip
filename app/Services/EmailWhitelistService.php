<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\User;

class EmailWhitelistService
{
    private const DOMAIN_REGEX = '/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,}$/i';

    public function isEnabled(): bool
    {
        return Setting::get('email_whitelist_enabled', '0') === '1';
    }

    public function isLoginEnforced(): bool
    {
        return $this->isEnabled() && Setting::get('email_whitelist_enforce_on_login', '0') === '1';
    }

    /**
     * Get the normalized, deduplicated list of allowed email domains.
     *
     * @return list<string>
     */
    public function getAllowedDomains(): array
    {
        $raw = Setting::get('email_whitelist_domains', '');

        if (empty($raw)) {
            return [];
        }

        $items = $this->splitRawDomains($raw);
        $domains = [];

        foreach ($items as $item) {
            $normalized = $this->normalizeDomain($item);
            if ($normalized !== '') {
                $domains[] = $normalized;
            }
        }

        return array_values(array_unique($domains));
    }

    /**
     * Parse and validate raw admin input into normalized valid domains and invalid entries.
     *
     * @param string|array<int, mixed>|null $raw
     * @return array{domains: list<string>, invalid: list<string>}
     */
    public function parseAndValidateDomains(string|array|null $raw): array
    {
        if ($raw === null || $raw === '' || $raw === []) {
            return ['domains' => [], 'invalid' => []];
        }

        $items = $this->splitRawDomains($raw);
        $valid = [];
        $invalid = [];

        foreach ($items as $item) {
            $normalized = $this->normalizeDomain($item);
            if ($normalized === '') {
                continue;
            }

            if (preg_match(self::DOMAIN_REGEX, $normalized)) {
                $valid[] = $normalized;
            } else {
                $invalid[] = $item;
            }
        }

        return [
            'domains' => array_values(array_unique($valid)),
            'invalid' => array_values(array_unique($invalid)),
        ];
    }

    public function extractDomain(string $email): ?string
    {
        $email = strtolower(trim($email));
        $atPos = strrpos($email, '@');

        if ($atPos === false) {
            return null;
        }

        $domain = substr($email, $atPos + 1);

        return $domain !== '' ? $domain : null;
    }

    public function isEmailAllowed(string $email): bool
    {
        if (!$this->isEnabled()) {
            return true;
        }

        $allowed = $this->getAllowedDomains();
        if (empty($allowed)) {
            return true;
        }

        $domain = $this->extractDomain($email);
        if ($domain === null) {
            return false;
        }

        return in_array($domain, $allowed, true);
    }

    public function isUserAllowedToLogin(User $user): bool
    {
        if (!$this->isLoginEnforced()) {
            return true;
        }

        // Always exempt admins and agents so platform access is never locked out.
        if ($user->isAdmin() || $user->isAgent()) {
            return true;
        }

        return $this->isEmailAllowed((string) $user->email);
    }

    public function getFormattedAllowedDomains(): string
    {
        $domains = $this->getAllowedDomains();
        if (empty($domains)) {
            return '';
        }

        return '@' . implode(', @', $domains);
    }

    public function getErrorMessage(): string
    {
        return __('Email domain is not allowed. Allowed domains: :domains', [
            'domains' => $this->getFormattedAllowedDomains(),
        ]);
    }

    private function normalizeDomain(string $domain): string
    {
        return ltrim(strtolower(trim($domain)), '@');
    }

    /**
     * @param string|array<int, mixed> $raw
     * @return list<string>
     */
    private function splitRawDomains(string|array $raw): array
    {
        if (is_array($raw)) {
            return array_values(array_map('strval', $raw));
        }

        $trimmed = trim($raw);
        if ($trimmed === '') {
            return [];
        }

        if (str_starts_with($trimmed, '[')) {
            $decoded = json_decode($trimmed, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return array_values(array_map('strval', $decoded));
            }
        }

        $parts = preg_split('/[\s,;]+/', $trimmed, -1, PREG_SPLIT_NO_EMPTY);

        return $parts ?: [];
    }
}
