<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Agregar telegram_chat_id a users si no existe
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'telegram_chat_id')) {
                $table->string('telegram_chat_id', 100)->nullable()->after('phone');
            }
        });

        // 2. Tabla de configuración por grupos de alertas
        if (!Schema::hasTable('alerta_grupos')) {
            Schema::create('alerta_grupos', function (Blueprint $table) {
                $table->id();
                $table->string('clave', 50)->unique();
                $table->string('nombre', 100);
                $table->text('descripcion')->nullable();
                $table->string('icono', 60)->default('ti-bell-ringing');
                $table->string('color', 30)->default('primary');
                $table->boolean('activo')->default(true);
                $table->boolean('canal_sistema')->default(true);
                $table->boolean('canal_email')->default(true);
                $table->boolean('canal_telegram')->default(true);
                $table->json('roles_sistema')->nullable();
                $table->json('usuarios_sistema_ids')->nullable();
                $table->json('correos_adicionales')->nullable();
                $table->json('telegram_destinatarios')->nullable();
                $table->timestamps();
            });
        }

        // 3. Tabla de configuración global de canales (Telegram / Email)
        if (!Schema::hasTable('alerta_configuracion_global')) {
            Schema::create('alerta_configuracion_global', function (Blueprint $table) {
                $table->id();
                $table->text('telegram_bot_token')->nullable();
                $table->string('telegram_chat_id_default', 100)->nullable();
                $table->boolean('telegram_activo')->default(true);
                $table->boolean('email_activo')->default(true);
                $table->string('email_remitente', 255)->nullable();
                $table->string('email_nombre', 255)->nullable();
                $table->timestamps();
            });
        }

        // 4. Historial de envíos de alertas para auditoría y trazabilidad
        if (!Schema::hasTable('alerta_envios_historial')) {
            Schema::create('alerta_envios_historial', function (Blueprint $table) {
                $table->id();
                $table->string('alerta_grupo_clave', 50)->index();
                $table->string('titulo', 255);
                $table->text('mensaje');
                $table->json('canales')->nullable();
                $table->string('estado', 50)->default('exitoso');
                $table->json('detalles')->nullable();
                $table->string('modelo_tipo', 100)->nullable();
                $table->unsignedBigInteger('modelo_id')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('alerta_envios_historial');
        Schema::dropIfExists('alerta_configuracion_global');
        Schema::dropIfExists('alerta_grupos');

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'telegram_chat_id')) {
                $table->dropColumn('telegram_chat_id');
            }
        });
    }
};
