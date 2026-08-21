{extends 'tpl.msEmail'}

{block 'title'}
    {'ms3_email_subject_new_user' | lexicon : $order}
{/block}

{block 'products'}
    {parent}
    {if $payment_link?}
        <p style="margin-left:20px;{$style.p}">
            {'ms3_payment_link' | lexicon : ['link' => $payment_link]}
        </p>
    {/if}
{/block}

{block 'delivery'}
    <table class="container" style="width: 100%;background:#fff;margin-top:10px; padding-bottom: 40px;">
        <tr>
            <td>
                <h3 style="{$style.h}{$style.h3} margin-bottom: 20px;">{'ms3_frontend_delivery' | lexicon}</h3>
                <table style="width:95%;margin:auto;">
                    {if $delivery.name?}
                        <tr><td>{$delivery.name | lexicon}</td></tr>
                    {/if}
                    {if $address.start_date?}
                        <tr><td>Дата доставки: {$address.start_date | date : 'd.m.Y'}</td></tr>
                    {/if}
                    {if $address.start_time?}
                        <tr><td>Время доставки: {$address.start_time}</td></tr>
                    {/if}
                </table>
            </td>
        </tr>
    </table>
{/block}
