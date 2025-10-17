{* Диалог выбора комплектации товара, вызывается всегда, когда из списка товаров происходит добавление в корзину *}
{extends "%THEME%/helper/wrapper/dialog/standard.tpl"}

{block "title"}{t}Комплектации{/t}{/block}
{block "body"}
    {$catalog_config = ConfigLoader::byModule('catalog')}

    {* Загружаем все сведения о комплектациях из кэш данных *}
    {$offers_data = $product->getOffersJson(['images' => [], 'noVirtual' => true, 'showStockNum' => true, 'showAllCosts' => true], true)}

    <div class="product-variant-second rs-multi-complectations
            {if !$product->isAvailable()} rs-not-avaliable{/if}
            {if $product->canBeReserved()} rs-can-be-reserved{/if}
            {if $product.reservation == 'forced'} rs-forced-reserve{/if}" data-id="{$product.id}">

            <div class="modal-item mb-4">
                <div class="mb-2">{$product.title}</div>
{*                <div class="mb-2 text-gray fs-5">{t}Артикул{/t}: <span class="rs-product-barcode">{$product.barcode}</span></div>*}

                <div class="d-flex align-items-center justify-content-between">
                    {$old_cost = $product->getOldCost()}
                    {$new_cost = $product->getCost()}
                    {if $old_cost && $new_cost != $old_cost}
                        <span class="text-decoration-line-through text-gray fs-5 me-3">
                            <span class="rs-price-old">{$old_cost}</span>
                            {$product->getCurrency()}
                        </span>
                    {/if}
                    <span style="font-size: 14px; color: #aaa;">
                        в наличии: <span id="offer_stock_elem"></span>
                        шт.
                    </span>
                    <span class="fs-3 fw-bold">
                        <span class="rs-price-new">{$new_cost}</span>
                        {$product->getCurrency()}

                        {if $catalog_config.use_offer_unit}
                            <span class="rs-unit-block">/ <span class="rs-unit">{$product->getMainOffer()->getUnit()->stitle}</span></span>
                        {/if}
                    </span>
                </div>
            </div>
            {$current_affiliate = \Affiliate\Model\AffiliateApi::getCurrentAffiliate()}
            {$affiliate_warehouse = $current_affiliate->getAffiliateWarehouse()}
            {$first_available_offer_id = $product->getFirstAvailableOfferId($offers_data, $affiliate_warehouse)}
            {if $first_available_offer_id > 0}
                <div class="pt-1">
                    {include "%catalog%/product_offers.tpl"}
                </div>
                <div style="text-align: center;">
                    <a
                        data-href="{$router->getUrl('shop-front-cartpage', ["add" => $product.id])}"
                       class="bttn-accent touchable rs-to-cart rs-no-modal-cart rs-buy"
                    >
                        <i class="mdi mdi-cart-arrow-down"></i>
                        {t}В корзину{/t}
                    </a>
                </div>
            {else}
                <p>Недоступно</p>
            {/if}
    </div>
{/block}
