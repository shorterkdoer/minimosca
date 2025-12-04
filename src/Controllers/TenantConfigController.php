<?php
namespace Controllers;

use Http\Request;
use Http\Response;
use Core\ConfigHelper;
use Auth\Auth;

class TenantConfigController {
    private $auth;
    
    public function __construct(Auth $auth) {
        $this->auth = $auth;
    }
    
    public function index(Request $request, Response $response) {
        if (!$this->auth->can('tenant.config.manage')) {
            return $response->redirect('/dashboard')->with('error', 'Acceso denegado');
        }
        
        $group = $request->get('group', 'appearance');
        $configs = ConfigHelper::getGroup($group, 'tenant');
        
        return view('tenant.config', [
            'configs' => $configs,
            'current_group' => $group,
            'groups' => ['appearance', 'business', 'notifications', 'security']
        ]);
    }
    
    public function update(Request $request, Response $response) {
        if (!$this->auth->can('tenant.config.manage')) {
            return $response->json(['error' => 'Acceso denegado'], 403);
        }
        
        $data = $request->post();
        
        foreach ($data as $key => $value) {
            if (strpos($key, 'config_') === 0) {
                $configKey = substr($key, 7);
                ConfigHelper::setTenant($configKey, $value);
            }
        }
        
        return $response->json([
            'success' => true,
            'message' => 'Configuraciones del tenant actualizadas'
        ]);
    }
}