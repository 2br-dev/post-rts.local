{addjs file="core6/rsplugins/ajaxpaginator.js" basepath="common"}
{addjs file="%catalog%/rscomponent/listproducts.js"}
{$list = $this_controller->api->addProductsDirs($list)}
{$list = $this_controller->api->addProductsMultiOffersInfo($list)}
{$current_affiliate = \Affiliate\Model\AffiliateApi::getCurrentAffiliate()}
<main class="full-page">
    {include file="%pochtarts%/location.tpl"}
    <div class="content-wrapper">
        <div class="header">
            <div class="header-top">
                <div class="ht-left">
                    {if $category->isSubCategory()}
                        {$parent = $category->getParent()}
                        <a href="{$parent->getUrl()}" class="bttn"><i class="mdi mdi-chevron-left"></i>Назад</a>
                    {else}
                        <a href="/catalog/all/" class="bttn"><i class="mdi mdi-chevron-left"></i>Каталог</a>
                    {/if}
                    <a href="javascript:void(0);" class="mdi mdi-magnify" id="toggle-search"></a>
                </div>
                <div class="ht-name">
                    <h1>{$category['name']}</h1>
                </div>
                <div class="ht-right">
                    {moduleinsert name="\Shop\Controller\Block\Cart"}
                </div>
                <form class="ht-search" action="/search/">
					<div class="input-field"><input type="search" placeholder="Например, лапша Доширак с грибами" class="text-kb" name="q"></div>
					<div class="buttons">
						<a href="/search/" class="bttn-accent touchable" id="do-search">Поиск</a>
						<a href="javascript:void(0);" class="bttn-cancel" id="close-search">Отмена</a>
					</div>
				</form>
                {include file="%pochtarts%/header_logo.tpl"}
            </div>
            <div class="header-bottom">
                <div class="quick-categories-wrapper">
                    <div class="quick-categories overflow">
                        {$dir_api = \Catalog\Model\DirApi::getInstance()}
                        {$dirs = $dir_api->getList()}
                        <a href="#!" class="scroll-button" id="scroll-left"><i class="mdi mdi-chevron-left"></i></a>
                        {foreach $dirs as $dir_item}
                            {if $dir_item['is_spec_dir'] == 'N' && $dir_item['parent'] == '0'}
                                <a class="quick-category {if $category['id'] == $dir_item['id']}active{/if}" href="{$dir_item->getUrl()}">{$dir_item['name']}</a>
                            {/if}
                        {/foreach}
                        <a href="#!" class="scroll-button" id="scroll-right"><i class="mdi mdi-chevron-right"></i></a>
                    </div>
                </div>
            </div>
        </div>
        <div class="content">
            <div class="overflow">
                {moduleinsert name="Contenter\Controller\Block\SubCategories" catId=$category->id}
                {* {$sub_categories = $category->getSubCategories()}
                {if !empty($sub_categories)}
                    <div class="subcategories">
                        {foreach $sub_categories as $sub_category}
                            <a class="subcategory" href="{$sub_category->getUrl()}">
                                <span class="icon">
                                    <img src="{$sub_category.__image->getUrl(50, 50, 'axy')}" alt="{$sub_category['name']}" class="lazy">
                                </span>
                                <span class="name">{$sub_category['name']}</span>
                            </a>
                        {/foreach}
                    </div>
                    <div class="text-divider">
                        Вы можете выбрать подкатегорию выше<span class="mdi mdi-arrow-up-bold"></span> или просмотреть весь товар категории ниже <span class="mdi mdi-arrow-down-bold"></span>
                    </div>
                {/if} *}
                <div id="products" class="products">
                    {function emptyList}
                        <div class="text-center mt-6 container col-lg-4 col-md-6 col-sm-8">
                            <div class="mb-lg-6 mb-4">
                                <img class="empty-page-img" src="{$THEME_IMG}/decorative/search.svg" alt="{t}Ничего не найдено{/t}">
                            </div>
                            <p class="mb-lg-6 mb-5">{$reason}</p>
                            {if $button_link}
                                <a href="{$button_link|default:$SITE->getRootUrl()}" class="btn btn-primary">{$button_text|default:"{t}На главную{/t}"}</a>
                            {/if}
                        </div>
                    {/function}

                    {if count($list) || $is_filter_active}
                        {if $list}
                            {foreach $list as $product}
                                {include file="%catalog%/one_product.tpl"}
                            {/foreach}
                        {else}
                            {if $query === ""}
                                {emptyList button_link=false reason="{t}В этой категории нет товаров. Попробуйте найти ваш товар в другой категории.{/t}"}
                            {else}
                                {emptyList reason="{t}По вашему запросу ничего не найдено. Проверьте правильность введенного запроса{/t}"}
                            {/if}
                        {/if}
                    {else}
                        {if $query === ""}
                            {emptyList button_link=false reason="{t}В этой категории нет товаров. Попробуйте найти ваш товар в другой категории.{/t}"}
                        {else}
                            {emptyList reason="{t}По вашему запросу ничего не найдено. Проверьте правильность введенного запроса{/t}"}
                        {/if}
                    {/if}
                </div>
            </div>
        </div>
    </div>
</main>
