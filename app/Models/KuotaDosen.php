<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KuotaDosen extends Model
{
    protected $table = 'kuota_dosen';
    protected $primaryKey = 'dosen_id';
    public $incrementing = false;
    public $timestamps = false;
    protected $fillable = ['dosen_id', 'kuota'];
}
