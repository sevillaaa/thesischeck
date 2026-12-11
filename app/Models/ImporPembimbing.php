<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImporPembimbing extends Model
{
    protected $table = 'impor_pembimbing';
    protected $fillable = ['koordinator_id', 'nama_file', 'jumlah_baris'];

    public function koordinator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'koordinator_id');
    }
}
