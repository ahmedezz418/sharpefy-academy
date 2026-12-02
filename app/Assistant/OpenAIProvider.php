<?php

namespace App\Assistant;

class OpenAIProvider extends HttpProvider
{
    public function stream(array $context): iterable
    {
        $settings = $this->configuration('openai');
        $response = $this->post('https://api.openai.com/v1/responses', ['Authorization' => 'Bearer '.$settings['key']], [
            'model' => $settings['model'], 'input' => $this->prompt($context), 'max_output_tokens' => 512,
            'store' => false, 'tools' => [],
        ]);
        if (($response['status'] ?? null) !== 'completed') {
            throw new \RuntimeException('Assistant provider did not complete.');
        }
        $text = '';
        foreach ($response['output'] ?? [] as $item) {
            if (($item['type'] ?? '') === 'message') {
                foreach ($item['content'] ?? [] as $part) {
                    if (($part['type'] ?? '') === 'output_text' && is_string($part['text'] ?? null)) {
                        $text .= $part['text'];
                    }
                }
            }
        }
        yield $this->checkedText($text);
    }
}
