<?php

declare(strict_types=1);

namespace OCA\Appointments\Migration;

use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

class Version020800Date20260521 extends SimpleMigrationStep
{
    public function changeSchema(IOutput $output, \Closure $schemaClosure, array $options): ?ISchemaWrapper
    {
        /** @var ISchemaWrapper $schema */
        $schema = $schemaClosure();

        // --- appt_pending_actions ---
        if (!$schema->hasTable('appt_pending_actions')) {
            $table = $schema->createTable('appt_pending_actions');
            $table->addColumn('id', Types::BIGINT, ['autoincrement' => true, 'notnull' => true, 'unsigned' => true]);
            $table->addColumn('token', Types::STRING, ['notnull' => true, 'length' => 64]);
            $table->addColumn('type', Types::STRING, ['notnull' => true, 'length' => 16]);   // attendee | organizer
            $table->addColumn('action', Types::STRING, ['notnull' => true, 'length' => 16]); // confirm | approve | reject
            $table->addColumn('event_uri', Types::STRING, ['notnull' => true, 'length' => 255]);
            $table->addColumn('page_id', Types::STRING, ['notnull' => true, 'length' => 64]);
            $table->addColumn('user_id', Types::STRING, ['notnull' => true, 'length' => 64]);
            $table->addColumn('attendee_email', Types::STRING, ['notnull' => false, 'length' => 255]);
            $table->addColumn('attendee_name', Types::STRING, ['notnull' => false, 'length' => 255]);
            $table->addColumn('created_at', Types::BIGINT, ['notnull' => true, 'unsigned' => true]);
            $table->addColumn('expires_at', Types::BIGINT, ['notnull' => true, 'unsigned' => true]);
            $table->addColumn('status', Types::STRING, ['notnull' => true, 'length' => 16, 'default' => 'active']); // active | used | expired
            $table->setPrimaryKey(['id']);
            $table->addUniqueIndex(['token'], 'appt_pending_token_idx');
            $table->addIndex(['user_id', 'status'], 'appt_pending_user_status_idx');
        }

        // --- appt_mail_templates ---
        if (!$schema->hasTable('appt_mail_templates')) {
            $table = $schema->createTable('appt_mail_templates');
            $table->addColumn('id', Types::BIGINT, ['autoincrement' => true, 'notnull' => true, 'unsigned' => true]);
            $table->addColumn('user_id', Types::STRING, ['notnull' => true, 'length' => 64]);
            $table->addColumn('name', Types::STRING, ['notnull' => true, 'length' => 128]);
            $table->addColumn('type', Types::STRING, ['notnull' => true, 'length' => 32]);
            // types: thanks_page | attendee_confirm | organizer_notify | final_confirm | reject
            $table->addColumn('subject', Types::STRING, ['notnull' => true, 'length' => 512]);
            $table->addColumn('body', Types::TEXT, ['notnull' => true]);
            $table->addColumn('created_at', Types::BIGINT, ['notnull' => true, 'unsigned' => true]);
            $table->addColumn('updated_at', Types::BIGINT, ['notnull' => true, 'unsigned' => true]);
            $table->setPrimaryKey(['id']);
            $table->addIndex(['user_id', 'type'], 'appt_tpl_user_type_idx');
        }

        // --- appt_custom_fields ---
        if (!$schema->hasTable('appt_custom_fields')) {
            $table = $schema->createTable('appt_custom_fields');
            $table->addColumn('id', Types::BIGINT, ['autoincrement' => true, 'notnull' => true, 'unsigned' => true]);
            $table->addColumn('user_id', Types::STRING, ['notnull' => true, 'length' => 64]);
            $table->addColumn('page_id', Types::STRING, ['notnull' => true, 'length' => 64]);
            $table->addColumn('field_key', Types::STRING, ['notnull' => true, 'length' => 64]);
            $table->addColumn('field_type', Types::STRING, ['notnull' => true, 'length' => 32]);
            // types: text | dropdown | checkbox | date
            $table->addColumn('label', Types::STRING, ['notnull' => true, 'length' => 255]);
            // NB: Nextcloud's DB layer forbids BOOLEAN + NotNull (a false value
            // cannot be stored), so boolean columns must be nullable with a default.
            $table->addColumn('required', Types::BOOLEAN, ['notnull' => false, 'default' => false]);
            $table->addColumn('options', Types::TEXT, ['notnull' => false]);  // JSON for dropdown
            $table->addColumn('sort_order', Types::INTEGER, ['notnull' => true, 'default' => 0]);
            $table->setPrimaryKey(['id']);
            $table->addIndex(['user_id', 'page_id'], 'appt_cf_user_page_idx');
            $table->addUniqueIndex(['user_id', 'page_id', 'field_key'], 'appt_cf_unique_key_idx');
        }

        return $schema;
    }
}
