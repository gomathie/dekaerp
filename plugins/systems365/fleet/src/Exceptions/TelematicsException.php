<?php

namespace Systems365\Fleet\Exceptions;

use RuntimeException;

/**
 * A GPS platform call that failed, with a message safe to show and to store
 * on the sync run.
 *
 * Built only from a reason code and numbers, never from the platform's
 * answer or the request: an answer can echo the password, the token or the
 * signature back, and this message reaches screens, logs and Sentry.
 */
class TelematicsException extends RuntimeException
{
    public const NOT_CONFIGURED = 'not-configured';

    public const ADDRESS_REFUSED = 'address-refused';

    public const SIGN_IN_FAILED = 'sign-in-failed';

    public const HTTP_ERROR = 'http-error';

    public const INVALID_RESPONSE = 'invalid-response';

    public const PLATFORM_ERROR = 'platform-error';

    public const TOO_FREQUENT = 'too-frequent';

    public const UNREACHABLE = 'unreachable';

    public function __construct(public readonly string $reason, array $replace = [])
    {
        parent::__construct(__('fleet::services/telematics.errors.'.$reason, $replace));
    }

    public static function because(string $reason, array $replace = []): self
    {
        return new self($reason, $replace);
    }

    public function isTooFrequent(): bool
    {
        return $this->reason === self::TOO_FREQUENT;
    }
}
