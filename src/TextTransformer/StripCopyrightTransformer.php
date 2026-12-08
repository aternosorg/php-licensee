<?php

namespace Aternos\Licensee\TextTransformer;

use Aternos\Licensee\Exception\RegExpException;

class StripCopyrightTransformer extends TextTransformer
{
    /**
     * Matches a copyright notice at the start of the text, e.g. "Copyright (c) 2015 iXsystems, Inc.",
     * including indented continuation lines that start with a year, e.g. "              2015-2017 Jakub Klama",
     * and an optional "with Reserved Font Name" line,
     * or "All rights reserved." at the start of the text
     */
    const string PATTERN = '/\A\s*[_*\-\s]*(copyright|\(c\)|\xA9|\xC2\xA9).*(\n[ \t]+\d{4}.*)*(\n[_*\-\s]*with Reserved Font Name.*)?|\A\s*all rights reserved\.?$/im';

    /**
     * Matches the first paragraph of the text, i.e. everything before the first empty line
     */
    const string FIRST_PARAGRAPH_PATTERN = '/\A.*?(?=\n\n)/s';

    /**
     * Matches "all rights reserved" anywhere in the text
     */
    const string ALL_RIGHTS_RESERVED_PATTERN = '/all rights reserved/i';

    /**
     * @inheritDoc
     */
    public function transform(string $text): string
    {
        $text = $this->stripCopyrightParagraph($text);

        while (RegExpException::handleFalse(preg_match(static::PATTERN, $text))) {
            $text = RegExpException::handleNull(preg_replace(static::PATTERN, ' ', $text));
        }
        return $text;
    }

    /**
     * Strip the first paragraph if it is a copyright notice that ends with "All rights reserved.",
     * because the name of the copyright holder can wrap to the next line, e.g.
     * "Copyright (c) 2020 by Corporation Name and\nits Subsidiaries.\nAll rights reserved."
     *
     * Without "All rights reserved." the following lines could already be the license text, so they are kept.
     *
     * @param string $text
     * @return string
     * @throws RegExpException
     */
    protected function stripCopyrightParagraph(string $text): string
    {
        if (!RegExpException::handleFalse(preg_match(static::FIRST_PARAGRAPH_PATTERN, $text, $matches))) {
            return $text;
        }

        $firstParagraph = $matches[0];
        if (!RegExpException::handleFalse(preg_match(static::PATTERN, $firstParagraph))
            || !RegExpException::handleFalse(preg_match(static::ALL_RIGHTS_RESERVED_PATTERN, $firstParagraph))) {
            return $text;
        }

        return RegExpException::handleNull(preg_replace(static::FIRST_PARAGRAPH_PATTERN, ' ', $text));
    }
}
