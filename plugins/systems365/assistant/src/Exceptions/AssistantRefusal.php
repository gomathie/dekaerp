<?php

namespace Systems365\Assistant\Exceptions;

use RuntimeException;

/**
 * An expected refusal, with a code the panel turns into a sentence
 * (assistant::assistant.refusals.<code>). Never carries the question.
 */
class AssistantRefusal extends RuntimeException
{
    public function __construct(public readonly string $reason)
    {
        parent::__construct('assistant.'.$reason);
    }

    public function sentence(): string
    {
        return __('assistant::assistant.refusals.'.$this->reason);
    }
}
