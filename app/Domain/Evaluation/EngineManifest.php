<?php

namespace App\Domain\Evaluation;

use Illuminate\Support\Facades\File;

/** Version and location of the vendored test engine (resources/js/modules/cognitive-test/engine, decision D17). */
class EngineManifest
{
    public static function directory(): string
    {
        return resource_path('js/modules/cognitive-test/engine');
    }

    public static function version(): string
    {
        static $version = null;

        return $version ??= (string) (json_decode(File::get(self::directory().'/VERSION.json'), true)['version'] ?? 'unknown');
    }
}
