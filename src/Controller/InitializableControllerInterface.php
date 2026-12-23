<?php

namespace App\Controller;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

interface InitializableControllerInterface
{
    public function initialize(Request $request): ?Response;
}
