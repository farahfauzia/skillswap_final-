<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'id_pengirim',
    'id_penerima',
    'id_skill',
    'id_status',
    'pesan_tambahan',
    'waktu_pertemuan'
])]
class RequestSession extends Model
{
    use HasFactory;

    protected $table = 'request_sessions';

    public function pengirim()
    {
        return $this->belongsTo(User::class, 'id_pengirim');
    }

    public function penerima()
    {
        return $this->belongsTo(User::class, 'id_penerima');
    }

    public function skill()
    {
        return $this->belongsTo(Skill::class, 'id_skill');
    }

    public function status()
    {
        return $this->belongsTo(StatusRequest::class, 'id_status');
    }
}
