<?php

namespace App\Support;

/**
 * Addresses of the lucky draw images in public/images/lucky-draw.
 *
 * Images are looked up by name in this order: .webp, .png, .jpg, .svg. The
 * placeholders are SVGs, so dropping the designer's "palm-frond.webp" next to
 * "palm-frond.svg" replaces the placeholder without any code change.
 *
 * Each address carries a version taken from the file's modification time,
 * so when an image is replaced under the same name, browsers and CDNs
 * fetch the new one instead of showing a cached copy.
 */
final class LuckyDrawImage
{
    /** Preferred first: the designer's raster artwork, then the SVG placeholders. */
    private const EXTENSIONS = ['webp', 'png', 'jpg', 'svg'];

    /**
     * @param  string  $name  File name without extension, e.g. "logo" or "palm-frond".
     */
    public static function url(string $name): string
    {
        foreach (self::EXTENSIONS as $extension) {
            $file = "images/lucky-draw/{$name}.{$extension}";
            $path = public_path($file);

            if (is_file($path)) {
                return asset($file).'?v='.filemtime($path);
            }
        }

        return asset("images/lucky-draw/{$name}.svg");
    }
}
