<?php

namespace App\Support;

/** Small rich-text vocabulary, no attributes, URLs, executable nodes or third-party HTML. */
class LessonHtml
{
    public static function clean(?string $html): string
    {
        $doc = new \DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"><body>'.($html ?? '').'</body>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $render = function ($node) use (&$render): string {
            if ($node instanceof \DOMText) {
                return htmlspecialchars($node->textContent, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            }
            if (! $node instanceof \DOMElement) {
                return '';
            }
            $tag = strtolower($node->tagName);
            if (in_array($tag, ['script', 'style', 'iframe', 'object', 'svg', 'math', 'template'], true)) {
                return '';
            }
            $inner = '';
            foreach ($node->childNodes as $child) {
                $inner .= $render($child);
            }
            if ($tag === 'br') {
                return '<br>';
            }

            return in_array($tag, ['p', 'div', 'strong', 'em', 'b', 'i', 'ul', 'ol', 'li', 'h2', 'h3', 'blockquote'], true)
                ? "<{$tag}>{$inner}</{$tag}>" : $inner;
        };

        return $render($doc->getElementsByTagName('body')->item(0));
    }
}
