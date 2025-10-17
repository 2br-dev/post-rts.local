<?php

namespace pochtarts\Controller\Front;

use Catalog\Model\CurrencyApi;
use Catalog\Model\Orm\Product;
use Main\Model\Requester\ExternalRequest;
use Main\Model\StatisticEvents;
use RS\Config\Loader as ConfigLoader;
use RS\Controller\Front;
use RS\Event\Manager as EventManager;
use RS\Exception as RSException;
use RS\Helper\Tools as HelperTools;
use RS\Router\Manager as RouterManager;
use Shop\Model\Cart;
use Shop\Model\Exception as ShopException;
use Shop\Model\Log\LogPaymentYandexKassaApi;
use Shop\Model\Orm\Address;
use Shop\Model\Orm\OrderItem;
use Shop\Model\Orm\Transaction;
use Shop\Model\Orm\TransactionChangeLog;
use Shop\Model\TaxApi;
use Shop\Model\TransactionApi;

/**
 * Фронт контроллер
 */
class PochtartsCheckout extends Front
{
    /** @var \Shop\Model\OrderApi $order_api */
    public $order_api;
    /** @var \Shop\Model\Orm\Order $order */
    public $order;

    function actionIndex()
    {
        return $this->result->setTemplate('test.tpl');
    }

    /**
     * Шаг 4. Подтверждение заказа
     */
    public function actionConfirm()
    {
        $config = $this->getModuleConfig();

        if ($this->order['expired'] || !$this->order->getCart()) $this->app->redirect();

        $basket = $this->order->getCart();
        EventManager::fire('checkout.confirm', [
            'order' => $this->order,
            'cart' => $basket
        ]);

        $this->view->assign([
            'cart' => $basket
        ]);

        if ($this->url->isPost()) {
            $this->order_api->addOrderExtraDataByStep($this->order, 'confirm', $this->url->request('order_extra', TYPE_ARRAY, [])); //Заносим дополнительные данные

            $this->order->clearErrors();
            if ($config['require_license_agree'] && !$this->url->post('iagree', TYPE_INTEGER)) {
                $this->order->addError(t('Подтвердите согласие с условиями предоставления услуг'));
            }

            $sysdata = ['step' => 'confirm'];
            $work_fields = $this->order->useFields($sysdata + $_POST);

            $this->order->setCheckFields($work_fields);
            if (!$this->order->hasError() && $this->order->checkData($sysdata, null, null, $work_fields)) {
                $this->order['is_payed'] = 0;
                $this->order['delivery_new_query'] = 1;
                $this->order['payment_new_query'] = 1;

                //Создаем заказ в БД
                if ($this->order->insert()) {
                    // Фиксация события "Подтверждение заказа" для статистики
                    $this->fireStatistic(StatisticEvents::TYPE_SALES_CONFIRM_ORDER);

                    $this->order['expired'] = true; //заказ уже оформлен. больше нельзя возвращаться к шагам.
                    Cart::currentCart()->clean(); //Очищаем корзиу
                    $this->app->redirect($this->router->getUrl('shop-front-checkout', ['Act' => 'finish']));
                }
            }
        }

        $this->view->assign([
            'order_extra' => !empty($this->order['order_extra']) ? $this->order['order_extra'] : [],
        ]);

        return $this->result->setTemplate('checkout/confirm.tpl');
    }

    public function actionStartPaymentVendista()
    {

        set_time_limit(70);

        $order_id = $this->request('order_id', TYPE_INTEGER, 0);
        $vendista_id = $this->request('vendista_id', TYPE_INTEGER, 0);
        $pochtarts_config = \RS\Config\Loader::byModule('pochtarts');
        $vendista_params = $pochtarts_config->getVendistaParams();

        if(!$order_id || !$vendista_id){
            $this->result->setSuccess(false);
            $this->result->addSection('error_text', 'Ошибка. Не настроен терминал оплаты');
            return $this->result;
        }

        // 1. Получим токен для работы
        $response_token_vendista = self::getVendistaToken($vendista_params);

        if(empty($response_token_vendista)){
            $this->result->setSuccess(false);
            $this->result->addSection('error_text', 'Ошибка. Не удалось получить токен');
            return $this->result;
        }

        $token_vendista = $response_token_vendista['token'];

        // 2. Отправим комнаду на терминал (32 - принять безналичную оплату
        $command_params = [
            'command_id' => 32,
            'parameter1' => intval(self::getOrderSumm($order_id)) // сумма оплаты в компейках
        ];
        $response_command_vendista = self::sendCommandToVendista($token_vendista, $vendista_id, $command_params);

        if(empty($response_command_vendista)){
            $this->result->setSuccess(false);
            $this->result->addSection('error_text', 'Ошибка. Нет связи с сервером оплаты');
            return $this->result;
        }

        if(!$response_command_vendista['success']){
            $this->result->setSuccess(false);
            $this->result->addSection('error_text', 'Ошибка. Терминал оплаты не отвечает');
            return $this->result;
        }
        // 3. Сохранить время отправки команды (32 - принять безналичную оплату) для дальнейшей проверки статуса транзакции
//        $order_update = self::saveStartTransactionToOrder($order_id, $response_command_vendista['time_created']);
        // если не удастся обновить объект заказа - то сохраним время начала транзакции в переменную
        $start_time = substr($response_command_vendista['item']['time_created'], 0, 19);

        // 4. Получить все транзакции терминала после времени отправки команды. Проверить статус оплаты
        $response_transaction = self::getTransactionVendista($order_id, $token_vendista, $vendista_id, $start_time);
        if($response_transaction){
            $this->result->addSection('error_text', "");
            $this->result->setSuccess(true);
        }else{
            $this->result->addSection('error_text', "Оплата не поступла. Попробуйте еще раз");
            $this->result->setSuccess(false);
        }
        return $this->result;
    }

    public function getTransactionVendista($order_id, $token, $vendista_id, $start_time)
    {
        $check_count = 0;
        $stop_check = false;
        $is_payment = false;
        $url = 'https://api.vendista.ru:99/transactions/';

        $params = [
            'token' => $token,
            'DateFrom' => $start_time,
            'TermId' => $vendista_id
        ];

        $url = $url."?".http_build_query($params);

        while (!$stop_check){

            if($check_count == 13){
                $stop_check = true;
            }

            $response = json_decode(file_get_contents($url), true);

            if(empty($response)){
                $check_count++;
            }

            if($response['items_count'] == 0){
                $check_count++;
            }else{
                if($response['items'][0]['status'] == 1){
                    $stop_check = true;
                    $is_payment = true;
                }else{
                    $check_count++;
                }
            }
            sleep(5);
        }

//        var_dump($is_payment);
//        var_dump($start_time);

        self::saveTransactionDataInOrder($response, $order_id, $start_time, $vendista_id);

        return $is_payment;
    }

    public function saveTransactionDataInOrder($res, $order_id, $start_time, $vendista_id)
    {
        $order = new \Shop\Model\Orm\Order($order_id);

        $order['date_start_transaction_vendista'] = $start_time;
        $order['vendista_id'] = $vendista_id;

        $config = \RS\Config\Loader::byModule('pochtarts');

        if(!$res['items_count'] == 0){
            $order['rrn'] = $res['items'][0]['rrn'];
            $order['public_emv'] = $res['items'][0]['public_emv'];
            $order['status_payment_vendista'] = $res['items'][0]['status'];
            if($order['status_payment_vendista'] == 1){
                $order['status'] = $config['status_is_pay'];
                $order['is_payed'] = 1;
            }
        }

        return $order->update();
    }

    public function saveStartTransactionToOrder($order_id, $start_time)
    {
        $order = new \Shop\Model\Orm\Order($order_id);

        $order['date_start_transaction_vendista'] = substr($start_time, 0, 19);

        return $order->update();
    }

    public function sendCommandToVendista($token, $id_terminal, $command_params)
    {
        $url = 'https://api.vendista.ru:99/terminals/' . $id_terminal . '/commands?token=' . $token;

        $options = [
            'http' => [
                'header'  => "Content-Type: application/json\r\n",
                'method'  => 'POST',
                'content' => json_encode($command_params),
                'Content-Length' => strlen(json_encode($command_params))
            ]
        ];

//        var_dump(http_build_query($command_params));
//        var_dump(strlen(http_build_query($command_params)));

        $context  = stream_context_create($options);

//        ini_set('display_errors', true);
//        error_reporting(E_ALL);

        $response = file_get_contents($url, false, $context);
        return json_decode($response,true);
    }

    public function getOrderSumm($order_id)
    {
        $order = new \Shop\Model\Orm\Order($order_id);

        return $order->getTotalPrice(false) * 100;
    }

    public function getVendistaToken($params)
    {
        $url = "https://api.vendista.ru:99/token";
        $url = $url."?".http_build_query($params);

        return json_decode(file_get_contents($url), true);
    }

    /**
     * Создаёт платёж в ЯКассе
     *
     */
    public function actionCreatePayment()
    {
        $order_num = $this->request('order_num', TYPE_STRING, 0);
        $yakassaapi = new \Shop\Model\PaymentType\YandexKassaApi();
        
        if (!$order_num){
            $this->result->setSuccess(false);
            return $this->result;
        }

        $transaction = TransactionApi::getInstance()->createTransactionFromOrder($order_num);
        TransactionChangeLog::new($transaction, t('Транзакция создана'));

        $log = LogPaymentYandexKassaApi::getInstance();
        $log->write(t('Создание платежа для транзакции №%0', [$transaction['id']]), $log::LEVEL_MESSAGES);

        $params = [
            'amount' => [
                'value' => $transaction['cost'],
                'currency' => 'RUB',
            ],
            'payment_method_data' => [
                'type' => 'sbp',
            ],
            'description' => $transaction['reason'],
            // 'receipt' => $this->getParamsForFZ54Check($transaction),
            'confirmation' => [
                'type' => 'redirect',
                'return_url' => RouterManager::obj()->getUrl('shop-front-onlinepay', [
                    'PaymentType' => 'yandexkassaapi',
                    'Act' => 'status',
                    'transaction' => $transaction['id'],
                ], true),
            ],
            'capture' => true,
            'metadata' => [
                'transaction_id' => $transaction['id'],
            ],
        ];

        $uniq = self::generateUniq(9);
        $response = $this->apiRequest('payments', 'POST', $params, $order_num);
        $transaction->setExtra($yakassaapi::TRANSACTION_EXTRA_KEY_PAYMENT_ID, $response['id']);
        $transaction->update();
        $this->result->addSection('result', $response['confirmation']);
        $this->result->setSuccess(true);
        return $this->result;
    }

    /**
     * Возвращает дополнительные параметры для печати чека по ФЗ-54
     *
     * @param Transaction $transaction - объект транзакции
     * @return array
     * @throws RSException
     */
    protected function getParamsForFZ54Check($transaction)
    {
        return [
            'customer' => $this->getFZ54CheckCustomerData($transaction),
            'items' => $this->getFZ54CheckItemsData($transaction),
        ];
    }

    /**
     * Возвращает данные секции "пользователь" для чека ФЗ-54
     *
     * @param Transaction $transaction - объект транзакции
     * @return array
     */
    protected function getFZ54CheckCustomerData(Transaction $transaction)
    {
        $user = $transaction->getUser();
        $full_name = ($user['is_company'] && !empty($user['company'])) ? $user['company'] : $user->getFio();

        $customer = [
            'full_name' => mb_substr($full_name, 0,256),
        ];
        if (!empty($user['company_inn'])) {
            $customer['inn'] = $user['company_inn'];
        }
        if (!empty($user['e_mail'])) {
            $customer['email'] = $user['e_mail'];
        }
        if (!empty($user['phone'])) {
            $customer['phone'] = preg_replace(['/[^\d]/'], [''], $user['phone']);
        }

        return $customer;
    }

    /**
     * Возвращает данные секции "список товаров" для чека ФЗ-54
     *
     * @param Transaction $transaction - объект транзакции
     * @return array
     * @throws RSException
     */
    protected function getFZ54CheckItemsData(Transaction $transaction)
    {
        $user = $transaction->getUser();
        $base_currency = CurrencyApi::getBaseCurrency();
        $items = [];

        if ($transaction['order_id'] && !$transaction['entity']) {
            $order = $transaction->getOrder();
            $address = $order->getAddress();
            if ($cart = $order->getCart()) {
                foreach ($cart->getProductItems() as $item) {
                    /** @var OrderItem $order_item */
                    $order_item = $item[Cart::CART_ITEM_KEY];
                    /** @var Product $product */
                    $product = $order_item->getEntity();
                    $title = $order_item['title'] . (($order_item['model']) ? " ({$order_item['model']})" : '');
                    $title = str_replace(["\"", "'"],'`', HelperTools::unEntityString($title));
                    $single_cost = ($order_item['price'] - $order_item['discount']) / $order_item['amount'];
                    $cost = sprintf('%0.2f', round($single_cost, 2));
                    if ($cost > 0) {
                        $items[] = [
                            'description' => mb_substr($title, 0, 128),
                            'quantity' => (string)$order_item['amount'],
                            'amount' => [
                                'value' => $cost,
                                'currency' => $base_currency['title'],
                            ],
                            'vat_code' => $this->getNdsCode(TaxApi::getProductTaxes($product, $user, $address), $address),
                            'payment_subject' => $product['payment_subject'],
                            'payment_mode' => $product['payment_method'] ?: $order->getDefaultPaymentMethod(),
                        ];
                    }
                }

                foreach ($cart->getCartItemsByType(Cart::TYPE_DELIVERY) as $delivery_item) {
                    $delivery = $order->getDelivery();
                    $title = str_replace(["\"", "'"],'`', HelperTools::unEntityString($delivery_item['title']));
                    $cost = sprintf('%0.2f', round($delivery_item['price'] - $delivery_item['discount'], 2));
                    if ($cost > 0) {
                        $items[] = [
                            'description' => mb_substr($title, 0, 128),
                            'quantity' => "1",
                            'amount' => [
                                'value' => $cost,
                                'currency' => $base_currency['title'],
                            ],
                            'vat_code' => $this->getNdsCode(TaxApi::getDeliveryTaxes($order->getDelivery(), $user, $address), $address),
                            'payment_subject' => 'service',
                            'payment_mode' => $delivery['payment_method'] ?: $order->getDefaultPaymentMethod(),
                        ];
                    }
                }
            }
        } elseif ($transaction['personal_account']) {
            $shop_config = ConfigLoader::byModule('shop');

            $items[] = [
                'description' => mb_substr($transaction['reason'], 0, 128),
                'quantity' => "1",
                'amount' => [
                    'value' => sprintf('%0.2f', round($transaction['cost'], 2)),
                    'currency' => $base_currency['title'],
                ],
                'vat_code' => self::handbookNds()[$shop_config['nds_personal_account']] ?? self::handbookNds()[TaxApi::TAX_NDS_NONE],
                'payment_subject' => $shop_config['personal_account_payment_subject'],
                'payment_mode' => $shop_config['personal_account_payment_method'],
            ];
        }

        return $items;
    }

    protected function getNdsCode(array $taxes, Address $address)
    {
        $nds = TaxApi::getRightNds($taxes, $address);
        return static::handbookNds()[$nds] ?? null;
    }

    /**
     * Справочник кодов НДС
     * Ключи справочника должны соответствовать списку кодов НДС в TaxApi
     *
     * @return string[]
     */
    protected static function handbookNds()
    {
        static $nds = [
            TaxApi::TAX_NDS_NONE => TaxApi::TAX_NDS_NONE,
            TaxApi::TAX_NDS_0 => TaxApi::TAX_NDS_0,
            TaxApi::TAX_NDS_10 => TaxApi::TAX_NDS_10,
            TaxApi::TAX_NDS_20 => TaxApi::TAX_NDS_20,
            TaxApi::TAX_NDS_110 => TaxApi::TAX_NDS_110,
            TaxApi::TAX_NDS_120 => TaxApi::TAX_NDS_120,
        ];
        return $nds;
    }

    public function generateUniq($length = 6)
    {
        $permitted_chars = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        return substr(str_shuffle($permitted_chars), 0, $length);
    }

    /**
     * Отправляет запрос по API
     *
     * @param string $url - адрес запроса
     * @param string $method - метод запроса
     * @param array $params - параметры
     * @param string $log_level - уровень логирования
     * @param string $idempotence_key - ключ идемпотентности
     * @return array
     * @throws ShopException
     */
    protected function apiRequest(string $url, string $method, array $params, string $idempotence_key = '')
    {
        $yakassaapi = new \Shop\Model\PaymentType\YandexKassaApi();
        // $shop_id = $yakassaapi->getOption('shop_id');
        // $secret = $yakassaapi->getOption('key_secret');

        $shop_id = '921490';
        $secret = 'live_F4SrEXAuyB0rGpWALw-r9O8j6PgabRVcEYXOXg50IhA';

        $external_response = (new ExternalRequest('payment_' . 'yandexkassaapi', 'https://api.yookassa.ru/v3/'.$url))
            ->setMethod($method)
            ->setParams($params)
            ->setBasicAuth($shop_id, $secret)
            ->setContentType(ExternalRequest::CONTENT_TYPE_JSON)
            ->addHeader('Idempotence-Key', $idempotence_key)
            ->setEnableCache(false)
//            ->setLog($this->log, $log_level)
            ->executeRequest();

        if ($external_response->getStatus()) {
            if ($external_response->getStatus() != 200) {
                throw new ShopException(t("Ошибка запроса \"%0\": код %1", [$url, $external_response->getStatus()]), 0, null, $external_response->getRawResponse());
            }
        } else {
            throw new ShopException(t("Ошибка запроса \"%0\": не получен код ответа", [$url]));
        }

        $result = $external_response->getResponseJson();

        if (!$result) {
            throw new ShopException(t("Ошибка запроса \"%0\": получено пустое тело ответа", [$url]));
        }

        return $result;
    }
}
