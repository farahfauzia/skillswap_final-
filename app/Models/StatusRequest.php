<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['nama_status'])]
class StatusRequest extends Model
{
    use HasFactory;

    protected $table = 'status_requests';

    public function requestSessions()
    {
        return $this->hasMany(RequestSession::class, 'id_status');
    }
}
