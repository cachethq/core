<?php

return [
    'title' => 'Incidents',
    'resource_label' => 'Incident|Incidents',
    'status' => [
        'investigating' => 'En cours d’investigation',
        'identified' => 'Problème identifié',
        'watching' => 'En surveillance',
        'fixed' => 'Résolu',
        'reported' => 'Signalé',
    ],
    'edit_button' => 'Modifier l’incident',
    'new_button' => 'Nouvel incident',
    'no_incidents_reported' => 'Aucun incident signalé.',
    'affected_components_header' => 'Composants affectés',
    'timeline' => [
        'past_incidents_header' => 'Chronologie des incidents',
        'recent_incidents_header' => 'Incidents récents',
        'no_incidents_reported_between' => 'Aucun incident signalé entre :from et :to',
        'navigate' => [
            'previous' => 'Précédent',
            'today' => 'Aujourd’hui',
            'next' => 'Suivant',
            'timeline' => 'Retour à la chronologie',
        ],
    ],
    'list' => [
        'headers' => [
            'name' => 'Nom',
            'status' => 'Statut',
            'visible' => 'Visible',
            'pinned' => 'Épingler en haut',
            'occurred_at' => 'Survenu le',
            'published_at' => 'Publié le',
            'notified_subscribers' => 'Abonnés notifiés',
            'created_at' => 'Créé le',
            'updated_at' => 'Mis à jour le',
            'deleted_at' => 'Supprimé le',
        ],
        'published_now' => 'Publié',
        'filters' => [
            'scheduled' => 'Programmé (pas encore publié)',
        ],
        'actions' => [
            'record_update' => 'Enregistrer une mise à jour',
            'view_incident' => 'Voir l’incident',
        ],
        'empty_state' => [
            'heading' => 'Incidents',
            'description' => 'Les incidents servent à communiquer et suivre l’état de vos services.',
        ],
    ],
    'form' => [
        'name_label' => 'Nom',
        'status_label' => 'Statut',
        'message_label' => 'Message',
        'occurred_at_label' => 'Survenu le',
        'occurred_at_helper' => 'L’horodatage de création de l’incident sera utilisé si laissé vide.',
        'published_at_label' => 'Publié le',
        'published_at_helper' => 'Programmez l’incident pour qu’il apparaisse sur la page d’état à une date future. Masqué à tous jusqu’à cette date. Laissez vide pour publier immédiatement.',
        'visible_label' => 'Visible',
        'user_label' => 'Utilisateur',
        'user_helper' => 'L’utilisateur ayant signalé l’incident.',
        'notifications_label' => 'Notifier les abonnés ?',
        'pin_incident_label' => 'Épingler l’incident en haut de la page d’état.',
        'guid_label' => 'UUID de l’incident',
        'add_component' => [
            'action_label' => 'Ajouter un composant',
            'header' => 'Composants',
            'component_label' => 'Composant',
            'status_label' => 'Statut',
        ],
    ],
    'record_update' => [
        'success_title' => 'Mise à jour enregistrée',
        'success_body' => 'Vous avez publié une mise à jour concernant l’incident « :name ».',
        'form' => [
            'message_label' => 'Message',
            'status_label' => 'Statut',
            'user_label' => 'Utilisateur',
            'user_helper' => 'Qui a signalé cet incident.',
        ],
    ],
    'overview' => [
        'open_incidents_label' => 'Incidents ouverts',
        'open_incidents_description' => 'Incidents qui n’ont pas été résolus.',
    ],
];
