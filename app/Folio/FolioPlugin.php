<?php

namespace App\Folio;

interface FolioPlugin
{
    public function register(Folio $folio): void;
}
