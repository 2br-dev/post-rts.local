{$shop_config = ConfigLoader::byModule('shop')}
{$catalog_config = ConfigLoader::byModule('catalog')}
{$offers_data = $product->getOffersJson(['noVirtual' => true, 'showStockNum' => true, 'showAllCosts' => true], true)}
{$only_main_offer = $THEME_SETTINGS.show_offers_in_list}
{$has_any_offers = ($offers_data.offers && count($offers_data.offers) > 1) || ($offers_data.levels && !$offers_data.virtual)}

{$current_affiliate = \Affiliate\Model\AffiliateApi::getCurrentAffiliate()}

{if empty($current_affiliate)}

    <p>Ошибка</p>

{else}

    {$linked_affiliate = $product->getLinkedAffiliate()}
    {$affiliate_warehouse = $current_affiliate->getAffiliateWarehouse()}

    {$stocks = $product->getWarehouseStock()}
    {$cur_cost = $product->getCost()}
    {$count = intval($stocks[$affiliate_warehouse][0]['stock'])}

{*    <pre>{$offers_data|var_dump}</pre>*}
    {if is_array($linked_affiliate) && !in_array($current_affiliate['id'], $linked_affiliate)}
        {if $has_any_offers}
        {* Еслу хотябы у одной комплектации есть и положительный остаток и не нулевая цена, то показать этот товар *}
            {if $product->checkOffersAvailable($offers_data, $current_affiliate, $affiliate_warehouse) || $product['is_preorder']}
                <div class="item-card rs-product-item product-card
                                {if !$product->isAvailable($only_main_offer)} rs-not-avaliable{/if}
                                {if $product->canBeReserved()} rs-can-be-reserved{/if}
                                {if $product.reservation == 'forced'} rs-forced-reserve{/if}" {$product->getDebugAttributes()} data-id="{$product.id}">
                    <div class="image-holder">
                        <a class="item-product-img rs-to-product">
                            <img src="{$product->getMainImage()->getUrl(254, 254, 'axy')}" srcset="{$product->getMainImage()->getUrl(536, 536, 'axy')} 2x" loading="lazy" alt="{$product.title}" class="rs-image product-image">
                        </a>
                    </div>
                    <div class="product-data">
                        <div class="name">{$product['title']}</div>

                        {$old_cost = $product->getOldCost()}
                        {$min_offer_cost = $product->getMinOfferCost($offers_data)}
                        <div class="price">от {$min_offer_cost} {$product->getCurrency()}</div>

                        {include file="%catalog%/product_cart_button.tpl" stocks = $stocks only_prorder = $product['is_preorder']}

                        {if $product['is_preorder']}
                            <div class="remains">В наличии: много</div>
                        {else}
                            <div class="remains">В наличии: {$product->showSummOffersStock($offers_data, $affiliate_warehouse)} {$product->getUnit()->stitle}</div>
                        {/if}

                    </div>
                </div>
            {/if}
        {else}
            {if $product['is_preorder'] || ($count > 0 && $product->getCost() > 0)}
                <div class="item-card rs-product-item product-card
                                {if !$product->isAvailable($only_main_offer)} rs-not-avaliable{/if}
                                {if $product->canBeReserved()} rs-can-be-reserved{/if}
                                {if $product.reservation == 'forced'} rs-forced-reserve{/if}" {$product->getDebugAttributes()} data-id="{$product.id}">
                    <div class="image-holder">
                        <a class="item-product-img rs-to-product">
                            <img src="{$product->getMainImage()->getUrl(254, 254, 'axy')}" srcset="{$product->getMainImage()->getUrl(536, 536, 'axy')} 2x" loading="lazy" alt="{$product.title}" class="rs-image product-image">
                        </a>
                    </div>
                    <div class="product-data">
                        <div class="name">{$product['title']}</div>

                        {$old_cost = $product->getOldCost()}
                        <div class="price">{$cur_cost} {$product->getCurrency()}</div>

                        {include file="%catalog%/product_cart_button.tpl" stocks = $stocks only_prorder = $product['is_preorder']}

                        {if $product['is_preorder']}
                            <div class="remains">В наличии: много</div>
                        {else}
                            <div class="remains">В наличии: {intval($stocks[$affiliate_warehouse][0]['stock'])} {$product->getUnit()->stitle}</div>
                        {/if}

                    </div>
                </div>
            {/if}
        {/if}
    {/if}
{/if}
