<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'id_pengirim',
    'id_penerima',
    'pesan',
    'status_dibaca'
])]
class Chat extends Model
{
    use HasFactory;

    protected $table = 'chats';

    protected function casts(): array
    {
        return [
            'status_dibaca' => 'boolean',
        ];
    }

    public function pengirim()
    {
        return $this->belongsTo(User::class, 'id_pengirim');
    }

    public function penerima()
    {
        return $this->belongsTo(User::class, 'id_penerima');
    }
}
