<?php

return [
    'lifetime_cap' => 200,
    'plans' => [
        'pass_insight' => [
            'tier' => 1,
            'name' => 'Pass Insight',
            'price_cents' => 700,
            'yearly_cents' => 5900,
            'one_time' => false,
            'featured' => false,
        ],
        'pass_pole' => [
            'tier' => 2,
            'name' => 'Pass Pôle',
            'price_cents' => 1000,
            'yearly_cents' => 8900,
            'one_time' => false,
            'featured' => false,
        ],
        'sharpefy_pass' => [
            'tier' => 3,
            'name' => 'Sharpefy Pass',
            'price_cents' => 1500,
            'yearly_cents' => 12900,
            'one_time' => false,
            'featured' => true,
        ],
        'pass_pro' => [
            'tier' => 4,
            'name' => 'Pass Pro',
            'price_cents' => 2900,
            'yearly_cents' => 24900,
            'one_time' => false,
            'featured' => false,
        ],
        'pass_a_vie' => [
            'tier' => 5,
            'name' => 'Pass À vie',
            'price_cents' => 39900,
            'yearly_cents' => null,
            'one_time' => true,
            'featured' => false,
            'seat_limit' => 200,
        ],
    ],
];
