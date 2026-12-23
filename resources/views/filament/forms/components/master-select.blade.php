@php
    use Filament\Support\Facades\FilamentView;

    $canSelectPlaceholder = $canSelectPlaceholder();
    $isDisabled = $isDisabled();
    $isPrefixInline = $isPrefixInline();
    $isSuffixInline = $isSuffixInline();
    $prefixActions = $getPrefixActions();
    $prefixIcon = $getPrefixIcon();
    $prefixLabel = $getPrefixLabel();
    $suffixActions = $getSuffixActions();
    $suffixIcon = $getSuffixIcon();
    $suffixLabel = $getSuffixLabel();
    $statePath = $getStatePath();

    $dependsOn ??= [];

    // Hanya label nilai yang sudah terpilih yang ikut ke HTML; daftar lengkapnya diambil sekali per halaman (swmMasterSelect).
    $terpilih = match (true) {
        blank($getState()) => [],
        $isMultiple() => $getOptionLabelsForJs(),
        default => [['label' => $getOptionLabel() ?? (string) $getState(), 'value' => (string) $getState(), 'disabled' => false]],
    };
@endphp

{{--
    Salinan filament/forms select.blade.php (v3) untuk App\Filament\Support\MasterSelect. Bedanya: pilihan dan pencarian lewat
    window.swmMasterSelect (daftar disimpan di browser), dan pilihan tidak ditanam di HTML tiap baris. `?.` + `??`: halaman yang sudah terbuka sebelum skripnya ada tetap memakai cara bawaan.
--}}

<x-dynamic-component
    :component="$getFieldWrapperView()"
    :field="$field"
    :inline-label-vertical-alignment="\Filament\Support\Enums\VerticalAlignment::Center"
>
    <x-filament::input.wrapper
        :disabled="$isDisabled"
        :inline-prefix="$isPrefixInline"
        :inline-suffix="$isSuffixInline"
        :prefix="$prefixLabel"
        :prefix-actions="$prefixActions"
        :prefix-icon="$prefixIcon"
        :prefix-icon-color="$getPrefixIconColor()"
        :suffix="$suffixLabel"
        :suffix-actions="$suffixActions"
        :suffix-icon="$suffixIcon"
        :suffix-icon-color="$getSuffixIconColor()"
        :valid="! $errors->has($statePath)"
        :attributes="
            \Filament\Support\prepare_inherited_attributes($getExtraAttributeBag())
                ->class(['fi-fo-select'])
        "
    >
            <div
                class="hidden"
                x-data="{
                    isDisabled: @js($isDisabled),
                    init: function () {
                        const container = $el.nextElementSibling
                        if (! this.isDisabled) window.swmMasterSelect?.warm($wire, @js($statePath), @js($dependsOn))
                        container.dispatchEvent(
                            new CustomEvent('set-select-property', {
                                detail: { isDisabled: this.isDisabled },
                            }),
                        )
                    },
                }"
            ></div>
            <div
                @if (FilamentView::hasSpaMode())
                    {{-- format-ignore-start --}}x-load="visible || event (ax-modal-opened)"{{-- format-ignore-end --}}
                @else
                    x-load
                @endif
                x-load-src="{{ \Filament\Support\Facades\FilamentAsset::getAlpineComponentSrc('select', 'filament/forms') }}"
                x-data="selectFormComponent({
                            canSelectPlaceholder: @js($canSelectPlaceholder),
                            isHtmlAllowed: @js($isHtmlAllowed()),
                            getOptionLabelUsing: async () => {
                                return await (window.swmMasterSelect?.label($wire, @js($statePath), @js($dependsOn)) ?? $wire.getFormSelectOptionLabel(@js($statePath)))
                            },
                            getOptionLabelsUsing: async () => {
                                return await (window.swmMasterSelect?.labels($wire, @js($statePath), @js($dependsOn)) ?? $wire.getFormSelectOptionLabels(@js($statePath)))
                            },
                            getOptionsUsing: async () => {
                                const hasil = await (window.swmMasterSelect?.options($wire, @js($statePath), @js($hasDynamicDisabledOptions()), @js($dependsOn), $root) ?? $wire.getFormSelectOptions(@js($statePath)))
                                return @js($isMultiple()) ? (window.swmMasterSelect?.urut?.($wire, @js($statePath), hasil, @js($dependsOn)) ?? hasil) : hasil
                            },
                            getSearchResultsUsing: async (search) => {
                                const hasil = await (window.swmMasterSelect?.search($wire, @js($statePath), search, @js($hasDynamicDisabledOptions()), @js($dependsOn)) ?? $wire.getFormSelectSearchResults(@js($statePath), search))
                                return @js($isMultiple()) ? (window.swmMasterSelect?.urut?.($wire, @js($statePath), hasil, @js($dependsOn)) ?? hasil) : hasil
                            },
                            isAutofocused: @js($isAutofocused()),
                            isMultiple: @js($isMultiple()),
                            isSearchable: @js($isSearchable()),
                            livewireId: @js($this->getId()),
                            hasDynamicOptions: true,
                            hasDynamicSearchResults: true,
                            loadingMessage: @js($getLoadingMessage()),
                            maxItems: @js($getMaxItems()),
                            maxItemsMessage: @js($getMaxItemsMessage()),
                            noSearchResultsMessage: @js($getNoSearchResultsMessage()),
                            options: @js($terpilih),
                            optionsLimit: @js($getOptionsLimit()),
                            placeholder: @js($getPlaceholder()),
                            position: @js($getPosition()),
                            searchDebounce: @js($getSearchDebounce()),
                            searchingMessage: @js($getSearchingMessage()),
                            searchPrompt: @js($getSearchPrompt()),
                            searchableOptionFields: @js($getSearchableOptionFields()),
                            state: $wire.{{ $applyStateBindingModifiers("\$entangle('{$statePath}')") }},
                            statePath: @js($statePath),
                        })"
                wire:ignore
                wire:key="{{ $this->getId() }}.{{ $statePath }}.{{ $field::class }}.{{
                    substr(md5(serialize([
                        $isDisabled,
                    ])), 0, 64)
                }}"
                x-on:keydown.esc="select.dropdown.isActive && $event.stopPropagation()"
                x-on:set-select-property="$event.detail.isDisabled ? select.disable() : select.enable()"
                {{
                    $attributes
                        ->merge($getExtraAlpineAttributes(), escape: false)
                        ->class([
                            '[&_.choices\_\_inner]:ps-0' => $isPrefixInline && (count($prefixActions) || $prefixIcon || filled($prefixLabel)),
                        ])
                }}
            >
                <select
                    x-ref="input"
                    {{
                        $getExtraInputAttributeBag()
                            ->merge([
                                'disabled' => $isDisabled,
                                'id' => $getId(),
                                'multiple' => $isMultiple(),
                            ], escape: false)
                            ->class([
                                'h-9 w-full rounded-lg border-none bg-transparent !bg-none',
                            ])
                    }}
                ></select>
            </div>
    </x-filament::input.wrapper>
</x-dynamic-component>
