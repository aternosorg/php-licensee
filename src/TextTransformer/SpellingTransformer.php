<?php

namespace Aternos\Licensee\TextTransformer;

use Aternos\Licensee\Exception\RegExpException;
use Aternos\Licensee\Generated\Constants;

class SpellingTransformer extends TextTransformer
{
    /**
     * @inheritDoc
     */
    public function transform(string $text): string
    {
        foreach (Constants::EQUIVALENT_WORDS as $to => $from) {
            $phrasePatterns = [];
            foreach ($from as $phrase) {
                $phrasePatterns[] = $this->getPhrasePattern($phrase);
            }

            $pattern = "/\b(" . implode("|", $phrasePatterns) . ")\b/i";
            $text = RegExpException::handleNull(preg_replace($pattern, $to, $text));
        }
        return $text;
    }

    /**
     * Get a regex pattern for a word or phrase that also matches if the words of the phrase
     * are separated by line breaks, e.g. "copyright\nowner" for "copyright owner",
     * because line breaks are only replaced with spaces after this transformer
     *
     * @param string $phrase
     * @return string
     */
    protected function getPhrasePattern(string $phrase): string
    {
        $escapedWords = [];
        foreach (explode(" ", $phrase) as $word) {
            $escapedWords[] = preg_quote($word, "/");
        }
        return implode("\\s+", $escapedWords);
    }
}
