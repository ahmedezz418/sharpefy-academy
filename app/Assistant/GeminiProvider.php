<?php

namespace App\Assistant;

class GeminiProvider extends HttpProvider
{
    public function stream(array $context): iterable
    {
        $settings = $this->configuration('gemini');
        $response = $this->post('https://generativelanguage.googleapis.com/v1beta/models/'.$settings['model'].':generateContent', ['x-goog-api-key' => $settings['key']], [
            'contents' => [['role' => 'user', 'parts' => [['text' => $this->prompt($context)]]]], 'generationConfig' => ['maxOutputTokens' => 512, 'candidateCount' => 1],
        ]);
        $candidate = $response['candidates'][0] ?? [];
        if (($candidate['finishReason'] ?? null) !== 'STOP') {
            throw new \RuntimeException('Assistant provider did not complete.');
        }
        $text = '';
        foreach ($candidate['content']['parts'] ?? [] as $part) {
            if (empty($part['thought']) && is_string($part['text'] ?? null)) {
                $text .= $part['text'];
            }
        }
        yield $this->checkedText($text);
    }
}
