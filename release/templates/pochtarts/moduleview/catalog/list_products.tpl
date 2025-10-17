{if $category->alias() == "all"}
    {include file="list_category.tpl"}
{else}
    {include file="list_categoryproducts.tpl"}
{/if}
