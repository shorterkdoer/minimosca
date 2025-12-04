<?php
namespace Controllers;

use Http\Request;
use Http\Response;
use \Models\Especialidad;

class EspecialidadesController
{
    public function index(Request $req, Response $res)
    {
        $especialidades = Especialidad::query()->orderBy('id', 'DESC')->get();
        return view('especialidades/index', compact('especialidades'));
    }

    public function create(Request $req, Response $res)
    {
        $especialidade = new Especialidad();
        return view('especialidades/form', compact('especialidade'));
    }

    public function store(Request $req, Response $res)
    {
        $data = $req->only(['nombre','descripcion']);

        // TODO: agregar validación si lo necesitás
        $especialidade = Especialidad::create($data);

        return $res->redirect('/especialidades')->with('ok', 'Registro creado');
    }

    public function edit(Request $req, Response $res, $id)
    {
        $especialidade = Especialidad::findOrFail($id);
        return view('especialidades/form', compact('especialidade'));
    }

    public function update(Request $req, Response $res, $id)
    {
        $especialidade = Especialidad::findOrFail($id);
        $data = $req->only(['nombre','descripcion']);

        // TODO: agregar validación si lo necesitás
        $especialidade->fill($data)->save();

        return $res->redirect('/especialidades')->with('ok', 'Registro actualizado');
    }

    public function destroy(Request $req, Response $res, $id)
    {
        $especialidade = Especialidad::findOrFail($id);
        $especialidade->delete();

        return $res->redirect('/especialidades')->with('ok', 'Registro eliminado');
    }
}
