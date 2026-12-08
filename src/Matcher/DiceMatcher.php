<?php

namespace Aternos\Licensee\Matcher;

use Aternos\Licensee\License\License;

class DiceMatcher extends Matcher
{
    /**
     * @inheritDoc
     */
    protected function getPotentialMatches(): array
    {
        $result = [];
        foreach (parent::getPotentialMatches() as $license) {
            if ($license->isCreativeCommons() && $this->content->hasPotentialCCFalsePositives()) {
                continue;
            }
            $result[] = $license;
        }
        return $result;
    }

    /**
     * @inheritDoc
     */
    protected function match(License $license): float
    {
        return $license->getText()->getSimilarity($this->content);
    }

    /**
     * The similarity of the word sets ignores the order of the words, so a text that contains
     * all words of a license in a different order would match it.
     * The bigram similarity catches this: real license texts score above 90, scrambled ones close to 0.
     *
     * @inheritDoc
     */
    protected function isAcceptedMatch(MatcherResult $result, float $confidenceThreshold): bool
    {
        $minimumBigramSimilarity = $confidenceThreshold / 2;
        return $result->getLicense()->getText()->getBigramSimilarity($this->content) >= $minimumBigramSimilarity;
    }
}
