<?php
namespace Controllers;

use Http\Request;
use Http\Response;
use Auth\Auth;
use Models\User;
use Models\Tenant;

class AuthController {
    private $auth;
    
    public function __construct(Auth $auth) {
        $this->auth = $auth;
    }
    
    public function showLogin(Request $request, Response $response) {
        if ($this->auth->check()) {
            return $response->redirect('/dashboard');
        }
        
        return \Core\View::render('auth/login', [
            'email' => $request->get('email', ''),
            'tenants' => Tenant::where('is_active', true)->get()
        ]);
    }
    
    public function login(Request $request, Response $response) {
        $credentials = [
            'email' => $request->post('email'),
            'password' => $request->post('password')
        ];
        
        $remember = (bool)$request->post('remember', false);
        $tenantId = $request->post('tenant_id');
        
        if ($this->auth->attempt($credentials, $remember)) {
            // Si se especificó un tenant, intentar cambiarlo
            if ($tenantId && $this->auth->user()->switchTenant($tenantId)) {
                // Tenant cambiado exitosamente
            }
            
            // Asegurar que la sesión esté guardada antes del redirect
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_write_close();
                session_start();
            }
            
            $redirectTo = $request->get('redirect') ?? '/dashboard';
            return $response->redirect($redirectTo);
        }
        
        return \Core\View::render('auth/login', [
            'error' => 'Credenciales inválidas. Por favor, verifica tu email y contraseña.',
            'email' => $credentials['email'],
            'tenants' => Tenant::where('is_active', true)->get(),
            'selected_tenant_id' => $tenantId
        ]);
    }

    
    public function logout(Request $request, Response $response) {
        $this->auth->logout();
        return $response->redirect('/login')
                       ->with('success', 'Sesión cerrada exitosamente');
    }
}