<?php

namespace pochtarts\Controller\Front;

use RS\Controller\Front;

/**
 * Фронт контроллер
 */
class SearchOrder extends Front
{
    function actionIndex()
    {
        return $this->result->setTemplate('search-order.tpl');
    }
}
