<?php

namespace Modules\AppWebsiteBuilder\Support;

use Modules\AdminUser\Models\User;

class WebsitePlanAccess
{
    public const EXPORT_HTML_FEATURE = 'website_export_html';

    public static function billingUser(?User $user): ?User
    {
        return WebsiteTeamAccess::workspaceUser($user) ?? $user;
    }

    public static function canExportHtml(?User $user): bool
    {
        if ($user === null) {
            return false;
        }

        $billingUser = self::billingUser($user);

        return $billingUser?->canUsePlanFeature(self::EXPORT_HTML_FEATURE) ?? false;
    }
}