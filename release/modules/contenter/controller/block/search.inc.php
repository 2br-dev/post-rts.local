<?php

namespace Contenter\Controller\Block;

use Exchange\Model\Importers\Catalog;
use Photo\Model\PhotoApi;
use \RS\Controller\Block;
use Affiliate\Model\AffiliateApi;
use Catalog\Model\Orm\Dir;
use Catalog\Model\Orm\Offer;
use Catalog\Model\Orm\Product;
use Catalog\Model\Orm\Xcost;
use Catalog\Model\Orm\Xstock;
use Shop\Model\Cart;
use RS\Config\Loader;
use Shop\Model\Orm\CartItem;

class Search extends Block
{

	public function actionIndex()
	{
		$affiliate = AffiliateApi::getCurrentAffiliate();
		$query = htmlspecialchars($_GET['q']);
		$affiliateId = (int)$affiliate->id;
		$costId = (int)$affiliate->cost_id;

		$warehouseRequest = \RS\Orm\Request::make()
		->from('vkiq_warehouses_x_affiliates')
		->select('warehouse_id')
		->where(['affiliate_id' => $affiliateId])
		->exec();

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

		$queryArray = explode(" ", $query);

		$outputArr = [];
		foreach($queryArray as $word){
			$outputArr[] = "p.title like '%$word%'";
		}
		$resultQuery = implode(' and ', $outputArr);

		$request = \RS\Orm\Request::make()
		->select("
			p.id, 
			d.name as parent, 
			top.name as top
			"
		)
		->from($product, 'p')
		->join($cost, 'price.product_id = p.id', 'price')
		->join($offer, 'p.id = offer.product_id', 'offer')
		->join($stock, 'p.id = stock.product_id', 'stock')
		->join($dir, 'p.maindir = d.id', 'd')
		->join($dir, 'd.parent = top.id', 'top')
		->where("(p._link_to_affiliate = 'a:0:{}' or p._link_to_affiliate not like '%s:2:\"$affiliateId\"%')")
		->where("offer.pricedata not like '$costId:\"original_value\";s:3:\"0\"'")
		->where("p.offers_json is not null")
		->where(['price.cost_id' => $costId])
		->where('price.cost_val > 0')
		->where("stock.warehouse_id in ($warehousesIds)")
		->where('stock.stock <> 0')
		->where($resultQuery)
		->orderby('top.name asc, d.name asc, p.title asc');
		
		$sql = $request->toSql();
		$result = $request->exec();
		
		$rows = [];
		$root = [];

		$router = \RS\Router\Manager::obj();

		while($row = $result->fetchRow()){
			$top			= $row['top'];
			$parent 		= $row['parent'];
			$id 			= (int)$row['id'];
			$root[$top][$parent][] = new $product($id);
		}
		
		$this->view->assign('router', $router);
		$this->view->assign('results', $root);
		return $this->result->setTemplate('search-results.tpl');
	}
}