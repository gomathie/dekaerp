<?php

namespace Systems365\Sale\Services\BooksSync;

use RuntimeException;

/**
 * Why a record was not sent. The message is what the clerk reads under "Not
 * sent to Zoho", so it never carries a token, a request body or a stack
 * trace: only our own sentence, or the provider's short message.
 */
class BooksSyncException extends RuntimeException
{
    /**
     * Try again by itself later (network, the provider's own fault, or a
     * record this one depends on that is still waiting).
     */
    public const RETRY = 'retry';

    /**
     * Wait for a person (a missing match, a refused document).
     */
    public const PERSON = 'person';

    /**
     * The provider's call limit is reached: stop sending until $until.
     */
    public const LIMIT = 'limit';

    /**
     * The provider no longer accepts our sign-in: someone must reconnect.
     */
    public const SIGN_IN = 'sign-in';

    public function __construct(string $message, public string $kind = self::PERSON, public ?\DateTimeInterface $until = null)
    {
        parent::__construct($message);
    }

    public static function retry(string $message): self
    {
        return new self($message, self::RETRY);
    }

    public static function person(string $message): self
    {
        return new self($message, self::PERSON);
    }
}
