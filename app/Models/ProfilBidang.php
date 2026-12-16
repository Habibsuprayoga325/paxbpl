<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProfilBidang extends Model
{
    protected $table = 'profil_bidang';

    protected $primaryKey = 'bidang';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'bidang',
        'periode',
        'profil',
    ];
}
