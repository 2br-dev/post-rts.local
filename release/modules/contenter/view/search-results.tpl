<div class="overflow">
	<div class="search-results">
	{foreach $results as $key=>$result}
		<h2>{$key}</h2>
		{foreach $result as $fkey=>$folder}
			<h3>{$fkey}</h3>
			<div class="products">
			{foreach $folder as $product}
				{include file="%catalog%/one_product.tpl"}
			{/foreach}
			</div>
		{/foreach}
	{/foreach}
	</div>
</div>
