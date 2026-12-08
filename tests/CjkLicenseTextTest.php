<?php

namespace Tests;

use Aternos\Licensee\Generated\Spdx;
use Aternos\Licensee\License\License;
use Aternos\Licensee\License\Text\LicenseText;
use Aternos\Licensee\Licensee;
use Aternos\Licensee\Matcher\DiceMatcher;
use Aternos\Licensee\Matcher\ExactMatcher;
use PHPUnit\Framework\TestCase;

class CjkLicenseTextTest extends TestCase
{
    /**
     * Matches a line break between two Han characters, e.g. "许可\n证"
     */
    protected const string HAN_LINE_BREAK_PATTERN = '/(?<=\p{Han})\r?\n(?=\p{Han})/u';

    /**
     * Matches a single Han character, e.g. "许"
     */
    protected const string HAN_CHARACTER_PATTERN = '/\p{Han}/u';

    protected Licensee $licensee;
    protected License $mulan;

    protected function setUp(): void
    {
        $this->licensee = new Licensee();
        $this->mulan = $this->licensee->findLicenseById('mulanpsl-2.0');
    }

    /**
     * @return string
     */
    protected function getMulanContent(): string
    {
        return $this->mulan->getText()->getContent();
    }

    public function testMatchesBundledBilingualLicenseExactly(): void
    {
        $content = new LicenseText($this->getMulanContent(), 'LICENSE');

        $match = new ExactMatcher($content)->getMatch();
        $this->assertNotNull($match);
        $this->assertEquals(Spdx::MULANPSL_2_0, $match->getLicense()->getSpdxId());
    }

    public function testMatchesDespiteDifferentChineseLineWrapping(): void
    {
        $unwrapped = preg_replace(self::HAN_LINE_BREAK_PATTERN, '', $this->getMulanContent());
        $this->assertNotEquals($this->getMulanContent(), $unwrapped);

        $content = new LicenseText($unwrapped, 'LICENSE');
        $this->assertEquals($this->mulan->getText()->getNormalizedContent(), $content->getNormalizedContent());
        $this->assertEquals(Spdx::MULANPSL_2_0, $this->licensee->findLicenseByContent($content)?->getLicense()->getSpdxId());
    }

    public function testMatchesWithDifferentWrappingAndFilledInAttribution(): void
    {
        $unwrapped = preg_replace(self::HAN_LINE_BREAK_PATTERN, '', $this->getMulanContent());
        $filledIn = str_replace(
            ['[Year] [name of copyright holder]', '[Software Name]'],
            ['2026 ECOS Team <ecos-all@ict.ac.cn>', 'AnserCore'],
            $unwrapped
        );
        $content = new LicenseText($filledIn, 'LICENSE');

        $this->assertNull(new ExactMatcher($content)->getMatch());
        $match = new DiceMatcher($content)->getMatch();
        $this->assertNotNull($match);
        $this->assertEquals(Spdx::MULANPSL_2_0, $match->getLicense()->getSpdxId());
    }

    public function testRejectsLicenseWithEveryChineseCharacterReplaced(): void
    {
        $altered = preg_replace(self::HAN_CHARACTER_PATTERN, "\u{9F98}", $this->getMulanContent());
        $this->assertEquals(mb_strlen($this->getMulanContent()), mb_strlen($altered));

        $this->assertNull($this->licensee->findLicenseByContent(new LicenseText($altered, 'LICENSE')));
    }

    public function testRejectsLicenseWithChineseCharactersRemoved(): void
    {
        $incomplete = preg_replace(self::HAN_CHARACTER_PATTERN, '', $this->getMulanContent());

        $this->assertNull($this->licensee->findLicenseByContent(new LicenseText($incomplete, 'LICENSE')));
    }

    public function testDoesNotMatchReorderedChineseCharactersExactly(): void
    {
        preg_match_all(self::HAN_CHARACTER_PATTERN, $this->getMulanContent(), $matches);
        $characters = $matches[0];
        $reordered = preg_replace_callback(
            self::HAN_CHARACTER_PATTERN,
            function () use (&$characters): string {
                return array_pop($characters);
            },
            $this->getMulanContent()
        );
        $content = new LicenseText($reordered, 'LICENSE');

        $licenseWords = $this->mulan->getText()->getWordSet();
        $reorderedWords = $content->getWordSet();
        sort($licenseWords);
        sort($reorderedWords);
        $this->assertSame($licenseWords, $reorderedWords);
        $this->assertNull(new ExactMatcher($content)->getMatch());
    }
}
