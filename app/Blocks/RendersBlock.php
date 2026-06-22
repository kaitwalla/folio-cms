<?php

namespace App\Blocks;

interface RendersBlock
{
    public function render(array $block): string;
}
