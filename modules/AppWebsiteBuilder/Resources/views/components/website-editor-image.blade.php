@props([
    'label',
    'previewUrl' => '',
    'help' => null,
    'hideLabel' => false,
    'pickerButtonLabel' => null,
])

<x-ui.input-file-picker
    context="portal"
    picker-type="image"
    accept="image/*"
    :label="$hideLabel ? null : $label"
    :help="$help"
    :show-clear="false"
    :dialog-title="__('Choose image')"
    :button-label="$pickerButtonLabel ?? __('Upload')"
    :placeholder="__('Upload or choose from Files')"
    :value="$previewUrl"
    {{ $attributes->whereStartsWith('wire:') }}
/>