<?php
namespace Models;

use Database\Model;

class Consulta extends Model
{
    protected string $table = 'consultas';
    protected string $primaryKey = 'id';

    protected array $fillable = array (
  0 => 'paciente_id',
  1 => 'profesional_id',
  2 => 'fecha',
  3 => 'hora',
  4 => 'estado',
  5 => 'motivo',
  6 => 'observaciones',
);

    public function items()
    {
        // Maestro tiene muchos detalle
        return $this->hasMany(ConsultaItem::class, 'consulta_id', 'id');
    }
}
