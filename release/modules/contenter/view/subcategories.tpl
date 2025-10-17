{if !empty($subcategories)}
<div class="subcategories">
	{foreach $subcategories as $entry}
		<a class="subcategory" href="{$entry['link']}">
			<span class="icon">
				<img src="{$entry['image']}" alt="{$entry['name']}" class="lazy">
			</span>
			<span class="name">{$entry['name']}</span>
		</a>
	{/foreach}
</div>
<div class="text-divider">
	Вы можете выбрать подкатегорию выше<span class="mdi mdi-arrow-up-bold"></span> или просмотреть весь товар категории ниже <span class="mdi mdi-arrow-down-bold"></span>
</div>
{/if}