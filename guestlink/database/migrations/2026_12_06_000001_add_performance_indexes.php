<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $indexes = [
        ['service_requests', 'idx_sr_room_created_updated', ['room_id', 'created_at', 'updated_at']],
        ['service_requests', 'idx_sr_status_updated', ['status', 'updated_at']],
        ['service_requests', 'idx_sr_created_at', ['created_at']],
        ['service_requests', 'idx_sr_assigned_to', ['assigned_to']],
        ['service_requests', 'idx_sr_category_id', ['category_id']],
        ['food_orders', 'idx_fo_room_created_updated', ['room_id', 'created_at', 'updated_at']],
        ['food_orders', 'idx_fo_created_at', ['created_at']],
        ['food_order_items', 'idx_foi_order_id', ['food_order_id']],
        ['food_order_items', 'idx_foi_item_id', ['food_item_id']],
        ['food_items', 'idx_fi_cat_avail', ['food_category_id', 'is_available']],
        ['request_status_logs', 'idx_rsl_created_at', ['created_at']],
        ['food_order_status_logs', 'idx_fosl_created_at', ['created_at']],
        ['ticket_messages', 'idx_tm_sr_sender_read', ['service_request_id', 'sender_type', 'is_read']],
        ['ticket_messages', 'idx_tm_sender_created', ['sender_type', 'created_at']],
    ];

    public function up(): void
    {
        $driver = DB::getDriverName();

        foreach ($this->indexes as [$table, $name, $columns]) {
            if (!Schema::hasTable($table)) {
                continue;
            }
            if ($driver === 'sqlite') {
                $colsSql = implode(', ', array_map(fn($c) => "\"{$c}\"", $columns));
                DB::statement("CREATE INDEX IF NOT EXISTS \"{$name}\" ON \"{$table}\" ({$colsSql})");
            } else {
                try {
                    Schema::table($table, function ($t) use ($columns, $name) {
                        $t->index($columns, $name);
                    });
                } catch (\Throwable $e) {
                    // Index already exists
                }
            }
        }
    }

    public function down(): void
    {
        $driver = DB::getDriverName();

        foreach ($this->indexes as [$table, $name]) {
            if (!Schema::hasTable($table)) {
                continue;
            }
            if ($driver === 'sqlite') {
                DB::statement("DROP INDEX IF EXISTS \"{$name}\"");
            } else {
                try {
                    Schema::table($table, function ($t) use ($name) {
                        $t->dropIndex($name);
                    });
                } catch (\Throwable $e) {
                    // Ignore if already dropped
                }
            }
        }
    }
};
