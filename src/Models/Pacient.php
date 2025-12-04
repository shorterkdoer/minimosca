<?php
namespace Models;

use Database\Model;

class Pacient extends Model
{
    protected string $table = 'pacientes';
    protected string $primaryKey = 'id';

    protected array $fillable = array (
  0 => 'nombre',
  1 => 'documento',
  2 => 'email',
  3 => 'telefono',
  4 => 'fecha_nacimiento',
  5 => 'observaciones',
);
}
