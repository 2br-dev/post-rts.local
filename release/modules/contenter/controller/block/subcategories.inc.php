<?php

namespace Contenter\Controller\Block;

use Catalog\Model\Orm\Dir;
use Catalog\Model\Orm\Offer;
use Catalog\Model\Orm\Product;
use Catalog\Model\Orm\Xcost;
use Catalog\Model\Orm\Xstock;
use \RS\Controller\Block;
use Affiliate\Model\AffiliateApi;
use RS\Orm\Type\Image;

class SubCategories extends Block
{

	public function actionIndex()
	{
		$ownerId = $this->user;
		$affiliate = AffiliateApi::getCurrentAffiliate();

		// ID филиала
		$affiliateId = (int)$affiliate->id;
		$costId = (int)$affiliate->cost_id;
		
		// TODO Как сюда попали 3 склада?
		// $warehouseId = $affiliate->getLinkedWarehouses();

		/**
		 * @var \RS\Db\Result $warehouseRequest
		 */
		$warehouseRequest = \RS\Orm\Request::make()
		->from('vkiq_warehouses_x_affiliates')
		->select('warehouse_id')
		->where(['affiliate_id' => $affiliateId])
		->exec();

		$catId = (int)$this->getParam('catId');

		$rows = [];
		while($row = $warehouseRequest->fetchRow()){
			$rows[] = $row['warehouse_id'];
		}

		$warehousesIds = implode(",", $rows);

		$product = new Product();
		$cost = new Xcost();
		$offer = new Offer();
		$stock = new Xstock();
		$dir = new Dir();

		$where = "
			(((p._link_to_affiliate = 'a:0:{}' or p._link_to_affiliate not like '%s:2:\"$affiliateId\"%') 
			AND offer.pricedata not like '$costId:\"original_value\";s:3:\"0\"' 
			AND (`price`.`cost_id` = '$costId') 
			AND price.cost_val > 0 
			AND stock.warehouse_id in ($warehousesIds) 
			AND stock.stock > 0)  or p.is_preorder = 1) AND `top`.`id` = '$catId'
		";

		/**
		 * @var \RS\Orm\Request $request
		 */
		$request = \RS\Orm\Request::make()
		->select('d.name, d.image, d.alias, count(*) as count')
		->from($product, 'p')
		->join($cost, 'price.product_id = p.id', 'price')
		->join($offer, 'p.id = offer.product_id', 'offer')
		->join($stock, 'p.id = stock.product_id', 'stock')
		->join($dir, 'p.maindir = d.id', 'd')
		->join($dir, 'd.parent = top.id', 'top')
		->where($where)
		->groupby('name, d.image, d.alias')
		->orderby('name asc');

		// $sql = $request->toSql();
		$result = $request->exec();
		
		$subcategories = [];
		$imgSystem = new \RS\Img\Core(
			\Setup::$ROOT,
			'/storage/system/original',
			'/storage/system/resized'
		);

		$default = "nophoto.jpg";

		while($row = $result->fetchRow()){
			
			$filename = $row["image"] != "" ? explode("_", $row['image'])[0] : $default;
			$row['image'] = $imgSystem->getImageUrl($filename, 50, 50, 'axy');

			$link = \RS\Router\Manager::obj()->getUrl('catalog-front-listproducts', ['category' => $row['alias']], false);
			$row['link'] = $link;

			$subcategories[] = $row;
		}

		$this->view->assign('subcategories', $subcategories);
		return $this->result->setTemplate('subcategories.tpl');
	}
}