<?php
namespace Controllers;

use Http\Request;
use Http\Response;
use Core\ConfigHelper;
use Models\SystemConfig;
use Auth\Auth;

class SystemConfigController {
    private $auth;
    
    public function __construct(Auth $auth) {
        $this->auth = $auth;
    }
    
    public function index(Request $request, Response $response) {
        if (!$this->auth->isSuperAdmin()) {
            return $response->redirect('/dashboard')->with('error', 'Acceso denegado');
        }
        
        $group = $request->get('group', 'app');
        $configs = ConfigHelper::getGroup($group, 'system');
        
        return view('admin.system.config', [
            'configs' => $configs,
            'current_group' => $group,
            'groups' => ['app', 'ui', 'security', 'multi_tenant', 'email', 'database']
        ]);
    }
    
    public function update(Request $request, Response $response) {
        if (!$this->auth->isSuperAdmin()) {
            return $response->json(['error' => 'Acceso denegado'], 403);
        }
        
        $data = $request->post();
        
        foreach ($data as $key => $value) {
            if (strpos($key, 'config_') === 0) {
                $configKey = substr($key, 7); // Remover 'config_'
                ConfigHelper::setSystem($configKey, $value);
            }
        }
        
        return $response->json([
            'success' => true,
            'message' => 'Configuraciones actualizadas correctamente'
        ]);
    }
}