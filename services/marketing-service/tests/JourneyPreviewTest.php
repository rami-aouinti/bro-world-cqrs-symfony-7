<?php

declare(strict_types=1);

namespace Tests;

use App\Marketing\Domain\JourneyPreview;
use PHPUnit\Framework\TestCase;

final class JourneyPreviewTest extends TestCase
{
    private function graph(string $trigger): array
    {
        return [
            'nodes' => [
                ['id' => 'start', 'type' => $trigger],
                ['id' => 'wait', 'type' => 'wait', 'config' => ['minutes' => 60]],
                ['id' => 'email', 'type' => 'send_email', 'config' => ['template_id' => '12345678-1234-4234-8234-123456789abc']],
            ],
            'edges' => [
                ['source' => 'start', 'target' => 'wait'],
                ['source' => 'wait', 'target' => 'email'],
            ],
        ];
    }

    public function testNewsletterPreviewSupportsExistingExecution(): void
    {
        $result = JourneyPreview::inspect($this->graph('newsletter_confirmed'));
        self::assertTrue($result['graph_execution_supported']);
        self::assertSame(60, $result['delay_minutes']);
        self::assertTrue($result['preview_only']);
        self::assertTrue($result['requires_verified_consent']);
    }

    public function testCommerceTriggersRemainBlocked(): void
    {
        foreach (['purchase_paid', 'cart_inactive'] as $trigger) {
            $result = JourneyPreview::inspect($this->graph($trigger));
            self::assertFalse($result['graph_execution_supported']);
            self::assertNotEmpty($result['blockers']);
        }
    }

    public function testUnsupportedGraphCannotBeActivated(): void
    {
        $graph = $this->graph('newsletter_confirmed');
        $graph['nodes'][] = ['id' => 'second', 'type' => 'send_email', 'config' => $graph['nodes'][2]['config']];
        $graph['edges'][] = ['source' => 'email', 'target' => 'second'];
        self::assertFalse(JourneyPreview::inspect($graph)['graph_execution_supported']);
    }
}
