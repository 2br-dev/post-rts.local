{* Шаблон реализует логику отображения кнопки в корзину для одного товара *}
{if $shop_config}
    {if !$product.disallow_manually_add_to_cart}
        {$has_any_offers = ($offers_data.offers && count($offers_data.offers) > 1) || ($offers_data.levels && !$offers_data.virtual)}
        {if $has_any_offers}
            {* Обычная кнопка, если есть комплектации или выключена опция "Заменять кнопку на количество" *}
            <div class="item-product-cart-action">
                <button type="button" class="bttn-accent touchable rs-to-cart rs-no-modal-cart"
                        data-href="{$router->getUrl('shop-front-cartpage', ["add" => $product.id])}"
                        {if !$disable_multioffer_dialog && $has_any_offers}data-select-multioffer-href="{$router->getUrl('shop-front-multioffers', ["product_id" => $product.id])}"{/if}
                >
                    <i class="mdi mdi-cart-arrow-down"></i>{t}Выбрать{/t}
                </button>
            </div>
        {else}
            {* Кнопка с количеством. Может испольоваться только, если нет комплектаций *}
            {$current_affiliate = \Affiliate\Model\AffiliateApi::getCurrentAffiliate()}

            {$linked_affiliate = $product->getLinkedAffiliate()}
            {$affiliate_warehouse = $current_affiliate->getAffiliateWarehouse()}

            {$stocks = $product->getWarehouseStock()}
            {$cur_cost = $product->getCost()}
            {$count = intval($stocks[$affiliate_warehouse][0]['stock'])}
            {$product_limit = $product->getLimit()}
            {if is_array($linked_affiliate) && !in_array($current_affiliate['id'], $linked_affiliate) && $cur_cost > 0}
                {if $product['is_preorder'] || $count > 0}
                    <div
                        class="price-flipper item-product-cart-action rs-sa {if $product->inCart()}item-product-cart-action_amount{/if}"
                        data-amount-params='{$product->getAmountParamsJson()}'
                        data-url="{$router->getUrl('shop-front-cartpage', ['Act' => 'changeAmount'])}"
                        {if $product_limit > 0}
                            {if !$product['is_preorder'] && intval($stocks[$affiliate_warehouse][0]['stock']) < $product_limit}
                                data-maxamount="{intval($stocks[$affiliate_warehouse][0]['stock'])}"
                            {elseif !$product['is_preorder'] && intval($stocks[$affiliate_warehouse][0]['stock']) >= $product_limit}
                                data-maxamount="{$product_limit}"
                            {/if}
                        {else}
                            {if !$product['is_preorder']}data-maxamount="{intval($stocks[$affiliate_warehouse][0]['stock'])}{/if}"
                        {/if}
                    >

                        <div class="item-product-cart-action__to-cart">
                            <button type="button" class="bttn-accent price-flip-trigger touchable rs-to-cart rs-no-modal-cart"
                                    data-href="{$router->getUrl('shop-front-cartpage', ["add" => $product.id])}">
                                <i class="mdi mdi-cart-arrow-down"></i>{t}В корзину{/t}
                            </button>
                        </div>
                        <div class="item-product-cart-action__amount">
                            <div class="item-product-amount counter">
                                <button class="minus touchable price-decrease item-product-amount__prev rs-sa-dec" type="button"><i class="mdi mdi-minus"></i></button>

                                <div class="item-product-amount__input">
                                    <input type="number" value="{$product->getAmountInCart()}" class="rs-sa-input current">                                
                                </div>

                                <button class="plus touchable price-increase item-product-amount__next rs-sa-inc" type="button"><i class="mdi mdi-plus"></i></button>
                            </div>
                        </div>
                    </div>
                {/if}
            {/if}
        {/if}
    {/if}
{/if}
