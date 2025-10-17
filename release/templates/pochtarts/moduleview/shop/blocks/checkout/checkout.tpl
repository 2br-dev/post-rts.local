{addjs file="%shop%/selectaddresschange.js"}
{addjs file="%shop%/rscomponent/checkout.js"}

{$main_config = ConfigLoader::byModule('main')}
{$main_config->initMapJs()}
{$shop_config = ConfigLoader::byModule('shop')}
{$users_config = ConfigLoader::byModule('users')}
{$cart_checkout = $shop_config->getCheckoutType() == 'cart_checkout'}
{$current_affiliate = Affiliate\Model\AffiliateApi::getCurrentAffiliate()}

{$root_url = $router->getRootUrl(true)}
{$url = $router->getUrl('shop-block-checkout', ['_block_id' => $_block_id])}
{$region_change_url = $router->getUrl('shop-front-selectedaddresschange')}
{$pvz_select_url = $router->getUrl('shop-front-selectpvz')}


<div class="col rs-checkout content"
     data-url="{$url}"
     data-region-change-url="{$region_change_url}"
     data-pvz-select-url="{$pvz_select_url}"
     data-root-url="{$root_url}">


    <form class="rs-checkout_form step-2" method="POST">
        {$blocks.city}
        {$blocks.delivery}
        {$blocks.payment}
        {$blocks.user}
        <div id="personal-data" class="{if $current_affiliate['can_payment']}can-payment{/if}">{$blocks.comment}</div>
        <div class="separator"></div>
        <div class="rs-checkout_totalBlock cart-footer">{$blocks.total}</div>
    </form>

</div>
