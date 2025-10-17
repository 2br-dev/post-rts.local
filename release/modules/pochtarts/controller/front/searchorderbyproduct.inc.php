<?php

namespace pochtarts\Controller\Front;

use RS\Controller\Front;

/**
 * Фронт контроллер
 */
class SearchOrderByProduct extends Front
{
    function actionIndex()
    {
        return $this->result->setTemplate('%pochtarts%/search-order-by-product.tpl');
    }

    public function actionSearch()
    {
        $product_id = $this->request('product_id', TYPE_INTEGER, 0);
        $date_start = $this->request('date_start', TYPE_STRING);
        $date_end = $this->request('date_end', TYPE_STRING);
        $order_items = \RS\Orm\Request::make()
            ->select('I.order_id, I.amount, O.order_num, O.dateof')
            ->from(new \Shop\Model\Orm\OrderItem(), 'I')
            ->leftjoin(new \Shop\Model\Orm\Order(), 'I.order_id = O.id', 'O')
            ->where('O.dateof >=' . $date_start. ' AND dateof <='. $date_end.'')
            ->where([
                'I.entity_id' => $product_id
            ])->exec()->fetchAll();
        var_dump($order_items);
        exit();
        $this->view->assign('search', true);
        return $this->result->setTemplate('%pochtarts%/search-order-by-product.tpl');
    }
}
