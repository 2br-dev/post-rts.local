<?php

namespace pochtarts\Config;

use Affiliate\Model\AffiliateApi;
use Catalog\Model\Orm\Offer;
use Catalog\Model\Orm\Xcost;
use Catalog\Model\Orm\Xstock;
use Exchange\Model\Importers\Catalog;
use Pochtarts\Model\AffiliateFilter;
use Catalog\Model\StockManager;
use PochtaRts\Model\CsvPreset\CustomCSVColumns;
use RS\Event\HandlerAbstract;
use RS\Orm\Type\ArrayList;
use RS\Orm\Type\Integer;
use RS\Orm\Type\Varchar;
use RS\Orm\Type\Date;
use RS\Orm\Type\VariableList;
use RS\Router\Route as RouterRoute,
    \RS\Html\Table\Type as TableType;
use \Catalog\Model\Orm\Product;

/**
 * Класс содержит обработчики событий, на которые подписан модуль
 */
class Handlers extends HandlerAbstract
{
    /**
     * Добавляет подписку на события
     *
     * @return void
     */
    function init()
    {
        $this->bind('getroute');  //событие сбора маршрутов модулей
        $this
            ->bind('orm.init.affiliate-affiliate')
            ->bind('orm.init.partnership-partner')
            ->bind('orm.init.shop-order')
            ->bind('orm.init.users-user')
            ->bind('orm.init.catalog-product')
            ->bind('orm.beforewrite.catalog-product')
            ->bind('orm.afterload.catalog-product')
            ->bind('orm.afterwrite.affiliate-affiliate')
            ->bind('start')
            ->bind('initialize')
            ->bind('controller.exec.shop-admin-orderctrl.index')
            ->bind('controller.exec.catalog-admin-ctrl.index')
            // ->bind('exchange.orderexport.after')
            ->bind('orm.beforewrite.shop-order')
            ->bind('orm.afterwrite.shop-order')
            ->bind('orm.afterwrite.catalog-product')
            ->bind('orm.afterwrite.catalog-offer')
            ->bind('cart.getcartdata')
            ->bind('csv.scheme.afterconstruct.shop-order')
            ->bind('exchange.document.after')
            ->bind('controller.beforeexec.affiliate-front-change')
            ->bind('cart.update.after')
            ->bind('cart.addproduct.after')
            ->bind('cart.removeitem.after')
            ;
    }

    public static function cartRemoveItemAfter($params)
    {
        /**
         * @var \Shop\Model\Cart $cart;
         */
        $cart = $params['cart'];
        $items = $cart->getItems();
        $weight = $cart->getTotalWeight();
        
        $bagsMinCount = Ceil($weight / 1000 / 5);

        // Получаем количество НЕпакетов
        /**
         * @var \Shop\Model\Orm\CartItem $item
         */
        $nonBags = 0;
        $bagItem = null;
        foreach($items as $item){

            $extra = $item->getExtraParam('additional_uniq');
            
            if($extra == 'manual-bag'){
                $bagItem = $item;
            }else{
                $nonBags++;
            }
        }

        if($bagItem != null)
        {

            if($nonBags > 0){
                $bagItem->amount = $bagsMinCount;
                $cart->update();
            }else{
                $cart->removeItem($bagItem->uniq);
            }
        }
    }

    public static function cartAddproductAfter($params)
    {
        $cart = $params['cart'];
        Handlers::addBags($cart);
    }

    public static function orderChange($params)
    {
        $cart = $params['cart'];
        Handlers::addBags($cart);
    }

    public static function cartUpdateAfter($params)
    {
        $cart = $params['cart'];
        Handlers::addBags($cart);
    }

    /**
     * Summary of addBags
     * @param \Shop\Model\Cart $cart
     * @return void
     */
    private static function addBags($cart)
    {

        // Получаем настройки модуля
        $config = \RS\Config\Loader::byModule('pochtarts');
        $addBagsParam = (bool)$config['add_bags'];

        // Берём первый указанный пакет
        $bagId = (int)$config['extra_bags']['product'][0];

        // Если автоматически добавлять пакеты не нужно, выходим
        if(!$addBagsParam) return;

        // Проверям наличие продукта на складе
        $affiliate = AffiliateApi::getCurrentAffiliate();
        $affiliateId = (int)$affiliate->id;
        $costId = (int)$affiliate->cost_id;

        /**
         * @var \Shop\Model\Cart $cart
         */
        
        $weight = $cart->getTotalWeight();

        // Минимальное количество пакетов
        $bagsMinCount = Ceil($weight / 1000 / 5);

		/**
		 * @var \RS\Db\Result $warehouseRequest
		 */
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

		$where = "
            (((p._link_to_affiliate = 'a:0:{}' or p._link_to_affiliate not like '%s:2:\"$affiliateId\"%') 
			AND offer.pricedata not like '$costId:\"original_value\";s:3:\"0\"' 
			AND (price.cost_id = '$costId') 
			AND price.cost_val > 0 
			AND stock.warehouse_id in ($warehousesIds) 
			AND stock.stock >= $bagsMinCount)  or p.is_preorder = 1) AND p.id = '$bagId'
            ";
            
        /**
		 * @var \RS\Orm\Request $request
		 */
        $request = \RS\Orm\Request::make()
        ->select('stock.stock')
        ->from($product, 'p')
		->join($cost, 'price.product_id = p.id', 'price')
		->join($offer, 'p.id = offer.product_id', 'offer')
		->join($stock, 'p.id = stock.product_id', 'stock')
        ->where($where);

        // Если не нашлось пакетов, выходим
        /**
         * @var \RS\Db\Result $value
         */
        $result = $request->exec();
        if($result->rowCount() == null) return;

        // Проверяем наличие пакетов в корзине
        $items = $cart->getProductItems();

        // TODO Вынести в настройки модуля
        /** 
         * @var \Catalog\Model\Orm\Product $bagItem
         */
        foreach($items as $item){
            $pid = (int)$item['product']->id;
            if($pid == $bagId){
                $bagItem = $item;
            }
        }

        // Удаляем имеющиеся пакеты
        // Если в корзине есть пакеты, убеждаемся, что их количество не меньше, чем необходимо
        $items = $cart->getItems();
        $bagsInCart = 0;
        $bagsItem = null;
        foreach($items as $item){
            $extra = $item->getExtraParam();
            if($extra['additional_uniq'] == 'manual-bag'){
                $bagsInCart += $item->amount;
                $bagsItem = $item;
            }
        }

        if($bagsInCart < $bagsMinCount){
            $cart->removeItem($bagsItem->uniq);
            $cart->addProduct($bagId, $bagsMinCount, null, null, null, null, 'manual-bag');
        }else{
            if($bagsInCart != $bagsMinCount){
                $bagsItem->amount = $bagsMinCount;
                $cart->update();
            }
        }
    
    }

    public static function controllerBeforeExecAffiliateFrontChange($params)
    {
        $current_cart = \Shop\Model\Cart::currentCart();
        $products = $current_cart->getProductItems();
        $current_affiliate = \Affiliate\Model\AffiliateApi::getCurrentAffiliate();
        $controller = $params['controller'];
        $selected_affiliate = $controller->url->request('affiliate', TYPE_STRING);
        if($selected_affiliate != $current_affiliate['alias']){
            foreach ($products as $item) {
                unset($_SESSION[\Shop\Model\Cart::SESSION_CART_PRODUCTS][$item['product']['id']]);
            }
            $current_cart->clean();
        }
    }

    public static function ormAfterWriteCatalogOffer($params)
    {
        /**
         * @var \Catalog\Model\Orm\Product $product
         */
        $offer = $params['orm'];
        $current_user = \RS\Application\Auth::getCurrentUser();

        $controlproduct = new \PochtaRts\Model\Orm\ControlProduct();
        $controlproduct['product_id'] = $offer['product_id'];
        $controlproduct['offer_id'] = $offer['id'];
        if($current_user['id'] == 26){
            $controlproduct['user_id'] = '1C';
        }else{
            $controlproduct['user_id'] = $current_user['id'];
        }
        $controlproduct['ip'] = $_SERVER['REMOTE_ADDR'];
        $controlproduct['dateof'] = date('Y-m-d H:i:s');

        $controlproduct->insert();
    }

    public static function ormAfterWriteCatalogProduct($params)
    {
        /**
         * @var \Catalog\Model\Orm\Product $product
         */
        $product = $params['orm'];
        $current_user = \RS\Application\Auth::getCurrentUser();

        $controlproduct = new \PochtaRts\Model\Orm\ControlProduct();
        $controlproduct['product_id'] = $product['id'];
        if($current_user['id'] == 26){
            $controlproduct['user_id'] = '1C';
        }else{
            $controlproduct['user_id'] = $current_user['id'];
        }
        $controlproduct['ip'] = $_SERVER['REMOTE_ADDR'];
        $controlproduct['dateof'] = date('Y-m-d H:i:s');

        $controlproduct->insert();
    }

    public static function csvSchemeAfterConstructShopOrder($params)
    {
        $scheme = $params['scheme'];
        $scheme->addPreset(new CustomCSVColumns([]));
    }

    public static function ormBeforewriteCatalogProduct($params)
    {
        $product = $params['orm'];
        if ($product->isModified('limit')) {
            $product['limit_serialize'] = serialize($product['limit']);
        }
    }

    public static function ormAfterloadCatalogProduct($params)
    {
        $product = $params['orm'];
        $product['limit'] = @unserialize((string)$product['limit_serialize']) ?: [];
    }

    public static function ormAfterWriteShopOrder($params)
    {
        /**
         * @var \Shop\Model\Orm\Order $order
         */
        $order = $params['orm'];
        $flag = $params['flag'];

        $order_status_before = $order->this_before_write['status'];
        
        $cancelled = \Shop\Model\UserStatusApi::getStatusesIdByType(\Shop\Model\Orm\UserStatus::STATUS_CANCELLED);
        $current_affiliate = \Affiliate\Model\AffiliateApi::getCurrentAffiliate();
        $affiliate_warehouse = $current_affiliate->getAffiliateWarehouse();
//        !in_array($order['status'], $cancelled) ||
        if ($affiliate_warehouse == 7) {
            $stock_manager = StockManager::getInstance();
            $stock_manager->updateRemainsFromOrder($order, $flag, $order['back_warehouse']);

        }
    }

    public static function ormInitCatalogProduct(\Catalog\Model\Orm\Product $orm)
    {
        $orm->getPropertyIterator()->append([
            t('Основные'),
                'is_preorder' => new Integer([
                    'description' => t('Только по предзаказу'),
                    'checkBoxView' => [1, 0],
                    'maxLength' => 1,
                    'default' => 0
                ]),
            t('Ограничения'),
//                'limit' => new \RS\Orm\Type\ArrayList(array(
//                    'template' => '%pochtarts%/catalog/limit.tpl',
//                    'meVisible' => false
//                )),
                'limit_serialize' => new \RS\Orm\Type\Text([
                    'description' => t('лимиты в сериализованном виде'),
                    'visible' => false
                ]),
                'limit' => (new VariableList())
                    ->setTableFields([
                        new VariableList\SelectVariableListField('affiliate_id', t('Филиал'), [], ['\Affiliate\Model\AffiliateApi', 'staticSelectList']),
                        new VariableList\TextVariableListField('num', t('Ограничение'))
                    ])
        ]);
    }

    public static function exchangeDocumentAfter($params)
    {
        /**
         * @var \Shop\Model\Orm\Order $order
         */
        $order = $params['order'];
        $importer = $params['importer'];
        $config = \RS\Config\Loader::byModule(__CLASS__);

        foreach ($importer->getSimpleXML()->ЗначенияРеквизитов->ЗначениеРеквизита as $one) {
            if($one->Наименование == 'Статус заказа'){
                if($one->Значение == 'На согласовании') {
                    $order['status'] = $config['status_new'];
                }
                if($one->Значение == 'К выполнению / В резерве') {
                    $order['status'] = $config['status_paid'];
                }
                if($one->Значение == 'Отгружен') {
                    $order['status'] = $config['status_in_progress'];
                }
                if($one->Значение == 'Закрыт') {
                    $order['status'] = $config['status_success'];
                }
                if($one->Значение == 'Отменен') {
                    $order['status'] = $config['status_cancel'];
                }
                if($one->Значение == 'Возврат') {
                    $order['status'] = $config['status_refund'];
                }
            }
        }
        $order->update();
    }

    public static function exchangeOrderExportAfter($params)
    {
        /**
         * @var \Shop\Model\Orm\Order $order
         */
        $order = $params['order'];
        $importer = $params['importer'];
        $config = \RS\Config\Loader::byModule(__CLASS__);

        foreach ($importer->getSimpleXML()->ЗначенияРеквизитов->ЗначениеРеквизита as $one) {
            if($one->Наименование == 'Статус заказа'){
                if($one->Значение == 'На согласовании') {
                    $order['status'] = $config['status_new'];
                }
                if($one->Значение == 'К выполнению') {
                    $order['status'] = $config['status_paid'];
                }
                if($one->Значение == 'Отгружен') {
                    $order['status'] = $config['status_in_progress'];
                }
                if($one->Значение == 'Закрыт') {
                    $order['status'] = $config['status_success'];
                }
                if($one->Значение == 'Отменен') {
                    $order['status'] = $config['status_cancel'];
                }
                if($one->Значение == 'Возврат') {
                    $order['status'] = $config['status_refund'];
                }
            }
        }
        
        $order->update();

    }

    public static function ormInitUsersUser(\Users\Model\Orm\User $orm)
    {
        $orm->getPropertyIterator()->append([
            t('Основные'),
                'dateofbirth' => new Date([
                    'description' => t('Дата рождения')
                ])
        ]);
    }

    public static function cartGetCartData($params)
    {
        $cart = $params['cart'];
        $cart_result = &$params['cart_result'];
        $cart_data = $cart->getProductItems();

        foreach ($cart_data as $item){
            /**
             * @var \Catalog\Model\Orm\Product $product
             */
            $product  = $item['product'];
            $check = $product->check($item);

            if(!$check){
                $cart_result['errors'] = [
                    t('В корзине есть товары недоступные для заказа. Проверьте состав корзины')
                ];
                $cart_result['has_error'] = true;
            }
        }
    }

    public static function ormBeforeWriteShopOrder($params, \RS\Event\Event $event)
    {
        $flag = $params['flag'];
        /**
         * @var \Shop\Model\Orm\Order $order
         */
        $order = $params['orm']; // ORM объект - заказ

        $cancelled = \Shop\Model\UserStatusApi::getStatusesIdByType(\Shop\Model\Orm\UserStatus::STATUS_CANCELLED);
        $current_affiliate = \Affiliate\Model\AffiliateApi::getCurrentAffiliate();
        $affiliate_warehouse = $current_affiliate->getAffiliateWarehouse();

        if (in_array($order['status'], $cancelled)){
            $order->setSpecialParam($order::SPECIAL_DISABLE_CHECK_QUANTITY, true);
        }

        $cart = $order->getCart();
        $cart_data = $cart->getProductItems();

        // Записываем данные по остатку товара на момент заказа

        foreach ($cart_data as $item) {

            $product = $item['product'];
            $offer_id = intval($item['cartitem']['offer']);
            $stocks = $product->getWarehouseStock();
            $count = $stocks[$affiliate_warehouse][0]['stock'];

            foreach ($stocks[$affiliate_warehouse] as $stock){
                if($stock['offer_id'] == $offer_id){
                    $count = intval($stock['stock']);
                }
            }

//          $stock = intval($stocks[$affiliate_warehouse][0]['stock']);
            $control_stock = new \Pochtarts\Model\Orm\ControlStock();
            $control_stock['order_id'] = $order['order_num'];
            $control_stock['product_id'] = $product['id'];
            $control_stock['stock'] = $count;
            $control_stock['is_preorder'] = $product['is_preorder'];
            $control_stock['offer_id'] = $offer_id;
            $control_stock['count_in_order'] = $item['cartitem']['amount'];
            $control_stock['date_of'] = $order['dateof'];
            $control_stock['ip'] = $_SERVER['REMOTE_ADDR'];
            if($flag == $order::INSERT_FLAG) {
                $control_stock['action'] = 'insert';
            }else{
                $control_stock['action'] = 'update';
            }

            $current_user = \RS\Application\Auth::getCurrentUser();
            if($current_user['id'] == 26){
                $control_stock['user_id'] = '1C';
            }else{
                $control_stock['user_id'] = $current_user['id'];
            }

            $order_status = $order->getStatus();
            $control_stock['order_status'] = $order_status['title'];

            $control_stock->insert();

        }

        foreach ($cart_data as $item) {
            /**
             * @var \Catalog\Model\Orm\Product $product
             */
            $product = $item['product'];

            $check = $product->check($item);

            $amount = $item['cartitem']['amount'];
            $over_limit = $product->overLimit($amount);

            if(!$check){
                $order->addError("В Корзине есть товары не доступные к заказу. Проверьте корзину");
            }

            if($over_limit){
                $order->addError("В Корзине есть товары количество, которых превышает лимит. Проверьте корзину");
            }
        }

        if($flag == $order::INSERT_FLAG && $order->hasError()){
            $event->stopPropagation();
        }

        if ($flag == $order::INSERT_FLAG && $order['is_colony']){

            $current_affiliate = \Affiliate\Model\AffiliateApi::getCurrentAffiliate();
            $user_api = new \Users\Model\Api();

            if($current_affiliate['can_payment']){
                $match = self::explodeFio($order['user_fio']);

                $user = $user_api->setFilter([
                    'surname' => $match[0],
                    'name' => $match[1],
                    'midname' => $match[2],
                    'phone' => $order['user_phone']
                ])->getFirst();

                if(!empty($user)){
                    $order['user_id'] = $user['id'];
                    // Если не нашли, то создаем нового и подставляем его в заказ
                }else{
                    $permitted_chars = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ'; // для генерации пароля
                    $new_user = new \Users\Model\Orm\User();

                    $new_user['surname'] = $match[0];
                    $new_user['name'] = $match[1];
                    $new_user['midname'] = $match[2];
                    $new_user['e_mail'] = $order['order_num'] . "@poctha-rts.ru";
                    $new_user['login'] = $order['order_num'] . "@poctha-rts.ru";
                    $new_user['openpass'] = substr(str_shuffle($permitted_chars), 0, 8);

                    $create_success = $new_user->insert();
                    // Если регистрация пользователя успешна - подставляем его данные в заказ
                    if ($create_success){
                        $order['user_id'] = $new_user['id'];
                    }
                }

            }else{
                $user_fio = $order["userfields_arr"]['fio'];
                $dateofbirth = $order['userfields_arr']['dateofbirth'];

                // Разделить фио на Фамилию, Имя, Отчество
                $match = self::explodeFio($user_fio);

                // Ищем пользователя по ФИО и дате рождения
                $user = $user_api->setFilter([
                    'surname' => $match[0],
                    'name' => $match[1],
                    'midname' => $match[2],
                    'dateofbirth' => $dateofbirth
                ])->getFirst();

                // Если нашли, то подставляем его в заказ
                if(!empty($user)){
                    $order['user_id'] = $user['id'];
                    // Если не нашли, то создаем нового и подставляем его в заказ
                }else{
                    $permitted_chars = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ'; // для генерации пароля
                    $new_user = new \Users\Model\Orm\User();

                    $new_user['surname'] = $match[0];
                    $new_user['name'] = $match[1];
                    $new_user['midname'] = $match[2];
                    $new_user['e_mail'] = $order['order_num'] . "@poctha-rts.ru";
                    $new_user['login'] = $order['order_num'] . "@poctha-rts.ru";
                    $new_user['phone'] = '+79000000000';
                    $new_user['dateofbirth'] = $dateofbirth;
                    $new_user['openpass'] = substr(str_shuffle($permitted_chars), 0, 8);

                    $create_success = $new_user->insert();
                    // Если регистрация пользователя успешна - подставляем его данные в заказ
                    if ($create_success){
                        $order['user_id'] = $new_user['id'];
                    }
                }
            }
        }        
    }

    public static function explodeFio($value)
    {
        //Парсит строку так: первое слово - фамилия, второе - имя, все остальное - отчество
        //Необходимо для тюркских отчеств, например, для Мамедов Ильгар Натиг Оглы, где Натиг Оглы - отчество
        preg_match('/^([^\s]+)\s*([^\s]+)?\s*(.+)?$/u', trim($value), $match);
        array_shift($match);
        return $match;
    }

    public static function ormInitShopOrder(\Shop\Model\Orm\Order $orm)
    {
        $orm->getPropertyIterator()->append([
            t('Основное'),
                'is_colony' => new \RS\Orm\Type\Integer([
                    'description' => t('Заказ из колонии'),
                    'default' => 0
                ]),
            t('Транзакция Vendista'),
                'date_start_transaction_vendista' => new Varchar([
                    'description' => t('Начало транзакции на терминале Vendista')
                ]),
                'vendista_id' => new Integer([
                    'description' => t('id терминала Vendista')
                ]),
                'rrn' => new Varchar([
                    'description' => t('rrn Оплаты')
                ]),
                'public_emv' => new Varchar([
                    'description' => t('public_emv Оплаты')
                ]),
                'status_payment_vendista' => new Integer([
                    'description' => t('статус оплаты Vendista')
                ]),
        ]);
    }

    /**
     * @param \RS\Controller\Admin\Helper\CrudCollection $helper
     */
    public static function controllerExecCatalogAdminCtrlIndex(\RS\Controller\Admin\Helper\CrudCollection $helper)
    {
        $filter = $helper['filter'];
        $lines = $filter->getContainer()->getLines();
        $lines[0]->addItem(new \RS\Html\Filter\Type\Select('is_preorder', t('Только по предзаказу'), [
            '' => t('Не важно'),
            1 => t('Да'),
            0 => t('Нет')
        ]));
        $helper->getFilter()->getContainer()->cleanItemsCache();

        /**
         * @var \RS\Html\Table\Element $table
         */
        $table = $helper['table']->getTable();
        $columns = $table->getColumns();
        $last_column = array_pop($columns);

        $columns[] = new TableType\UserFunc('stock_hbr', t('Хабаровск'), function($value, $field){
            /**
             * @var \Catalog\Model\Orm\Product $product
             */
            $product = $field->getRow();

            $warehouse = new \Catalog\Model\Orm\WareHouse(4);
//            $offers_data = $product->getOffersJson(['noVirtual' => true, 'showStockNum' => true, 'showAllCosts' => true], true);
            $stocks = $product->getWarehouseStock();
            $count = 0;

            foreach ($stocks[$warehouse['id']] as $item) {
                $count = $count + $item['stock'];
            }

//            $count = $stocks[$warehouse['id']][0]['stock'];
//            if($product['id'] == 2381){
//                echo '<pre>';
//                var_dump($stocks);
//                exit();
//            }

//            $count = $product->showSummOffersStock($offers_data, $warehouse);
            return '<div>'.(int)$count.'</div>';
        });

        $columns[] = new TableType\UserFunc('stock_nvsb', t('Новосибирск'), function($value, $field){
            /**
             * @var \Catalog\Model\Orm\Product $order
             */
            $product = $field->getRow();

            $warehouse = new \Catalog\Model\Orm\WareHouse(7);
            $stocks = $product->getWarehouseStock();
            $count = 0;

            foreach ($stocks[$warehouse['id']] as $item) {
                $count = $count + $item['stock'];
            }

            return '<div>'.(int)$count.'</div>';
        });

        $columns[] = new TableType\UserFunc('stock_prm', t('Приморье'), function($value, $field){
            /**
             * @var \Catalog\Model\Orm\Product $order
             */
            $product = $field->getRow();

            $warehouse = new \Catalog\Model\Orm\WareHouse(2);
            $stocks = $product->getWarehouseStock();
            $count = 0;

            foreach ($stocks[$warehouse['id']] as $item) {
                $count = $count + $item['stock'];
            }
            
            return '<div>'.(int)$count.'</div>';
        });

        $columns[] = new TableType\UserFunc('stock_zab', t('Забайкальский край'), function($value, $field){
            /**
             * @var \Catalog\Model\Orm\Product $order
             */
            $product = $field->getRow();

            $warehouse = new \Catalog\Model\Orm\WareHouse(14);
            $stocks = $product->getWarehouseStock();
            $count = 0;

            foreach ($stocks[$warehouse['id']] as $item) {
                $count = $count + $item['stock'];
            }

            return '<div>'.(int)$count.'</div>';
        });

        $columns[] = $last_column;
        $table->setColumns($columns);
    }

    /**
     * @param \RS\Controller\Admin\Helper\CrudCollection $helper
     */
    public static function controllerExecShopAdminOrderCtrlIndex(\RS\Controller\Admin\Helper\CrudCollection $helper)
    {
        $affiliates = ['' => t('Любой')] + AffiliateApi::staticSelectList();
        $line = new \RS\Html\Filter\Line();
        $filter_weight = new \RS\Html\Filter\Type\Text('userfields', 'Получатель', ['searchType' => '%like%']);
//        $filter_weight->setShowType();
        $line->addItem($filter_weight);
        $helper
            ->getFilter()
            ->getContainer()
            ->addLine($line);
        //$helper->getFilter()->getContainer()->cleanItemsCache();

        $filter = $helper['filter'];
        $lines = $filter->getContainer()->getLines();
        $lines[0]->addItem(new AffiliateFilter('affiliates', 'Учреждение', $affiliates));

        /*$lines[0]->addItem(new \Pochtarts\Model\HtmlFilterType\Product('PRODUCTTABLE.is_preorder', t('Только по предзаказу'), [
            '' => t('Не важно'),
            1 => t('Да'),
            0 => t('Нет'),]));*/

        $helper->getFilter()->getContainer()->cleanItemsCache();

//        $line = new \RS\Html\Filter\Line();
//        $affiliate_filter = new \RS\Html\Filter\Type\Select('_serialized', t("Колония"), $affiliates);
//        $line->addItem($affiliate_filter);
//        $helper
//            ->getFilter()
//            ->getContainer()
//            ->addLine($line);
//        $helper->getFilter()->getContainer()->cleanItemsCache();

        /**
         * @var \RS\Html\Table\Element $table
         */
        $table = $helper['table']->getTable();
        $columns = $table->getColumns();
        $last_column = array_pop($columns);
        $columns[] = new TableType\UserFunc('reception', t('Получатель'), function($value, $field){
            /**
             * @var \Shop\Model\Orm\Order $order
             */
            $order = $field->getRow();
            $reception = $order->getReception();

            if($reception)
            {
                return '<div>'.$reception['fio'].'('.$reception['dateofbirth'].')'.'</div>';
            }else {
                return '<div></div>';
            }
        });
        $columns[] = new TableType\UserFunc('is_colony', t('Заказ из колонии'), function($value, $field){
            /**
             * @var \Shop\Model\Orm\Order $order
             */
            $order = $field->getRow();

            if($order['is_colony'])
            {
                return '<div style="color: blue;">Да</div>';
            }else {
                return '<div>Нет</div>';
            }
        });
        $columns[] = new TableType\UserFunc('colony', t('Колония'), function($value, $field){
            /**
             * @var \Shop\Model\Orm\Order $order
             */
            $order = $field->getRow();
            $order_data = @unserialize($order['_serialized']);

            return '<div>' . $order_data['extrainfo']['affiliate']['value'] . '</div>';

        });
        $columns[] = $last_column;
        $table->setColumns($columns);
    }

    public static function ormInitPartnershipPartner(\Partnership\Model\Orm\Partner $orm)
    {
        $orm->getPropertyIterator()->append([
            t('Связанный филиал'),
                'link_to_affiliate' => (new Integer())
                    ->setDescription('Связанный филиал')
                    ->setTree('\Affiliate\Model\AffiliateApi::staticTreeList', 0, [0 => t('- Не выбран -')])
        ]);
    }

    public static function initialize()
    {
        \Partnership\Model\Orm\Partner::attachClassBehavior(new \Pochtarts\Model\Behavior\PartnershipPartner);
        \Affiliate\Model\Orm\Affiliate::attachClassBehavior(new \Pochtarts\Model\Behavior\AffiliateAffiliate);
        \Catalog\Model\Orm\Product::attachClassBehavior(new \Pochtarts\Model\Behavior\CatalogProduct);
        \Shop\Model\Orm\Order::attachClassBehavior(new \Pochtarts\Model\Behavior\ShopOrder);
        \Catalog\Model\Orm\Dir::attachClassBehavior(new \Pochtarts\Model\Behavior\CatalogDir);
    }

    public static function start()
    {
        $partnership_api = new \Partnership\Model\Api();
        $partners = $partnership_api->getList();
        $site = \RS\Site\Manager::getSite();
        $current_page = $_SERVER['REQUEST_URI'];
        if($current_page == '/' && $_SERVER['HTTP_HOST'] != "pochta-rts.ru"){
            $cart = \Shop\Model\Cart::currentCart();
            $cart->clean();
        }
        $partner = \Partnership\Model\Api::getCurrentPartner();
        if($partner){
            if(\RS\Application\Auth::isAuthorize()){
                \RS\Application\Auth::logout();
            }
            $current_affiliate = $partner->getAffiliate();
            \Affiliate\Model\AffiliateApi::setCurrentAffiliate($current_affiliate, true);
        }
    }

    public static function ormAfterWriteAffiliateAffiliate($params)
    {
        $flag = $params['flag'];
        /**
         * @var \Affiliate\Model\Orm\Affiliate $affiliate
         */
        $affiliate = $params['orm'];
        $site = \RS\Site\Manager::getSite();
        $partner_prefix = $affiliate['partner_prefix'];
        $partner_api = new \Partnership\Model\Api();
        $has_partner = $partner_api->setFilter('link_to_affiliate', $affiliate['id'])->getListCount();
        $config = \RS\Config\Loader::byModule(__CLASS__);
        $main_domain = $config['main_domain'];

        if(!empty($partner_prefix)){
            //Создаем пратнера
            if($has_partner == 0){
                //Создаем партнера
                $partnership = new \Partnership\Model\Orm\Partner();
                $partnership['user_id'] = 1;
                $partnership['title'] = $affiliate['title'];
                $partnership['theme'] = "pochtarts";
                $partnership['domains'] = $partner_prefix.".".$main_domain;
                $partnership['link_to_affiliate'] = $affiliate['id'];
                $partnership->insert();
            }else{
                //Обновляем партнера
                $partner = $partner_api->setFilter('link_to_affiliate', $affiliate['id'])->getFirst();
                $partner['title'] = $affiliate['title'];
                $partnership['domains'] = $partner_prefix.".".$main_domain;
                $partnership['link_to_affiliate'] = $affiliate['id'];
                $partner->update();
            }
        }else{
            // Если не заполнен поддомен и уже есть партнер у филиала - удаляем партнера
            if($has_partner != 0){
                $partner = $partner_api->setFilter('link_to_affiliate', $affiliate['id'])->getFirst();
                $partner->delete();
            }
        }
    }

    public static function ormInitAffiliateAffiliate(\Affiliate\Model\Orm\Affiliate $orm)
    {
        $orm->getPropertyIterator()->append([
            t('Партнеры'),
                'partner_prefix' => new Varchar([
                    'description' => t('Поддомен партнера')
                ]),
                'can_payment' => new Integer([
                    'description' => t('С возможностью оплаты (для терминалов)'),
                    'checkBoxView' => [1, 0],
                    'maxLength' => 1
                ]),
                'vedista_payment' => new Integer([
                    'description' => t('Оплата через терминал Vendista'),
                    'checkBoxView' => [1, 0],
                    'maxLength' => 1
                ]),
                'vendista_id' => new Integer([
                    'description' => t('id терминала Vendista')
                ]),
            t('Ограничения'),
                'limit_text' => new Varchar([
                    'description' => t('Текст')
                ]),
                'limit_image' => new \RS\Orm\Type\Image([
                    'description' => t('Изображение'),
                    'max_file_size' => 10000000,
                    'allow_file_types' => ['image/pjpeg', 'image/jpeg', 'image/png', 'image/gif'],
                ]),
            t('Сроки'),
                'period_for_pay' => new \RS\Orm\Type\Integer([
                    'description' => t('Срок оплаты заказа'),
                    'maxWidth' => 2
                ])

        ]);
    }

    /**
     * Возвращает маршруты данного модуля. Откликается на событие getRoute.
     * @param array $routes - массив с объектами маршрутов
     * @return array of \RS\Router\Route
     */
    public static function getRoute(array $routes)
    {
        $routes[] = new RouterRoute('pochtarts-front-searchorder', [
            '/search-order/',
        ], null, 'Роут модуля поиска заказа');

        $routes[] = new RouterRoute('pochtarts-front-searchorderbyrecipient', [
            '/search-order/by-recipient',
        ], null, 'Роут модуля поиска заказа по получателю');

        $routes[] = new RouterRoute('pochtarts-front-searchorderbynumber', [
            '/search-order/by-number',
        ], null, 'Роут модуля поиска заказа по номеру');
        $routes[] = new RouterRoute('pochtarts-front-searchorderbyproduct', [
            '/search-order-by-product/'],
            null, 'Поиск заказов по товару'
        );
        return $routes;
    }

    /**
     * Возвращает пункты меню этого модуля в виде массива
     * @param array $items - массив с пунктами меню
     * @return array
     */
    public static function getMenus($items)
    {
        // $items[] = [
        //     'title' => 'Пункт модуля pochtarts',
        //     'alias' => 'pochtarts-control',
        //     'link' => '%ADMINPATH%/pochtarts-control/',
        //     'parent' => 'modules',
        //     'sortn' => 40,
        //     'typelink' => 'link',
        // ];
        // return $items;
    }
}
