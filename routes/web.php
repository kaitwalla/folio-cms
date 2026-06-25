<?php

use App\Blocks\BlockRenderer;
use App\Http\Controllers\Content\ContentController;
use App\Http\Controllers\Content\PreviewController;
use App\Models\Redirect;
use App\Routing\ContentRouter;
use App\Theming\ThemeManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

$show = function (Request $request, ContentRouter $router, ContentController $controller) {
    if ($entry = $router->resolve($request->path())) {
        return $controller->show(
            $entry,
            app(BlockRenderer::class),
            app(ThemeManager::class),
        );
    }

    if ($redirect = Redirect::query()->where('from', '/'.$request->path())->first()) {
        return redirect($redirect->to, $redirect->status);
    }

    abort(404);
};

Route::get('/preview/{entry:uuid}', [PreviewController::class, 'show'])
    ->middleware('signed')
    ->name('content.preview');

Route::get('/', $show);
Route::fallback($show);
