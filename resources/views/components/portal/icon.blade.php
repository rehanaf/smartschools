@props(['name', 'weight' => 'regular'])
@php($file = resource_path('svg/phosphor/'.$name.($weight === 'regular' ? '' : '-'.$weight).'.svg'))
<span {{ $attributes->class('inline-block w-[1em] h-[1em] leading-none shrink-0 [&>svg]:w-full [&>svg]:h-full') }} aria-hidden="true">{!! file_get_contents($file) !!}</span>
