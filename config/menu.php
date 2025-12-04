<?php



return [
		[
		'label' => 'Dashboard',
		'icon' => 'home',
		'url'
		=> '/dashboard',
		'perm' => null, // público para logueados
		],
		[
		'label' => 'Clientes',
		'icon' => 'users',
		'url'
		=> '/clientes',
		'perm' => 'clientes.index', // requiere permiso
		],
		[
		'label' => 'Pedidos',
		'icon' => 'list',
		'url'
		=> '/pedidos',
		'perm' => 'pedidos.index',
		'children' => [
		['label'=>'Nuevo
		pedido','url'=>'/pedidos/crear','perm'=>'pedidos.create']
		]
		],
		[
		'label' => 'Administración',
		'icon' => 'settings',
		'perm' => 'admin.access',
		'children' => [
		['label'=>'Usuarios','url'=>'/admin/usuarios','perm'=>'usuarios.index'],
		['label'=>'Roles','url'=>'/admin/roles','perm'=>'roles.index'],
		['label'=>'Tenants','url'=>'/admin/tenants','perm'=>'tenants.index'],
		]
		]

    [
        'label' => 'Especialidades',
        'icon'  => 'list',
        'url'   => '/especialidades',
        'perm'  => 'especialidades.index',
    ],


    [
        'label' => 'Pacientes',
        'icon'  => 'list',
        'url'   => '/pacientes',
        'perm'  => 'pacientes.index',
    ],


    [
        'label' => 'Profesionales',
        'icon'  => 'list',
        'url'   => '/profesionales',
        'perm'  => 'profesionales.index',
    ],

\n    [
        'label' => 'Consultas',
        'icon'  => 'list',
        'url'   => '/consultas',
        'perm'  => 'consultas.index',
    ],
\n];
