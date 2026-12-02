<?php

namespace App\Assistant;

interface AssistantProvider
{
    /** Only redacted, server-built context. Drivers return text chunks; never executable tool calls. */
    public function stream(array $context): iterable;
}
