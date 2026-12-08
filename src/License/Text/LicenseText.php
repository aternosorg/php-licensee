<?php

namespace Aternos\Licensee\License\Text;

use Aternos\Licensee\Exception\RegExpException;
use Aternos\Licensee\Generated\Field;
use Aternos\Licensee\TextTransformer\AmpersandsTransformer;
use Aternos\Licensee\TextTransformer\BordersTransformer;
use Aternos\Licensee\TextTransformer\BulletTransformer;
use Aternos\Licensee\TextTransformer\DashTransformer;
use Aternos\Licensee\TextTransformer\GenericStripTitleTransformer;
use Aternos\Licensee\TextTransformer\HtmlTransformer;
use Aternos\Licensee\TextTransformer\HttpsTransformer;
use Aternos\Licensee\TextTransformer\HyphenatedTransformer;
use Aternos\Licensee\TextTransformer\JoinCjkLinesTransformer;
use Aternos\Licensee\TextTransformer\ListTransformer;
use Aternos\Licensee\TextTransformer\LowercaseTransformer;
use Aternos\Licensee\TextTransformer\QuoteTransformer;
use Aternos\Licensee\TextTransformer\SpanMarkupTransformer;
use Aternos\Licensee\TextTransformer\SpellingTransformer;
use Aternos\Licensee\TextTransformer\StripBlockMarkupTransformer;
use Aternos\Licensee\TextTransformer\StripBomTransformer;
use Aternos\Licensee\TextTransformer\StripCC0OptionalTransformer;
use Aternos\Licensee\TextTransformer\StripCCOptionalTransformer;
use Aternos\Licensee\TextTransformer\StripCommentsTransformer;
use Aternos\Licensee\TextTransformer\StripCopyrightTransformer;
use Aternos\Licensee\TextTransformer\StripDevelopedByTransformer;
use Aternos\Licensee\TextTransformer\StripEndOfTermsTransformer;
use Aternos\Licensee\TextTransformer\StripHrsTransformer;
use Aternos\Licensee\TextTransformer\StripHtmlCommentsTransformer;
use Aternos\Licensee\TextTransformer\StripLinkMarkupTransformer;
use Aternos\Licensee\TextTransformer\StripMarkdownHeadings;
use Aternos\Licensee\TextTransformer\StripMitOptionalTransformer;
use Aternos\Licensee\TextTransformer\StripUnlicenseOptionalTransformer;
use Aternos\Licensee\TextTransformer\StripUrlTransformer;
use Aternos\Licensee\TextTransformer\StripVersionTransformer;
use Aternos\Licensee\TextTransformer\StripWhitespaceTransformer;
use Aternos\Licensee\TextTransformer\TextTransformer;

class LicenseText
{
    /**
     * @var TextTransformer[]
     */
    protected array $transformers;
    protected ?string $normalizedContent = null;
    protected ?array $words = null;
    protected ?array $wordSet = null;
    protected ?array $bigrams = null;
    protected ?array $normalizedFields = null;
    protected ?array $uniqueNormalizedFields = null;
    protected ?bool $potentialCCFalsePositives = null;

    /**
     * @param string $content
     * @param string $filename
     */
    public function __construct(
        protected string $content,
        protected string $filename
    )
    {
        $titleTransformer = new GenericStripTitleTransformer();
        $versionTransformer = new StripVersionTransformer();

        $this->transformers = [
            new StripHtmlCommentsTransformer(),
            new StripHrsTransformer(),
            new StripCommentsTransformer(),
            new StripMarkdownHeadings(),
            new StripLinkMarkupTransformer(),
            $titleTransformer,
            $versionTransformer,
            new LowercaseTransformer(),
            new ListTransformer(),
            new HttpsTransformer(),
            new AmpersandsTransformer(),
            new DashTransformer(),
            new QuoteTransformer(),
            new HyphenatedTransformer(),
            new SpellingTransformer(),
            new SpanMarkupTransformer(),
            new BulletTransformer(),
            new StripBomTransformer(),
            new StripCCOptionalTransformer(),
            new StripCC0OptionalTransformer(),
            new StripUnlicenseOptionalTransformer(),
            new BordersTransformer(),
            $titleTransformer,
            $versionTransformer,
            new StripUrlTransformer(),
            new StripCopyrightTransformer(),
            $titleTransformer,
            new StripBlockMarkupTransformer(),
            new StripDevelopedByTransformer(),
            new StripEndOfTermsTransformer(),
            new JoinCjkLinesTransformer(),
            new StripWhitespaceTransformer(),
            new StripMitOptionalTransformer()
        ];

        if (str_ends_with(strtolower($this->filename), ".html")) {
            array_unshift($this->transformers, new HtmlTransformer());
        }
    }

    /**
     * @return string
     * @throws RegExpException
     */
    public function getNormalizedContent(): string
    {
        if ($this->normalizedContent === null) {
            $this->normalizedContent = mb_convert_encoding($this->content, 'utf8');
            foreach ($this->transformers as $transformer) {
                $this->normalizedContent = $transformer->transform($this->normalizedContent);
                $this->normalizedContent = RegExpException::handleNull(preg_replace("# +#", " ", $this->normalizedContent));
                $this->normalizedContent = trim($this->normalizedContent);
            }
        }
        return $this->normalizedContent;
    }

    /**
     * @return int
     * @throws RegExpException
     */
    public function getNormalizedLength(): int
    {
        return strlen($this->getNormalizedContent());
    }

    /**
     * Get all words of the normalized content in their original order
     *
     * @return string[] - Words like "and/or", "non-infringement" or "licensor's", including duplicates
     * @throws RegExpException
     */
    public function getWords(): array
    {
        if ($this->words === null) {
            $matches = [];
            RegExpException::handleFalse(preg_match_all(static::getWordPattern(), $this->getNormalizedContent(), $matches));
            $this->words = $matches[0];
        }
        return $this->words;
    }

    /**
     * @return string[] - Unique words of the normalized content
     * @throws RegExpException
     */
    public function getWordSet(): array
    {
        if ($this->wordSet === null) {
            $this->wordSet = array_unique($this->getWords());
        }
        return $this->wordSet;
    }

    /**
     * Get the pattern that matches a single word.
     * Each CJK character counts as a word, because Chinese and Japanese text has no spaces between words.
     * Other words consist of word characters, slashes and hyphens, optionally followed by a possessive "'s" or "s'",
     * e.g. "and/or", "non-infringement", "licensor's" or "许"
     *
     * @return string
     */
    protected static function getWordPattern(): string
    {
        $cjkCharacter = JoinCjkLinesTransformer::CJK_CHARACTER;
        return "/{$cjkCharacter}|(?:(?!{$cjkCharacter})[\\w\\/-](?:'s|(?<=s)')?)+/u";
    }

    /**
     * Get all unique pairs of consecutive words.
     * Unlike the word set, they depend on the order of the words.
     *
     * @return string[] - Pairs of words separated by a space, e.g. "permission is"
     * @throws RegExpException
     */
    public function getBigrams(): array
    {
        if ($this->bigrams === null) {
            $words = $this->getWords();
            $bigrams = [];
            for ($i = 1; $i < count($words); $i++) {
                $bigrams[] = $words[$i - 1] . " " . $words[$i];
            }
            $this->bigrams = array_unique($bigrams);
        }
        return $this->bigrams;
    }

    /**
     * @return string[]
     * @throws RegExpException
     */
    public function getFieldlessWordSet(): array
    {
        return array_diff($this->getWordSet(), $this->getUniqueNormalizedFields());
    }

    /**
     * @param LicenseText $other
     * @return float
     * @throws RegExpException
     */
    public function getSimilarity(LicenseText $other): float
    {
        $wordSet = $this->getFieldlessWordSet();
        $overlap = count(array_intersect($wordSet, $other->getWordSet()));
        $total = count($wordSet) + count($other->getWordSet()) - count($this->getUniqueNormalizedFields());
        return ($overlap * 200.0) / ($total + intdiv($this->getVariationAdjustedLengthDelta($other), 4));
    }

    /**
     * Get the Dice-Sørensen coefficient of the bigrams of both texts (0-100).
     * Unlike getSimilarity(), this is low for texts that contain the same words in a different order.
     *
     * @param LicenseText $other
     * @return float
     * @throws RegExpException
     */
    public function getBigramSimilarity(LicenseText $other): float
    {
        $total = count($this->getBigrams()) + count($other->getBigrams());
        if ($total === 0) {
            return 0.0;
        }

        $overlap = count(array_intersect($this->getBigrams(), $other->getBigrams()));
        return ($overlap * 200.0) / $total;
    }

    /**
     * @param LicenseText $other
     * @return int
     * @throws RegExpException
     */
    protected function getLengthDelta(LicenseText $other): int
    {
        return abs($this->getNormalizedLength() - $other->getNormalizedLength());
    }

    /**
     * @param LicenseText $other
     * @return int
     * @throws RegExpException
     */
    protected function getVariationAdjustedLengthDelta(LicenseText $other): int
    {
        return $this->getLengthDelta($other);
    }

    /**
     * @return string[]
     * @throws RegExpException
     */
    public function getNormalizedFields(): array
    {
        if ($this->normalizedFields !== null) {
            return $this->normalizedFields;
        }
        RegExpException::handleFalse(preg_match_all(Field::getKeyRegex(), $this->getNormalizedContent(), $matches));
        return $this->normalizedFields = array_values($matches[1]);
    }

    /**
     * @return string[]
     * @throws RegExpException
     */
    public function getUniqueNormalizedFields(): array
    {
        if ($this->uniqueNormalizedFields !== null) {
            return $this->uniqueNormalizedFields;
        }
        return $this->uniqueNormalizedFields = array_unique($this->getNormalizedFields());
    }

    /**
     * @return bool
     * @throws RegExpException
     */
    public function hasPotentialCCFalsePositives(): bool
    {
        if ($this->potentialCCFalsePositives !== null) {
            return $this->potentialCCFalsePositives;
        }
        return $this->potentialCCFalsePositives =
            RegExpException::handleFalse(preg_match('/^(creative commons )?Attribution-(NonCommercial|NoDerivatives)/i', $this->content)) > 0;
    }

    /**
     * @return string
     */
    public function getContent(): string
    {
        return $this->content;
    }

    /**
     * @return string
     */
    public function getFilename(): string
    {
        return $this->filename;
    }
}
