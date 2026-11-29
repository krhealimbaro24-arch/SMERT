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

define(
    'FB_GRAPH_VERSION',
    'v26.0'
);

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
    'EAATRiKeCvZAcBTG1ZAglL8pneJWmYiMNzE9wJLZCZCZAzSwk9ASeQFTFeArw0M71p67XdmpDamz3VcOuQPyfFWFH69xGnbGXnzZAeVBlO3UbUO32lZBVtj2r6VwQdpkvF8g7R819GQ6l9XxQMf1T152wwd7oP0vuZCZBU6weeIEFwOCX3RtruqZB7dtNhFQgWgX6QxbeZBnVElnGw6M4uMvmlyJ2uTGsQ2SDRZBxk2MvTZCEZD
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