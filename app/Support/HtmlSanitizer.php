<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use RuntimeException;

final class HtmlSanitizer
{
    /**
     * @var array<int, string>
     */
    private const ALLOWED_ELEMENTS = [
        'a',
        'b',
        'blockquote',
        'br',
        'code',
        'em',
        'h2',
        'h3',
        'h4',
        'hr',
        'i',
        'li',
        'ol',
        'p',
        'pre',
        's',
        'strong',
        'u',
        'ul',
    ];

    /**
     * @var array<int, string>
     */
    private const REMOVED_ELEMENTS = [
        'embed',
        'iframe',
        'math',
        'object',
        'script',
        'style',
        'svg',
        'template',
    ];

    public static function sanitize(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        $document = new DOMDocument('1.0', 'UTF-8');
        $previousErrorMode = libxml_use_internal_errors(true);

        try {
            $loaded = $document->loadHTML(
                '<?xml encoding="UTF-8"><div id="sanitizer-root">'.$html.'</div>',
                LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET,
            );
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrorMode);
        }

        if (! $loaded) {
            throw new RuntimeException('Konten HTML tidak dapat diproses dengan aman.');
        }

        $root = null;

        foreach ($document->getElementsByTagName('div') as $element) {
            if ($element->getAttribute('id') === 'sanitizer-root') {
                $root = $element;

                break;
            }
        }

        if (! $root instanceof DOMElement) {
            throw new RuntimeException('Elemen konten HTML tidak ditemukan setelah sanitasi.');
        }

        self::sanitizeChildren($root);

        $sanitized = '';

        foreach ($root->childNodes as $child) {
            $output = $document->saveHTML($child);

            if ($output === false) {
                throw new RuntimeException('Konten HTML tidak dapat diserialisasi dengan aman.');
            }

            $sanitized .= $output;
        }

        return $sanitized;
    }

    private static function sanitizeChildren(DOMNode $parent): void
    {
        foreach (iterator_to_array($parent->childNodes) as $child) {
            if (! $child instanceof DOMElement) {
                if ($child->nodeType === XML_COMMENT_NODE) {
                    $parent->removeChild($child);
                }

                continue;
            }

            $tag = strtolower($child->tagName);

            if (in_array($tag, self::REMOVED_ELEMENTS, true)) {
                $parent->removeChild($child);

                continue;
            }

            self::sanitizeChildren($child);

            if (! in_array($tag, self::ALLOWED_ELEMENTS, true)) {
                while ($child->firstChild !== null) {
                    $parent->insertBefore($child->firstChild, $child);
                }

                $parent->removeChild($child);

                continue;
            }

            foreach (iterator_to_array($child->attributes) as $attribute) {
                $name = strtolower($attribute->name);

                if ($tag === 'a' && $name === 'href' && self::isSafeHref($attribute->value)) {
                    continue;
                }

                if ($tag === 'a' && $name === 'title') {
                    continue;
                }

                $child->removeAttribute($attribute->name);
            }
        }
    }

    private static function isSafeHref(string $href): bool
    {
        $href = trim($href);

        if ($href === '' || str_contains($href, '\\') || preg_match('/[\x00-\x20\x7f]/', $href) === 1) {
            return false;
        }

        $scheme = parse_url($href, PHP_URL_SCHEME);

        if ($scheme === null) {
            return ! str_starts_with($href, '//');
        }

        if (! is_string($scheme)) {
            return false;
        }

        return in_array(strtolower($scheme), ['http', 'https', 'mailto'], true);
    }
}
