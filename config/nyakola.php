<?php

return [
    'demo_login_enabled' => filter_var(env('NYAKOLA_DEMO_LOGIN', true), FILTER_VALIDATE_BOOLEAN),
];
