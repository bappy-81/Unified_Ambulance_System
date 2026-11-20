<?php

return [
    'types' => [
        'critical' => 'Critical / Cardiac Arrest',
        'accident' => 'Road Accident / Trauma',
        'maternity' => 'Pregnancy / Delivery',
        'stroke' => 'Stroke / Brain Emergency',
        'respiratory' => 'Breathing Difficulty / Oxygen Support',
        'pediatric' => 'Neonatal / Child Emergency',
        'burn' => 'Burn Injury',
        'general' => 'General Medical Transfer',
    ],
    'urgency' => [
        'critical' => 'Critical (Immediate)',
        'urgent' => 'Urgent',
        'standard' => 'Standard',
    ],
    'pin' => [
        'label' => 'Emergency PIN',
        'title' => 'Trip Security PIN',
        'desc' => 'Share this 4-digit PIN with your driver to verify pickup.',
    ],
    'eta' => [
        'label' => 'Live ETA',
        'calculating' => 'Calculating Live ETA...',
        'away' => 'away',
        'arrived' => 'Driver has arrived!',
    ],
    'call' => [
        'button' => 'Call Driver',
        'available_after' => 'Shared after the driver accepts your request',
    ],
];
