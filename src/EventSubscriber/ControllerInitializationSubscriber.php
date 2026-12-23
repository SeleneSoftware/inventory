<?php

// src/EventSubscriber/ControllerInitializationSubscriber.php

namespace App\EventSubscriber;

use App\Controller\InitializableControllerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\KernelEvents;

class ControllerInitializationSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::CONTROLLER => 'onKernelController',
        ];
    }

    public function onKernelController(ControllerEvent $event): void
    {
        $controller = $event->getController();

        // When a controller class is used, $controller is an array: [$controllerObject, 'methodName']
        if (is_array($controller)) {
            $controller = $controller[0];
        }

        if ($controller instanceof InitializableControllerInterface) {
            $controller->initialize($event->getRequest());
        }
    }
}
