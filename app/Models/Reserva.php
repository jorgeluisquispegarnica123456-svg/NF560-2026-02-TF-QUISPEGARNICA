<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class Reserva extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id', 'tour_id', 'cantidad_personas', 'estado', 'observacion'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function tour()
    {
        return $this->belongsTo(Tour::class);
    }
}