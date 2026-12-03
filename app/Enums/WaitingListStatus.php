<?php

namespace App\Enums;

enum WaitingListStatus: string {
    case WAITING = 'menunggu';
    case OFFERED = 'ditawarkan';
    case CONFIRMED = 'dikonfirmasi';
    case EXPIRED = 'kedaluwarsa';
    case CANCELLED = 'batal';
}
