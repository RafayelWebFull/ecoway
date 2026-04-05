<?php

namespace App\Enums;

enum BonusCacheKey: string
{
    case USERS_COUNT      = 'bonus:users_count';

    case START_TIME       = 'bonus:start_time';

    case PROCESSED_COUNT  = 'bonus:processed_count';

    case IS_IN_PROCESS    = 'bonus:is_in_process';

    case IS_FAILED        = 'bonus:is_failed';

    case END_TIME         = 'bonus:end_time';
}
