<?php
namespace Controllers;

use Http\Request;
use Http\Response;
use Auth\Auth;

class DashboardController {
    private $auth;
    
    public function __construct(Auth $auth) {
        $this->auth = $auth;
    }
    
    public function index(Request $request, Response $response) {
        $user = $this->auth->user();
        $tenant = $this->auth->getCurrentTenant();
        
        // Obtener estadísticas básicas del tenant
        $stats = [
            'total_users' => 0,
            'active_sessions' => 0,
            'pending_tasks' => 0,
            'recent_activities' => 0
        ];
        
        // Si el usuario es super admin, redirigir al dashboard de admin
        if ($user && $user->is_super_admin) {
            return $response->redirect('/admin/dashboard');
        }
        
        // Obtener tenants accesibles
        $accessibleTenants = $this->auth->getAccessibleTenants();
        
        // Obtener actividades/permisos del usuario
        $userActivities = [];
        if ($user && $tenant) {
            $userActivities = $user->getActivitiesForTenant($tenant->id);
        }
        
        return \Core\View::render('dashboard/index', [
            'title' => 'Dashboard',
            'user' => $user,
            'tenant' => $tenant,
            'stats' => $stats,
            'accessibleTenants' => $accessibleTenants,
            'userActivities' => $userActivities
        ]);
    }
}
