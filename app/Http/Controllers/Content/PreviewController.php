<?php

namespace App\Http\Controllers\Content;

use App\Blocks\BlockRenderer;
use App\Http\Controllers\Controller;
use App\Models\ContentEntry;
use Illuminate\Contracts\View\View;

class PreviewController extends Controller
{
    public function show(ContentEntry $entry, BlockRenderer $blocks): View
    {
        $entry->loadMissing(['type', 'fieldValues']);

        $view = view()->exists("theme::content.{$entry->type->key}")
            ? "theme::content.{$entry->type->key}"
            : 'theme::content.default';

        return view($view, [
            'entry' => $entry,
            'html' => $blocks->renderMany($entry->body_blocks ?? []),
        ]);
    }
}
