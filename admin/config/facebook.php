<?php
/**
 * ============================================================
 * SMERT - Facebook Configuration
 * ============================================================
 *
 * IMPORTANT:
 * Keep this file outside public access if possible.
 *
 * NEVER commit this file to GitHub.
 * NEVER expose the App Secret or Page Access Token.
 * ============================================================
 */


/*
|--------------------------------------------------------------------------
| GRAPH API
|--------------------------------------------------------------------------
*/

define('FB_GRAPH_VERSION', 'v26.0');

define(
    'FB_GRAPH_URL',
    'https://graph.facebook.com/' . FB_GRAPH_VERSION
);


/*
|--------------------------------------------------------------------------
| FACEBOOK APP
|--------------------------------------------------------------------------
*/

define(
    'FB_APP_ID',
    '1356284762963351'
);

define(
    'FB_APP_SECRET',
    'cc9b1f7dd851898afa7fcadcfc1707b4'
);


/*
|--------------------------------------------------------------------------
| FACEBOOK PAGE
|--------------------------------------------------------------------------
*/

define(
    'FB_PAGE_ID',
    '1298989779970020'
);


/*
|--------------------------------------------------------------------------
| PAGE ACCESS TOKEN
|--------------------------------------------------------------------------
*/

define(
    'FB_PAGE_ACCESS_TOKEN',
    'EAATRiKeCvZAcBSiC5ZA0I80RKmqYYNfRFQLhX7sy5jBPBQmjpfscvsqJPvbqz5LTEPUBpu7u2SHkLotWMv4hhsIgIkvxgWY8TETGUoUoZCeh8ZCZACcO2BmaPOCOkE8GTZBcs6ZBmj2EUeMISlmEM8NiuPk8qoQAe1NqU6nlaFMV6mEXWxl2gP98XZCDzXA0KuF4xkydc7cly5Eo30ygazHuWeOLdLeglHUEwRdbgPYZD'
);


/*
|--------------------------------------------------------------------------
| FACEBOOK WEBHOOK VERIFY TOKEN
|--------------------------------------------------------------------------
|
| This is NOT your Facebook App Secret.
|
| You create this yourself.
|
| Example:
|
| SMERT_FACEBOOK_VERIFY_2026
|
|--------------------------------------------------------------------------
*/

define(
    'FB_WEBHOOK_VERIFY_TOKEN',
    'SMERT_FACEBOOK_VERIFY_2026'
);