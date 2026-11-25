@props(['numeric' => false])

<th scope="col" {{ $attributes->merge(['class' => 'sticky top-0 z-10 h-10 border-b border-border bg-surface px-3 text-xs font-medium whitespace-nowrap text-foreground '.($numeric ? 'text-right' : 'text-left')]) }}>{{ $slot }}</th>
