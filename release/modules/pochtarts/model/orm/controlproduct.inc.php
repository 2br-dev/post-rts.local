<?php

namespace pochtarts\Model\Orm;

use RS\Orm\OrmObject;
use RS\Orm\Type;

/**
 * ORM объект
 */
class ControlProduct extends OrmObject
{
    protected static $table = 'control_product';

    function _init()
    {
        parent::_init()->append([
            'product_id' => new Type\Varchar([
                'description' => t('id товара'),
            ]),
            'offer_id' => new Type\Varchar([
                'description' => t('комплектация')
            ]),
            'user_id' => new \RS\Orm\Type\Varchar([
                'description' => t('user id')
            ]),
            'dateof' => new Type\Datetime([
                'description' => t('время изменения')
            ]),
            'ip' => new Type\Varchar([
                'description' => t('ip')
            ])
        ]);
    }
}
