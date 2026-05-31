<?php

namespace OCA\Appointments\Backend;

class HintVar
{
    public const APPT_NONE = 0;
    public const APPT_BOOK = 1;
    public const APPT_CONFIRM = 2;
    public const APPT_CANCEL = 3;
    public const APPT_SKIP = 4;
    public const APPT_TYPE_CHANGE = 5;
    public const APPT_AUTO_CANCELL = 6;
    // Organizer-approval mode: the calendar write must happen, but the fork's own
    // template emails replace the DavListener notifications — suppress the latter.
    public const APPT_SUPPRESS = 7;

    /** @type int $hint */
    private static $hint = self::APPT_NONE;

    public static function setHint(int $hint)
    {
        self::$hint = $hint;
    }

    public static function getHint(): int
    {
        return self::$hint;
    }
}
