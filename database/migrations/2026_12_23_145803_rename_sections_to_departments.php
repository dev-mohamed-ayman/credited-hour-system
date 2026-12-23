<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * What the system called a "section" is a department (الشعبة): it is renamed with its pivots, foreign
 * keys, indexes, settings columns and permissions. "Section" now only means the student's group
 * number (السكشن: students.section_number, lecture_schedules.section_numbers) and page parts
 * ("{module}.section.{key}" permissions), which keep their names.
 */
return new class extends Migration
{
    /**
     * @var array<string, string>
     */
    private const TABLES = [
        'sections' => 'departments',
        'additional_fee_section' => 'additional_fee_department',
        'certificate_type_section' => 'certificate_type_department',
        'course_section' => 'course_department',
        'lecture_schedule_section' => 'department_lecture_schedule',
        'level_section' => 'department_level',
    ];

    /**
     * Columns to rename, keyed by the table's new name.
     *
     * @var array<string, array<string, string>>
     */
    private const COLUMNS = [
        'additional_fee_department' => ['section_id' => 'department_id'],
        'certificate_type_department' => ['section_id' => 'department_id'],
        'course_department' => ['section_id' => 'department_id'],
        'department_lecture_schedule' => ['section_id' => 'department_id'],
        'department_level' => ['section_id' => 'department_id'],
        'academic_advisor_assignments' => ['section_id' => 'department_id'],
        'student_fee_tickets' => ['section_id' => 'department_id'],
        'students' => ['section_id' => 'department_id'],
        'student_transfer_requests' => [
            'from_section_id' => 'from_department_id',
            'to_section_id' => 'to_department_id',
        ],
        'settings' => [
            'card_show_section' => 'card_show_department',
            'seat_show_section' => 'seat_show_department',
        ],
    ];

    /**
     * @var array<string, string>
     */
    private const PERMISSIONS = [
        'sections.view' => 'departments.view',
        'sections.create' => 'departments.create',
        'sections.edit' => 'departments.edit',
        'sections.delete' => 'departments.delete',
        'students.column.section' => 'students.column.department',
    ];

    public function up(): void
    {
        foreach (self::TABLES as $from => $to) {
            Schema::rename($from, $to);
        }

        foreach (self::COLUMNS as $table => $columns) {
            $this->renameColumns($table, $columns);
        }

        $this->renameStaleConstraints([...array_values(self::TABLES), ...array_keys(self::COLUMNS)], 'section');
        $this->renamePermissions(self::PERMISSIONS);
    }

    public function down(): void
    {
        foreach (self::COLUMNS as $table => $columns) {
            $this->renameColumns($table, array_flip($columns));
        }

        foreach (self::TABLES as $from => $to) {
            Schema::rename($to, $from);
        }

        $oldNames = array_flip(self::TABLES);
        $tables = array_map(fn (string $table): string => $oldNames[$table] ?? $table, [...array_values(self::TABLES), ...array_keys(self::COLUMNS)]);

        $this->renameStaleConstraints($tables, 'department');
        $this->renamePermissions(array_flip(self::PERMISSIONS));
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
        foreach (array_unique($tables) as $table) {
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
     * table shortened to its initials (department_lecture_schedule → dls).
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

    /**
     * @param  array<string, string>  $names
     */
    private function renamePermissions(array $names): void
    {
        Permission::query()
            ->whereIn('name', array_keys($names))
            ->get()
            ->each(fn (Permission $permission) => $permission->update(['name' => $names[$permission->name]]));

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
