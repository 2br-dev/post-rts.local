<?php

namespace pochtarts\Model\Orm;

use RS\Orm\OrmObject;
use RS\Orm\Type;

/**
 * ORM объект
 */
class ControlStock extends OrmObject
{
    protected static $table = 'control_stock';

    function _init()
    {
        parent::_init()->append([
            'order_id' => new \RS\Orm\Type\Integer([
                'description' => t('Заказ')
            ]),
            'product_id' => new \RS\Orm\Type\Integer([
                'description' => t('Товар')
            ]),
            'stock' => new \RS\Orm\Type\Integer([
                'description' => t('Остаток')
            ]),
            'is_preorder' => new \RS\Orm\Type\Integer([
                'description' => t('Только предзаказ')
            ]),
            'offer_id' => new \RS\Orm\Type\Integer([
                'description' => t('id комплектации')
            ]),
            'count_in_order' => new \RS\Orm\Type\Integer([
                'description' => t('Количество в заказе')
            ]),
            'date_of' => new \RS\Orm\Type\Datetime([
                'description' => t('Дата')
            ]),
            'ip' => new \RS\Orm\Type\Varchar([
                'description' => t('ip адрес')
            ]),
            'action' => new \RS\Orm\Type\Varchar([
                'description' => t('действие')
            ]),
            'user_id' => new \RS\Orm\Type\Varchar([
                'description' => t('пользователь')
            ]),
            'order_status' => new \RS\Orm\Type\Varchar([
                'description' => t('статус заказа')
            ])
        ]);
    }
}
