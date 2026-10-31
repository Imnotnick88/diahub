<?php

namespace App\Support;

use Illuminate\Support\HtmlString;

/** Renders the assistant's answer as a small, fixed set of HTML. */
class AssistantMarkdown
{
    /** Convert an answer to HTML. */
    public static function render(?string $markdown): HtmlString
    {
        return new HtmlString(self::toHtml((string) $markdown));
    }

    /** The conversion itself, kept free of Laravel so it can be tested. */
    public static function toHtml(string $markdown): string
    {
        // Escape FIRST. Every pattern below runs against escaped text.
        $safe = htmlspecialchars($markdown, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        $safe = str_replace(["\r\n", "\r"], "\n", $safe);

        $html = '';
        $listType = null;      // 'ul' or 'ol' while a list is open
        $paragraph = [];

        $closeParagraph = function () use (&$paragraph, &$html): void {
            if ($paragraph === []) {
                return;
            }

            $html .= '<p>'.implode('<br>', $paragraph).'</p>';
            $paragraph = [];
        };

        $closeList = function () use (&$listType, &$html): void {
            if ($listType === null) {
                return;
            }

            $html .= '</'.$listType.'>';
            $listType = null;
        };

        foreach (explode("\n", $safe) as $line) {
            $trimmed = trim($line);

            if ($trimmed === '') {
                $closeParagraph();
                $closeList();

                continue;
            }

            // Headings become bold lines, as the answer card already has a heading.
            if (preg_match('/^#{1,6}\s+(.*)$/', $trimmed, $m) === 1) {
                $closeParagraph();
                $closeList();
                $html .= '<p class="assistant-heading">'.self::inline($m[1]).'</p>';

                continue;
            }

            if (preg_match('/^[-*+]\s+(.*)$/', $trimmed, $m) === 1) {
                $closeParagraph();

                if ($listType !== 'ul') {
                    $closeList();
                    $html .= '<ul>';
                    $listType = 'ul';
                }

                $html .= '<li>'.self::inline($m[1]).'</li>';

                continue;
            }

            if (preg_match('/^\d{1,3}[.)]\s+(.*)$/', $trimmed, $m) === 1) {
                $closeParagraph();

                if ($listType !== 'ol') {
                    $closeList();
                    $html .= '<ol>';
                    $listType = 'ol';
                }

                $html .= '<li>'.self::inline($m[1]).'</li>';

                continue;
            }

            $closeList();
            $paragraph[] = self::inline($trimmed);
        }

        $closeParagraph();
        $closeList();

        return $html;
    }

    /** Bold, italic and inline code within one line of already-escaped text. */
    private static function inline(string $escaped): string
    {
        // Code first, so that an asterisk inside `code` is left alone.
        $out = preg_replace('/`([^`]+)`/', '<code>$1</code>', $escaped) ?? $escaped;

        $out = preg_replace('/\*\*([^*]+)\*\*/', '<strong>$1</strong>', $out) ?? $out;
        $out = preg_replace('/(?<!\*)\*([^*\n]+)\*(?!\*)/', '<em>$1</em>', $out) ?? $out;

        return $out;
    }
}
