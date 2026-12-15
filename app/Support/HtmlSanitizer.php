<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

class HtmlSanitizer
{
    /**
     * @var array<int, string>
     */
    protected const BLOCKED_TAGS = [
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
    ];

    /**
     * Strip dangerous tags, inline event handlers, and javascript: URLs from HTML.
     */
    public static function clean(?string $html): ?string
    {
        if ($html === null || trim($html) === '') {
            return $html;
        }

        $dom = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);

        $wrapped = '<?xml encoding="UTF-8"><div>'.$html.'</div>';
        $dom->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);

        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $dom->getElementsByTagName('div')->item(0);

        if (! $root) {
            return strip_tags($html);
        }

        self::sanitizeNode($root);

        $output = '';
        foreach ($root->childNodes as $child) {
            $output .= $dom->saveHTML($child);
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
            if ($child instanceof DOMElement) {
                $tag = strtolower($child->tagName);

                if (in_array($tag, self::BLOCKED_TAGS, true)) {
                    $node->removeChild($child);

                    continue;
                }

                $attrsToRemove = [];
                foreach ($child->attributes as $attr) {
                    $name = strtolower($attr->nodeName);
                    $value = trim($attr->nodeValue ?? '');

                    if (str_starts_with($name, 'on')) {
                        $attrsToRemove[] = $attr->nodeName;

                        continue;
                    }

                    if (in_array($name, ['href', 'src', 'action', 'xlink:href'], true)) {
                        $normalized = preg_replace('/[\x00-\x20]+/', '', strtolower($value)) ?? '';
                        if (
                            str_starts_with($normalized, 'javascript:') ||
                            str_starts_with($normalized, 'vbscript:') ||
                            str_starts_with($normalized, 'data:text/html')
                        ) {
                            $attrsToRemove[] = $attr->nodeName;
                        }
                    }
                }

                foreach ($attrsToRemove as $attrName) {
                    $child->removeAttribute($attrName);
                }

                self::sanitizeNode($child);
            }
        }
    }
}
