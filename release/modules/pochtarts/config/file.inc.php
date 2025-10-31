<?php

namespace pochtarts\Config;

use Affiliate\Model\Orm\Affiliate;
use RS\Orm\ConfigObject;
use RS\Orm\Type;
use RS\Config\Loader as ConfigLoader;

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
            'payment_ucassa' => new Type\Integer([
                'list' => [['\Shop\Model\PaymentApi', 'staticSelectList']],
                'description' => t('ЮКасса')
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
            t('Добавление пакетов'),
                'add_bags' => new Type\Integer(([
                    'description' => 'Добавлять пакеты',
                    'hint' => 'Автоматически добавлять указанные ниже пакеты, при их наличии на складе',
                    'checkboxview' => [1, 0]
                ])),
                'extra_bags' => (new \Catalog\Model\OrmType\ProductDialog())
                ->setDescription('Пакеты для автоматического добавления')
                ->setDialogParams([
                    'hide_group_checkbox' => true
                ])
                ->setRuntime(false)
                // 'extra_bags' => new Type\Integer([
                //     'list' => [['\Catalog\Model\Api', 'staticSelectList'], t('Не указано'), [0 => t('-Не выбрано-')]],
                //     'description' => t('Пакеты для автоматического добавления')
                // ]),
        ]);
    }

    public function getVendistaParams()
    {
        $result = [];

        $result['login'] = $this['vendista_login'];
        $result['password'] = $this['vendista_password'];

        return $result;
    }

    /**
     * Получает данные по комиссии
     * @param \Affiliate\Model\Orm\Affiliate $affiliate
     * @return []
     */
    public function getCommissionData($cartData)
    {

        // Получаем текущий филиал
        $affiliate = \Affiliate\Model\AffiliateApi::getCurrentAffiliate();

        // Получаем настройки магазина
        $config=ConfigLoader::byModule('pochtarts');

        $ucassa_id          = $config->payment_ucassa;
        $default_id         = $config->payment_default;
        $vendista_id        = $config->payment_vendista;

        $affiliateParams    = $affiliate->getValues();
        $canPay             = (bool)$affiliateParams['can_payment'];

        $paymentSystemId    = -1;

        if($canPay){
            if($affiliate->isVendistaPayment()){
                $paymentSystemId = $vendista_id;
            }else{
                $paymentSystemId = $ucassa_id;
            }
        }else{
            $paymentSystemId = $default_id;
        }

        // Получаем платёжную систему
        $payment_entity     = new \Shop\Model\Orm\Payment();

        /**
         * @var \Shop\Model\Orm\Payment $paymentSystem
         */
        $paymentSystem      = \RS\Orm\Request::make()
        ->from($payment_entity)
        ->where(['id' => $paymentSystemId])
        ->setReturnClass('\Shop\Model\Orm\Payment')
        ->object();

        $cartTotal          = (float)$cartData['total_base'];
        $commission         = (float)$paymentSystem['commission'];
        $commission_sum     = 0;
        
        if($commission > 0){
            $commission_sum      = $cartTotal * ($commission / 100);
            $cartTotal          += $commission_sum;
        }
        
        $result = [
            'percent'       => $commission,         // Процент комиссии
            'sum'           => round($commission_sum),     // Сумма комиссии
            'cart_total'    => round($cartTotal)           // Сумма корзины с учётом комиссии
        ];

        return $result;
    }
}
