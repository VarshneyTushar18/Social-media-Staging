<?php

namespace Modules\AdminUser\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Settings')]
class AdminSystemPlaceholder extends Component
{
    public function render(): View
    {
        return view('adminuser::livewire.admin-system-placeholder')
            ->layout(theme_view('layouts.app', 'app'), [
                'title' => __('Settings'),
            ]);
    }
}