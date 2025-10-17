{* Комплектации товара *}
{$shop_config = ConfigLoader::byModule('shop')}
{$current_affiliate = \Affiliate\Model\AffiliateApi::getCurrentAffiliate()}
{$affiliate_warehouse = $current_affiliate->getAffiliateWarehouse()}
{$offers_data = $product->getOffersJson(['noVirtual' => true, 'showStockNum' => true, 'showAllCosts' => true], true)}

{if $offers_data}
    <script rel="product-offers" type="application/json" data-check-quantity="{$shop_config->check_quantity}">{$offers_data|json_encode:320}</script>

    {if $offers_data['levels']}
        <div class="variant-product-options__list mb-4">
            {foreach $offers_data['offers'] as $offer}
                <p style="display: none;" id="offer_{$offer['id']}_in_cart" data-incart="{$product->getProductInCart($offer['id'])}">{$product->getProductInCart($offer['id'])}</p>
            {/foreach}
            {foreach $offers_data['levels'] as $level}
                <div>
{*                    <div class="fw-bold mb-2">{$level.title}:</div>*}
                    <ul class="item-product-choose" style="display: flex;">
                        {foreach $level.values as $key => $value}
                            {$check_offer = $product->checkOfferAvailable($offers_data, $affiliate_warehouse, $value)}
                            {if $check_offer}
                                <li {if isset($level.isVirtual) && $value.text == $first_offer_params[$level.title]}class="offer-active"{/if}>
                                    <div class="radio-{if isset($value['image'])}image{else}{$level.type|default:"list"}{/if}" style="margin: 0 10px;">
                                        <input autocomplete="off"
                                               id="mo_{$level.id}_{$key}"
                                               type="radio"
                                               name="multioffers[{$level.id}]"
                                               data-property-title="{$level.title}"
                                               data-property-id="{$level.id}"
                                               value="{$value.text}"
                                               {if isset($level.isVirtual) && $value.text == $first_offer_params[$level.title]}checked{/if}
                                               style="width: 0;"
                                        >

                                        <label for="mo_{$level.id}_{$key}" title="{$value.text}" class="bttn touchable">
                                            {if !$level.isPhoto} {* Если отображать не как фото (выпадающим списком) *}
                                                {if $level.type == 'color'}
                                                    {if $value.image}
                                                        <img src="{$value.image.url}" alt="">
                                                    {else}
                                                        <div class="radio-bg-color" style="background-color:{$value.color}"></div>
                                                    {/if}
                                                {elseif $level.type == 'image' && $value.image} {* Отображаем картинки *}
                                                    <img src="{$value.image.url}" alt="">
                                                {else} {* Обычный список, радиокнопки и др. *}
                                                    {$value.text}
                                                {/if}

                                            {else} {* Как фото, привязанные к комплектации *}
                                                {if isset($value.image)}
                                                    <img src="{$value.image.url}" alt="">
                                                {else}
                                                    {$value.text}
                                                {/if}
                                            {/if}
                                        </label>
                                    </div>
                                </li>
                            {/if}
                        {/foreach}
                    </ul>
                </div>
            {/foreach}
        </div>

        {if $offers_data['offers']}
            {$first_available_offer_id = $product->getFirstAvailableOfferId($offers_data, $affiliate_warehouse)}
            <input type="hidden" name="offer" value="{$first_available_offer_id}"/>
        {/if}
    {elseif $offers_data['offers'] && count($offers_data['offers'])>1}
        <div class="variant-product-options__list mb-4">
            <div>
                <div class="fw-bold mb-2">{$offers_data['offersCaption']}:</div>
                <ul class="item-product-choose">
                    {foreach $offers_data['offers'] as $key => $offer}
                        <li class="{if $offer@first}offer-active{/if} {if $shop_config->check_quantity && $offer.num <= 0}no-exists{/if}" style="margin-bottom: 10px;">
                            <div class="radio-image radio-image_txt">
                                <input autocomplete="off" value="{$offer.id}"
                                       type="radio" name="offer" {if $offer@first}checked{/if}
                                       id="offer_{$key}"
                                       style="width: 0;"
                                >

                                <label for="offer_{$key}" class="bttn touchable">{$offer.title}</label>
                            </div>
                        </li>
                    {/foreach}
                </ul>
            </div>
        </div>
    {/if}
{/if}
