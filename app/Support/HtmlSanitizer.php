<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

class HtmlSanitizer
{
    /**
     * Stored XSS Sanitization per AGENTS.md Section 7.4.
     * Uses a strict DOMDocument allowlist so unquoted attributes, HTML entities,
     * <form action>, and unsafe URI schemes cannot bypass sanitization.
     */
    public static function sanitize(?string $html): string
    {
        if (! $html) {
            return '';
        }

        $doc = new DOMDocument('1.0', 'UTF-8');
        $prevUseErrors = libxml_use_internal_errors(true);
        $doc->loadHTML(
            '<?xml encoding="UTF-8"><div id="__gpl_root__">' . $html . '</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );
        libxml_clear_errors();
        libxml_use_internal_errors($prevUseErrors);

        $root = null;
        foreach ($doc->getElementsByTagName('div') as $div) {
            if ($div->getAttribute('id') === '__gpl_root__') {
                $root = $div;
                break;
            }
        }

        if (! $root) {
            return '';
        }

        $dropWithChildren = [
            'script', 'iframe', 'object', 'embed', 'style', 'form', 'svg', 'math',
            'meta', 'link', 'base', 'template', 'noscript', 'textarea', 'button', 'input', 'select',
        ];
        $allowedTags = [
            'p', 'br', 'b', 'strong', 'i', 'em', 'u', 's', 'del',
            'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'ul', 'ol', 'li',
            'blockquote', 'pre', 'code', 'hr', 'a', 'img', 'figure', 'figcaption',
            'table', 'thead', 'tbody', 'tr', 'th', 'td', 'span', 'div',
        ];
        $allowedAttrs = [
            'a' => ['href', 'title', 'target', 'rel'],
            'img' => ['src', 'alt', 'title'],
        ];

        $sanitizeNode = function (DOMNode $node) use (&$sanitizeNode, $root, $dropWithChildren, $allowedTags, $allowedAttrs): void {
            if (! ($node instanceof DOMElement)) {
                return;
            }

            $tag = strtolower($node->nodeName);
            if ($node !== $root && in_array($tag, $dropWithChildren, true)) {
                $node->parentNode?->removeChild($node);

                return;
            }

            foreach (iterator_to_array($node->childNodes) as $child) {
                $sanitizeNode($child);
            }

            if ($node === $root) {
                return;
            }

            if (! in_array($tag, $allowedTags, true)) {
                while ($node->firstChild) {
                    $node->parentNode?->insertBefore($node->firstChild, $node);
                }
                $node->parentNode?->removeChild($node);

                return;
            }

            $allowedForTag = $allowedAttrs[$tag] ?? [];
            $attrNames = [];
            foreach ($node->attributes as $attr) {
                $attrNames[] = $attr->nodeName;
            }

            foreach ($attrNames as $attrName) {
                $lower = strtolower($attrName);
                if (! in_array($lower, $allowedForTag, true)) {
                    $node->removeAttribute($attrName);
                    continue;
                }

                if ($lower === 'href' || $lower === 'src') {
                    $normalized = preg_replace('/[\x00-\x20]+/', '', $node->getAttribute($attrName));
                    $isSafeScheme = preg_match('/^(https?|mailto):/i', $normalized) === 1;
                    $isSafeRelative = preg_match('/^(\/(?!\/)|#|\?|\.\.?\/)/', $normalized) === 1
                        || preg_match('/^[^:\/?#]+(?:[\/?#]|$)/', $normalized) === 1;

                    if ($normalized === '' || (! $isSafeScheme && ! $isSafeRelative)) {
                        $node->removeAttribute($attrName);
                    }
                }
            }

            if ($tag === 'a' && strtolower($node->getAttribute('target')) === '_blank') {
                $node->setAttribute('rel', 'noopener noreferrer');
            }
        };

        $sanitizeNode($root);

        $output = '';
        foreach ($root->childNodes as $child) {
            $output .= $doc->saveHTML($child);
        }

        return trim($output);
    }
}
