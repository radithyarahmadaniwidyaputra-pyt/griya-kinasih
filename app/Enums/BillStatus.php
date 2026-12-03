<?php

namespace App\Enums;

enum BillStatus: string {
    case PENDING = 'menunggu';
    case PAID = 'lunas';
    case OVERDUE = 'terlambat';
    case CANCELLED = 'batal';
}
