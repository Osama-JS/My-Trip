<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class TranslationController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:content.translate|trips.create|trips.edit|pages.create|pages.edit'),
        ];
    }

    /**
     * Translate text to target language with caching and automatic fallback providers.
     */
    public function translate(Request $request)
    {
        $validated = $request->validate([
            'text'   => 'nullable|string|max:5000',
            'target' => 'nullable|string|in:ar,en',
        ]);

        $text = trim((string) ($validated['text'] ?? ''));
        $target = strtolower((string) ($validated['target'] ?? 'en'));

        if ($text === '') {
            return response()->json([
                'success'    => true,
                'translated' => '',
            ]);
        }

        $source = preg_match('/\p{Arabic}/u', $text) ? 'ar' : 'en';
        if ($source === $target) {
            return response()->json([
                'success'    => true,
                'translated' => $text,
            ]);
        }

        $cacheKey = 'admin_translate:' . md5($source . ':' . $target . ':' . $text);
        $cached = Cache::get($cacheKey);
        if (is_string($cached) && $cached !== '') {
            return response()->json([
                'success'    => true,
                'translated' => $cached,
            ]);
        }

        $translatedText = $this->tryGoogleTranslate($text, $source, $target)
            ?? $this->tryMyMemoryTranslate($text, $source, $target)
            ?? $this->tryLingvaTranslate($text, $source, $target);

        if ($translatedText !== null && $translatedText !== '') {
            Cache::put($cacheKey, $translatedText, now()->addHours(24));

            return response()->json([
                'success'    => true,
                'translated' => $translatedText,
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => __('Translation service is temporarily busy. Please try again shortly.'),
        ], 503);
    }

    protected function httpClient(int $connectTimeout = 4, int $timeout = 8): \Illuminate\Http\Client\PendingRequest
    {
        $client = Http::connectTimeout($connectTimeout)->timeout($timeout);
        if (app()->isLocal()) {
            $client = $client->withoutVerifying();
        }
        return $client;
    }

    protected function tryGoogleTranslate(string $text, string $source, string $target): ?string
    {
        try {
            $url = 'https://translate.googleapis.com/translate_a/single?client=gtx&sl=' . $source . '&tl=' . $target . '&dt=t&q=' . urlencode($text);

            $response = $this->httpClient(4, 8)
                ->withHeaders(['User-Agent' => 'Mozilla/5.0'])
                ->get($url);

            if ($response->successful()) {
                $result = $response->json();
                $translated = '';
                if (isset($result[0]) && is_array($result[0])) {
                    foreach ($result[0] as $sentence) {
                        $translated .= $sentence[0] ?? '';
                    }
                }
                if ($translated !== '') {
                    return $translated;
                }
            } else {
                Log::warning('Google Translate returned status: ' . $response->status());
            }
        } catch (\Throwable $e) {
            Log::warning('Google Translate exception: ' . $e->getMessage());
        }

        return null;
    }

    protected function tryMyMemoryTranslate(string $text, string $source, string $target): ?string
    {
        try {
            // Split longer texts into <=420-char chunks (capped to max 12 chunks to prevent worker exhaustion)
            $chunks = array_slice($this->splitTextIntoChunks($text, 420), 0, 12);
            $parts = [];

            foreach ($chunks as $chunk) {
                $response = $this->httpClient(5, 10)
                    ->get('https://api.mymemory.translated.net/get', [
                        'q'        => $chunk,
                        'langpair' => $source . '|' . $target,
                    ]);

                if (!$response->successful()) {
                    return null;
                }

                $translated = $response->json('responseData.translatedText');
                if (!is_string($translated) || $translated === '') {
                    return null;
                }
                $parts[] = html_entity_decode($translated, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            }

            return implode("\n", $parts);
        } catch (\Throwable $e) {
            Log::warning('MyMemory Translate exception: ' . $e->getMessage());
            return null;
        }
    }

    protected function tryLingvaTranslate(string $text, string $source, string $target): ?string
    {
        try {
            $url = 'https://lingva.ml/api/v1/' . $source . '/' . $target . '/' . rawurlencode($text);
            $response = $this->httpClient(4, 8)->get($url);

            if ($response->successful()) {
                $translated = $response->json('translation');
                if (is_string($translated) && $translated !== '') {
                    return $translated;
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Lingva Translate exception: ' . $e->getMessage());
        }

        return null;
    }

    protected function splitTextIntoChunks(string $text, int $maxLength): array
    {
        if (mb_strlen($text) <= $maxLength) {
            return [$text];
        }

        $lines = preg_split('/\r\n|\r|\n/', $text);
        $chunks = [];
        $current = '';

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            if (mb_strlen($current . ' ' . $line) <= $maxLength) {
                $current = $current === '' ? $line : ($current . "\n" . $line);
            } else {
                if ($current !== '') {
                    $chunks[] = $current;
                }
                if (mb_strlen($line) <= $maxLength) {
                    $current = $line;
                } else {
                    foreach (mb_str_split($line, $maxLength) as $slice) {
                        $chunks[] = $slice;
                    }
                    $current = '';
                }
            }
        }

        if ($current !== '') {
            $chunks[] = $current;
        }

        return $chunks ?: [$text];
    }
}
