{if $product['inCart']}
	{$inCartClass = ' item-product-cart-action_amount'}
	{$inside = "В корзине"}
{else}
	{$inCartClass = ''}
	{$inside = "Не в корзине"}
{/if}
{$inside}
<div
    data-in-cart="{$product['inCart']}" 
	class="price-flipper item-product-cart-action rs-sa{$inCartClass}"
    data-amount-params='{$product['amountJson']}'
    data-url="{$product['changeUrl']}"
    {if $product_limit > 0}
        {if !$product['is_preorder'] && $product['remains'] < $product['max_order']}
            data-maxamount="{$product['remains']}"
        {elseif !$product['is_preorder'] && $product['remains'] >= $product['max_order']}
            data-maxamount="{$product_limit}"
        {/if}
    {else}
        {if !$product['is_preorder']}data-maxamount="{$product['remains']}{/if}"
    {/if}
>

    <div class="item-product-cart-action__to-cart">
        <button type="button" class="bttn-accent price-flip-trigger touchable rs-to-cart rs-no-modal-cart"
                data-href="{$product['addUrl']}">
            <i class="mdi mdi-cart-arrow-down"></i>{t}В корзину{/t}
        </button>
    </div>
    <div class="item-product-cart-action__amount">
        <div class="item-product-amount counter">
            <button class="minus touchable price-decrease item-product-amount__prev rs-sa-dec" type="button"><i class="mdi mdi-minus"></i></button>

            <div class="item-product-amount__input">
                <input type="number" value="{$product['amount']}" class="rs-sa-input current">
            </div>

            <button class="plus touchable price-increase item-product-amount__next rs-sa-inc" type="button"><i class="mdi mdi-plus"></i></button>
        </div>
    </div>
</div>