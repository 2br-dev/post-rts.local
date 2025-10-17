{* Подключаем возможность вызова диалога выбора города для других дополнений *}
{addjs file="%shop%/selectaddresschange.js"}
{addjs file="%shop%/rscomponent/selectcity.js"}
{* -- *}
{addjs file="%shop%/rscomponent/cart.js"}

<a class="cart-link cart head-icon-link {if $cart_info.items_count} active{/if} rs-cart-block {if !$THEME_SETTINGS.show_modal_cart}rs-no-modal-cart{/if}"
   id="rs-cart"
   data-redirect="{$router->getUrl('shop-front-cartpage')}">
    <div class="cart-icon bttn-accent touchable">Оформить</div>
    <div class="details-wrapper">
        <span class="cart-count rs-cart-items-count">{$cart_info.items_count} поз.</span> / 
        <span class="cart-total rs-cart-items-price">{$cart_info.total}</span>
    </div>
</a>
