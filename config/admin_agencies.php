<?php

return [

  /*
  |--------------------------------------------------------------------------
  | Active agency definition
  |--------------------------------------------------------------------------
  |
  | An agency counts as "active" when the owner subscription is active or
  | trialing, OR the owner logged in within the last N days. Merely having
  | a plan (including Free) is not sufficient.
  |
  */
  'active_login_days' => 30,

  'platform_owner_emails' => [
      'admin@tech2globe.com',
  ],

  'soft_delete_restore_days' => 30,

  'per_page' => 20,

];