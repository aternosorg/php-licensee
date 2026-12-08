<?php

namespace Tests;

use Aternos\Licensee\License\Text\LicenseText;
use Aternos\Licensee\Licensee;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ScrambledLicenseTextTest extends TestCase
{
    /**
     * @return string[][]
     */
    public static function licenseIdProvider(): array
    {
        return [
            'mit' => ['mit'],
            'gpl-3.0' => ['gpl-3.0'],
            'apache-2.0' => ['apache-2.0'],
        ];
    }

    /**
     * All words of a license in alphabetical order have the same word set as the license,
     * so they must not be detected as that license
     *
     * @param string $licenseId
     * @return void
     */
    #[DataProvider('licenseIdProvider')]
    public function testDoesNotMatchLicenseWordsInAlphabeticalOrder(string $licenseId): void
    {
        $licensee = new Licensee();
        $licenseText = $licensee->findLicenseById($licenseId)->getText();

        // Matches words like "and/or", "non-infringement" or "licensor's"
        preg_match_all('/(?:[\w\/-](?:\'s|(?<=s)\')?)+/', $licenseText->getNormalizedContent(), $matches);
        $words = $matches[0];
        sort($words);
        $scrambled = new LicenseText(implode(" ", $words), "LICENSE");

        $this->assertNull($licensee->findLicenseByContent($scrambled));
    }
}
