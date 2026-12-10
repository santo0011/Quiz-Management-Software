<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMText;
use DOMXPath;

/** Display helpers for rich content that may be processed by MathJax. */
class MathContent
{
    public static function sanitizeForDisplay(?string $html): string
    {
        return self::protectCurrencyDollars(HtmlSanitizer::sanitize($html));
    }

    /**
     * Wrap literal currency signs so MathJax never treats two prices in prose
     * as the start and end of one inline equation.
     */
    public static function protectCurrencyDollars(string $html): string
    {
        if (! str_contains($html, '$')) {
            return $html;
        }

        $document = new DOMDocument;
        libxml_use_internal_errors(true);
        $document->loadHTML(
            '<?xml encoding="utf-8"?><div id="__math_content_root__">'.$html.'</div>',
            LIBXML_NOERROR | LIBXML_NOWARNING,
        );
        libxml_clear_errors();

        $root = (new DOMXPath($document))->query('//*[@id="__math_content_root__"]')->item(0);
        if (! $root instanceof DOMElement) {
            return $html;
        }

        $textNodes = [];
        foreach ((new DOMXPath($document))->query('.//text()', $root) as $node) {
            if ($node instanceof DOMText && str_contains($node->data, '$')) {
                $textNodes[] = $node;
            }
        }

        foreach ($textNodes as $textNode) {
            preg_match_all('/(?<!\\\\)\$/u', $textNode->data, $matches, PREG_OFFSET_CAPTURE);
            if ($matches[0] === []) {
                continue;
            }

            $cursor = 0;
            foreach ($matches[0] as [$dollar, $offset]) {
                if ($offset > $cursor) {
                    $textNode->parentNode?->insertBefore($document->createTextNode(substr($textNode->data, $cursor, $offset - $cursor)), $textNode);
                }

                $literalDollar = $document->createElement('span', '$');
                $literalDollar->setAttribute('class', 'tex2jax_ignore');
                $textNode->parentNode?->insertBefore($literalDollar, $textNode);
                $cursor = $offset + strlen($dollar);
            }

            if ($cursor < strlen($textNode->data)) {
                $textNode->parentNode?->insertBefore($document->createTextNode(substr($textNode->data, $cursor)), $textNode);
            }
            $textNode->parentNode?->removeChild($textNode);
        }

        $output = '';
        foreach (iterator_to_array($root->childNodes) as $child) {
            $output .= $document->saveHTML($child);
        }

        return $output;
    }
}
