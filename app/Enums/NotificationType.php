<?php

namespace App\Enums;

enum NotificationType: string {
    case SYSTEM_ANNOUNCEMENT = 'pengumuman_sistem';
    case RENTAL_UPDATE = 'pembaruan_sewa';
    case PAYMENT_REMINDER = 'pengingat_pembayaran';
    case PAYMENT_SUCCESS = 'pembayaran_berhasil';
    case WAITING_LIST_UPDATE = 'pembaruan_antrean';
}
