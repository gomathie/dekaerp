<?php

namespace Systems365\Support\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A company's edited letterhead for letters (HiTrace, user 2026-12-24).
 *
 * Read only through Support\Support\CompanyLetterhead, which fills every
 * empty field from the company record, and written only through
 * Support\Services\LetterheadWriter, which asks the letter rule in that
 * company first. company_id and updated_by_id are not fillable, so no form
 * can move a letterhead to another company.
 */
class Letterhead extends Model
{
    protected $table = 'support_company_letterheads';

    /** The editable fields; also the list the page saves. */
    public const FIELDS = [
        'company_name',
        'tagline',
        'address',
        'phone',
        'email',
        'website',
        'registration',
        'footer',
        'accent_color',
        'logo_position',
    ];

    protected $fillable = self::FIELDS;
}
