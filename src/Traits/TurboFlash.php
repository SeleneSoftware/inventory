<?php

namespace App\Traits;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\UX\Turbo\TurboBundle;
use Symfony\UX\Turbo\TurboStreamResponse;

class TurboFlash
{
    public function TurboFlash(string $label, string $message, Request $request): ?Response
    {
        if (TurboBundle::STREAM_FORMAT === $request->getPreferredFormat()) {
            return (new TurboStreamResponse())
                ->append(
                    '#flash-messages',
                    $this->renderView('components/_flash_message.html.twig', [
                        'label' => $label,
                        'message' => $message,
                    ])
                );
        }

        $this->addFlash($label, $message);

    }
}
