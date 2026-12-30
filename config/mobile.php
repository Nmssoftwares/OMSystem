<?php

return [
    'latest_version' => env('MOBILE_APP_LATEST_VERSION', '1.0.0'),
    'apk_url' => env('MOBILE_APP_APK_URL', ''),
    'force_update' => filter_var(env('MOBILE_APP_FORCE_UPDATE', false), FILTER_VALIDATE_BOOLEAN),
    'message' => env('MOBILE_APP_UPDATE_MESSAGE', 'A new version of OMSystem is available. Please update to continue.'),
];