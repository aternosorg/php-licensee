<?php

namespace Tests;

use Aternos\Licensee\TextTransformer\SpellingTransformer;
use PHPUnit\Framework\TestCase;

class SpellingTransformerTest extends TestCase
{
    public function testBritishAndAmericanSpellingOfWilfulAreEquivalent(): void
    {
        $transformer = new SpellingTransformer();

        $this->assertEquals(
            $transformer->transform("in the cases of wilful misconduct"),
            $transformer->transform("in the cases of willful misconduct")
        );
    }
}
