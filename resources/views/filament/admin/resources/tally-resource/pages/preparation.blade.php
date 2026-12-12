@php
    $groups = $this->getGroups();
    $kg = fn ($v): string => number_format((float) $v, 2, ',', '.');
    $perCustomer = $this->per === 'customer';
    $head = 'py-2 text-xs font-medium text-gray-500 dark:text-gray-400';
    $total = ['ordered' => array_sum(array_column($groups, 'ordered')), 'tallied' => array_sum(array_column($groups, 'tallied')), 'remaining' => array_sum(array_column($groups, 'remaining'))];
@endphp

<x-filament-panels::page>
    <x-filament::section>
        <div class="flex flex-wrap items-end gap-4">
            <label class="grid gap-1 text-sm">
                <span class="font-medium">{{ __('Delivery Date') }}</span>
                <x-filament::input.wrapper>
                    <x-filament::input type="date" wire:model.live="tanggal" />
                </x-filament::input.wrapper>
            </label>

            <x-filament::tabs>
                <x-filament::tabs.item :active="! $perCustomer" wire:click="$set('per', 'product')">{{ __('By product') }}</x-filament::tabs.item>
                <x-filament::tabs.item :active="$perCustomer" wire:click="$set('per', 'customer')">{{ __('By customer') }}</x-filament::tabs.item>
            </x-filament::tabs>
        </div>
    </x-filament::section>

    <x-filament::section>
        @if (count($groups))
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr>
                            <th class="{{ $head }}">{{ $perCustomer ? __('Product') : __('Customer') }}</th>
                            <th class="{{ $head }}">{{ __('SO Number') }}</th>
                            <th class="{{ $head }} text-end">{{ __('Ordered') }} (Kg)</th>
                            <th class="{{ $head }} text-end">{{ __('Tallied') }} (Kg)</th>
                            <th class="{{ $head }} text-end">{{ __('Remaining') }} (Kg)</th>
                        </tr>
                    </thead>
                    @foreach ($groups as $g)
                        <tbody>
                            <tr class="border-t border-gray-200 bg-gray-50 font-semibold dark:border-white/10 dark:bg-white/5">
                                <td class="py-2 ps-2 pe-4" colspan="2">{{ $g['name'] }}</td>
                                <td class="py-2 text-end tabular-nums">{{ $kg($g['ordered']) }}</td>
                                <td class="py-2 text-end tabular-nums">{{ $kg($g['tallied']) }}</td>
                                <td class="py-2 pe-2 text-end tabular-nums {{ $g['remaining'] > 0 ? 'text-danger-600 dark:text-danger-400' : 'text-success-600 dark:text-success-400' }}">{{ $kg($g['remaining']) }}</td>
                            </tr>
                            @foreach ($g['rows'] as $r)
                                <tr class="border-t border-gray-100 dark:border-white/5">
                                    <td class="py-2 ps-6 pe-4">{{ $perCustomer ? $r['product'] : $r['customer'] }}</td>
                                    <td class="py-2 pe-4 text-gray-500 dark:text-gray-400">{{ $r['so'] }}</td>
                                    <td class="py-2 text-end tabular-nums">{{ $kg($r['ordered']) }}</td>
                                    <td class="py-2 text-end tabular-nums">{{ $kg($r['tallied']) }}</td>
                                    <td class="py-2 pe-2 text-end tabular-nums">{{ $kg($r['remaining']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    @endforeach
                    <tfoot>
                        <tr class="border-t-2 border-gray-300 font-bold dark:border-white/20">
                            <td class="py-3 ps-2" colspan="2">{{ __('Total') }}</td>
                            <td class="py-3 text-end tabular-nums">{{ $kg($total['ordered']) }}</td>
                            <td class="py-3 text-end tabular-nums">{{ $kg($total['tallied']) }}</td>
                            <td class="py-3 pe-2 text-end tabular-nums">{{ $kg($total['remaining']) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @else
            <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('Nothing to prepare for this date.') }}</p>
        @endif
    </x-filament::section>
</x-filament-panels::page>
