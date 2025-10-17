{$current_affiliate = \Affiliate\Model\AffiliateApi::getCurrentAffiliate()}
<div class="header">
    <div class="header-top">
        <div class="ht-left">
            <a href="/" class="bttn touchable"><i class="mdi mdi-chevron-left"></i>Главная</a>
        </div>
        <div class="ht-left">
            <a href="javascript:void(0);" class="mdi mdi-magnify" id="toggle-search"></a>
        </div>
        <div class="ht-name">
            <h1>Каталог</h1>
        </div>
        <div class="ht-right">
            {moduleinsert name="\Shop\Controller\Block\Cart"}
            </div>
        <div class="ht-right">
            
            <div class="logo"></div>

{*            <a href="javascript:window.location.reload();" class="mdi mdi-refresh reload z-depth-3"></a>*}

        </div>
        <form class="ht-search" action="/search/">
			<div class="input-field"><input type="search" placeholder="Например, лапша" class="text-kb" name="q"></div>
			<div class="buttons">
				<a href="/search/" class="bttn-accent touchable" id="do-search">Поиск</a>
				<a href="javascript:void(0);" class="bttn-cancel" id="close-search">Отмена</a>
			</div>
		</form>
    </div>
</div>
