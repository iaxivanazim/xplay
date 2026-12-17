<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Tab;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

trait HandlesTabConfigResponses
{
    protected function handleUnassignTabConfig(Request $request, Tab $tab, mixed $configId = null, ?string $redirectRoute = null)
    {
        if ($configId !== null && !$request->has('game_config_id')) {
            $request->merge(['game_config_id' => $configId]);
        }

        $request->validate([
            'game_config_id' => 'required|integer|exists:game_configs,id',
        ]);

        $result = $tab->unassignGameConfig((int) $request->input('game_config_id'));

        return $this->tabConfigResponse(
            $request,
            $tab,
            $result['success'],
            $result['message'],
            $result['status'],
            $result['code'],
            $redirectRoute
        );
    }

    protected function tabConfigResponse(
        Request $request,
        Tab $tab,
        bool $success,
        string $message,
        int $status = 200,
        ?string $code = null,
        ?string $redirectRoute = null
    ) {
        $tab->load(['gameConfig.gameType']);
        $assignedConfigs = $tab->assignedConfigsPayload();

        if ($request->wantsJson()) {
            $payload = [
                'success'          => $success,
                'message'          => $message,
                'game_config_id'   => $tab->game_config_id,
                'game_config_name' => $tab->gameConfig?->name,
                'assigned_configs' => $assignedConfigs,
            ];
            if ($code !== null) {
                $payload['code'] = $code;
            }

            return response()->json($payload, $status);
        }

        $flashKey = $success ? 'success' : 'error';
        /** @var RedirectResponse $redirect */
        $redirect = $redirectRoute ? redirect()->route($redirectRoute) : redirect()->back();

        return $redirect->with($flashKey, $message);
    }
}
