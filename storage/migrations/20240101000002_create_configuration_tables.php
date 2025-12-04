<?php
use Database\Migration;

class Migration_20240101000002_Create_Configuration_Tables extends Migration {
    public function up() {
        // Configuración global del sistema (Minimosca)
        $this->createTable('system_config', function($table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->enum('type', ['string', 'integer', 'boolean', 'array', 'json'])->default('string');
            $table->string('group')->default('general');
            $table->text('description')->nullable();
            $table->boolean('is_public')->default(false);
            $table->boolean('is_editable')->default(true);
            $table->text('validation_rules')->nullable();
            $table->timestamps();
            
            $table->index(['key', 'group']);
        });

        // Configuración por tenant
        $this->createTable('tenant_config', function($table) {
            $table->id();
            $table->bigInteger('tenant_id')->unsigned();
            $table->string('key');
            $table->text('value')->nullable();
            $table->enum('type', ['string', 'integer', 'boolean', 'array', 'json'])->default('string');
            $table->string('group')->default('general');
            $table->text('description')->nullable();
            $table->boolean('is_public')->default(false);
            $table->boolean('is_editable')->default(true);
            $table->timestamps();

            $table->foreign('tenant_id')->references('tenants')->on('id')->onDelete('cascade');
            $table->unique(['tenant_id', 'key']);
            $table->index(['tenant_id', 'group']);
        });

        // Preferencias de usuario
        $this->createTable('user_preferences', function($table) {
            $table->id();
            $table->bigInteger('user_id')->unsigned();
            $table->string('key');
            $table->text('value')->nullable();
            $table->enum('type', ['string', 'integer', 'boolean', 'array', 'json'])->default('string');
            $table->string('category')->default('general');
            $table->timestamps();

            $table->foreign('user_id')->references('users')->on('id')->onDelete('cascade');
            $table->unique(['user_id', 'key']);
            $table->index(['user_id', 'category']);
        });

        // Insertar configuraciones por defecto
        $this->seedDefaultConfigurations();
    }

    public function down() {
        $this->dropTable('user_preferences');
        $this->dropTable('tenant_config');
        $this->dropTable('system_config');
    }

    private function seedDefaultConfigurations() {
        // Configuraciones globales de Minimosca
        $systemConfigs = [
            [
                'key' => 'app.name',
                'value' => 'Minimosca Framework',
                'type' => 'string',
                'group' => 'app',
                'description' => 'Nombre de la aplicación',
                'is_public' => true,
                'is_editable' => true
            ],
            [
                'key' => 'app.theme',
                'value' => 'default',
                'type' => 'string',
                'group' => 'app',
                'description' => 'Tema visual del sistema',
                'is_public' => true,
                'is_editable' => true
            ],
            [
                'key' => 'security.password_min_length',
                'value' => '8',
                'type' => 'integer',
                'group' => 'security',
                'description' => 'Longitud mínima de contraseñas',
                'is_public' => false,
                'is_editable' => true
            ],
            [
                'key' => 'ui.default_records_per_page',
                'value' => '25',
                'type' => 'integer',
                'group' => 'ui',
                'description' => 'Registros por página por defecto',
                'is_public' => true,
                'is_editable' => true
            ],
            [
                'key' => 'multi_tenant.enabled',
                'value' => 'true',
                'type' => 'boolean',
                'group' => 'multi_tenant',
                'description' => 'Habilitar funcionalidad multi-tenant',
                'is_public' => false,
                'is_editable' => false
            ]
        ];

        foreach ($systemConfigs as $config) {
            $this->connection->execute(
                "INSERT INTO system_config (key, value, type, group, description, is_public, is_editable, created_at, updated_at) 
                 VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW())",
                [$config['key'], $config['value'], $config['type'], $config['group'], 
                 $config['description'], $config['is_public'], $config['is_editable']]
            );
        }

        echo "✅ Configuraciones por defecto insertadas\n";
    }
}