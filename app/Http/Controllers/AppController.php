<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

/**
 * "Get the app": the Android download and the iPhone Home Screen steps,
 * plus the file Android checks before opening the app full screen.
 */
class AppController extends Controller
{
    public function show(): View
    {
        return view('app');
    }

    /**
     * Digital Asset Links: proves the app and this site belong together, so
     * the app shows the site without Chrome's address bar.
     */
    public function assetLinks(): JsonResponse
    {
        $fingerprints = config('services.android.sha256');

        return response()->json($fingerprints ? [[
            'relation' => ['delegate_permission/common.handle_all_urls'],
            'target' => [
                'namespace' => 'android_app',
                'package_name' => config('services.android.package'),
                'sha256_cert_fingerprints' => $fingerprints,
            ],
        ]] : [])->header('Cache-Control', 'public, max-age=3600');
    }
}
