<?php

namespace Aternos\Licensee\Matcher;

use Aternos\Licensee\Exception\RegExpException;
use Aternos\Licensee\License\License;
use Aternos\Licensee\License\Text\LicenseText;

abstract class Matcher
{
    public const float CONFIDENCE_THRESHOLD = 98.0;

    /**
     * @param LicenseText $content
     */
    public function __construct(
        protected LicenseText $content
    )
    {
    }

    /**
     * @return License[]
     */
    protected function getPotentialMatches(): array
    {
        return License::getAll();
    }

    /**
     * @param License $license
     * @return float
     * @throws RegExpException
     */
    abstract protected function match(License $license): float;

    /**
     * @return MatcherResult[]
     * @throws RegExpException
     */
    public function getAllMatches(): array
    {
        $result = [];
        foreach ($this->getPotentialMatches() as $license) {
            $result[] = new MatcherResult($license, $this->match($license));
        }

        usort($result, function (MatcherResult $a, MatcherResult $b) {
            return $b->getConfidence() <=> $a->getConfidence();
        });

        return $result;
    }

    /**
     * @param float $confidenceThreshold
     * @return MatcherResult|null
     * @throws RegExpException
     */
    public function getMatch(float $confidenceThreshold = self::CONFIDENCE_THRESHOLD): ?MatcherResult
    {
        foreach ($this->getAllMatches() as $match) {
            if ($match->getConfidence() < $confidenceThreshold) {
                return null;
            }

            if ($this->isAcceptedMatch($match, $confidenceThreshold)) {
                return $match;
            }
        }

        return null;
    }

    /**
     * Check whether a result that reaches the confidence threshold should be returned as a match
     *
     * @param MatcherResult $result
     * @param float $confidenceThreshold
     * @return bool
     * @throws RegExpException
     */
    protected function isAcceptedMatch(MatcherResult $result, float $confidenceThreshold): bool
    {
        return true;
    }
}
