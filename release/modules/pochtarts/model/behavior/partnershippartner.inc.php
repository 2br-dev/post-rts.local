<?php
namespace Pochtarts\Model\Behavior;
use \RS\Orm\Type;

/**
* Объект - Расширения пользователя
*/
class PartnershipPartner extends \RS\Behavior\BehaviorAbstract
{  
        
    /**
    * Получает список адресов оформленных заказов
    * 
    * @return \Affiliate\Model\Orm\Affiliate
    */
    public function getAffiliate()
    {  
        $partner = $this->owner; //Расширяемый объект, в нашем случае - партнер.
        $partner_prefix = explode(".", $partner['domains']);
        $affiliate_api = new \Affiliate\Model\AffiliateApi();
        $affiliate = $affiliate_api->setFilter('partner_prefix', $partner_prefix[0])->getFirst();
        return  $affiliate;
    }
}

