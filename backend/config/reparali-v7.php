<?php
return [
 'local_registration'=>env('REPARALI_LOCAL_REGISTRATION',false), 'local_host'=>env('REPARALI_LOCAL_HOST','192.168.1.12'),
 'site_key'=>env('REPARALI_TURNSTILE_SITE_KEY'), 'secret_key'=>env('REPARALI_TURNSTILE_SECRET_KEY'),
 'captcha_origin'=>env('REPARALI_CAPTCHA_ORIGIN'), 'publisher'=>env('REPARALI_LEGAL_PUBLISHER'), 'contact'=>env('REPARALI_LEGAL_CONTACT'),
];
