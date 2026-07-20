<?php

/**
 * Лексикон платежей MiniShop3 (подключается базовым классом Payment).
 */

$_lang['ms3_payment_link_created'] = 'Ссылка на оплату создана';
$_lang['ms3_payment_received'] = 'Платёж получен';

$_lang['ms3_yookassa_payment_created'] = 'Платёж ЮKassa создан';
$_lang['ms3_yookassa_payment_confirmed'] = 'Платёж ЮKassa подтверждён';
$_lang['ms3_yookassa_payment_canceled'] = 'Платёж ЮKassa отменён';
$_lang['ms3_yookassa_payment_ignored'] = 'Уведомление ЮKassa проигнорировано';

$_lang['ms3_yookassa_err_credentials'] = 'Не заданы учётные данные ЮKassa';
$_lang['ms3_yookassa_err_amount'] = 'Сумма заказа должна быть больше нуля';
$_lang['ms3_yookassa_err_return_url'] = 'Не удалось построить return_url для ЮKassa';
$_lang['ms3_yookassa_err_api'] = 'Ошибка запроса к API ЮKassa';
$_lang['ms3_yookassa_err_no_redirect'] = 'ЮKassa не вернула ссылку на оплату';
$_lang['ms3_yookassa_err_webhook_payload'] = 'Некорректный payload webhook ЮKassa';
$_lang['ms3_yookassa_err_hash'] = 'Неверный хеш заказа в уведомлении ЮKassa';
$_lang['ms3_yookassa_err_verify'] = 'Не удалось подтвердить статус платежа в ЮKassa';
$_lang['ms3_yookassa_err_status'] = 'Не удалось сменить статус заказа после оплаты ЮKassa';
