<?php

namespace App\Enums;

enum PropertyStatus: string {
    case AVAILABLE = 'tersedia';
    case FULL = 'penuh';
    case MAINTENANCE = 'perlu_pemeriksaan';
}
