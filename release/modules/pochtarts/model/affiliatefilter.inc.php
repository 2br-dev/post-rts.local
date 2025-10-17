<?php
namespace Pochtarts\Model;

/**
 * Фильтр по характеристикам в административной панели.
 */
class AffiliateFilter extends \RS\Html\Filter\Type\Select
{

    function getWhere()
    {
        return '';
    }

    /**
     * Модифицирует запрос с учетом выбранных фильтров
     *
     * @param \RS\Orm\Request $q - объект выборки данных из базы
     * @return \RS\Orm\Request
     * @throws \RS\Exception
     */
    function modificateQuery(\RS\Orm\Request $q)
    {
        $affiliate = new \Affiliate\Model\Orm\Affiliate($this->getValue());
        if ($affiliate) {
            $q->where("`_serialized` LIKE '%" . $affiliate['title'] . "%'");
        }
        //parent::modificateQuery($q);
        return $q;
    }

}

