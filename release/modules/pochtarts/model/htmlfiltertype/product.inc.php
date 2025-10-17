<?php
/**
* ReadyScript (http://readyscript.ru)
*
* @copyright Copyright (c) ReadyScript lab. (http://readyscript.ru)
* @license http://readyscript.ru/licenseAgreement/
*/
namespace Pochtarts\Model\HtmlFilterType;

/**
* Класс поиска по товару в заказе
*/
class Product extends \RS\Html\Filter\Type\Select
{
    public 
        $tpl = 'system/admin/html_elements/filter/type/select.tpl';
        
    protected
        $search_type = 'eq';
        
        
    /**
    * Модифицирует запрос
    * 
    * @param \RS\Orm\Request $q
    * @return \RS\Orm\Request
    */
    function modificateQuery(\RS\Orm\Request $q)
    {
        //Если указано значение и таблица ещё не присоединена
        if (!$q->issetTable(new \Shop\Model\Orm\OrderItem()) && !$q->issetTable(new \Catalog\Model\Orm\Product())){
            $q->select = 'A.*';
            $q->join(new \Shop\Model\Orm\OrderItem(), 'A.id=PRODUCT.order_id', 'PRODUCT');
            $q->join(new \Catalog\Model\Orm\Product(), 'PRODUCTTABLE.id = PRODUCT.entity_id', 'PRODUCTTABLE');
            $q->groupby('A.id');
        }
       return $q;
    }
}
