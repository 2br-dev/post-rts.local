{$current_affiliate = \Affiliate\Model\AffiliateApi::getCurrentAffiliate()}
<main class="welcome">
    {include file="%pochtarts%/location.tpl"}
    <div class="content-wrapper">
        <div class="logo"></div>
{*        {if isset($smarty.get.success)}*}
        <div class="buttons-wrapper">
            <a class="bttn waves-effect waves-dark huge z-depth-3 touchable" href="/catalog/all/">Купить</a>
            {if !$current_affiliate['can_payment']}
                <a class="bttn waves-effect waves-dark huge z-depth-3 touchable" href="/search-order/">Поиск заказа</a>
            {/if}
        </div>
{*        {else}*}
{*            <p style="color: white;">Сервис временно не доступен. Ведутся технические работы.</p>*}
{*        {/if}*}
    </div>
</main>
<script src="{$THEME_JS}/master_custom.js"></script>
