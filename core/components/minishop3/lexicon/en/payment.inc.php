<?php

/**
 * Payment lexicon for MiniShop3 (loaded by Payment base class).
 */

$_lang['ms3_payment_link_created'] = 'Payment link created';
$_lang['ms3_payment_received'] = 'Payment received';

$_lang['ms3_yookassa_payment_created'] = 'YooKassa payment created';
$_lang['ms3_yookassa_payment_confirmed'] = 'YooKassa payment confirmed';
$_lang['ms3_yookassa_payment_canceled'] = 'YooKassa payment canceled';
$_lang['ms3_yookassa_payment_ignored'] = 'YooKassa notification ignored';

$_lang['ms3_yookassa_err_credentials'] = 'YooKassa credentials are not configured';
$_lang['ms3_yookassa_err_amount'] = 'Order amount must be greater than zero';
$_lang['ms3_yookassa_err_return_url'] = 'Cannot build return URL for YooKassa';
$_lang['ms3_yookassa_err_api'] = 'YooKassa API request failed';
$_lang['ms3_yookassa_err_no_redirect'] = 'YooKassa did not return a payment URL';
$_lang['ms3_yookassa_err_webhook_payload'] = 'Invalid YooKassa webhook payload';
$_lang['ms3_yookassa_err_hash'] = 'Invalid order hash in YooKassa notification';
$_lang['ms3_yookassa_err_verify'] = 'YooKassa payment status verification failed';
$_lang['ms3_yookassa_err_status'] = 'Failed to change order status after YooKassa payment';
