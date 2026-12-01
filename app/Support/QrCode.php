<?php

namespace App\Support;

use BaconQrCode\Renderer\GDLibRenderer;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Str;

final class QrCode
{
    private const PREFIX = 'DWGTICKET:';

    public static function payload(string $token): string
    {
        return self::PREFIX.$token;
    }

    public static function tokenFromPayload(string $payload): string
    {
        return Str::startsWith($payload, self::PREFIX)
            ? Str::after($payload, self::PREFIX)
            : trim($payload);
    }

    public static function svg(string $value, int $size = 320): string
    {
        $renderer = new ImageRenderer(
            new RendererStyle($size, 2),
            new SvgImageBackEnd,
        );

        return (new Writer($renderer))->writeString($value);
    }

    public static function dataUri(string $value, int $size = 320): string
    {
        return 'data:image/svg+xml;base64,'.base64_encode(self::svg($value, $size));
    }

    public static function png(string $value, int $size = 320): ?string
    {
        if (! extension_loaded('gd')) {
            return null;
        }

        $renderer = new GDLibRenderer($size, 2);

        return (new Writer($renderer))->writeString($value);
    }

    public static function pngDataUri(string $value, int $size = 320): string
    {
        $png = self::png($value, $size);

        if ($png === null) {
            return self::dataUri($value, $size);
        }

        return 'data:image/png;base64,'.base64_encode($png);
    }
}
