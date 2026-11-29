<?php

declare(strict_types=1);

namespace Tests\Tmonier\SyliusB2bMcpPlugin\Functional;

use Sylius\Bundle\CoreBundle\Fixture\Factory\ShopUserExampleFactory;
use Sylius\Bundle\FixturesBundle\Suite\SuiteRegistryInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * `sylius:fixtures:load` builds the test application of the CI (US-326). The `shop_user` fixture of Sylius draws
 * random customers with Faker, which can draw the same e-mail twice: the run of 2026-11-28 on postgres:17 failed on
 * `uniq_7e82d5e6e7927c74` (sylius_customer.email) while the same commit was green the day before.
 */
final class DefaultFixturesSuiteTest extends KernelTestCase
{
    /** With this Mersenne Twister seed, the 20 random customers of Sylius draw "xgrimes@hotmail.com" twice. */
    private const DUPLICATING_SEED = 11633;

    public function testNoShopUserIsDrawnAtRandom(): void
    {
        self::assertSame(0, $this->randomShopUsers());
    }

    public function testShopUsersOfTheSuiteHaveDistinctEmailsWhateverTheDraw(): void
    {
        $emails = $this->customShopUserEmails();

        mt_srand(self::DUPLICATING_SEED);
        $factory = self::getContainer()->get('sylius.fixture.example_factory.shop_user');
        self::assertInstanceOf(ShopUserExampleFactory::class, $factory);
        for ($draw = 0; $draw < $this->randomShopUsers(); ++$draw) {
            $emails[] = strtolower((string) $factory->create()->getCustomer()?->getEmail());
        }

        self::assertSame($emails, array_values(array_unique($emails)));
    }

    private function randomShopUsers(): int
    {
        $random = $this->shopUserOptions()['random'] ?? 0;
        self::assertIsInt($random);

        return $random;
    }

    /** @return list<string> */
    private function customShopUserEmails(): array
    {
        $custom = $this->shopUserOptions()['custom'] ?? [];
        self::assertIsArray($custom);
        $emails = [];
        foreach ($custom as $user) {
            self::assertIsArray($user);
            self::assertIsString($user['email'] ?? null);
            $emails[] = strtolower($user['email']);
        }

        return $emails;
    }

    /** @return array<mixed> */
    private function shopUserOptions(): array
    {
        $registry = self::getContainer()->get(SuiteRegistryInterface::class);
        self::assertInstanceOf(SuiteRegistryInterface::class, $registry);
        foreach ($registry->getSuite('default')->getFixtures() as $fixture => $options) {
            if ('shop_user' === $fixture->getName()) {
                return $options;
            }
        }

        self::fail('The default suite has no shop_user fixture.');
    }
}
