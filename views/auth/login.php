<?php $this->layout('layouts/app', ['title' => 'Iniciar Sesión']) ?>

<?php $this->start('main') ?>
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white text-center">
                    <h4 class="mb-0">
                        <i class="bi bi-box-arrow-in-right"></i>
                        Iniciar Sesión
                    </h4>
                    <small class="opacity-75">Minimosca PHP Framework</small>
                </div>
                <div class="card-body p-4">
                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="bi bi-exclamation-triangle-fill"></i>
                            <?=$this->e($error)?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if (isset($success)): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="bi bi-check-circle-fill"></i>
                            <?=$this->e($success)?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="/login" id="loginForm">
                        <?=$this->form()->csrf()?>
                        
                        <div class="mb-3">
                            <label for="email" class="form-label">
                                <i class="bi bi-envelope-fill"></i> Correo Electrónico
                            </label>
                            <input type="email" 
                                   class="form-control form-control-lg <?=isset($error) ? 'is-invalid' : ''?>" 
                                   id="email" 
                                   name="email" 
                                   value="<?=$this->e($email ?? '')?>" 
                                   placeholder="usuario@ejemplo.com"
                                   required
                                   autofocus>
                            <div class="invalid-feedback">
                                Por favor ingresa un correo electrónico válido.
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label">
                                <i class="bi bi-lock-fill"></i> Contraseña
                            </label>
                            <div class="input-group">
                                <input type="password" 
                                       class="form-control form-control-lg <?=isset($error) ? 'is-invalid' : ''?>" 
                                       id="password" 
                                       name="password" 
                                       placeholder="Ingresa tu contraseña"
                                       required>
                                <button type="button" class="btn btn-outline-secondary" id="togglePassword">
                                    <i class="bi bi-eye-fill" id="toggleIcon"></i>
                                </button>
                                <div class="invalid-feedback">
                                    La contraseña es requerida.
                                </div>
                            </div>
                        </div>

                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="remember" name="remember" value="1">
                            <label class="form-check-label" for="remember">
                                Recordar sesión
                            </label>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary btn-lg" id="loginButton">
                                <i class="bi bi-box-arrow-in-right"></i>
                                <span id="loginText">Iniciar Sesión</span>
                                <div class="spinner-border spinner-border-sm d-none" id="loginSpinner" role="status">
                                    <span class="visually-hidden">Cargando...</span>
                                </div>
                            </button>
                        </div>

                        <?php if (isset($tenants) && count($tenants) > 0): ?>
                        <div class="mb-3">
                            <label class="form-label mt-3">
                                <i class="bi bi-building"></i> Seleccionar Tenant
                            </label>
                            <select class="form-select" name="tenant_id">
                                <option value="">-- Seleccionar Empresa --</option>
                                <?php foreach ($tenants as $tenant): ?>
                                    <option value="<?=$tenant->id?>" <?=($selected_tenant_id ?? '') == $tenant->id ? 'selected' : ''?>>
                                        <?=$this->e($tenant->name)?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php endif; ?>
                    </form>

                    <div class="text-center mt-4">
                        <div class="d-flex justify-content-center gap-3">
                            <a href="/password/reset" class="text-decoration-none">
                                <i class="bi bi-key-fill"></i> ¿Olvidaste tu contraseña?
                            </a>
                        </div>
                    </div>
                </div>
                <div class="card-footer text-center text-muted">
                    <small>
                        &copy; <?=date('Y')?> Light PHP Framework. 
                        <span class="text-primary">v1.0.0</span>
                    </small>
                </div>
            </div>

            <!-- Información de demo (solo en desarrollo) -->
            <?php if (($_SERVER['APP_ENV'] ?? 'production') === 'development'): ?>
            <div class="card mt-4 border-warning">
                <div class="card-header bg-warning text-dark">
                    <h6 class="mb-0">
                        <i class="bi bi-info-circle-fill"></i> Credenciales de Demo
                    </h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <strong>Super Admin:</strong><br>
                            <small>admin@framework.local / admin123</small>
                        </div>
                        <div class="col-md-6">
                            <strong>Usuario Demo:</strong><br>
                            <small>usuario@ejemplo.local / admin123</small>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
.card {
    border: none;
    border-radius: 15px;
}

.card-header {
    border-radius: 15px 15px 0 0 !important;
    border: none;
}

.btn-primary {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border: none;
    border-radius: 10px;
    padding: 12px;
    font-weight: 600;
}

.btn-primary:hover {
    background: linear-gradient(135deg, #764ba2 0%, #667eea 100%);
    transform: translateY(-1px);
    box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
}

.form-control {
    border-radius: 10px;
    padding: 12px;
    border: 2px solid #e9ecef;
    transition: all 0.3s;
}

.form-control:focus {
    border-color: #667eea;
    box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
}

.alert {
    border-radius: 10px;
    border: none;
}

body {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    min-height: 100vh;
    display: flex;
    align-items: center;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Toggle password visibility
    const togglePassword = document.getElementById('togglePassword');
    const passwordInput = document.getElementById('password');
    const toggleIcon = document.getElementById('toggleIcon');
    
    togglePassword.addEventListener('click', function() {
        const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
        passwordInput.setAttribute('type', type);
        
        toggleIcon.classList.toggle('bi-eye-fill');
        toggleIcon.classList.toggle('bi-eye-slash-fill');
    });

    // Form submission
    const loginForm = document.getElementById('loginForm');
    const loginButton = document.getElementById('loginButton');
    const loginText = document.getElementById('loginText');
    const loginSpinner = document.getElementById('loginSpinner');
    
    loginForm.addEventListener('submit', function() {
        loginText.classList.add('d-none');
        loginSpinner.classList.remove('d-none');
        loginButton.disabled = true;
    });

    // Auto-focus en el campo de email
    document.getElementById('email')?.focus();

    // Efectos de entrada
    const card = document.querySelector('.card');
    if (card) {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        
        setTimeout(() => {
            card.style.transition = 'all 0.5s ease';
            card.style.opacity = '1';
            card.style.transform = 'translateY(0)';
        }, 100);
    }
});
</script>
<?php $this->stop() ?>