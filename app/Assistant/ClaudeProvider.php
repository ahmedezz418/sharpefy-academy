<?php

namespace App\Assistant;

class ClaudeProvider extends HttpProvider
{
    public function stream(array $context): iterable
    {
        $settings = $this->configuration('claude');
        $response = $this->post('https://api.anthropic.com/v1/messages', ['x-api-key' => $settings['key'], 'anthropic-version' => '2023-06-01'], [
            'model' => $settings['model'], 'max_tokens' => 512, 'messages' => [['role' => 'user', 'content' => $this->prompt($context)]],
        ]);
        if (($response['stop_reason'] ?? null) !== 'end_turn') {
            throw new \RuntimeException('Assistant provider did not complete.');
        }
        $text = '';
        foreach ($response['content'] ?? [] as $part) {
            if (($part['type'] ?? '') === 'text' && is_string($part['text'] ?? null)) {
                $text .= $part['text'];
            }
        }
        yield $this->checkedText($text);
    }
}
