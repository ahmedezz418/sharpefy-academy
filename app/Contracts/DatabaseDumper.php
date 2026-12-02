<?php

namespace App\Contracts;

interface DatabaseDumper
{
    public function dump(string $destination): void;
}
