<?php

declare(strict_types=1);

namespace App\Marketing\Domain;

final class JourneyPreview
{
    public static function inspect(array $graph): array
    {
        $validated = WorkflowGraph::validate($graph);
        $trigger = null;
        $delay = 0;
        foreach ($validated['nodes'] as $node) {
            $candidate = JourneyTrigger::tryFrom($node['type']);
            if ($candidate !== null) {
                $trigger = $candidate;
            }
            if ($node['type'] === 'wait') {
                $delay += $node['config']['minutes'];
            }
        }
        if ($trigger === null) {
            throw new \LogicException('Validated graph has no trigger');
        }

        $blockers = [];
        if ($trigger->blocker() !== null) {
            $blockers[] = $trigger->blocker();
        }
        if ($trigger->executable()) {
            try {
                WelcomeWorkflow::compile($validated);
            } catch (\InvalidArgumentException) {
                $blockers[] = 'unsupported_execution_graph';
            }
        }

        return [
            'trigger' => $trigger->value,
            'delay_minutes' => $delay,
            'graph_execution_supported' => $blockers === [],
            'blockers' => $blockers,
            'requires_verified_consent' => true,
            'preview_only' => true,
        ];
    }
}
