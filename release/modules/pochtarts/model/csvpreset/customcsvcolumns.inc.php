<?php
namespace PochtaRts\Model\CsvPreset;

use RS\Csv\Preset\AbstractPreset;

class CustomCSVColumns extends AbstractPreset
{
    /**
     * Возвращает ассоциативный массив с одной строкой данных, где ключ - это id колонки, а значение - это содержимое ячейки
     *
     * @param integer $n - индекс в наборе строк $this->rows
     * @return array
     */
    public function getColumnsData($n)
    {
        $order = $this->schema->rows[$n];

//        var_dump($order->getProductsCost());
//        var_dump($order->getTotalPrice());
//        exit();

        return [
            $this->id . '-order-commission' => number_format($order->getCommission(), 2, ',', ''),
            $this->id . '-order-recipient-fio' => $order->getRecipientData('fio'),
            $this->id . '-order-recipient-birthday' => $order->getRecipientData('dateofbirth'),
            $this->id . '-order-serial-number' => $n + 1,
            $this->id . '-order-dateof-date' => date('d.m.Y', strtotime($order['dateof'])),
            $this->id . '-order-customer-fio' => $order->getUser()->getFio(),
            $this->id . '-order-cost-only-products' => number_format($order->getProductsCost(), 2, ',', ''),
            $this->id . '-order-cost-only-delivery' => number_format($order->getDeliveryCost(), 2, ',', ''),
            $this->id . '-order-cost-total' => number_format($order->getTotalPrice(false), 2, ',', '')
        ];
    }

    /**
     * Импортирует одну строку данных
     *
     * @return void
     */
    public function importColumnsData()
    {
        // TODO: Implement importColumnsData() method.
    }

    /**
     * Возвращает колонки, которые добавляются текущим набором
     *
     * @return array
     */
    public function getColumns()
    {
        return [
            $this->id . '-order-commission' => [
                'key' => 'order-commission',
                'title' => t('Комиссия платежной системы'),
            ],
            $this->id . '-order-recipient-fio' => [
                'key' => 'order-recipient-fio',
                'title' => t('ФИО Получателя')
            ],
            $this->id . '-order-recipient-birthday' => [
                'key' => 'order-recipient-birthday',
                'title' => t('Дата рождения получателя')
            ],
            $this->id . '-order-serial-number' => [
                'key' => 'order-serial-number',
                'title' => t('№ п/п')
            ],
            $this->id . '-order-dateof-date' => [
                'key' => 'order-dateof-date',
                'title' => t('Дата заявки (только дата)')
            ],
            $this->id . '-order-customer-fio' => [
                'key' => 'order-customer-fio',
                'title' => t('ФИО отрпавителя')
            ],
            $this->id . '-order-cost-only-products' => [
                'key' => 'order-cost-only-products',
                'title' => t('Стоимость товаров в заявке')
            ],
            $this->id . '-order-cost-only-delivery' => [
                'key' => 'order-cost-only-delivery',
                'title' => t('Стоимость доставки в заявке')
            ],
            $this->id . '-order-cost-total' => [
                'key' => 'order-cost-total',
                'title' => t('Итого сумма заявки')
            ]
        ];
    }
}
