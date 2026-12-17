<?php

namespace Systems365\Fleet\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * The GPS platform a company connects (Fleet plan §5). Vendor-agnostic: one
 * enum plus `telematics_options`, never a column named after a vendor.
 *
 * ProTrack365 and iTrackCare are one platform family with one connector and
 * a fixed address each (decided 2026-12-14). Wialon is Wialon Hosting only
 * (TQ4).
 */
enum TelematicsProvider: string implements HasLabel
{
    case PILOT = 'pilot';

    case WIALON = 'wialon';

    case PROTRACK365 = 'protrack365';

    case ITRACKCARE = 'itrackcare';

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->filter(fn (self $case): bool => $case->isOffered())
            ->mapWithKeys(fn (self $case): array => [$case->value => $case->getLabel()])
            ->all();
    }

    /**
     * Whether a company may choose it. iTrackCare stays off until its HTTPS
     * certificate is fixed (owner, 2026-12-15, TQ3): its connector is built
     * (the ProTrack family), but offering it would push companies onto
     * plain HTTP. Turn it on here, and only here, once the certificate is
     * valid.
     */
    public function isOffered(): bool
    {
        return $this !== self::ITRACKCARE;
    }

    public function getLabel(): string
    {
        return __('fleet::enums/telematics-provider.'.$this->value);
    }

    /**
     * The platform's own address, or null when the company types it (PILOT).
     * Fixed addresses leave nothing for a form to point elsewhere (SSRF).
     */
    public function fixedHost(): ?string
    {
        return match ($this) {
            self::PILOT       => null,
            self::WIALON      => 'hst-api.wialon.com',
            self::PROTRACK365 => 'api.protrack365.com',
            self::ITRACKCARE  => 'api.itrackcare.com',
        };
    }

    /**
     * Only this family documents plain HTTP; a company may switch it on
     * knowingly (TQ5, user 2026-12-10: "HTTPS, HTTP opt-in"). Every other
     * platform stays HTTPS only.
     */
    public function mayUsePlainHttp(): bool
    {
        return in_array($this, [self::PROTRACK365, self::ITRACKCARE], true);
    }
}
