{$dir_api = \Catalog\Model\DirApi::getInstance()}
{$dirs = $dir_api->getList()}
<main class="full-page">
    {include file="%pochtarts%/location.tpl"}
    <div class="content-wrapper">
        {include file="%pochtarts%/header.tpl"}
        <div class="content">
            <div class="categories overflow">

                {foreach $dirs as $dir_item}
                    {if $dir_item['is_spec_dir'] == 'N' && $dir_item['parent'] == '0'}
                        <div class="category-card">
                            <a href="{$dir_item->getUrl()}" class="touchable"><img src="{$dir_item->getMainImage(713, 356, 'axy')}" alt="" class="category-image"></a>
                            <div class="category-name">
                                <a href="{$dir_item->getUrl()}" class="touchable">{$dir_item['name']}</a>
                            </div>
                        </div>
                    {/if}

                {/foreach}
            </div>
        </div>
    </div>
</main>
