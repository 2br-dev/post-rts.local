<?php

namespace pochtarts\Config;

use RS\Orm\ConfigObject;
use RS\Orm\Type;

/**
 * Класс конфигурации модуля
 */
class File extends ConfigObject
{
    public function _init()
    {
        parent::_init()->append([
            'main_domain' => new Type\Varchar([
                'description' => t('Основной домен')
            ]),
            'delivery_default' => new Type\Integer([
                'list' => [['\Shop\Model\DeliveryApi', 'staticSelectList']],
                'description' => t('Доставка по умолчанию')
            ]),
            'payment_default' => new Type\Integer([
                'list' => [['\Shop\Model\PaymentApi', 'staticSelectList']],
                'description' => t('Способ оплаты по умолчанию')
            ]),
//            'user_default' => new Type\Integer([
//                'description' => t('Покупатель по умолчанию'),
//                'list' => [['\Users\Model\Api', 'staticSelectList']]
//            ]),
            t('Обмен заказами'),
                'status_new' => new Type\Integer([
                    'description' => t('Статус, в который переводить заказ при получении от "1С:Предприятие статуса На согласовании"'),
                    'tree' => [['\Shop\Model\UserStatusApi', 'staticTreeList'], 0, [0 => t('-Не выбрано-')]],
                ]),
                'status_paid' => new Type\Integer([
                    'description' => t('Статус, в который переводить заказ при получении от "1С:Предприятие статуса К выполнению"'),
                    'tree' => [['\Shop\Model\UserStatusApi', 'staticTreeList'], 0, [0 => t('-Не выбрано-')]],
                ]),
                'status_in_progress' => new Type\Integer([
                    'description' => t('Статус, в который переводить заказ при получении от "1С:Предприятие статуса Отгружен"'),
                    'tree' => [['\Shop\Model\UserStatusApi', 'staticTreeList'], 0, [0 => t('-Не выбрано-')]],
                ]),
                'status_success' => new Type\Integer([
                    'description' => t('Статус, в который переводить заказ при получении от "1С:Предприятие статуса Закрыт"'),
                    'tree' => [['\Shop\Model\UserStatusApi', 'staticTreeList'], 0, [0 => t('-Не выбрано-')]],
                ]),
                'status_cancel' => new Type\Integer([
                    'description' => t('Статус, в который переводить заказ при получении от "1С:Предприятие статуса Отменен"'),
                    'tree' => [['\Shop\Model\UserStatusApi', 'staticTreeList'], 0, [0 => t('-Не выбрано-')]],
                ]),
                'status_refund' => new Type\Integer([
                    'description' => t('Статус, в который переводить заказ при получении от "1С:Предприятие статуса Возврат"'),
                    'tree' => [['\Shop\Model\UserStatusApi', 'staticTreeList'], 0, [0 => t('-Не выбрано-')]],
                ]),
            t('Аккаунт Vendista'),
                'vendista_login' => new Type\Varchar([
                    'description' => t('логин Vendista')
                ]),
                'vendista_password' => new Type\Varchar([
                    'description' => t('пароль Vendista')
                ]),
                'status_is_pay' => new Type\Integer([
                    'description' => t('Статус Оплачено'),
                    'tree' => [['\Shop\Model\UserStatusApi', 'staticTreeList'], 0, [0 => t('-Не выбрано-')]],
                ]),
                'payment_vendista' => new Type\Integer([
                    'list' => [['\Shop\Model\PaymentApi', 'staticSelectList']],
                    'description' => t('Способ оплаты по умолчанию для терминалов Vendista')
                ]),
        ]);
    }

    public function getVendistaParams()
    {
        $result = [];

        $result['login'] = $this['vendista_login'];
        $result['password'] = $this['vendista_password'];

        return $result;
    }
}
