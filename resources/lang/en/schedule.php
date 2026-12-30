<?php

return [
    'resource_label' => 'Schedule|Schedules',
    'list' => [
        'headers' => [
            'name' => 'Name',
            'status' => 'Status',
            'scheduled_at' => 'Scheduled at',
            'completed_at' => 'Completed at',
            'published_at' => 'Published at',
            'created_at' => 'Created at',
            'updated_at' => 'Updated at',
            'deleted_at' => 'Deleted at',
        ],
        'published_now' => 'Published',
        'filters' => [
            'scheduled' => 'Scheduled (not yet published)',
        ],
        'empty_state' => [
            'heading' => 'Schedules',
            'description' => 'Plan and schedule your maintenance.',
        ],
        'actions' => [
            'record_update' => 'Record update',
            'complete' => 'Complete maintenance',
        ],
    ],
    'form' => [
        'name_label' => 'Name',
        'message_label' => 'Message',
        'scheduled_at_label' => 'Scheduled at',
        'scheduled_at_helper' => 'When the maintenance window begins.',
        'completed_at_label' => 'Completed at',
        'completed_at_helper' => 'When the maintenance window is expected to end.',
        'published_at_label' => 'Published at',
        'published_at_helper' => 'Schedule the maintenance to appear on the status page at a future date. Hidden from everyone until then. Leave empty to publish immediately.',
        'notify_subscribers_label' => 'Notify subscribers of this maintenance.',
        'notifications_helper' => 'Email subscribers about this scheduled maintenance and its updates.',
        'meta_label' => 'Meta',
        'add_component' => [
            'action_label' => 'Add component',
            'header' => 'Affected components',
            'component_label' => 'Component',
            'status_label' => 'Status during maintenance',
        ],
    ],
    'add_update' => [
        'new_update_label' => 'New update',
        'success_title' => 'Update recorded',
        'success_body' => 'You posted a new update to :name.',
        'form' => [
            'message_label' => 'Message',
            'completed_at_label' => 'Completed at',
        ],
    ],
    'status' => [
        'upcoming' => 'Upcoming',
        'in_progress' => 'In progress',
        'complete' => 'Complete',
    ],
    'planned_maintenance_header' => 'Planned maintenance',
    'upcoming_maintenance' => 'Upcoming maintenance',
    'maintenance_in_progress' => 'Maintenance in progress',
    'starts' => 'Starts',
    'started' => 'Started',
    'expected_end' => 'Expected end',
    'completed' => 'Completed',
    'updates' => 'Updates',
    'duration_after_publication' => ':duration after notice was published',
];
