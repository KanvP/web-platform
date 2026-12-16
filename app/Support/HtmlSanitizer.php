<?php

namespace App\Support;

use DOMComment;
use DOMDocument;
use DOMElement;
use DOMNode;

class HtmlSanitizer
{
    /**
     * Elements whose entire subtree (including text content) must be removed.
     *
     * @var array<int, string>
     */
    protected const DROP_SUBTREE_TAGS = [
        'script',
        'style',
        'iframe',
        'object',
        'embed',
        'applet',
        'form',
        'input',
        'button',
        'textarea',
        'select',
        'meta',
        'link',
        'base',
        'svg',
        'math',
        'noscript',
        'template',
        'noembed',
        'noframes',
        'xmp',
        'title',
        'plaintext',
    ];

    /**
     * Explicit allowlist of safe HTML tags and their permitted attributes.
     *
     * @var array<string, array<int, string>>
     */
    protected const ALLOWED_TAGS = [
        'p' => [],
        'br' => [],
        'hr' => [],
        'h1' => [],
        'h2' => [],
        'h3' => [],
        'h4' => [],
        'h5' => [],
        'h6' => [],
        'strong' => [],
        'b' => [],
        'em' => [],
        'i' => [],
        'u' => [],
        's' => [],
        'del' => [],
        'ins' => [],
        'mark' => [],
        'small' => [],
        'sub' => [],
        'sup' => [],
        'blockquote' => [],
        'pre' => [],
        'code' => [],
        'ul' => [],
        'ol' => ['start'],
        'li' => [],
        'a' => ['href', 'target', 'rel'],
        'img' => ['src', 'alt', 'width', 'height', 'loading'],
        'table' => [],
        'thead' => [],
        'tbody' => [],
        'tfoot' => [],
        'tr' => [],
        'th' => ['colspan', 'rowspan'],
        'td' => ['colspan', 'rowspan'],
        'div' => [],
        'span' => [],
        'figure' => [],
        'figcaption' => [],
    ];

    /**
     * Global safe attributes allowed on any allowlisted element.
     *
     * @var array<int, string>
     */
    protected const GLOBAL_ATTRIBUTES = [
        'class',
        'title',
        'dir',
        'lang',
    ];

    /**
     * Sanitize HTML using an explicit tag and attribute allowlist.
     */
    public static function clean(?string $html): ?string
    {
        if ($html === null || trim($html) === '') {
            return $html;
        }

        $dom = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);

        $wrapped = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body>'.$html.'</body></html>';
        $dom->loadHTML($wrapped, LIBXML_HTML_NODEFDTD | LIBXML_NONET);

        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $body = $dom->getElementsByTagName('body')->item(0);

        if (! $body) {
            return strip_tags($html);
        }

        self::sanitizeNode($body);

        $output = '';
        foreach ($body->childNodes as $child) {
            $fragment = $dom->saveHTML($child);
            if (is_string($fragment)) {
                $output .= $fragment;
            }
        }

        return trim($output);
    }

    protected static function sanitizeNode(DOMNode $node): void
    {
        $children = [];
        foreach ($node->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if ($child instanceof DOMComment) {
                $node->removeChild($child);

                continue;
            }

            if (! $child instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($child->tagName);

            if (in_array($tag, self::DROP_SUBTREE_TAGS, true)) {
                $node->removeChild($child);

                continue;
            }

            if (! array_key_exists($tag, self::ALLOWED_TAGS)) {
                // Unwrap unknown non-dangerous tags, preserving sanitized inner content.
                self::sanitizeNode($child);
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);

                continue;
            }

            $allowedAttrs = array_merge(self::GLOBAL_ATTRIBUTES, self::ALLOWED_TAGS[$tag]);
            $attrsToRemove = [];

            foreach ($child->attributes as $attr) {
                $name = strtolower($attr->nodeName);
                $value = trim((string) $attr->nodeValue);

                if (! in_array($name, $allowedAttrs, true)) {
                    $attrsToRemove[] = $attr->nodeName;

                    continue;
                }

                if ($name === 'href' && ! SafeUrl::isSafeLink($value)) {
                    $attrsToRemove[] = $attr->nodeName;

                    continue;
                }

                if ($name === 'src' && ! SafeUrl::isSafeMediaUrl($value)) {
                    $attrsToRemove[] = $attr->nodeName;

                    continue;
                }

                if ($name === 'target' && ! in_array($value, ['_blank', '_self'], true)) {
                    $attrsToRemove[] = $attr->nodeName;
                }
            }

            foreach ($attrsToRemove as $attrName) {
                $child->removeAttribute($attrName);
            }

            if ($tag === 'a' && $child->getAttribute('target') === '_blank') {
                $child->setAttribute('rel', 'noopener noreferrer');
            }

            self::sanitizeNode($child);
        }
    }
}
