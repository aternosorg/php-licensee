<?php

namespace Aternos\Licensee\TextTransformer;

/**
 * Chinese and Japanese text has no spaces between words, so a line break inside it
 * must be removed instead of being turned into a space like in other languages
 */
class JoinCjkLinesTransformer extends RegexReplaceTransformer
{
    /**
     * Matches a single Han, Hiragana or Katakana character or the Katakana prolonged sound mark, e.g. "许" or "ー"
     */
    public const string CJK_CHARACTER = '[\p{Han}\p{Hiragana}\p{Katakana}\x{30FC}]';

    /**
     * Matches CJK punctuation (e.g. "。"), fullwidth forms (e.g. "，"), curly quotes
     * and the straight quote that QuoteTransformer replaces them with
     */
    protected const string CJK_PUNCTUATION = '[\'\x{3001}-\x{303F}\x{FF01}-\x{FF60}\x{2018}-\x{201D}]';

    public function __construct()
    {
        $boundary = '(?:' . static::CJK_CHARACTER . '|' . static::CJK_PUNCTUATION . ')';

        // Matches the line break and its surrounding spaces in "许可\n  证", but not in "license\n证"
        parent::__construct('/(?<=' . $boundary . ')[ \t]*\r?\n[ \t]*(?=' . $boundary . ')/u', '');
    }
}
