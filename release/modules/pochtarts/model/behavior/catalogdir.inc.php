<?php
namespace Pochtarts\Model\Behavior;

class CatalogDir extends \RS\Behavior\BehaviorAbstract
{  
    /**
     * Возвращает подкатегории первого уровня
     * @return array
     */
    public function getSubCategories()
    {
        $dir = $this->owner;
        $dir_api = new \Catalog\Model\DirApi();
        $sub_categories = $dir_api->setFilter('public', 1)->setFilter('parent', $dir['id'])->getList();
        // $current_affiliate = \Affiliate\Model\AffiliateApi::getCurrentAffiliate();
        // $sub_categories = [];

        // foreach($all_sub_categories as $sub)
        // {
        //     $affiliate_list = $sub->getShowAffiliateList();
        //     if(in_array($current_affiliate['id'], $affiliate_list)){
        //         array_push($sub_categories, $sub);
        //     }
        // }
        return $sub_categories;
    }

    /**
     * Проверяет являтся ли категория подкатеорией
     * @return bool
     */
    public function isSubCategory()
    {
        $dir = $this->owner;
        if($dir['parent'] != 0) return true;
        return false;
    }

    /*
     * Возвращает подкатегории родителя для подкатегории
     */
    public function getSubCategoriesParent()
    {
        $dir = $this->owner;
        $sub_categories = [];
        if($dir['parent'] != 0){
            $parent = new \Catalog\Model\Orm\Dir($dir['parent']);
            $sub_categories = $parent->getSubCategories();
        }
        return $sub_categories;
    }

    public function getParent()
    {
        $dir = $this->owner;
        return new \Catalog\Model\Orm\Dir($dir['parent']);
    }
}

