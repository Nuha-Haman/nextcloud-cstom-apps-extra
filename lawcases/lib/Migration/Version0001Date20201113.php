<?php

declare(strict_types=1);

namespace OCA\LawCases\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\Migration\SimpleMigrationStep;
use OCP\Migration\IOutput;

class Version0001Date20201113 extends SimpleMigrationStep {

	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options) {
		/** @var ISchemaWrapper $schema */
		$schema = $schemaClosure();

		if (!$schema->hasTable('lawcases_cases')) {
			$table = $schema->createTable('lawcases_cases');
			$table->addColumn('id', 'integer', [
				'autoincrement' => true,
				'notnull' => true,
			]);
			$table->addColumn('title', 'string', [
				'length' => 255,
				'notnull' => true,
			]);
			$table->addColumn('client_name', 'string', [
				'length' => 255,
				'notnull' => false,
			]);
			$table->addColumn('client_contact_id', 'string', [
				'length' => 255,
				'notnull' => false,
			]);
			$table->addColumn('case_type', 'string', [
				'length' => 100,
				'notnull' => false,
			]);
			$table->addColumn('status', 'string', [
				'length' => 50,
				'notnull' => true,
				'default' => 'open',
			]);
			$table->addColumn('priority', 'string', [
				'length' => 50,
				'notnull' => false,
				'default' => 'Normal',
			]);
			$table->addColumn('description', 'text', [
				'notnull' => false,
			]);
			$table->addColumn('fee', 'integer', [
				'notnull' => false,
			]);
			$table->addColumn('currency', 'string', [
				'length' => 10,
				'notnull' => false,
				'default' => 'USD',
			]);
			$table->addColumn('next_hearing', 'datetime', [
				'notnull' => false,
			]);
			$table->addColumn('created_by', 'string', [
				'length' => 64,
				'notnull' => true,
			]);
			$table->addColumn('assigned_to', 'string', [
				'length' => 64,
				'notnull' => false,
			]);
			$table->addColumn('calendar_event_id', 'string', [
				'length' => 255,
				'notnull' => false,
			]);
			$table->addColumn('created_at', 'datetime', [
				'notnull' => true,
			]);
			$table->addColumn('updated_at', 'datetime', [
				'notnull' => true,
			]);

			$table->setPrimaryKey(['id']);
			$table->addIndex(['status'], 'lawcases_status_idx');
			$table->addIndex(['created_by'], 'lawcases_created_by_idx');
		}

		// Create contacts table
		if (!$schema->hasTable('lawcases_contacts')) {
			$table = $schema->createTable('lawcases_contacts');
			$table->addColumn('id', 'integer', [
				'autoincrement' => true,
				'notnull' => true,
			]);
			$table->addColumn('case_id', 'integer', [
				'notnull' => true,
			]);
			$table->addColumn('name', 'string', [
				'length' => 255,
				'notnull' => true,
			]);
			$table->addColumn('role', 'string', [
				'length' => 100,
				'notnull' => false,
			]);
			$table->addColumn('email', 'string', [
				'length' => 255,
				'notnull' => false,
			]);
			$table->addColumn('created_at', 'datetime', [
				'notnull' => true,
			]);
			$table->setPrimaryKey(['id']);
			$table->addIndex(['case_id'], 'lawcases_contacts_case_idx');
		}

		// Create events table
		if (!$schema->hasTable('lawcases_events')) {
			$table = $schema->createTable('lawcases_events');
			$table->addColumn('id', 'integer', [
				'autoincrement' => true,
				'notnull' => true,
			]);
			$table->addColumn('case_id', 'integer', [
				'notnull' => true,
			]);
			$table->addColumn('title', 'string', [
				'length' => 255,
				'notnull' => true,
			]);
			$table->addColumn('start', 'datetime', [
				'notnull' => false,
			]);
			$table->addColumn('end', 'datetime', [
				'notnull' => false,
			]);
			$table->addColumn('description', 'text', [
				'notnull' => false,
			]);
			$table->addColumn('created_at', 'datetime', [
				'notnull' => true,
			]);
			$table->setPrimaryKey(['id']);
			$table->addIndex(['case_id'], 'lawcases_events_case_idx');
		}

		// Create documents table
		if (!$schema->hasTable('lawcases_documents')) {
			$table = $schema->createTable('lawcases_documents');
			$table->addColumn('id', 'integer', [
				'autoincrement' => true,
				'notnull' => true,
			]);
			$table->addColumn('case_id', 'integer', [
				'notnull' => true,
			]);
			$table->addColumn('name', 'string', [
				'length' => 255,
				'notnull' => true,
			]);
			$table->addColumn('path', 'string', [
				'length' => 500,
				'notnull' => false,
			]);
			$table->addColumn('size', 'integer', [
				'notnull' => false,
			]);
			$table->addColumn('uploaded_at', 'datetime', [
				'notnull' => true,
			]);
			$table->setPrimaryKey(['id']);
			$table->addIndex(['case_id'], 'lawcases_documents_case_idx');
		}

		// Create history table
		if (!$schema->hasTable('lawcases_history')) {
			$table = $schema->createTable('lawcases_history');
			$table->addColumn('id', 'integer', [
				'autoincrement' => true,
				'notnull' => true,
			]);
			$table->addColumn('case_id', 'integer', [
				'notnull' => true,
			]);
			$table->addColumn('action', 'string', [
				'length' => 255,
				'notnull' => true,
			]);
			$table->addColumn('user', 'string', [
				'length' => 64,
				'notnull' => false,
			]);
			$table->addColumn('created_at', 'datetime', [
				'notnull' => true,
			]);
			$table->setPrimaryKey(['id']);
			$table->addIndex(['case_id'], 'lawcases_history_case_idx');
		}

		return $schema;
	}
}
