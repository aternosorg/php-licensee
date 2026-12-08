<?php

namespace Aternos\Licensee\TextTransformer;

class StripHtmlCommentsTransformer extends RegexReplaceTransformer
{
    public function __construct()
    {
        // Matches HTML comments, also across lines, e.g. "<!-- generated file -->"
        parent::__construct("/<!--.*?-->/s");
    }
}
