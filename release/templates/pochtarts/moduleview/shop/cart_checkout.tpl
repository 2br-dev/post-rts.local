{* Шаблон страницы оформления заказа. Используется, если в административной панели опция "Тип оформления заказа" установлена в
 * значение "Оформление на одной странице", "Оформление в корзине". *}
{$config = ConfigLoader::byModule('shop')}

<main class="full-page">
    {include file="%pochtarts%/location.tpl"}
    {if $cart->getProductItems()}
        <section class="section content-wrapper {if $config->getCheckoutType() == 'cart_checkout'}cartCheckout{else}onePageCheckout{/if}">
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
                        <a href="javascript:window.location.reload();" class="touchable mdi mdi-refresh reload z-depth-3"></a>
                        <div class="logo"></div>
                    </div>
                </div>
            </div>

                {moduleinsert name='Shop\Controller\Block\Checkout'}

        </section>
    {else}
        <section class="section 100vh">
            <div class="container">
                <div class="text-center container col-lg-4 col-md-6 col-sm-8">
                    <div class="mb-4">
                        <img class="empty-page-img" src="{$THEME_IMG}/decorative/cart.svg" alt="">
                    </div>
                    <h2>{t}Корзина пуста{/t}</h2>
                    <p class="mb-lg-6 mb-5">
                        {t}В вашей корзине еще нет товаров.{/t}
                        {t}Добавьте понравившиеся товары из каталога, они будут отображаться здесь{/t}
                    </p>
                    <a href="{$router->getRootUrl()}" class="btn btn-primary">{t}Вернуться на главную{/t}</a>
                </div>
            </div>
        </section>
    {/if}
</main>
