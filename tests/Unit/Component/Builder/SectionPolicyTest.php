<?php

namespace Aropixel\PageBundle\Tests\Unit\Component\Builder;

use Aropixel\PageBundle\Component\Builder\SectionPolicy;
use Aropixel\PageBundle\DependencyInjection\Configuration;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Config\Definition\Processor;

/**
 * `page_builder.max_sections`: the builder stops offering a section past the limit, and the save
 * refuses a payload that goes beyond it anyway.
 */
final class SectionPolicyTest extends TestCase
{
    public function testNoLimitByDefault(): void
    {
        self::assertNull($this->process([])['page_builder']['max_sections']);
        self::assertFalse((new SectionPolicy())->exceedsLimit(['sections' => array_fill(0, 50, ['rows' => []])]));
    }

    public function testTheLimitMustAllowOneSection(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->process(['page_builder' => ['max_sections' => 0]]);
    }

    public function testAPayloadWithinTheLimitPasses(): void
    {
        $policy = new SectionPolicy(1);

        self::assertFalse($policy->exceedsLimit(['sections' => [['rows' => [[], []]]]]), 'Several rows in one section are fine.');
        self::assertFalse($policy->exceedsLimit(['sections' => []]));
    }

    public function testAPayloadBeyondTheLimitIsRefused(): void
    {
        self::assertTrue((new SectionPolicy(1))->exceedsLimit(['sections' => [['rows' => []], ['rows' => []]]]));
    }

    /**
     * The payload arrives as a JSON string as well as decoded, and may be the bare list of sections.
     */
    public function testItReadsEveryShapeOfPayload(): void
    {
        $policy = new SectionPolicy(1);

        self::assertTrue($policy->exceedsLimit(json_encode(['sections' => [[], []]])));
        self::assertTrue($policy->exceedsLimit([[], []]));
        self::assertFalse($policy->exceedsLimit('not json'));
        self::assertFalse($policy->exceedsLimit(null));
    }

    /**
     * @param array<string, mixed> $config
     *
     * @return array<string, mixed>
     */
    private function process(array $config): array
    {
        return (new Processor())->processConfiguration(new Configuration(), [$config]);
    }
}
