<?php
namespace Controllers;

use Http\Request;
use Http\Response;
use Core\ConfigHelper;
use Auth\Auth;

class UserPreferencesController {
    private $auth;
    
    public function __construct(Auth $auth) {
        $this->auth = $auth;
    }
    
    public function index(Request $request, Response $response) {
        $group = $request->get('group', 'general');
        $configs = ConfigHelper::getGroup($group, 'user');
        
        return view('user.preferences', [
            'configs' => $configs,
            'current_group' => $group,
            'groups' => ['general', 'ui', 'notifications', 'privacy']
        ]);
    }
    
    public function update(Request $request, Response $response) {
        $data = $request->post();
        
        foreach ($data as $key => $value) {
            if (strpos($key, 'pref_') === 0) {
                $prefKey = substr($key, 5);
                ConfigHelper::setUser($prefKey, $value);
            }
        }
        
        return $response->json([
            'success' => true,
            'message' => 'Preferencias actualizadas correctamente'
        ]);
    }
}