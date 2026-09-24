<?php

// app/Http/Responses/FormSaved.php

namespace App\Http\Responses;

use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The standard reply to a successful save from a <x-safe-form>.
 *
 * Background (JavaScript) saves get JSON: {"message": "...", "redirect": "..."|null}.
 * Normal form posts (no JavaScript) get a redirect with a success flash message.
 */
class FormSaved implements Responsable
{
    public function __construct(
        public string $message,
        public ?string $redirectTo = null,
    ) {}

    /**
     * @param  Request  $request
     */
    public function toResponse($request): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return new JsonResponse([
                'message' => $this->message,
                'redirect' => $this->redirectTo,
            ]);
        }

        $redirect = $this->redirectTo !== null ? redirect()->to($this->redirectTo) : redirect()->back();

        return $redirect->with('success', $this->message);
    }
}
