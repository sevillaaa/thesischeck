<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmailLog extends Model
{
    protected $table = 'email_log';
    public const UPDATED_AT = null;
    protected $fillable = ['ke_email', 'subjek', 'konteks', 'status', 'error'];
}
