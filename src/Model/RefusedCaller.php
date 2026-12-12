<?php

declare(strict_types=1);

namespace IndianOpinion\SseChatWidget\Model;

/**
 * Stands in for the model caller when the provider address is refused:
 * every answer fails as provider_down without any request being sent.
 */
final class RefusedCaller implements ModelCaller
{
    public function __construct(private readonly string $reason)
    {
    }

    public function stream(ChatRequest $request, callable $onDelta, callable $shouldStop): ChatResult
    {
        return ChatResult::failure('provider_down', null, $this->reason, false);
    }
}
