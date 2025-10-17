<?php

namespace pochtarts\Controller\Front;

use RS\Controller\Front;
use PochtaCustom\Model\Orm\Link;

/**
 * Фронт контроллер
 */
class SearchOrderByNumber extends Front
{
    function actionIndex()
    {
        $error = [];
        $order = [];
        $search = false;
        $order_num = "";
        if(!empty($_POST)){
            $order_num = $this->request('order_num', TYPE_STRING);
            if($order_num == ''){
                $error['order_num'] = 'Укажите номер заказа';
            }
            if(empty($error)){
                $search = true;
                $order = \RS\Orm\Request::make()
                    ->from(new \Shop\Model\Orm\Order())
                    ->where([
                        'order_num' => $order_num
                    ])->object();
            }
        }
        $this->view->assign([
            'order' => $order,
            'error' => $error,
            'search' => $search,
            'order_num' => $order_num
        ]);
        return $this->result->setTemplate('search-order-by-number.tpl');
    }

    function actionGetOrderData()
    {
        // $order_number = $this->request('order_num', TYPE_STRING, "29390");
        $order_api = new \Shop\Model\OrderApi();

        $body = file_get_contents('php://input');
        $json = json_decode($body, true);

        $order_data = [];
        $warehouse = [];
        $reception = "";
        $order = [];

        $order = $order_api->setFilter('order_num', $json['order_num'])->getFirst();
        if(!empty($order)){
            $order_data = @unserialize($order['_serialized']);
            $warehouse_id =
                \RS\Orm\Request::make()
                    ->from(new Link())
                    ->where([
                        'affiliate_id' => $order_data['extrainfo']['affiliate']['data']['id']
                    ])
                    ->exec()->fetchRow();
            $warehouse_api = new \Catalog\Model\WareHouseApi();
            $warehouse = $warehouse_api->setFilter('id', $warehouse_id['warehouse_id'])->getFirst();
            $reception = $order->getReception();
            $reception_string = $reception['fio'] . ' ('. date('m.d.Y', strtotime($reception['dateofbirth'])) . ')';
        }
        echo json_encode([
            'affiliate' => $order_data['extrainfo']['affiliate']['value'],
            'warehouse' => $warehouse['title'],
            'reception' => $reception_string,
            'is_colony' => $order['is_colony']
        ], JSON_UNESCAPED_UNICODE);
    }
}
