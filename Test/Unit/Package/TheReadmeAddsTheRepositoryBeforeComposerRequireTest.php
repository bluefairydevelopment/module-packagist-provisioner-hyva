<?php

/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 */

declare(strict_types=1);

namespace BlueFairy\PackagistProvisionerHyva\Test\Unit\Package;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

/**
 * The paid packages are not on public Packagist, so `composer require` fails until the customer's own
 * repository address (it ends in their slug) and login are configured. The installation steps must
 * therefore give both commands before the first `composer require`.
 */
#[CoversNothing]
class TheReadmeAddsTheRepositoryBeforeComposerRequireTest extends TestCase
{
    private const ADD_REPOSITORY = '~^composer config repositories\.bluefairy composer \\\\\n'
        . '\s+https://bluefairy\.repo\.packagist\.com/<your-repository-slug>/$~m';

    private const ADD_CREDENTIALS = '~^composer config --auth http-basic\.bluefairy\.repo\.packagist\.com \\\\\n'
        . '\s+<your-username> <your-password>$~m';

    private const ADDRESS_WITHOUT_SLUG = '~https://bluefairy\.repo\.packagist\.com(?!/<your-repository-slug>/)~';

    private const TOKEN_LOGIN = '~repo\.packagist\.com\s+(?:\\\\\s+)?token\b|"username":\s*"token"~';

    /** The order that leaves a production store with the new classes in its deployed stylesheet. */
    private const BUILD_ORDER = [
        'module:enable',
        'setup:upgrade',
        'setup:di:compile',
        'npm run build',
        'setup:static-content:deploy',
        'cache:flush',
    ];

    public function testTheReadmeGivesTheRepositoryAndLoginBeforeTheFirstRequire(): void
    {
        self::assertSame([], $this->problems($this->read('README.md')));
    }

    public function testTheReadmeSaysThisPackageItselfNeedsNoLogin(): void
    {
        $composer = json_decode($this->read('composer.json'), true);
        self::assertContains('MIT', (array) $composer['license']);

        $installation = (string) preg_replace('/\s+/', ' ', $this->installation($this->read('README.md')));
        self::assertStringContainsString(
            'This companion is free and open source, published on public Packagist',
            $installation
        );
    }

    public function testStaticContentIsDeployedAfterTheThemeStylesheetIsRebuilt(): void
    {
        self::assertSame(self::BUILD_ORDER, $this->buildOrder($this->read('README.md')));
    }

    public function testTheOrderCheckSeesAWrongOrderAndAMissingStep(): void
    {
        $wrong = "## Installation\n\n```bash\nbin/magento setup:static-content:deploy\n```\n\n"
            . "```bash\nnpm run build\n```\n\n## Next\n\n```bash\nbin/magento cache:flush\n```\n";

        self::assertSame(['setup:static-content:deploy', 'npm run build'], $this->buildOrder($wrong));
    }

    private function installation(string $readme): string
    {
        self::assertSame(1, preg_match('/^## Installation\n.*?(?=^## |\z)/ms', $readme, $section));

        return $section[0];
    }

    /**
     * The build steps in the order in which the commands of the Installation section first run them.
     *
     * @param string $readme
     * @return string[]
     */
    private function buildOrder(string $readme): array
    {
        preg_match_all('/^```bash\n(.*?)^```/ms', $this->installation($readme), $blocks);
        $commands = implode('', $blocks[1]);

        $positions = [];
        foreach (self::BUILD_ORDER as $step) {
            $position = strpos($commands, $step);
            if ($position !== false) {
                $positions[$step] = $position;
            }
        }
        asort($positions);

        return array_keys($positions);
    }

    public function testTheCheckSeesEachFault(): void
    {
        $repository = "composer config repositories.bluefairy composer \\\n"
            . "    https://bluefairy.repo.packagist.com/<your-repository-slug>/\n";
        $login = "composer config --auth http-basic.bluefairy.repo.packagist.com \\\n"
            . "    <your-username> <your-password>\n";
        $require = "composer require bluefairy/module-example\n";

        self::assertSame([], $this->problems($repository . $login . $require));
        self::assertSame(['no composer require'], $this->problems($repository . $login));
        self::assertSame(
            ['no repository step before composer require', 'no login step before composer require'],
            $this->problems($require . $repository . $login)
        );
        self::assertSame(
            ['a repository address without the slug'],
            $this->problems($repository . $login . $require . '"url": "https://bluefairy.repo.packagist.com"')
        );
        self::assertSame(
            ['a login with a token as the user name'],
            $this->problems($repository . $login . $require . '"username": "token"')
        );
        self::assertSame(
            ['a login with a token as the user name'],
            $this->problems($repository . $login . $require . 'http-basic.bluefairy.repo.packagist.com token <x>')
        );
    }

    /**
     * What is wrong with a README's installation steps; empty when they are right.
     *
     * @param string $readme
     * @return string[]
     */
    private function problems(string $readme): array
    {
        if (preg_match('~^composer require bluefairy/~m', $readme, $match, PREG_OFFSET_CAPTURE) !== 1) {
            return ['no composer require'];
        }
        $before = substr($readme, 0, $match[0][1]);

        $problems = [];
        if (preg_match(self::ADD_REPOSITORY, $before) !== 1) {
            $problems[] = 'no repository step before composer require';
        }
        if (preg_match(self::ADD_CREDENTIALS, $before) !== 1) {
            $problems[] = 'no login step before composer require';
        }
        if (preg_match(self::ADDRESS_WITHOUT_SLUG, $readme) === 1) {
            $problems[] = 'a repository address without the slug';
        }
        if (preg_match(self::TOKEN_LOGIN, $readme) === 1) {
            $problems[] = 'a login with a token as the user name';
        }

        return $problems;
    }

    private function read(string $relative): string
    {
        $path = dirname(__DIR__, 3) . '/' . $relative;
        self::assertFileExists($path);

        return (string) file_get_contents($path);
    }
}
