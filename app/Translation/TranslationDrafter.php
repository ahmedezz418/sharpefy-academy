<?php

namespace App\Translation;

interface TranslationDrafter
{
    public function draft(string $text, string $source, string $target): string;
}
