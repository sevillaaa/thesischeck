<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tahapan extends Model
{
    public const TOTAL = 6;

    protected $table = 'tahapan';
    public $timestamps = false;
    protected $fillable = ['id', 'nama', 'urutan'];

    public static function urut()
    {
        return static::orderBy('urutan')->get();
    }

    public function berikutnya(): ?self
    {
        return static::where('urutan', $this->urutan + 1)->first();
    }
}
