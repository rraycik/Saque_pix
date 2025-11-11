<?php

declare(strict_types=1);

namespace App\Controller;

class IndexController extends AbstractController
{
    public function index()
    {
        return [
            'success' => true,
            'message' => 'SaquePix API',
            'version' => '1.0.0',
        ];
    }
}
