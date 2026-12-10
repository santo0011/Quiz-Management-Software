<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMXPath;

/**
 * Answer options come in two stored formats: legacy plain text (everything
 * saved before the rich option editor, rendered escaped) and sanitized
 * CKEditor HTML, which always starts with one of CKEditor's block elements.
 * Telling them apart at read time keeps every existing option displaying
 * exactly as before without rewriting stored data.
 */
class OptionContent
{
    // ~2 MB of image after base64 encoding (the editor rejects larger files),
    // with room for the surrounding markup.
    public const MAX_LENGTH = 3_000_000;

    private const HTML_PATTERN = '/^\s*<(p|figure|ul|ol|table|blockquote|h[2-4]|pre)[\s>]/i';

    // Options render inside the student's clickable answer button, where a
    // link would navigate away mid-exam.
    private const EXCLUDED_TAGS = ['a'];

    public static function isHtml(?string $value): bool
    {
        return preg_match(self::HTML_PATTERN, (string) $value) === 1;
    }

    /**
     * Prepares submitted option input for storage: rich HTML is sanitized,
     * and HTML with no visible content collapses to '' so `required` rejects
     * it. Plain text (the no-JavaScript fallback) is stored as-is.
     */
    public static function normalize(mixed $value): string
    {
        $value = trim((string) $value);

        if (! self::isHtml($value)) {
            return $value;
        }

        $clean = HtmlSanitizer::sanitize($value, self::EXCLUDED_TAGS);

        if (self::isBlank($clean)) {
            return '';
        }

        if (! self::isHtml($clean)) {
            $clean = '<p>'.$clean.'</p>';
        }

        // Store plain answer content as a single paragraph. This prevents
        // separate CKEditor paragraphs from reappearing as separate rows in
        // every place the option is rendered.
        return self::mergeParagraphs($clean);
    }

    public static function isBlank(?string $value): bool
    {
        $value = (string) $value;

        if (! self::isHtml($value)) {
            return trim($value) === '';
        }

        if (stripos($value, '<img') !== false) {
            return false;
        }

        $text = html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(str_replace("\u{00A0}", ' ', $text)) === '';
    }

    public static function toHtml(?string $value): string
    {
        if (! self::isHtml($value)) {
            $plainText = self::inlineMathDelimiters((string) $value);
            $plainText = preg_replace('/\s*\R\s*/u', ' ', $plainText) ?? $plainText;

            return MathContent::protectCurrencyDollars(e($plainText));
        }

        $html = HtmlSanitizer::sanitize($value, self::EXCLUDED_TAGS);

        // MCQ choices are displayed as one continuous line. Editors may save
        // each inserted equation in its own paragraph and may use display-math
        // delimiters; merge paragraph-only content and make those equations
        // inline before every option preview is rendered.
        $html = self::inlineMathDelimiters($html);

        return MathContent::protectCurrencyDollars(self::markInlineMathImages(self::mergeParagraphs($html)));
    }

    /**
     * MathJax clipboard HTML can arrive as small bitmap images instead of
     * LaTeX. Keep fraction-sized images inline with punctuation and text.
     */
    private static function markInlineMathImages(string $html): string
    {
        if (! str_contains($html, '<img')) {
            return $html;
        }

        $document = new DOMDocument;
        libxml_use_internal_errors(true);
        $document->loadHTML(
            '<?xml encoding="utf-8"?><div id="__option_root__">'.$html.'</div>',
            LIBXML_NOERROR | LIBXML_NOWARNING,
        );
        libxml_clear_errors();

        $root = (new DOMXPath($document))->query('//*[@id="__option_root__"]')->item(0);
        if (! $root instanceof DOMElement) {
            return $html;
        }

        foreach ((new DOMXPath($document))->query('.//img', $root) as $image) {
            if (! $image instanceof DOMElement) {
                continue;
            }

            $width = (int) $image->getAttribute('width');
            $height = (int) $image->getAttribute('height');
            if ($width < 1 || $height < 1 || $width > 64 || $height > 80 || $height <= $width) {
                continue;
            }

            $classes = preg_split('/\\s+/', trim($image->getAttribute('class'))) ?: [];
            $classes[] = 'option-inline-math-image';
            $image->setAttribute('class', implode(' ', array_unique(array_filter($classes))));
        }

        $output = '';
        foreach (iterator_to_array($root->childNodes) as $child) {
            $output .= $document->saveHTML($child);
        }

        return $output;
    }

    private static function inlineMathDelimiters(string $content): string
    {
        $content = preg_replace_callback(
            '/\\\\\[([\s\S]*?)\\\\\]/',
            static fn (array $match): string => '\\('.$match[1].'\\)',
            $content,
        ) ?? $content;

        return preg_replace_callback(
            '/\$\$([\s\S]*?)\$\$/',
            static fn (array $match): string => '\\('.$match[1].'\\)',
            $content,
        ) ?? $content;
    }

    private static function mergeParagraphs(string $html): string
    {
        if (! preg_match('/<\/(?:p|div)>/i', $html)) {
            return $html;
        }

        $document = new DOMDocument;
        libxml_use_internal_errors(true);
        $document->loadHTML(
            '<?xml encoding="utf-8"?><div id="__option_root__">'.$html.'</div>',
            LIBXML_NOERROR | LIBXML_NOWARNING,
        );
        libxml_clear_errors();

        $root = (new DOMXPath($document))->query('//*[@id="__option_root__"]')->item(0);

        if (! $root instanceof DOMElement) {
            return $html;
        }

        $paragraphs = [];
        foreach ($root->childNodes as $child) {
            if ($child instanceof DOMElement) {
                $paragraphs[] = $child;
            } elseif (trim($child->textContent) !== '') {
                return $html;
            }
        }

        if (count($paragraphs) < 2 || array_filter(
            $paragraphs,
            static fn (DOMElement $paragraph): bool => ! in_array(strtolower($paragraph->tagName), ['p', 'div'], true),
        )) {
            return $html;
        }

        $first = array_shift($paragraphs);
        foreach ($paragraphs as $paragraph) {
            $first->appendChild($document->createTextNode(' '));
            while ($paragraph->firstChild) {
                $first->appendChild($paragraph->firstChild);
            }
            $paragraph->parentNode?->removeChild($paragraph);
        }

        $output = '';
        foreach (iterator_to_array($root->childNodes) as $child) {
            $output .= $document->saveHTML($child);
        }

        return trim($output);
    }
}
