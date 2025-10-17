<?php

namespace pochtarts\Controller\Front;

use RS\Controller\Front;

/**
 * Фронт контроллер
 */
class SearchOrderByRecipient extends Front
{
    function actionIndex()
    {
        $error = [];
        $data = [];
        $orders = [];
        $dateofbirth = "";
        $fio = "";
        $search = false;
        if(!empty($_POST)){
            $dateofbirth = $this->request('dateofbirth', TYPE_STRING);
            $fio = $this->request('fio', TYPE_STRING);
            if($fio == ""){
                $error['fio'] = "Укажите ФИО Получателя";
            }
            if($dateofbirth == ""){
                $error['dateofbirth'] = "Укажите дату рожденя получателя";
            }
            if(empty($error)){
                $search = true;
                $data['fio'] = $fio;
                $data['dateofbirth'] = $dateofbirth;
                $data_serialize = serialize($data);
                $search_date = date('Y-m-d', strtotime('-1 month'));
                $orders = \RS\Orm\Request::make()
                    ->from(new \Shop\Model\Orm\Order())
                    ->where('dateof >= '.$search_date.'')
                    ->where([
                        'userfields' => $data_serialize,
                    ])->objects();
            }
        }
        $this->view->assign([
            'orders' => $orders,
            'error' => $error,
            'fio' => $fio,
            'dateofbirth' => $dateofbirth,
            'search' => $search
        ]);
        return $this->result->setTemplate('search-order-by-recipient.tpl');
    }
}
