@props([
    'assets' => null,
    'heading' => null,
    'subheading' => null,
    'breadcrumbs' => null,
])
    <div class="space-y-4">
        @assets
            {{ $assets }}
        @endassets
        
        <div class="flex justify-between items-center">

            <div>
                <flux:heading level="1" size="xl" class="">{{ $heading }} </flux:heading>
                <flux:text class="text-gray-500 text-sm">{{ $subheading }} </flux:text>
            </div>

            <flux:breadcrumbs>
                @if($breadcrumbs)
                    {{ $breadcrumbs }}
                @else
                    <flux:breadcrumbs.item href="#" icon="home" />
                @endif
            </flux:breadcrumbs>

        </div>

        {{ $slot }}

    </div>