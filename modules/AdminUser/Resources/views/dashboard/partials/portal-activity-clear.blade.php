@if (($can_clear ?? false) && filled($clear_route ?? null))
    @once('portal-dashboard-activity-clear')
        <x-ui.button
            type="button"
            variant="outline"
            size="sm"
            x-on:click="$dispatch('portal-activity-clear-open')"
        >
            {{ __('Clear log') }}
        </x-ui.button>

        <x-ui.modal
            class="contents"
            width="sm"
            open-event="portal-activity-clear-open"
            close-event="portal-activity-clear-close"
            :title="__('Clear activity log?')"
            :description="__('This removes your portal activity history from the dashboard and activity page. It cannot be undone.')"
        >
            <x-slot:footer>
                <div class="flex w-full flex-wrap items-center justify-end gap-2">
                    <x-ui.button type="button" variant="outline" x-on:click="open = false">
                        {{ __('Cancel') }}
                    </x-ui.button>
                    <form method="post" action="{{ $clear_route }}" class="inline-flex" data-navigate="false">
                        @csrf
                        <x-ui.button type="submit" variant="danger">
                            {{ __('Clear all') }}
                        </x-ui.button>
                    </form>
                </div>
            </x-slot:footer>
        </x-ui.modal>
    @endonce
@endif