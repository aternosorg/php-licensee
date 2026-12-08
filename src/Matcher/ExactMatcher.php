<?php

namespace Aternos\Licensee\Matcher;

use Aternos\Licensee\License\License;

class ExactMatcher extends Matcher
{

    /**
     * @inheritDoc
     */
    protected function match(License $license): float
    {
        if ($license->getText()->getNormalizedContent() === $this->content->getNormalizedContent()) {
            return 100;
        } else {
            return 0;
        }
    }
}
