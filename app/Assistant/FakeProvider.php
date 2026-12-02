<?php

namespace App\Assistant;

class FakeProvider implements AssistantProvider
{
    public function stream(array $context): iterable
    {
        $text = __('redesign.fake_prefix').' '.$context['result'];
        foreach (mb_str_split($text, 80) as $chunk) {
            yield $chunk;
        }
    }
}
