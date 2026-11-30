<?php

namespace App\Enums;

enum RentalStatus: string {
    case PENDING = 'menunggu';
    case ACTIVE = 'aktif';
    case COMPLETED = 'selesai';
    case CANCELLED = 'batal';
    case PAYMENT = 'pembayaran';
    case TERMINATED = 'dihentikan';
}
