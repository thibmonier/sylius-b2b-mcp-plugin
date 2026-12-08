<?php

declare(strict_types=1);

namespace Tests\Tmonier\SyliusB2bMcpPlugin\Functional;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Tmonier\SyliusB2bMcpPlugin\DependencyInjection\Configuration;

/** What a client sees when it lists the tools of the "sylius_shop" server of sylius/mcp-server-plugin. */
final class ShopServerToolsTest extends WebTestCase
{
    use B2bMcpTestTrait;

    protected function setUp(): void
    {
        $this->setUpClient();
    }

    protected function tearDown(): void
    {
        $this->tearDownClient();
        parent::tearDown();
    }

    public function testTheHiddenOfficialToolsAreNotListed(): void
    {
        $listed = $this->listedTools();

        self::assertSame([], array_values(array_intersect(Configuration::DEFAULT_HIDDEN_OFFICIAL_TOOLS, $listed)));
    }

    public function testTheB2bToolsAndTheOtherOfficialToolsAreListed(): void
    {
        $listed = $this->listedTools();

        self::assertContains('list_my_orders', $listed);
        self::assertContains('reorder', $listed);
        self::assertContains('search_products', $listed);
    }

    public function testTheB2bToolsAreListedWithTheirTitle(): void
    {
        $response = $this->rpc($this->accessToken($this->customer()), 'tools/list');

        $titles = [];
        foreach (self::arrayAt($response, 'result', 'tools') as $tool) {
            $titles[self::stringAt($tool, 'name')] = \is_array($tool) ? ($tool['title'] ?? null) : null;
        }

        self::assertSame('List my orders', $titles['list_my_orders']);
        self::assertSame('Reorder', $titles['reorder']);
    }

    /** @return list<string> */
    private function listedTools(): array
    {
        $response = $this->rpc($this->accessToken($this->customer()), 'tools/list');
        $names = [];
        foreach (self::arrayAt($response, 'result', 'tools') as $tool) {
            $names[] = self::stringAt($tool, 'name');
        }

        return $names;
    }
}
