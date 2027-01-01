<?php

$EM_CONF[$_EXTKEY] = [
    'title' => 'SlimPHP - TYPO3 Bridge',
    'description' => 'Provides an integration for SlimPHP for API calls in Frontend.',
    'category' => 'fe',
    'state' => 'stable',
    'author' => 'b13 GmbH',
    'author_email' => 'typo3@b13.com',
    'author_company' => 'b13 GmbH',
    'version' => '0.7.1',
    'constraints' => [
        'depends' => [
            'typo3' => '13.4.0-14.4.99',
            'extbase' => '13.4.0-14.4.99',
        ],
        'conflicts' => [],
        'suggests' => [],
    ],
];
