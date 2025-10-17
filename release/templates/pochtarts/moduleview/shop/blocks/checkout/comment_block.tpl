{$current_affiliate = \Affiliate\Model\AffiliateApi::getCurrentAffiliate()}
{if $current_affiliate['can_payment']}
    <div class="input-field">
        <label for="">Ваша Фамилия Имя Отчество (полностью)</label>
        <input name="user_fio" type="text" placeholder="Например Иванов Иван Иванович" class="text-kb" autocomplete="off">
        {$errname = $order_user_fields->getErrorForm('user_fio')}
        {$error = $order->getErrorsByForm($errname, ', ')}
        {if !empty($error)}
            <span class="invalid-feedback d-block">{$error}</span>
        {/if}
    </div>
    <div class="input-field">
        <label for="">Ваш телефон</label>
        <input name="user_phone" type="text" autocomplete="off" placeholder="Например, +7 (123) 456-7890" class="digi-kb phone-mask">
        {$errname = $order_user_fields->getErrorForm('user_phone')}
        {$error = $order->getErrorsByForm($errname, ', ')}
        {if !empty($error)}
            <span class="invalid-feedback d-block">{$error}</span>
        {/if}
    </div>
    <div class="input-field">
        <label for="">Введите ФИО получателя</label>
        <input type="text" autocomplete="off" name="userfields_arr[fio]" placeholder="Например Сидоров Иван Петрович" class="text-kb">
        {$errname = $order_user_fields->getErrorForm('fio')}
        {$error = $order->getErrorsByForm($errname, ', ')}
        {if !empty($error)}
            <span class="invalid-feedback d-block">{$error}</span>
        {/if}
    </div>
    <div class="input-field">
        <input type="hidden" id="dateofbirth" value="" name="userfields_arr[dateofbirth]">
        <div class="input-field">
            <label for="">Дата рождения получателя</label>
            <input type="text" placeholder="Выберите дату" class="air-picker">
        </div>
        {$errname = $order_user_fields->getErrorForm('dateofbirth')}
        {$error = $order->getErrorsByForm($errname, ', ')}
        {if !empty($error)}
            <span class="invalid-feedback d-block">{$error}</span>
        {/if}
    </div>
{else}
    <div class="input-field">
        <label for="">Введите Ваше Имя</label>
        <input type="text" autocomplete="off" name="userfields_arr[fio]" placeholder="Например Сидоров Иван Петрович" class="text-kb">
        {$errname = $order_user_fields->getErrorForm('fio')}
        {$error = $order->getErrorsByForm($errname, ', ')}
        {if !empty($error)}
            <span class="invalid-feedback d-block">{$error}</span>
        {/if}
    </div>
    <div class="input-field">
        <input type="hidden" id="dateofbirth" value="" name="userfields_arr[dateofbirth]">
        <div class="input-field">
            <label for="">Дата рождения</label>
            <input type="text" placeholder="Выберите дату" class="air-picker">
        </div>
        {$errname = $order_user_fields->getErrorForm('dateofbirth')}
        {$error = $order->getErrorsByForm($errname, ', ')}
        {if !empty($error)}
            <span class="invalid-feedback d-block">{$error}</span>
        {/if}
    </div>
{/if}

{if $cart_data.has_error}
    <div class="invalid-feedback d-block rs-checkout_cartError">{t}В корзине есть ошибки, оформление заказа невозможно{/t}</div>
{/if}

{if $order->getNonFormErrors()}
    <div class="invalid-feedback d-block">{implode(', ', $order->getNonFormErrors())}</div>
{/if}
