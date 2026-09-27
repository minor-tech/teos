<?php

// app/Support/LessonNotes/LessonNoteHtml.php

namespace App\Support\LessonNotes;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Lesson notes as HTML: built by TEOS from the AI's structured answer (every text escaped), and cleaned when the
 * teacher saves an edit, keeping only simple formatting (paragraphs, headings, lists, bold, italic, underline, line
 * breaks). No attributes, links, images, scripts or styles survive.
 */
final class LessonNoteHtml
{
    private const ALLOWED = ['p', 'h2', 'h3', 'ul', 'ol', 'li', 'strong', 'b', 'em', 'i', 'u', 'br', 'blockquote'];

    public const MAX_LENGTH = 100000;

    /**
     * @param  array<string, mixed>  $answer  title, sections[{heading, points[], from_material}], examples[], activities[], questions[{question, answer}]
     */
    public static function fromAi(array $answer): string
    {
        $html = '';
        $list = fn (array $items, string $tag = 'ul') => $items === [] ? '' : "<{$tag}>".implode('', array_map(fn ($item) => '<li>'.e(trim((string) $item)).'</li>', $items))."</{$tag}>";

        if (trim((string) ($answer['introduction'] ?? '')) !== '') {
            $html .= '<p>'.e(trim((string) $answer['introduction'])).'</p>';
        }

        foreach ((array) ($answer['sections'] ?? []) as $section) {
            $heading = trim((string) ($section['heading'] ?? ''));
            if ($heading !== '') {
                $html .= '<h2>'.e($heading).'</h2>';
            }
            if ($section['from_material'] ?? false) {
                $html .= '<p><em>'.e(__('lesson_notes.from_material_mark')).'</em></p>';
            }
            foreach ((array) ($section['paragraphs'] ?? []) as $paragraph) {
                if (trim((string) $paragraph) !== '') {
                    $html .= '<p>'.e(trim((string) $paragraph)).'</p>';
                }
            }
            $html .= $list(array_values(array_filter((array) ($section['points'] ?? []), fn ($point) => trim((string) $point) !== '')));
        }

        foreach (['examples', 'activities'] as $key) {
            $items = array_values(array_filter((array) ($answer[$key] ?? []), fn ($item) => trim((string) $item) !== ''));
            if ($items !== []) {
                $html .= '<h2>'.e(__('lesson_notes.sections.'.$key)).'</h2>'.$list($items);
            }
        }

        $questions = array_values(array_filter((array) ($answer['questions'] ?? []), fn ($item) => trim((string) ($item['question'] ?? '')) !== ''));
        if ($questions !== []) {
            $html .= '<h2>'.e(__('lesson_notes.sections.questions')).'</h2><ol>';
            foreach ($questions as $item) {
                $html .= '<li>'.e(trim((string) $item['question']));
                if (trim((string) ($item['answer'] ?? '')) !== '') {
                    $html .= '<br><strong>'.e(__('lesson_notes.answer')).'</strong> '.e(trim((string) $item['answer']));
                }
                $html .= '</li>';
            }
            $html .= '</ol>';
        }

        return $html;
    }

    /**
     * Keeps only the allowed tags, without attributes; everything else is unwrapped to its text.
     */
    public static function clean(string $html): string
    {
        $html = mb_substr($html, 0, self::MAX_LENGTH);
        if (trim(strip_tags($html)) === '') {
            return '';
        }

        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8"><div id="teos-root">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $document->getElementById('teos-root');
        if ($root === null) {
            return e(strip_tags($html));
        }

        $out = '';
        foreach (iterator_to_array($root->childNodes) as $child) {
            $out .= self::node($child);
        }

        return trim($out);
    }

    private static function node(DOMNode $node): string
    {
        if ($node->nodeType === XML_TEXT_NODE) {
            return e((string) $node->nodeValue);
        }

        if (! $node instanceof DOMElement) {
            return '';
        }

        $tag = strtolower($node->tagName);
        if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'template', 'head', 'title'], true)) {
            return '';
        }

        $inner = '';
        foreach (iterator_to_array($node->childNodes) as $child) {
            $inner .= self::node($child);
        }

        // The editor makes <div> lines and <h1>; keep them as paragraphs and headings.
        $tag = match ($tag) {
            'div' => 'p',
            'h1' => 'h2',
            'h4', 'h5', 'h6' => 'h3',
            default => $tag,
        };

        if (! in_array($tag, self::ALLOWED, true)) {
            return $inner;
        }

        return $tag === 'br' ? '<br>' : "<{$tag}>{$inner}</{$tag}>";
    }
}
