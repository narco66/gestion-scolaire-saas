<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;

class Controller extends BaseController
{
    use AuthorizesRequests, DispatchesJobs, ValidatesRequests;

    /**
     * Affiche une notification de succès (helper global).
     *
     * @param string $message
     * @param string $redirect
     * @return \Illuminate\Http\RedirectResponse
     */
    protected function success($message, $redirect = null)
    {
        if ($redirect) {
            return redirect($redirect)->with('success', $message);
        }
        return back()->with('success', $message);
    }

    /**
     * Affiche une notification d'erreur (helper global).
     *
     * @param string $message
     * @param string $redirect
     * @return \Illuminate\Http\RedirectResponse
     */
    protected function error($message, $redirect = null)
    {
        if ($redirect) {
            return redirect($redirect)->with('error', $message);
        }
        return back()->with('error', $message);
    }

    /**
     * Renvoie une réponse JSON standard (API).
     *
     * @param mixed $data
     * @param string $message
     * @param int $status
     * @return \Illuminate\Http\JsonResponse
     */
    protected function apiResponse($data = [], $message = '', $status = 200)
    {
        return response()->json([
            'status' => $status,
            'message' => $message,
            'data' => $data
        ], $status);
    }

    /**
     * Autorise une action ou lève une erreur 403.
     * (raccourci pour $this->authorize dans les contrôleurs enfants)
     */
    protected function checkPermission($ability, $arguments = [])
    {
        $this->authorize($ability, $arguments);
    }
}
