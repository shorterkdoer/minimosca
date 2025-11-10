<?php
namespace Controllers;

use Http\Request;
use Http\Response;
use Models\User;
use Models\Tenant;

class AdminController {
    public function dashboard(Request $request, Response $response) {
        $stats = [
            'total_tenants' => 5,
            'total_users' => 25,
            'active_tenants' => 3,
            'active_users' => 20
        ];
        
        return view('admin.dashboard', ['stats' => $stats, 'title' => 'Dashboard Root']);
    }
    
    public function tenants(Request $request, Response $response) {
        $tenants = Tenant::all();
        return view('admin.tenants.index', ['tenants' => $tenants, 'title' => 'Tenants']);
    }
}