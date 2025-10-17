{$affiliates = \Affiliate\Model\AffiliateApi::staticSelectList()}

{foreach from=$affiliates item=affiliate key=key}
    <div class="limit-block">
        <p>{$affiliate}<input name="limit[{$key}]" value="{$elem.limit[$key]}"></p>
    </div>
{/foreach}


