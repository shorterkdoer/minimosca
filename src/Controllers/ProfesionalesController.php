<?php
namespace Controllers;

use Http\Request;
use Http\Response;
use \Models\Profesional;

class ProfesionalesController
{
    public function index(Request $req, Response $res)
    {
        $profesionales = Profesional::query()->orderBy('id', 'DESC')->get();
        return view('profesionales/index', compact('profesionales'));
    }

    public function create(Request $req, Response $res)
    {
        $profesionale = new Profesional();
        return view('profesionales/form', compact('profesionale'));
    }

    public function store(Request $req, Response $res)
    {
        $data = $req->only(['nombre','matricula','especialidad_id','email','telefono']);

        // TODO: agregar validación si lo necesitás
        $profesionale = Profesional::create($data);

        return $res->redirect('/profesionales')->with('ok', 'Registro creado');
    }

    public function edit(Request $req, Response $res, $id)
    {
        $profesionale = Profesional::findOrFail($id);
        return view('profesionales/form', compact('profesionale'));
    }

    public function update(Request $req, Response $res, $id)
    {
        $profesionale = Profesional::findOrFail($id);
        $data = $req->only(['nombre','matricula','especialidad_id','email','telefono']);

        // TODO: agregar validación si lo necesitás
        $profesionale->fill($data)->save();

        return $res->redirect('/profesionales')->with('ok', 'Registro actualizado');
    }

    public function destroy(Request $req, Response $res, $id)
    {
        $profesionale = Profesional::findOrFail($id);
        $profesionale->delete();

        return $res->redirect('/profesionales')->with('ok', 'Registro eliminado');
    }
}
