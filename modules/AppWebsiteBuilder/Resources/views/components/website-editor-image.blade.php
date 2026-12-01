@props([
    'label',
    'previewUrl' => '',
    'help' => null,
])

<x-ui.input-file-picker
    context="portal"
    picker-type="image"
    accept="image/*"
    :label="$label"
    :help="$help"
    :show-clear="false"
    :dialog-title="__('Choose image')"
    :button-label="__('Upload')"
    :placeholder="__('Upload or choose from Files')"
    :value="$previewUrl"
    {{ $attributes->whereStartsWith('wire:') }}
/>