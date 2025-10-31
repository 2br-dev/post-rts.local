{$current_affiliate = \Affiliate\Model\AffiliateApi::getCurrentAffiliate()}
{$config = \RS\Config\Loader::byModule('pochtarts')}
{$commission = $config->getCommissionData($cart_data)}

<input type="hidden" name="license_agree" value="1">
<div class="cart-data">

    <div class="cart-info">
        <div class="info-top">{t}Итого:{/t}</div>
        {if $commission['percent'] == 0}
        <div class="summ">{$cart_data.total_without_delivery}</div>
        {else}
        <div class="summ">{$commission['cart_total']}</div>
        {/if}
    </div>
   
    {if !$commission['percent'] == 0}
    <div class="cart-info">
        <div class="info-top">{t}Комиссия платёжной системы:{/t}</div>
        <div class="summ">{$commission['sum']}</div>
    </div>
    {/if}
</div>
<div class="cart-actions">
    <button type="submit" class="bttn-accent touchable" id="submit-checkout">{t}Оформить заказ{/t}</button>
</div>


