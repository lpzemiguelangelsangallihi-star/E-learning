@props([
    'title',
    'value',
    'icon',
    'type' => 'primary',
])

<x-ui.stat-card
    :title="$title"
    :value="$value"
    :icon="$icon"
    :type="$type"
/>
