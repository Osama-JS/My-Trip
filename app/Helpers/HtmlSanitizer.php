<?php

namespace App\Helpers;

class HtmlSanitizer
{
    /**
     * Allowed HTML tags for rich descriptions (CMS pages, trip details, hotel descriptions).
     */
    protected static array $allowedTags = [
        'p', 'br', 'hr', 'div', 'span',
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
        'ul', 'ol', 'li',
        'strong', 'b', 'em', 'i', 'u', 's', 'small', 'sub', 'sup', 'blockquote',
        'a', 'table', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td',
    ];

    /**
     * Allowed attributes per tag (global + tag-specific).
     */
    protected static array $allowedAttributes = [
        '*' => ['class', 'dir'],
        'a' => ['href', 'title', 'target', 'rel'],
        'th' => ['colspan', 'rowspan'],
        'td' => ['colspan', 'rowspan'],
    ];

    /**
     * Sanitize untrusted/rich HTML to prevent Stored XSS while preserving safe formatting.
     */
    public static function clean(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        // Fast removal of dangerous blocks including their inner content
        $html = preg_replace('#<(script|style|iframe|object|embed|applet|svg|math|form)\b[^>]*>.*?</\1>#is', '', $html) ?? '';
        $html = preg_replace('#<(script|style|iframe|object|embed|applet|svg|math|form|input|button|meta|link|base)\b[^>]*\/?>#is', '', $html) ?? '';

        if (!class_exists(\DOMDocument::class)) {
            return strip_tags($html, '<p><br><ul><ol><li><strong><b><em><i><u><h2><h3><h4><h5><span><div>');
        }

        $dom = new \DOMDocument('1.0', 'UTF-8');
        $prevErrors = libxml_use_internal_errors(true);

        $wrapped = '<?xml encoding="UTF-8"><div id="__sanitizer_root__">' . $html . '</div>';
        $loaded = $dom->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($prevErrors);

        if (!$loaded) {
            return e(strip_tags($html));
        }

        $root = $dom->getElementById('__sanitizer_root__');
        if (!$root) {
            return e(strip_tags($html));
        }

        self::sanitizeNode($root);

        $output = '';
        foreach ($root->childNodes as $child) {
            $output .= $dom->saveHTML($child);
        }

        return $output;
    }

    protected static function sanitizeNode(\DOMNode $node): void
    {
        $children = [];
        foreach ($node->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if ($child instanceof \DOMElement) {
                $tag = strtolower($child->tagName);

                if (!in_array($tag, self::$allowedTags, true)) {
                    // Unwrap safe inner text/children if not a dangerous tag, else remove completely
                    if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'form'], true)) {
                        $node->removeChild($child);
                    } else {
                        self::sanitizeNode($child);
                        while ($child->firstChild) {
                            $node->insertBefore($child->firstChild, $child);
                        }
                        $node->removeChild($child);
                    }
                    continue;
                }

                // Sanitize attributes
                $allowedForTag = array_merge(
                    self::$allowedAttributes['*'] ?? [],
                    self::$allowedAttributes[$tag] ?? []
                );

                $attrsToRemove = [];
                foreach ($child->attributes as $attr) {
                    $attrName = strtolower($attr->name);
                    if (str_starts_with($attrName, 'on') || !in_array($attrName, $allowedForTag, true)) {
                        $attrsToRemove[] = $attr->name;
                        continue;
                    }

                    if ($attrName === 'href') {
                        $val = trim(html_entity_decode($attr->value, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                        $scheme = strtolower((string) parse_url($val, PHP_URL_SCHEME));
                        if ($scheme !== '' && !in_array($scheme, ['http', 'https', 'mailto', 'tel'], true)) {
                            $attrsToRemove[] = $attr->name;
                        }
                    }
                }

                foreach ($attrsToRemove as $attrName) {
                    $child->removeAttribute($attrName);
                }

                if ($tag === 'a' && $child->getAttribute('target') === '_blank') {
                    $child->setAttribute('rel', 'noopener noreferrer');
                }

                self::sanitizeNode($child);
            } elseif ($child instanceof \DOMComment) {
                $node->removeChild($child);
            }
        }
    }
}
