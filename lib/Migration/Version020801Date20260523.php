<?php

declare(strict_types=1);

namespace OCA\Appointments\Migration;

use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

class Version020801Date20260523 extends SimpleMigrationStep
{
    public function changeSchema(IOutput $output, \Closure $schemaClosure, array $options): ?ISchemaWrapper
    {
        /** @var ISchemaWrapper $schema */
        $schema = $schemaClosure();

        // --- appt_template_assignments ---
        // Maps an appointment page + template type to a specific user mail template.
        // Fallback chain when no row exists: system default template.
        if (!$schema->hasTable('appt_template_assignments')) {
            $table = $schema->createTable('appt_template_assignments');
            $table->addColumn('id', Types::BIGINT, ['autoincrement' => true, 'notnull' => true, 'unsigned' => true]);
            $table->addColumn('user_id', Types::STRING, ['notnull' => true, 'length' => 64]);
            $table->addColumn('page_id', Types::STRING, ['notnull' => true, 'length' => 64]);
            $table->addColumn('type', Types::STRING, ['notnull' => true, 'length' => 32]);
            $table->addColumn('template_id', Types::BIGINT, ['notnull' => true, 'unsigned' => true]);
            // Explicit short PK name — the auto-generated one exceeds Nextcloud's
            // 30-char identifier limit for this long table name.
            $table->setPrimaryKey(['id'], 'appt_tpl_asgn_pk');
            $table->addUniqueIndex(['user_id', 'page_id', 'type'], 'appt_tpl_assign_unique_idx');
            $table->addIndex(['user_id', 'page_id'], 'appt_tpl_assign_page_idx');
        }

        // --- mail_templates html_body (HTML email support) ---
        if ($schema->hasTable('appt_mail_templates')) {
            $table = $schema->getTable('appt_mail_templates');
            if (!$table->hasColumn('html_body')) {
                $table->addColumn('html_body', Types::TEXT, ['notnull' => false, 'length' => 65535, 'default' => null]);
            }
        }

        return $schema;
    }
}
