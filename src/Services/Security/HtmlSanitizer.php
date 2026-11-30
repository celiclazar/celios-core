<?php

namespace Celios\Core\Services\Security;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Strict allowlist HTML sanitizer for CMS rich-text content.
 * Strips executable elements, event handler attributes, and unsafe URL schemes.
 */
class HtmlSanitizer
{
    /**
     * @var array<int, string>
     */
    protected array $allowedTags = [
        'p', 'br', 'hr',
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
        'strong', 'b', 'em', 'i', 'u', 's', 'del', 'ins', 'mark', 'small', 'sub', 'sup',
        'blockquote', 'pre', 'code', 'kbd', 'samp',
        'ul', 'ol', 'li', 'dl', 'dt', 'dd',
        'a', 'img', 'figure', 'figcaption', 'picture', 'source',
        'table', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td', 'caption', 'colgroup', 'col',
        'div', 'span', 'section', 'article', 'aside', 'header', 'footer', 'nav', 'details', 'summary',
    ];

    /**
     * Elements whose entire subtree (including text content) must be removed.
     *
     * @var array<int, string>
     */
    protected array $dropContentTags = [
        'script', 'style', 'iframe', 'frame', 'frameset', 'object', 'embed',
        'applet', 'svg', 'math', 'form', 'input', 'button', 'textarea', 'select',
        'option', 'meta', 'link', 'base', 'noscript', 'template',
        'xmp', 'noembed', 'noframes', 'plaintext', 'listing', 'title',
    ];

    /**
     * Explicit allowlist of safe inline CSS properties for email/rich-text mode.
     *
     * @var array<int, string>
     */
    protected array $allowedCssProperties = [
        'color', 'background-color',
        'font-family', 'font-size', 'font-weight', 'font-style',
        'text-align', 'text-decoration', 'line-height', 'letter-spacing',
        'margin', 'margin-top', 'margin-right', 'margin-bottom', 'margin-left',
        'padding', 'padding-top', 'padding-right', 'padding-bottom', 'padding-left',
        'border', 'border-top', 'border-right', 'border-bottom', 'border-left',
        'border-color', 'border-width', 'border-style', 'border-radius',
        'width', 'max-width', 'min-width', 'height', 'max-height', 'min-height',
        'vertical-align', 'white-space', 'word-break', 'display',
    ];

    /**
     * @var array<string, array<int, string>>
     */
    protected array $allowedAttributes = [
        '*' => ['class', 'id', 'title', 'dir', 'lang', 'role', 'aria-label', 'aria-hidden', 'aria-expanded', 'aria-controls'],
        'a' => ['href', 'target', 'rel', 'download'],
        'img' => ['src', 'srcset', 'sizes', 'alt', 'width', 'height', 'loading', 'decoding'],
        'source' => ['src', 'srcset', 'sizes', 'type', 'media'],
        'th' => ['colspan', 'rowspan', 'scope'],
        'td' => ['colspan', 'rowspan'],
        'col' => ['span'],
        'colgroup' => ['span'],
        'ol' => ['start', 'type', 'reversed'],
        'details' => ['open'],
    ];

    public function sanitize(?string $html, bool $allowSafeInlineStyles = false): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        $previousState = libxml_use_internal_errors(true);

        try {
            $dom = new DOMDocument('1.0', 'UTF-8');
            $wrapped = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body>'.$html.'</body></html>';

            $dom->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET | LIBXML_COMPACT);

            $root = $dom->getElementsByTagName('body')->item(0);
            if (! $root) {
                return e($html);
            }

            $this->sanitizeNodeChildren($root, $allowSafeInlineStyles);

            $output = '';
            foreach ($root->childNodes as $child) {
                $output .= $dom->saveHTML($child);
            }

            return $output;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousState);
        }
    }

    protected function sanitizeNodeChildren(DOMNode $parent, bool $allowSafeInlineStyles = false): void
    {
        $children = [];
        foreach ($parent->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if ($child instanceof DOMElement) {
                $tag = strtolower($child->tagName);

                if (in_array($tag, $this->dropContentTags, true)) {
                    $parent->removeChild($child);

                    continue;
                }

                if (! in_array($tag, $this->allowedTags, true)) {
                    // Unwrap disallowed non-executable tags, preserving only safe inner children
                    $this->sanitizeNodeChildren($child, $allowSafeInlineStyles);
                    while ($child->firstChild) {
                        $parent->insertBefore($child->firstChild, $child);
                    }
                    $parent->removeChild($child);

                    continue;
                }

                $this->sanitizeAttributes($child, $tag, $allowSafeInlineStyles);
                $this->sanitizeNodeChildren($child, $allowSafeInlineStyles);
            } elseif ($child->nodeType !== XML_TEXT_NODE) {
                // Strictly drop CDATA sections, comments, processing instructions, etc.
                $parent->removeChild($child);
            }
        }
    }

    protected function sanitizeAttributes(DOMElement $element, string $tag, bool $allowSafeInlineStyles = false): void
    {
        $allowed = array_merge(
            $this->allowedAttributes['*'] ?? [],
            $this->allowedAttributes[$tag] ?? []
        );

        if ($allowSafeInlineStyles) {
            $allowed[] = 'style';
        }

        $toRemove = [];
        foreach ($element->attributes as $attr) {
            $attrName = strtolower($attr->name);

            if (str_starts_with($attrName, 'on') || ! in_array($attrName, $allowed, true)) {
                $toRemove[] = $attr->name;

                continue;
            }

            if ($attrName === 'style') {
                $sanitizedStyle = $this->sanitizeInlineStyle($attr->value);
                if ($sanitizedStyle === '') {
                    $toRemove[] = $attr->name;
                } else {
                    $element->setAttribute('style', $sanitizedStyle);
                }

                continue;
            }

            if (in_array($attrName, ['href', 'src'], true)) {
                if (! $this->isSafeUrl($attr->value, allowDataImage: $tag === 'img' && $attrName === 'src')) {
                    $toRemove[] = $attr->name;
                }
            }

            if ($attrName === 'srcset' && ! $this->isSafeSrcset($attr->value)) {
                $toRemove[] = $attr->name;
            }
        }

        foreach ($toRemove as $name) {
            $element->removeAttribute($name);
        }

        if ($tag === 'a' && strtolower($element->getAttribute('target')) === '_blank') {
            $rel = trim($element->getAttribute('rel'));
            $tokens = array_filter(preg_split('/\s+/', strtolower($rel)) ?: []);
            foreach (['noopener', 'noreferrer'] as $required) {
                if (! in_array($required, $tokens, true)) {
                    $tokens[] = $required;
                }
            }
            $element->setAttribute('rel', implode(' ', $tokens));
        }
    }

    protected function isSafeUrl(string $url, bool $allowDataImage = false): bool
    {
        $normalized = preg_replace('/[\x00-\x20]+/', '', trim($url));
        if ($normalized === null || $normalized === '') {
            return true;
        }

        if (str_starts_with($normalized, '#') || str_starts_with($normalized, '/')) {
            return ! str_starts_with($normalized, '//') || preg_match('#^//[a-zA-Z0-9.-]+#', $normalized) === 1;
        }

        if (preg_match('/^([a-zA-Z][a-zA-Z0-9+.-]*):/', $normalized, $matches)) {
            $scheme = strtolower($matches[1]);
            if (in_array($scheme, ['http', 'https', 'mailto', 'tel'], true)) {
                return true;
            }

            if ($allowDataImage && $scheme === 'data') {
                return preg_match('#^data:image/(png|jpeg|jpg|gif|webp);base64,#i', $normalized) === 1;
            }

            return false;
        }

        // Relative URL without scheme
        return true;
    }

    protected function isSafeInlineStyle(string $style): bool
    {
        return $this->sanitizeInlineStyle($style) !== '';
    }

    protected function sanitizeInlineStyle(string $style): string
    {
        // Reject CSS escape sequences, comments, functional expressions, or control characters upfront
        if (preg_match('/[\\\\\x00-\x1F\x7F]|\/\*|\*\/|\(|\)|@import|expression|javascript|vbscript|behavior|-moz-binding/i', $style) === 1) {
            return '';
        }

        $safeDeclarations = [];

        foreach (explode(';', $style) as $declaration) {
            $declaration = trim($declaration);
            if ($declaration === '' || ! str_contains($declaration, ':')) {
                continue;
            }

            [$property, $value] = explode(':', $declaration, 2);
            $property = strtolower(trim($property));
            $value = trim($value);

            if ($value === '' || ! in_array($property, $this->allowedCssProperties, true)) {
                continue;
            }

            if ($property === 'display') {
                if (! in_array(strtolower($value), ['block', 'inline', 'inline-block', 'table', 'table-cell', 'table-row', 'none'], true)) {
                    continue;
                }
            } elseif (preg_match('/^[#a-zA-Z0-9.,%\s\'"+_-]+$/', $value) !== 1) {
                continue;
            }

            $safeDeclarations[] = "{$property}: {$value}";
        }

        return implode('; ', $safeDeclarations);
    }

    protected function isSafeSrcset(string $srcset): bool
    {
        foreach (explode(',', $srcset) as $candidate) {
            $parts = preg_split('/\s+/', trim($candidate));
            $url = $parts[0] ?? '';
            if ($url !== '' && ! $this->isSafeUrl($url)) {
                return false;
            }
        }

        return true;
    }
}
