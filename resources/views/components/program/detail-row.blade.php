@props(['icon', 'label', 'value'])

<div class="program-detail-schedule__row">
    <x-dynamic-component :component="'heroicon-o-'.$icon" class="hero-icon" aria-hidden="true" />
    <dt>{{ $label }}</dt>
    <dd>{{ $value }}</dd>
</div>
