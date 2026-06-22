<?php

return [
	'routes' => [
		['name' => 'page#index', 'url' => '/', 'verb' => 'GET'],
		['name' => 'page#caladd', 'url' => '/caladd', 'verb' => 'POST'],
		['name' => 'page#formbase', 'url' => '/form', 'verb' => 'GET'],
		['name' => 'page#formbasepost', 'url' => '/form', 'verb' => 'POST'],

		['name' => 'page#form', 'url' => '/pub/{token}/form', 'verb' => 'GET'],
		['name' => 'page#formpost', 'url' => '/pub/{token}/form', 'verb' => 'POST'],
        ['name' => 'page#cncf', 'url' => '/pub/{token}/cncf', 'verb' => 'GET'],
        ['name' => 'page#cncfpost', 'url' => '/pub/{token}/cncf', 'verb' => 'POST'],

		['name' => 'page#formemb', 'url' => '/embed/{token}/form', 'verb' => 'GET'],
		['name' => 'page#formpostemb', 'url' => '/embed/{token}/form', 'verb' => 'POST'],
        ['name' => 'page#cncfemb', 'url' => '/embed/{token}/cncf', 'verb' => 'GET'],
        ['name' => 'page#cncfembpost', 'url' => '/embed/{token}/cncf', 'verb' => 'POST'],

		['name' => 'state#index', 'url' => '/state', 'verb' => 'POST'],

		['name' => 'calendars#calgetweek', 'url' => '/calgetweek', 'verb' => 'POST'],
		['name' => 'calendars#callist', 'url' => '/callist', 'verb' => 'GET'],

        ['name' => 'dir#index', 'url' => '/dir/{token}', 'verb' => 'GET'],
		['name' => 'dir#indexbase', 'url' => '/dir', 'verb' => 'GET'],
        ['name' => 'dir#indexv1', 'url' => '/pub/{token}/dir', 'verb' => 'GET'], # v1 legacy

		['name' => 'debug#index', 'url' => '/debug', 'verb' => 'POST'],

		// --- Organizer approval (public, token-based) ---
		// GET shows a confirmation landing page (no state change — safe against
		// email link prefetching/scanners); POST performs the actual action.
		['name' => 'organizer_action#approveConfirm', 'url' => '/approve/{token}', 'verb' => 'GET'],
		['name' => 'organizer_action#approve',        'url' => '/approve/{token}', 'verb' => 'POST'],
		['name' => 'organizer_action#rejectConfirm',  'url' => '/reject/{token}',  'verb' => 'GET'],
		['name' => 'organizer_action#reject',         'url' => '/reject/{token}',  'verb' => 'POST'],

		// --- Pending overview (authenticated) ---
		['name' => 'pending_overview#index',   'url' => '/pending',          'verb' => 'GET'],
		['name' => 'pending_overview#count',   'url' => '/pending/count',    'verb' => 'GET'],
		['name' => 'pending_overview#approve', 'url' => '/pending/approve',  'verb' => 'POST'],
		['name' => 'pending_overview#reject',  'url' => '/pending/reject',   'verb' => 'POST'],

		// --- Mail templates (authenticated, REST) ---
		['name' => 'template#index',   'url' => '/templates',         'verb' => 'GET'],
		['name' => 'template#create',  'url' => '/templates',         'verb' => 'POST'],
		['name' => 'template#export',  'url' => '/templates/export',  'verb' => 'GET'],
		['name' => 'template#import',  'url' => '/templates/import',  'verb' => 'POST'],
		['name' => 'template#update',  'url' => '/templates/{id}',    'verb' => 'PUT'],
		['name' => 'template#destroy', 'url' => '/templates/{id}',    'verb' => 'DELETE'],

		// --- Template assignments per page ---
		['name' => 'template#assignments',   'url' => '/pages/{pageId}/template-assignments', 'verb' => 'GET'],
		['name' => 'template#setAssignment', 'url' => '/pages/{pageId}/template-assignments', 'verb' => 'POST'],

		// --- Custom fields (authenticated, REST) ---
		['name' => 'custom_field#index',   'url' => '/pages/{pageId}/fields',      'verb' => 'GET'],
		['name' => 'custom_field#create',  'url' => '/pages/{pageId}/fields',      'verb' => 'POST'],
		['name' => 'custom_field#update',  'url' => '/pages/fields/{id}',          'verb' => 'PUT'],
		['name' => 'custom_field#destroy', 'url' => '/pages/fields/{id}',          'verb' => 'DELETE'],
	]
];
