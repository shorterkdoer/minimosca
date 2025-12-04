<?php
use Database\Migration;

class Migration_20250101_000000_Create_Initial_Tables extends Migration {
    public function up() {
        // Tabla de tenants (empresas/clientes)
        echo "tabla: tenants\n";
        $this->createTable('tenants', function($table) {
            $table->id();
            $table->string('name');
            $table->string('domain')->unique();
            $table->string('database_name');
            $table->string('database_host')->default('localhost');
            $table->string('database_username')->nullable();
            $table->string('database_password')->nullable();
            $table->boolean('is_active')->default(true);
            $table->text('config')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        // Tabla de usuarios - CORREGIDA
        echo "tabla: users\n";
        $this->createTable('users', function($table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->boolean('is_active')->default(true);
            $table->boolean('is_super_admin')->default(false);
            $table->string('remember_token')->nullable();
            $table->timestamp('remember_token_expires')->nullable();
            $table->bigInteger('tenant_id')->nullable()->unsigned(); // CORREGIDO
            $table->timestamps();
            $table->softDeletes();

            // Clave foránea corregida
            $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('set null');
        });

        // Tabla de perfiles
        echo "tabla: profiles\n";
        $this->createTable('profiles', function($table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_super_admin')->default(false);
            $table->bigInteger('tenant_id')->unsigned();
            $table->timestamps();

            $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
            $table->unique(['name', 'tenant_id']);
            $table->index(['is_active', 'tenant_id']);
        });

        // Tabla de actividades (permisos)
        echo "tabla: activities\n";
        $this->createTable('activities', function($table) {
            $table->id();
            $table->string('name');
            $table->string('code')->unique(); // Código único para verificación
            $table->text('description')->nullable();
            $table->string('group'); // Grupo al que pertenece (users, products, etc.)
            $table->boolean('is_active')->default(true);
            $table->bigInteger('tenant_id')->nullable()->unsigned(); // Null para actividades globales
            $table->timestamps();

            $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
            $table->index(['code', 'is_active']);
            $table->index(['group', 'tenant_id']);
        });

        // Tabla intermedia: User - Profile
        echo "tabla: user_profiles\n";
        $this->createTable('user_profiles', function($table) {
            $table->id();
            $table->bigInteger('user_id')->unsigned();
            $table->bigInteger('profile_id')->unsigned();
            $table->bigInteger('tenant_id')->unsigned();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('profile_id')->references('id')->on('profiles')->onDelete('cascade');
            $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
            
            $table->unique(['user_id', 'profile_id', 'tenant_id']);
            $table->index(['user_id', 'is_active']);
        });

        // Tabla intermedia: Profile - Activities
        echo "tabla: profile_activities\n";
        $this->createTable('profile_activities', function($table) {
            $table->id();
            $table->bigInteger('profile_id')->unsigned();
            $table->bigInteger('activity_id')->unsigned();
            $table->timestamps();

            $table->foreign('profile_id')->references('id')->on('profiles')->onDelete('cascade');
            $table->foreign('activity_id')->references('id')->on('activities')->onDelete('cascade');
            
            $table->unique(['profile_id', 'activity_id']);
        });

        // Tabla de logs de acceso
        echo "tabla: login_logs\n";
        $this->createTable('login_logs', function($table) {
            $table->id();
            $table->bigInteger('user_id')->unsigned();
            $table->string('ip_address', 45);
            $table->text('user_agent')->nullable();
            $table->timestamp('login_at')->useCurrent();
            $table->timestamp('logout_at')->nullable();

            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->index(['user_id', 'login_at']);
            $table->index('ip_address');
        });

        // Tabla para migraciones (ya existe, pero la incluimos por seguridad)
        $this->createTableIfNotExists('migrations');
    }

    public function down() {
        $this->dropTable('login_logs');
        $this->dropTable('profile_activities');
        $this->dropTable('user_profiles');
        $this->dropTable('activities');
        $this->dropTable('profiles');
        $this->dropTable('users');
        $this->dropTable('tenants');
    }

    private function createTableIfNotExists($tableName) {
        $checkSql = "SHOW TABLES LIKE '{$tableName}'";
        $result = $this->connection->query($checkSql);
        
        if (empty($result)) {
            $sql = "CREATE TABLE IF NOT EXISTS `{$tableName}` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `migration` VARCHAR(255) NOT NULL,
                `batch` INT NOT NULL,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
            
            $this->connection->execute($sql);
        }
    }
}