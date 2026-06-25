<?php

namespace App\Http\Controllers\Content;

use App\Blocks\BlockRenderer;
use App\Http\Controllers\Controller;
use App\Models\ContentEntry;
use App\Theming\ThemeManager;
use Illuminate\Contracts\View\View;

class PreviewController extends Controller
{
    public function show(ContentEntry $entry, BlockRenderer $blocks, ThemeManager $themes): View
    {
        $entry->loadMissing(['type', 'fieldValues']);

        return view($themes->contentView($entry), [
            'entry' => $entry,
            'html' => $blocks->renderMany($entry->body_blocks ?? []),
        ]);
    }
}
