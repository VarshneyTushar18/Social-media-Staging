<?php

namespace Modules\AppAgencyOnboarding\Support;

use Modules\AdminSettings\Support\OptionStore;
use Modules\AdminUser\Models\User;

class PortalWorkspaceTour
{
    public function __construct(
        protected OptionStore $options,
        protected AgencyOnboarding $onboarding,
    ) {}

    public function shouldShow(?User $user): bool
    {
        if ($user === null || $user->canAccessAdmin()) {
            return false;
        }

        if (! $this->onboarding->shouldEnforce($user) || ! $this->onboarding->isComplete($user)) {
            return false;
        }

        return ! $this->hasCompleted($user);
    }

    public function hasCompleted(User $user): bool
    {
        return trim((string) $this->options->get($this->storageKey($user), '')) !== '';
    }

    public function markCompleted(User $user): void
    {
        $this->options->set($this->storageKey($user), now()->toIso8601String());
    }

    protected function storageKey(User $user): string
    {
        return 'portal_workspace_tour_completed_'.$user->getKey();
    }
}