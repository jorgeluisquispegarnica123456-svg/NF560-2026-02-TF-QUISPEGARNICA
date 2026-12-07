<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Servicio extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['nombre'];

    public function tours()
    {
        return $this->belongsToMany(Tour::class, 'servicio_tour')
            ->withPivot(['precio_adicional', 'obligatorio']);
    }
}