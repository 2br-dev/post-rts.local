<?php
namespace Pochtarts\Model\Behavior;
use function PhpOffice\PhpSpreadsheet\Calculation\Information\null;
use \RS\Orm\Type;

/**
* Объект - Расширения пользователя
*/
class CatalogProduct extends \RS\Behavior\BehaviorAbstract
{

    public function showSummOffersStock($offers_data, $affiliate_warehouse_id)
    {
        /**
         * @var \Catalog\Model\Orm\Product $product
         */
        $product = $this->owner;
        $product->fillCost();

        $in_cart = 0;

        $cart = \Shop\Model\Cart::currentCart();
        $cart_items = $cart->getItems();

        foreach ($offers_data['offers'] as $offer){

            foreach ($cart_items as $item){
                if($item->offer == $offer['id']){
                    $in_cart = $in_cart + $item->amount;
                }
            }

        }

        $amount = 0;

        foreach ($offers_data['offers'] as $offer) {
            if (intval($product->getCost(null, $offer['id'])) > 0){
                $amount = $amount + intval($offer['stock_num'][$affiliate_warehouse_id]);
            }
        }

        return $amount - $in_cart;
    }

    public function getProductInCart($offer_id)
    {
       $cart = \Shop\Model\Cart::currentCart();
       $cart_items = $cart->getItems();
       $amount = 0;

       foreach ($cart_items as $item){
           /**
            * @var \Shop\Model\Orm\CartItem $item
            */
            if($item->offer == $offer_id){
                $amount = $item->amount;
            }
       }

       return $amount;

    }

    public function getOfferStockCustom($offers_data, $affiliate_warehouse_id, $offer_id)
    {
        /**
         * @var \Catalog\Model\Orm\Product $product
         */
        $product = $this->owner;

        foreach ($offers_data['offers'] as $offer) {
            if($offer['id'] == intval($offer_id)){
                return intval($offer['stock_num'][$affiliate_warehouse_id]);
            }
        }

        return 0;

    }

    public function getFirstAvailableOfferId($offers_data, $affiliate_warehouse_id)
    {
        /**
         * @var \Catalog\Model\Orm\Product $product
         */
        $product = $this->owner;
        $product->fillCost();

        $cart = \Shop\Model\Cart::currentCart();
        $cart_items = $cart->getItems();

        foreach ($offers_data['offers'] as $offer){

            $amount = 0;

            foreach ($cart_items as $item){
                if($item->offer == $offer['id']){
                    $amount = $item->amount;
                }
            }

            if (intval($product->getCost(null, $offer['id'])) > 0 && intval($offer['stock_num'][$affiliate_warehouse_id]) - $amount > 0) {
                return $offer['id'];
            }
        }

        return 0;
    }

    public function checkOfferAvailable($offers_data, $affiliate_warehouse_id, $level_offer_value)
    {
        /**
         * @var \Catalog\Model\Orm\Product $product
         */
        $product = $this->owner;
        $product->fillCost();

        $cart = \Shop\Model\Cart::currentCart();
        $cart_items = $cart->getItems();

        $check = false;

        foreach ($offers_data['offers'] as $offer){

            $amount = 0;

            foreach ($cart_items as $item){
                if($item->offer == $offer['id']){
                    $amount = $item->amount;
                }
            }

            if (intval($product->getCost(null, $offer['id'])) > 0 && intval($offer['stock_num'][$affiliate_warehouse_id]) - $amount > 0 && $level_offer_value['text'] == $offer['info'][0][1]) {
                $check = true;
            }
        }

        return $check;

    }

    public function checkOffersAvailable($offers_data, $current_affiliate, $affiliate_warehouse_id)
    {
        /**
         * @var \Catalog\Model\Orm\Product $product
         */
        $product = $this->owner;
        $product->fillCost();

        $check = false;

        foreach ($offers_data['offers'] as $offer){
            if (intval($product->getCost(null, $offer['id'])) > 0 && intval($offer['stock_num'][$affiliate_warehouse_id]) > 0) {
                $check = true;
            }
        }

        return $check;
    }

    public function getMinOfferCost($offers_data)
    {
        /**
         * @var \Catalog\Model\Orm\Product $product
         */
        $product = $this->owner;
        $product->fillCost();

        $min_cost = 0;

        foreach ($offers_data['offers'] as $offer){
            if (intval($product->getCost(null, $offer['id'])) < $min_cost || $min_cost == 0) {
                $min_cost = intval($product->getCost(null, $offer['id']));
            }
        }

        return $min_cost;

    }

    public function check($item)
    {
        /**
         * @var \Catalog\Model\Orm\Product $product
         */
        $product = $this->owner;
        $current_affiliate = \Affiliate\Model\AffiliateApi::getCurrentAffiliate();
        $affiliate_warehouse = $current_affiliate->getAffiliateWarehouse();
        $stocks = $product->getWarehouseStock();
        $count = $stocks[$affiliate_warehouse][0]['stock'];
        $product->fillCost();

        $offer_id = intval($item['cartitem']['offer']);

        foreach ($stocks[$affiliate_warehouse] as $stock){
            if($stock['offer_id'] == $offer_id){
                $count = intval($stock['stock']);
            }
        }
//        echo '<pre>';
//        var_dump(intval($item['cartitem']['amount']));
        if(($count <= 0 || $count - intval($item['cartitem']['amount']) < 0) && !$product['is_preorder']){
//            var_dump($item);
            return false;
        }

        if($product->getCost() == 0) {
            return false;
        }

        return true;
    }
    
    public function overLimit($amount)
    {
        /**
         * @var \Catalog\Model\Orm\Product $product
         */
        $product = $this->owner;
        $product_limit = $product->getLimit();

        if($product_limit !== 0 && $product_limit < intval($amount)){
            return true;
        }

        return false;
    }

    public function getLimit()
    {
        /**
         * @var \Catalog\Model\Orm\Product $product
         */
        $product = $this->owner;
        $current_affiliate = \Affiliate\Model\AffiliateApi::getCurrentAffiliate();
        $product_limits = @unserialize($product['limit_serialize']);
        $result = 0;

        // 1. Проверим ограничения выбранного филиала у товара
        foreach ($product_limits as $product_limit) {
            if($current_affiliate['id'] == $product_limit['affiliate_id']){
                $result = intval($product_limit['num']);
            }
        }

        // 2. Если ограничений выбранного филиала не установлены, то проверим ограничения у родительского филиала
        if($result == 0){
            $parent_affiliate = new \Affiliate\Model\Orm\Affiliate($current_affiliate['parent_id']);
            foreach ($product_limits as $product_limit) {
                if($parent_affiliate['id'] == $product_limit['affiliate_id']){
                    $result = intval($product_limit['num']);
                }
            }
        }

        return $result;
    }
}

