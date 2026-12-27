<?php
Curato\Helpers::get_template_part('sections/leaderboard', [
    'title'  => $attributes['title'] ?? __('Top Launches', 'curato'),
    'period' => $attributes['period'] ?? 'today',
    'limit'  => (int) ($attributes['limit'] ?? 10),
]);
