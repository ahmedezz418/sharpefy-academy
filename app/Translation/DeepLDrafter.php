<?php

namespace App\Translation;

use Illuminate\Support\Facades\Http;

class DeepLDrafter implements TranslationDrafter
{
    public function draft(string $text, string $source, string $target): string
    {
        if (! config('translation.enabled') || ! config('translation.deepl.key')) {
            throw new \RuntimeException('Translation is disabled or unconfigured');
        }
        $result = Http::withHeaders(['Authorization' => 'DeepL-Auth-Key '.config('translation.deepl.key')])->timeout(20)->post(config('translation.deepl.endpoint'), ['text' => [$text], 'source_lang' => strtoupper($source), 'target_lang' => strtoupper($target)])->throw()->json('translations.0.text');
        if (! is_string($result) || trim($result) === '' || mb_strlen($result) > 5000) {
            throw new \RuntimeException('Invalid translation response');
        }

        return $result;
    }
}
