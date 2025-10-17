<?php
namespace Pochtarts\Model\Behavior;
use \RS\Orm\Type;

/**
* Объект - Расширения пользователя
*/
class ShopOrder extends \RS\Behavior\BehaviorAbstract
{  
    public function getReception()
    {
        /**
         * @var \Shop\Model\Orm\Order $order
         */
        $order = $this->owner;
        $user_fields = @unserialize($order['userfields']) ;
        return $user_fields;
    }

    public function getRecipientData($field)
    {
        $recipient = self::getReception();

        if(!isset($recipient[$field])){
            return "";
        }

        return $recipient[$field];
    }

    /**
     * Возвращает комиссию платежной системы заказа
     *
     * @return string
     */
    public function getCommission()
    {
        $order = $this->owner;

        $commission = \RS\Orm\Request::make()
            ->select('SUM(price) as price')
            ->from(new \Shop\Model\Orm\OrderItem())
            ->where([
                'type' => 'commission',
                'order_id' => $order['id']
            ])
            ->exec()
            ->fetchRow();

        if(!$commission){
            return 0;
        }

        return $commission['price'];

    }

    public function getProductsCost()
    {
        $order = $this->owner;

        $total = \RS\Orm\Request::make()
            ->select('SUM(price) as price')
            ->from(new \Shop\Model\Orm\OrderItem())
            ->where([
                'type' => 'product',
                'order_id' => $order['id']
            ])
            ->exec()
            ->fetchRow();

        if(!$total){
            return 0;
        }

        return $total['price'];

    }
}

