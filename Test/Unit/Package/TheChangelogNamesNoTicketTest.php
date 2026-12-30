<?php

/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 */

declare(strict_types=1);

namespace BlueFairy\PackagistProvisionerHyva\Test\Unit\Package;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

/**
 * CHANGELOG.md ships to every customer, and a number from our issue tracker means nothing to them.
 * An entry says what changed in its own words.
 */
#[CoversNothing]
class TheChangelogNamesNoTicketTest extends TestCase
{
    /**
     * The ticket keys in a text, by line number.
     *
     * @return array<int, list<string>>
     */
    private static function ticketKeysByLine(string $text): array
    {
        $found = [];
        foreach (explode("\n", $text) as $index => $line) {
            if (preg_match_all('/\b(?:M2MAP|WPMAP|BFDSH|BFDPROD|SEC)-\d+/', $line, $matches) > 0) {
                $found[$index + 1] = $matches[0];
            }
        }

        return $found;
    }

    public function testTheChangelogNamesNoTicket(): void
    {
        $path = dirname(__DIR__, 3) . '/CHANGELOG.md';
        self::assertFileExists($path);
        $changelog = (string) file_get_contents($path);
        self::assertMatchesRegularExpression(
            '/^## \[?\d+\.\d+\.\d+/m',
            $changelog,
            'CHANGELOG.md has no version heading, so there was nothing to search'
        );

        $found = self::ticketKeysByLine($changelog);

        self::assertSame(
            [],
            $found,
            'CHANGELOG.md names a ticket on line ' . implode(', ', array_keys($found))
        );
    }

    /** The search finds each kind of key on its own line, and leaves similar text alone. */
    public function testTheSearchFindsAKey(): void
    {
        self::assertSame(
            [1 => ['M2MAP-1', 'BFDPROD-22'], 3 => ['SEC-3'], 4 => ['BFDSH-4', 'WPMAP-5']],
            self::ticketKeysByLine("- Fixed (M2MAP-1, BFDPROD-22).\n\n- **SEC-3: why**\n  BFDSH-4 and WPMAP-5.")
        );
        self::assertSame([], self::ticketKeysByLine('SHA-256, UTF-8, PSR-12, OSL-3.0'));
    }
}
