<?php
namespace Pochtarts\Model\Behavior;

use Catalog\Model\Orm\WareHouse;
use Catalog\Model\ProductDialog;
use RS\Behavior\BehaviorAbstract;
use RS\Orm\Request;

class AffiliateAffiliate extends BehaviorAbstract
{
    public function getLimitText()
    {
        $affiliate = $this->owner;
        
        $limit_text = "";

        if(empty($affiliate['limit_text'])){
            $parent_affiliate = new \Affiliate\Model\Orm\Affiliate($affiliate['parent_id']);
            $limit_text = $parent_affiliate['limit_text'];
        }else{
            $limit_text = $affiliate['limit_text'];
        }

        return $limit_text;
    }

    public function getLimitImage()
    {
        $affiliate = $this->owner;

        if(empty($affiliate['limit_image'])){
            $parent_affiliate = new \Affiliate\Model\Orm\Affiliate($affiliate['parent_id']);
            if(!empty($parent_affiliate['limit_image'])){
                return $parent_affiliate['__limit_image'];
            }else{
                return "";
            }
        }

        return $affiliate['__limit_image'];
    }

    public function getPeriodForPay()
    {
        $affiliate = $this->owner;

        if(empty($affiliate['period_for_pay'])){
            $parent_affiliate = $parent_affiliate = new \Affiliate\Model\Orm\Affiliate($affiliate['parent_id']);
            if(!empty($parent_affiliate['period_for_pay'])){
                return $parent_affiliate['period_for_pay'];
            }else{
                return 0;
            }
        }

        return $affiliate['period_for_pay'];
    }

    public function isVendistaPayment()
    {
        $affiliate = $this->owner;

        if(!empty($affiliate['vendista_id']) && $affiliate['vedista_payment']){
            return true;
        }

        return false;
    }

    public function getVendistaId()
    {
        $affiliate = $this->owner;

        return $affiliate['vendista_id'];
    }

    public function getVendistaParams()
    {
        $affiliate = $this->owner;

        $vendista_params = [];
    }
}
