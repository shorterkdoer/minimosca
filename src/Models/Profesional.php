<?php
namespace Models;

use Database\Model;

class Profesional extends Model
{
    protected string $table = 'profesionales';
    protected string $primaryKey = 'id';

    protected array $fillable = array (
  0 => 'nombre',
  1 => 'matricula',
  2 => 'especialidad_id',
  3 => 'email',
  4 => 'telefono',
);
}
