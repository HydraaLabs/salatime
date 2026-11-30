<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Allowlist HTML sanitizer for rich text written in the admin panel (blog
 * posts, legal pages). Scripts, event handlers, frames and javascript: URLs
 * are removed; unknown tags are unwrapped so their text is kept.
 */
final class SafeHtml
{
    private const ALLOWED = [
        'a' => ['href', 'title', 'target', 'rel'],
        'img' => ['src', 'alt', 'title', 'width', 'height', 'loading'],
        'td' => ['colspan', 'rowspan'],
        'th' => ['colspan', 'rowspan', 'scope'],
        'ol' => ['start', 'type'],
    ];

    private const TAGS = ['p', 'br', 'hr', 'strong', 'b', 'em', 'i', 'u', 's', 'del', 'ins', 'mark', 'small', 'sub', 'sup',
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'ul', 'ol', 'li', 'dl', 'dt', 'dd', 'blockquote', 'pre', 'code', 'span', 'div',
        'a', 'img', 'figure', 'figcaption', 'table', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td', 'caption'];

    private const COMMON = ['class', 'id', 'dir', 'lang', 'style'];

    private const DROP = ['script', 'style', 'iframe', 'frame', 'frameset', 'object', 'embed', 'applet', 'form', 'input',
        'button', 'select', 'textarea', 'svg', 'math', 'link', 'meta', 'base', 'template', 'noscript'];

    public static function clean(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        $document = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8"><div id="safe-html-root">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $document->getElementById('safe-html-root');
        if (! $root) {
            return e(strip_tags($html));
        }
        self::walk($root);

        $output = '';
        foreach ($root->childNodes as $child) {
            $output .= $document->saveHTML($child);
        }

        return $output;
    }

    private static function walk(DOMNode $node): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child instanceof DOMElement) {
                $tag = strtolower($child->tagName);
                if (in_array($tag, self::DROP, true)) {
                    $child->parentNode->removeChild($child);
                    continue;
                }
                self::walk($child);
                if (! in_array($tag, self::TAGS, true)) {
                    while ($child->firstChild) {
                        $child->parentNode->insertBefore($child->firstChild, $child);
                    }
                    $child->parentNode->removeChild($child);
                    continue;
                }
                self::filterAttributes($child, $tag);
            } elseif ($child->nodeType === XML_COMMENT_NODE || $child->nodeType === XML_PI_NODE) {
                $child->parentNode->removeChild($child);
            }
        }
    }

    private static function filterAttributes(DOMElement $element, string $tag): void
    {
        $allowed = array_merge(self::COMMON, self::ALLOWED[$tag] ?? []);
        foreach (iterator_to_array($element->attributes) as $attribute) {
            $name = strtolower($attribute->name);
            $value = trim($attribute->value);
            $keep = in_array($name, $allowed, true);
            if ($keep && in_array($name, ['href', 'src'], true)) {
                $keep = self::isSafeUrl($value, $name === 'src');
            }
            if ($keep && $name === 'style') {
                $keep = preg_match('/expression|javascript:|url\s*\(|@import|behavior/i', $value) !== 1;
            }
            if (! $keep) {
                $element->removeAttribute($attribute->name);
            }
        }
        if ($tag === 'a' && strtolower($element->getAttribute('target')) === '_blank') {
            $element->setAttribute('rel', 'noopener noreferrer');
        }
    }

    private static function isSafeUrl(string $url, bool $image): bool
    {
        $compact = strtolower(preg_replace('/[\x00-\x20]+/', '', html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
        if (preg_match('#^[a-z][a-z0-9+.-]*:#', $compact) !== 1) {
            return true; // relative URL, fragment or protocol-relative
        }

        return str_starts_with($compact, 'https:') || str_starts_with($compact, 'http:')
            || (! $image && str_starts_with($compact, 'mailto:'))
            || (! $image && str_starts_with($compact, 'tel:'));
    }
}
