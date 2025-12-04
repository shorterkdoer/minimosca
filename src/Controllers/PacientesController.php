<?php
namespace Controllers;

use Http\Request;
use Http\Response;
use \Models\Pacient;

class PacientesController
{
    public function index(Request $req, Response $res)
    {
        $pacientes = Pacient::query()->orderBy('id', 'DESC')->get();
        return view('pacientes/index', compact('pacientes'));
    }

    public function create(Request $req, Response $res)
    {
        $paciente = new Pacient();
        return view('pacientes/form', compact('paciente'));
    }

    public function store(Request $req, Response $res)
    {
        $data = $req->only(['nombre','documento','email','telefono','fecha_nacimiento','observaciones']);

        // TODO: agregar validación si lo necesitás
        $paciente = Pacient::create($data);

        return $res->redirect('/pacientes')->with('ok', 'Registro creado');
    }

    public function edit(Request $req, Response $res, $id)
    {
        $paciente = Pacient::findOrFail($id);
        return view('pacientes/form', compact('paciente'));
    }

    public function update(Request $req, Response $res, $id)
    {
        $paciente = Pacient::findOrFail($id);
        $data = $req->only(['nombre','documento','email','telefono','fecha_nacimiento','observaciones']);

        // TODO: agregar validación si lo necesitás
        $paciente->fill($data)->save();

        return $res->redirect('/pacientes')->with('ok', 'Registro actualizado');
    }

    public function destroy(Request $req, Response $res, $id)
    {
        $paciente = Pacient::findOrFail($id);
        $paciente->delete();

        return $res->redirect('/pacientes')->with('ok', 'Registro eliminado');
    }
}
