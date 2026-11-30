<?php

namespace App\Enums;

enum ActivityType: string {
    case PAYMENT = 'pembayaran';
    case USER = 'pengguna';
    case PROPERTY = 'properti';
    case REVIEW = 'ulasan';
    case SYSTEM = 'sistem';
    case RENTAL = 'sewa';
    case WAITING_LIST = 'antrean';
    case BILL = 'tagihan';
}
