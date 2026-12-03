<?php

namespace App\Controllers;

use App\Models\ContactRequestModel;
use App\Models\ProductImageModel;
use App\Models\ProductModel;

class Home extends BaseController
{
    public function index()
    {
        $productModel = new ProductModel();
        $items        = array_merge(
            $productModel->getActiveByType('service'),
            $productModel->getActiveByType('product')
        );
        $items = array_slice($items, 0, 6);

        $primaryImages = (new ProductImageModel())->getPrimariesForProducts(array_column($items, 'id'));
        foreach ($items as &$item) {
            $item['primary_image'] = $primaryImages[$item['id']] ?? null;
        }
        unset($item);

        return view('home', [
            'title'          => lang('Landing.meta_title'),
            'metaDesc'       => lang('Landing.meta_desc'),
            'items'          => $items,
            'modules'        => ContactRequestModel::MODULES,
            'usersEstimates' => ContactRequestModel::USERS_ESTIMATES,
        ]);
    }
}
