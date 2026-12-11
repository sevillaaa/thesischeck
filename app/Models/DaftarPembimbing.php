<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Satu baris daftar pembimbing hasil impor (acuan penugasan P1/P2). */
class DaftarPembimbing extends Model
{
    protected $table = 'daftar_pembimbing';
    protected $fillable = ['nim', 'nama', 'email_p1', 'email_p2', 'impor_id'];
}
