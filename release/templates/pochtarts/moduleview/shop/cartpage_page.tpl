{* Корзина на отдельной странице *}
{addjs file="%shop%/rscomponent/cart.js"}
{$current_affiliate = \Affiliate\Model\AffiliateApi::getCurrentAffiliate()}
{$affiliate_warehouse = $current_affiliate->getAffiliateWarehouse()}
<main class="full-page" id="rs-cart-page">
    {include file="%pochtarts%/location.tpl"}
    <div class="content-wrapper">
        <div class="header">
            <div class="header-top">
                <div class="ht-left">
                    <a href="/catalog/all/" class="bttn touchable" id="back-button">
                        <i class="mdi mdi-chevron-left"></i>
                        <span class="button-text">Каталог</span>
                    </a>
                </div>
                <div class="ht-name">
                    <h1 id="cart-title">Корзина</h1>
                </div>
                <div class="ht-right">
                    <div class="logo"></div>
                </div>
            </div>
        </div>
        <div class="content">
            {if !empty($cart_data.items)}
                <form data-step="1" method="POST" action="{$router->getUrl('shop-front-cartpage', ["Act" => "update"])}" id="rs-cart-form">
                    <div class="step-1">
                        <div class="cart-content overflow">
                            {hook name="shop-cartpage:products" title="{t}Корзина:товары{/t}" product_items=$product_items}
                            <table class="browser-default">
                                <tbody>
                                    {foreach $cart_data.items as $index => $item}
                                        {$product = $product_items[$index].product}
                                        {$offers_data = $product->getOffersJson(['noVirtual' => true, 'showStockNum' => true, 'showAllCosts' => true], true)}
                                        {$has_any_offers = ($offers_data.offers && count($offers_data.offers) > 1) || ($offers_data.levels && !$offers_data.virtual)}
                                        {$cartitem = $product_items[$index].cartitem}
                                        {if !empty($cartitem.multioffers)}
                                            {$multioffers = unserialize($cartitem.multioffers)}
                                        {/if}
                                        {if $cartitem->getExtraParam('additional_uniq') != "manual-bag"}
                                        <tr class="cart-item {$cartitem->getExtraParam('additional_uniq')} rs-cart-item {if $item.amount_error} cart-item_error{/if}" data-id="{$cartitem.entity_id}" data-uniq="{$index}">
                                            <td><img src="{$product->getOfferMainImage($cartitem.offer, 80, 80, 'axy')}" alt=""></td>
                                            <td>
                                                <div class="name">
                                                    {if $has_any_offers}
                                                        {$product.offers.items[$cartitem.offer]['title']}
                                                    {else}
                                                        {$cartitem.title}
                                                    {/if}
                                                </div>
                                                <div class="remains">
                                                    {$linked_affiliate = $product->getLinkedAffiliate()}
                                                    {$stocks = $product->getWarehouseStock()}
                                                    {if !$product['is_preorder']}
                                                        {if $has_any_offers}
                                                            В наличии: {$product->getOfferStockCustom($offers_data, $affiliate_warehouse, $cartitem.offer)} {$product->getUnit()->stitle}
                                                        {else}
                                                            В наличии: {intval($stocks[$affiliate_warehouse][0]['stock'])} {$product->getUnit()->stitle}
                                                        {/if}
                                                    {else}
                                                        В наличии: много
                                                    {/if}
                                                    <div class="fs-6 danger-link mt-3">{$item.amount_error}</div>
                                                </div>
                                            </td>
                                            <td>
                                                {$min = $product->getAmountStep($cartitem.offer)}
                                                {$step = $product->getAmountStep($cartitem.offer)}
                                                {$amount = $cartitem.amount}
                                                {$product_limit = $product->getLimit()}
                                                <div class="cart-amount rs-number-input counter">
                                                    <button type="button" class="minus touchable rs-number-down"><i class="mdi mdi-minus"></i></button>
                                                    <div class="cart-amount__input">
                                                        <input
                                                            {if $product_limit > 0}
                                                                {if !$product['is_preorder']}
                                                                    {if $has_any_offers}
                                                                        {if $product->getOfferStockCustom($offers_data, $affiliate_warehouse, $cartitem.offer) < $product_limit}
                                                                            max = "{$product->getOfferStockCustom($offers_data, $affiliate_warehouse, $cartitem.offer)}"
                                                                        {else}
                                                                            max="{$product_limit}"
                                                                        {/if}
                                                                    {else}
                                                                        {if intval($stocks[$affiliate_warehouse][0]['stock']) < $product_limit}
                                                                            max = "{intval($stocks[$affiliate_warehouse][0]['stock'])}"
                                                                        {else}
                                                                            max="{$product_limit}"
                                                                        {/if}
                                                                    {/if}
                                                                {/if}
                                                            {else}
                                                                {if !$product['is_preorder']}
                                                                    {if $has_any_offers}
                                                                        max = "{$product->getOfferStockCustom($offers_data, $affiliate_warehouse, $cartitem.offer)}"
                                                                    {else}
                                                                        max = "{intval($stocks[$affiliate_warehouse][0]['stock'])}"
                                                                    {/if}
                                                                {/if}
                                                            {/if}
                                                            type="number"
                                                            value="{$amount}"
                                                            min="{$min}"
                                                            step="{$step}"
                                                            name="products[{$index}][amount]"
                                                            {if $shop_config.allow_buy_all_stock_ignoring_amount_step}data-break-point="{$product->getNum()}"{/if}
                                                            {if $cartitem->getForbidChangeAmount()}disabled{/if}
                                                            class="rs-amount"
                                                            readonly
                                                        >
                                                    </div>
                                                    <button type="button" class="plus touchable rs-number-up"><i class="mdi mdi-plus"></i></button>
                                                </div>
                                            </td>
                                            <td><div class="price">{$item.cost}</div></td>
                                            <td>
                                                {if !$cartitem->getForbidRemove()}
                                                    <div class="action">
                                                        <a class="cart-item__delete order-md-last rs-remove" href="{$router->getUrl('shop-front-cartpage', ["Act" => "removeItem", "id" => $index])}">
                                                            <i class="mdi mdi-delete"></i>
                                                        </a>
                                                    </div>
                                                {/if}
                                            </td>
                                        </tr>
                                        {/if}
                                    {/foreach}
                                    {foreach $cart_data.items as $index => $item}
                                        {$product = $product_items[$index].product}
                                        {$offers_data = $product->getOffersJson(['noVirtual' => true, 'showStockNum' => true, 'showAllCosts' => true], true)}
                                        {$has_any_offers = ($offers_data.offers && count($offers_data.offers) > 1) || ($offers_data.levels && !$offers_data.virtual)}
                                        {$cartitem = $product_items[$index].cartitem}
                                        {if !empty($cartitem.multioffers)}
                                            {$multioffers = unserialize($cartitem.multioffers)}
                                        {/if}
                                        {if $cartitem->getExtraParam('additional_uniq') == "manual-bag"}
                                        <tr class="cart-item {$cartitem->getExtraParam('additional_uniq')} rs-cart-item {if $item.amount_error} cart-item_error{/if}" data-id="{$cartitem.entity_id}" data-uniq="{$index}">
                                            <td><img src="{$product->getOfferMainImage($cartitem.offer, 80, 80, 'axy')}" alt=""></td>
                                            <td>
                                                <div class="name">
                                                    {if $has_any_offers}
                                                        {$product.offers.items[$cartitem.offer]['title']}
                                                    {else}
                                                        {$cartitem.title}
                                                    {/if}
                                                </div>
                                                <div class="remains">
                                                    {$linked_affiliate = $product->getLinkedAffiliate()}
                                                    {$stocks = $product->getWarehouseStock()}
                                                    {if !$product['is_preorder']}
                                                        {if $has_any_offers}
                                                            В наличии: {$product->getOfferStockCustom($offers_data, $affiliate_warehouse, $cartitem.offer)} {$product->getUnit()->stitle}
                                                        {else}
                                                            В наличии: {intval($stocks[$affiliate_warehouse][0]['stock'])} {$product->getUnit()->stitle}
                                                        {/if}
                                                    {else}
                                                        В наличии: много
                                                    {/if}
                                                    <div class="fs-6 danger-link mt-3">{$item.amount_error}</div>
                                                </div>
                                            </td>
                                            <td>
                                                {$min = $product->getAmountStep($cartitem.offer)}
                                                {$step = $product->getAmountStep($cartitem.offer)}
                                                {$amount = $cartitem.amount}
                                                {$product_limit = $product->getLimit()}
                                                <div class="cart-amount rs-number-input counter">
                                                    <button type="button" class="minus touchable rs-number-down"><i class="mdi mdi-minus"></i></button>
                                                    <div class="cart-amount__input">
                                                        <input
                                                            {if $product_limit > 0}
                                                                {if !$product['is_preorder']}
                                                                    {if $has_any_offers}
                                                                        {if $product->getOfferStockCustom($offers_data, $affiliate_warehouse, $cartitem.offer) < $product_limit}
                                                                            max = "{$product->getOfferStockCustom($offers_data, $affiliate_warehouse, $cartitem.offer)}"
                                                                        {else}
                                                                            max="{$product_limit}"
                                                                        {/if}
                                                                    {else}
                                                                        {if intval($stocks[$affiliate_warehouse][0]['stock']) < $product_limit}
                                                                            max = "{intval($stocks[$affiliate_warehouse][0]['stock'])}"
                                                                        {else}
                                                                            max="{$product_limit}"
                                                                        {/if}
                                                                    {/if}
                                                                {/if}
                                                            {else}
                                                                {if !$product['is_preorder']}
                                                                    {if $has_any_offers}
                                                                        max = "{$product->getOfferStockCustom($offers_data, $affiliate_warehouse, $cartitem.offer)}"
                                                                    {else}
                                                                        max = "{intval($stocks[$affiliate_warehouse][0]['stock'])}"
                                                                    {/if}
                                                                {/if}
                                                            {/if}
                                                            type="number"
                                                            value="{$amount}"
                                                            min="{$min}"
                                                            step="{$step}"
                                                            name="products[{$index}][amount]"
                                                            {if $shop_config.allow_buy_all_stock_ignoring_amount_step}data-break-point="{$product->getNum()}"{/if}
                                                            {if $cartitem->getForbidChangeAmount()}disabled{/if}
                                                            class="rs-amount"
                                                            readonly
                                                        >
                                                    </div>
                                                    <button type="button" class="plus touchable rs-number-up"><i class="mdi mdi-plus"></i></button>
                                                </div>
                                            </td>
                                            <td><div class="price">{$item.cost}</div></td>
                                            <td>
                                                {if !$cartitem->getForbidRemove()}
                                                    <div class="action">
                                                        <a class="cart-item__delete order-md-last rs-remove" href="{$router->getUrl('shop-front-cartpage', ["Act" => "removeItem", "id" => $index])}">
                                                            <i class="mdi mdi-delete"></i>
                                                        </a>
                                                    </div>
                                                {/if}
                                            </td>
                                        </tr>
                                        {/if}
                                    {/foreach}
                                </tbody>
                            </table>
{*                                <div class="fs-6 danger-link mt-3">{$item.amount_error}</div>*}
                            {/hook}

                        </div>
                        <div class="cart-footer">
                            <div class="cart-data">
                                <div class="cart-info">
                                    <div class="info-top">Итого к оплате</div>
                                    <div class="summ">{$cart_data.total}</div>
                                </div>
                                <div class="cart-info">
                                    <div class="info-top">Общий вес</div>
                                    <div class="summ">{$cart_data.total_weight} г.</div>
                                </div>
                            </div>
                            <div class="cart-actions">
                                <a class="danger-link rs-clean bttn-outline touchable" href="{$router->getUrl('shop-front-cartpage', ["Act" => "cleanCart"])}">{t}Очистить корзину{/t}</a>
                                <button
                                    type="button"
                                    class="bttn-accent touchable rs-go-checkout {if $cart_data.has_error}gray{/if}" {if $cart_data.has_error} disabled{/if}
                                >{t}Оформить{/t}</button>

{*                                <a href="#!" class="bttn-accent touchable" id="next-button">Далее</a>*}
                            </div>
                        </div>
                    </div>
{*                    <div class="step-2">*}
{*                        <div id="personal-data" class="cart-content">*}
{*                            <div class="input-field">*}
{*                                <label for="">Укажите фамилию, имя и отчество получателя</label>*}
{*                                <input type="text" placeholder="Например Сидоров Иван Петрович">*}
{*                            </div>*}
{*                            <div class="input-field">*}
{*                                <label for="">Укажите дату рождения получателя</label>*}
{*                                <div class="triple-field">*}
{*                                    <div class="combo-field day">*}
{*                                        <input type="hidden" name="day">*}
{*                                        <div class="current">День</div>*}
{*                                        <ul></ul>*}
{*                                    </div>*}
{*                                    <div class="combo-field month">*}
{*                                        <input type="hidden" name="month">*}
{*                                        <div class="current">Месяц</div>*}
{*                                        <ul>*}
{*                                            <li class="touchable" data-val="1">Январь</li>*}
{*                                            <li class="touchable" data-val="2">Февраль</li>*}
{*                                            <li class="touchable" data-val="3">Март</li>*}
{*                                            <li class="touchable" data-val="4">Апрель</li>*}
{*                                            <li class="touchable" data-val="5">Май</li>*}
{*                                            <li class="touchable" data-val="6">Июнь</li>*}
{*                                            <li class="touchable" data-val="7">Июль</li>*}
{*                                            <li class="touchable" data-val="8">Август</li>*}
{*                                            <li class="touchable" data-val="9">Сентябрь</li>*}
{*                                            <li class="touchable" data-val="10">Октябрь</li>*}
{*                                            <li class="touchable" data-val="11">Ноябрь</li>*}
{*                                            <li class="touchable" data-val="12">Декабрь</li>*}
{*                                        </ul>*}
{*                                    </div>*}
{*                                    <div class="combo-field year">*}
{*                                        <input type="hidden" name="year">*}
{*                                        <div class="current">Год</div>*}
{*                                        <ul></ul>*}
{*                                    </div>*}
{*                                </div>*}
{*                            </div>*}
{*                            <div class="input-field comments">*}
{*                                <label for="">Комментарии</label>*}
{*                                <textarea name="" id="" cols="30" rows="10"></textarea>*}
{*                            </div>*}
{*                            {if !empty($cart_data.errors)}*}
{*                                <div class="text-danger mb-4 fs-5">*}
{*                                    {foreach $cart_data.errors as $error}*}
{*                                        {$error}<br>*}
{*                                    {/foreach}*}
{*                                </div>*}
{*                            {/if}*}
{*                        </div>*}
{*                        <div class="separator"></div>*}
{*                        <div class="cart-footer">*}
{*                            <div class="cart-info">*}
{*                                <div class="info-top">Итого к оплате</div>*}
{*                                <div class="summ">{$cart_data.total}</div>*}
{*                            </div>*}
{*                            <div class="cart-actions">*}
{*                                <button*}
{*                                    type="button"*}
{*                                    class="bttn-accent touchable rs-go-checkout {if $cart_data.has_error}gray{/if}" {if $cart_data.has_error} disabled{/if}*}
{*                                >{t}Оформить{/t}</button>*}
{*                            </div>*}
{*                        </div>*}
{*                    </div>*}
                </form>
            {else}
                <div class="cart-content huge-content" id="empty-cart">
                    <i class="mdi mdi-cart-off page-icon"></i>
                    <h2>В корзине ничего нет</h2>
                    <a href="/catalog/all/" class="bttn-accent touchable">Начать покупки</a>
                </div>
            {/if}
        </div>
    </div>
</main>
