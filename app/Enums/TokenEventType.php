<?php

namespace App\Enums;

enum TokenEventType: string
{
    case ISSUE = 'ISSUE';
    case CALL = 'CALL';
    case RECALL = 'RECALL';
    case SKIP = 'SKIP';
    case REQUEUE = 'REQUEUE';
    case COMPLETE = 'COMPLETE';
    case CANCEL = 'CANCEL';
    case REPRINT = 'REPRINT';
}
