@props([
    'label' => null,
    'value' => '',
    'previewColor' => '#5b4dff',
])

@php
    $pickerValue = \Modules\AppWebsiteBuilder\Support\WebsiteContentForm::iconSlugToPickerValue($value);
    $pickerIcons = \Modules\AppWebsiteBuilder\Support\WebsiteFontAwesomeIcons::solidPickerIcons();
@endphp

<x-ui.icon-picker
    :label="$label"
    :value="$pickerValue"
    :icons="$pickerIcons"
    :preview-color="$previewColor"
    :style-options="[['value' => 'fa-solid', 'label' => __('Solid')]]"
    :dialog-title="__('Choose icon')"
    :dialog-description="__('Search or browse Font Awesome icons. Pick one for this card on your landing page.')"
    placeholder="fa-solid fa-star"
    {{ $attributes }}
/>