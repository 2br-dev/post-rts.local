{addjs file="core6/rsplugins/ajaxpaginator.js" basepath="common"}
{addjs file="%catalog%/rscomponent/listproducts.js"}
{addjs file="master.js"}

<main class="full-page">
	{include file="%pochtarts%/location.tpl"}
	<div class="content-wrapper">
		<div class="header">
		    <div class="header-top">
		        <div class="ht-left">
					<a href="/catalog/all/" class="bttn"><i class="mdi mdi-chevron-left"></i>Каталог</a>
		        </div>
		        <form class="ht-name" action="">
					<div class="search-field">
		            	{moduleinsert name="\Contenter\Controller\Block\SearchField"}
						<input type="submit" value="Поиск" class="bttn-accent touchable" id="do-search">
					</div>
		        </form>
		        <div class="ht-right">
		            {moduleinsert name="\Shop\Controller\Block\Cart"}
		        </div>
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
			{moduleinsert name="\Contenter\Controller\Block\Search"}
		</div>
	</div>
</main>