<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * What the system called a "department" is a specialization (التخصص): it is renamed everywhere,
 * with its requirements, pivot, foreign keys, indexes, settings columns and permissions, so the
 * name "department" is free for what is now called a section (الشعبة).
 */
return new class extends Migration
{
    /**
     * @var array<string, string>
     */
    private const TABLES = [
        'departments' => 'specializations',
        'department_requirements' => 'specialization_requirements',
        'additional_fee_department' => 'additional_fee_specialization',
    ];

    /**
     * Columns to rename, keyed by the table's new name.
     *
     * @var array<string, array<string, string>>
     */
    private const COLUMNS = [
        'specialization_requirements' => ['department_id' => 'specialization_id'],
        'additional_fee_specialization' => ['department_id' => 'specialization_id'],
        'certificate_type_requirement' => ['department_requirement_id' => 'specialization_requirement_id'],
        'student_scores' => ['department_requirement_id' => 'specialization_requirement_id'],
        'academic_advisor_assignments' => ['department_id' => 'specialization_id'],
        'courses' => ['department_id' => 'specialization_id'],
        'registration_fees' => ['department_id' => 'specialization_id'],
        'registration_hour_limits' => ['department_id' => 'specialization_id'],
        'sections' => ['department_id' => 'specialization_id'],
        'student_fee_tickets' => ['department_id' => 'specialization_id'],
        'student_transfer_requests' => [
            'from_department_id' => 'from_specialization_id',
            'to_department_id' => 'to_specialization_id',
        ],
        'settings' => [
            'card_show_department' => 'card_show_specialization',
            'seat_show_department' => 'seat_show_specialization',
        ],
    ];

    public function up(): void
    {
        foreach (self::TABLES as $from => $to) {
            Schema::rename($from, $to);
        }

        foreach (self::COLUMNS as $table => $columns) {
            $this->renameColumns($table, $columns);
        }

        $this->renameStaleConstraints(array_keys(self::COLUMNS), 'department');
        $this->renamePermissions('department', 'specialization');
    }

    public function down(): void
    {
        foreach (self::COLUMNS as $table => $columns) {
            $this->renameColumns($table, array_flip($columns));
        }

        foreach (self::TABLES as $from => $to) {
            Schema::rename($to, $from);
        }

        $tables = array_map(fn (string $table): string => array_flip(self::TABLES)[$table] ?? $table, array_keys(self::COLUMNS));

        $this->renameStaleConstraints($tables, 'specialization');
        $this->renamePermissions('specialization', 'department');
    }

    /**
     * @param  array<string, string>  $columns
     */
    private function renameColumns(string $table, array $columns): void
    {
        Schema::table($table, function (Blueprint $blueprint) use ($columns) {
            foreach ($columns as $from => $to) {
                $blueprint->renameColumn($from, $to);
            }
        });
    }

    /**
     * Gives every foreign key and index whose name still carries the old word the name Laravel would
     * give it today. SQLite foreign keys have no name, so only MySQL's are recreated.
     *
     * @param  list<string>  $tables
     */
    private function renameStaleConstraints(array $tables, string $staleWord): void
    {
        foreach ($tables as $table) {
            $staleForeignKeys = Schema::getConnection()->getDriverName() === 'sqlite'
                ? []
                : array_filter(
                    Schema::getForeignKeys($table),
                    fn (array $foreignKey): bool => str_contains($foreignKey['name'], $staleWord)
                        && $foreignKey['name'] !== $this->indexName($table, $foreignKey['columns'], 'foreign'),
                );

            Schema::table($table, function (Blueprint $blueprint) use ($staleForeignKeys) {
                foreach ($staleForeignKeys as $foreignKey) {
                    $blueprint->dropForeign($foreignKey['name']);
                }
            });

            foreach (Schema::getIndexes($table) as $index) {
                if ($index['primary'] || ! str_contains($index['name'], $staleWord)) {
                    continue;
                }

                $type = match (true) {
                    $index['unique'] => 'unique',
                    str_ends_with($index['name'], '_foreign') => 'foreign',
                    default => 'index',
                };

                $expectedName = $this->indexName($table, $index['columns'], $type);

                if ($index['name'] !== $expectedName) {
                    Schema::table($table, fn (Blueprint $blueprint) => $blueprint->renameIndex($index['name'], $expectedName));
                }
            }

            Schema::table($table, function (Blueprint $blueprint) use ($table, $staleForeignKeys) {
                foreach ($staleForeignKeys as $foreignKey) {
                    $blueprint->foreign($foreignKey['columns'], $this->indexName($table, $foreignKey['columns'], 'foreign'))
                        ->references($foreignKey['foreign_columns'])
                        ->on($foreignKey['foreign_table'])
                        ->onDelete($foreignKey['on_delete'])
                        ->onUpdate($foreignKey['on_update']);
                }
            });
        }
    }

    /**
     * Laravel's default name, or, when that passes MySQL's 64-character limit, the same name with the
     * table shortened to its initials (certificate_type_requirement → ctr).
     *
     * @param  list<string>  $columns
     */
    private function indexName(string $table, array $columns, string $type): string
    {
        $suffix = implode('_', $columns).'_'.$type;
        $name = $table.'_'.$suffix;

        if (strlen($name) > 64) {
            $name = implode('', array_map(fn (string $word): string => $word[0], explode('_', $table))).'_'.$suffix;
        }

        return strtolower(str_replace(['-', '.'], '_', $name));
    }

    private function renamePermissions(string $from, string $to): void
    {
        Permission::query()
            ->where('name', 'like', "%{$from}%")
            ->get()
            ->each(fn (Permission $permission) => $permission->update(['name' => str_replace($from, $to, $permission->name)]));

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
