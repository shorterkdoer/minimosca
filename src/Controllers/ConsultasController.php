<?php
namespace Controllers;

use Http\Request;
use Http\Response;
use \Models\Consulta;
use \Models\ConsultaItem;

class ConsultasController
{
    public function index(Request $req, Response $res)
    {
        $consultas = Consulta::query()->orderBy('id', 'DESC')->get();
        return view('consultas/index', compact('consultas'));
    }

    public function create(Request $req, Response $res)
    {
        $consulta = new Consulta();
        $items = [];
        return view('consultas/form', compact('consulta', 'items'));
    }

    public function store(Request $req, Response $res)
    {
        // Datos maestro
        $dataMaster = $req->only(['paciente_id','profesional_id','fecha','hora','estado','motivo','observaciones']);
        $consulta = Consulta::create($dataMaster);

        // Detalle (solo crea nuevas filas)
        $rows = $req->input('items', []);
        foreach ($rows as $row) {
            if (!empty($row['__delete'])) continue;

            $dataDetail = array_intersect_key($row, array_flip(['practica','cantidad','precio_unit','subtotal']));
            $allEmpty = true;
            foreach ($dataDetail as $v) {
                if ($v !== null && $v !== '') { $allEmpty = false; break; }
            }
            if ($allEmpty) continue;

            $dataDetail['consulta_id'] = $consulta->id;
            ConsultaItem::create($dataDetail);
        }

        return $res->redirect('/consultas')->with('ok', 'Registro creado');
    }

    public function edit(Request $req, Response $res, $id)
    {
        $consulta = Consulta::findOrFail($id);
        $items = $consulta->items()->get();
        return view('consultas/form', compact('consulta', 'items'));
    }

    public function update(Request $req, Response $res, $id)
    {
        $consulta = Consulta::findOrFail($id);
        $dataMaster = $req->only(['paciente_id','profesional_id','fecha','hora','estado','motivo','observaciones']);
        $consulta->fill($dataMaster)->save();

        $rows = $req->input('items', []);

        foreach ($rows as $row) {
            $itemId = $row['id'] ?? null;
            $toDelete = !empty($row['__delete']);

            $dataDetail = array_intersect_key($row, array_flip(['practica','cantidad','precio_unit','subtotal']));

            // ¿La fila está vacía?
            $allEmpty = true;
            foreach ($dataDetail as $v) {
                if ($v !== null && $v !== '') { $allEmpty = false; break; }
            }

            if ($itemId) {
                // Fila existente
                $item = ConsultaItem::findOrFail($itemId);

                if ($toDelete || $allEmpty) {
                    $item->delete();
                    continue;
                }

                $item->fill($dataDetail)->save();
            }
            else {
                // Fila nueva
                if ($toDelete || $allEmpty) continue;

                $dataDetail['consulta_id'] = $consulta->id;
                ConsultaItem::create($dataDetail);
            }
        }

        return $res->redirect('/consultas')->with('ok', 'Registro actualizado');
    }

    public function destroy(Request $req, Response $res, $id)
    {
        $consulta = Consulta::findOrFail($id);
        $consulta->delete();

        return $res->redirect('/consultas')->with('ok', 'Registro eliminado');
    }
}
