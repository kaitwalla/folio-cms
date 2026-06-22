<?php

namespace App\Blocks;

interface SerializesBlock
{
    public function toArray(array $block): array;
}
