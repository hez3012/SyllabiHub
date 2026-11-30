<?php

namespace App\Support\Documents;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Allow-list sanitizer for stored syllabus content.
 *
 * Stored rich text is untrusted. Only structural formatting tags survive;
 * every attribute is removed except a validated http(s) link. Scripts, styles,
 * iframes, objects, embedded media and event handlers are discarded.
 */
final class ContentSanitizer
{
    private const ALLOWED_TAGS = [
        'p', 'br', 'h1', 'h2', 'h3', 'h4', 'ul', 'ol', 'li',
        'strong', 'b', 'em', 'i', 'u', 's', 'blockquote',
        'table', 'thead', 'tbody', 'tr', 'th', 'td', 'a', 'span', 'div', 'hr',
    ];

    private const DROP_WITH_CONTENT = [
        'script', 'style', 'iframe', 'object', 'embed', 'link', 'meta', 'form', 'input', 'button', 'svg',
    ];

    public static function clean(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }

        $document = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);

        // A wrapper keeps fragment parsing deterministic and prevents a bare
        // <table> row from being re-parented outside the body.
        $document->loadHTML(
            '<?xml encoding="utf-8"?><div id="syllabihub-root">'.$html.'</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );

        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $document->getElementById('syllabihub-root');

        if ($root === null) {
            return '';
        }

        self::sanitizeChildren($root);

        $output = '';

        foreach ($root->childNodes as $child) {
            $output .= $document->saveHTML($child);
        }

        return trim($output);
    }

    private static function sanitizeChildren(DOMNode $node): void
    {
        // Snapshot because the live NodeList mutates while we remove nodes.
        $children = iterator_to_array($node->childNodes);

        foreach ($children as $child) {
            if ($child instanceof DOMElement) {
                $tag = strtolower($child->tagName);

                if (in_array($tag, self::DROP_WITH_CONTENT, true)) {
                    $node->removeChild($child);

                    continue;
                }

                if (! in_array($tag, self::ALLOWED_TAGS, true)) {
                    self::sanitizeChildren($child);
                    self::unwrap($child);

                    continue;
                }

                self::sanitizeAttributes($child);
                self::sanitizeChildren($child);

                continue;
            }

            if ($child->nodeType === XML_COMMENT_NODE) {
                $node->removeChild($child);
            }
        }
    }

    private static function sanitizeAttributes(DOMElement $element): void
    {
        $href = null;

        foreach (iterator_to_array($element->attributes) as $attribute) {
            $name = strtolower($attribute->name);

            if (strtolower($element->tagName) === 'a' && $name === 'href') {
                $candidate = trim($attribute->value);

                if (preg_match('#^https?://#i', $candidate) === 1) {
                    $href = $candidate;
                }
            }

            $element->removeAttribute($attribute->name);
        }

        if ($href !== null) {
            $element->setAttribute('href', $href);
            $element->setAttribute('rel', 'noopener noreferrer');
        }
    }

    private static function unwrap(DOMElement $element): void
    {
        $parent = $element->parentNode;

        if ($parent === null) {
            return;
        }

        while ($element->firstChild !== null) {
            $parent->insertBefore($element->firstChild, $element);
        }

        $parent->removeChild($element);
    }
}
