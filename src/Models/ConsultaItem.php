<?php
namespace Models;

use Database\Model;

class ConsultaItem extends Model
{
    protected string $table = 'consulta_items';
    protected string $primaryKey = 'id';

    protected array $fillable = array (
  0 => 'consulta_id',
  1 => 'practica',
  2 => 'cantidad',
  3 => 'precio_unit',
  4 => 'subtotal',
);

    public function master()
    {
        // Detalle pertenece a maestro
        return $this->belongsTo(Consulta::class, 'consulta_id', 'id');
    }
}
