<?php

namespace Tests;

use Aternos\Licensee\License\Text\LicenseText;
use PHPUnit\Framework\TestCase;

class StripCopyrightTest extends TestCase
{
    public function testStripsIndentedCopyrightContinuationLines(): void
    {
        $content = new LicenseText(
            "Copyright (c) 2015 iXsystems, Inc.\n" .
            "              2015-2017 Jakub Klama\n" .
            "              2015-2019 William Grzybowski\n" .
            "Foo",
            "LICENSE"
        );

        $this->assertEquals("foo", $content->getNormalizedContent());
    }

    public function testStripsMultiLineCopyrightHolderFollowedByAllRightsReserved(): void
    {
        $content = new LicenseText(
            "Copyright (c) 2020 by Corporation Name and\n" .
            "its Subsidiaries (see AUTHORS).\n" .
            "All rights reserved.\n\n" .
            "Foo",
            "LICENSE"
        );

        $this->assertEquals("foo", $content->getNormalizedContent());
    }

    public function testKeepsAmbiguousContinuationWithoutAllRightsReserved(): void
    {
        $content = new LicenseText(
            "Copyright (c) 2020 by Corporation Name and\n" .
            "its Subsidiaries (see AUTHORS).\n\n" .
            "Foo",
            "LICENSE"
        );

        $this->assertStringContainsString("subsidiaries", $content->getNormalizedContent());
        $this->assertStringNotContainsString("corporation name", $content->getNormalizedContent());
    }
}
