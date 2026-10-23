<?php

namespace App\Enums;

enum PaymentStatus: string {
    case PENDING = 'menunggu';
    case SUCCESS = 'berhasil';
    case FAILED = 'gagal';
    case EXPIRED = 'kedaluwarsa';
    case CANCELLED = 'batal';
}
