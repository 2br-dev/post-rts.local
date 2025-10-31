{$config = \RS\Config\Loader::ByModule('pochtarts')}
{$current_affiliate = \Affiliate\Model\AffiliateApi::getCurrentAffiliate()}
{$payment_default = $config['payment_default']}
{$payment_vendista = $config['payment_vendista']}
{$payment_ucassa = $config['payment_ucassa']}
{if $current_affiliate['can_payment']}
    {if $current_affiliate->isVendistaPayment()}
        <input type="hidden" name="payment" value="{$payment_vendista}">
    {else}
        <input type="hidden" name="payment" value="{$payment_ucassa}">
    {/if}
{else}
    <input type="hidden" name="payment" value="{$payment_default}">
{/if}
