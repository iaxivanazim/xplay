<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\GameConfig;
use App\Models\GameType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class GameConfigApiController extends Controller
{
    /**
     * List all game configurations with all attributes and effective payout rules.
     * GET /api/v1/game-configs
     */
    public function index(): JsonResponse
    {
        $configs = GameConfig::with(['gameType:id,name,code', 'chipPreset', 'payoutRules.payoutRule'])
            ->get()
            ->map(fn (GameConfig $cfg) => $cfg->toApiArray());

        return response()->json([
            'success' => true,
            'count'   => $configs->count(),
            'data'    => $configs,
        ]);
    }

    /**
     * Get a single game configuration with all attributes and effective payout rules.
     * GET /api/v1/game-configs/{id}
     */
    public function show(Request $request, $id): JsonResponse
    {
        $config = GameConfig::with(['gameType:id,name,code', 'chipPreset', 'payoutRules.payoutRule'])->find($id);

        if (!$config) {
            return $this->configNotFoundResponse($id);
        }

        return response()->json([
            'success' => true,
            'data'    => $config->toApiArray(),
        ]);
    }

    /**
     * Get the current device_ip for a specific game configuration.
     * GET /api/v1/game-configs/{id}/device-ip
     */
    public function getDeviceIp(Request $request, $id): JsonResponse
    {
        $config = $this->resolveConfig($request, $id);

        if (!$config) {
            return $this->configNotFoundResponse($id);
        }

        return response()->json([
            'success' => true,
            'data'    => [
                'id'         => $config->id,
                'name'       => $config->name,
                'game_type'  => $config->gameType?->name,
                'game_code'  => $config->gameType?->code,
                'device_ip'  => $config->device_ip,
                'updated_at' => $config->updated_at?->toIso8601String(),
            ],
        ]);
    }

    /**
     * Insert / update device_ip for a game configuration from an external source.
     * POST|PUT /api/v1/game-configs/{id?}/device-ip
     */
    public function updateDeviceIp(Request $request, $id = null): JsonResponse
    {
        $config = $this->resolveConfig($request, $id);

        if (!$config) {
            return $this->configNotFoundResponse($id ?? $request->input('id'));
        }

        // Determine device IP:
        // 1. Explicitly passed in 'device_ip', 'ip', or 'ip_address'
        // 2. Clear flag to unset device_ip
        // 3. Fallback to client's incoming request IP ($request->ip())
        $rawIp = $request->input('device_ip', $request->input('ip', $request->input('ip_address')));

        if ($request->has('clear') && $request->boolean('clear')) {
            $deviceIp = null;
        } elseif ($rawIp !== null && trim((string)$rawIp) !== '') {
            $deviceIp = trim((string)$rawIp);
        } elseif (!$request->has('device_ip') && !$request->has('ip') && !$request->has('ip_address')) {
            // Auto-detect IP from incoming HTTP request
            $deviceIp = $request->ip();
        } else {
            $deviceIp = null;
        }

        // Validate IP format if an IP is given
        if ($deviceIp !== null) {
            $ipCandidate = preg_replace('/:\d+$/', '', $deviceIp);
            if (!filter_var($ipCandidate, FILTER_VALIDATE_IP) && !filter_var($deviceIp, FILTER_VALIDATE_IP)) {
                return response()->json([
                    'success' => false,
                    'code'    => 'INVALID_IP_ADDRESS',
                    'message' => "The provided IP address '{$deviceIp}' is not a valid IPv4 or IPv6 address.",
                    'errors'  => [
                        'device_ip' => ['The device_ip must be a valid IPv4 or IPv6 address.'],
                    ],
                ], 422);
            }
        }

        $previousIp = $config->device_ip;
        $config->device_ip = $deviceIp;
        $config->save();

        return response()->json([
            'success' => true,
            'message' => $deviceIp !== null
                ? "Device IP successfully set to '{$deviceIp}' for configuration '{$config->name}'."
                : "Device IP successfully cleared for configuration '{$config->name}'.",
            'data'    => [
                'id'                 => $config->id,
                'name'               => $config->name,
                'game_type'          => $config->gameType?->name,
                'game_code'          => $config->gameType?->code,
                'device_ip'          => $config->device_ip,
                'previous_device_ip' => $previousIp,
                'updated_at'         => $config->updated_at?->toIso8601String(),
            ],
        ], 200);
    }

    /**
     * Get the current andar_bahar_game_count for an Andar Bahar game configuration.
     * GET /api/v1/game-configs/{id}/andar-bahar-game-count
     */
    public function getAndarBaharGameCount(Request $request, $id): JsonResponse
    {
        $config = $this->resolveConfig($request, $id);

        if (!$config) {
            return $this->configNotFoundResponse($id);
        }

        if (!$this->isAndarBaharConfig($config)) {
            return $this->invalidAndarBaharGameTypeResponse($config);
        }

        return response()->json([
            'success' => true,
            'data'    => [
                'id'                     => $config->id,
                'name'                   => $config->name,
                'game_type'              => $config->gameType?->name,
                'game_code'              => $config->gameType?->code,
                'andar_bahar_game_count' => $config->andar_bahar_game_count,
                'updated_at'             => $config->updated_at?->toIso8601String(),
            ],
        ]);
    }

    /**
     * Set andar_bahar_game_count exclusively for a GameConfig of game type Andar Bahar (AB).
     * POST|PUT|PATCH /api/v1/game-configs/{id?}/andar-bahar-game-count
     */
    public function updateAndarBaharGameCount(Request $request, $id = null): JsonResponse
    {
        $hasExplicitIdentifier = $id !== null
            || $request->filled('id')
            || $request->filled('config_id')
            || $request->filled('game_config_id')
            || $request->filled('name')
            || $request->filled('config_name')
            || $request->filled('game_type')
            || $request->filled('game_code')
            || $request->filled('game_type_id');

        $config = $this->resolveConfig($request, $id);

        if (!$config && !$hasExplicitIdentifier) {
            $config = GameConfig::with('gameType')
                ->whereHas('gameType', fn ($q) => $q->whereIn('code', ['AB', 'ANDARBAHAR', 'ANDAR_BAHAR', 'ANDAR-BAHAR']))
                ->orderByDesc('is_default')
                ->orderBy('id')
                ->first();
        }

        if (!$config) {
            $identifier = $id
                ?? $request->input('id')
                ?? $request->input('config_id')
                ?? $request->input('game_config_id')
                ?? $request->input('name')
                ?? 'andar-bahar';
            return $this->configNotFoundResponse($identifier);
        }

        if (!$this->isAndarBaharConfig($config)) {
            return $this->invalidAndarBaharGameTypeResponse($config);
        }

        $previousCount = $config->andar_bahar_game_count;

        if ($request->has('clear') && $request->boolean('clear')) {
            $newCount = null;
        } else {
            $rawCount = $request->input(
                'andar_bahar_game_count',
                $request->input('game_count', $request->input('count'))
            );

            $validator = Validator::make(
                ['andar_bahar_game_count' => $rawCount],
                ['andar_bahar_game_count' => 'required|integer|min:0']
            );

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'code'    => 'VALIDATION_FAILED',
                    'message' => 'Validation failed',
                    'errors'  => $validator->errors(),
                ], 422);
            }

            $newCount = (int) $rawCount;
        }

        $config->andar_bahar_game_count = $newCount;
        $config->save();

        return response()->json([
            'success' => true,
            'message' => $newCount !== null
                ? "Andar Bahar Game Count successfully set to {$newCount} for configuration '{$config->name}'."
                : "Andar Bahar Game Count successfully cleared for configuration '{$config->name}'.",
            'data'    => [
                'id'                              => $config->id,
                'name'                            => $config->name,
                'game_type'                       => $config->gameType?->name,
                'game_code'                       => $config->gameType?->code,
                'andar_bahar_game_count'          => $config->andar_bahar_game_count,
                'previous_andar_bahar_game_count' => $previousCount,
                'updated_at'                      => $config->updated_at?->toIso8601String(),
            ],
        ], 200);
    }

    protected function isAndarBaharConfig(GameConfig $config): bool
    {
        $code = strtoupper(trim((string) ($config->gameType?->code ?? '')));
        return in_array($code, ['AB', 'ANDARBAHAR', 'ANDAR_BAHAR', 'ANDAR-BAHAR'], true);
    }

    protected function invalidAndarBaharGameTypeResponse(GameConfig $config): JsonResponse
    {
        $gameName = $config->gameType?->name ?? 'Unknown';
        $gameCode = $config->gameType?->code ?? 'N/A';

        return response()->json([
            'success' => false,
            'code'    => 'INVALID_GAME_TYPE',
            'message' => "Cannot manage andar_bahar_game_count for configuration '{$config->name}' because its game type is '{$gameName}' ({$gameCode}). Only Andar Bahar (AB) configurations are allowed.",
            'errors'  => [
                'game_type' => ['andar_bahar_game_count can only be set for game configurations of game type Andar Bahar (AB).'],
            ],
        ], 422);
    }

    /**
     * Resolve GameConfig by ID, name, or game type.
     */
    protected function resolveConfig(Request $request, $id = null): ?GameConfig
    {
        $id = $id ?? $request->input('id', $request->input('config_id', $request->input('game_config_id')));

        if ($id) {
            return GameConfig::with('gameType')->find($id);
        }

        if ($name = $request->input('name', $request->input('config_name'))) {
            $config = GameConfig::with('gameType')->where('name', $name)->first();
            if ($config) {
                return $config;
            }
        }

        $gameType = $request->input('game_type', $request->input('game_code'));
        if ($gameType) {
            $config = GameConfig::with('gameType')
                ->whereHas('gameType', function ($q) use ($gameType) {
                    $q->where('code', strtoupper($gameType))
                      ->orWhere('name', 'like', "%{$gameType}%");
                })
                ->orderBy('is_default', 'desc')
                ->first();

            if ($config) {
                return $config;
            }
        }

        if ($gameTypeId = $request->input('game_type_id')) {
            return GameConfig::with('gameType')
                ->where('game_type_id', $gameTypeId)
                ->orderBy('is_default', 'desc')
                ->first();
        }

        return null;
    }

    /**
     * Response for config not found.
     */
    protected function configNotFoundResponse($id): JsonResponse
    {
        $available = GameConfig::select('id', 'name', 'game_type_id', 'device_ip')->get();

        return response()->json([
            'success'           => false,
            'code'              => 'CONFIG_NOT_FOUND',
            'message'           => "Game Configuration not found for identifier '{$id}'.",
            'available_configs' => $available->map(fn($c) => [
                'id'        => $c->id,
                'name'      => $c->name,
                'device_ip' => $c->device_ip,
            ]),
        ], 404);
    }
}
